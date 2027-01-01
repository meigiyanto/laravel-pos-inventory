<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<title>Masuk — {{ config('app.name') }}</title>
@vite(['resources/css/app.css'])
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <h1>POS Inventaris UMKM</h1>
    <p class="muted">Kasir, stok per cabang, shift, dan laporan penjualan.</p>
    @if ($errors->any())
      <div class="alert error">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="{{ route('login') }}">
      @csrf
      <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" required autofocus
               value="{{ old('email') }}" autocomplete="username">
      </div>
      <div class="field">
        <label for="password">Kata sandi</label>
        <input id="password" name="password" type="password" required
               autocomplete="current-password">
      </div>
      <button class="btn" type="submit">Masuk</button>
    </form>
    <div class="demo-accounts">
      <strong>Akun demo</strong> (kata sandi: <code>password</code>)<br>
      Owner: owner@demo.test<br>
      Kasir Pusat: kasir.pusat@demo.test<br>
      Kasir Sokaraja: kasir.sokaraja@demo.test
    </div>
  </div>
</div>
</body>
</html>
