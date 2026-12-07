<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DirectionSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('directions')->insert([
            ['name' => 'Уборка парков и скверов', 'slug' => 'parks', 'placeholder_image' => 'event-park.jpg', 'sort_order' => 1,
                'description' => 'Очищаем зелёные зоны от мусора, листвы и сухих веток, наводим порядок на аллеях и в местах отдыха.'],
            ['name' => 'Очистка берегов водоёмов', 'slug' => 'waterfront', 'placeholder_image' => 'event-river.jpg', 'sort_order' => 2,
                'description' => 'Собираем пластик и бытовые отходы на берегах рек и озёр; собранный пластик отправляем на переработку.'],
            ['name' => 'Уборка городских улиц', 'slug' => 'streets', 'placeholder_image' => 'event-street.jpg', 'sort_order' => 3,
                'description' => 'Приводим в порядок дворы, улицы и общественные пространства города.'],
            ['name' => 'Озеленение территорий', 'slug' => 'greening', 'placeholder_image' => 'event-greening.jpg', 'sort_order' => 4,
                'description' => 'Высаживаем деревья, кустарники и цветы, ухаживаем за посадками.'],
            ['name' => 'Раздельный сбор отходов', 'slug' => 'sorting', 'placeholder_image' => 'event-sorting.jpg', 'sort_order' => 5,
                'description' => 'Проводим мастер-классы и акции по раздельному сбору отходов и формируем культуру переработки.'],
        ]);
    }
}
