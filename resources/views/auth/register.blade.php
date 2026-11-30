@extends('layouts.app')

@section('content')
<h1>Daftar Pemilik Toko</h1>
<form method="POST" action="{{ route('register') }}" class="kartu">
    @csrf
    <label for="name">Nama</label>
    <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="100">
    <label for="nama_toko">Nama Toko (boleh kosong, nanti dibuat otomatis dari nama Anda)</label>
    <input type="text" name="nama_toko" id="nama_toko" value="{{ old('nama_toko') }}" maxlength="120">
    <label for="telepon">No. WA Toko (opsional)</label>
    <input type="text" name="telepon" id="telepon" value="{{ old('telepon') }}" maxlength="20">
    <label for="email">Email Gmail</label>
    <input type="email" name="email" id="email" value="{{ old('email') }}" required>
    <p class="meta">Hanya alamat Gmail (@gmail.com) yang diterima.</p>
    <label for="password">Password (min. 8 karakter)</label>
    <input type="password" name="password" id="password" required>
    <label for="password_confirmation">Ulangi password</label>
    <input type="password" name="password_confirmation" id="password_confirmation" required>
    <p><button type="submit">Daftar</button></p>
    <p class="meta">Pendaftaran ini khusus untuk pemilik toko.</p>
</form>
@endsection
