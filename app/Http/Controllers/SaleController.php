<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Sale;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $branchId = $user->isOwner()
            ? $request->integer('branch_id') ?: null
            : (int) $user->branch_id;

        $sales = Sale::query()
            ->with(['branch', 'user'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->filled('q'), fn ($q) => $q
                ->where('invoice_no', 'like', '%'.$request->string('q').'%'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'branchId' => $branchId,
        ]);
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorizeBranch($request, $sale);

        return view('sales.show', [
            'sale' => $sale->load(['items', 'branch', 'user', 'voidedBy']),
        ]);
    }

    public function receipt(Request $request, Sale $sale): View
    {
        $this->authorizeBranch($request, $sale);

        return view('sales.receipt', [
            'sale' => $sale->load(['items', 'branch', 'user']),
        ]);
    }

    public function void(
        Request $request, Sale $sale, CheckoutService $checkout
    ): RedirectResponse {
        $data = $request->validate([
            'void_reason' => ['required', 'string', 'max:255'],
        ]);

        $checkout->voidSale($sale, $request->user(), $data['void_reason']);

        return back()->with('success',
            'Transaksi '.$sale->invoice_no.' di-void, stok dikembalikan.');
    }

    private function authorizeBranch(Request $request, Sale $sale): void
    {
        abort_unless(
            $request->user()->canAccessBranch((int) $sale->branch_id),
            403, 'Transaksi ini milik cabang lain.'
        );
    }
}
