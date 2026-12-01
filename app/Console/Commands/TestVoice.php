<?php

namespace App\Console\Commands;

use App\Services\Tts\SpeechAudio;
use Illuminate\Console\Command;
use Throwable;

/** Confere se a voz na nuvem está configurada: gera um MP3 de teste. */
class TestVoice extends Command
{
    protected $signature = 'ubs:testar-voz {texto=Maria S., senha C 14, por favor, compareça à Sala 3.}';

    protected $description = 'Gera um áudio de teste com a voz configurada em TTS_DRIVER';

    public function handle(SpeechAudio $speech): int
    {
        if (! $speech->enabled()) {
            $this->warn('Voz na nuvem desligada (TTS_DRIVER='.config('tts.driver').' ou chave em branco). A TV usa a voz do navegador.');

            return self::SUCCESS;
        }

        try {
            $start = microtime(true);
            $path = $speech->pathFor($this->argument('texto'));
            $this->info(sprintf('OK: %s (%.1f KB, %d ms) com %s', $path, filesize($path) / 1024, (microtime(true) - $start) * 1000, $speech->driver()->signature()));

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Falhou: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
