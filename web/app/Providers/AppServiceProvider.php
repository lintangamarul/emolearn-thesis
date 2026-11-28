<?php

namespace App\Providers;

use App\Models\ModelVersi;
use App\Models\Prediksi;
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
        View::composer('layouts.app', function ($view) {
            $modelBadge = 'v1.0.0 · MTL-XAI';
            $reviewCount = 0;

            try {
                if (Schema::hasTable('model_versi')) {
                    $active = ModelVersi::where('is_active', true)->first() ?? ModelVersi::first();
                    if ($active) {
                        if (preg_match('/v\d+(?:\.\d+)*/i', $active->nama, $m)) {
                            $modelBadge = $m[0] . ' · MTL-XAI';
                        } else {
                            $modelBadge = \Illuminate\Support\Str::limit($active->nama, 18, '');
                        }
                    }
                }

                if (Schema::hasTable('prediksi')) {
                    $reviewCount = Prediksi::where(function ($q) {
                        $q->where('needs_review', true)
                            ->orWhere('is_consistent', false);
                    })->count();
                }
            } catch (\Throwable) {
                // Abaikan saat migrasi awal
            }

            $view->with('sidebarModelBadge', $modelBadge);
            $view->with('sidebarReviewCount', $reviewCount);
        });
    }
}
