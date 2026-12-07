<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Нагрузочные данные: 2000 пользователей, 300 команд, 200 мероприятий с регистрациями.
 * Не вызывается из DatabaseSeeder:  php artisan db:seed --class=LoadTestSeeder
 * Только массовые insert() пачками. Данные согласованы с ограничениями БД и правилами раздела 8.
 */
class LoadTestSeeder extends Seeder
{
    use SeedsRelativeDates;

    private const CHUNK = 500;

    public function run(): void
    {
        mt_srand(20260101);
        $maxTeam = (int) config('ecocity.max_team_size');
        $minTeam = (int) config('ecocity.min_team_size');
        $run = base_convert((string) time(), 10, 36); // чтобы повторный запуск не конфликтовал по email/названиям
        $hash = Hash::make('userpass1');
        $now = now();

        DB::transaction(function () use ($maxTeam, $minTeam, $run, $hash, $now) {
            $uBase = (int) DB::table('users')->max('id');
            $tBase = (int) DB::table('teams')->max('id');
            $eBase = (int) DB::table('events')->max('id');
            $rBase = (int) DB::table('event_registrations')->max('id');
            $adminId = (int) DB::table('users')->where('role', 'admin')->value('id');
            $dirIds = DB::table('directions')->pluck('id')->all();

            // ---- пользователи
            $rows = [];
            for ($i = 1; $i <= 2000; $i++) {
                $rows[] = [
                    'id' => $uBase + $i, 'name' => "Нагрузка Тест{$i}", 'email' => "lt{$run}_{$i}@load.test",
                    'phone' => sprintf('+7703%07d', $uBase + $i),
                    'password' => $hash, 'role' => 'user', 'is_blocked' => false, 'blocked_reason' => null, 'blocked_at' => null,
                    'must_change_password' => false, 'created_at' => $now, 'updated_at' => $now,
                ];
            }
            $this->insertChunked('users', $rows);

            // ---- команды и членство
            $teams = $members = $teamUsers = [];
            $cursor = 1;
            for ($t = 1; $t <= 300; $t++) {
                $size = mt_rand($minTeam, $maxTeam);
                if ($cursor + $size - 1 > 2000) {
                    $size = max(1, 2000 - $cursor + 1);
                }
                $tid = $tBase + $t;
                $teams[] = ['id' => $tid, 'name' => "Нагрузочная команда {$run}-{$t}", 'description' => null,
                    'disbanded_at' => null, 'created_at' => $now, 'updated_at' => $now];
                for ($k = 0; $k < $size; $k++) {
                    $uid = $uBase + $cursor++;
                    $teamUsers[$tid][] = $uid;
                    $members[] = ['team_id' => $tid, 'user_id' => $uid, 'is_captain' => $k === 0,
                        'joined_at' => $now, 'left_at' => null, 'leave_reason' => null];
                }
            }
            $this->insertChunked('teams', $teams);
            $this->insertChunked('team_members', $members);

            // ---- мероприятия и регистрации
            $statusPlan = array_merge(
                array_fill(0, 10, 'draft'), array_fill(0, 70, 'registration_open'), array_fill(0, 40, 'registration_closed'),
                array_fill(0, 60, 'completed'), array_fill(0, 20, 'cancelled'));
            shuffle($statusPlan);

            $teamIds = array_keys($teamUsers);
            $busy = []; // teamId => [[start,end], ...] действующие регистрации
            $events = $history = $regs = $snap = [];
            $rid = $rBase;
            foreach ($statusPlan as $i => $status) {
                $eid = $eBase + $i + 1;
                $day = match ($status) {
                    'completed' => -mt_rand(3, 150),
                    'registration_closed' => mt_rand(1, 20),
                    default => mt_rand(3, 150),
                };
                $startH = mt_rand(8, 15);
                $start = $this->at($day, $startH);
                $end = $this->at($day, $startH + 3);
                $cap = mt_rand(30, 120);
                $events[] = [
                    'id' => $eid, 'title' => "Нагрузочное мероприятие {$run}-".($i + 1), 'direction_id' => $dirIds[array_rand($dirIds)],
                    'description' => 'Автоматически созданное мероприятие для проверки производительности списков и отчётов.',
                    'starts_at' => $start, 'ends_at' => $end, 'address' => 'Адрес '.($i + 1).', Астана', 'capacity' => $cap,
                    'registration_starts_at' => $this->at($day - 30, 9), 'registration_ends_at' => $this->at($day - 1, 18),
                    'status' => $status, 'cancel_reason' => $status === 'cancelled' ? 'Мероприятие отменено организаторами (нагрузочные данные).' : null,
                    'image' => null, 'version' => 1, 'created_by' => $adminId ?: null, 'created_at' => $now, 'updated_at' => $now,
                ];
                $history[] = ['event_id' => $eid, 'from_status' => null, 'to_status' => 'draft', 'changed_by' => $adminId ?: null, 'comment' => null, 'created_at' => $now];
                if ($status === 'draft') {
                    continue;
                }
                $history[] = ['event_id' => $eid, 'from_status' => 'draft', 'to_status' => $status === 'cancelled' ? 'cancelled' : 'registration_open',
                    'changed_by' => $adminId ?: null, 'comment' => null, 'created_at' => $now];

                // кандидаты в регистрации
                $candidates = (array) array_rand(array_flip($teamIds), mt_rand(5, 15));
                $occupied = 0;
                foreach ($candidates as $tid) {
                    $size = count($teamUsers[$tid]);
                    $sTs = $start->getTimestamp();
                    $eTs = $end->getTimestamp();
                    $regStatus = null;
                    if ($status === 'cancelled') {
                        $regStatus = 'event_cancelled'; // не действующая — пересечения не учитываются
                    } else {
                        foreach ($busy[$tid] ?? [] as [$bs, $be]) {
                            if ($bs < $eTs && $be > $sTs) {
                                continue 2; // пересечение по времени
                            }
                        }
                        if ($occupied + $size <= $cap) {
                            $regStatus = 'confirmed';
                            $occupied += $size;
                        } elseif ($status === 'registration_open') {
                            $regStatus = 'waitlist';
                        } else {
                            $regStatus = 'waitlist_expired';
                        }
                        if (in_array($regStatus, ['confirmed', 'waitlist'], true)) {
                            $busy[$tid][] = [$sTs, $eTs];
                        }
                    }
                    $rid++;
                    $regs[] = [
                        'id' => $rid, 'event_id' => $eid, 'team_id' => $tid, 'status' => $regStatus, 'members_count' => $size,
                        'registered_by' => $teamUsers[$tid][0], 'queued_at' => $regStatus === 'waitlist' ? $now : null,
                        'confirmed_at' => $regStatus === 'confirmed' ? $now : null,
                        'cancelled_at' => in_array($regStatus, ['event_cancelled', 'waitlist_expired'], true) ? $now : null,
                        'cancel_reason' => null, 'created_at' => $now, 'updated_at' => $now,
                    ];
                    if ($regStatus === 'confirmed') {
                        foreach ($teamUsers[$tid] as $u) {
                            $snap[] = ['registration_id' => $rid, 'user_id' => $u,
                                'attended' => $status === 'completed' ? (mt_rand(1, 100) <= 85) : null];
                        }
                    }
                }
                if ($status === 'registration_closed' || $status === 'completed') {
                    $history[] = ['event_id' => $eid, 'from_status' => 'registration_open', 'to_status' => 'registration_closed', 'changed_by' => null, 'comment' => null, 'created_at' => $now];
                }
                if ($status === 'completed') {
                    $history[] = ['event_id' => $eid, 'from_status' => 'registration_closed', 'to_status' => 'completed', 'changed_by' => $adminId ?: null, 'comment' => null, 'created_at' => $now];
                }
            }
            $this->insertChunked('events', $events);
            $this->insertChunked('event_status_history', $history);
            $this->insertChunked('event_registrations', $regs);
            $this->insertChunked('registration_members', $snap);
        });
    }

    /** @param list<array<string,mixed>> $rows */
    private function insertChunked(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
