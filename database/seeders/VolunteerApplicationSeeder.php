<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Заявки волонтёров (A.4): 3 на рассмотрении, 1 одобрена (создан user29), 1 отклонена. */
class VolunteerApplicationSeeder extends Seeder
{
    use SeedsRelativeDates;

    public function run(): void
    {
        $dir = DB::table('directions')->pluck('id', 'slug');
        $admin = (int) DB::table('users')->where('email', 'admin@ecocity.wsk')->value('id');
        $u29 = DB::table('users')->where('email', 'user29@ecocity.wsk')->first();

        $base = ['team_name' => null, 'comment' => null, 'consent' => true, 'reject_reason' => null,
            'decided_by' => null, 'decided_at' => null, 'user_id' => null, 'ip' => '127.0.0.1'];

        DB::table('volunteer_applications')->insert([
            array_merge($base, [
                'name' => 'Камила Рахимова', 'email' => 'kamila.rakhimova@example.kz', 'phone' => '+77051230001',
                'format' => 'individual', 'direction_id' => $dir['parks'], 'time_slots' => 'weekend',
                'comment' => 'Хочу участвовать по выходным.', 'status' => 'pending',
                'created_at' => $this->ago(2), 'updated_at' => $this->ago(2),
            ]),
            array_merge($base, [
                'name' => 'Виктор Ли', 'email' => 'viktor.li@example.kz', 'phone' => '+77051230002',
                'format' => 'team', 'team_name' => 'Листопад', 'direction_id' => $dir['greening'],
                'time_slots' => 'weekday_evening,weekend', 'status' => 'pending',
                'created_at' => $this->ago(1), 'updated_at' => $this->ago(1),
            ]),
            array_merge($base, [
                'name' => 'Сабина Омарова', 'email' => 'sabina.omarova@example.kz', 'phone' => '+77051230003',
                'format' => 'team', 'team_name' => 'Новые лица', 'direction_id' => $dir['waterfront'],
                'time_slots' => 'weekday_morning', 'status' => 'pending',
                'created_at' => $this->ago(0, 8), 'updated_at' => $this->ago(0, 8),
            ]),
            array_merge($base, [
                'name' => $u29->name, 'email' => $u29->email, 'phone' => $u29->phone,
                'format' => 'team', 'team_name' => 'Чистый берег', 'direction_id' => $dir['waterfront'],
                'time_slots' => 'weekend', 'status' => 'approved', 'decided_by' => $admin,
                'decided_at' => $this->ago(20), 'user_id' => $u29->id,
                'created_at' => $this->ago(21), 'updated_at' => $this->ago(20),
            ]),
            array_merge($base, [
                'name' => 'Ренат Ибрагимов', 'email' => 'renat.ibragimov@example.kz', 'phone' => '+77051230005',
                'format' => 'individual', 'direction_id' => $dir['streets'], 'time_slots' => 'weekday_evening',
                'status' => 'rejected', 'reject_reason' => 'Не удалось связаться по указанным контактам.',
                'decided_by' => $admin, 'decided_at' => $this->ago(10),
                'created_at' => $this->ago(11), 'updated_at' => $this->ago(10),
            ]),
        ]);
    }
}
