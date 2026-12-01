<?php

use Illuminate\Support\Facades\Schedule;

// LGPD: anonimiza chegadas mais antigas que o prazo de cada município.
Schedule::command('ubs:anonimizar')->dailyAt('02:30')->withoutOverlapping();

// Limpeza do log de auditoria (mantém 1 ano).
Schedule::command('activitylog:clean --days=365')->weekly();

// LGPD: áudios de chamada (contêm o nome abreviado) não ficam guardados.
Schedule::call(fn () => \App\Services\Tts\SpeechAudio::purge(config('tts.cache_hours')))->hourly()->name('tts-purge');
