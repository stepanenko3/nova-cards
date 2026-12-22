<?php

namespace Stepanenko3\NovaCards\Http\Controllers;

use DateTimeZone;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Throwable;

class ScheduledJobsController extends Controller
{
    public function __invoke(
        Kernel $kernel,
    ) {
        // Schedules defined in routes/console.php or with withSchedule() are only
        // registered once the console application starts, which a web request never does.
        $kernel->all();

        $timezone = new DateTimeZone((string) config('app.timezone', 'UTC'));

        $jobs = collect(app(Schedule::class)->events())
            ->map(function (Event $event) use ($timezone) {
                $nextDueDate = $this->getNextDueDateForEvent(
                    event: $event,
                    timezone: $timezone,
                );

                preg_match('/artisan.*?\s(.*)/', (string) $event->command, $matches);

                return [
                    'command' => $matches[1] ?? $event->command ?? $event->description,
                    'description' => $event->description,
                    'expression' => $event->expression,
                    'humanReadableExpression' => $nextDueDate?->diffForHumans(),
                    'nextRunAt' => $nextDueDate?->toIso8601String(),
                    'humanReadableNextRun' => $nextDueDate?->diffForHumans(),
                    'timezone' => $timezone->getName(),
                    'withoutOverlapping' => $event->withoutOverlapping,
                    'onOneServer' => $event->onOneServer,
                ];
            })
            ->values();

        return response()->json($jobs);
    }

    private function getNextDueDateForEvent(
        Event $event,
        DateTimeZone $timezone,
    ): ?Carbon {
        try {
            return Carbon::instance($event->nextRunDate())->setTimezone($timezone);
        } catch (Throwable) {
            return null;
        }
    }
}
