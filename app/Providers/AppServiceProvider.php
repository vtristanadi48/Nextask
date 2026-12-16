<?php

namespace App\Providers;

use App\Models\BantuanToken;
use App\Models\ChatGrup;
use App\Models\User;
use App\View\Composers\DashboardNavbarComposer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewContract;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('akses-chat-grup', function (User $user, ChatGrup $grup) {
            return $grup->isAnggota($user);
        });

        View::composer('components.dashboard-sidebar', function (ViewContract $view) {
            /** @var User|null $user */
            $user = auth()->user();

            $view->with('pendingHelpTokenCount', $user?->hasRole('admin')
                ? BantuanToken::query()->where('status', 'menunggu')->count()
                : 0);
        });

        View::composer('components.dashboard-navbar', DashboardNavbarComposer::class);
    }
}
