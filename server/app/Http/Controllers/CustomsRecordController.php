<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomsRecordRequest;
use App\Models\Currency;
use App\Models\CustomsRecord;
use App\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class CustomsRecordController extends Controller
{
    public function store(StoreCustomsRecordRequest $request): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($data): void {
            $shipment = Shipment::query()->whereKey($data['shipment_id'])->lockForUpdate()->firstOrFail();
            abort_if(in_array($shipment->status, ['received', 'closed', 'cancelled'], true), 422, 'Customs records cannot be added to a closed shipment.');

            $currency = Currency::query()->whereKey($data['currency_code'])->firstOrFail();
            $duty = round((float) $data['duty_amount'], 2);
            $rate = (float) $data['exchange_rate_to_base'];
            CustomsRecord::query()->create([
                ...$data,
                'duty_amount' => $duty,
                'exchange_rate_to_base' => $rate,
                'duty_amount_base' => round($duty * $rate, 2),
                'submitted_at' => $data['submitted_at'] ?? now(),
                'cleared_at' => $data['cleared_at'] ?? null,
            ]);

            if ($data['status'] === 'held' || $data['status'] === 'rejected') {
                $shipment->update(['status' => 'customs_hold']);
            } elseif ($data['status'] === 'cleared' && in_array($shipment->status, ['arrived', 'customs_hold'], true)) {
                $shipment->update(['status' => 'cleared']);
            }
        });

        return back()->with('success', 'Customs record saved and shipment status updated.');
    }
}
