@extends('layouts.app')

@section('title', 'Home')

@section('content')
<div class="surface-card p-6 md:p-8">
    <h1 class="text-2xl md:text-3xl font-bold tracking-tight text-zinc-950">Pemantauan jaringan WiFi</h1>
    <p class="text-sm text-zinc-700 max-w-2xl mt-2 leading-relaxed">
        Memantau gangguan gelombang Channel State Information (CSI) dan mendeteksi serangan wireless Layer-2, termasuk penyimpangan perilaku jaringan lewat detektor anomali adaptif.
    </p>
    <div class="mt-5 flex flex-wrap gap-2">
        <a href="{{ route('configuration.index') }}" class="btn !px-5 !py-2.5">{{ $config ? 'Ubah konfigurasi' : 'Atur konfigurasi dulu' }}</a>
        <a href="{{ route('monitoring.index') }}" class="btn btn-quiet !px-5 !py-2.5">Buka monitoring</a>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="surface-card p-4">
        <span class="label">Status ESP32</span>
        <div class="mt-1.5">
            <span class="badge {{ $espOnline ? 'badge-ok' : 'badge-crit' }}">{{ $espOnline ? 'Online' : 'Offline' }}</span>
        </div>
        <p class="label mt-1.5">
            @if($lastWave)
                Data terakhir: {{ $lastWave->created_at->format('d M, H:i:s') }}
            @else
                Belum ada data masuk
            @endif
        </p>
    </div>
    <div class="surface-card p-4">
        <span class="label">Insiden terbuka</span>
        <div class="mono text-2xl font-bold mt-1 {{ $openIncidents > 0 ? 'text-amber-700' : 'text-zinc-950' }}">{{ $openIncidents }}</div>
        <a href="{{ route('logs.index') }}" class="text-xs font-semibold underline mt-1 inline-block">Lihat log</a>
    </div>
    <div class="surface-card p-4">
        <span class="label">Insiden 24 jam terakhir</span>
        <div class="mono text-2xl font-bold mt-1">{{ $total24h }}</div>
        <p class="label mt-1.5">{{ $critical24h }} di antaranya kritis</p>
    </div>
    <div class="surface-card p-4">
        <span class="label">Jaringan target tersimpan</span>
        <div class="mono text-2xl font-bold mt-1">{{ $networkCount }}</div>
        <a href="{{ route('search.index') }}" class="text-xs font-semibold underline mt-1 inline-block">Kelola target</a>
    </div>
</div>

<div class="surface-card p-5 md:p-6">
    <div class="flex items-center justify-between border-b border-[#C9C9CE] pb-3 mb-4">
        <h2 class="text-sm font-bold text-zinc-900">Ringkasan insiden 24 jam terakhir</h2>
        <a href="{{ route('logs.index') }}" class="text-xs font-semibold underline">Lihat semua log</a>
    </div>
    @if($total24h === 0)
        <p class="label !text-sm">Belum ada insiden dalam 24 jam terakhir.</p>
    @else
        <ul class="space-y-2.5">
            @foreach($summary24h as $row)
                @if($row['total'] > 0)
                    <li>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-semibold text-zinc-800">{{ $row['label'] }}</span>
                            <span class="mono text-zinc-600">{{ $row['total'] }}</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-[#E4E4E7] overflow-hidden">
                            <div class="h-full rounded-full {{ $row['key'] === 'CSI_MOTION' ? 'bg-amber-500' : 'bg-red-600' }}"
                                 style="width: {{ max(4, round($row['total'] / $maxCount * 100)) }}%"></div>
                        </div>
                    </li>
                @endif
            @endforeach
        </ul>
    @endif
</div>

<div class="surface-card p-5 md:p-6">
    <h2 class="text-sm font-bold text-zinc-900 border-b border-[#C9C9CE] pb-3 mb-4">Ringkasan konfigurasi</h2>
    @php
        $rows = [
            ['Alamat IP', 'Server: '.($config->server_ip ?? '10.239.38.146:8000').' · ESP32: '.($config->esp_ip ?? '10.239.38.118')],
            ['Target WiFi', ($config->target_ssid ?? '5G').' ('.($config->target_bssid ?? 'AUTO').') · CH '.($config->channel ?? 6)],
            ['Ambang batas dan sensitivitas', 'τ = '.($config->csi_threshold ?? '3.87').' · Batas DoS: '.($config->dos_limit ?? '15').' pkt/s'],
            ['Interval sampling', ($config->sampling_interval ?? '20').' ms'],
        ];
    @endphp
    <ul class="space-y-2.5">
        @foreach($rows as [$title, $value])
            <li class="surface-well p-3.5 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <span class="text-sm font-semibold text-zinc-950">{{ $title }}</span>
                    <p class="mono text-xs text-zinc-600 mt-0.5 break-words">{{ $value }}</p>
                </div>
                <span class="badge {{ $config ? 'badge-ok' : 'badge-mute' }}">{{ $config ? 'Sudah diatur' : 'Belum diatur' }}</span>
            </li>
        @endforeach
    </ul>
</div>
@endsection
