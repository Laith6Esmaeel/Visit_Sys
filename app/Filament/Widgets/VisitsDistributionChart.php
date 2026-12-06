<?php

namespace App\Filament\Widgets;

use App\Models\VisitRecord;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Illuminate\Support\Facades\DB;

class VisitsDistributionChart extends ChartWidget
{
    use HasFiltersSchema;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user && $user->hasAnyRole(['super_admin', 'general_manager', 'directorate_manager']);
    }

    public function filtersSchema(Schema $schema): Schema
    {
        $currentYear = now()->year;
        $years = [];
        for ($y = $currentYear; $y >= $currentYear - 5; $y--) {
            $years[$y] = (string) $y;
        }

        return $schema->components([
            Select::make('year')
                ->label(__('Year'))
                ->options($years)
                ->default($currentYear)
                ->selectablePlaceholder(false),

            Select::make('month')
                ->label(__('Month'))
                ->options([
                    'all' => __('All Year'),
                    '1' => __('January') . ' (1)',
                    '2' => __('February') . ' (2)',
                    '3' => __('March') . ' (3)',
                    '4' => __('April') . ' (4)',
                    '5' => __('May') . ' (5)',
                    '6' => __('June') . ' (6)',
                    '7' => __('July') . ' (7)',
                    '8' => __('August') . ' (8)',
                    '9' => __('September') . ' (9)',
                    '10' => __('October') . ' (10)',
                    '11' => __('November') . ' (11)',
                    '12' => __('December') . ' (12)',
                ])
                ->default((string) now()->month)
                ->selectablePlaceholder(false),
        ]);
    }

    public function getHeading(): ?string
    {
        $user = auth()->user();
        $isDirectorateManager = $user && $user->hasRole('directorate_manager')
            && ! $user->hasAnyRole(['super_admin', 'general_manager']);

        $year = $this->filters['year'] ?? now()->year;
        $month = $this->filters['month'] ?? (string) now()->month;

        $period = $month === 'all'
            ? "{$year} - " . __('All Year')
            : "{$year}/{$month}";

        return $isDirectorateManager
            ? __('Visits by Department') . " ({$period})"
            : __('Visits by Directorate') . " ({$period})";
    }

    protected function getData(): array
    {
        $user = auth()->user();
        $isDirectorateManager = $user->hasRole('directorate_manager')
            && ! $user->hasAnyRole(['super_admin', 'general_manager']);

        $year = (int) ($this->filters['year'] ?? now()->year);
        $month = $this->filters['month'] ?? (string) now()->month;
        $isYearly = $month === 'all';

        // Royal Gold Palette
        $palette = [
            '#8C6A16', // ذهبي ملكي داكن
            '#A67C00', // ذهبي عتيق
            '#B8860B', // ذهبي كلاسيكي
            '#C49A32', // ذهبي غني
            '#D4AF37', // ذهبي ملكي
            '#DAA520', // ذهبي ذرة
            '#E0B54A', // ذهبي دافئ
            '#E6BE65', // ذهبي متوسط
            '#EDC967', // ذهبي مشرق
            '#F0D080', // ذهبي فاتح
            '#C5A028', // ذهبي برونزي
            '#AA8C35', // ذهبي معتّق
            '#96752B', // ذهبي ترابي
            '#F2D58A', // شامبين ذهبي
            '#F5E1A4', // ذهبي كريمي
        ];
        $labels = [];
        $data = [];
        $colors = [];

        if ($isDirectorateManager) {
            $rows = VisitRecord::query()
                ->join('rooms', 'visit_records.room_id', '=', 'rooms.id')
                ->join('departments', 'rooms.department_id', '=', 'departments.id')
                ->where('visit_records.directorate_id', $user->directorate_id)
                ->whereYear('visit_records.check_in', $year)
                ->when(! $isYearly, fn($q) => $q->whereMonth('visit_records.check_in', (int) $month))
                ->select('departments.name', DB::raw('COUNT(visit_records.id) as total'))
                ->groupBy('departments.id', 'departments.name')
                ->orderByDesc('total')
                ->limit(15)
                ->get();
        } else {
            $rows = VisitRecord::query()
                ->join('directorates', 'visit_records.directorate_id', '=', 'directorates.id')
                ->whereYear('visit_records.check_in', $year)
                ->when(! $isYearly, fn($q) => $q->whereMonth('visit_records.check_in', (int) $month))
                ->select('directorates.name', DB::raw('COUNT(visit_records.id) as total'))
                ->groupBy('directorates.id', 'directorates.name')
                ->orderByDesc('total')
                ->limit(15)
                ->get();
        }

        foreach ($rows as $index => $row) {
            $labels[] = $row->name;
            $data[] = (int) $row->total;
            $colors[] = $palette[$index % count($palette)];
        }

        return [
            'datasets' => [
                [
                    'label' => __('Visits Count'),
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }
    protected function getType(): string
    {
        return 'bar';
    }
}
