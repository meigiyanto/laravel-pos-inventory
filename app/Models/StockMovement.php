<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPES = [
        'sale' => 'Penjualan',
        'void' => 'Void penjualan',
        'restock' => 'Stok masuk',
        'adjustment' => 'Penyesuaian',
        'transfer_in' => 'Transfer masuk',
        'transfer_out' => 'Transfer keluar',
        'initial' => 'Stok awal',
    ];

    protected $fillable = [
        'branch_id', 'product_id', 'user_id', 'type', 'quantity_change',
        'stock_after', 'reference_type', 'reference_id', 'note',
    ];

    protected function casts(): array
    {
        return ['quantity_change' => 'integer', 'stock_after' => 'integer'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
