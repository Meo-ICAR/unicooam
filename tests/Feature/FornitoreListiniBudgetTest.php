<?php

namespace Tests\Feature;

use App\Filament\Resources\Fornitores\FornitoreResource;
use App\Filament\Resources\Fornitores\RelationManagers\BudgetRelationManager;
use App\Filament\Resources\Fornitores\RelationManagers\ListiniProvvigionaliRelationManager;
use App\Models\ListinoProvvigionale;
use Tests\TestCase;

class FornitoreListiniBudgetTest extends TestCase
{
    public function test_il_produttore_espone_listini_e_budget_come_relation_manager(): void
    {
        $this->assertContains(ListiniProvvigionaliRelationManager::class, FornitoreResource::getRelations());
        $this->assertContains(BudgetRelationManager::class, FornitoreResource::getRelations());
    }

    public function test_il_budget_si_prepara_per_anno_corrente_e_prossimo(): void
    {
        $anno = (int) now()->year;

        $this->assertSame([$anno, $anno + 1], array_keys(BudgetRelationManager::opzioniAnno()));
    }

    public function test_la_percentuale_di_una_voce_manca_se_il_listino_non_la_prevede(): void
    {
        $listino = new ListinoProvvigionale;
        $listino->setRelation('voci', collect([
            (object) ['voce' => 'standard', 'percentuale' => '80.0000'],
            (object) ['voce' => 'special', 'percentuale' => '50.0000'],
        ]));

        $this->assertSame(80.0, $listino->percentuale('standard'));
        $this->assertSame(50.0, $listino->percentuale('special'));
        $this->assertNull($listino->percentuale('banca'));
    }
}
