<?php

namespace App\Console\Commands;

use App\Jobs\SendAolmsDailySummary;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class QueueAolmsDailySummary extends Command
{
    protected $signature = 'aolms:daily-summary {date?}';

    protected $description = 'Queue the daily Atlantic inventory and balance summary';

    public function handle(): int
    {
        $date = $this->argument('date') ?? now()->toDateString();
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! Carbon::canBeCreatedFromFormat($date, 'Y-m-d')) {
            $this->error('Date must use the YYYY-MM-DD format.');

            return self::FAILURE;
        }

        SendAolmsDailySummary::dispatch($date);
        $this->info("Atlantic daily summary queued for {$date}.");

        return self::SUCCESS;
    }
}
