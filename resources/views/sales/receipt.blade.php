@extends('layouts.app')
@section('title', 'Struk')
@section('topbar-actions')
  <button class="btn small no-print" onclick="window.print()">Cetak</button>
  <a class="btn secondary small no-print" href="{{ route('pos.index') }}">
    Kembali ke kasir</a>
@endsection
@section('content')
@php use App\Support\Format; @endphp
<div class="receipt">
  <div class="head">
    <div class="store">{{ config('app.name') }}</div>
    <div>{{ $sale->branch->name }}</div>
    @if ($sale->branch->address)
      <div class="muted">{{ $sale->branch->address }}</div>
    @endif
    @if ($sale->branch->phone)
      <div class="muted">Telp {{ $sale->branch->phone }}</div>
    @endif
  </div>
  <p class="muted" style="margin:12px 0 4px">
    {{ $sale->invoice_no }}<br>
    {{ $sale->created_at->format('d M Y H:i') }} · Kasir {{ $sale->user->name }}
    @if ($sale->isVoided()) · <strong>VOID</strong> @endif
  </p>
  <table>
    <tbody>
      @foreach ($sale->items as $item)
        <tr>
          <td>{{ $item->product_name }}<br>
            <span class="muted">{{ Format::qty($item->quantity) }} ×
              {{ Format::rupiah($item->unit_price) }}</span></td>
          <td class="num">{{ Format::rupiah($item->line_total) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
  <div class="sum">
    <div class="row"><span>Subtotal</span>
      <span>{{ Format::rupiah($sale->subtotal) }}</span></div>
    @if ($sale->discount_amount > 0)
      <div class="row"><span>Diskon
        ({{ rtrim(rtrim(number_format($sale->discount_percent, 2, ',', '.'), '0'), ',') }}%)</span>
        <span>−{{ Format::rupiah($sale->discount_amount) }}</span></div>
    @endif
    <div class="row" style="font-weight:800;font-size:17px"><span>Total</span>
      <span>{{ Format::rupiah($sale->total) }}</span></div>
    <div class="row"><span>Bayar ({{ $sale->paymentLabel() }})</span>
      <span>{{ $sale->payment_method === 'cash'
        ? Format::rupiah($sale->cash_received)
        : Format::rupiah($sale->total) }}</span></div>
    @if ($sale->payment_method === 'cash')
      <div class="row"><span>Kembalian</span>
        <span>{{ Format::rupiah($sale->change_amount) }}</span></div>
    @endif
  </div>
  <div class="foot">Terima kasih sudah belanja.<br>
    Barang yang sudah dibeli tidak dapat ditukar.</div>
</div>
@endsection
