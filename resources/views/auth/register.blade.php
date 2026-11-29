@extends('layouts.app')

@section('content')
<h1>Daftar — Pemilik Toko</h1>
<form method="POST" action="{{ route('register') }}" class="kartu">
    @csrf
    <label for="name">Nama</label>
    <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="100">
    <label for="email">Email</label>
    <input type="email" name="email" id="email" value="{{ old('email') }}" required>
    <label for="password">Password (min. 8 karakter)</label>
    <input type="password" name="password" id="password" required>
    <label for="password_confirmation">Ulangi password</label>
    <input type="password" name="password_confirmation" id="password_confirmation" required>
    <p><button type="submit">Daftar</button></p>
    <p class="meta">Pendaftaran publik hanya untuk peran pemilik toko (owner). Akun admin hanya dibuat lewat seeder.</p>
</form>
@endsection
