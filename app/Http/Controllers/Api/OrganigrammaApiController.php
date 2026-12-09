<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Unico\Core\Models\Company;

class OrganigrammaApiController extends Controller
{
    /**
     * Consumato da unicogdpr (app separata, altro server) per aggiornare l'organigramma di una società: unicogdpr non legge il
     * database di questa app, chiede qui. Contiene dati personali dei dipendenti e dei consulenti, quindi serve la chiave
     * X-Api-Key dedicata (ORGANIGRAMMA_API_KEY). Restituisce i dati di iscrizione OAM, necessari a compilare le nomine dei dipendenti che sono anche agenti; non
     * restituisce codici fiscali né altri dati non necessari alla privacy (minimizzazione, art. 5 GDPR).
     *
     * Parametri: `partita_iva` (solo della società indicata), `aggiornati_dal` (data o data e ora: solo i record modificati da
     * allora, per la sincronizzazione periodica), `con_eliminati=1` (include anche i record eliminati, con `eliminato` vero, perché
     * chi importa possa rimuoverli).
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'partita_iva' => ['nullable', 'string', 'max:20'],
            'aggiornati_dal' => ['nullable', 'date'],
            'con_eliminati' => ['nullable', 'boolean'],
        ]);

        $query = Employee::query()
            ->with(['branch:id,name,city', 'employer:id,name,vat_number'])
            ->orderBy('id');

        if ($request->boolean('con_eliminati')) {
            $query->withTrashed();
        }

        if (filled($validated['partita_iva'] ?? null)) {
            $vat = preg_replace('/\D+/', '', $validated['partita_iva']);
            $companyIds = Company::query()->get(['id', 'vat_number', 'piva'])
                ->filter(fn (Company $company): bool => $vat === preg_replace('/\D+/', '', (string) ($company->vat_number ?: $company->piva))
                    || $vat === preg_replace('/\D+/', '', (string) $company->piva))
                ->pluck('id');

            $query->whereIn('company_id', $companyIds);
        }

        if (filled($validated['aggiornati_dal'] ?? null)) {
            $query->where(fn (Builder $q) => $q
                ->where('updated_at', '>=', $validated['aggiornati_dal'])
                ->orWhere('deleted_at', '>=', $validated['aggiornati_dal']));
        }

        $roleTypes = EmployeeType::query()->get(['name', 'code', 'description'])->keyBy('name');
        $companies = Company::query()->get(['id', 'name', 'vat_number', 'piva'])->keyBy('id');

        $persone = $query->get()->map(function (Employee $employee) use ($roleTypes, $companies): array {
            $company = $companies->get($employee->company_id);

            return [
                'id' => $employee->getKey(),
                'societa' => $company === null ? null : [
                    'denominazione' => $company->name,
                    'partita_iva' => self::digits($company->vat_number ?: $company->piva),
                ],
                'nominativo' => $employee->name,
                'nome' => $employee->first_name,
                'cognome' => $employee->last_name,
                'email' => $employee->email,
                'telefono' => $employee->phone,
                'oam' => [
                    'codice' => $employee->oam_code ?: $employee->oam,
                    'nome' => $employee->oam_name,
                    'data_iscrizione' => $employee->oam_at?->toDateString(),
                    'data_cancellazione' => $employee->oam_dismissed_at?->toDateString(),
                ],
                'ivass' => [
                    'numero' => $employee->ivass,
                    'sezione' => $employee->ivass_section,
                    'data_iscrizione' => $employee->ivass_at?->toDateString(),
                    'data_cancellazione' => $employee->ivass_dismissed_at?->toDateString(),
                ],
                'ruoli' => collect($employee->employee_roles ?? [])->map(fn (string $role): array => [
                    'nome' => $role,
                    'codice' => $roleTypes->get($role)?->code,
                    'descrizione' => $roleTypes->get($role)?->description,
                ])->values()->all(),
                'esterno' => (bool) $employee->is_external,
                'datore_di_lavoro' => $employee->employer === null ? null : [
                    'id' => $employee->employer->getKey(),
                    'denominazione' => $employee->employer->name,
                    'partita_iva' => self::digits($employee->employer->vat_number),
                ],
                'sede' => $employee->branch?->name,
                'responsabile_id' => $employee->coordinated_by_id,
                'data_inizio' => $employee->hiring_date?->toDateString(),
                'data_cessazione' => $employee->termination_date?->toDateString(),
                'attivo' => (bool) $employee->is_active && $employee->termination_date === null,
                'eliminato' => $employee->trashed(),
                'aggiornato_il' => $employee->updated_at?->toIso8601String(),
            ];
        })->values();

        return response()->json([
            'generato_il' => now()->toIso8601String(),
            'totale' => $persone->count(),
            'persone' => $persone,
        ]);
    }

    private static function digits(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits === '' || $digits === null ? null : $digits;
    }
}
