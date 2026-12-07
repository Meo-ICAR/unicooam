<?php

use App\Http\Controllers\Api\AnagraficheApiController;
use App\Http\Controllers\Api\CheckStatusApiController;
use App\Http\Controllers\Api\DocumentScheduleSyncApiController;
use App\Http\Controllers\Api\ModelFieldsApiController;
use App\Http\Controllers\Api\ModelFieldValueApiController;
use App\Http\Controllers\Api\NomineStatoApiController;
use App\Http\Controllers\Api\OrganigrammaApiController;
use App\Http\Controllers\Api\ProducerLookupApiController;
use App\Http\Controllers\Api\ProducerTrainingSummaryApiController;
use App\Http\Controllers\Api\UserLookupApiController;
use App\Http\Middleware\VerifyNomineStatoKey;
use App\Http\Middleware\VerifyOrganigrammaKey;
use Illuminate\Support\Facades\Route;
use Unico\Core\Bridge\Http\Middleware\CorrelationId;
use Unico\Core\Bridge\Http\Middleware\VerifyBridgeKey;

// Consumato da UnicoBPM per configurare i processi (select dei campi
// disponibili) e per scrivere un campo senza accedere direttamente ai
// modelli di questa app. Nessuna autenticazione per ora (ambiente non di
// produzione), da aggiungere prima del rilascio.
Route::get('/models/{model}/fields', [ModelFieldsApiController::class, 'show'])->name('api.models.fields');
Route::get('/models/{model}/{id}', [ModelFieldValueApiController::class, 'show'])->name('api.models.show-record');
Route::patch('/models/{model}/{id}', [ModelFieldValueApiController::class, 'update'])->name('api.models.update-field');

// Consumato da UnicoBPM per verificare se l'utente loggato ha un account anche qui.
Route::get('/users/lookup', [UserLookupApiController::class, 'show'])->name('api.users.lookup');

// Rilancia la sincronizzazione dello scadenziario documenti e invia via
// email il relativo export Excel. Nessuna autenticazione per ora (ambiente
// non di produzione), da aggiungere prima del rilascio.
Route::post('/document-schedules/sync-and-email', [DocumentScheduleSyncApiController::class, 'store'])->name('api.document-schedules.sync-and-email');

// Invia via email l'elenco dei produttori attivi con le ore di formazione
// totalizzate. Nessuna autenticazione per ora (ambiente non di produzione),
// da aggiungere prima del rilascio.
Route::post('/fornitori/training-summary-email', [ProducerTrainingSummaryApiController::class, 'store'])->name('api.fornitori.training-summary-email');

// Consumato da UnicoBPM per conoscere lo stato (valore + severity) dei controlli; è
// UnicoBPM, in base alla RACI, a decidere chi avvisare e con quale email. Nessuna
// autenticazione per ora (ambiente non di produzione), da aggiungere prima del rilascio.
Route::get('/checks', [CheckStatusApiController::class, 'index'])->name('api.checks.index');
Route::get('/checks/{command}', [CheckStatusApiController::class, 'show'])->name('api.checks.show');

// Consumato da unicoagent: dato il numero WhatsApp dice se è di un produttore (fornitore) e di quale società. Contiene dati
// personali dei produttori, quindi con la chiave X-Api-Key del bridge (BPM_BRIDGE_API_KEY): senza chiave risponde 503.
Route::middleware([CorrelationId::class, VerifyBridgeKey::class, 'throttle:300,1'])
    ->get('/produttori/lookup', [ProducerLookupApiController::class, 'show'])->name('api.produttori.lookup');

// Consumato da unicogdpr (altro server) per aggiornare periodicamente l'organigramma di una società. Contiene dati personali, quindi con la
// chiave dedicata X-Api-Key (ORGANIGRAMMA_API_KEY): senza chiave risponde 503.
Route::middleware([CorrelationId::class, VerifyOrganigrammaKey::class, 'throttle:60,1'])
    ->get('/organigramma', [OrganigrammaApiController::class, 'index'])->name('api.organigramma.index');

// Agenti (fornitoris) e mandatari (clientis) di una società, per unicogdpr: stessa chiave dell'organigramma.
Route::middleware([CorrelationId::class, VerifyOrganigrammaKey::class, 'throttle:60,1'])->group(function (): void {
    Route::get('/agenti', [AnagraficheApiController::class, 'agenti'])->name('api.agenti.index');
    Route::get('/mandatari', [AnagraficheApiController::class, 'mandatari'])->name('api.mandatari.index');
});

// Consumato da unicogdpr per mostrare lo stato delle nomine privacy inviate dallo scadenziario. Chiave dedicata X-Api-Key
// (NOMINE_STATO_API_KEY): senza chiave risponde 503.
Route::middleware([CorrelationId::class, VerifyNomineStatoKey::class, 'throttle:60,1'])
    ->get('/nomine/stato', [NomineStatoApiController::class, 'index'])->name('api.nomine.stato');
