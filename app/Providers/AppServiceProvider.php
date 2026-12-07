<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Dt;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        App::setLocale('ru');
        Carbon::setLocale('ru');
        Paginator::defaultView('vendor.pagination.ecocity');
        Paginator::defaultSimpleView('vendor.pagination.ecocity');

        // @dt($carbon) — дата и время ДД.ММ.ГГГГ ЧЧ:ММ в Asia/Almaty; @dtdate($carbon) — только дата.
        Blade::directive('dt', fn (string $expr) => "<?php echo e(\\App\\Support\\Dt::format($expr)); ?>");
        Blade::directive('dtdate', fn (string $expr) => "<?php echo e(\\App\\Support\\Dt::date($expr)); ?>");
        Blade::directive('dtinput', fn (string $expr) => "<?php echo e(\\App\\Support\\Dt::forInput($expr)); ?>");

        // Gate «admin» — для разделов только для администратора (/users, /applications, /reports, /audit)
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // Не более volunteer_form_rate_limit заявок в час с одного IP (значение читается при каждом запросе).
        RateLimiter::for('volunteer', function (Request $request) {
            return Limit::perHour((int) config('ecocity.volunteer_form_rate_limit'))->by($request->ip());
        });
    }
}
