<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Autentica unicogdpr sullo stato delle nomine con X-Api-Key (`services.nomine.stato_api_key`). Senza chiave configurata: 503. */
class VerifyNomineStatoKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.nomine.stato_api_key');

        if ($expected === '') {
            Log::error('API stato nomine disabilitata: NOMINE_STATO_API_KEY non configurata.');

            throw new HttpException(503, 'Servizio non configurato.');
        }

        if (! hash_equals($expected, (string) $request->header('X-Api-Key', ''))) {
            Log::warning('Accesso all\'API stato nomine rifiutato.', ['path' => $request->path()]);

            throw new HttpException(401, 'Non autorizzato.');
        }

        return $next($request);
    }
}
