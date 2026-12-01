<?php

use App\Enums\Priority;
use App\Enums\Role;
use App\Models\Room;
use App\Models\ServiceQueue;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\Queue\TicketIssuer;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(RoleSeeder::class))
    ->in('Feature');

/*
| Fábricas simples para montar um município com uma UBS pronta para chamar.
*/
function makeUbs(string $tenantName = 'Município A'): array
{
    $tenant = Tenant::create(['name' => $tenantName, 'state' => 'SC', 'status' => 'ativo']);
    $unit = Unit::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => "UBS {$tenantName}"]);
    $room1 = Room::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'unit_id' => $unit->id, 'display_name' => 'Sala 1']);
    $room2 = Room::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'unit_id' => $unit->id, 'display_name' => 'Sala 2']);
    $queue = ServiceQueue::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'unit_id' => $unit->id, 'name' => 'Clínico', 'prefix' => 'N', 'priority_prefix' => 'P']);

    return compact('tenant', 'unit', 'room1', 'room2', 'queue');
}

function makeUser(Role $role, ?Tenant $tenant = null, ?Unit $unit = null): User
{
    return User::factory()->create([
        'role' => $role,
        'tenant_id' => $tenant?->id,
        'unit_id' => $unit?->id,
    ]);
}

function issue(array $ubs, string $name, Priority $priority = Priority::None, array $extra = []): Ticket
{
    return app(TicketIssuer::class)->issue($ubs['unit'], $ubs['queue'], ['name' => $name, 'priority' => $priority] + $extra);
}
