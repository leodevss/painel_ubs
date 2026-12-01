<?php

namespace App\Services\Tv;

use App\Models\Call;
use App\Services\Queue\CallPresenter;
use App\Services\Tts\SpeechAudio;

/** O que a TV recebe de cada chamada. Sem nome completo, sem especialidade, sem documento. */
class CallPayload
{
    public static function make(Call $call): array
    {
        $call->loadMissing('room');
        $room = $call->room->display_name;

        return [
            'id' => $call->id,
            'name' => $call->display_name,
            'code' => $call->display_code,
            'room' => $room,
            'attempt' => $call->attempt,
            'speech' => app(CallPresenter::class)->speech($call->display_name, $call->display_code, $room),
            'called_at' => $call->called_at->toIso8601String(),
            // Voz na nuvem: a TV baixa o MP3 enquanto toca o alerta (null = voz do navegador).
            'audio' => app(SpeechAudio::class)->enabled() ? '/tv/api/speech/'.$call->id : null,
        ];
    }
}
