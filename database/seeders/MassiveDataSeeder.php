<?php

namespace Database\Seeders;

use App\Enums\VisitStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MassiveDataSeeder extends Seeder
{
    // يمكنك تعديل العدد لأي جدول بسهولة من هنا
    private int $directoratesCount = 100_000;
    private int $departmentsCount = 100_000;
    private int $roomsCount = 100_000;
    private int $employeesCount = 100_000;
    private int $visitorsCount = 100_000;
    private int $visitRecordsCount = 100_000;
    private int $statusHistoriesCount = 100_000;

    private int $chunkSize = 2000;

    public function run(): void
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(0);
        DB::disableQueryLog();

        $now = now()->format('Y-m-d H:i:s');

        $firstNames = ['أحمد', 'محمد', 'علي', 'عمر', 'خالد', 'ليث', 'سامر', 'طارق', 'يوسف', 'كريم', 'سارة', 'نور', 'ريم', 'لينا', 'مايا', 'هدى'];
        $lastNames = ['الأحمد', 'الحسن', 'إسماعيل', 'العلي', 'منصور', 'سليمان', 'خوري', 'الشامي', 'الخطيب', 'نصار', 'حداد', 'يوسف'];
        $motherNames = ['فاطمة', 'عائشة', 'مريم', 'أمل', 'سعاد', 'ندى', 'هند', 'ليلى', 'سلمى', 'رنا'];
        $addresses = ['دمشق - المزة', 'دمشق - المالكي', 'دمشق - مشروع دمر', 'دمشق - كفرسوسة', 'دمشق - المهاجرين', 'دمشق - برزة', 'ريف دمشق - جرمانا', 'ريف دمشق - قدسيا'];
        $reasons = ['استعلام ضريبي', 'تقديم براءة ذمة', 'دفع رسوم', 'متابعة معاملة', 'تقديم اعتراض', 'استلام وثيقة', 'مراجعة مالية'];
        $visitorTypes = ['citizen', 'official', 'contractor', 'other'];
        $statuses = array_map(fn ($case) => $case->value, VisitStatus::cases());

        // تعطيل فحص المفاتيح الأجنبية مؤقتاً لتفريغ الجداول وتسريع الإدخال
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('visit_status_histories')->truncate();
        DB::table('visit_records')->truncate();
        DB::table('visitors')->truncate();
        DB::table('employees')->truncate();
        DB::table('rooms')->truncate();
        DB::table('departments')->truncate();
        DB::table('directorates')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. المديريات (Directorates)
        $this->seedTable('directorates', $this->directoratesCount, function (int $i) use ($now) {
            return [
                'name' => "مديرية رقم {$i}",
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // 2. الدوائر (Departments)
        $this->seedTable('departments', $this->departmentsCount, function (int $i) use ($now) {
            return [
                'name' => "دائرة رقم {$i}",
                'floor' => 'الطابق ' . (($i % 6) + 1),
                'directorate_id' => (($i - 1) % $this->directoratesCount) + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // 3. الغرف (Rooms)
        $this->seedTable('rooms', $this->roomsCount, function (int $i) use ($now) {
            return [
                'room_number' => 'R-' . $i,
                'department_id' => (($i - 1) % $this->departmentsCount) + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // 4. الموظفون (Employees)
        $this->seedTable('employees', $this->employeesCount, function (int $i) use ($now, $firstNames, $lastNames) {
            return [
                'name' => $firstNames[$i % count($firstNames)] . ' ' . $lastNames[$i % count($lastNames)] . " #{$i}",
                'room_id' => (($i - 1) % $this->roomsCount) + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // 5. الزوار (Visitors)
        $this->seedTable('visitors', $this->visitorsCount, function (int $i) use ($now, $firstNames, $lastNames, $motherNames, $addresses) {
            return [
                'national_id' => str_pad((string) (10000000000 + $i), 11, '0', STR_PAD_LEFT),
                'first_name' => $firstNames[$i % count($firstNames)],
                'last_name' => $lastNames[$i % count($lastNames)],
                'father_name' => $firstNames[($i + 3) % count($firstNames)],
                'mother_name' => $motherNames[$i % count($motherNames)],
                'address' => $addresses[$i % count($addresses)],
                'phone' => '09' . str_pad((string) (30000000 + ($i % 69999999)), 8, '0', STR_PAD_LEFT),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // 6. سجل الزيارات (Visit Records)
        $this->seedTable('visit_records', $this->visitRecordsCount, function (int $i) use ($now, $reasons, $visitorTypes, $statuses) {
            $daysAgo = $i % 30;
            $checkIn = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days -" . ($i % 480) . ' minutes'));
            $isCheckedOut = ($i % 4 !== 0); // 75% مسجلين خروج و 25% داخل المبنى
            $checkOut = $isCheckedOut ? date('Y-m-d H:i:s', strtotime($checkIn . ' +45 minutes')) : null;

            return [
                'visitor_id' => (($i - 1) % $this->visitorsCount) + 1,
                'directorate_id' => (($i - 1) % $this->directoratesCount) + 1,
                'room_id' => (($i - 1) % $this->roomsCount) + 1,
                'visit_reason' => $reasons[$i % count($reasons)],
                'badge_number' => 'V-2026-' . str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'visitor_type' => $visitorTypes[$i % count($visitorTypes)],
                'current_status' => $statuses[$i % count($statuses)],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'notes' => ($i % 3 === 0) ? "ملاحظة تجريبية للزيارة رقم {$i}" : null,
                'created_at' => $checkIn,
                'updated_at' => $now,
            ];
        });

        // 7. سجل تتبع حالات المعاملة (Visit Status Histories)
        $this->seedTable('visit_status_histories', $this->statusHistoriesCount, function (int $i) use ($now, $statuses) {
            $changedAt = date('Y-m-d H:i:s', strtotime('-' . ($i % 30) . ' days'));

            return [
                'visit_record_id' => (($i - 1) % $this->visitRecordsCount) + 1,
                'employee_id' => (($i - 1) % $this->employeesCount) + 1,
                'status' => $statuses[$i % count($statuses)],
                'notes' => ($i % 2 === 0) ? "تحديث حالة تلقائي #{$i}" : null,
                'changed_at' => $changedAt,
                'created_at' => $changedAt,
                'updated_at' => $now,
            ];
        });

        $this->command->info('✅ تم إدخال جميع البيانات الضخمة بنجاح!');
    }

    private function seedTable(string $table, int $total, callable $rowGenerator): void
    {
        $this->command->info("جاري تعبئة جدول {$table} ({$total} سجل)...");
        $bar = $this->command->getOutput()->createProgressBar($total);
        $bar->start();

        $batch = [];

        for ($i = 1; $i <= $total; $i++) {
            $batch[] = $rowGenerator($i);

            if (count($batch) === $this->chunkSize) {
                DB::table($table)->insert($batch);
                $bar->advance($this->chunkSize);
                $batch = [];
            }
        }

        if (! empty($batch)) {
            DB::table($table)->insert($batch);
            $bar->advance(count($batch));
        }

        $bar->finish();
        $this->command->newLine(2);
    }
}