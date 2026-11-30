<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        Paginator::useBootstrapFive();

        Livewire::addPersistentMiddleware([EnsureEmailIsVerified::class]);

        RateLimiter::for('google-vision', fn () => Limit::perMinute(config('services.google_vision.per_minute')));

        /* Rende categories disponibile in tutte le views con la variabile $categories */
        View::composer('*', function ($view) {
            if (! $view->offsetExists('categories')) {
                $view->with('categories', once(fn () => Category::orderBy('name')->get()));
            }
        });

        /* Quando viene lanciato migrate:fresh o migrate:refresh elimina le immagini orfane in storage. */
        Event::listen(function (CommandFinished $event) {
            if ($event->exitCode === 0 && in_array($event->command, ['migrate:fresh', 'migrate:refresh'], true)) {
                Storage::disk('public')->deleteDirectory('articles');
            }
        });
    }
}
