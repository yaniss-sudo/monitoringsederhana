@extends('layouts.app')

@section('title', 'Incidents')

@section('content')
@php
    $sev = ['INFO' => 'ax-badge-info', 'WARNING' => 'ax-badge-warn', 'CRITICAL' => 'ax-badge-crit'];
    $sevText = ['INFO' => 'Info', 'WARNING' => 'Peringatan', 'CRITICAL' => 'Kritis'];
    $admin = auth()->user()?->isAdmin();
@endphp
<div class="ax-card p-4">
    <h1 class="page-title">Insiden terkorelasi</h1>
    <p class="text-xs text-[#9ca3af] mt-1">Kejadian jenis sama yang muncul di beberapa node dalam {{ config('wids.correlation_window') }} detik digabung jadi satu insiden — tanda serangan atau gangguan yang menyebar, bukan kejadian terisolasi. Hanya serangan WiFi (deauth, evil twin, probe, beacon flood) yang dikorelasikan, dan tiap insiden dikirim ke Telegram.</p>
</div>

<div class="ax-card overflow-x-auto">
    <table class="ax-table w-full text-xs">
        <thead><tr><th>Insiden</th><th>Tingkat</th><th>Node terdampak</th><th>Jumlah kejadian</th><th>Mulai</th><th>Terakhir</th><th>Status</th>@if($admin)<th>Aksi</th>@endif</tr></thead>
        <tbody>
        @forelse($incidents as $i)
            <tr>
                <td class="font-semibold">{{ $i->label() }}</td>
                <td><span class="ax-badge {{ $sev[$i->severity] ?? 'ax-badge-mute' }}">{{ $sevText[$i->severity] ?? $i->severity }}</span></td>
                <td>{{ $i->nodeNames($names)->implode(", ") }}</td>
                <td class="mono">{{ $i->event_count }}</td>
                <td class="mono">{{ $i->first_event_at?->format('d M H:i:s') }}</td>
                <td class="mono">{{ $i->last_event_at?->format('d M H:i:s') }}</td>
                <td><span class="ax-badge {{ $i->status === 'OPEN' ? 'ax-badge-warn' : 'ax-badge-ok' }}">{{ $i->status === 'OPEN' ? 'Terbuka' : 'Selesai' }}</span></td>
                @if($admin)
                <td>@if($i->status === 'OPEN')
                    <form method="POST" action="{{ route('incidents.resolve', $i) }}">@csrf @method('PATCH')<button class="ax-btn ax-btn-ghost">Tandai selesai</button></form>
                @endif</td>
                @endif
            </tr>
        @empty
            <tr><td colspan="8" class="label !text-sm p-4">Belum ada insiden lintas node.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div>{{ $incidents->links() }}</div>
@endsection
