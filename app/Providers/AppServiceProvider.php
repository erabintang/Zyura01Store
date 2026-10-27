<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('partials.navbar', function ($view) {
            $categories = collect();
            $cartCount = 0;

            if (Schema::hasTable('categories')) {
                $categories = Category::query()
                    ->parents()
                    ->with('children')
                    ->orderBy('sort_order')
                    ->get();
            }

            if (auth()->check() && Schema::hasTable('carts')) {
                $cartCount = auth()->user()->cartCount();
            }

            $view->with(compact('categories', 'cartCount'));
        });
    }
}
