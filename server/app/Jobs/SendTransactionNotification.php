<?php

namespace App\Jobs;

use App\Models\ExchangeTransaction;
use App\Models\User;
use App\Notifications\AppDatabaseNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendTransactionNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $transactionId) {}

    public function handle(): void
    {
        $transaction = ExchangeTransaction::with('user')->findOrFail($this->transactionId);
        $recipients = User::query()
            ->whereHas('roles', fn ($query) => $query->where('slug', 'admin'))
            ->get()
            ->push($transaction->user)
            ->unique('id');

        Notification::send($recipients, new AppDatabaseNotification([
            'title_key' => 'notification_new_exchange',
            'message_key' => 'notification_recorded_message',
            'message_data' => [
                'reference' => $transaction->reference,
                'customer' => $transaction->customer->name,
            ],
            'url' => route('transactions.show', $transaction),
        ]));
    }
}
