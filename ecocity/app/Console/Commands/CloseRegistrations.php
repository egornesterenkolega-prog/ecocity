<?php

namespace App\Console\Commands;

use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Закрывает регистрацию у мероприятий с истёкшим периодом регистрации (идемпотентно)';

    public function handle(EventStatusService $statuses): int
    {
        $n = $statuses->closeDueRegistrations();
        $this->info("Обработано мероприятий: {$n}");

        return self::SUCCESS;
    }
}
