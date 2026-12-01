<?php

use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Services\Queue\CallService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->ubs = makeUbs();
    $this->pro = makeUser(Role::Professional, $this->ubs['tenant'], $this->ubs['unit']);
    $this->calls = app(CallService::class);
    $this->next = fn () => $this->calls->callNext($this->pro, $this->ubs['room1'], [$this->ubs['queue']->id]);
});

it('gera senhas N e P com numeração própria', function () {
    expect(issue($this->ubs, 'Ana Lima')->code)->toBe('N001')
        ->and(issue($this->ubs, 'Bia Reis')->code)->toBe('N002')
        ->and(issue($this->ubs, 'Seu João', Priority::Elderly60)->code)->toBe('P001');
});

it('reinicia a numeração a cada dia', function () {
    issue($this->ubs, 'Ana Lima');
    Carbon::setTestNow(now()->addDay());
    expect(issue($this->ubs, 'Bia Reis')->code)->toBe('N001');
    Carbon::setTestNow();
});

it('chama 80+ antes das demais prioridades e prioridades antes dos demais, respeitando a chegada', function () {
    $normal1 = issue($this->ubs, 'Normal Um');
    Carbon::setTestNow(now()->addMinute());
    $p60 = issue($this->ubs, 'Idosa Sessenta', Priority::Elderly60);
    Carbon::setTestNow(now()->addMinute());
    $gest = issue($this->ubs, 'Gestante Dois', Priority::Pregnant);
    Carbon::setTestNow(now()->addMinute());
    $p80 = issue($this->ubs, 'Idoso Oitenta', Priority::Elderly80);
    Carbon::setTestNow(now()->addMinute());
    $normal2 = issue($this->ubs, 'Normal Dois');
    Carbon::setTestNow();

    $order = collect(range(1, 5))->map(fn () => ($this->next)()->id)->all();

    expect($order)->toBe([$p80->id, $p60->id, $gest->id, $normal1->id, $normal2->id]);
});

it('nunca chama o mesmo paciente para duas salas', function () {
    $a = issue($this->ubs, 'Paciente A');
    $b = issue($this->ubs, 'Paciente B');
    $outro = makeUser(Role::Professional, $this->ubs['tenant'], $this->ubs['unit']);

    $first = $this->calls->callNext($this->pro, $this->ubs['room1'], [$this->ubs['queue']->id]);
    $second = $this->calls->callNext($outro, $this->ubs['room2'], [$this->ubs['queue']->id]);

    expect($first->id)->toBe($a->id)
        ->and($second->id)->toBe($b->id)
        ->and($this->calls->callNext($outro, $this->ubs['room2'], [$this->ubs['queue']->id]))->toBeNull();
});

it('respeita a sala de destino escolhida na recepção', function () {
    $paraSala2 = app(\App\Services\Queue\TicketIssuer::class)
        ->issue($this->ubs['unit'], $this->ubs['queue'], ['name' => 'Para Sala Dois'], null, $this->ubs['room2']);

    expect(($this->next)())->toBeNull();

    $outro = makeUser(Role::Professional, $this->ubs['tenant'], $this->ubs['unit']);
    expect($this->calls->callNext($outro, $this->ubs['room2'], [$this->ubs['queue']->id])->id)->toBe($paraSala2->id);
});

it('chamar o próximo finaliza o atendimento atual da sala', function () {
    $a = issue($this->ubs, 'Paciente A');
    issue($this->ubs, 'Paciente B');

    ($this->next)();
    ($this->next)();

    expect($a->fresh()->status)->toBe(TicketStatus::Finished);
});

it('limita as rechamadas e permite marcar ausência', function () {
    issue($this->ubs, 'Paciente A');
    $t = ($this->next)();

    $this->calls->recall($this->pro, $t);
    $this->calls->recall($this->pro, $t->fresh());

    expect(fn () => $this->calls->recall($this->pro, $t->fresh()))->toThrow(RuntimeException::class);

    $this->calls->markAbsent($this->pro, $t->fresh());
    expect($t->fresh()->status)->toBe(TicketStatus::Absent)
        ->and($t->calls()->count())->toBe(3);
});

it('encaminha para outra fila mantendo a senha', function () {
    $vacina = \App\Models\ServiceQueue::withoutGlobalScopes()->create([
        'tenant_id' => $this->ubs['tenant']->id, 'unit_id' => $this->ubs['unit']->id, 'name' => 'Vacina', 'prefix' => 'V', 'priority_prefix' => 'VP',
    ]);
    issue($this->ubs, 'Paciente A');
    $t = ($this->next)();

    $child = $this->calls->forward($this->pro, $t, $vacina, $this->ubs['room2']);

    expect($t->fresh()->status)->toBe(TicketStatus::Forwarded)
        ->and($child->code)->toBe($t->code)
        ->and($child->status)->toBe(TicketStatus::Waiting)
        ->and($child->target_room_id)->toBe($this->ubs['room2']->id);
});
