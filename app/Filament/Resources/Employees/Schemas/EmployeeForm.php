<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\Employee;
use App\Models\EmployeeType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Informazioni Anagrafiche
                Section::make('Informazioni Anagrafiche')
                    ->description('Dati principali del dipendente')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nominativo')
                            ->required()
                            ->maxLength(255),

                        Select::make('employee_roles')
                            ->label('Ruoli')
                            ->multiple()
                            ->options(
                                EmployeeType::query()
                                    ->orderBy('name')
                                    ->pluck('name', 'name')
                                    ->map(fn (string $name) => ucfirst($name))
                            )
                            ->searchable()
                            ->nullable(),
                        TextInput::make('email')
                            ->label('Indirizzo email')
                            ->email()
                            ->nullable()
                            //    ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Telefono')
                            ->tel()
                            ->nullable()
                            ->maxLength(20),
                        Toggle::make('is_external')
                            ->label('Collaboratore esterno')
                            ->live(),

                    ]),
                // Informazioni Lavorative
                Section::make('Informazioni Lavorative')
                    ->description('Dati di impiego e organizzazione')
                    ->schema([
                        DatePicker::make('hiring_date')
                            ->label('Inizio')
                            ->required(),
                        Select::make('employer_id')
                            ->label('Datore di lavoro')
                            ->helperText('Società o studio per cui lavora (es. Ancora S.r.l.).')
                            ->relationship('employer', 'name', fn (Builder $query) => $query->where('is_company', true))
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => (bool) $get('is_external'))
                            ->required(fn (Get $get): bool => (bool) $get('is_external')),
                        Select::make('branch_id')
                            ->label('Sede')
                            ->relationship('branch', 'name')
                            ->searchable()
                            ->preload(),
                        //  ->required(),
                        Select::make('coordinated_by_id')
                            ->label('Coordinato da')
                            ->relationship('coordinator', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        // ->helperText('Seleziona un coordinatore della stessa sede'),
                        DatePicker::make('termination_date')
                            ->label('Cessazione')
                            ->nullable(),
                    ]),
                // Dati OAM e RUI
                Section::make('Dati OAM e RUI')
                    ->description('Informazioni per iscrizioni OAM e RUI')
                    ->columns(4)
                    ->schema([
                        Toggle::make('numero_iscrizione_rui')
                            ->label('Iscritto OAM')
                            ->reactive(),
                        DatePicker::make('oam_at')
                            ->label('Data Iscrizione OAM')
                            ->nullable()
                            ->visible(fn (callable $get) => $get('numero_iscrizione_rui')),
                        /*
                            TextInput::make('oam')
                            ->label('Numero Iscrizione OAM')
                            ->maxLength(50)
                            ->visible(fn (callable $get) => $get('numero_iscrizione_rui'))
                            ->nullable(),
*/
                        TextInput::make('oam_name')
                            ->label('Nome OAM')
                            ->maxLength(255)
                            ->nullable()
                            ->visible(fn (callable $get) => $get('numero_iscrizione_rui')),
                        DatePicker::make('oam_dismissed_at')
                            ->label('Data Cancellazione OAM')
                            ->nullable()
                            ->visible(fn (callable $get) => $get('numero_iscrizione_rui')),
                        Toggle::make('is_ivass_registered')
                            ->label('Iscritto IVASS')
                            ->live()
                            ->dehydrated(false)
                            ->afterStateHydrated(fn (Toggle $component, ?Employee $record): mixed => $component->state(
                                filled($record?->ivass) || $record?->ivass_at !== null || $record?->ivass_dismissed_at !== null
                            )),
                        TextInput::make('ivass')
                            ->label('Numero iscrizione IVASS')
                            ->maxLength(100)
                            ->nullable()
                            ->visible(fn (Get $get): bool => (bool) $get('is_ivass_registered')),
                        Select::make('ivass_section')
                            ->label('Sezione IVASS')
                            ->options(['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D', 'E' => 'E'])
                            ->nullable()
                            ->visible(fn (Get $get): bool => (bool) $get('is_ivass_registered')),
                        DatePicker::make('ivass_at')
                            ->label('Data Iscrizione IVASS')
                            ->nullable()
                            ->visible(fn (Get $get): bool => (bool) $get('is_ivass_registered')),
                        DatePicker::make('ivass_dismissed_at')
                            ->label('Data Cancellazione IVASS')
                            ->nullable()
                            ->visible(fn (Get $get): bool => (bool) $get('is_ivass_registered')),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
