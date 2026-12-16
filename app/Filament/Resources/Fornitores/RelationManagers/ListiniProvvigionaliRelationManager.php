<?php

namespace App\Filament\Resources\Fornitores\RelationManagers;

use App\Models\FornitoreListino;
use App\Models\ListinoProvvigionale;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Unico\Core\Models\TipoProdotto;

/**
 * Listini provvigionali che unicofinance applica al produttore: per ogni prodotto il listino assegnato,
 * con le sue percentuali standard e special (e le altre voci: banca, mediazione, polizza, premio, brokeraggio...).
 */
class ListiniProvvigionaliRelationManager extends RelationManager
{
    protected static string $relationship = 'listiniAssegnati';

    protected static ?string $title = 'Listini provvigionali';

    protected static ?string $modelLabel = 'Listino';

    protected static ?string $pluralModelLabel = 'Listini';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tipoprodotto_id')
                    ->label('Prodotto')
                    ->options(fn (): array => TipoProdotto::query()
                        ->whereIn('id', ListinoProvvigionale::query()->where('is_active', true)->where('coordinamento', false)->select('tipoprodotto_id'))
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->afterStateHydrated(function (Select $component, ?Model $record): void {
                        $component->state($record?->listino?->tipoprodotto_id);
                    })
                    ->dehydrated(false)
                    ->live()
                    ->afterStateUpdated(fn (callable $set) => $set('listino_provvigionale_id', null))
                    ->required(),
                Select::make('listino_provvigionale_id')
                    ->label('Listino')
                    ->options(fn (Get $get): array => ListinoProvvigionale::query()
                        ->with('voci')
                        ->where('is_active', true)
                        ->where('coordinamento', false)
                        ->where('tipoprodotto_id', $get('tipoprodotto_id'))
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(fn (ListinoProvvigionale $listino): array => [$listino->id => self::etichetta($listino)])
                        ->all())
                    ->unique(
                        table: 'fornitori_listini_provvigionali',
                        column: 'listino_provvigionale_id',
                        ignoreRecord: true,
                        modifyRuleUsing: fn ($rule) => $rule->where('fornitori_id', $this->getOwnerRecord()->getKey()),
                    )
                    ->required(),
                Toggle::make('predefinito')
                    ->label('Predefinito per il prodotto')
                    ->helperText('Con più listini dello stesso prodotto, unicofinance usa quello predefinito.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (FornitoreListino $record): string => (string) $record->listino?->name)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['listino.tipoprodotto', 'listino.voci']))
            ->columns([
                TextColumn::make('listino.tipoprodotto.name')
                    ->label('Prodotto')
                    ->sortable(),
                TextColumn::make('listino.code')
                    ->label('Codice'),
                TextColumn::make('listino.name')
                    ->label('Listino'),
                TextColumn::make('standard')
                    ->label('Standard %')
                    ->state(fn (FornitoreListino $record): ?float => $record->listino?->percentuale('standard'))
                    ->placeholder('-')
                    ->alignRight(),
                TextColumn::make('special')
                    ->label('Special %')
                    ->state(fn (FornitoreListino $record): ?float => $record->listino?->percentuale('special'))
                    ->placeholder('-')
                    ->alignRight(),
                TextColumn::make('altre_voci')
                    ->label('Altre voci')
                    ->state(fn (FornitoreListino $record): string => self::altreVoci($record->listino))
                    ->placeholder('-'),
                IconColumn::make('predefinito')
                    ->label('Predefinito')
                    ->boolean(),
            ])
            ->defaultSort('id')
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

    /** Etichetta del listino con le sue percentuali, per la scelta in tendina. */
    private static function etichetta(ListinoProvvigionale $listino): string
    {
        $voci = $listino->voci
            ->map(fn ($voce): string => $voce->voce.' '.rtrim(rtrim(number_format((float) $voce->percentuale, 2, ',', ''), '0'), ',').'%')
            ->implode(' · ');

        return trim("{$listino->code} · {$listino->name}".($voci !== '' ? " ({$voci})" : ''));
    }

    private static function altreVoci(?ListinoProvvigionale $listino): string
    {
        if ($listino === null) {
            return '';
        }

        return $listino->voci
            ->reject(fn ($voce): bool => in_array($voce->voce, ['standard', 'special'], true))
            ->map(fn ($voce): string => $voce->voce.' '.rtrim(rtrim(number_format((float) $voce->percentuale, 2, ',', ''), '0'), ',').'%')
            ->implode(' · ');
    }
}
