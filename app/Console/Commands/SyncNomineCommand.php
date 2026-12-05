<?php

namespace App\Console\Commands;

use App\Services\NomineSyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncNomineCommand extends Command
{
    protected $signature = 'nomine:sync';

    protected $description = 'Anteprima delle richieste di nomina privacy per lo scadenziario, lette da unicogdpr (non crea richieste né invia email)';

    public function handle(NomineSyncService $service): int
    {
        try {
            $plan = $service->plan($service->fetch());
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Nomina', 'Soggetto', 'Azione', 'Software', 'Allegati'], array_map(
            fn (array $r): array => [$r['nome'], $r['soggetto'], $r['azione'], $r['fornitore_software'] ? 'sì' : '', $r['allegati']],
            $plan,
        ));

        foreach ($service->summary($plan) as $label => $value) {
            $this->line("{$label}: {$value}");
        }

        $this->comment('Solo anteprima: nessuna richiesta creata, nessuna email inviata.');

        return self::SUCCESS;
    }
}
