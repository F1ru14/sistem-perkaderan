<?php

namespace App\Providers;

use App\Models\RujukanMentor;
use App\Policies\RujukanPolicy;
use Carbon\Carbon;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Gate::policy(RujukanMentor::class, RujukanPolicy::class);
        Event::listen(DiagnosingHealth::class, function (): void {
            DB::select('select 1');
        });
    }
}
