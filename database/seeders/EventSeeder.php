<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Мероприятия 1–8 (A.3), история статусов, регистрации, снимки составов, присутствие. */
class EventSeeder extends Seeder
{
    use SeedsRelativeDates;

    public function run(): void
    {
        $admin = (int) DB::table('users')->where('email', 'admin@ecocity.wsk')->value('id');
        $dir = DB::table('directions')->pluck('id', 'slug');
        $team = DB::table('teams')->pluck('id', 'name');

        // [название, направление, статус, день, начало, конец, рег.с (день), рег.по (день), лимит, адрес, описание]
        $events = [
            1 => ['Субботник в Центральном парке', 'parks', 'registration_open', 7, [10, 14], [-5, 5], 20, 'Центральный парк, главный вход',
                'Весенний субботник: убираем аллеи и газоны, собираем листья и сухие ветки, приводим в порядок зоны отдыха. Перчатки и мешки выдаём на месте.'],
            2 => ['Очистка берега реки Есиль', 'waterfront', 'registration_open', 7, [13, 17], [-5, 6], 15, 'Набережная реки Есиль, пляжная зона',
                'Очищаем береговую линию от пластика и бытового мусора. Собранный пластик отправим на переработку, всем участникам выдадим перчатки.'],
            3 => ['Чистые улицы Старого города', 'streets', 'registration_open', 12, [9, 12], [-3, 10], 10, 'ул. Кенесары, 40, сбор у входа во двор',
                'Наводим порядок во дворах и на улицах Старого города: тротуары, газоны, остановки. Проведём инструктаж по технике безопасности.'],
            4 => ['Высадка деревьев в сквере Победы', 'greening', 'registration_closed', 2, [10, 15], [-10, -1], 30, 'Сквер Победы, центральная аллея',
                'Высаживаем молодые деревья и кустарники в сквере Победы. Саженцы и инвентарь предоставляет EcoCity, участникам нужна удобная одежда.'],
            5 => ['Весенняя уборка набережной', 'waterfront', 'completed', -20, [10, 13], [-35, -22], 25, 'Набережная, южный участок',
                'Весенняя уборка набережной после зимы: собираем мусор у воды, расчищаем тропинки и места отдыха горожан.'],
            6 => ['Эко-марафон', 'streets', 'cancelled', 15, [8, 12], [-10, 10], 50, 'Проспект Мангилик Ел, старт у центральной площади',
                'Эко-марафон: участники пробегают маршрут по улицам города и собирают мусор по пути. Победит самая чистая команда.'],
            7 => ['Озеленение школьного двора', 'greening', 'draft', 30, [10, 13], [5, 25], 20, 'Школа №12, школьный двор',
                'Вместе со школьниками высаживаем деревья и разбиваем клумбы на школьном дворе, оформляем дорожки.'],
            8 => ['Уборка лесопарка', 'parks', 'registration_open', 25, [10, 14], [2, 20], 40, 'Лесопарк, северная опушка',
                'Большая осенняя уборка лесопарка: убираем тропы и поляны, вывозим мусор и обустраиваем места для пикников.'],
        ];

        $id = [];
        foreach ($events as $n => [$title, $slug, $status, $day, [$sh, $eh], [$rs, $re], $cap, $addr, $desc]) {
            $id[$n] = DB::table('events')->insertGetId([
                'title' => $title, 'direction_id' => $dir[$slug], 'description' => $desc,
                'starts_at' => $this->at($day, $sh), 'ends_at' => $this->at($day, $eh), 'address' => $addr, 'capacity' => $cap,
                'registration_starts_at' => $this->at($rs, 9), 'registration_ends_at' => $this->at($re, 18),
                'status' => $status,
                'cancel_reason' => $n === 6 ? 'Неблагоприятный прогноз погоды: штормовое предупреждение' : null,
                'image' => null, 'version' => 1, 'created_by' => $admin,
                'created_at' => $this->ago(40), 'updated_at' => $this->ago($n === 5 ? 20 : 1),
            ]);
        }

        // история статусов 4, 5, 6 — исполнитель admin@ecocity.wsk
        $hist = [
            [4, null, 'draft', $this->ago(12), 'Создано'],
            [4, 'draft', 'registration_open', $this->at(-10, 9), null],
            [4, 'registration_open', 'registration_closed', $this->at(-1, 18), 'Досрочное закрытие регистрации'],
            [5, null, 'draft', $this->ago(37), 'Создано'],
            [5, 'draft', 'registration_open', $this->at(-35, 9), null],
            [5, 'registration_open', 'registration_closed', $this->at(-22, 18), null],
            [5, 'registration_closed', 'completed', $this->at(-20, 14), 'Мероприятие проведено'],
            [6, null, 'draft', $this->ago(12), 'Создано'],
            [6, 'draft', 'registration_open', $this->at(-10, 9), null],
            [6, 'registration_open', 'cancelled', $this->ago(2), 'Неблагоприятный прогноз погоды: штормовое предупреждение'],
        ];
        foreach ($hist as [$e, $from, $to, $at, $comment]) {
            DB::table('event_status_history')->insert([
                'event_id' => $id[$e], 'from_status' => $from, 'to_status' => $to,
                'changed_by' => $admin, 'comment' => $comment, 'created_at' => $at,
            ]);
        }

        $captain = fn (string $t) => (int) DB::table('team_members')->where('team_id', $team[$t])->where('is_captain', true)->whereNull('left_at')->value('user_id');
        $members = fn (string $t) => DB::table('team_members')->where('team_id', $team[$t])->whereNull('left_at')->orderBy('user_id')->pluck('user_id')->all();

        // [мероприятие, команда, статус, кол-во, queued_at, confirmed_at, cancelled_at, причина, снимок (null = текущий состав)]
        $regs = [
            [1, 'Зелёный патруль', 'confirmed', 5, null, $this->ago(4), null, null, null],
            [1, 'Чистый берег', 'confirmed', 7, null, $this->ago(3), null, null, null],
            [2, 'Эко-десант', 'confirmed', 8, null, $this->ago(3), null, null, null],
            [3, 'Эко-десант', 'confirmed', 8, null, $this->ago(2), null, null, null],
            [3, 'Зелёный патруль', 'waitlist', 5, $this->ago(1), null, null, null, null],
            [4, 'Листопад', 'confirmed', 3, null, $this->ago(8), null, null, null],
            [4, 'Городские садовники', 'confirmed', 2, null, $this->ago(8), null, null, null],
            [5, 'Зелёный патруль', 'confirmed', 4, null, $this->ago(30), null, null, [1, 2, 3, 4]],
            [5, 'Эко-десант', 'confirmed', 8, null, $this->ago(30), null, null, null],
            [6, 'Чистый берег', 'event_cancelled', 7, null, $this->ago(8), $this->ago(2),
                'Неблагоприятный прогноз погоды: штормовое предупреждение', false],
        ];
        foreach ($regs as [$e, $t, $status, $count, $queued, $confirmed, $cancelled, $reason, $snap]) {
            $regId = DB::table('event_registrations')->insertGetId([
                'event_id' => $id[$e], 'team_id' => $team[$t], 'status' => $status, 'members_count' => $count,
                'registered_by' => $captain($t), 'queued_at' => $queued, 'confirmed_at' => $confirmed,
                'cancelled_at' => $cancelled, 'cancel_reason' => $reason,
                'created_at' => $queued ?? $confirmed, 'updated_at' => $cancelled ?? $queued ?? $confirmed,
            ]);
            if ($status !== 'confirmed') {
                continue; // снимок — только у подтверждённых
            }
            if (is_array($snap)) {
                $userIds = array_map(fn (int $n) => (int) DB::table('users')->where('email', sprintf('user%02d@ecocity.wsk', $n))->value('id'), $snap);
            } else {
                $userIds = $members($t);
            }
            $rows = [];
            foreach ($userIds as $u) {
                $attended = null;
                if ($e === 5) {
                    $email = DB::table('users')->where('id', $u)->value('email');
                    $attended = ! in_array($email, ['user19@ecocity.wsk', 'user20@ecocity.wsk'], true);
                }
                $rows[] = ['registration_id' => $regId, 'user_id' => $u, 'attended' => $attended];
            }
            DB::table('registration_members')->insert($rows);
        }

        // аудит основных действий (несколько записей)
        foreach ([4, 5, 6] as $e) {
            DB::table('audit_logs')->insert([
                'user_id' => $admin, 'action' => 'event.created', 'subject_type' => 'Event', 'subject_id' => $id[$e],
                'old_values' => null, 'new_values' => json_encode(['title' => $events[$e][0]], JSON_UNESCAPED_UNICODE),
                'ip' => '127.0.0.1', 'created_at' => $this->ago(12),
            ]);
        }
        DB::table('audit_logs')->insert([
            'user_id' => $admin, 'action' => 'event.status_changed', 'subject_type' => 'Event', 'subject_id' => $id[6],
            'old_values' => json_encode(['status' => 'registration_open']), 'new_values' => json_encode(['status' => 'cancelled']),
            'ip' => '127.0.0.1', 'created_at' => $this->ago(2),
        ]);
    }
}
