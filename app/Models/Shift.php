<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'opening_cash', 'closing_cash_counted',
        'cash_difference', 'opened_at', 'closed_at', 'note',
    ];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'integer',
            'closing_cash_counted' => 'integer',
            'cash_difference' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /** Kas tunai yang seharusnya ada: modal awal + penjualan tunai selesai. */
    public function expectedCash(): int
    {
        $cashSales = (int) $this->sales()
            ->where('status', 'completed')
            ->where('payment_method', 'cash')
            ->sum('total');

        return $this->opening_cash + $cashSales;
    }

    public function qrisTotal(): int
    {
        return (int) $this->sales()
            ->where('status', 'completed')
            ->where('payment_method', 'qris')
            ->sum('total');
    }
}
