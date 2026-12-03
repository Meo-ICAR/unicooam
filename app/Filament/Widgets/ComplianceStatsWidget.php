<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DocumentSchedules\DocumentScheduleResource;
// use App\Models\CompanyInspection;
use App\Models\AuditFinding;
use App\Models\ComplaintRegistry;
use App\Models\DocumentSchedule;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ComplianceStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Reclami in corso', ComplaintRegistry::whereNotIn('status', ['Accepted', 'Rejected'])->count())
                ->description('Da gestire o in scadenza')
                ->descriptionIcon('heroicon-m-exclamation-circle')
                ->color('warning'),
            Stat::make('Audit in corso', AuditFinding::whereNotIn('status', ['Resolved', 'Closed', 'AcceptedRisk'])->count())
                ->description('Richiedono azione correttiva')
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color('danger'),
            Stat::make('Documenti scaduti', DocumentSchedule::whereDate('expires_at', '<', now()->toDateString())->count())
                ->description('Richiedono rinnovo')
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color('warning')
                ->url(DocumentScheduleResource::getUrl('index', [
                    'filters' => [
                        'scaduti' => ['isActive' => true],

                    ],
                ])),

            /*
             * Stat::make('Ispezioni nel Semestre', CompanyInspection::count())
             *     ->description('Programmate o completate')
             *     ->descriptionIcon('heroicon-m-shield-check')
             *     ->color('success'),
             */
        ];
    }
}
