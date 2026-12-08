<?php

namespace App\Console\Commands;

use App\Jobs\SendDailySummaryNotification;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class QueueDailyExchangeSummary extends Command
{
    protected $signature = 'sarafi:daily-summary {date?}';

    protected $description = 'Queue the exchange summary notification for administrators';

    public function handle(): int
    {
        $date = $this->argument('date') ?? now()->toDateString();
        try {
            $parsedDate = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        } catch (\InvalidArgumentException) {
            $parsedDate = false;
        }

        if (! $parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            $this->error('Date must use the YYYY-MM-DD format.');

            return self::FAILURE;
        }

        SendDailySummaryNotification::dispatch($date);
        $this->info("Daily summary queued for {$date}.");

        return self::SUCCESS;
    }
}
