<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Sales invoice {{ $sale->sale_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 12px; }
        h1 { margin-bottom: 4px; color: #123d68; }
        .muted { color: #667085; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 9px; border-bottom: 1px solid #d8dee8; text-align: left; }
        th { background: #f1f5f9; }
        .number { text-align: right; }
        .total { margin-top: 18px; text-align: right; font-size: 16px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Atlantic Oil &amp; Lubricants</h1>
    <p class="muted">Sales invoice</p>
    <table>
        <tr><th>Invoice</th><td>{{ $sale->sale_number }}</td><th>Date</th><td>{{ $sale->document_date->toDateString() }}</td></tr>
        <tr><th>Customer</th><td>{{ $sale->customer?->name ?? 'Walk-in customer' }}</td><th>Prepared by</th><td>{{ $sale->creator?->name ?? 'Atlantic Oil &amp; Lubricants' }}</td></tr>
    </table>
    <table>
        <thead><tr><th>SKU</th><th>Product</th><th>Quantity</th><th>Unit</th><th class="number">Unit price</th><th class="number">Line total</th></tr></thead>
        <tbody>
            @foreach($sale->items as $item)
                <tr><td>{{ $item->product->sku }}</td><td>{{ $item->product->name }}</td><td>{{ number_format((float)$item->quantity, 3) }}</td><td>{{ $item->unit->code }}</td><td class="number">{{ $sale->currency_code }} {{ number_format((float)$item->unit_price, 2) }}</td><td class="number">{{ $sale->currency_code }} {{ number_format((float)$item->line_total, 2) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p class="total">Total: {{ $sale->currency_code }} {{ number_format((float)$sale->total_amount, 2) }}</p>
    <p class="muted">Base currency total: {{ number_format((float)$sale->total_amount_base, 2) }}</p>
</body>
</html>
