@extends('layouts.app')

@section('title', 'Logs')



@section('content')
@php
    $admin = auth()->user()?->isAdmin();

    // Dikelompokkan menurut fitur. Gerakan CSI sudah dihapus dari filter.
    $categoryGroups = [
        'Serangan WiFi' => [
            'DEAUTH_FLOOD'     => 'Deauth / disassoc flood',
            'BEACON_FLOOD'     => 'Beacon flood',
            'PROBE_FLOOD'      => 'Probe flood',
            'EVIL_TWIN_AP'     => 'Evil twin / rogue AP',
            'AUTH_FLOOD'       => 'Auth/asosiasi flood ke AP',
            'LINK_DEGRADATION' => 'Degradasi link',
            'AI_ANOMALY'       => 'Anomali adaptif (AI)',
        ],
        'Kontrol akses router' => [
            'UNKNOWN_DEVICE'   => 'Perangkat tak dikenal',
            'BLOCKED_ATTEMPT'  => 'Perangkat diblokir mencoba terhubung',
            'CLIENT_FLOOD'     => 'Klien membanjiri trafik',
        ],
        'Monitoring' => [
            'SERVER_DOWN'      => 'Server DOWN',
            'SERVER_RECOVERED' => 'Server pulih',
            'NODE_OFFLINE'     => 'Node offline',
            'NODE_ONLINE'      => 'Node online kembali',
            'SPEED_TEST'       => 'Speed test',
        ],
    ];
    $sevClass = ['INFO' => 'ax-badge-info', 'WARNING' => 'ax-badge-warn', 'CRITICAL' => 'ax-badge-crit'];
    $sevText  = ['INFO' => 'Info', 'WARNING' => 'Peringatan', 'CRITICAL' => 'Kritis'];

    $labelFor = fn (string $cat) => $cat === 'CSI_MOTION'
        ? 'Gerakan CSI (lama)'
        : \App\Models\SecurityLog::categoryLabel($cat);
@endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="page-title">Logs</h1>
        <p class="label mt-0.5">{{ $logs->total() }} catatan insiden dan audit. Peringatan dan kritis juga dikirim ke Telegram bila aktif.</p>
    </div>

    <div class="flex items-center gap-2">
        <a href="{{ route('logs.export', request()->only(['category', 'severity'])) }}" class="ax-btn ax-btn-ghost">Ekspor CSV</a>
        @if($admin)
        <form method="POST" action="{{ route('logs.purge') }}" onsubmit="return confirm('Hapus seluruh log node ini? Tindakan ini tidak bisa dibatalkan.')">
            @csrf @method('DELETE')
            <button class="ax-btn ax-btn-danger">Hapus log node ini</button>
        </form>
        @endif
    </div>
</div>

<form method="GET" action="{{ route('logs.index') }}" class="ax-card p-3 flex flex-wrap items-center gap-2">
    <select name="category" aria-label="Kategori" class="ax-card-2 px-3 py-1.5 text-xs">
        <option value="">Semua kategori</option>
        @foreach($categoryGroups as $group => $items)
            <optgroup label="{{ $group }}">
                @foreach($items as $value => $label)
                    <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>

    <select name="severity" aria-label="Tingkat keparahan" class="ax-card-2 px-3 py-1.5 text-xs">
        <option value="">Semua tingkat</option>
        @foreach(['INFO' => 'Info', 'WARNING' => 'Peringatan', 'CRITICAL' => 'Kritis'] as $value => $label)
            <option value="{{ $value }}" @selected(request('severity') === $value)>{{ $label }}</option>
        @endforeach
    </select>

    <button type="submit" class="ax-btn">Terapkan filter</button>
    @if(request()->hasAny(['category', 'severity']))
        <a href="{{ route('logs.index') }}" class="ax-btn ax-btn-ghost">Reset</a>
    @endif
</form>

<div class="ax-card overflow-x-auto">
    <table class="ax-table w-full border-collapse text-xs">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Kategori</th>
                <th>Tingkat</th>
                <th>Metrik</th>
                <th>Detail</th>
                <th>Status</th>
                @if($admin)<th class="text-right">Aksi</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="mono whitespace-nowrap text-[#9ca3af]">{{ $log->created_at->format('d M H:i:s') }}</td>
                    <td class="font-semibold whitespace-nowrap">{{ $labelFor($log->category) }}</td>
                    <td><span class="ax-badge {{ $sevClass[$log->severity] ?? 'ax-badge-mute' }}">{{ $sevText[$log->severity] ?? $log->severity }}</span></td>
                    <td class="mono max-w-[260px]">{{ $log->metric_value }}@if($log->source_mac)<div class="text-[11px] text-[#9ca3af] mt-0.5">Sumber: {{ $log->source_mac }}</div>@endif</td>
                    <td class="max-w-[320px] text-[#9ca3af] leading-relaxed">{{ $log->details }}</td>
                    <td><span class="ax-badge {{ $log->status === 'OPEN' ? 'ax-badge-warn' : 'ax-badge-ok' }}">{{ $log->status === 'OPEN' ? 'Terbuka' : 'Selesai' }}</span></td>
                    @if($admin)
                    <td class="text-right whitespace-nowrap">
                        <form action="{{ route('logs.toggle', $log) }}" method="POST" class="inline">
                            @csrf @method('PATCH')
                            <button class="ax-btn ax-btn-ghost !py-1 !px-2.5">{{ $log->status === 'OPEN' ? 'Tandai selesai' : 'Buka lagi' }}</button>
                        </form>
                        <form action="{{ route('logs.destroy', $log) }}" method="POST" class="inline" onsubmit="return confirm('Hapus log ini?')">
                            @csrf @method('DELETE')
                            <button class="ax-btn ax-btn-danger !py-1 !px-2.5">Hapus</button>
                        </form>
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $admin ? 7 : 6 }}" class="!py-10 text-center text-[#9ca3af]">Belum ada log. Insiden yang terdeteksi akan muncul di sini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div>{{ $logs->links() }}</div>
@endsection
