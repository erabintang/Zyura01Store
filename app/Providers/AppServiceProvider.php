<?php

namespace App\Providers;

use App\Models\Category;
use App\Services\SettingService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\RecommendationService::class);
        $this->app->singleton(\App\Services\NotificationService::class);
        $this->app->singleton(\App\Services\StockService::class);
        $this->app->singleton(\App\Services\SettingService::class);
    }

    public function boot(): void
    {
        // Nyalakan MariaDB milik proyek (storage/mysql) bila belum berjalan.
        \App\Services\DatabaseRunner::ensure();

        // Pagination kustom (tanpa Tailwind, sesuai tema ZYURA01).
        Paginator::defaultView('partials.ui.pagination');

        View::share('brandName', config('zyura.brand.name'));
        View::share('brandTagline', config('zyura.brand.tagline'));

        View::composer(['partials.navbar', 'layouts.app'], function ($view): void {
            $categories = collect();
            $cartCount  = 0;
            $notifCount = 0;

            if (Schema::hasTable('categories')) {
                $categories = Category::query()
                    ->whereNull('parent_id')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->limit(10)
                    ->get();
            }

            if (auth()->check()) {
                $user = auth()->user();

                if (Schema::hasTable('carts')) {
                    $cartCount = $user->cartCount();
                }
                if (Schema::hasTable('notifications')) {
                    $notifCount = $user->unreadNotificationsCount();
                }
            }

            $view->with(compact('categories', 'cartCount', 'notifCount'));
        });

        View::composer(['layouts.panel', 'partials.sidebar'], function ($view): void {
            $notifCount           = 0;
            $profileMissing       = [];
            $profilePercent       = 100;
            $profileCompletionUrl = route('home');

            if (auth()->check()) {
                $user = auth()->user();

                if (Schema::hasTable('notifications')) {
                    $notifCount = $user->unreadNotificationsCount();
                }

                // Syarat profil wajib per peran (untuk banner & gerbang transaksi).
                $profiles             = app(\App\Services\ProfileService::class);
                $profileMissing       = $profiles->missing($user);
                $profilePercent       = $profiles->percent($user);
                $profileCompletionUrl = $profiles->completionUrl($user);
            }

            $view->with([
                'panelUser'            => auth()->user(),
                'notifCount'           => $notifCount,
                'profileMissing'       => $profileMissing,
                'profilePercent'       => $profilePercent,
                'profileCompletionUrl' => $profileCompletionUrl,
            ]);
        });
    }
}
