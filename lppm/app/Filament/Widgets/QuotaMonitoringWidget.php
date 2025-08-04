<?php

namespace App\Filament\Widgets;

use App\Models\Proposal;
use App\Models\CommunityService;
use App\Models\Research;
use App\Models\Publication;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class QuotaMonitoringWidget extends BaseWidget
{
    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        try {
            $currentYear = date('Y');

            // Research Quota
            $researchUsed = Proposal::approved()->byYear($currentYear)->count();
            $researchQuota = Proposal::getAnnualQuota();
            $researchRemaining = max(0, $researchQuota - $researchUsed);

            // Community Service Quota
            $communityServiceUsed = CommunityService::byYear($currentYear)->count();
            $communityServiceQuota = CommunityService::getAnnualQuota();
            $communityServiceRemaining = max(0, $communityServiceQuota - $communityServiceUsed);

            // Active Research Count - with error handling
            $activeResearch = 0;
            try {
                $activeResearch = Research::active()->count();
            } catch (\Exception $e) {
                $activeResearch = 0;
            }

            // Publications This Year - with error handling
            $publicationsThisYear = 0;
            try {
                $publicationsThisYear = Publication::whereYear('publication_date', $currentYear)->count();
            } catch (\Exception $e) {
                $publicationsThisYear = 0;
            }
            $publicationTarget = 40; // Target tahunan

            return [
                Stat::make('Kuota Penelitian', $researchUsed . ' / ' . $researchQuota)
                    ->description($researchRemaining . ' slot tersisa')
                    ->descriptionIcon('heroicon-m-academic-cap')
                    ->color($researchRemaining > 5 ? 'success' : ($researchRemaining > 0 ? 'warning' : 'danger'))
                    ->chart([7, 2, 10, 3, 15, 4, 17]),

                Stat::make('Kuota Pengabdian', $communityServiceUsed . ' / ' . $communityServiceQuota)
                    ->description($communityServiceRemaining . ' slot tersisa')
                    ->descriptionIcon('heroicon-m-users')
                    ->color($communityServiceRemaining > 5 ? 'success' : ($communityServiceRemaining > 0 ? 'warning' : 'danger'))
                    ->chart([2, 8, 5, 15, 10, 3, 12]),

                Stat::make('Penelitian Aktif', $activeResearch)
                    ->description('Sedang berlangsung')
                    ->descriptionIcon('heroicon-m-beaker')
                    ->color('info')
                    ->chart([1, 3, 2, 5, 8, 12, max(1, $activeResearch)]),

                Stat::make('Publikasi Tahun Ini', $publicationsThisYear . ' / ' . $publicationTarget)
                    ->description(($publicationTarget - $publicationsThisYear) . ' menuju target')
                    ->descriptionIcon('heroicon-m-document-text')
                    ->color($publicationsThisYear >= $publicationTarget * 0.8 ? 'success' : 'warning')
                    ->chart([5, 10, 15, 20, 25, 30, max(1, $publicationsThisYear)]),
            ];
        } catch (\Exception $e) {
            // Fallback stats jika ada error database
            return [
                Stat::make('Kuota Penelitian', '0 / 25')
                    ->description('25 slot tersisa')
                    ->descriptionIcon('heroicon-m-academic-cap')
                    ->color('success'),

                Stat::make('Kuota Pengabdian', '0 / 25')
                    ->description('25 slot tersisa')
                    ->descriptionIcon('heroicon-m-users')
                    ->color('success'),

                Stat::make('Penelitian Aktif', '0')
                    ->description('Sedang berlangsung')
                    ->descriptionIcon('heroicon-m-beaker')
                    ->color('info'),

                Stat::make('Publikasi Tahun Ini', '0 / 40')
                    ->description('40 menuju target')
                    ->descriptionIcon('heroicon-m-document-text')
                    ->color('warning'),
            ];
        }
    }
}
