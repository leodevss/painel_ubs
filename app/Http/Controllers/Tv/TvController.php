<?php

namespace App\Http\Controllers\Tv;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\Device;
use App\Models\Playlist;
use App\Services\Tts\SpeechAudio;
use App\Services\Tv\CallPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * API da TV. A TV nunca recebe cadastro: só o que vai para a tela.
 */
class TvController extends Controller
{
    /** Página da TV (sem login de pessoa; o token fica salvo no próprio aparelho). */
    public function page()
    {
        return view('tv.show', [
            'reverb' => [
                'key' => config('broadcasting.connections.reverb.key'),
                'host' => env('REVERB_PUBLIC_HOST', request()->getHost()),
                'port' => (int) env('REVERB_PUBLIC_PORT', 443),
                'scheme' => env('REVERB_PUBLIC_SCHEME', 'https'),
            ],
        ]);
    }

    /** Configuração da UBS para a TV. */
    public function config(Request $request): JsonResponse
    {
        $device = $this->device($request);
        $unit = $device->unit;

        return response()->json([
            'device' => ['id' => $device->id, 'name' => $device->name],
            'unit' => [
                'id' => $unit->id,
                'name' => $unit->name,
                'logo' => $unit->tenant->logoUrl(),
                'tenant' => $unit->tenant->name,
            ],
            'voice' => [
                'rate' => $unit->voice_rate,
                'volume' => $unit->voice_volume,
                'repeat' => $unit->voice_repeat,
            ],
            'display_seconds' => $unit->call_display_seconds,
            'channel' => 'unit.'.$unit->id,
        ]);
    }

    /**
     * Chamadas recentes. Serve como reserva quando o WebSocket cai (polling)
     * e para recuperar as chamadas perdidas ao reconectar.
     */
    public function calls(Request $request): JsonResponse
    {
        $device = $this->device($request);
        $after = (int) $request->query('after', 0);

        $calls = Call::query()
            ->where('unit_id', $device->unit_id)
            ->where('called_at', '>=', now()->subHours(12))
            ->when($after > 0, fn ($q) => $q->where('id', '>', $after))
            ->with('room')
            ->latest('id')
            ->limit($after > 0 ? 20 : 5)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'calls' => $calls->map(fn (Call $c) => CallPayload::make($c)),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /** Lista de vídeos/imagens com hash, para a TV baixar só o que mudou. */
    public function playlist(Request $request): JsonResponse
    {
        $device = $this->device($request);

        $items = Playlist::query()
            ->activeFor($device->unit)
            ->with(['items.media' => fn ($q) => $q->where('active', true)])
            ->orderBy('id')
            ->get()
            ->flatMap->items
            ->filter(fn ($item) => $item->media !== null)
            ->map(fn ($item) => [
                'id' => $item->media->id,
                'title' => $item->media->title,
                'kind' => $item->media->kind->value,
                'url' => $item->media->url(),
                'hash' => $item->media->hash,
                'size' => $item->media->size,
                'seconds' => $item->media->kind->value === 'imagem' ? $item->image_seconds : null,
            ])
            ->values();

        $device->forceFill(['media_expected' => $items->pluck('id')->unique()->count()])->saveQuietly();

        return response()->json(['items' => $items]);
    }

    /** Áudio da chamada com a voz da nuvem. Só chamadas recentes da própria UBS. */
    public function speech(Request $request, int $call, SpeechAudio $audio)
    {
        $device = $this->device($request);

        $call = Call::query()
            ->where('unit_id', $device->unit_id)
            ->where('called_at', '>=', now()->subHours(2))
            ->with('room', 'unit')
            ->findOrFail($call);

        try {
            $path = $audio->pathFor(CallPayload::make($call)['speech'], $call->unit->voice_rate);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Voz indisponível; use a do navegador.'], 503);
        }

        return response()->file($path, [
            'Content-Type' => str_ends_with($path, '.wav') ? 'audio/wav' : 'audio/mpeg',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** A TV informa versão e quantos vídeos já tem guardados. */
    public function heartbeat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'version' => ['nullable', 'string', 'max:20'],
            'media_cached' => ['nullable', 'integer', 'min:0', 'max:65000'],
        ]);

        $this->device($request)->forceFill([
            'version' => $data['version'] ?? null,
            'media_cached' => $data['media_cached'] ?? 0,
            'last_seen_at' => now(),
        ])->saveQuietly();

        return response()->json(['ok' => true]);
    }

    /**
     * Autoriza o canal privado da UBS para a TV (protocolo Pusher/Reverb).
     * A TV só pode assinar o canal da sua própria UBS.
     */
    public function broadcastingAuth(Request $request): JsonResponse
    {
        $device = $this->device($request);

        $data = $request->validate([
            'socket_id' => ['required', 'string', 'regex:/^\d+\.\d+$/'],
            'channel_name' => ['required', 'string', Rule::in(['private-unit.'.$device->unit_id])],
        ]);

        $key = config('broadcasting.connections.reverb.key');
        $secret = config('broadcasting.connections.reverb.secret');
        $signature = hash_hmac('sha256', $data['socket_id'].':'.$data['channel_name'], $secret);

        return response()->json(['auth' => $key.':'.$signature]);
    }

    private function device(Request $request): Device
    {
        return $request->attributes->get('device');
    }
}
