<?php

return [
    'open_weather_api_key' => env('OPENWEATHER_API_KEY', env('OPENWAETHER_API_KEY', env('OPEN_WEATHER_TOKEN', ''))),
];
