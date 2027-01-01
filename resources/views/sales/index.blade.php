@extends('layouts.app')
@section('title', 'Riwayat Transaksi')
@section('content')
@php use App\Support\Format; @endphp

<form method="get" class="toolbar">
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
  <div class="field">
    <label for="q">Cari no. invoice</label>
    <input id="q" name="q" value="{{ request('q') }}" placeholder="INV-PST-…">
  </div>
  <button class="btn" type="submit">Filter</button>
</form>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Waktu</th><th>No. Invoice</th><th>Cabang</th><th>Kasir</th>
        <th>Metode</th><th class="num">Total</th><th>Status</th><th></th>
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
            <td class="num">{{ Format::rupiah($sale->total) }}</td>
            <td>
              @if ($sale->isVoided())
                <span class="badge red">Void</span>
              @else
                <span class="badge green">Selesai</span>
              @endif
            </td>
            <td><a href="{{ route('sales.receipt', $sale) }}">Struk</a></td>
          </tr>
        @empty
          <tr><td colspan="8" class="muted">Belum ada transaksi.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $sales->links('layouts.pagination') }}
</div>
@endsection
