@extends('layouts.app')
@section('title', 'Stok per Cabang')
@section('topbar-actions')
  <a class="btn secondary small" href="{{ route('stock.movements') }}">
    Riwayat pergerakan</a>
@endsection
@section('content')
@php use App\Support\Format; $user = auth()->user(); @endphp

<form method="get" class="toolbar">
  @if ($user->isOwner())
    <div class="field">
      <label for="branch_id">Cabang</label>
      <select id="branch_id" name="branch_id" onchange="this.form.submit()">
        @foreach ($branches as $branch)
          <option value="{{ $branch->id }}"
            @selected($branchId === $branch->id)>{{ $branch->name }}</option>
        @endforeach
      </select>
    </div>
  @endif
  <div class="field">
    <label for="q">Cari produk</label>
    <input id="q" name="q" value="{{ request('q') }}" placeholder="nama / SKU">
  </div>
  <button class="btn" type="submit">Cari</button>
</form>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Produk</th><th>Kategori</th><th class="num">Harga beli</th>
        <th class="num">Harga jual</th><th class="num">Stok</th>
        <th class="num">Minimum</th><th>Status</th>
      </tr></thead>
      <tbody>
        @forelse ($products as $product)
          @php $qty = $product->stockAt($branchId); @endphp
          <tr>
            <td>{{ $product->name }}
              <span class="muted">{{ $product->sku }}</span></td>
            <td>{{ $product->category?->name ?? '—' }}</td>
            <td class="num">{{ Format::rupiah($product->purchase_price) }}</td>
            <td class="num">{{ Format::rupiah($product->selling_price) }}</td>
            <td class="num"><strong>{{ Format::qty($qty) }}</strong>
              {{ $product->unit }}</td>
            <td class="num">{{ Format::qty($product->min_stock) }}</td>
            <td>
              @if ($qty <= 0)
                <span class="badge red">Habis</span>
              @elseif ($qty <= $product->min_stock)
                <span class="badge amber">Menipis</span>
              @else
                <span class="badge green">Aman</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="muted">Tidak ada produk.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $products->links('layouts.pagination') }}
</div>

<div class="grid grid-3">
  <div class="card">
    <h2>Stok masuk (restock)</h2>
    <form method="post" action="{{ route('stock.restock') }}">
      @csrf
      <input type="hidden" name="branch_id" value="{{ $branchId }}">
      <div class="field">
        <label>Produk</label>
        <select name="product_id" required>
          @foreach ($allProducts as $p)
            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label>Jumlah masuk</label>
        <input name="quantity" type="number" min="1" required>
      </div>
      <div class="field">
        <label>Supplier</label>
        <input name="supplier" required maxlength="255"
               placeholder="mis. CV Sumber Makmur">
      </div>
      <div class="field">
        <label>Catatan (opsional)</label>
        <input name="note" maxlength="255" placeholder="mis. nota 123">
      </div>
      <button class="btn" type="submit">Catat stok masuk</button>
    </form>
  </div>

  <div class="card">
    <h2>Penyesuaian (stok opname)</h2>
    <form method="post" action="{{ route('stock.adjust') }}">
      @csrf
      <input type="hidden" name="branch_id" value="{{ $branchId }}">
      <div class="field">
        <label>Produk</label>
        <select name="product_id" required>
          @foreach ($allProducts as $p)
            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label>Jumlah akhir hasil hitung fisik</label>
        <input name="quantity" type="number" min="0" required>
      </div>
      <div class="field">
        <label>Alasan (wajib)</label>
        <input name="reason" required maxlength="255"
               placeholder="mis. 2 bungkus rusak">
      </div>
      <button class="btn" type="submit">Catat penyesuaian</button>
    </form>
  </div>

  <div class="card">
    <h2>Transfer antar cabang</h2>
    <form method="post" action="{{ route('stock.transfer') }}">
      @csrf
      <input type="hidden" name="from_branch_id" value="{{ $branchId }}">
      <div class="field">
        <label>Dari cabang</label>
        <input value="{{ $branches->firstWhere('id', $branchId)?->name }}"
               disabled>
      </div>
      <div class="field">
        <label>Ke cabang</label>
        <select name="to_branch_id" required>
          @foreach ($branches->where('id', '!=', $branchId) as $branch)
            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label>Produk</label>
        <select name="product_id" required>
          @foreach ($allProducts as $p)
            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label>Jumlah</label>
        <input name="quantity" type="number" min="1" required>
      </div>
      <div class="field">
        <label>Catatan (opsional)</label>
        <input name="note" maxlength="255">
      </div>
      <button class="btn" type="submit">Transfer stok</button>
    </form>
  </div>
</div>
@endsection
