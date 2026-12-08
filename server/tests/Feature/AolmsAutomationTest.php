<?php

namespace Tests\Feature;

use App\Jobs\SendAolmsDailySummary;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class AolmsAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_summary_is_safe_to_retry_without_duplicate_notifications(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'admin')->firstOrFail());
        $date = today()->toDateString();

        (new SendAolmsDailySummary($date))->handle();
        (new SendAolmsDailySummary($date))->handle();

        $this->assertSame(1, $admin->notifications()->where('data->event_key', 'aolms:daily:'.$date)->count());
        $this->assertSame('/dashboard', $admin->notifications()->latest()->firstOrFail()->data['url']);
    }

    public function test_scheduler_command_queues_the_requested_daily_summary_date(): void
    {
        Bus::fake();
        $date = today()->toDateString();

        $this->artisan('aolms:daily-summary', ['date' => $date])->assertExitCode(0);

        Bus::assertDispatched(SendAolmsDailySummary::class, fn (SendAolmsDailySummary $job): bool => $job->date === $date);
    }
}
