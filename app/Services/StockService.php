<?php

namespace App\Services;

use App\Models\BranchStock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya jalur perubahan stok. Setiap perubahan mencatat
 * stock_movements. Pemanggil bertanggung jawab membuka DB transaction
 * bila beberapa perubahan harus atomik.
 */
class StockService
{
    /** Ambil baris stok dengan kunci (buat bila belum ada). Harus di dalam transaction. */
    public function lockStock(int $branchId, int $productId): BranchStock
    {
        $stock = BranchStock::query()
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if (! $stock) {
            $stock = BranchStock::create([
                'branch_id' => $branchId,
                'product_id' => $productId,
                'quantity' => 0,
            ]);
            // Kunci baris yang baru dibuat agar konsisten dengan jalur lain.
            $stock = BranchStock::query()->whereKey($stock->id)->lockForUpdate()->first();
        }

        return $stock;
    }

    public function applyChange(
        BranchStock $stock,
        int $change,
        string $type,
        ?User $actor,
        ?string $note = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): StockMovement {
        $stock->quantity += $change;
        $stock->save();

        return StockMovement::create([
            'branch_id' => $stock->branch_id,
            'product_id' => $stock->product_id,
            'user_id' => $actor?->id,
            'type' => $type,
            'quantity_change' => $change,
            'stock_after' => $stock->quantity,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'note' => $note,
        ]);
    }

    /** Kurangi stok; gagal (exception) bila stok tidak cukup — tidak boleh minus. */
    public function decrease(
        int $branchId,
        int $productId,
        int $quantity,
        string $type,
        ?User $actor,
        ?string $note = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        string $productName = 'Produk',
    ): StockMovement {
        $stock = $this->lockStock($branchId, $productId);

        if ($stock->quantity < $quantity) {
            throw ValidationException::withMessages([
                'items' => "Stok {$productName} tidak cukup: tersedia "
                    ."{$stock->quantity}, diminta {$quantity}.",
            ]);
        }

        return $this->applyChange(
            $stock, -$quantity, $type, $actor, $note, $referenceType, $referenceId
        );
    }

    public function increase(
        int $branchId,
        int $productId,
        int $quantity,
        string $type,
        ?User $actor,
        ?string $note = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): StockMovement {
        $stock = $this->lockStock($branchId, $productId);

        return $this->applyChange(
            $stock, $quantity, $type, $actor, $note, $referenceType, $referenceId
        );
    }
}
