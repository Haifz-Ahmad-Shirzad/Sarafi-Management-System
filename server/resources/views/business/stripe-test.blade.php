@extends('layouts.app')
@section('title', 'Test payment | Atlantic')
@section('content')
<div class="crud-container stripe-sheet space-y-5">
    <a class="inline-flex items-center gap-2 text-sm font-semibold text-blue-700 print:hidden" href="{{ route('business.sales.index') }}">← Back to sales</a>
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Stripe sandbox</h1>
            <p class="mt-1 break-all text-sm text-slate-600">{{ $sale->sale_number }}</p>
        </div>
        <span class="atlantic-status atlantic-status--pending">Test mode</span>
    </header>
    <div class="stripe-message">Test payments only. Your accounting records and customer balance stay unchanged.</div>
    @if(session('stripe_error'))<p class="stripe-error" role="alert">{{ session('stripe_error') }}</p>@endif
    @if(request('back'))<p class="stripe-message" role="status">Checkout was closed. Resume it or cancel the session below.</p>@endif
    <section class="stripe-balance">
        <div class="flex flex-wrap items-center justify-between gap-6">
            <div>
                <p class="flex items-center gap-2 text-sm font-semibold text-slate-300"><x-atlantic-icon name="card"/> Test balance</p>
                <p class="stripe-amount">{{ $sale->currency_code }} {{ bcdiv((string) $remaining, '100', 2) }}</p>
            </div>
            @if($remaining > 0)
                <form method="POST" class="print:hidden" action="{{ route('business.stripe.start', $sale) }}">
                    @csrf
                    <button class="button-primary" type="submit"><x-atlantic-icon name="card"/> {{ $open ? 'Resume test checkout' : 'Pay test balance' }}</button>
                </form>
            @endif
        </div>
        @if($open)
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-white/20 pt-4">
                <p class="text-sm text-slate-300">Only a signed notification confirms payment. Refresh this page after checkout.</p>
                @if($open->session_id)
                    <form method="POST" class="print:hidden" action="{{ route('business.stripe.cancel', $sale) }}">@csrf<button class="button-secondary" type="submit">Cancel test session</button></form>
                @endif
            </div>
        @endif
    </section>
    <section class="crud-card overflow-hidden">
        <div class="border-b border-slate-200 p-5 sm:p-6">
            <h2 class="text-lg font-bold text-slate-900">Test payment history</h2>
            <p class="mt-1 text-sm text-slate-500">Sandbox attempts and receipts for this invoice.</p>
        </div>
        <div class="stripe-history">
        @forelse($history as $item)
            <article>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <span class="atlantic-status atlantic-status--{{ $item->status }}">{{ ucfirst($item->status) }}</span>
                        <p class="mt-2 text-sm text-slate-500">{{ $item->paid_at ?? $item->created_at }}</p>
                        @if($item->status === 'paid')<p class="mt-1 break-all text-xs text-slate-500">Test receipt {{ $item->id }}</p>@endif
                    </div>
                    <div class="text-end">
                        <strong class="block text-lg tabular-nums text-slate-900">{{ strtoupper($item->currency) }} {{ bcdiv((string) $item->minor, '100', 2) }}</strong>
                        @if($item->status === 'paid')<button type="button" class="button-secondary mt-2 print:hidden" onclick="window.print()">Print / Save PDF</button>@endif
                    </div>
                </div>
            </article>
        @empty
            <div class="flex flex-col items-center gap-3 p-10 text-center text-slate-600"><span class="grid size-12 place-items-center rounded-xl bg-slate-100 text-slate-500"><x-atlantic-icon name="receipt"/></span><p>No test payments yet.</p></div>
        @endforelse
        </div>
    </section>
</div>
@endsection
