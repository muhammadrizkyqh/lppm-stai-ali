<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\MandatoryResearchTracking;
use Filament\Widgets\ChartWidget;

class ComplianceOverviewWidget extends ChartWidget
{
    protected static ?string $heading = 'Status Compliance Dosen';

    protected static ?string $description = 'Persentase compliance dosen terhadap kewajiban penelitian tahunan';

    protected static ?int $sort = 2;

    protected static ?string $pollingInterval = '30s';

    protected function getData(): array
    {
        try {
            $currentYear = date('Y');

            // Count dosen tetap
            $totalDosenTetap = User::where('is_dosen_tetap', true)
                ->where('status', 'aktif')
                ->count();

            if ($totalDosenTetap === 0) {
                return [
                    'datasets' => [
                        [
                            'label' => 'Compliance Status',
                            'data' => [0],
                            'backgroundColor' => ['#e5e7eb'],
                        ],
                    ],
                    'labels' => ['Tidak ada data dosen tetap'],
                ];
            }

            // Count compliance status - with error handling
            $compliant = 0;
            $nonCompliant = 0;
            $partial = 0;

            try {
                $compliant = MandatoryResearchTracking::where('academic_year', $currentYear . '/' . ($currentYear + 1))
                    ->where('compliance_status', 'compliant')
                    ->count();

                $nonCompliant = MandatoryResearchTracking::where('academic_year', $currentYear . '/' . ($currentYear + 1))
                    ->where('compliance_status', 'non_compliant')
                    ->count();

                $partial = MandatoryResearchTracking::where('academic_year', $currentYear . '/' . ($currentYear + 1))
                    ->where('compliance_status', 'partial')
                    ->count();
            } catch (\Exception $e) {
                // Table might not exist yet
                $compliant = 0;
                $nonCompliant = 0;
                $partial = 0;
            }

            $noData = $totalDosenTetap - ($compliant + $nonCompliant + $partial);

            return [
                'datasets' => [
                    [
                        'label' => 'Jumlah Dosen',
                        'data' => [$compliant, $partial, $nonCompliant, $noData],
                        'backgroundColor' => [
                            '#10b981', // green for compliant
                            '#f59e0b', // amber for partial
                            '#ef4444', // red for non-compliant
                            '#6b7280', // gray for no data
                        ],
                        'borderWidth' => 0,
                    ],
                ],
                'labels' => [
                    'Compliant (' . $compliant . ')',
                    'Partial (' . $partial . ')',
                    'Non-Compliant (' . $nonCompliant . ')',
                    'Belum Didata (' . $noData . ')',
                ],
            ];
        } catch (\Exception $e) {
            // Fallback data jika ada error
            return [
                'datasets' => [
                    [
                        'label' => 'Compliance Status',
                        'data' => [1],
                        'backgroundColor' => ['#6b7280'],
                    ],
                ],
                'labels' => ['Error loading data'],
            ];
        }
    }    protected function getType(): string
    {
        return 'pie';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'maintainAspectRatio' => false,
        ];
    }
}
