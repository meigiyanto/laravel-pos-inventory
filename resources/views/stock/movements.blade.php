@extends('layouts.app')
@section('title', 'Riwayat Pergerakan Stok')
@section('content')
@php use App\Support\Format; @endphp

<form method="get" class="toolbar">
  @if (auth()->user()->isOwner())
    <div class="field">
      <label for="branch_id">Cabang</label>
      <select id="branch_id" name="branch_id">
        <option value="">Semua cabang</option>
        @foreach ($branches as $branch)
          <option value="{{ $branch->id }}"
            @selected($branchId === $branch->id)>{{ $branch->name }}</option>
        @endforeach
      </select>
    </div>
  @endif
  <div class="field">
    <label for="type">Jenis</label>
    <select id="type" name="type">
      <option value="">Semua jenis</option>
      @foreach ($types as $key => $label)
        <option value="{{ $key }}"
          @selected(request('type') === $key)>{{ $label }}</option>
      @endforeach
    </select>
  </div>
  <button class="btn" type="submit">Filter</button>
</form>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Waktu</th><th>Produk</th><th>Cabang</th><th>Jenis</th>
        <th class="num">Perubahan</th><th class="num">Stok sesudah</th>
        <th>Oleh</th><th>Keterangan</th>
      </tr></thead>
      <tbody>
        @forelse ($movements as $m)
          <tr>
            <td>{{ $m->created_at->format('d M Y H:i') }}</td>
            <td>{{ $m->product->name }}
              <span class="muted">{{ $m->product->sku }}</span></td>
            <td>{{ $m->branch->name }}</td>
            <td><span class="badge teal">{{ $m->typeLabel() }}</span></td>
            <td class="num">
              @if ($m->quantity_change > 0)
                <span style="color:#166534;font-weight:700">
                  +{{ Format::qty($m->quantity_change) }}</span>
              @elseif ($m->quantity_change < 0)
                <span style="color:#b91c1c;font-weight:700">
                  −{{ Format::qty(abs($m->quantity_change)) }}</span>
              @else
                0
              @endif
            </td>
            <td class="num">{{ Format::qty($m->stock_after) }}
              {{ $m->product->unit }}</td>
            <td>{{ $m->user?->name ?? '—' }}</td>
            <td class="muted">{{ $m->note }}</td>
          </tr>
        @empty
          <tr><td colspan="8" class="muted">Belum ada pergerakan stok.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $movements->links('layouts.pagination') }}
</div>
@endsection
