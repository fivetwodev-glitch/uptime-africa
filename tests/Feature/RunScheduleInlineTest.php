<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RunScheduleInlineTest extends TestCase
{
    public function test_runs_due_artisan_commands_in_process(): void
    {
        Http::fake();
        Cache::forget(config('uptime.heartbeat.cache_key'));

        $this->artisan('uptime:cron')->assertSuccessful();

        // uptime:heartbeat est planifié chaque minute : il doit avoir tourné sans sous-processus.
        $this->assertNotNull(Cache::get(config('uptime.heartbeat.cache_key')));
    }

    public function test_skips_commands_when_overlapping_mutex_is_held(): void
    {
        Http::fake();
        Cache::forget(config('uptime.heartbeat.cache_key'));

        $schedule = $this->app->make(Schedule::class);
        $event = collect($schedule->events())
            ->first(fn ($e) => str_contains((string) $e->command, 'uptime:heartbeat'));
        $this->assertNotNull($event);
        $event->mutex->create($event);

        $this->artisan('uptime:cron')->assertSuccessful();

        $this->assertNull(Cache::get(config('uptime.heartbeat.cache_key')));
        $event->mutex->forget($event);
    }

    public function test_skips_tasks_in_maintenance_mode(): void
    {
        Http::fake();
        Cache::forget(config('uptime.heartbeat.cache_key'));
        $this->app->maintenanceMode()->activate([]);

        try {
            $this->artisan('uptime:cron')->assertSuccessful();
        } finally {
            $this->app->maintenanceMode()->deactivate();
        }

        $this->assertNull(Cache::get(config('uptime.heartbeat.cache_key')));
    }
}
