<?php

namespace App\Services\Tts\Drivers;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Piper: voz neural de código aberto rodando no próprio servidor.
 * Grátis, sem conta em nuvem e o nome do paciente não sai do servidor (LGPD).
 * Instalação em /opt/piper (binário + vozes .onnx).
 */
class PiperSynthesizer implements Synthesizer
{
    public function __construct(private string $binary, private string $model) {}

    public function synthesize(string $text, float $rate): string
    {
        if (! is_executable($this->binary) || ! is_file($this->model)) {
            throw new RuntimeException('Piper não instalado em '.$this->binary);
        }

        $out = tempnam(sys_get_temp_dir(), 'piper').'.wav';

        // length_scale > 1 deixa a fala mais lenta; é o inverso da "velocidade".
        $process = new Process([
            $this->binary,
            '--model', $this->model,
            '--length_scale', (string) round(1 / max(.5, min(1.5, $rate)), 2),
            '--sentence_silence', '0.25',
            '--output_file', $out,
        ]);
        $process->setInput($text);
        $process->setTimeout(15);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($out) || filesize($out) < 1000) {
            @unlink($out);
            throw new RuntimeException('Piper falhou: '.trim($process->getErrorOutput()));
        }

        $audio = file_get_contents($out);
        @unlink($out);

        return $audio;
    }

    public function signature(): string
    {
        return 'piper:'.basename($this->model);
    }

    public function extension(): string
    {
        return 'wav';
    }
}
