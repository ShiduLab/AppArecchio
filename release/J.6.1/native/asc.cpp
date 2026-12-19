#include <jni.h>
#include <sys/mman.h>
#include <unistd.h>
#include <algorithm>
#include <cstdint>
#include <cmath>
#include <thread>
#include <string>
#include <vector>
#include "whisper.h"

// JNI calls are serialized by AscSpeech. Keep the model for the app process.
static whisper_context * model = nullptr;

struct Progress {
    JNIEnv * env;
    jobject sink;
    jmethodID accept;
    std::thread::id thread;
    int last = 0;
    int trim = -1;
    int seconds_tokens;
};

static std::string language_prefix(whisper_context * ctx) {
    int detected = whisper_full_lang_id(ctx);
    const char * lang = detected >= 0 ? whisper_lang_str(detected) : nullptr;
    return std::string(lang ? lang : "und") + "\n";
}

static void live_tokens(whisper_context * ctx, whisper_state *, const whisper_token_data * tokens,
        int n, float * logits, void * user) {
    auto & p = *static_cast<Progress *>(user);
    // Greedy decoder has one lane. Do not access its JNI environment from another thread.
    if (std::this_thread::get_id() != p.thread) return;
    std::vector<whisper_token> ids;
    const auto eot = whisper_token_eot(ctx);
    for (int i = 0; i < n; ++i) if (tokens[i].id < eot) ids.push_back(tokens[i].id);
    int count = static_cast<int>(ids.size());
    // If a dense decoder output restarts a long exact token run, end that
    // runaway segment early, instead of spending seconds repeating it.
    constexpr int repeated = 8;
    if (count >= 2 * repeated && count > p.seconds_tokens) {
        for (int i = 0; i <= count - 2 * repeated; ++i) {
            if (std::equal(ids.begin() + i, ids.begin() + i + repeated, ids.end() - repeated)) {
                p.trim = count - repeated;
                std::fill(logits, logits + whisper_n_vocab(ctx), -INFINITY);
                logits[eot] = 100.0f;
                return;
            }
        }
    }
    if (!p.sink || !p.accept || count < 3 || count < p.last + 3 || p.env->ExceptionCheck()) return;
    p.last = count;
    std::string text = language_prefix(ctx);
    for (auto id : ids) text += whisper_token_to_str(ctx, id);
    jbyteArray bytes = p.env->NewByteArray(text.size());
    if (!bytes) return;
    p.env->SetByteArrayRegion(bytes, 0, text.size(), reinterpret_cast<const jbyte *>(text.data()));
    if (!p.env->ExceptionCheck()) p.env->CallVoidMethod(p.sink, p.accept, bytes);
    p.env->DeleteLocalRef(bytes);
}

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
        JNIEnv * env, jclass, jbyteArray audio, jstring language, jobject sink) {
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
    params.no_timestamps = false;
    params.single_segment = true;
    // Bound a bad decoder loop by the actual duration of the PCM.
    // Generous for rapid speech and non-Latin tokenization.
    params.max_tokens = std::max(28, static_cast<int>(samples.size() * 12 / 16000) + 10);
    params.greedy.best_of = 1;
    jmethodID accept = nullptr;
    if (sink) {
        jclass cls = env->GetObjectClass(sink);
        accept = env->GetMethodID(cls, "accept", "(Ljava/lang/Object;)V");
        env->DeleteLocalRef(cls);
        if (env->ExceptionCheck()) { env->ReleaseStringUTFChars(language, code); return nullptr; }
    }
    Progress progress{env, sink, accept, std::this_thread::get_id(), 0, -1,
        std::max(16, static_cast<int>(samples.size() * 5 / 16000) + 4)};
    params.logits_filter_callback = live_tokens;
    params.logits_filter_callback_user_data = &progress;
    // At 16 kHz, one encoder step covers 320 samples. Keep some trailing
    // context without computing the full 30-second window for each phrase.
    params.audio_ctx = std::min(whisper_n_audio_ctx(model),
        std::max(180, static_cast<int>((samples.size() + 319) / 320) + 48));
    params.temperature_inc = 0.0f;
    params.print_progress = false;
    params.print_realtime = false;
    params.print_timestamps = false;
    const int status = whisper_full(model, params, samples.data(), samples.size());
    env->ReleaseStringUTFChars(language, code);
    if (status != 0) return nullptr;
    if (env->ExceptionCheck()) return nullptr;
    std::string text = language_prefix(model);
    int emitted = 0;
    for (int i = 0; i < whisper_full_n_segments(model); ++i) {
        if (progress.trim < 0) {
            text += whisper_full_get_segment_text(model, i);
            continue;
        }
        for (int j = 0; j < whisper_full_n_tokens(model, i) && emitted < progress.trim; ++j) {
            auto id = whisper_full_get_token_id(model, i, j);
            if (id < whisper_token_eot(model)) {
                text += whisper_token_to_str(model, id);
                ++emitted;
            }
        }
    }
    jbyteArray result = env->NewByteArray(text.size());
    if (result) env->SetByteArrayRegion(
        result, 0, text.size(), reinterpret_cast<const jbyte *>(text.data()));
    return result;
}
