<?php

namespace App\Console\Commands;

use App\Models\Call;
use App\Models\PatientVisit;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * LGPD: apaga nome, nome social e documento das chegadas mais antigas que o prazo
 * do município. Senhas, horários e números continuam valendo para os relatórios.
 */
class AnonymizeVisits extends Command
{
    protected $signature = 'ubs:anonimizar {--dry-run : Só mostra quantos registros seriam anonimizados}';

    protected $description = 'Anonimiza dados de pacientes após o prazo de retenção de cada município';

    public function handle(): int
    {
        $total = 0;

        foreach (Tenant::all() as $tenant) {
            $limit = now()->subDays(max(1, $tenant->retention_days))->startOfDay();

            $visits = PatientVisit::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->whereNull('anonymized_at')
                ->where('arrived_at', '<', $limit);

            $count = $visits->count();
            $total += $count;

            if ($count === 0 || $this->option('dry-run')) {
                $this->line("{$tenant->name}: {$count}");

                continue;
            }

            DB::transaction(function () use ($visits, $tenant, $limit) {
                $visits->update([
                    'name' => PatientVisit::ANONYMIZED_NAME,
                    'social_name' => null,
                    'document' => null,
                    'anonymized_at' => now(),
                ]);

                Call::withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->where('called_at', '<', $limit)
                    ->whereNotNull('display_name')
                    ->update(['display_name' => null]);
            });

            activity('lgpd')->withProperties(['tenant_id' => $tenant->id, 'registros' => $count])
                ->log('dados de pacientes anonimizados');

            $this->info("{$tenant->name}: {$count} anonimizados");
        }

        $this->info("Total: {$total}");

        return self::SUCCESS;
    }
}
