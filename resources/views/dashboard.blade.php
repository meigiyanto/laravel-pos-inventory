@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php use App\Support\Format; @endphp

@if (auth()->user()->isOwner())
  <form method="get" class="toolbar">
    <div class="field">
      <label for="branch_id">Cabang</label>
      <select id="branch_id" name="branch_id" onchange="this.form.submit()">
        <option value="">Semua cabang</option>
        @foreach ($branches as $branch)
          <option value="{{ $branch->id }}"
            @selected($branchId === $branch->id)>{{ $branch->name }}</option>
        @endforeach
      </select>
    </div>
  </form>
@endif

@if (auth()->user()->isKasir() && ! $openShift)
  <div class="alert warn">
    Shift Anda belum dibuka. <a href="{{ route('shifts.index') }}">Buka shift</a>
    dulu agar bisa checkout di kasir.
  </div>
@endif

<div class="grid grid-4">
  <div class="card stat">
    <div class="label">Penjualan hari ini</div>
    <div class="value">{{ Format::rupiah($todayTotal) }}</div>
    <div class="hint">{{ Format::qty($todayCount) }} transaksi selesai</div>
  </div>
  <div class="card stat">
    <div class="label">Tunai hari ini</div>
    <div class="value">{{ Format::rupiah($todayCash) }}</div>
    <div class="hint">Masuk laci kasir</div>
  </div>
  <div class="card stat">
    <div class="label">QRIS manual hari ini</div>
    <div class="value">{{ Format::rupiah($todayQris) }}</div>
    <div class="hint">Dicatat saja, bukan payment gateway</div>
  </div>
  <div class="card stat">
    <div class="label">Stok menipis</div>
    <div class="value">{{ Format::qty($lowStocks->count()) }}</div>
    <div class="hint">Produk di bawah stok minimum</div>
  </div>
</div>

@if ($perBranch->isNotEmpty())
  <div class="card">
    <h2>Penjualan hari ini per cabang</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Cabang</th><th class="num">Transaksi</th>
          <th class="num">Total</th></tr></thead>
        <tbody>
          @foreach ($perBranch as $branch)
            <tr>
              <td>{{ $branch->name }} <span class="muted">({{ $branch->code }})</span></td>
              <td class="num">{{ Format::qty($branch->today_count) }}</td>
              <td class="num">{{ Format::rupiah($branch->today_total ?? 0) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

<div class="grid grid-2">
  <div class="card">
    <h2>Produk terlaris (7 hari terakhir)</h2>
    @if ($topProducts->isEmpty())
      <p class="muted">Belum ada penjualan.</p>
    @else
      <div class="table-wrap">
        <table>
          <thead><tr><th>Produk</th><th class="num">Terjual</th>
            <th class="num">Omzet</th></tr></thead>
          <tbody>
            @foreach ($topProducts as $row)
              <tr>
                <td>{{ $row->product_name }}
                  <span class="muted">{{ $row->sku }}</span></td>
                <td class="num">{{ Format::qty($row->qty_sold) }}</td>
                <td class="num">{{ Format::rupiah($row->revenue) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

  <div class="card">
    <h2>Peringatan stok menipis</h2>
    @if ($lowStocks->isEmpty())
      <p class="muted">Semua stok di atas batas minimum.</p>
    @else
      <div class="table-wrap">
        <table>
          <thead><tr><th>Produk</th><th>Cabang</th>
            <th class="num">Stok</th><th class="num">Minimum</th></tr></thead>
          <tbody>
            @foreach ($lowStocks as $stock)
              <tr>
                <td>{{ $stock->product->name }}</td>
                <td>{{ $stock->branch->name }}</td>
                <td class="num"><span class="badge amber">
                  {{ Format::qty($stock->quantity) }} {{ $stock->product->unit }}
                </span></td>
                <td class="num">{{ Format::qty($stock->product->min_stock) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p class="muted"><a href="{{ route('stock.index') }}">Kelola stok &amp;
        stok masuk</a></p>
    @endif
  </div>
</div>
@endsection
