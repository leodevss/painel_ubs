<?php

namespace App\Services\Tts\Drivers;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Google Cloud Text-to-Speech. */
class GoogleSynthesizer implements Synthesizer
{
    public function __construct(private string $key, private string $voice) {}

    public function synthesize(string $text, float $rate): string
    {
        $audioConfig = ['audioEncoding' => 'MP3', 'sampleRateHertz' => 24000];

        // Vozes Chirp3-HD não aceitam ajuste de velocidade.
        if (! str_contains($this->voice, 'Chirp')) {
            $audioConfig['speakingRate'] = max(.5, min(1.5, $rate));
        }

        $response = Http::timeout(8)->post('https://texttospeech.googleapis.com/v1/text:synthesize?key='.urlencode($this->key), [
            'input' => ['text' => $text],
            'voice' => ['languageCode' => 'pt-BR', 'name' => $this->voice],
            'audioConfig' => $audioConfig,
        ]);

        if (! $response->successful() || ! $response->json('audioContent')) {
            throw new RuntimeException("Google TTS respondeu {$response->status()}");
        }

        return base64_decode($response->json('audioContent'));
    }

    public function signature(): string
    {
        return 'google:'.$this->voice;
    }

    public function extension(): string
    {
        return 'mp3';
    }
}
