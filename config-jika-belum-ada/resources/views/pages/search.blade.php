@extends('layouts.app')

@section('title', 'Target AP')

@section('content')
@php $admin = auth()->user()?->isAdmin(); @endphp
<div class="surface-card p-4">
    <h1 class="page-title">Target AP</h1>
    <p class="text-xs text-zinc-600 mt-1">Daftar Access Point yang dikenal. Memilih satu sebagai target akan mengunci SSID, BSSID, dan channel pada profil konfigurasi aktif; SSID yang sama dengan BSSID lain dideteksi sebagai evil twin.
        @unless($admin) <strong>Mode lihat saja.</strong> @endunless</p>
    @if($activeConfig)
        <p class="mono text-xs text-zinc-800 mt-2">Target aktif: {{ $activeConfig->target_ssid }}{{ $activeConfig->target_bssid ? ' · ' . $activeConfig->target_bssid : '' }} · CH {{ $activeConfig->channel }}</p>
    @endif
</div>

@if($admin)
<form method="POST" action="{{ route('search.store') }}" class="surface-card p-4 grid grid-cols-2 sm:grid-cols-6 gap-3 items-end">
    @csrf
    <div class="col-span-2 sm:col-span-1">
        <label for="ap-ssid" class="label block mb-1">SSID</label>
        <input id="ap-ssid" type="text" name="ssid" maxlength="32" placeholder="5G" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div class="col-span-2 sm:col-span-1">
        <label for="ap-bssid" class="label block mb-1">BSSID (MAC)</label>
        <input id="ap-bssid" type="text" name="bssid" maxlength="17" placeholder="A4:50:46:8C:19:2E" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div>
        <label for="ap-ch" class="label block mb-1">Channel</label>
        <input id="ap-ch" type="number" name="channel" value="6" min="1" max="14" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div>
        <label for="ap-rssi" class="label block mb-1">RSSI (dBm)</label>
        <input id="ap-rssi" type="number" name="rssi" value="-45" min="-100" max="0" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div>
        <label for="ap-sec" class="label block mb-1">Keamanan</label>
        <select id="ap-sec" name="security" class="w-full surface-well px-2.5 py-2 mono text-xs">
            <option value="WPA2-PSK">WPA2-PSK</option>
            <option value="WPA3-SAE">WPA3-SAE</option>
            <option value="OPEN">OPEN</option>
        </select>
    </div>
    <button type="submit" class="btn">Tambah AP</button>
</form>
@endif

<div class="surface-card overflow-x-auto">
    <table class="data-table w-full text-xs">
        <thead>
            <tr>
                <th>SSID</th>
                <th>BSSID</th>
                <th>CH</th>
                <th>RSSI</th>
                <th>Keamanan</th>
                <th>Status</th>
                @if($admin)<th class="text-right">Aksi</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($networks as $net)
                <tr class="{{ $net->is_target ? 'bg-[#E4E4E7]' : '' }}">
                    <td class="font-semibold">{{ $net->ssid }}</td>
                    <td class="mono">{{ $net->bssid }}</td>
                    <td class="mono">{{ $net->channel }}</td>
                    <td class="mono">{{ $net->rssi }} dBm</td>
                    <td>
                        <span class="badge {{ $net->security === 'OPEN' ? 'badge-warn' : 'badge-mute' }}">{{ $net->security }}</span>
                    </td>
                    <td><span class="badge {{ $net->is_target ? 'badge-ok' : 'badge-mute' }}">{{ $net->is_target ? 'Target' : '-' }}</span></td>
                    @if($admin)
                    <td class="text-right">
                        <div class="flex flex-wrap justify-end gap-1.5">
                            @unless($net->is_target)
                            <form action="{{ route('search.select', $net) }}" method="POST">
                                @csrf @method('PATCH')
                                <button class="btn">Jadikan target</button>
                            </form>
                            @endunless
                            <form action="{{ route('search.destroy', $net) }}" method="POST" onsubmit="return confirm('Hapus AP {{ $net->ssid }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $admin ? 7 : 6 }}" class="!py-8 text-center text-zinc-600">Daftar Access Point masih kosong.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
