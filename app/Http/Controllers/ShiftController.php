<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Shift;
use App\Services\ShiftService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $shifts = Shift::query()
            ->with(['user', 'branch'])
            ->when($user->isKasir(), fn ($q) => $q->where('user_id', $user->id))
            ->latest('opened_at')
            ->paginate(20);

        return view('shifts.index', [
            'shifts' => $shifts,
            'openShift' => $user->openShift()?->load('branch'),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, ShiftService $shifts): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'opening_cash' => ['required', 'integer', 'min:0'],
        ]);
        $branchId = $user->isOwner()
            ? (int) $data['branch_id'] : (int) $user->branch_id;

        $shifts->open($user, $branchId, (int) $data['opening_cash']);

        return redirect()->route('pos.index')
            ->with('success', 'Shift dibuka. Selamat bekerja!');
    }

    public function close(
        Request $request, Shift $shift, ShiftService $shifts
    ): RedirectResponse {
        abort_unless(
            $request->user()->isOwner() || $shift->user_id === $request->user()->id,
            403
        );
        $data = $request->validate([
            'closing_cash_counted' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $closed = $shifts->close(
            $shift, (int) $data['closing_cash_counted'], $data['note'] ?? null
        );

        $diff = $closed->cash_difference;
        $message = $diff === 0
            ? 'Shift ditutup. Kas pas, tidak ada selisih.'
            : 'Shift ditutup. Selisih kas: '
                .($diff > 0 ? 'lebih ' : 'kurang ')
                .Format::rupiah(abs($diff)).'.';

        return redirect()->route('shifts.index')->with('success', $message);
    }
}
