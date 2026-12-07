<?php

/* Тексты внутренних уведомлений. Ключ = $kind в Notifier::send(). */
return [
    'join_request_new' => 'Новая заявка на вступление в команду «:team» от пользователя :user.',
    'join_request_approved' => 'Ваша заявка на вступление в команду «:team» одобрена.',
    'join_request_rejected' => 'Ваша заявка на вступление в команду «:team» отклонена.',
    'join_request_cancelled' => 'Ваша заявка на вступление в команду «:team» аннулирована.',
    'member_kicked' => 'Вы исключены из команды «:team».',
    'captain_transferred' => 'Права капитана команды «:team» переданы пользователю :user.',
    'registration_confirmed' => 'Регистрация команды «:team» на мероприятие «:event» подтверждена.',
    'registration_confirmed_waitlist' => 'Освободились места: регистрация команды «:team» на мероприятие «:event» подтверждена из листа ожидания.',
    'waitlist_expired' => 'Лист ожидания на мероприятие «:event» истёк: регистрация команды «:team» не подтверждена.',
    'team_removed_by_admin' => 'Команда «:team» исключена администратором из мероприятия «:event». Причина: :reason',
    'event_cancelled' => 'Мероприятие «:event» отменено. Причина: :reason',
    'event_changed' => 'Изменены дата, время или адрес мероприятия «:event».',
    'volunteer_application_new' => 'Новая заявка волонтёра: :name.',
];
