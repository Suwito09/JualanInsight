@extends('layouts.app')

@section('content')
<h1>Log Audit</h1>
<p class="meta">Catatan aktivitas pengguna. Hanya ditambah, tidak pernah diubah atau dihapus. Setiap kejadian dicatat ke toko pelakunya (atau toko yang datanya coba dibuka).</p>

<form class="filter kartu" method="GET" action="{{ route('admin.audit') }}">
    <div>
        <label for="toko">Filter toko</label>
        <select name="toko" id="toko" onchange="this.form.submit()">
            <option value="">Semua toko</option>
            @foreach($tokos as $t)
                <option value="{{ $t->id }}" {{ $tokoId === $t->id ? 'selected' : '' }}>{{ $t->nama }}</option>
            @endforeach
        </select>
    </div>
</form>

<div class="tabel-gulir kartu">
<table>
    <tr><th>Waktu</th><th>Toko</th><th>Pengguna</th><th>Aksi</th><th>Detail</th></tr>
    @foreach($logs as $log)
        <tr>
            <td>{{ $log->created_at->format('d M Y H:i') }}</td>
            <td>{{ $log->store?->nama ?? 'Belum ada' }}</td>
            <td>{{ $log->user?->email ?? 'Belum ada' }}</td>
            <td>{{ $log->aksi }}</td>
            <td>{{ $log->detail }}</td>
        </tr>
    @endforeach
</table>
</div>
{{ $logs->links() }}
@endsection
