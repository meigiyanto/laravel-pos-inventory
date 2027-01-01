<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
@vite(['resources/css/app.css'])
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand">
      <div class="name">POS Inventaris</div>
      <div class="sub">Kasir &amp; stok UMKM multi-cabang</div>
    </div>
    <nav class="nav">
      <a href="{{ route('dashboard') }}"
         class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
      <a href="{{ route('pos.index') }}"
         class="{{ request()->routeIs('pos.*') ? 'active' : '' }}">Kasir (POS)</a>
      <a href="{{ route('sales.index') }}"
         class="{{ request()->routeIs('sales.*') ? 'active' : '' }}">Riwayat Transaksi</a>
      <a href="{{ route('shifts.index') }}"
         class="{{ request()->routeIs('shifts.*') ? 'active' : '' }}">Shift Kasir</a>
      <div class="group">Inventaris</div>
      <a href="{{ route('stock.index') }}"
         class="{{ request()->routeIs('stock.index') ? 'active' : '' }}">Stok per Cabang</a>
      <a href="{{ route('stock.movements') }}"
         class="{{ request()->routeIs('stock.movements') ? 'active' : '' }}">Riwayat Pergerakan Stok</a>
      <a href="{{ route('products.index') }}"
         class="{{ request()->routeIs('products.*') ? 'active' : '' }}">Produk</a>
      @if (auth()->user()->isOwner())
        <a href="{{ route('categories.index') }}"
           class="{{ request()->routeIs('categories.*') ? 'active' : '' }}">Kategori</a>
        <a href="{{ route('branches.index') }}"
           class="{{ request()->routeIs('branches.*') ? 'active' : '' }}">Cabang</a>
      @endif
      <div class="group">Laporan</div>
      <a href="{{ route('reports.sales') }}"
         class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">Laporan Penjualan</a>
    </nav>
    <div class="side-user">
      <div class="who">{{ auth()->user()->name }}</div>
      <div class="role">
        {{ auth()->user()->isOwner() ? 'Owner — semua cabang'
           : 'Kasir — '.(auth()->user()->branch?->name ?? '-') }}
      </div>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <h1>@yield('title', 'Dashboard')</h1>
      <div class="spacer"></div>
      @yield('topbar-actions')
      <form method="post" action="{{ route('logout') }}">
        @csrf
        <button class="btn secondary small" type="submit">Keluar</button>
      </form>
    </header>
    <main class="content">
      @if (session('success'))
        <div class="alert success">{{ session('success') }}</div>
      @endif
      @if ($errors->any())
        <div class="alert error">
          <strong>Periksa kembali:</strong>
          <ul>
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
@yield('scripts')
</body>
</html>
