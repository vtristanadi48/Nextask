<?php

namespace App\Providers;

use App\Models\BantuanToken;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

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
        view()->composer('components.dashboard-sidebar', function (View $view): void {
            $user = Auth::user();
            $pendingHelpTokenCount = $user instanceof User && $user->hasRole('admin')
                ? BantuanToken::query()->where('status', 'menunggu')->count()
                : 0;

            $view->with('pendingHelpTokenCount', $pendingHelpTokenCount);
        });
    }
}
