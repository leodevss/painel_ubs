<?php

namespace App\Services\Tts\Drivers;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Azure Speech (vozes neurais). Região brazilsouth mantém o processamento no Brasil. */
class AzureSynthesizer implements Synthesizer
{
    public function __construct(private string $key, private string $region, private string $voice) {}

    public function synthesize(string $text, float $rate): string
    {
        $percent = (int) round(($rate - 1) * 100);
        $ssml = sprintf(
            '<speak version="1.0" xml:lang="pt-BR"><voice name="%s"><prosody rate="%+d%%">%s</prosody></voice></speak>',
            e($this->voice), $percent, e($text)
        );

        $response = Http::withHeaders([
            'Ocp-Apim-Subscription-Key' => $this->key,
            'Content-Type' => 'application/ssml+xml',
            'X-Microsoft-OutputFormat' => 'audio-24khz-96kbitrate-mono-mp3',
            'User-Agent' => 'painel-ubs',
        ])->timeout(8)->withBody($ssml, 'application/ssml+xml')
            ->post("https://{$this->region}.tts.speech.microsoft.com/cognitiveservices/v1");

        if (! $response->successful()) {
            throw new RuntimeException("Azure TTS respondeu {$response->status()}");
        }

        return $response->body();
    }

    public function signature(): string
    {
        return 'azure:'.$this->voice;
    }

    public function extension(): string
    {
        return 'mp3';
    }
}
