@extends('layouts.app')

@section('title', 'Logs')



@section('content')
@php
    $categories = [
        'AI_ANOMALY'       => 'Anomali adaptif (AI)',
        'CSI_MOTION'       => 'Gerakan CSI',
        'DEAUTH_FLOOD'     => 'Deauth flood',
        'EVIL_TWIN_AP'     => 'Evil twin / rogue AP',
        'PROBE_FLOOD'      => 'Probe flood',
        'LINK_DEGRADATION' => 'Degradasi link',
        'BEACON_FLOOD'     => 'Beacon flood',
        'SPEED_TEST'       => 'Speed test',
        'SERVER_DOWN'      => 'Server DOWN',
        'SERVER_RECOVERED' => 'Server pulih',
        'NODE_OFFLINE'     => 'Node offline',
        'NODE_ONLINE'      => 'Node online kembali',
    ];
    $sevClass = ['INFO' => 'badge-info', 'WARNING' => 'badge-warn', 'CRITICAL' => 'badge-crit'];
@endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="page-title">Logs</h1>
        <p class="label mt-0.5">{{ $logs->total() }} catatan insiden dan audit</p>
    </div>

    <div class="flex items-center gap-2">
        <a href="{{ route('logs.export', request()->only(['category', 'severity'])) }}" class="btn btn-quiet">Ekspor CSV</a>
        <form method="POST" action="{{ route('logs.purge') }}" onsubmit="return confirm('Hapus seluruh log? Tindakan ini tidak bisa dibatalkan.')">
            @csrf @method('DELETE')
            <button class="btn btn-danger">Hapus semua log</button>
        </form>
    </div>
</div>

<form method="GET" action="{{ route('logs.index') }}" class="surface-card p-3 flex flex-wrap items-center gap-2">
    <select name="category" aria-label="Kategori" class="surface-well px-3 py-1.5 text-xs">
        <option value="">Semua kategori</option>
        @foreach($categories as $value => $label)
            <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
        @endforeach
    </select>

    <select name="severity" aria-label="Tingkat keparahan" class="surface-well px-3 py-1.5 text-xs">
        <option value="">Semua tingkat</option>
        @foreach(['INFO' => 'Info', 'WARNING' => 'Peringatan', 'CRITICAL' => 'Kritis'] as $value => $label)
            <option value="{{ $value }}" @selected(request('severity') === $value)>{{ $label }}</option>
        @endforeach
    </select>

    <button type="submit" class="btn">Terapkan filter</button>
    @if(request()->hasAny(['category', 'severity']))
        <a href="{{ route('logs.index') }}" class="btn btn-quiet">Reset</a>
    @endif
</form>

<div class="surface-card overflow-x-auto">
    <table class="data-table w-full border-collapse text-xs">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Kategori</th>
                <th>Tingkat</th>
                <th>Metrik</th>
                <th>Detail</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="mono whitespace-nowrap text-zinc-700">{{ $log->created_at->format('d M H:i:s') }}</td>
                    <td class="font-semibold whitespace-nowrap">{{ $categories[$log->category] ?? $log->category }}</td>
                    <td><span class="badge {{ $sevClass[$log->severity] ?? 'badge-mute' }}">{{ ['INFO' => 'Info', 'WARNING' => 'Peringatan', 'CRITICAL' => 'Kritis'][$log->severity] ?? $log->severity }}</span></td>
                    <td class="mono max-w-[260px]">{{ $log->metric_value }}@if($log->source_mac)<div class="text-[11px] text-zinc-500 mt-0.5">Sumber: {{ $log->source_mac }}</div>@endif</td>
                    <td class="max-w-[320px] text-zinc-700 leading-relaxed">{{ $log->details }}</td>
                    <td><span class="badge {{ $log->status === 'OPEN' ? 'badge-warn' : 'badge-ok' }}">{{ $log->status === 'OPEN' ? 'Terbuka' : 'Selesai' }}</span></td>
                    <td class="text-right whitespace-nowrap">
                        <form action="{{ route('logs.toggle', $log) }}" method="POST" class="inline">
                            @csrf @method('PATCH')
                            <button class="btn btn-quiet !py-1 !px-2.5">{{ $log->status === 'OPEN' ? 'Tandai selesai' : 'Buka lagi' }}</button>
                        </form>
                        <form action="{{ route('logs.destroy', $log) }}" method="POST" class="inline" onsubmit="return confirm('Hapus log ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger !py-1 !px-2.5">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="!py-10 text-center text-zinc-600">Belum ada log. Insiden yang terdeteksi akan muncul di sini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div>{{ $logs->links() }}</div>
@endsection
