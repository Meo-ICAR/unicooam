<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fornitore;
use App\Models\PROFORMA\Clienti;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Unico\Core\Models\Company;

class AnagraficheApiController extends Controller
{
    /**
     * Agenti e collaboratori (tabella fornitoris) di una società, per unicogdpr: nomine privacy dei collaboratori della rete OAM.
     * Stessa chiave X-Api-Key dell'organigramma. Parametro `partita_iva` (solo della società indicata). Restituisce solo gli agenti
     * attivi (con l'indicatore `dipendente`, perché chi importa decida se tenerli). Partita IVA e codice fiscale servono a
     * identificare l'agente nelle nomine.
     */
    public function agenti(Request $request): JsonResponse
    {
        $rows = Fornitore::query()
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->tap(fn (Builder $query) => $this->forCompany($query, $request))
            ->orderBy('id')
            ->get()
            ->map(fn (Fornitore $agente): array => [
                'id' => $agente->getKey(),
                'nominativo' => $agente->name,
                'partita_iva' => $agente->piva,
                'codice_fiscale' => $agente->cf,
                'email' => $agente->email,
                'pec' => $agente->pec,
                'telefono' => $agente->tel,
                'indirizzo' => $agente->indirizzo,
                'cap' => $agente->cap,
                'comune' => $agente->comune,
                'provincia' => $agente->prov,
                'data_contratto' => $agente->stipulated_at?->toDateString(),
                'attivo' => (bool) $agente->is_active,
                'dipendente' => (bool) $agente->isdipendente,
            ])->values();

        return $this->response('agenti', $rows);
    }

    /**
     * Mandatari (banche e finanziarie, tabella clientis) di una società, per unicogdpr: titolari o contitolari dei dati. Solo quelli attivi, esclusi
     * scaduti e receduti; i fittizi restano con il loro indicatore.
     */
    public function mandatari(Request $request): JsonResponse
    {
        $rows = Clienti::query()
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('status')->orWhereNotIn('status', ['SCADUTO', 'RECEDUTO']))
            ->tap(fn (Builder $query) => $this->forCompany($query, $request))
            ->orderBy('id')
            ->get()
            ->map(fn (Clienti $mandatario): array => [
                'id' => $mandatario->getKey(),
                'denominazione' => $mandatario->name,
                'partita_iva' => $mandatario->piva,
                'email' => $mandatario->email,
                'email_dpo' => $mandatario->dpo_email,
                'email_privacy' => $mandatario->privacy_contact_email,
                'data_convenzione' => $mandatario->stipulated_at ? Carbon::parse($mandatario->stipulated_at)->toDateString() : null,
                'attivo' => (bool) $mandatario->is_active,
                'stato' => $mandatario->status,
                'fittizio' => (bool) $mandatario->is_dummy,
            ])->values();

        return $this->response('mandatari', $rows);
    }

    private function forCompany(Builder $query, Request $request): void
    {
        $validated = $request->validate(['partita_iva' => ['nullable', 'string', 'max:20']]);

        if (blank($validated['partita_iva'] ?? null)) {
            return;
        }

        $vat = preg_replace('/\D+/', '', $validated['partita_iva']);
        $companyIds = Company::query()->get(['id', 'vat_number', 'piva'])
            ->filter(fn (Company $company): bool => $vat === preg_replace('/\D+/', '', (string) ($company->vat_number ?: $company->piva))
                || $vat === preg_replace('/\D+/', '', (string) $company->piva))
            ->pluck('id');

        $query->whereIn('company_id', $companyIds);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    private function response(string $key, $rows): JsonResponse
    {
        return response()->json([
            'generato_il' => now()->toIso8601String(),
            'totale' => $rows->count(),
            $key => $rows,
        ]);
    }
}
