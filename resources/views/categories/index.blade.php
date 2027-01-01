@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
<div class="grid grid-2">
  <div class="card">
    <h2>Kategori baru</h2>
    <form method="post" action="{{ route('categories.store') }}">
      @csrf
      <div class="field">
        <label for="name">Nama kategori</label>
        <input id="name" name="name" required maxlength="100"
               placeholder="mis. Sembako">
      </div>
      <button class="btn" type="submit">Tambah kategori</button>
    </form>
  </div>
  <div class="card">
    <h2>Daftar kategori</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Nama</th><th class="num">Produk</th><th></th></tr></thead>
        <tbody>
          @forelse ($categories as $category)
            <tr>
              <td>
                <form method="post"
                      action="{{ route('categories.update', $category) }}"
                      style="display:flex;gap:6px">
                  @csrf @method('PUT')
                  <input name="name" value="{{ $category->name }}" required
                         maxlength="100">
                  <button class="btn secondary small" type="submit">Simpan</button>
                </form>
              </td>
              <td class="num">{{ $category->products_count }}</td>
              <td>
                <form method="post"
                      action="{{ route('categories.destroy', $category) }}"
                      onsubmit="return confirm('Hapus kategori ini? Produknya menjadi tanpa kategori.')">
                  @csrf @method('DELETE')
                  <button class="btn secondary small" type="submit">Hapus</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="3" class="muted">Belum ada kategori.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
