<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Демонстрационные данные строго по Приложению А. LoadTestSeeder отдельно и не вызывается. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->call([
                DirectionSeeder::class,
                UserSeeder::class,
                TeamSeeder::class,
                EventSeeder::class,
                VolunteerApplicationSeeder::class,
                NotificationSeeder::class,
            ]);
        });
    }
}
