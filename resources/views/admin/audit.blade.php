@extends('layouts.app')

@section('content')
<h1>Log Audit</h1>
<p class="meta">Catatan aktivitas pengguna — hanya ditambah, tidak pernah diubah atau dihapus.</p>
<table class="kartu">
    <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th></tr>
    @foreach($logs as $log)
        <tr>
            <td>{{ $log->created_at->format('d M Y H:i') }}</td>
            <td>{{ $log->user?->email ?? '—' }}</td>
            <td>{{ $log->aksi }}</td>
            <td>{{ $log->detail }}</td>
        </tr>
    @endforeach
</table>
{{ $logs->links() }}
@endsection
