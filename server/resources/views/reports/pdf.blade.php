<!doctype html>
<html lang="{{ app()->getLocale() === 'fa' ? 'fa-AF' : (app()->getLocale() === 'ps' ? 'ps-AF' : 'en') }}" dir="{{ in_array(app()->getLocale(), ['ps', 'fa'], true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #172033; }
        h1 { font-size: 20px; margin-bottom: 4px; }
        .meta { color: #64748b; margin-bottom: 18px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: start; }
        th { background: #e2e8f0; }
    </style>
</head>
<body>
    <h1>{{ __('ui.report_document_title') }}</h1>
    <p class="meta">{{ __('ui.generated') }} {{ now()->locale(app()->getLocale())->translatedFormat('Y-m-d H:i') }} · {{ $transactions->count() }} {{ __('ui.records') }}</p>
    <table>
        <thead><tr><th>{{ __('ui.reference') }}</th><th>{{ __('ui.customer') }}</th><th>{{ __('ui.type') }}</th><th>{{ __('ui.exchange') }}</th><th>{{ __('ui.amount') }}</th><th>{{ __('ui.exchange_rate') }}</th><th>{{ __('ui.converted') }}</th><th>{{ __('ui.fee') }}</th><th>{{ __('ui.status') }}</th><th>{{ __('ui.date') }}</th></tr></thead>
        <tbody>
            @foreach ($transactions as $transaction)
                <tr>
                    <td>{{ $transaction->reference }}</td>
                    <td>{{ $transaction->customer->name }}</td>
                    <td>{{ __('ui.' . $transaction->type) }}</td>
                    <td>{{ $transaction->from_currency }} {{ __('ui.to') }} {{ $transaction->to_currency }}</td>
                    <td>{{ number_format((float) $transaction->amount, 2) }}</td>
                    <td>{{ $transaction->rate }}</td>
                    <td>{{ number_format((float) $transaction->converted_amount, 2) }}</td>
                    <td>{{ number_format((float) $transaction->fee, 2) }}</td>
                    <td>{{ __('ui.' . $transaction->status) }}</td>
                    <td>{{ $transaction->transaction_date->format('Y-m-d H:i') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
