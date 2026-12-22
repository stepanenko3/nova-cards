<?php

namespace Stepanenko3\NovaCards\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherController
{
    public function __invoke(
        Request $request,
    ) {
        if (blank($key = config('nova-cards.open_weather_api_key'))) {
            return response()->json([
                'message' => __('Set OPENWEATHER_API_KEY to show the weather.'),
            ], 422);
        }

        $cacheKey = 'nova-weather-card:' . implode('-', [
            $request->input('q', 'Kiev'),
            $request->input('units', 'metric'),
            $request->input('lang', config('app.locale')),
        ]);

        if (is_array($data = Cache::get($cacheKey))) {
            return response()->json($data);
        }

        $response = Http::get(
            url: 'https://api.openweathermap.org/data/2.5/weather',
            query: [
                'q' => $request->input('q', 'Kiev'),
                'appid' => $key,
                'units' => $request->input('units', 'metric'),
                'lang' => $request->input('lang', config('app.locale')),
            ],
        );

        $data = $response->json() ?? [];

        // Errors (bad key, unknown city) are passed on with their message and not cached.
        if ($response->failed()) {
            return response()->json([
                'message' => $data['message'] ?? __('The weather could not be loaded.'),
            ], $response->status());
        }

        Cache::put($cacheKey, $data, 10);

        return response()->json($data);
    }
}
