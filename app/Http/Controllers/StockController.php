<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $branchId = $user->isOwner()
            ? ($request->integer('branch_id') ?: $branches->first()?->id)
            : (int) $user->branch_id;

        abort_if($branchId && ! $user->canAccessBranch((int) $branchId), 403);

        $products = Product::query()
            ->where('is_active', true)
            ->with(['category', 'stocks' => fn ($q) => $q
                ->where('branch_id', $branchId)])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term));
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('stock.index', [
            'products' => $products,
            'branches' => $branches,
            'branchId' => (int) $branchId,
            'allProducts' => Product::where('is_active', true)
                ->orderBy('name')->get(['id', 'name', 'sku', 'unit']),
        ]);
    }

    public function movements(Request $request): View
    {
        $user = $request->user();
        $branchId = $user->isOwner()
            ? $request->integer('branch_id') ?: null
            : (int) $user->branch_id;

        $movements = StockMovement::query()
            ->with(['branch', 'product', 'user'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->filled('type'), fn ($q) => $q
                ->where('type', $request->string('type')))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('stock.movements', [
            'movements' => $movements,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'branchId' => $branchId,
            'types' => StockMovement::TYPES,
        ]);
    }

    /** Stok masuk dari supplier (nama supplier teks bebas). */
    public function restock(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'supplier' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $branchId = $this->resolveBranch($request, (int) $data['branch_id']);

        DB::transaction(fn () => $stock->increase(
            $branchId, (int) $data['product_id'], (int) $data['quantity'],
            'restock', $request->user(),
            'Dari supplier: '.$data['supplier']
                .(($data['note'] ?? null) ? ' — '.($data['note'] ?? null) : '')
        ));

        return back()->with('success', 'Stok masuk dicatat.');
    }

    /** Penyesuaian stok opname: set jumlah akhir, alasan wajib. */
    public function adjust(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $branchId = $this->resolveBranch($request, (int) $data['branch_id']);

        DB::transaction(function () use ($request, $stock, $data, $branchId) {
            $row = $stock->lockStock($branchId, (int) $data['product_id']);
            $change = (int) $data['quantity'] - $row->quantity;
            $stock->applyChange(
                $row, $change, 'adjustment', $request->user(),
                'Penyesuaian: '.$data['reason']
            );
        });

        return back()->with('success', 'Penyesuaian stok dicatat.');
    }

    /** Transfer antar cabang: keluar + masuk dalam satu transaction. */
    public function transfer(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'from_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'to_branch_id' => ['required', 'integer', 'exists:branches,id',
                'different:from_branch_id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        // Kasir hanya boleh mengirim dari cabangnya sendiri.
        $fromId = $this->resolveBranch($request, (int) $data['from_branch_id']);
        $toId = (int) $data['to_branch_id'];
        if ($fromId === $toId) {
            throw ValidationException::withMessages([
                'to_branch_id' => 'Cabang tujuan harus berbeda dari cabang asal.',
            ]);
        }
        $product = Product::findOrFail($data['product_id']);
        $from = Branch::findOrFail($fromId);
        $to = Branch::findOrFail($toId);
        $note = ($data['note'] ?? null) ? ' — '.($data['note'] ?? null) : '';

        DB::transaction(function () use (
            $request, $stock, $data, $from, $to, $product, $note
        ) {
            // Kunci kedua baris dalam urutan branch_id agar tidak deadlock.
            $rows = collect([$from->id, $to->id])->sort()
                ->mapWithKeys(fn ($id) => [
                    $id => $stock->lockStock($id, $product->id),
                ]);
            if ($rows[$from->id]->quantity < (int) $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok {$product->name} di {$from->name} "
                        ."tidak cukup: tersedia {$rows[$from->id]->quantity}.",
                ]);
            }
            $stock->applyChange(
                $rows[$from->id], -(int) $data['quantity'], 'transfer_out',
                $request->user(), 'Transfer ke '.$to->name.$note,
                'branch', $to->id
            );
            $stock->applyChange(
                $rows[$to->id], (int) $data['quantity'], 'transfer_in',
                $request->user(), 'Transfer dari '.$from->name.$note,
                'branch', $from->id
            );
        });

        return back()->with('success', 'Transfer stok dicatat.');
    }

    /** Kasir selalu bekerja di cabangnya sendiri, apa pun isi form. */
    private function resolveBranch(Request $request, int $branchId): int
    {
        $user = $request->user();
        if ($user->isKasir()) {
            return (int) $user->branch_id;
        }
        abort_unless($user->canAccessBranch($branchId), 403);

        return $branchId;
    }
}
