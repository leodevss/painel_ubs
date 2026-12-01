<?php

use App\Enums\Role;
use App\Livewire\Professional\Workstation;
use App\Livewire\Reception\Desk;
use App\Models\Ticket;
use Livewire\Livewire;

beforeEach(fn () => $this->ubs = makeUbs());

it('manda cada perfil para a sua tela depois do login', function (Role $role, string $path) {
    $user = makeUser($role, $this->ubs['tenant'], in_array($role, [Role::Manager, Role::SuperAdmin]) ? null : $this->ubs['unit']);
    if ($role === Role::SuperAdmin) {
        $user->update(['tenant_id' => null]);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password1'])->assertRedirect($path);
})->with([
    [Role::Reception, '/recepcao'],
    [Role::Professional, '/atendimento'],
    [Role::Coordinator, '/admin'],
    [Role::Manager, '/admin'],
    [Role::SuperAdmin, '/admin'],
]);

it('bloqueia login depois de 5 tentativas erradas', function () {
    $user = makeUser(Role::Reception, $this->ubs['tenant'], $this->ubs['unit']);
    foreach (range(1, 5) as $i) {
        $this->post('/login', ['email' => $user->email, 'password' => 'errada']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password1'])
        ->assertSessionHasErrors(['email' => 'Muitas tentativas. Tente de novo em 15 minuto(s).']);
});

it('recepção gera senha e profissional chama', function () {
    $rec = makeUser(Role::Reception, $this->ubs['tenant'], $this->ubs['unit']);
    $pro = makeUser(Role::Professional, $this->ubs['tenant'], $this->ubs['unit']);

    $this->actingAs($rec)->get('/recepcao')->assertOk()->assertSee('Nova chegada');
    Livewire::actingAs($rec)->test(Desk::class)
        ->set('name', 'Maria Souza')
        ->set('priority', 'idoso_60')
        ->call('issue')
        ->assertHasNoErrors()
        ->assertSee('P001');

    $this->actingAs($pro)->get('/atendimento')->assertOk();
    Livewire::actingAs($pro)->test(Workstation::class)
        ->set('roomId', $this->ubs['room1']->id)
        ->set('queueIds', [$this->ubs['queue']->id])
        ->call('saveSetup')
        ->call('callNext')
        ->assertSee('P001')
        ->call('start')
        ->call('finish');

    expect(Ticket::first()->status->value)->toBe('finalizado');
});

it('profissional não abre a recepção nem o painel administrativo', function () {
    $pro = makeUser(Role::Professional, $this->ubs['tenant'], $this->ubs['unit']);

    $this->actingAs($pro)->get('/recepcao')->assertForbidden();
    $this->actingAs($pro)->get('/admin')->assertForbidden();
});

it('abre todas as telas do painel administrativo para o gestor', function (string $path) {
    $this->actingAs(makeUser(Role::Manager, $this->ubs['tenant']))->get($path)->assertOk();
})->with([
    '/admin', '/admin/units', '/admin/rooms', '/admin/service-queues', '/admin/users',
    '/admin/devices', '/admin/media', '/admin/playlists', '/admin/activities', '/admin/reports',
    '/admin/units/create', '/admin/rooms/create', '/admin/users/create', '/admin/devices/create',
    '/admin/media/create', '/admin/playlists/create',
]);

it('a tela da TV abre sem login', function () {
    $this->get('/tv')->assertOk()->assertSee('Últimas chamadas');
});

it('renderiza os widgets do painel de controle', function (string $widget) {
    issue($this->ubs, 'Maria Souza');
    Livewire::actingAs(makeUser(Role::Manager, $this->ubs['tenant']))->test($widget)->assertOk();
})->with([
    \App\Filament\Widgets\TodayOverview::class,
    \App\Filament\Widgets\CallsPerHourChart::class,
    \App\Filament\Widgets\RecentCalls::class,
]);
