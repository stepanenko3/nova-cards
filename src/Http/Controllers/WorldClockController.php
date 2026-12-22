<?php

namespace Stepanenko3\NovaCards\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class WorldClockController
{
    public function __invoke(
        Request $request,
    ) {
        $times = [];

        foreach ((array) $request->input('timezones', []) as $timezone) {
            try {
                $time = Carbon::now((string) $timezone);
            } catch (Throwable) {
                continue;
            }

            $hour = (int) $time->format('H');
            $night = $hour < 7 || $hour > 19;
            $name = str_replace('_', ' ', Str::afterLast($time->getTimezone()->getName(), '/'));

            $times[] = [
                'name' => __(ucwords($name)),
                'time' => $time->format($request->input('timeFormat', 'H:i:s')),
                'night' => $night,
            ];
        }

        return $times;
    }
}
