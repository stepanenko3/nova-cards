<?php

namespace Laravel\Nova;

use Illuminate\Routing\RouteRegistrar;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Laravel\Nova\Events\ServingNova;

/**
 * Test-only stand-in for Laravel\Nova\Nova (only the methods packages call).
 */
class Nova
{
    /** @var array<int, Tool> */
    public static array $tools = [];

    /** @var array<string, string> */
    public static array $scripts = [];

    /** @var array<string, string> */
    public static array $styles = [];

    /** @var array<string, string> */
    public static array $translations = [];

    /** Same behaviour as Nova 5: a readable JSON file or an array, merged over what is there. */
    public static function translations(array|string $translations): static
    {
        if (is_string($translations)) {
            if (! is_readable($translations)) {
                return new static();
            }

            $translations = json_decode(file_get_contents($translations), true);
        }

        static::$translations = array_merge(static::$translations, $translations);

        return new static();
    }

    public static function allTranslations(): array
    {
        return static::$translations;
    }

    public static function tools(array $tools): static
    {
        static::$tools = array_merge(static::$tools, $tools);

        return new static();
    }

    public static function registeredTools(): array
    {
        return static::$tools;
    }

    public static function serving(callable $callback): void
    {
        Event::listen(ServingNova::class, $callback);
    }

    public static function script(string $name, string $path): static
    {
        static::$scripts[$name] = $path;

        return new static();
    }

    public static function style(string $name, string $path): static
    {
        static::$styles[$name] = $path;

        return new static();
    }

    public static function path(): string
    {
        return config('nova.path', '/nova');
    }

    public static function url(string $url = ''): string
    {
        return rtrim(static::path(), '/') . '/' . ltrim($url, '/');
    }

    public static function router(?array $middleware = null, ?string $prefix = null): RouteRegistrar
    {
        return Route::middleware($middleware ?? ['nova'])
            ->prefix(trim(static::path(), '/') . '/' . trim((string) $prefix, '/'));
    }

    public static function version(): string
    {
        return '5.99.0';
    }

    public static function flush(): void
    {
        static::$tools = static::$scripts = static::$styles = [];
    }
}
