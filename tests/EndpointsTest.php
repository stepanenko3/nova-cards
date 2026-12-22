<?php

namespace Stepanenko3\NovaCards\Tests;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Nova;
use PHPUnit\Framework\Attributes\Test;

class EndpointsTest extends TestCase
{
    private const PREFIX = '/nova-vendor/stepanenko3/nova-cards/';

    #[Test]
    public function it_registers_the_assets_when_nova_is_serving(): void
    {
        Event::dispatch(new ServingNova(request()));

        $this->assertFileExists(Nova::$scripts['nova-cards']);
        $this->assertFileExists(Nova::$styles['nova-cards']);
    }

    #[Test]
    public function system_resources(): void
    {
        $json = $this->getJson(self::PREFIX . 'system-resources')->assertOk()->json();

        $this->assertMatchesRegularExpression('/^\d+\.\d{2}$/', $json['disk_space']['total']['memory']);
        $this->assertContains($json['memory_usage']['total']['unit'], ['KB', 'MB', 'GB', 'TB']);
        $this->assertGreaterThan(0, (float) $json['memory_usage']['total']['memory']);
        $this->assertIsString($json['cpu_usage']['name']);
    }

    #[Test]
    public function versions_work_on_sqlite(): void
    {
        $json = $this->getJson(self::PREFIX . 'versions')->assertOk()->json();

        $this->assertMatchesRegularExpression('/^sqlite \d+\.\d+/', $json['database']);
        $this->assertSame(PHP_VERSION, $json['php']);
        $this->assertSame(app()->version(), $json['laravel']);
        $this->assertSame('5.99.0', $json['nova']);
    }

    #[Test]
    public function scheduled_jobs_include_closures_and_schedules_defined_for_the_console(): void
    {
        // Like routes/console.php or ->withSchedule(): only registered when Artisan starts.
        ConsoleApplication::starting(function (): void {
            $schedule = app(Schedule::class);
            $schedule->command('inspire')->hourly();
            $schedule->call(fn () => null)->daily()->description('Closure job');
        });

        $json = $this->getJson(self::PREFIX . 'scheduled-jobs')->assertOk()->json();

        $this->assertCount(2, $json);
        $this->assertSame('inspire', $json[0]['command']);
        $this->assertSame('0 * * * *', $json[0]['expression']);
        $this->assertNotEmpty($json[0]['nextRunAt']);
        $this->assertSame('Closure job', $json[1]['command']);
        $this->assertSame('UTC', $json[1]['timezone']);
    }

    #[Test]
    public function world_clock_handles_utc_and_invalid_zones(): void
    {
        $json = $this->getJson(self::PREFIX . 'world-clock?' . http_build_query([
            'timezones' => ['UTC', 'America/New_York', 'Not/AZone'],
        ]))->assertOk()->json();

        $this->assertSame(['UTC', 'New York'], array_column($json, 'name'));
    }

    #[Test]
    public function weather_uses_the_configured_key(): void
    {
        config(['nova-cards.open_weather_api_key' => 'test-key']);
        Http::fake(['api.openweathermap.org/*' => Http::response(['name' => 'Tokyo'])]);

        $this->getJson(self::PREFIX . 'weather?q=Tokyo&lang=en')->assertOk()->assertJson(['name' => 'Tokyo']);

        Http::assertSent(fn ($request) => $request['appid'] === 'test-key' && $request['q'] === 'Tokyo');
    }
}
