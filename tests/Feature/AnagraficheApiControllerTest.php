<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Fornitore;
use App\Models\PROFORMA\Clienti;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AnagraficheApiControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_agenti_and_mandatari_need_the_organigramma_key(): void
    {
        config(['services.organigramma.api_key' => 'chiave-giusta']);

        $this->getJson('/api/agenti')->assertStatus(401);
        $this->getJson('/api/mandatari', ['X-Api-Key' => 'sbagliata'])->assertStatus(401);

        config(['services.organigramma.api_key' => null]);
        $this->getJson('/api/agenti', ['X-Api-Key' => 'x'])->assertStatus(503);
    }

    public function test_it_returns_agents_and_mandators_of_the_requested_company_only(): void
    {
        config(['services.organigramma.api_key' => 'chiave-giusta']);
        $races = Company::factory()->create(['name' => 'Races Finance S.r.l.', 'vat_number' => '10282211001']);
        $other = Company::factory()->create(['name' => 'Altra S.r.l.', 'vat_number' => '99999999999']);

        Fornitore::query()->create(['name' => 'Rossi Mario', 'piva' => '12345678903', 'cf' => 'RSSMRA80A01H501U', 'company_id' => $races->getKey(), 'is_active' => true, 'isdipendente' => false]);
        Fornitore::query()->create(['name' => 'Ex Agente', 'piva' => '22222222222', 'company_id' => $races->getKey(), 'is_active' => false]);
        Fornitore::query()->create(['name' => 'Di Altri', 'company_id' => $other->getKey(), 'is_active' => true]);

        $this->getJson('/api/agenti?partita_iva=10282211001', ['X-Api-Key' => 'chiave-giusta'])
            ->assertOk()
            ->assertJsonCount(1, 'agenti')
            ->assertJsonPath('agenti.0.nominativo', 'Rossi Mario')
            ->assertJsonPath('agenti.0.partita_iva', '12345678903')
            ->assertJsonPath('agenti.0.attivo', true)
            ->assertJsonPath('agenti.0.dipendente', false);

        // Senza società l'insert su un'altra connessione si bloccherebbe sulla chiave esterna nella transazione di test.
        Clienti::query()->create(['name' => 'Banca Beta', 'piva' => '09876543210', 'is_active' => true, 'status' => 'ATTIVO', 'dpo_email' => 'dpo@beta.test']);

        Clienti::query()->create(['name' => 'Banca Scaduta', 'piva' => '11111111111', 'is_active' => true, 'status' => 'SCADUTO']);
        Clienti::query()->create(['name' => 'Banca Disattivata', 'piva' => '22222222222', 'is_active' => false, 'status' => 'ATTIVO']);

        $this->getJson('/api/mandatari', ['X-Api-Key' => 'chiave-giusta'])
            ->assertOk()
            ->assertJsonCount(1, 'mandatari')
            ->assertJsonPath('mandatari.0.denominazione', 'Banca Beta')
            ->assertJsonPath('mandatari.0.email_dpo', 'dpo@beta.test')
            ->assertJsonPath('mandatari.0.stato', 'ATTIVO');
    }
}
