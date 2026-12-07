<?php

namespace Database\Seeders;

use App\Models\TeamInvite;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Команды, членство (с историей), заявки на вступление, приглашения (A.2). */
class TeamSeeder extends Seeder
{
    use SeedsRelativeDates;

    public const INVITE_ACTIVE = 'TESTINVITE0000000000000000000000000000001';

    public const INVITE_EXPIRED = 'TESTINVITE0000000000000000000000000000002';

    public function run(): void
    {
        $uid = fn (int $n) => (int) DB::table('users')->where('email', sprintf('user%02d@ecocity.wsk', $n))->value('id');
        $adminId = (int) DB::table('users')->where('email', 'admin@ecocity.wsk')->value('id');

        // [название, капитан, участники(от..до)]
        $teams = [
            ['Зелёный патруль', 1, [1, 5], 'Двор за двором: регулярно наводим порядок в парках и скверах района.'],
            ['Чистый берег', 6, [6, 12], 'Команда любителей воды и чистых набережных.'],
            ['Эко-десант', 13, [13, 20], 'Быстрый выезд на любую уборку — от рек до городских улиц.'],
            ['Листопад', 21, [21, 23], 'Осенью — граблями, весной — саженцами.'],
            ['Городские садовники', 24, [24, 25], 'Сажаем деревья и ухаживаем за клумбами.'],
            ['Одиночка', 26, [26, 26], 'Небольшая команда единомышленников.'],
        ];

        $teamIds = [];
        foreach ($teams as [$name, $captain, [$from, $to], $desc]) {
            $teamId = DB::table('teams')->insertGetId([
                'name' => $name, 'description' => $desc, 'disbanded_at' => null,
                'created_at' => $this->ago(45), 'updated_at' => $this->ago(45),
            ]);
            $teamIds[$name] = $teamId;
            for ($n = $from; $n <= $to; $n++) {
                DB::table('team_members')->insert([
                    'team_id' => $teamId, 'user_id' => $uid($n), 'is_captain' => $n === $captain,
                    'joined_at' => ($name === 'Зелёный патруль' && $n === 5) ? $this->ago(10) : $this->ago(40),
                    'left_at' => null, 'leave_reason' => null,
                ]);
            }
        }

        // «Старая гвардия» — расформирована в D−30; ранее в ней состоял user27 (капитан)
        $old = DB::table('teams')->insertGetId([
            'name' => 'Старая гвардия', 'description' => 'Расформированная команда.',
            'disbanded_at' => $this->ago(30), 'created_at' => $this->ago(60), 'updated_at' => $this->ago(30),
        ]);
        DB::table('team_members')->insert([
            'team_id' => $old, 'user_id' => $uid(27), 'is_captain' => true,
            'joined_at' => $this->ago(60), 'left_at' => $this->ago(30), 'leave_reason' => 'team_disbanded',
        ]);

        // заявки на вступление
        $req = fn (string $team, int $user, string $status, $created, array $extra = []) => DB::table('team_join_requests')->insert(array_merge([
            'team_id' => $teamIds[$team], 'user_id' => $uid($user), 'status' => $status, 'comment' => null,
            'decided_by' => null, 'decided_at' => null, 'created_at' => $created, 'updated_at' => $created,
        ], $extra));
        $req('Листопад', 27, 'pending', $this->ago(1));
        $req('Зелёный патруль', 28, 'pending', $this->ago(0, 6));
        $req('Эко-десант', 28, 'pending', $this->ago(0, 5));
        // user29: отклонена в D−2 ч (повторная подача недоступна ещё reapply_cooldown_hours)
        $req('Чистый берег', 29, 'rejected', $this->ago(3), [
            'comment' => 'Пока нет мест в основном составе.', 'decided_by' => $adminId ?: $uid(6),
            'decided_at' => $this->ago(0, 2), 'updated_at' => $this->ago(0, 2),
        ]);
        // решение принимал капитан команды (user06), а не админ
        DB::table('team_join_requests')->where('user_id', $uid(29))->update(['decided_by' => $uid(6)]);

        // приглашения «Чистого берега» — в БД только хеш токена
        DB::table('team_invites')->insert([
            ['team_id' => $teamIds['Чистый берег'], 'created_by' => $uid(6), 'token_hash' => TeamInvite::hashToken(self::INVITE_ACTIVE),
                'expires_at' => $this->ago(-3), 'max_uses' => 5, 'uses_count' => 0, 'revoked_at' => null, 'created_at' => $this->ago(1)],
            ['team_id' => $teamIds['Чистый берег'], 'created_by' => $uid(6), 'token_hash' => TeamInvite::hashToken(self::INVITE_EXPIRED),
                'expires_at' => $this->ago(1), 'max_uses' => 5, 'uses_count' => 0, 'revoked_at' => null, 'created_at' => $this->ago(4)],
        ]);
    }
}
