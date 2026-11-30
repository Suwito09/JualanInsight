@extends('layouts.app')

@section('content')
<h1>Verifikasi Email</h1>
<div class="kartu">
    <p>Sebelum lanjut, verifikasi alamat email Anda dengan mengklik link yang kami kirim.</p>
    <p class="meta">Belum menerima email? Periksa folder spam, atau kirim ulang tautannya di bawah ini.</p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit">Kirim Ulang Link Verifikasi</button>
    </form>
</div>
@endsection
