<?php

namespace App\Jobs;

use App\Models\ExchangeTransaction;
use App\Models\User;
use App\Notifications\AppDatabaseNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendDailySummaryNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $date) {}

    public function handle(): void
    {
        $transactions = ExchangeTransaction::whereDate('transaction_date', $this->date);
        $count = (clone $transactions)->count();
        $amount = number_format((float) (clone $transactions)->sum('amount'), 2);
        $summary = [
            'title_key' => 'notification_daily_summary',
            'message_key' => 'notification_daily_message',
            'message_data' => ['count' => $count, 'amount' => $amount],
            'url' => route('reports.index'),
        ];

        $admins = User::query()->whereHas('roles', fn ($query) => $query->where('slug', 'admin'))->get();
        Notification::send($admins, new AppDatabaseNotification($summary));
    }
}
