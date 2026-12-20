<?php

namespace App\Console\Commands;

use App\Models\VisitRecord;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ArchiveYearlyVisits extends Command
{
    // يمكنك تمرير سنة محددة يدوياً مثل: php artisan visits:archive-yearly --year=2025
    protected $signature = 'visits:archive-yearly {--year= : السنة المراد أرشفتها (افتراضياً السنة الماضية)}';

    protected $description = 'تصدير سجلات الزيارات السنوية إلى ملف CSV متوافق مع Excel وأرشفتها';

    public function handle(): int
    {
        $year = (int) ($this->option('year') ?: now()->subYear()->year);

        $query = VisitRecord::query()
            ->with(['visitor', 'directorate', 'room.department'])
            ->whereYear('check_in', $year)
            ->whereNull('archived_at');

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info("لا توجد سجلات غير مؤرشفة لسنة {$year}.");

            return self::SUCCESS;
        }

        Storage::disk('local')->makeDirectory('archives');
        $fileName = "visits_archive_{$year}_" . now()->format('Ymd_His') . '.csv';
        $fullPath = Storage::disk('local')->path("archives/{$fileName}");

        $handle = fopen($fullPath, 'w');

        // إضافة UTF-8 BOM ليفتح الملف بالعربية بشكل سليم تماماً في Excel
        fwrite($handle, "\xEF\xBB\xBF");

        // ترويسة الأعمدة
        fputcsv($handle, [
            'المعرف',
            'رقم البطاقة',
            'اسم الزائر',
            'الرقم الوطني',
            'المديرية',
            'الدائرة',
            'رقم الغرفة',
            'نوع الزائر',
            'سبب الزيارة',
            'حالة المعاملة',
            'وقت الدخول',
            'وقت الخروج',
            'ملاحظات',
        ]);

        // التصدير على دفعات (2000 سجل) لحماية الذاكرة حتى مع 100 ألف سجل
        $query->orderBy('id')->chunk(2000, function ($visits) use ($handle) {
            $ids = [];

            foreach ($visits as $visit) {
                fputcsv($handle, [
                    $visit->id,
                    $visit->badge_number,
                    $visit->visitor?->full_name,
                    $visit->visitor?->national_id,
                    $visit->directorate?->name,
                    $visit->room?->department?->name,
                    $visit->room?->room_number,
                    $visit->visitor_type,
                    $visit->visit_reason,
                    $visit->current_status?->getLabel() ?? $visit->current_status,
                    $visit->check_in?->format('Y-m-d H:i:s'),
                    $visit->check_out?->format('Y-m-d H:i:s'),
                    $visit->notes,
                ]);

                $ids[] = $visit->id;
            }

            // وسم الدفعة كمؤرشفة فور كتابتها في الملف
            VisitRecord::whereIn('id', $ids)->update(['archived_at' => now()]);
        });

        fclose($handle);

        $this->info("تمت أرشفة وتصدير {$total} سجل لسنة {$year} بنجاح في: {$fileName}");

        return self::SUCCESS;
    }
}