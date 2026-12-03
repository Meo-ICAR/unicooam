<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Autentica le chiamate che leggono l'organigramma (es. unicogdpr) con una chiave dedicata nell'intestazione X-Api-Key
 * (`services.organigramma.api_key`, ORGANIGRAMMA_API_KEY), distinta da quella del bridge di UnicoBPM.
 * Senza chiave configurata il servizio è spento (503): mai aperto per dimenticanza.
 */
class VerifyOrganigrammaKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.organigramma.api_key');

        if ($expected === '') {
            Log::error('API organigramma disabilitata: ORGANIGRAMMA_API_KEY non configurata.');

            throw new HttpException(503, 'Servizio non configurato.');
        }

        if (! hash_equals($expected, (string) $request->header('X-Api-Key', ''))) {
            Log::warning('Accesso all\'API organigramma rifiutato: chiave mancante o non valida.', ['path' => $request->path()]);

            throw new HttpException(401, 'Non autorizzato.');
        }

        return $next($request);
    }
}
