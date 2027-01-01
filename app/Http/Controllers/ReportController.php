<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to, $branchId] = $this->filters($request);

        $sales = $this->query($from, $to, $branchId)
            ->with(['branch', 'user'])->latest()->paginate(25)->withQueryString();

        $completed = $this->query($from, $to, $branchId)
            ->where('status', 'completed');

        return view('reports.index', [
            'sales' => $sales,
            'from' => $from,
            'to' => $to,
            'branchId' => $branchId,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'totalSales' => (int) (clone $completed)->sum('total'),
            'countSales' => (clone $completed)->count(),
            'totalCash' => (int) (clone $completed)
                ->where('payment_method', 'cash')->sum('total'),
            'totalQris' => (int) (clone $completed)
                ->where('payment_method', 'qris')->sum('total'),
            'totalDiscount' => (int) (clone $completed)->sum('discount_amount'),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$from, $to, $branchId] = $this->filters($request);
        $sales = $this->query($from, $to, $branchId)
            ->with(['branch', 'user'])->orderBy('created_at')->get();

        $filename = "laporan-penjualan-{$from}-sd-{$to}.csv";

        return response()->streamDownload(function () use ($sales) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, [
                'Tanggal', 'No Invoice', 'Cabang', 'Kasir', 'Metode Bayar',
                'Subtotal', 'Diskon Persen', 'Diskon Rupiah', 'Total', 'Status',
            ], ';');
            foreach ($sales as $sale) {
                fputcsv($out, [
                    $sale->created_at->format('Y-m-d H:i:s'),
                    $sale->invoice_no,
                    $sale->branch->name,
                    $sale->user->name,
                    $sale->payment_method === 'qris' ? 'QRIS manual' : 'Tunai',
                    $sale->subtotal,
                    $sale->discount_percent,
                    $sale->discount_amount,
                    $sale->total,
                    $sale->isVoided() ? 'Void' : 'Selesai',
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        $user = $request->user();
        $from = $request->input('from', today()->startOfMonth()->toDateString());
        $to = $request->input('to', today()->toDateString());
        $branchId = $user->isOwner()
            ? $request->integer('branch_id') ?: null
            : (int) $user->branch_id;

        return [$from, $to, $branchId];
    }

    private function query(string $from, string $to, ?int $branchId)
    {
        return Sale::query()
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
    }
}
