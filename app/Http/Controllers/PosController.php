<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Product;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        $branchId = $user->isOwner()
            ? ($request->integer('branch_id') ?: $branches->first()?->id)
            : (int) $user->branch_id;

        abort_if($branchId && ! $user->canAccessBranch($branchId), 403);

        $products = Product::query()
            ->where('is_active', true)
            ->with(['category', 'stocks' => fn ($q) => $q
                ->where('branch_id', $branchId)])
            ->orderBy('name')->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'name' => $p->name,
                'unit' => $p->unit,
                'price' => $p->selling_price,
                'stock' => $p->stockAt((int) $branchId),
                'category' => $p->category?->name,
            ]);

        return view('pos.index', [
            'branches' => $branches,
            'branchId' => $branchId,
            'products' => $products,
            'openShift' => $user->openShift(),
            'idempotencyKey' => (string) Str::uuid(),
            'oldCart' => old('items', []),
        ]);
    }

    public function checkout(Request $request, CheckoutService $checkout): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer', 'min:1', 'max:100000'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_method' => ['required', 'in:cash,qris'],
            'cash_received' => ['nullable', 'integer', 'min:0'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);

        // Kasir selalu menjual dari cabangnya sendiri, apa pun isi form.
        $branchId = $user->isOwner() ? (int) $data['branch_id'] : (int) $user->branch_id;

        $sale = $checkout->checkout(
            $user,
            $branchId,
            $data['items'],
            (float) ($data['discount_percent'] ?? 0),
            $data['payment_method'],
            isset($data['cash_received']) ? (int) $data['cash_received'] : null,
            $data['idempotency_key'],
        );

        return redirect()->route('sales.receipt', $sale)
            ->with('success', 'Transaksi '.$sale->invoice_no.' berhasil.');
    }
}
