<?php

namespace Database\Seeders;

use App\Enums\CallMode;
use App\Enums\Role;
use App\Enums\TenantStatus;
use App\Models\Device;
use App\Models\Room;
use App\Models\ServiceQueue;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Dados para demonstração e para a UBS piloto.
 * As senhas geradas ficam em storage/app/private/credenciais-iniciais.txt (troque no primeiro acesso).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $lines = ['Painel UBS - credenciais iniciais ('.now()->format('d/m/Y H:i').')', 'Troque as senhas no primeiro acesso e apague este arquivo.', ''];
        $make = function (array $attrs) use (&$lines) {
            $password = Str::password(12, symbols: false);
            $user = User::updateOrCreate(['email' => $attrs['email']], $attrs + ['password' => $password, 'active' => true]);
            $lines[] = str_pad($user->role->label(), 22).str_pad($user->email, 38).$password;

            return $user;
        };

        $make(['name' => 'LewSoft (suporte)', 'email' => 'admin@lewsoft.com.br', 'role' => Role::SuperAdmin]);

        $tenant = Tenant::firstOrCreate(['name' => 'Município Demonstração'], [
            'state' => 'SC', 'status' => TenantStatus::Trial, 'plan' => 'piloto', 'retention_days' => 30,
        ]);

        $unit = Unit::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'UBS Centro'],
            ['address' => 'Rua Principal, 100 - Centro', 'call_mode' => CallMode::Both],
        );

        $rooms = collect([
            ['Sala 1', 'Triagem'], ['Sala 2', 'Clínico geral'], ['Sala 3', 'Clínico geral'],
            ['Sala 4', 'Vacina'], ['Sala 5', 'Odontologia'],
        ])->mapWithKeys(fn ($r, $i) => [$r[0] => Room::withoutGlobalScopes()->firstOrCreate(
            ['unit_id' => $unit->id, 'display_name' => $r[0]],
            ['tenant_id' => $tenant->id, 'internal_type' => $r[1], 'sort' => $i],
        )]);

        foreach ([['Triagem', 'T', 'P', 'Sala 1'], ['Clínico geral', 'C', 'CP', null], ['Vacina', 'V', 'VP', 'Sala 4'], ['Odontologia', 'O', 'OP', 'Sala 5']] as $i => [$name, $prefix, $pref, $room]) {
            ServiceQueue::withoutGlobalScopes()->firstOrCreate(
                ['unit_id' => $unit->id, 'name' => $name],
                ['tenant_id' => $tenant->id, 'prefix' => $prefix, 'priority_prefix' => $pref, 'default_room_id' => $room ? $rooms[$room]->id : null, 'sort' => $i],
            );
        }

        $base = ['tenant_id' => $tenant->id];
        $make($base + ['name' => 'Gestor(a) da Secretaria', 'email' => 'gestor@demo.painelubs', 'role' => Role::Manager]);
        $make($base + ['name' => 'Coordenador(a) UBS Centro', 'email' => 'coordenador@demo.painelubs', 'role' => Role::Coordinator, 'unit_id' => $unit->id]);
        $make($base + ['name' => 'Recepção UBS Centro', 'email' => 'recepcao@demo.painelubs', 'role' => Role::Reception, 'unit_id' => $unit->id]);
        $make($base + ['name' => 'Dra. Ana (clínica)', 'email' => 'medica@demo.painelubs', 'role' => Role::Professional, 'unit_id' => $unit->id]);
        $make($base + ['name' => 'Enf. Carlos (triagem)', 'email' => 'enfermeiro@demo.painelubs', 'role' => Role::Professional, 'unit_id' => $unit->id]);

        $device = Device::withoutGlobalScopes()->firstOrNew(['unit_id' => $unit->id, 'name' => 'TV sala de espera']);
        $device->fill(['tenant_id' => $tenant->id, 'type' => 'tv', 'token_hash' => $device->token_hash ?? Device::hashToken(Str::random(64))])->save();
        $token = $device->issueToken();

        $lines[] = '';
        $lines[] = 'Link de vinculação da TV demo: '.$device->pairingUrl($token);

        $file = storage_path('app/private/credenciais-iniciais.txt');
        File::ensureDirectoryExists(dirname($file));
        File::put($file, implode(PHP_EOL, $lines).PHP_EOL);
        @chmod($file, 0600);

        $this->command?->info('Credenciais salvas em '.$file);
    }
}
