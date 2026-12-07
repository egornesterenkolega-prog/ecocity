<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use SeedsRelativeDates;

    public function run(): void
    {
        $adminHash = Hash::make('adminpass');
        $admin2Hash = Hash::make('adminpass2');
        $userHash = Hash::make('userpass1'); // один хеш на всех 30 пользователей (быстрее)
        $created = $this->ago(90);

        $rows = [
            $this->row('Администратор EcoCity', 'admin@ecocity.wsk', '+77010000001', $adminHash, 'admin', $created),
            $this->row('Второй администратор', 'admin2@ecocity.wsk', '+77010000002', $admin2Hash, 'admin', $created),
        ];

        $names = [
            'Айгерим Сатпаева', 'Данияр Ермеков', 'Мария Иванова', 'Алексей Петров', 'Жанна Касымова',
            'Ерлан Нургалиев', 'Ольга Смирнова', 'Бауыржан Тлеуов', 'Анна Кузнецова', 'Тимур Оспанов',
            'Екатерина Попова', 'Нурлан Абдрахманов', 'Дарья Соколова', 'Асель Мукашева', 'Сергей Волков',
            'Динара Жумабекова', 'Игорь Морозов', 'Алия Бекмуратова', 'Павел Новиков', 'Гульназ Серикбаева',
            'Андрей Лебедев', 'Мадина Тулегенова', 'Наталья Орлова', 'Руслан Кенжебаев', 'Виктория Зайцева',
            'Арман Дюсенов', 'Юлия Михайлова', 'Самат Ахметов', 'Елена Фёдорова', 'Максим Громов',
        ];
        foreach ($names as $i => $name) {
            $n = $i + 1;
            $rows[] = $this->row($name, sprintf('user%02d@ecocity.wsk', $n), sprintf('+7%s%07d', $n % 2 ? '701' : '702', 1000 + $n),
                $userHash, 'user', $this->ago(60), $n === 30);
        }
        DB::table('users')->insert($rows);
    }

    /** @return array<string,mixed> */
    private function row(string $name, string $email, string $phone, string $hash, string $role, $created, bool $blocked = false): array
    {
        return [
            'name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $hash, 'role' => $role,
            'is_blocked' => $blocked, 'blocked_reason' => $blocked ? 'Нарушение правил сообщества' : null,
            'blocked_at' => $blocked ? $this->ago(5) : null, 'must_change_password' => false,
            'created_at' => $created, 'updated_at' => $created,
        ];
    }
}
