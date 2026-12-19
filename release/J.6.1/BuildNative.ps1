param(
    [Parameter(Mandatory)][string]$CMakeBin,
    [Parameter(Mandatory)][string]$NdkRoot,
    [Parameter(Mandatory)][string]$WhisperSource,
    [Parameter(Mandatory)][string]$Model
)

$ErrorActionPreference = 'Stop'
$modelHash = '422F1AE452ADE6F30A004D7E5C6A43195E4433BC370BF23FAC9CC591F01A8898'
if ((Get-FileHash -LiteralPath $Model -Algorithm SHA256).Hash -ne $modelHash) {
    throw 'Il modello ASC non corrisponde al file ggml-base-q5_1.bin previsto.'
}
$CMakeBin = (Resolve-Path -LiteralPath $CMakeBin).Path
$NdkRoot = (Resolve-Path -LiteralPath $NdkRoot).Path
$WhisperSource = (Resolve-Path -LiteralPath $WhisperSource).Path
$buildDir = Join-Path $PSScriptRoot 'build/asc-native'

& "$CMakeBin/cmake.exe" -G Ninja -S "$PSScriptRoot/native" -B $buildDir `
    "-DCMAKE_MAKE_PROGRAM=$CMakeBin/ninja.exe" "-DWHISPER_SOURCE=$WhisperSource" `
    "-DCMAKE_TOOLCHAIN_FILE=$NdkRoot/build/cmake/android.toolchain.cmake" `
    -DANDROID_ABI=arm64-v8a -DANDROID_PLATFORM=android-30 -DANDROID_STL=c++_static `
    -DANDROID_SUPPORT_FLEXIBLE_PAGE_SIZES=ON -DCMAKE_BUILD_TYPE=Release
if ($LASTEXITCODE) { throw 'Configurazione del motore ASC non riuscita.' }
& "$CMakeBin/cmake.exe" --build $buildDir --target apparecchio_asc --parallel 4
if ($LASTEXITCODE) { throw 'Compilazione del motore ASC non riuscita.' }

$libDir = Join-Path $PSScriptRoot 'jniLibs/arm64-v8a'
$assetDir = Join-Path $PSScriptRoot 'assets/asc'
New-Item -ItemType Directory -Force $libDir,$assetDir | Out-Null
Copy-Item -LiteralPath "$buildDir/libapparecchio_asc.so" -Destination $libDir
Copy-Item -LiteralPath $Model -Destination "$assetDir/ggml-base-q5_1.bin"
Copy-Item -LiteralPath "$WhisperSource/LICENSE" -Destination "$assetDir/whisper-LICENSE.txt"
