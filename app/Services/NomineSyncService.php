<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Nomine privacy lette da unicogdpr e confrontate con l'organigramma, per metterle nello scadenziario. Per ora solo anteprima:
 * non crea richieste e non invia email.
 */
class NomineSyncService
{
    /**
     * Elenco delle nomine di unicogdpr (GET /api/nomine). Dati personali: la chiave resta nel .env e non si logga nulla.
     *
     * @return list<array<string, mixed>>
     */
    public function fetch(): array
    {
        $url = (string) config('services.nomine.url');
        $key = (string) config('services.nomine.key');

        if ($url === '' || $key === '') {
            throw new RuntimeException('NOMINE_API_URL e NOMINE_API_KEY non configurate.');
        }

        $response = Http::withHeaders(['X-Api-Key' => $key])->acceptJson()->timeout(30)
            ->get(rtrim($url, '/').'/api/nomine', ['partita_iva' => config('services.nomine.partita_iva')]);

        if ($response->failed()) {
            throw new RuntimeException('unicogdpr ha risposto '.$response->status().'.');
        }

        return (array) $response->json('data', []);
    }

    /**
     * Per ogni nomina dice che richiesta ci sarebbe nello scadenziario.
     * Azioni: `firmata` (niente da fare), `crea` (persona dell'organigramma da sollecitare), `fornitore` (responsabile esterno: va
     * inviato alla PEC/email del fornitore, con gli allegati se è software), `senza_soggetto` (persona non trovata in organigramma).
     *
     * @param  list<array<string, mixed>>  $nomine
     * @return list<array<string, mixed>>
     */
    public function plan(array $nomine): array
    {
        $employees = Employee::query()->withoutGlobalScopes()->whereNull('termination_date')->get(['id', 'first_name', 'last_name', 'email']);
        $byEmail = $employees->filter(fn (Employee $e): bool => filled($e->email))->keyBy(fn (Employee $e): string => Str::lower(trim((string) $e->email)));
        $byName = $employees->keyBy(fn (Employee $e): string => $this->nameKey($e->first_name.' '.$e->last_name));

        return array_map(function (array $nomina) use ($byEmail, $byName): array {
            $soggetto = (array) ($nomina['soggetto'] ?? []);
            $employee = null;
            $azione = 'firmata';

            if (empty($nomina['firmata'])) {
                if (($soggetto['tipo'] ?? null) === 'fornitore') {
                    $azione = 'fornitore';
                } else {
                    $employee = $byEmail[Str::lower(trim((string) ($soggetto['email'] ?? '')))] ?? $byName[$this->nameKey((string) ($soggetto['nome'] ?? ''))] ?? null;
                    $azione = $employee ? 'crea' : 'senza_soggetto';
                }
            }

            return [
                'id' => $nomina['id'] ?? null,
                'nome' => $nomina['nome'] ?? null,
                'tipo' => $nomina['tipo'] ?? null,
                'soggetto' => $soggetto['nome'] ?? null,
                'azione' => $azione,
                'employee_id' => $employee?->id,
                'fornitore_software' => (bool) ($nomina['fornitore_software'] ?? false),
                'allegati' => count((array) ($nomina['allegati'] ?? [])),
            ];
        }, $nomine);
    }

    /**
     * Conteggi per lo stato esposto a unicogdpr.
     *
     * @param  list<array<string, mixed>>  $plan
     * @return array<string, int>
     */
    public function summary(array $plan): array
    {
        $count = fn (string $azione): int => count(array_filter($plan, fn (array $row): bool => $row['azione'] === $azione));

        return [
            'totale' => count($plan),
            'firmate' => $count('firmata'),
            'da_inviare_persone' => $count('crea'),
            'da_inviare_fornitori' => $count('fornitore'),
            'senza_soggetto' => $count('senza_soggetto'),
        ];
    }

    private function nameKey(string $name): string
    {
        $words = preg_split('/\s+/', Str::lower(Str::ascii(trim($name)))) ?: [];
        sort($words);

        return implode(' ', $words);
    }
}
