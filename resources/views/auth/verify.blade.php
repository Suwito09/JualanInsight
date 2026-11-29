@extends('layouts.app')

@section('content')
<h1>Verifikasi Email</h1>
<div class="kartu">
    <p>Sebelum lanjut, verifikasi alamat email Anda dengan mengklik link yang kami kirim.</p>
    <p class="meta">Mode demo: mail driver <code>log</code> — link verifikasi tercatat di <code>storage/logs/laravel.log</code>.</p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit">Kirim Ulang Link Verifikasi</button>
    </form>
</div>
@endsection
