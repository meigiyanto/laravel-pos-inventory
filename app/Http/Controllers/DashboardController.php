<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $branchId = $user->isOwner()
            ? $request->integer('branch_id') ?: null
            : (int) $user->branch_id;

        $today = Sale::query()
            ->where('status', 'completed')
            ->whereDate('created_at', today())
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $perBranch = $user->isOwner()
            ? Branch::query()->where('is_active', true)
                ->withCount(['sales as today_count' => fn ($q) => $q
                    ->where('status', 'completed')
                    ->whereDate('created_at', today())])
                ->withSum(['sales as today_total' => fn ($q) => $q
                    ->where('status', 'completed')
                    ->whereDate('created_at', today())], 'total')
                ->orderBy('name')->get()
            : collect();

        $topProducts = SaleItem::query()
            ->selectRaw('sale_items.product_name, sale_items.sku,
                SUM(sale_items.quantity) as qty_sold,
                SUM(sale_items.line_total) as revenue')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')
            ->where('sales.created_at', '>=', now()->subDays(7))
            ->when($branchId, fn ($q) => $q->where('sales.branch_id', $branchId))
            ->groupBy('sale_items.product_name', 'sale_items.sku')
            ->orderByDesc('qty_sold')
            ->limit(5)->get();

        $lowStocks = BranchStock::query()
            ->with(['product', 'branch'])
            ->join('products', 'products.id', '=', 'branch_product_stocks.product_id')
            ->where('products.is_active', true)
            ->whereColumn('branch_product_stocks.quantity', '<=', 'products.min_stock')
            ->when($branchId, fn ($q) => $q
                ->where('branch_product_stocks.branch_id', $branchId))
            ->orderBy('branch_product_stocks.quantity')
            ->select('branch_product_stocks.*')
            ->limit(10)->get();

        return view('dashboard', [
            'todayTotal' => (int) (clone $today)->sum('total'),
            'todayCount' => (clone $today)->count(),
            'todayCash' => (int) (clone $today)
                ->where('payment_method', 'cash')->sum('total'),
            'todayQris' => (int) (clone $today)
                ->where('payment_method', 'qris')->sum('total'),
            'perBranch' => $perBranch,
            'topProducts' => $topProducts,
            'lowStocks' => $lowStocks,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'branchId' => $branchId,
            'openShift' => $user->openShift(),
        ]);
    }
}
