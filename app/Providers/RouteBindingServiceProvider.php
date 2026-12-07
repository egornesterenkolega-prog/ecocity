<?php

namespace App\Providers;

use App\Models\EventRegistration;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class RouteBindingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Имена параметров маршрутов отличаются от имён моделей — привязываем явно.
        Route::model('joinRequest', TeamJoinRequest::class);
        Route::model('application', VolunteerApplication::class);
        Route::model('invite', TeamInvite::class);
        Route::model('registration', EventRegistration::class);
    }
}
