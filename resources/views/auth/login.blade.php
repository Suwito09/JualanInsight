@extends('layouts.app')

@section('content')
<h1>Masuk</h1>
<form method="POST" action="{{ route('login') }}" class="kartu">
    @csrf
    <label for="email">Email</label>
    <input type="email" name="email" id="email" value="{{ old('email') }}" required>
    <label for="password">Password</label>
    <input type="password" name="password" id="password" required>
    <p><button type="submit">Masuk</button></p>
    <p class="meta">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai pemilik toko</a>.</p>
</form>
@endsection
