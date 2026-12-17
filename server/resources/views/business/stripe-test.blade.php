@extends('layouts.app')
@section('title', 'Test payment | Atlantic')
@section('content')
<div class="crud-container">
    <a class="text-indigo-700 print:hidden" href="{{ route('business.sales.index') }}">Back to sales</a>
    <section class="crud-card space-y-4 p-6">
        <h1 class="text-xl font-semibold">Stripe sandbox · {{ $sale->sale_number }}</h1>
        <p>Test payments only. Your accounting records and customer balance stay unchanged.</p>
        @if(session('stripe_error'))<p role="alert">{{ session('stripe_error') }}</p>@endif
        @if(request('back'))<p>Checkout was closed. Resume it or cancel the session below.</p>@endif
        <p class="text-lg">Test balance · {{ $sale->currency_code }} {{ bcdiv((string) $remaining, '100', 2) }}</p>
        @if($remaining > 0)
            <form method="POST" class="print:hidden" action="{{ route('business.stripe.start', $sale) }}">
                @csrf
                <button class="button-primary">{{ $open ? 'Resume test checkout' : 'Pay test balance' }}</button>
            </form>
        @endif
        @if($open)
            <p>Only a signed notification confirms payment. Refresh this page after checkout.</p>
            @if($open->session_id)
                <form method="POST" class="print:hidden" action="{{ route('business.stripe.cancel', $sale) }}">
                    @csrf
                    <button class="button-secondary">Cancel test session</button>
                </form>
            @endif
        @endif
        <h2 class="font-semibold">Test payment history</h2>
        @forelse($history as $item)
            <article class="border-t py-3">
                <strong>{{ ucfirst($item->status) }} · {{ strtoupper($item->currency) }} {{ bcdiv((string) $item->minor, '100', 2) }}</strong>
                <p>{{ $item->paid_at ?? $item->created_at }}</p>
                @if($item->status === 'paid')
                    <p>Test receipt {{ $item->id }}</p>
                    <button type="button" class="button-secondary print:hidden" onclick="window.print()">Print / Save PDF</button>
                @endif
            </article>
        @empty
            <p>No test payments yet.</p>
        @endforelse
    </section>
</div>
@endsection
