<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Company;
use App\Models\Employee;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrganigrammaApiControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_without_a_configured_key_the_api_is_off(): void
    {
        config(['services.organigramma.api_key' => null]);

        $this->getJson('/api/organigramma', ['X-Api-Key' => 'x'])->assertStatus(503);
    }

    public function test_a_missing_or_wrong_key_is_refused(): void
    {
        config(['services.organigramma.api_key' => 'chiave-giusta']);

        $this->getJson('/api/organigramma')->assertStatus(401);
        $this->getJson('/api/organigramma', ['X-Api-Key' => 'sbagliata'])->assertStatus(401);
    }

    public function test_it_returns_the_organigramma_of_the_requested_company_with_oam_but_without_tax_codes(): void
    {
        config(['services.organigramma.api_key' => 'chiave-giusta']);
        $races = Company::factory()->create(['name' => 'Races Finance S.r.l.', 'vat_number' => 'IT10282211001']);
        $other = Company::factory()->create(['name' => 'Altra S.r.l.', 'vat_number' => '99999999999']);
        $ancora = Client::query()->create(['name' => 'Ancora S.r.l.', 'is_person' => false, 'is_company' => true, 'vat_number' => '13933591003']);

        Employee::query()->create([
            'company_id' => $races->id, 'name' => 'Cristina Zappia', 'first_name' => 'Cristina', 'last_name' => 'Zappia', 'email' => 'c@example.com', 'hiring_date' => '2026-01-01',
            'employee_roles' => ['contabile'], 'is_external' => true, 'employer_id' => $ancora->id, 'cf' => 'ZPPCST80A41F839X', 'oam_code' => 'A12345', 'oam_at' => '2024-03-01', 'ivass' => 'E000123456', 'ivass_section' => 'E', 'ivass_at' => '2024-04-02', 'is_active' => true,
        ]);
        Employee::query()->create(['company_id' => $other->id, 'name' => 'Di Altri', 'hiring_date' => '2026-01-01']);

        $response = $this->getJson('/api/organigramma?partita_iva=10282211001', ['X-Api-Key' => 'chiave-giusta'])
            ->assertOk()
            ->assertJsonCount(1, 'persone')
            ->assertJsonPath('persone.0.nominativo', 'Cristina Zappia')
            ->assertJsonPath('persone.0.nome', 'Cristina')
            ->assertJsonPath('persone.0.cognome', 'Zappia')
            ->assertJsonPath('persone.0.societa.partita_iva', '10282211001')
            ->assertJsonPath('persone.0.ruoli.0.nome', 'contabile')
            ->assertJsonPath('persone.0.esterno', true)
            ->assertJsonPath('persone.0.datore_di_lavoro.partita_iva', '13933591003')
            ->assertJsonPath('persone.0.data_inizio', '2026-01-01')
            ->assertJsonPath('persone.0.oam.codice', 'A12345')
            ->assertJsonPath('persone.0.oam.data_iscrizione', '2024-03-01')
            ->assertJsonPath('persone.0.oam.data_cancellazione', null)
            ->assertJsonPath('persone.0.ivass.numero', 'E000123456')
            ->assertJsonPath('persone.0.ivass.sezione', 'E')
            ->assertJsonPath('persone.0.ivass.data_iscrizione', '2024-04-02')
            ->assertJsonPath('persone.0.ivass.data_cancellazione', null);

        $this->assertStringNotContainsString('ZPPCST80A41F839X', $response->getContent());
    }

    public function test_deleted_records_only_come_with_the_flag_and_updates_can_be_incremental(): void
    {
        config(['services.organigramma.api_key' => 'chiave-giusta']);
        $company = Company::factory()->create();
        $employee = Employee::query()->create(['company_id' => $company->id, 'name' => 'Rimosso', 'hiring_date' => '2026-01-01']);
        $employee->delete();
        $headers = ['X-Api-Key' => 'chiave-giusta'];

        $this->getJson('/api/organigramma', $headers)->assertOk()->assertJsonCount(0, 'persone');
        $this->getJson('/api/organigramma?con_eliminati=1', $headers)->assertOk()
            ->assertJsonPath('persone.0.eliminato', true);
        $this->getJson('/api/organigramma?con_eliminati=1&aggiornati_dal='.now()->addDay()->toDateString(), $headers)
            ->assertOk()->assertJsonCount(0, 'persone');
    }
}
