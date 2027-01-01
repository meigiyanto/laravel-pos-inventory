@extends('layouts.app')
@section('title', 'Detail Transaksi')
@section('topbar-actions')
  <a class="btn secondary small" href="{{ route('sales.receipt', $sale) }}">
    Cetak struk</a>
@endsection
@section('content')
@php use App\Support\Format; @endphp

<div class="card">
  <h2>{{ $sale->invoice_no }}
    @if ($sale->isVoided())
      <span class="badge red">Void</span>
    @else
      <span class="badge green">Selesai</span>
    @endif
  </h2>
  <p class="muted">
    {{ $sale->created_at->format('d M Y H:i') }} · {{ $sale->branch->name }}
    · Kasir: {{ $sale->user->name }} · {{ $sale->paymentLabel() }}
  </p>
  @if ($sale->isVoided())
    <div class="alert error">
      Di-void oleh {{ $sale->voidedBy?->name }} pada
      {{ $sale->voided_at?->format('d M Y H:i') }}.
      Alasan: {{ $sale->void_reason }}. Stok sudah dikembalikan.
    </div>
  @endif
  <div class="table-wrap">
    <table>
      <thead><tr><th>Produk</th><th class="num">Qty</th>
        <th class="num">Harga satuan</th><th class="num">Jumlah</th></tr></thead>
      <tbody>
        @foreach ($sale->items as $item)
          <tr>
            <td>{{ $item->product_name }}
              <span class="muted">{{ $item->sku }}</span></td>
            <td class="num">{{ Format::qty($item->quantity) }}</td>
            <td class="num">{{ Format::rupiah($item->unit_price) }}</td>
            <td class="num">{{ Format::rupiah($item->line_total) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="totals" style="max-width:340px;margin-left:auto">
    <div class="row"><span>Subtotal</span>
      <span>{{ Format::rupiah($sale->subtotal) }}</span></div>
    <div class="row"><span>Diskon
      ({{ rtrim(rtrim(number_format($sale->discount_percent, 2, ',', '.'), '0'), ',') }}%)</span>
      <span>−{{ Format::rupiah($sale->discount_amount) }}</span></div>
    <div class="row grand"><span>Total</span>
      <span>{{ Format::rupiah($sale->total) }}</span></div>
    @if ($sale->payment_method === 'cash')
      <div class="row"><span>Tunai diterima</span>
        <span>{{ Format::rupiah($sale->cash_received) }}</span></div>
      <div class="row"><span>Kembalian</span>
        <span>{{ Format::rupiah($sale->change_amount) }}</span></div>
    @endif
  </div>
</div>

@if (auth()->user()->isOwner() && ! $sale->isVoided())
  <div class="card">
    <h2>Void transaksi (khusus owner)</h2>
    <p class="muted">Void mengembalikan stok ke cabang ini dan tercatat
      beserta alasannya. Transaksi void tidak dihitung di dashboard,
      laporan, dan rekonsiliasi shift.</p>
    <form method="post" action="{{ route('sales.void', $sale) }}"
          onsubmit="return confirm('Void transaksi ini? Stok akan dikembalikan.')">
      @csrf
      <div class="field">
        <label for="void_reason">Alasan void (wajib)</label>
        <input id="void_reason" name="void_reason" required maxlength="255"
               placeholder="mis. salah input, pelanggan batal">
      </div>
      <button class="btn danger" type="submit">Void transaksi</button>
    </form>
  </div>
@endif
@endsection
