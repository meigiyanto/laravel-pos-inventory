@extends('layouts.app')
@section('title', 'Shift Kasir')
@section('content')
@php use App\Support\Format; $user = auth()->user(); @endphp

@if ($openShift)
  <div class="card">
    <h2>Shift terbuka — {{ $openShift->branch->name }}</h2>
    <p class="muted">Dibuka {{ $openShift->opened_at->format('d M Y H:i') }}
      oleh {{ $openShift->user->name }}.</p>
    <div class="grid grid-4">
      <div class="stat"><div class="label">Modal awal</div>
        <div class="value">{{ Format::rupiah($openShift->opening_cash) }}</div></div>
      <div class="stat"><div class="label">Penjualan tunai shift ini</div>
        <div class="value">{{ Format::rupiah(
          $openShift->expectedCash() - $openShift->opening_cash) }}</div></div>
      <div class="stat"><div class="label">QRIS manual shift ini</div>
        <div class="value">{{ Format::rupiah($openShift->qrisTotal()) }}</div></div>
      <div class="stat"><div class="label">Kas seharusnya di laci</div>
        <div class="value">{{ Format::rupiah($openShift->expectedCash()) }}</div></div>
    </div>
    <form method="post" action="{{ route('shifts.close', $openShift) }}"
          style="margin-top:16px"
          onsubmit="return confirm('Tutup shift sekarang?')">
      @csrf
      <div class="form-row">
        <div class="field">
          <label for="closing_cash_counted">Kas fisik terhitung (Rp)</label>
          <input id="closing_cash_counted" name="closing_cash_counted"
                 type="number" min="0" step="500" required
                 placeholder="Hitung uang di laci">
        </div>
        <div class="field">
          <label for="note">Catatan (opsional)</label>
          <input id="note" name="note" maxlength="255"
                 placeholder="mis. ada uang receh belum terhitung">
        </div>
      </div>
      <button class="btn danger" type="submit">Tutup shift</button>
      <span class="muted">Selisih = kas terhitung − kas seharusnya.</span>
    </form>
  </div>
@else
  <div class="card">
    <h2>Buka shift</h2>
    <p class="muted">Kasir wajib membuka shift sebelum checkout. Modal awal
      adalah uang kembalian yang disiapkan di laci.</p>
    <form method="post" action="{{ route('shifts.store') }}">
      @csrf
      <div class="form-row">
        @if ($user->isOwner())
          <div class="field">
            <label for="branch_id">Cabang</label>
            <select id="branch_id" name="branch_id" required>
              @foreach ($branches as $branch)
                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
              @endforeach
            </select>
          </div>
        @else
          <input type="hidden" name="branch_id" value="{{ $user->branch_id }}">
          <div class="field">
            <label>Cabang</label>
            <input value="{{ $user->branch?->name }}" disabled>
          </div>
        @endif
        <div class="field">
          <label for="opening_cash">Modal awal (Rp)</label>
          <input id="opening_cash" name="opening_cash" type="number"
                 min="0" step="500" required value="200000">
        </div>
      </div>
      <button class="btn" type="submit">Buka shift &amp; ke kasir</button>
    </form>
  </div>
@endif

<div class="card">
  <h2>{{ $user->isOwner() ? 'Riwayat shift semua kasir' : 'Riwayat shift saya' }}</h2>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Kasir</th><th>Cabang</th><th>Dibuka</th><th>Ditutup</th>
        <th class="num">Modal awal</th><th class="num">Kas seharusnya</th>
        <th class="num">Kas terhitung</th><th class="num">Selisih</th>
        <th>Status</th>
      </tr></thead>
      <tbody>
        @forelse ($shifts as $shift)
          <tr>
            <td>{{ $shift->user->name }}</td>
            <td>{{ $shift->branch->name }}</td>
            <td>{{ $shift->opened_at->format('d M H:i') }}</td>
            <td>{{ $shift->closed_at?->format('d M H:i') ?? '—' }}</td>
            <td class="num">{{ Format::rupiah($shift->opening_cash) }}</td>
            <td class="num">{{ Format::rupiah($shift->expectedCash()) }}</td>
            <td class="num">{{ $shift->closing_cash_counted !== null
              ? Format::rupiah($shift->closing_cash_counted) : '—' }}</td>
            <td class="num">
              @if ($shift->cash_difference === null) —
              @elseif ($shift->cash_difference === 0)
                <span class="badge green">Pas</span>
              @elseif ($shift->cash_difference > 0)
                <span class="badge amber">Lebih
                  {{ Format::rupiah($shift->cash_difference) }}</span>
              @else
                <span class="badge red">Kurang
                  {{ Format::rupiah(abs($shift->cash_difference)) }}</span>
              @endif
            </td>
            <td>
              @if ($shift->isOpen())
                <span class="badge teal">Terbuka</span>
              @else
                <span class="badge gray">Tertutup</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="9" class="muted">Belum ada shift.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $shifts->links('layouts.pagination') }}
</div>
@endsection
