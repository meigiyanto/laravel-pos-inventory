@extends('layouts.app')
@section('title', 'Cabang')
@section('content')
<div class="card">
  <h2>Cabang baru</h2>
  <form method="post" action="{{ route('branches.store') }}">
    @csrf
    <div class="form-row">
      <div class="field">
        <label>Kode (maks 10 huruf, untuk no. invoice)</label>
        <input name="code" required maxlength="10" placeholder="mis. PST">
      </div>
      <div class="field">
        <label>Nama cabang</label>
        <input name="name" required maxlength="255"
               placeholder="mis. Cabang Pusat">
      </div>
      <div class="field">
        <label>Alamat</label>
        <input name="address" maxlength="255">
      </div>
      <div class="field">
        <label>Telepon</label>
        <input name="phone" maxlength="30">
      </div>
    </div>
    <button class="btn" type="submit">Tambah cabang</button>
  </form>
</div>

<div class="card">
  <h2>Daftar cabang</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kode</th><th>Nama</th><th>Alamat</th>
        <th class="num">Pengguna</th><th class="num">Transaksi</th>
        <th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach ($branches as $branch)
          <tr>
            <td><strong>{{ $branch->code }}</strong></td>
            <td>{{ $branch->name }}</td>
            <td class="muted">{{ $branch->address }}
              @if ($branch->phone)<br>{{ $branch->phone }}@endif</td>
            <td class="num">{{ $branch->users_count }}</td>
            <td class="num">{{ $branch->sales_count }}</td>
            <td>
              @if ($branch->is_active)
                <span class="badge green">Aktif</span>
              @else
                <span class="badge gray">Nonaktif</span>
              @endif
            </td>
            <td>
              <details>
                <summary style="cursor:pointer;color:#115e59">Ubah</summary>
                <form method="post"
                      action="{{ route('branches.update', $branch) }}"
                      style="margin-top:10px;min-width:260px">
                  @csrf @method('PUT')
                  <div class="field"><label>Kode</label>
                    <input name="code" value="{{ $branch->code }}"
                           required maxlength="10"></div>
                  <div class="field"><label>Nama</label>
                    <input name="name" value="{{ $branch->name }}"
                           required maxlength="255"></div>
                  <div class="field"><label>Alamat</label>
                    <input name="address" value="{{ $branch->address }}"
                           maxlength="255"></div>
                  <div class="field"><label>Telepon</label>
                    <input name="phone" value="{{ $branch->phone }}"
                           maxlength="30"></div>
                  <div class="field">
                    <label style="font-weight:400">
                      <input type="checkbox" name="is_active" value="1"
                             style="width:auto" @checked($branch->is_active)>
                      Cabang aktif</label>
                  </div>
                  <button class="btn small" type="submit">Simpan</button>
                </form>
              </details>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <p class="muted">Cabang tidak dihapus permanen agar riwayat transaksi dan
    stok tetap utuh; nonaktifkan saja lewat form Ubah.</p>
</div>
@endsection
