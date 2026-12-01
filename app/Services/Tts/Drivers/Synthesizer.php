<?php

namespace App\Services\Tts\Drivers;

interface Synthesizer
{
    /** Devolve o áudio da frase. $rate: 1.0 = velocidade normal. */
    public function synthesize(string $text, float $rate): string;

    /** Identifica voz e configuração (entra na chave do cache). */
    public function signature(): string;

    /** Formato do áudio gerado: mp3 ou wav. */
    public function extension(): string;
}
