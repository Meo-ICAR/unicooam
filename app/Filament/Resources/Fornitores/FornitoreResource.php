<?php

namespace App\Filament\Resources\Fornitores;

use App\Filament\Resources\Fornitores\Pages\CreateFornitore;
use App\Filament\Resources\Fornitores\Pages\EditFornitore;
use App\Filament\Resources\Fornitores\Pages\ListFornitores;
use App\Filament\Resources\Fornitores\RelationManagers\BudgetRelationManager;
use App\Filament\Resources\Fornitores\RelationManagers\ListiniProvvigionaliRelationManager;
use App\Filament\Resources\Fornitores\Schemas\FornitoreForm;
use App\Filament\Resources\Fornitores\Tables\FornitoresTable;
use App\Filament\Resources\RelationManagers\BranchesRelationManager;
use App\Filament\Resources\RelationManagers\WebsitesRelationManager;
use App\Filament\Traits\HasPlanAccess;
use App\Models\Fornitore;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Unico\Core\Filament\RelationManagers\DocumentsRelationManager;
use UnitEnum; // Assicurati di importare questo!

class FornitoreResource extends Resource
{
    use HasPlanAccess;

    protected static ?string $model = Fornitore::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    // Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    protected static UnitEnum|string|null $navigationGroup = 'Anagrafiche';

    protected static ?string $navigationLabel = 'Produttori';

    protected static ?string $modelLabel = 'Produttore';

    protected static ?string $pluralModelLabel = 'Produttori';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return FornitoreForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FornitoresTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DocumentsRelationManager::class,
            ListiniProvvigionaliRelationManager::class,
            BudgetRelationManager::class,
            //   InspectionsRelationManager::class,
            WebsitesRelationManager::class,
            BranchesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFornitores::route('/'),
            'create' => CreateFornitore::route('/create'),
            'edit' => EditFornitore::route('/{record}/edit'),
        ];
    }
}
