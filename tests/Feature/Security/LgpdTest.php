<?php

use App\Enums\Role;
use App\Models\Call;
use App\Models\PatientVisit;
use App\Models\Ticket;
use App\Services\Queue\CallService;
use Illuminate\Support\Carbon;

it('anonimiza pacientes depois do prazo do município e mantém os números', function () {
    $ubs = makeUbs();
    $ubs['tenant']->update(['retention_days' => 30]);
    $pro = makeUser(Role::Professional, $ubs['tenant'], $ubs['unit']);

    Carbon::setTestNow(now()->subDays(40));
    issue($ubs, 'Maria Antiga', extra: ['document' => '123.456.789-00']);
    app(CallService::class)->callNext($pro, $ubs['room1'], [$ubs['queue']->id]);
    Carbon::setTestNow();

    issue($ubs, 'Pedro Recente');

    $this->artisan('ubs:anonimizar')->assertSuccessful();

    $old = PatientVisit::withoutGlobalScopes()->orderBy('id')->first();
    expect($old->name)->toBe(PatientVisit::ANONYMIZED_NAME)
        ->and($old->document)->toBeNull()
        ->and($old->anonymized_at)->not->toBeNull()
        ->and(Call::withoutGlobalScopes()->first()->display_name)->toBeNull()
        ->and(Ticket::withoutGlobalScopes()->count())->toBe(2)
        ->and(PatientVisit::withoutGlobalScopes()->where('name', 'Pedro Recente')->exists())->toBeTrue();
});

it('registra na auditoria quem chamou', function () {
    $ubs = makeUbs();
    $pro = makeUser(Role::Professional, $ubs['tenant'], $ubs['unit']);
    issue($ubs, 'Maria Souza');

    app(CallService::class)->callNext($pro, $ubs['room1'], [$ubs['queue']->id]);

    $this->assertDatabaseHas('activity_log', ['description' => 'chamou', 'causer_id' => $pro->id]);
});

it('a sala não pode ter nome de especialidade', function () {
    $ubs = makeUbs();
    $this->actingAs(makeUser(Role::Coordinator, $ubs['tenant'], $ubs['unit']));

    \Livewire\Livewire::test(\App\Filament\Resources\Rooms\Pages\CreateRoom::class)
        ->fillForm(['unit_id' => $ubs['unit']->id, 'display_name' => 'Sala de Vacina'])
        ->call('create')
        ->assertHasFormErrors(['display_name']);
});
