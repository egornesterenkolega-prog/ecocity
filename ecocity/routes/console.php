<?php

use Illuminate\Support\Facades\Schedule;

// Автоматическое закрытие регистрации (идемпотентно). Запуск: php artisan schedule:work
Schedule::command('events:close-registrations')->everyMinute()->withoutOverlapping();
