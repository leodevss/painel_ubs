<?php

use App\Enums\CallMode;
use App\Enums\Role;
use App\Services\Queue\CallService;

beforeEach(function () {
    $this->ubs = makeUbs();
    $this->pro = makeUser(Role::Professional, $this->ubs['tenant'], $this->ubs['unit']);
    $this->callNext = fn () => app(CallService::class)
        ->callNext($this->pro, $this->ubs['room1'], [$this->ubs['queue']->id])
        ->calls()->latest('id')->first();
});

it('mostra nome abreviado e senha, nunca o nome completo', function () {
    issue($this->ubs, 'Maria da Silva Souza');
    $call = ($this->callNext)();

    expect($call->display_name)->toBe('MARIA S.')
        ->and($call->display_code)->toBe('N001');
});

it('usa o nome social quando preenchido', function () {
    issue($this->ubs, 'Nome de Registro', extra: ['social_name' => 'Luana Prado']);

    expect(($this->callNext)()->display_name)->toBe('LUANA P.');
});

it('paciente que pediu só senha não tem nome na TV', function () {
    issue($this->ubs, 'Maria Souza', extra: ['only_ticket' => true]);
    $call = ($this->callNext)();

    expect($call->display_name)->toBeNull()->and($call->display_code)->toBe('N001');
});

it('no modo só senha nenhum nome aparece', function () {
    $this->ubs['unit']->update(['call_mode' => CallMode::Ticket]);
    issue($this->ubs, 'Maria Souza');

    expect(($this->callNext)()->display_name)->toBeNull();
});

it('no modo nome mostra a senha apenas quando há homônimo na fila', function () {
    $this->ubs['unit']->update(['call_mode' => CallMode::Name]);
    issue($this->ubs, 'Maria Souza');
    issue($this->ubs, 'Maria Santos');
    issue($this->ubs, 'Pedro Lima');

    $first = ($this->callNext)();
    ($this->callNext)(); // finaliza a primeira Maria e chama a segunda
    $third = ($this->callNext)();

    expect($first->display_code)->toBe('N001')   // havia outra "MARIA S." na fila
        ->and($third->display_name)->toBe('PEDRO L.')
        ->and($third->display_code)->toBeNull();
});

it('a fala da TV soletra a senha e cita a sala', function () {
    issue($this->ubs, 'Maria Souza');
    $payload = \App\Services\Tv\CallPayload::make(($this->callNext)());

    expect($payload['speech'])->toBe('Maria S., senha N 1, por favor, compareça à Sala 1.')
        ->and($payload)->not->toHaveKey('document');
});

it('monta a frase com o artigo certo para a sala', function () {
    $p = app(\App\Services\Queue\CallPresenter::class);

    expect($p->speech(null, 'T002', 'Consultório 1'))->toBe('Senha T 2, por favor, compareça ao Consultório 1.')
        ->and($p->speech('JOSÉ A.', null, 'Sala 3'))->toBe('José A., por favor, compareça à Sala 3.')
        ->and($p->speech('ANA L.', 'CP014', 'Guichê 2'))->toBe('Ana L., senha C P 14, por favor, compareça ao Guichê 2.');
});
