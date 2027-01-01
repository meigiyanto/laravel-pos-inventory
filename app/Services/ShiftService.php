<?php

namespace App\Services;

use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftService
{
    public function open(User $user, int $branchId, int $openingCash): Shift
    {
        if (! $user->canAccessBranch($branchId)) {
            throw ValidationException::withMessages([
                'branch_id' => 'Anda tidak berhak membuka shift di cabang ini.',
            ]);
        }

        return DB::transaction(function () use ($user, $branchId, $openingCash) {
            $existing = Shift::where('user_id', $user->id)
                ->whereNull('closed_at')->lockForUpdate()->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'shift' => 'Masih ada shift terbuka. Tutup shift itu dulu.',
                ]);
            }

            return Shift::create([
                'user_id' => $user->id,
                'branch_id' => $branchId,
                'opening_cash' => $openingCash,
                'opened_at' => now(),
            ]);
        });
    }

    /** Tutup shift: selisih = kas fisik terhitung - kas yang seharusnya. */
    public function close(Shift $shift, int $countedCash, ?string $note = null): Shift
    {
        return DB::transaction(function () use ($shift, $countedCash, $note) {
            $shift = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if (! $shift->isOpen()) {
                throw ValidationException::withMessages([
                    'shift' => 'Shift ini sudah ditutup.',
                ]);
            }

            $shift->update([
                'closing_cash_counted' => $countedCash,
                'cash_difference' => $countedCash - $shift->expectedCash(),
                'closed_at' => now(),
                'note' => $note,
            ]);

            return $shift->fresh();
        });
    }
}
