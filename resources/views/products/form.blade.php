@extends('layouts.app')
@section('title', $product->exists ? 'Ubah Produk' : 'Produk Baru')
@section('content')
<div class="card" style="max-width:760px">
  <form method="post"
        action="{{ $product->exists
          ? route('products.update', $product) : route('products.store') }}">
    @csrf
    @if ($product->exists) @method('PUT') @endif
    <div class="form-row">
      <div class="field">
        <label for="name">Nama produk</label>
        <input id="name" name="name" required maxlength="255"
               value="{{ old('name', $product->name) }}">
      </div>
      <div class="field">
        <label for="category_id">Kategori</label>
        <select id="category_id" name="category_id">
          <option value="">— Tanpa kategori —</option>
          @foreach ($categories as $category)
            <option value="{{ $category->id }}"
              @selected(old('category_id', $product->category_id) == $category->id)>
              {{ $category->name }}</option>
          @endforeach
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="sku">SKU (unik)</label>
        <input id="sku" name="sku" required maxlength="50"
               value="{{ old('sku', $product->sku) }}">
      </div>
      <div class="field">
        <label for="barcode">Barcode (opsional, unik)</label>
        <input id="barcode" name="barcode" maxlength="50"
               value="{{ old('barcode', $product->barcode) }}">
      </div>
      <div class="field">
        <label for="unit">Satuan</label>
        <input id="unit" name="unit" required maxlength="20"
               value="{{ old('unit', $product->unit ?? 'pcs') }}"
               placeholder="pcs / kg / botol">
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="purchase_price">Harga beli (Rp)</label>
        <input id="purchase_price" name="purchase_price" type="number"
               min="0" required
               value="{{ old('purchase_price', $product->purchase_price) }}">
      </div>
      <div class="field">
        <label for="selling_price">Harga jual (Rp)</label>
        <input id="selling_price" name="selling_price" type="number"
               min="0" required
               value="{{ old('selling_price', $product->selling_price) }}">
      </div>
      <div class="field">
        <label for="min_stock">Stok minimum (peringatan)</label>
        <input id="min_stock" name="min_stock" type="number" min="0" required
               value="{{ old('min_stock', $product->min_stock ?? 5) }}">
      </div>
    </div>
    <div class="field">
      <label style="font-weight:400">
        <input type="checkbox" name="is_active" value="1" style="width:auto"
               @checked(old('is_active', $product->is_active ?? true))>
        Produk aktif (muncul di kasir)
      </label>
    </div>
    <button class="btn" type="submit">Simpan produk</button>
    <a class="btn secondary" href="{{ route('products.index') }}">Batal</a>
    @unless ($product->exists)
      <p class="muted">Stok awal diisi lewat menu Stok per Cabang
        (stok masuk / penyesuaian) setelah produk dibuat.</p>
    @endunless
  </form>
</div>
@endsection
