<?php

namespace App\Filament\Resources\Fornitores\RelationManagers;

use App\Models\FornitoreBudget;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Unico\Core\Models\TipoProdotto;

/** Budget stimato del produttore per prodotto, per l'anno corrente e per il prossimo. */
class BudgetRelationManager extends RelationManager
{
    protected static string $relationship = 'budget';

    protected static ?string $title = 'Budget stimato';

    protected static ?string $modelLabel = 'Budget';

    protected static ?string $pluralModelLabel = 'Budget';

    /**
     * Prodotti del budget (nome del prodotto nel core => etichetta).
     *
     * @var array<string, string>
     */
    public const PRODOTTI = [
        'Cessione' => 'Cessioni del quinto',
        'Prestito' => 'Prestiti personali',
        'Mutuo' => 'Mutui privati',
        'Aziendale' => 'Finanziamenti aziende',
        'Polizza' => 'Assicurazioni «stand alone»',
        'TFS' => 'TFS/TFR',
    ];

    /**
     * Prodotti in ordine di presentazione: id del prodotto => etichetta.
     *
     * @return array<int, string>
     */
    public static function opzioniProdotto(): array
    {
        $id = TipoProdotto::query()->whereIn('name', array_keys(self::PRODOTTI))->pluck('id', 'name');

        $opzioni = [];
        foreach (self::PRODOTTI as $nome => $etichetta) {
            if (isset($id[$nome])) {
                $opzioni[(int) $id[$nome]] = $etichetta;
            }
        }

        return $opzioni;
    }

    /**
     * Anno corrente e prossimo.
     *
     * @return array<int, string>
     */
    public static function opzioniAnno(): array
    {
        $anno = (int) now()->year;

        return [$anno => "{$anno} (corrente)", $anno + 1 => ($anno + 1).' (prossimo)'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tipoprodotto_id')
                    ->label('Prodotto')
                    ->options(fn (): array => self::opzioniProdotto())
                    ->required(),
                Select::make('anno')
                    ->label('Anno')
                    ->options(fn (): array => self::opzioniAnno() + $this->getOwnerRecord()->budget()->distinct()->pluck('anno', 'anno')->map(fn ($anno): string => (string) $anno)->all())
                    ->default((int) now()->year)
                    ->required()
                    ->unique(
                        table: 'fornitori_budget',
                        column: 'anno',
                        ignoreRecord: true,
                        modifyRuleUsing: fn ($rule, callable $get) => $rule
                            ->where('fornitori_id', $this->getOwnerRecord()->getKey())
                            ->where('tipoprodotto_id', $get('tipoprodotto_id')),
                    ),
                TextInput::make('importo')
                    ->label('Previsto')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('€')
                    ->default(0)
                    ->required(),
                TextInput::make('note')
                    ->label('Note')
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (FornitoreBudget $record): string => ($record->tipoprodotto?->name ?? 'Budget').' '.$record->anno)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('tipoprodotto'))
            ->groups([
                Group::make('anno')
                    ->label('Anno')
                    ->titlePrefixedWithLabel(false),
            ])
            ->defaultGroup('anno')
            ->defaultSort('tipoprodotto_id')
            ->columns([
                TextColumn::make('tipoprodotto_id')
                    ->label('Prodotto')
                    ->formatStateUsing(fn ($state): string => self::opzioniProdotto()[(int) $state] ?? (string) $state),
                TextColumn::make('anno')
                    ->label('Anno')
                    ->sortable(),
                TextColumn::make('importo')
                    ->label('Previsto')
                    ->money('EUR')
                    ->alignRight()
                    ->summarize(Sum::make()->label('Totale')->money('EUR')),
                TextColumn::make('note')
                    ->label('Note')
                    ->toggleable(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
