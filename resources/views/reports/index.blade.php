@extends('layouts.app')
@section('title', 'Laporan Penjualan')
@section('content')
@php use App\Support\Format; @endphp

<form method="get" class="toolbar">
  <div class="field">
    <label for="from">Dari tanggal</label>
    <input id="from" name="from" type="date" value="{{ $from }}">
  </div>
  <div class="field">
    <label for="to">Sampai tanggal</label>
    <input id="to" name="to" type="date" value="{{ $to }}">
  </div>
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
  <button class="btn" type="submit">Tampilkan</button>
  <a class="btn secondary"
     href="{{ route('reports.sales.export', request()->query()) }}">
    Ekspor CSV</a>
</form>

<div class="grid grid-4">
  <div class="card stat">
    <div class="label">Total penjualan (selesai)</div>
    <div class="value">{{ Format::rupiah($totalSales) }}</div>
    <div class="hint">{{ Format::qty($countSales) }} transaksi</div>
  </div>
  <div class="card stat">
    <div class="label">Tunai</div>
    <div class="value">{{ Format::rupiah($totalCash) }}</div>
  </div>
  <div class="card stat">
    <div class="label">QRIS manual</div>
    <div class="value">{{ Format::rupiah($totalQris) }}</div>
  </div>
  <div class="card stat">
    <div class="label">Total diskon diberikan</div>
    <div class="value">{{ Format::rupiah($totalDiscount) }}</div>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Waktu</th><th>No. Invoice</th><th>Cabang</th><th>Kasir</th>
        <th>Metode</th><th class="num">Subtotal</th><th class="num">Diskon</th>
        <th class="num">Total</th><th>Status</th>
      </tr></thead>
      <tbody>
        @forelse ($sales as $sale)
          <tr>
            <td>{{ $sale->created_at->format('d M Y H:i') }}</td>
            <td><a href="{{ route('sales.show', $sale) }}">
              {{ $sale->invoice_no }}</a></td>
            <td>{{ $sale->branch->name }}</td>
            <td>{{ $sale->user->name }}</td>
            <td>{{ $sale->paymentLabel() }}</td>
            <td class="num">{{ Format::rupiah($sale->subtotal) }}</td>
            <td class="num">{{ Format::rupiah($sale->discount_amount) }}</td>
            <td class="num">{{ Format::rupiah($sale->total) }}</td>
            <td>
              @if ($sale->isVoided())
                <span class="badge red">Void</span>
              @else
                <span class="badge green">Selesai</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="9" class="muted">
            Tidak ada transaksi pada rentang ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $sales->links('layouts.pagination') }}
  <p class="muted">Transaksi void tampil di daftar dan CSV, tetapi tidak
    dihitung dalam total di atas.</p>
</div>
@endsection
