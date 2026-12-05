<?php

namespace Tests\Feature;

use App\Services\NomineSyncService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NomineSyncTest extends TestCase
{
    private function nomine(): array
    {
        return [
            ['id' => 'a', 'nome' => 'Nomina A', 'tipo' => 'incaricato', 'firmata' => true, 'soggetto' => ['tipo' => 'persona', 'nome' => 'Mario Rossi', 'email' => null]],
            ['id' => 'b', 'nome' => 'Nomina B', 'tipo' => 'incaricato', 'firmata' => false, 'soggetto' => ['tipo' => 'persona', 'nome' => 'Nessuno Sconosciuto', 'email' => 'nessuno@example.invalid']],
            ['id' => 'c', 'nome' => 'Nomina C', 'tipo' => 'responsabile', 'firmata' => false, 'fornitore_software' => true, 'allegati' => [['nome' => 'x']], 'soggetto' => ['tipo' => 'fornitore', 'nome' => 'Elmi', 'email' => 'e@example.invalid']],
        ];
    }

    public function test_plan_classifies_signed_unknown_and_supplier_nominations(): void
    {
        $service = new NomineSyncService;
        $plan = $service->plan($this->nomine());

        $this->assertSame(['firmata', 'senza_soggetto', 'fornitore'], array_column($plan, 'azione'));
        $this->assertSame(3, $service->summary($plan)['totale']);
        $this->assertSame(1, $plan[2]['allegati']);
    }

    public function test_status_api_requires_key_and_never_exposes_contacts(): void
    {
        config(['services.nomine' => ['url' => 'https://gdpr.test', 'key' => 'k', 'stato_api_key' => 'segreta', 'partita_iva' => '1']]);
        Http::fake(['gdpr.test/*' => Http::response(['data' => $this->nomine()])]);

        $this->getJson('/api/nomine/stato')->assertStatus(401);

        $response = $this->getJson('/api/nomine/stato', ['X-Api-Key' => 'segreta'])->assertOk()->assertJsonPath('invio_attivo', false);
        $this->assertStringNotContainsString('example.invalid', $response->getContent());
    }

    public function test_status_api_is_off_without_configured_key(): void
    {
        config(['services.nomine.stato_api_key' => null]);

        $this->getJson('/api/nomine/stato', ['X-Api-Key' => 'x'])->assertStatus(503);
    }
}
