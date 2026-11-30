@extends('layouts.app')

@section('content')
<h1>Atur Ulang Kata Sandi</h1>
<form method="POST" action="{{ route('password.update') }}" class="kartu">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label for="email">Email Gmail</label>
    <input type="email" name="email" id="email" value="{{ old('email', $email) }}" required>
    @include('auth._bidang-password', ['id' => 'password', 'name' => 'password', 'label' => 'Kata Sandi Baru'])
    @include('auth._bidang-password', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'label' => 'Ulangi Kata Sandi Baru'])
    <p class="meta">Minimal 8 karakter.</p>
    <p><button type="submit">Simpan Kata Sandi Baru</button></p>
</form>
@endsection
