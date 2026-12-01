<?php

/*
| Voz da chamada na TV.
|
| browser: voz do próprio navegador (grátis; qualidade depende do aparelho).
| piper:   voz neural no próprio servidor (grátis, sem nuvem; vozes pt_BR-faber, pt_BR-cadu, pt_BR-jeff).
| azure:   Azure Speech, vozes neurais (ex.: pt-BR-FranciscaNeural, pt-BR-ThalitaMultilingualNeural, pt-BR-AntonioNeural).
| google:  Google Cloud Text-to-Speech (ex.: pt-BR-Chirp3-HD-Leda, pt-BR-Neural2-A, pt-BR-Wavenet-C).
|
| Com azure/google o servidor gera um MP3 por chamada, guarda por até 24 h e a TV toca o arquivo.
| Se a nuvem falhar, a TV usa a voz do navegador automaticamente.
*/
return [
    'driver' => env('TTS_DRIVER', 'browser'),

    'cache_hours' => 24,

    'piper' => [
        'binary' => env('PIPER_BINARY', '/opt/piper/piper/piper'),
        'voices' => env('PIPER_VOICES', '/opt/piper/voices'),
        'voice' => env('PIPER_VOICE', 'pt_BR-faber-medium'),
    ],

    'azure' => [
        'key' => env('AZURE_SPEECH_KEY'),
        'region' => env('AZURE_SPEECH_REGION', 'brazilsouth'),
        'voice' => env('AZURE_SPEECH_VOICE', 'pt-BR-FranciscaNeural'),
    ],

    'google' => [
        'key' => env('GOOGLE_TTS_KEY'),
        'voice' => env('GOOGLE_TTS_VOICE', 'pt-BR-Neural2-A'),
    ],
];
