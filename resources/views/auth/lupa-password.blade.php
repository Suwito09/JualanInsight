@extends('layouts.app')

@section('content')
<h1>Lupa Kata Sandi</h1>
<form method="POST" action="{{ route('password.email') }}" class="kartu">
    @csrf
    <label for="email">Email Gmail</label>
    <input type="email" name="email" id="email" value="{{ old('email') }}" required>
    <p class="meta">Masukkan email Gmail akunmu. Kalau email itu terdaftar, kami kirim tautan untuk mengatur ulang kata sandi.</p>
    <p><button type="submit">Kirim Tautan</button></p>
    <p class="meta">Ingat kata sandimu? <a href="{{ route('login') }}">Kembali masuk</a>.</p>
</form>
@endsection
