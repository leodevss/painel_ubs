<?php

use App\Enums\Role;
use App\Models\Device;
use App\Models\PatientVisit;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Unit;
use App\Services\Queue\CallService;

beforeEach(function () {
    $this->a = makeUbs('Município A');
    $this->b = makeUbs('Município B');
    issue($this->a, 'Paciente de A');
    issue($this->b, 'Paciente de B');
});

it('usuário de um município nunca vê dados de outro', function () {
    $this->actingAs(makeUser(Role::Manager, $this->a['tenant']));

    expect(Unit::pluck('id')->all())->toBe([$this->a['unit']->id])
        ->and(Room::count())->toBe(2)
        ->and(Ticket::count())->toBe(1)
        ->and(PatientVisit::pluck('name')->all())->toBe(['Paciente de A']);
});

it('coordenador só enxerga a própria UBS', function () {
    $outraUbs = Unit::withoutGlobalScopes()->create(['tenant_id' => $this->a['tenant']->id, 'name' => 'UBS Bairro']);
    $coord = makeUser(Role::Coordinator, $this->a['tenant'], $this->a['unit']);

    expect(Unit::query()->visibleTo($coord)->pluck('id')->all())->toBe([$this->a['unit']->id])
        ->and($coord->canAccessUnit($outraUbs))->toBeFalse()
        ->and($coord->canAccessUnit($this->b['unit']))->toBeFalse();
});

it('profissional não consegue chamar fila de outro município', function () {
    $pro = makeUser(Role::Professional, $this->a['tenant'], $this->a['unit']);

    expect(app(CallService::class)->callNext($pro, $this->a['room1'], [$this->b['queue']->id]))->toBeNull();
});

it('TV só recebe chamadas e canal da própria UBS', function () {
    $proB = makeUser(Role::Professional, $this->b['tenant'], $this->b['unit']);
    app(CallService::class)->callNext($proB, $this->b['room1'], [$this->b['queue']->id]);

    $device = Device::withoutGlobalScopes()->create([
        'tenant_id' => $this->a['tenant']->id, 'unit_id' => $this->a['unit']->id, 'name' => 'TV A', 'token_hash' => 'x',
    ]);
    $token = $device->issueToken();
    $auth = ['Authorization' => "Bearer {$token}"];

    $this->getJson('/tv/api/calls', $auth)->assertOk()->assertJsonCount(0, 'calls');

    $this->postJson('/tv/api/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => 'private-unit.'.$this->b['unit']->id], $auth)
        ->assertUnprocessable();

    $this->postJson('/tv/api/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => 'private-unit.'.$this->a['unit']->id], $auth)
        ->assertOk()->assertJsonStructure(['auth']);
});

it('token revogado ou inválido é recusado', function () {
    $device = Device::withoutGlobalScopes()->create([
        'tenant_id' => $this->a['tenant']->id, 'unit_id' => $this->a['unit']->id, 'name' => 'TV A', 'token_hash' => 'x',
    ]);
    $token = $device->issueToken();

    $this->getJson('/tv/api/config', ['Authorization' => 'Bearer errado'])->assertUnauthorized();

    $device->update(['revoked_at' => now()]);
    $this->getJson('/tv/api/config', ['Authorization' => "Bearer {$token}"])->assertUnauthorized();
});
