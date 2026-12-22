<?php

namespace Stepanenko3\NovaCards;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Nova;

class NovaCardsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->config();

        // Also for __() in PHP: the cards' server messages and texts passed to the cards.
        $this->loadJsonTranslationsFrom(__DIR__ . '/../resources/lang');

        $this->app->booted(function (): void {
            $this->routes();
        });

        Nova::serving(function (ServingNova $event): void {
            Nova::script('nova-cards', __DIR__ . '/../dist/js/entry.js');
            Nova::style('nova-cards', __DIR__ . '/../dist/css/card.css');

            $this->translations($event->app->getLocale());
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/nova-cards'),
            ], 'nova-cards-lang');
        }
    }

    public function register(): void
    {
        $this->app->singleton(MarkdownConverter::class, LaravelMarkdownConverter::class);
    }

    /**
     * The cards' strings for the app's locale: the package's file, then the app's own
     * lang/vendor/nova-cards/{locale}.json and lang/vendor/nova/{locale}.json, which win.
     */
    protected function translations(string $locale): void
    {
        foreach ([
            __DIR__ . "/../resources/lang/{$locale}.json",
            $this->app->langPath("vendor/nova-cards/{$locale}.json"),
            $this->app->langPath("vendor/nova/{$locale}.json"),
        ] as $file) {
            Nova::translations($file);
        }
    }

    protected function routes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware(['nova'])
            ->prefix('nova-vendor/stepanenko3/nova-cards')
            ->group(__DIR__ . '/../routes/api.php');
    }

    private function config(): void
    {
        if ($this->app->runningInConsole()) {
            // Publish config
            $this->publishes([
                __DIR__ . '/../config/' => config_path(),
            ], 'config');
        }

        $this->mergeConfigFrom(
            __DIR__ . '/../config/nova-cards.php',
            'nova-cards'
        );
    }
}
