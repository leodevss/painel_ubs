<?php

namespace App\Services\Tts;

use App\Services\Tts\Drivers\AzureSynthesizer;
use App\Services\Tts\Drivers\GoogleSynthesizer;
use App\Services\Tts\Drivers\PiperSynthesizer;
use App\Services\Tts\Drivers\Synthesizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * Gera (ou reaproveita) o áudio de uma frase com a voz neural (servidor ou nuvem).
 * Arquivos ficam em storage/app/private/tts e são apagados após config('tts.cache_hours').
 */
class SpeechAudio
{
    public function enabled(): bool
    {
        return $this->driver() !== null;
    }

    /** Caminho do MP3 pronto. Lança exceção se a nuvem falhar (a TV cai para a voz do navegador). */
    public function pathFor(string $text, float $rate = 1.0): string
    {
        $driver = $this->driver() ?? throw new \RuntimeException('Voz na nuvem desligada.');
        $rate = round($rate, 2);
        $path = self::directory().'/'.sha1($driver->signature().'|'.$rate.'|'.$text).'.'.$driver->extension();

        if (is_file($path)) {
            return $path;
        }

        // Duas TVs da mesma UBS pedem ao mesmo tempo: gera uma vez só.
        return Cache::lock('tts:'.basename($path), 15)->block(10, function () use ($driver, $text, $rate, $path) {
            if (! is_file($path)) {
                File::ensureDirectoryExists(dirname($path));
                File::put($path.'.tmp', $driver->synthesize($text, $rate));
                rename($path.'.tmp', $path);
            }

            return $path;
        });
    }

    public function driver(): ?Synthesizer
    {
        return match (config('tts.driver')) {
            'azure' => filled(config('tts.azure.key'))
                ? new AzureSynthesizer(config('tts.azure.key'), config('tts.azure.region'), config('tts.azure.voice'))
                : null,
            'google' => filled(config('tts.google.key'))
                ? new GoogleSynthesizer(config('tts.google.key'), config('tts.google.voice'))
                : null,
            'piper' => new PiperSynthesizer(config('tts.piper.binary'), config('tts.piper.voices').'/'.config('tts.piper.voice').'.onnx'),
            default => null,
        };
    }

    public static function directory(): string
    {
        return storage_path('app/private/tts');
    }

    /** LGPD: o áudio contém o nome abreviado; não fica guardado. */
    public static function purge(int $hours): int
    {
        $count = 0;

        foreach (File::glob(self::directory().'/*.{mp3,wav}', GLOB_BRACE) as $file) {
            if (filemtime($file) < time() - $hours * 3600) {
                @unlink($file) && $count++;
            }
        }

        return $count;
    }
}
