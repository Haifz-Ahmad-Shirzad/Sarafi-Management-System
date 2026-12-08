<?php

namespace App\Http\Controllers;

use App\Models\ExchangeTransaction;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $transactions = $this->transactions($request)->paginate(15)->withQueryString();

        if ($request->is('api/*')) {
            return response()->json($transactions);
        }

        return view('reports.index', compact('transactions'));
    }

    public function pdf(Request $request)
    {
        $transactions = $this->transactions($request)->get();
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('reports.pdf', compact('transactions'))->render(), 'UTF-8');
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="exchange-report.pdf"',
        ]);
    }

    public function excel(Request $request): StreamedResponse
    {
        $transactions = $this->transactions($request)->get();

        return response()->streamDownload(function () use ($transactions): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Unable to open the report output stream.');
            }

            if (fwrite($output, "\xEF\xBB\xBF") === false) {
                throw new \RuntimeException('Unable to write the report encoding marker.');
            }
            if (fputcsv($output, [
                __('ui.reference'), __('ui.customer'), __('ui.type'), __('ui.from_currency'), __('ui.to_currency'),
                __('ui.amount'), __('ui.exchange_rate'), __('ui.converted'), __('ui.fee'), __('ui.status'), __('ui.date'), __('ui.operator'),
            ]) === false) {
                throw new \RuntimeException('Unable to write the report header.');
            }
            foreach ($transactions as $transaction) {
                $row = [
                    $this->spreadsheetSafe($transaction->reference),
                    $this->spreadsheetSafe($transaction->customer->name),
                    __('ui.'.$transaction->type),
                    $this->spreadsheetSafe($transaction->from_currency),
                    $this->spreadsheetSafe($transaction->to_currency),
                    $transaction->amount,
                    $transaction->rate,
                    $transaction->converted_amount,
                    $transaction->fee,
                    __('ui.'.$transaction->status),
                    $transaction->transaction_date->toDateTimeString(),
                    $this->spreadsheetSafe($transaction->user->name),
                ];
                if (fputcsv($output, $row) === false) {
                    throw new \RuntimeException('Unable to write an exchange transaction to the report.');
                }
            }
            fclose($output);
        }, 'exchange-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function transactions(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:completed,pending,cancelled'],
            'type' => ['nullable', 'in:buy,sell'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:transaction_date,reference,amount,status'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        return ExchangeTransaction::with(['customer', 'user'])->filter($filters);
    }

    private function spreadsheetSafe(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
