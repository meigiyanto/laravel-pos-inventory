<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private StockService $stock) {}

    /**
     * Checkout atomik: kunci baris stok, tolak oversell, catat transaksi
     * + item + pergerakan stok dalam satu DB transaction.
     *
     * $items: [product_id => quantity]
     * Token idempotensi membuat klik ganda mengembalikan transaksi yang sama.
     */
    public function checkout(
        User $cashier,
        int $branchId,
        array $items,
        float $discountPercent,
        string $paymentMethod,
        ?int $cashReceived,
        string $idempotencyKey,
    ): Sale {
        if (! $cashier->canAccessBranch($branchId)) {
            throw ValidationException::withMessages([
                'branch_id' => 'Anda tidak berhak menjual dari cabang ini.',
            ]);
        }

        $existing = Sale::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $shift = $cashier->openShift();
        if ($cashier->isKasir()) {
            if (! $shift) {
                throw ValidationException::withMessages([
                    'shift' => 'Shift belum dibuka. Buka shift dulu sebelum checkout.',
                ]);
            }
            if ((int) $shift->branch_id !== $branchId) {
                throw ValidationException::withMessages([
                    'shift' => 'Shift terbuka di cabang lain. Tutup shift itu dulu.',
                ]);
            }
        }

        $items = collect($items)
            ->map(fn ($qty) => (int) $qty)
            ->filter(fn ($qty) => $qty > 0);

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Keranjang kosong.',
            ]);
        }

        try {
            return DB::transaction(function () use (
                $cashier, $branchId, $items, $discountPercent,
                $paymentMethod, $cashReceived, $idempotencyKey, $shift
            ) {
                // Cek ulang di dalam transaction (klik ganda bersamaan).
                $existing = Sale::where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()->first();
                if ($existing) {
                    return $existing;
                }

                $branch = Branch::findOrFail($branchId);
                $products = Product::whereIn('id', $items->keys())
                    ->where('is_active', true)->get()->keyBy('id');

                if ($products->count() !== $items->count()) {
                    throw ValidationException::withMessages([
                        'items' => 'Ada produk yang tidak ditemukan atau nonaktif.',
                    ]);
                }

                $subtotal = 0;
                foreach ($items as $productId => $qty) {
                    $subtotal += $products[$productId]->selling_price * $qty;
                }
                $discountAmount = (int) round($subtotal * $discountPercent / 100);
                $total = $subtotal - $discountAmount;

                if ($paymentMethod === 'cash') {
                    if ($cashReceived === null || $cashReceived < $total) {
                        throw ValidationException::withMessages([
                            'cash_received' => 'Uang tunai diterima kurang dari total belanja.',
                        ]);
                    }
                }

                $sale = Sale::create([
                    'invoice_no' => 'TMP-'.substr(md5($idempotencyKey), 0, 20),
                    'branch_id' => $branch->id,
                    'user_id' => $cashier->id,
                    'shift_id' => $shift?->id,
                    'idempotency_key' => $idempotencyKey,
                    'subtotal' => $subtotal,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $discountAmount,
                    'total' => $total,
                    'payment_method' => $paymentMethod,
                    'cash_received' => $paymentMethod === 'cash' ? $cashReceived : null,
                    'change_amount' => $paymentMethod === 'cash'
                        ? $cashReceived - $total : null,
                    'status' => 'completed',
                ]);
                $sale->update([
                    'invoice_no' => sprintf(
                        'INV-%s-%s-%06d', $branch->code, now()->format('Ymd'), $sale->id
                    ),
                ]);

                // Urutkan product_id agar urutan kunci konsisten antar transaksi.
                foreach ($items->sortKeys() as $productId => $qty) {
                    $product = $products[$productId];
                    $sale->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => $qty,
                        'unit_price' => $product->selling_price,
                        'unit_cost' => $product->purchase_price,
                        'line_total' => $product->selling_price * $qty,
                    ]);
                    $this->stock->decrease(
                        $branch->id, $product->id, $qty, 'sale', $cashier,
                        'Penjualan '.$sale->invoice_no, 'sale', $sale->id, $product->name
                    );
                }

                return $sale->fresh(['items', 'branch', 'user']);
            });
        } catch (QueryException $e) {
            // Klik ganda bersamaan: transaksi kembar menang, kembalikan itu.
            $winner = Sale::where('idempotency_key', $idempotencyKey)->first();
            if ($winner) {
                return $winner;
            }
            throw $e;
        }
    }

    /** Void oleh owner: stok kembali, alasan wajib, tercatat siapa & kapan. */
    public function voidSale(Sale $sale, User $owner, string $reason): Sale
    {
        if (! $owner->isOwner()) {
            throw ValidationException::withMessages([
                'void' => 'Hanya owner yang bisa membatalkan (void) transaksi.',
            ]);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'void_reason' => 'Alasan void wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($sale, $owner, $reason) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->isVoided()) {
                throw ValidationException::withMessages([
                    'void' => 'Transaksi ini sudah pernah di-void.',
                ]);
            }

            foreach ($sale->items()->orderBy('product_id')->get() as $item) {
                $this->stock->increase(
                    $sale->branch_id, $item->product_id, $item->quantity,
                    'void', $owner,
                    'Void '.$sale->invoice_no.': '.trim($reason),
                    'sale', $sale->id
                );
            }

            $sale->update([
                'status' => 'voided',
                'voided_by' => $owner->id,
                'voided_at' => now(),
                'void_reason' => trim($reason),
            ]);

            return $sale->fresh(['items', 'branch', 'user', 'voidedBy']);
        });
    }
}
