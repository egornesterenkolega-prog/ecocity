<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** У user01: 2 непрочитанных и 1 прочитанное уведомление (A.4). */
class NotificationSeeder extends Seeder
{
    use SeedsRelativeDates;

    public function run(): void
    {
        $user = (int) DB::table('users')->where('email', 'user01@ecocity.wsk')->value('id');
        $e1 = (int) DB::table('events')->where('title', 'Субботник в Центральном парке')->value('id');
        $e3 = (int) DB::table('events')->where('title', 'Чистые улицы Старого города')->value('id');

        $items = [
            ['registration_confirmed', 'Регистрация команды «Зелёный патруль» на мероприятие «Субботник в Центральном парке» подтверждена.', "/events/$e1", $this->ago(4), $this->ago(3)],
            ['join_request_new', 'Новая заявка на вступление в команду «Зелёный патруль» от пользователя '.DB::table('users')->where('email', 'user28@ecocity.wsk')->value('name').'.', '/teams', $this->ago(0, 6), null],
            ['registration_confirmed', 'Команда «Зелёный патруль» поставлена в лист ожидания мероприятия «Чистые улицы Старого города».', "/events/$e3", $this->ago(1), null],
        ];
        foreach ($items as [$kind, $message, $url, $created, $read]) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(), 'type' => 'App\\Notifications\\DomainNotification',
                'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => $user,
                'data' => json_encode(['kind' => $kind, 'message' => $message, 'url' => $url], JSON_UNESCAPED_UNICODE),
                'read_at' => $read, 'created_at' => $created, 'updated_at' => $created,
            ]);
        }
    }
}
