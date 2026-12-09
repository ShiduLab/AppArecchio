cmake_minimum_required(VERSION 3.22)
project(apparecchio_asc LANGUAGES C CXX)

set(BUILD_SHARED_LIBS OFF CACHE BOOL "" FORCE)
set(CMAKE_POSITION_INDEPENDENT_CODE ON)
set(WHISPER_BUILD_TESTS OFF CACHE BOOL "" FORCE)
set(WHISPER_BUILD_EXAMPLES OFF CACHE BOOL "" FORCE)
set(GGML_OPENMP OFF CACHE BOOL "" FORCE)
set(GGML_NATIVE OFF CACHE BOOL "" FORCE)
add_subdirectory("${WHISPER_SOURCE}" whisper)

add_library(apparecchio_asc SHARED asc.cpp)
target_compile_features(apparecchio_asc PRIVATE cxx_std_17)
target_link_libraries(apparecchio_asc PRIVATE whisper)
