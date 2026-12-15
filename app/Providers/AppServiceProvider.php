<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
        // Blok Inertia Shared Props:
        // Data 'errors' dan 'flash' (success/error) di-share otomatis ke SEMUA halaman Vue
        // sehingga setiap halaman bisa membaca $page.props.flash atau form.errors tanpa dikirim ulang di tiap Controller.
        \Inertia\Inertia::share([
            'errors' => function () {
                $sessionErrors = session()->get('errors');
                if (!$sessionErrors) {
                    return (object)[];
                }
                $bag = $sessionErrors->getBag('default');
                return $bag ? (object) $bag->getMessages() : (object)[];
            },
            'flash' => function () {
                return [
                    'success' => session('success'),
                    'error' => session('error'),
                ];
            },
        ]);
    }
}
