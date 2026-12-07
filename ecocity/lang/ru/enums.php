<?php

return [
    'user_role' => ['user' => 'Пользователь', 'admin' => 'Администратор'],
    'event_status' => [
        'draft' => 'Черновик',
        'registration_open' => 'Регистрация открыта',
        'registration_closed' => 'Регистрация закрыта',
        'completed' => 'Завершено',
        'cancelled' => 'Отменено',
    ],
    'registration_status' => [
        'confirmed' => 'Подтверждена',
        'waitlist' => 'В листе ожидания',
        'cancelled_by_team' => 'Отменена командой',
        'removed_by_admin' => 'Исключена администратором',
        'event_cancelled' => 'Отменена в связи с отменой мероприятия',
        'waitlist_expired' => 'Не подтверждена (лист ожидания истёк)',
    ],
    'join_request_status' => [
        'pending' => 'На рассмотрении',
        'approved' => 'Одобрена',
        'rejected' => 'Отклонена',
        'revoked' => 'Отозвана',
        'cancelled' => 'Аннулирована',
    ],
    'volunteer_application_status' => [
        'pending' => 'На рассмотрении',
        'approved' => 'Одобрена',
        'rejected' => 'Отклонена',
    ],
    'leave_reason' => [
        'left' => 'Вышел сам',
        'kicked_by_captain' => 'Исключён капитаном',
        'kicked_by_admin' => 'Исключён администратором',
        'blocked' => 'Заблокирован',
        'team_disbanded' => 'Команда расформирована',
    ],
    'participation_format' => [
        'individual' => 'Индивидуальное участие',
        'team' => 'Участие в составе команды',
    ],
    'time_slot' => [
        'weekday_morning' => 'Будние дни утром',
        'weekday_evening' => 'Будние дни вечером',
        'weekend' => 'Выходные дни',
    ],
];
