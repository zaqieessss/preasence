<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

class IndonesianHolidaySeeder extends Seeder
{
    /**
     * Seed Indonesian national holidays (SKB 3 Menteri 2026).
     */
    public function run(): void
    {
        $holidays = [
            ['date' => '2026-01-01', 'name' => 'Tahun Baru 2026 Masehi'],
            ['date' => '2026-01-16', 'name' => 'Isra Mikraj Nabi Muhammad SAW'],
            ['date' => '2026-02-17', 'name' => 'Tahun Baru Imlek 2577 Kongzili'],
            ['date' => '2026-03-19', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)'],
            ['date' => '2026-03-21', 'name' => 'Hari Raya Idulfitri 1447 Hijriah (Hari Pertama)'],
            ['date' => '2026-03-22', 'name' => 'Hari Raya Idulfitri 1447 Hijriah (Hari Kedua)'],
            ['date' => '2026-04-03', 'name' => 'Wafat Yesus Kristus (Jumat Agung)'],
            ['date' => '2026-04-05', 'name' => 'Kebangkitan Yesus Kristus (Paskah)'],
            ['date' => '2026-05-01', 'name' => 'Hari Buruh Internasional'],
            ['date' => '2026-05-14', 'name' => 'Kenaikan Yesus Kristus'],
            ['date' => '2026-05-27', 'name' => 'Hari Raya Iduladha 1447 Hijriah'],
            ['date' => '2026-05-31', 'name' => 'Hari Raya Waisak 2570 BE'],
            ['date' => '2026-06-01', 'name' => 'Hari Lahir Pancasila'],
            ['date' => '2026-06-16', 'name' => 'Tahun Baru Islam 1448 Hijriah'],
            ['date' => '2026-08-17', 'name' => 'Proklamasi Kemerdekaan Republik Indonesia'],
            ['date' => '2026-08-25', 'name' => 'Maulid Nabi Muhammad SAW'],
            ['date' => '2026-12-25', 'name' => 'Kelahiran Yesus Kristus (Hari Raya Natal)'],
        ];

        foreach ($holidays as $holiday) {
            $payload = [
                'type' => 'holiday',
                'name' => $holiday['name'],
                'description' => 'Hari Libur Nasional Indonesia 2026 (SKB 3 Menteri)',
            ];

            $existing = Holiday::whereDate('date', $holiday['date'])->first();
            if ($existing) {
                $existing->update($payload);
            } else {
                Holiday::create(array_merge(['date' => $holiday['date']], $payload));
            }
        }
    }
}
