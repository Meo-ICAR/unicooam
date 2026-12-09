<?php

namespace Tests\Feature;

use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Models\Client;
use App\Models\Employee;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConsulentiOrganigrammaTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_the_list_shows_only_consultants_not_the_clients_born_from_invoices(): void
    {
        $consultant = Client::query()->create(['name' => 'Studio Alfa', 'is_person' => false, 'is_company' => true]);
        $fromInvoice = Client::query()->create(['name' => 'Cliente da fattura', 'is_person' => true, 'is_company' => false]);

        Livewire::test(ListClients::class)
            ->assertCanSeeTableRecords([$consultant])
            ->assertCanNotSeeTableRecords([$fromInvoice]);
    }

    public function test_a_person_is_registered_as_a_consultant_with_tax_codes_and_employer(): void
    {
        $ancora = Client::query()->create(['name' => 'Ancora S.r.l.', 'is_person' => false, 'is_company' => true]);

        Livewire::test(CreateClient::class)
            ->fillForm(['name' => 'Gioia Quarto', 'is_person' => true, 'tax_code' => 'QRTGIO80A41F839X', 'vat_number' => '12345678901', 'employer_id' => $ancora->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Client::query()->where('name', 'Gioia Quarto')->sole();
        $this->assertTrue($person->is_company);
        $this->assertSame($ancora->id, $person->employer->id);
        $this->assertSame('12345678901', $person->vat_number);

        Livewire::test(CreateClient::class)
            ->fillForm(['name' => 'Errata', 'vat_number' => '123'])
            ->call('create')
            ->assertHasFormErrors(['vat_number']);
    }

    public function test_an_employee_can_have_an_employer_and_the_termination_closes_the_work_section(): void
    {
        $ancora = Client::query()->create(['name' => 'Ancora S.r.l.', 'is_person' => false, 'is_company' => true]);
        $employee = Employee::query()->create(['name' => 'Rossi Anna', 'hiring_date' => '2024-01-01']);

        Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
            ->fillForm(['is_external' => true, 'employer_id' => $ancora->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($ancora->id, $employee->fresh()->employer->id);

        Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
            ->fillForm(['is_external' => true, 'employer_id' => null])
            ->call('save')
            ->assertHasFormErrors(['employer_id' => 'required']);

        Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
            ->fillForm(['is_external' => false])
            ->assertFormFieldIsHidden('employer_id');

        $fields = collect(Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])->instance()->form->getFlatFields())->keys()->values();
        $this->assertSame(
            ['hiring_date', 'employer_id', 'branch_id', 'coordinated_by_id', 'termination_date'],
            $fields->intersect(['hiring_date', 'employer_id', 'branch_id', 'coordinated_by_id', 'termination_date'])->values()->all(),
        );
    }

    public function test_the_oam_registration_number_follows_the_toggle_and_is_saved(): void
    {
        $employee = Employee::query()->create(['name' => 'Rossi Mario', 'hiring_date' => '2024-01-01']);

        Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
            ->fillForm(['numero_iscrizione_rui' => false])
            ->assertFormFieldIsHidden('oam')
            ->fillForm(['numero_iscrizione_rui' => true, 'oam' => 'A123456', 'oam_at' => '2025-03-01'])
            ->assertFormFieldIsVisible('oam')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('A123456', $employee->refresh()->oam);
    }

    public function test_the_ivass_registration_fields_follow_the_toggle_and_are_saved(): void
    {
        $employee = Employee::query()->create(['name' => 'Verdi Luca', 'hiring_date' => '2024-01-01']);

        Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
            ->fillForm(['is_ivass_registered' => false])
            ->assertFormFieldIsHidden('ivass_at')
            ->fillForm(['is_ivass_registered' => true, 'ivass' => 'E000123456', 'ivass_section' => 'B', 'ivass_at' => '2025-03-01'])
            ->assertFormFieldIsVisible('ivass_dismissed_at')
            ->call('save')
            ->assertHasNoFormErrors();

        $employee->refresh();
        $this->assertSame('E000123456', $employee->ivass);
        $this->assertSame('B', $employee->ivass_section);
        $this->assertSame('2025-03-01', $employee->ivass_at->toDateString());

        Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
            ->assertFormSet(['is_ivass_registered' => true]);
    }

    public function test_the_employer_can_be_a_person_with_a_vat_number_but_not_a_private_person(): void
    {
        $ditta = Client::query()->create(['name' => 'Muscetti Gennaro', 'is_person' => true, 'is_company' => true]);
        $privato = Client::query()->create(['name' => 'Bianchi Mario', 'is_person' => true, 'is_company' => false]);
        $employee = Employee::query()->create(['name' => 'Rino Muscetti', 'hiring_date' => '2024-01-01', 'is_external' => true]);

        Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
            ->assertFormFieldExists('employer_id', fn ($field): bool => array_key_exists($ditta->id, $field->getOptions())
                && ! array_key_exists($privato->id, $field->getOptions()))
            ->fillForm(['employer_id' => $ditta->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($ditta->id, $employee->fresh()->employer_id);
    }
}
