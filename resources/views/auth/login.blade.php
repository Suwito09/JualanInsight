@extends('layouts.app')

@section('content')
<h1>{{ ($untukAdmin ?? false) ? 'Masuk Admin' : 'Masuk' }}</h1>
<form method="POST" action="{{ route('login') }}" class="kartu">
    @csrf
    <label for="email">Email</label>
    <input type="email" name="email" id="email" value="{{ old('email') }}" required>
    @include('auth._bidang-password', ['id' => 'password', 'name' => 'password', 'label' => 'Password'])
    <p><button type="submit">Masuk</button></p>
    <p class="meta"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
    @if($untukAdmin ?? false)
        <p class="meta">Login khusus pemilik startup. Pemilik toko login lewat domain utama.</p>
    @else
        <p class="meta">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai pemilik toko</a>.</p>
    @endif
</form>
@endsection
