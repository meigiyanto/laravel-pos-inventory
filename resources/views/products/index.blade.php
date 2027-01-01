@extends('layouts.app')
@section('title', 'Produk')
@if (auth()->user()->isOwner())
  @section('topbar-actions')
    <a class="btn small" href="{{ route('products.create') }}">+ Produk baru</a>
  @endsection
@endif
@section('content')
@php use App\Support\Format; @endphp

<form method="get" class="toolbar">
  <div class="field">
    <label for="q">Cari nama / SKU / barcode</label>
    <input id="q" name="q" value="{{ request('q') }}">
  </div>
  <button class="btn" type="submit">Cari</button>
</form>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Produk</th><th>Kategori</th><th class="num">Harga beli</th>
        <th class="num">Harga jual</th><th>Stok per cabang</th>
        <th>Status</th>
        @if (auth()->user()->isOwner())<th></th>@endif
      </tr></thead>
      <tbody>
        @forelse ($products as $product)
          <tr>
            <td>{{ $product->name }}<br>
              <span class="muted">{{ $product->sku }}
                @if ($product->barcode) · {{ $product->barcode }} @endif
                · per {{ $product->unit }}</span></td>
            <td>{{ $product->category?->name ?? '—' }}</td>
            <td class="num">{{ Format::rupiah($product->purchase_price) }}</td>
            <td class="num">{{ Format::rupiah($product->selling_price) }}</td>
            <td>
              @foreach ($branches as $branch)
                @if (auth()->user()->canAccessBranch($branch->id))
                  <div>{{ $branch->name }}:
                    <strong>{{ Format::qty($product->stockAt($branch->id)) }}</strong>
                  </div>
                @endif
              @endforeach
            </td>
            <td>
              @if ($product->is_active)
                <span class="badge green">Aktif</span>
              @else
                <span class="badge gray">Nonaktif</span>
              @endif
            </td>
            @if (auth()->user()->isOwner())
              <td style="white-space:nowrap">
                <a class="btn secondary small"
                   href="{{ route('products.edit', $product) }}">Ubah</a>
                @if ($product->is_active)
                  <form method="post" style="display:inline"
                        action="{{ route('products.destroy', $product) }}"
                        onsubmit="return confirm('Nonaktifkan produk ini?')">
                    @csrf @method('DELETE')
                    <button class="btn secondary small" type="submit">
                      Nonaktifkan</button>
                  </form>
                @endif
              </td>
            @endif
          </tr>
        @empty
          <tr><td colspan="7" class="muted">Tidak ada produk.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $products->links('layouts.pagination') }}
</div>
@endsection
