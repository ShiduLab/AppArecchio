#include <jni.h>
#include <sys/mman.h>
#include <unistd.h>
#include <algorithm>
#include <cstdint>
#include <string>
#include <vector>
#include "whisper.h"

// JNI calls are serialized by AscSpeech. Keep the model for the app process.
static whisper_context * model = nullptr;

extern "C" JNIEXPORT jboolean JNICALL
Java_org_shidulab_apparecchio_AscSpeech_initialize(
        JNIEnv *, jclass, jint fd, jlong offset, jlong length) {
    if (model) return JNI_TRUE;
    const long page = sysconf(_SC_PAGESIZE);
    if (page <= 0 || offset < 0 || length <= 0) return JNI_FALSE;
    const auto delta = static_cast<size_t>(offset % page);
    const auto size = static_cast<size_t>(length) + delta;
    void * mapping = mmap(nullptr, size, PROT_READ, MAP_PRIVATE, fd, offset - delta);
    if (mapping == MAP_FAILED) return JNI_FALSE;
    auto params = whisper_context_default_params();
    params.use_gpu = false;
    model = whisper_init_from_buffer_with_params(
        static_cast<char *>(mapping) + delta, static_cast<size_t>(length), params);
    munmap(mapping, size);
    return model ? JNI_TRUE : JNI_FALSE;
}

extern "C" JNIEXPORT jbyteArray JNICALL
Java_org_shidulab_apparecchio_AscSpeech_decode(
        JNIEnv * env, jclass, jbyteArray audio, jstring language) {
    if (!model) return nullptr;
    const auto length = env->GetArrayLength(audio);
    std::vector<jbyte> pcm(length);
    env->GetByteArrayRegion(audio, 0, length, pcm.data());
    if (env->ExceptionCheck()) return nullptr;
    std::vector<float> samples(length / 2);
    for (size_t i = 0; i < samples.size(); ++i) {
        uint16_t bits = static_cast<uint8_t>(pcm[2 * i])
            | (static_cast<uint16_t>(static_cast<uint8_t>(pcm[2 * i + 1])) << 8);
        samples[i] = static_cast<int16_t>(bits) / 32768.0f;
    }
    const char * code = env->GetStringUTFChars(language, nullptr);
    if (!code) return nullptr;
    auto params = whisper_full_default_params(WHISPER_SAMPLING_GREEDY);
    params.language = code;
    params.n_threads = 3;
    params.no_context = true;
    params.no_timestamps = true;
    // At 16 kHz, one encoder step covers 320 samples. Keep some trailing
    // context without computing the full 30-second window for each phrase.
    params.audio_ctx = std::min(whisper_n_audio_ctx(model),
        std::max(128, static_cast<int>((samples.size() + 319) / 320) + 32));
    params.temperature_inc = 0.0f;
    params.print_progress = false;
    params.print_realtime = false;
    params.print_timestamps = false;
    const int status = whisper_full(model, params, samples.data(), samples.size());
    env->ReleaseStringUTFChars(language, code);
    if (status != 0) return nullptr;
    const int detected = whisper_full_lang_id(model);
    const char * recognized_language = detected >= 0 ? whisper_lang_str(detected) : nullptr;
    std::string text = recognized_language ? recognized_language : "";
    text += '\n';
    for (int i = 0; i < whisper_full_n_segments(model); ++i) {
        text += whisper_full_get_segment_text(model, i);
    }
    jbyteArray result = env->NewByteArray(text.size());
    if (result) env->SetByteArrayRegion(
        result, 0, text.size(), reinterpret_cast<const jbyte *>(text.data()));
    return result;
}
