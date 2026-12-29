<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->is_admin);

        View::composer(
            ['layouts.*', 'customer.*', 'settings.*', 'board', 'emails.*'],
            fn ($view) => $view->with('business', Setting::current())
        );
    }
}
