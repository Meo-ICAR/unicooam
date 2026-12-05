<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NomineSyncService;
use Illuminate\Http\JsonResponse;
use Throwable;

class NomineStatoApiController extends Controller
{
    /**
     * Stato dell'invio delle nomine, letto da unicogdpr per mostrarlo in dashboard. Solo conteggi e righe senza dati di contatto.
     * Per ora è l'anteprima (nessun invio avviato): `invio_attivo` è falso.
     */
    public function index(NomineSyncService $service): JsonResponse
    {
        try {
            $plan = $service->plan($service->fetch());
        } catch (Throwable) {
            return response()->json(['message' => 'unicogdpr non raggiungibile.'], 502);
        }

        return response()->json([
            'invio_attivo' => false,
            'riepilogo' => $service->summary($plan),
            'nomine' => array_map(fn (array $r): array => [
                'id' => $r['id'], 'nome' => $r['nome'], 'azione' => $r['azione'],
            ], $plan),
        ]);
    }
}
