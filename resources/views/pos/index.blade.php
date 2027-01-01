@extends('layouts.app')
@section('title', 'Kasir (POS)')
@section('content')
@php $user = auth()->user(); @endphp

@if ($user->isKasir() && ! $openShift)
  <div class="alert warn">
    Shift belum dibuka — checkout akan ditolak.
    <a href="{{ route('shifts.index') }}">Buka shift dulu</a>.
  </div>
@elseif ($openShift)
  <div class="alert success">
    Shift terbuka sejak {{ $openShift->opened_at->format('d M Y H:i') }}
    di {{ $openShift->branch->name }}, modal awal
    {{ \App\Support\Format::rupiah($openShift->opening_cash) }}.
  </div>
@endif

@if ($user->isOwner())
  <form method="get" class="toolbar">
    <div class="field">
      <label for="branch_id">Menjual dari cabang</label>
      <select id="branch_id" name="branch_id" onchange="this.form.submit()">
        @foreach ($branches as $branch)
          <option value="{{ $branch->id }}"
            @selected($branchId === $branch->id)>{{ $branch->name }}</option>
        @endforeach
      </select>
    </div>
  </form>
@endif

<div class="pos-grid">
  <div class="card">
    <div class="field">
      <label for="search">Cari produk / ketik SKU atau barcode lalu Enter</label>
      <input id="search" type="search" autocomplete="off"
             placeholder="mis. mie, BRG-011, 8991001011">
    </div>
    <div id="product-grid" class="product-grid"></div>
    <p id="no-product" class="muted" hidden>Tidak ada produk yang cocok.</p>
  </div>

  <div class="card">
    <h2>Keranjang</h2>
    <div id="cart-lines"></div>
    <p id="cart-empty" class="muted">Keranjang kosong. Klik produk di sebelah
      kiri atau ketik SKU lalu Enter.</p>

    <form id="checkout-form" method="post" action="{{ route('pos.checkout') }}">
      @csrf
      <input type="hidden" name="branch_id" value="{{ $branchId }}">
      <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
      <div id="cart-inputs"></div>

      <div class="field" style="margin-top:14px">
        <label for="discount_percent">Diskon transaksi (%)</label>
        <input id="discount_percent" name="discount_percent" type="number"
               min="0" max="100" step="0.5"
               value="{{ old('discount_percent', 0) }}">
      </div>

      <label>Metode bayar</label>
      <div class="pay-methods">
        <label>
          <input type="radio" name="payment_method" value="cash"
                 @checked(old('payment_method', 'cash') === 'cash')> Tunai
        </label>
        <label>
          <input type="radio" name="payment_method" value="qris"
                 @checked(old('payment_method') === 'qris')> QRIS manual
        </label>
      </div>
      <p class="muted" id="qris-note" hidden>
        QRIS manual: pelanggan membayar ke QR statis toko, kasir hanya
        mencatat transaksinya. Ini bukan payment gateway dan tidak membuat
        QR dinamis.
      </p>

      <div class="field" id="cash-field">
        <label for="cash_received">Uang diterima (Rp)</label>
        <input id="cash_received" name="cash_received" type="number"
               min="0" step="500" value="{{ old('cash_received') }}"
               placeholder="mis. 50000">
      </div>

      <div class="totals">
        <div class="row"><span>Subtotal</span><span id="t-subtotal">Rp0</span></div>
        <div class="row"><span>Diskon</span><span id="t-discount">Rp0</span></div>
        <div class="row grand"><span>Total</span><span id="t-total">Rp0</span></div>
        <div class="row" id="change-row"><span>Kembalian</span>
          <span id="t-change">Rp0</span></div>
      </div>

      <button id="checkout-btn" class="btn" type="submit"
              style="width:100%;padding:13px;font-size:16px;margin-top:14px">
        Checkout
      </button>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
window.POS_PRODUCTS = @json($products);
window.POS_OLD_CART = @json($oldCart);
</script>
@vite(['resources/js/pos.js'])
@endsection
