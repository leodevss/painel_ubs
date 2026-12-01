<?php

use App\Enums\Role;
use App\Models\Device;
use App\Services\Queue\CallService;
use App\Services\Tts\SpeechAudio;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    File::deleteDirectory(SpeechAudio::directory());
    config(['tts.driver' => 'azure', 'tts.azure.key' => 'chave-teste', 'tts.azure.region' => 'brazilsouth', 'tts.azure.voice' => 'pt-BR-FranciscaNeural']);
    Http::fake(['*.tts.speech.microsoft.com/*' => Http::response('MP3FALSO', 200)]);

    $this->ubs = makeUbs();
    issue($this->ubs, 'Maria Souza');
    $pro = makeUser(Role::Professional, $this->ubs['tenant'], $this->ubs['unit']);
    $this->call = app(CallService::class)->callNext($pro, $this->ubs['room1'], [$this->ubs['queue']->id])->calls()->first();

    $device = Device::withoutGlobalScopes()->create(['tenant_id' => $this->ubs['tenant']->id, 'unit_id' => $this->ubs['unit']->id, 'name' => 'TV', 'token_hash' => 'x']);
    $this->auth = ['Authorization' => 'Bearer '.$device->issueToken()];
});

afterEach(fn () => File::deleteDirectory(SpeechAudio::directory()));

it('entrega o MP3 da chamada com a voz da nuvem e reaproveita o cache', function () {
    $this->getJson('/tv/api/calls', $this->auth)->assertJsonPath('calls.0.audio', '/tv/api/speech/'.$this->call->id);

    $this->get('/tv/api/speech/'.$this->call->id, $this->auth)->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    $this->get('/tv/api/speech/'.$this->call->id, $this->auth)->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn ($r) => str_contains($r->body(), 'pt-BR-FranciscaNeural') && str_contains($r->body(), 'Maria S., senha N 1, por favor, compareça à Sala 1.'));
});

it('TV de outra UBS não baixa o áudio', function () {
    $outra = makeUbs('Município B');
    $device = Device::withoutGlobalScopes()->create(['tenant_id' => $outra['tenant']->id, 'unit_id' => $outra['unit']->id, 'name' => 'TV B', 'token_hash' => 'y']);

    $this->get('/tv/api/speech/'.$this->call->id, ['Authorization' => 'Bearer '.$device->issueToken()])->assertNotFound();
});

it('se a nuvem falhar, responde 503 e a TV usa a voz do navegador', function () {
    config(['tts.driver' => 'google', 'tts.google.key' => 'chave-teste', 'tts.google.voice' => 'pt-BR-Neural2-A']);
    Http::fake(['texttospeech.googleapis.com/*' => Http::response('erro', 500)]);

    $this->get('/tv/api/speech/'.$this->call->id, $this->auth)->assertStatus(503);
});

it('sem chave configurada, fica na voz do navegador', function () {
    config(['tts.azure.key' => null]);

    $this->getJson('/tv/api/calls', $this->auth)->assertJsonPath('calls.0.audio', null);
});
