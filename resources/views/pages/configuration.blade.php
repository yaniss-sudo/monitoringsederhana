@extends('layouts.app')

@section('title', 'Edit Configuration')

@section('content')
<div class="surface-card p-4">
    <h1 class="text-base font-bold uppercase text-zinc-950">System Configuration (CRUD Profiles)</h1>
    <p class="text-xs text-zinc-600">Buat profil konfigurasi baru, perbarui profil aktif, atau beralih antar-profil jaringan</p>
</div>

<!-- Form Update Profil Aktif (Jika Ada) atau Buat Baru -->
<form method="POST"
      action="{{ $activeConfig ? route('configuration.update', $activeConfig) : route('configuration.store') }}"
      class="grid grid-cols-1 md:grid-cols-2 gap-4">
    @csrf
    @if($activeConfig) @method('PUT') @endif

    <div class="surface-card p-5 space-y-3.5">
        <h2 class="mono text-xs font-bold uppercase border-b border-[#B5B5B5] pb-2 text-zinc-900">1. Network &amp; Target AP</h2>

        <div>
            <label class="block mono text-xs font-semibold mb-1">Profile Name</label>
            <input type="text" name="profile_name" value="{{ old('profile_name', $activeConfig->profile_name ?? 'LAB-DEFAULT') }}" class="w-full surface-well px-3 py-2 mono text-xs" required>
        </div>

        <div>
            <label class="block mono text-xs font-semibold mb-1">Laravel Server IP &amp; Port</label>
            <input type="text" name="server_ip" value="{{ old('server_ip', $activeConfig->server_ip ?? '10.239.38.146:8000') }}" class="w-full surface-well px-3 py-2 mono text-xs" required>
        </div>

        <div>
            <label class="block mono text-xs font-semibold mb-1">ESP32 Node IP Address</label>
            <input type="text" name="esp_ip" value="{{ old('esp_ip', $activeConfig->esp_ip ?? '10.239.38.118') }}" class="w-full surface-well px-3 py-2 mono text-xs" required>
        </div>

        <div class="grid grid-cols-3 gap-2">
            <div class="col-span-2">
                <label class="block mono text-xs font-semibold mb-1">Target SSID</label>
                <input type="text" name="target_ssid" value="{{ old('target_ssid', $activeConfig->target_ssid ?? '5G') }}" class="w-full surface-well px-3 py-2 mono text-xs" required>
            </div>
            <div>
                <label class="block mono text-xs font-semibold mb-1">Channel</label>
                <input type="number" name="channel" value="{{ old('channel', $activeConfig->channel ?? 6) }}" class="w-full surface-well px-3 py-2 mono text-xs" required>
            </div>
        </div>

        <div>
            <label class="block mono text-xs font-semibold mb-1">Target BSSID (Opsional)</label>
            <input type="text" name="target_bssid" value="{{ old('target_bssid', $activeConfig->target_bssid ?? '') }}" placeholder="AA:BB:CC:DD:EE:FF" class="w-full surface-well px-3 py-2 mono text-xs">
        </div>
    </div>

    <div class="surface-card p-5 space-y-3.5">
        <h2 class="mono text-xs font-bold uppercase border-b border-[#B5B5B5] pb-2 text-zinc-900">2. Threshold &amp; Sampling</h2>

        <div>
            <label class="block mono text-xs font-semibold mb-1">CSI Motion Threshold (ΔA)</label>
            <input type="number" step="0.01" name="csi_threshold" value="{{ old('csi_threshold', $activeConfig->csi_threshold ?? 3.87) }}" class="w-full surface-well px-3 py-2 mono text-xs" required>
        </div>

        <div>
            <label class="block mono text-xs font-semibold mb-1">DoS Deauth Alert Limit (pkt/s)</label>
            <input type="number" name="dos_limit" value="{{ old('dos_limit', $activeConfig->dos_limit ?? 15) }}" class="w-full surface-well px-3 py-2 mono text-xs" required>
        </div>

        <div>
            <label class="block mono text-xs font-semibold mb-1">Ping / Sampling Interval (ms)</label>
            <input type="number" name="sampling_interval" value="{{ old('sampling_interval', $activeConfig->sampling_interval ?? 20) }}" class="w-full surface-well px-3 py-2 mono text-xs" required>
        </div>

        <div class="pt-4 flex flex-wrap gap-2">
            <button type="submit" class="mono text-xs font-bold px-4 py-2.5 bg-[#18181B] text-white hover:bg-zinc-800">
                {{ $activeConfig ? 'UPDATE ACTIVE PROFILE' : 'SAVE CONFIGURATION' }}
            </button>

            @if($activeConfig)
                <button type="submit" formaction="{{ route('configuration.store') }}" onclick="document.querySelector('input[name=_method]')?.remove()" class="mono text-xs font-bold px-4 py-2.5 bg-[#D9D9D9] border border-[#A3A3A3] text-zinc-900 hover:bg-zinc-300">
                    SAVE AS NEW PROFILE
                </button>
            @endif
        </div>
    </div>
</form>

<!-- Tabel Daftar Profil Tersimpan (Read / Activate / Delete) -->
<div class="surface-card overflow-x-auto">
    <div class="px-4 py-3 border-b border-[#A3A3A3] mono text-xs font-bold uppercase">Saved Configuration Profiles</div>
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-[#CFCFCF] border-b border-[#A3A3A3] mono text-[11px] uppercase">
                <th class="p-3">PROFILE</th>
                <th class="p-3">SERVER / ESP IP</th>
                <th class="p-3">TARGET AP</th>
                <th class="p-3">THR / DOS</th>
                <th class="p-3">STATUS</th>
                <th class="p-3 text-right">ACTIONS</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#B5B5B5] mono text-xs">
            @forelse($configs as $cfg)
                <tr>
                    <td class="p-3 font-bold">{{ $cfg->profile_name }}</td>
                    <td class="p-3">{{ $cfg->server_ip }} / {{ $cfg->esp_ip }}</td>
                    <td class="p-3">{{ $cfg->target_ssid }} (CH {{ $cfg->channel }})</td>
                    <td class="p-3">τ={{ $cfg->csi_threshold }} | {{ $cfg->dos_limit }} pkt/s</td>
                    <td class="p-3">
                        <span class="px-2 py-0.5 text-[10px] font-bold {{ $cfg->is_active ? 'bg-emerald-800 text-white' : 'bg-[#D9D9D9] border border-[#A3A3A3]' }}">
                            {{ $cfg->is_active ? 'ACTIVE' : 'INACTIVE' }}
                        </span>
                    </td>
                    <td class="p-3 text-right space-x-1">
                        @if(!$cfg->is_active)
                            <form action="{{ route('configuration.activate', $cfg) }}" method="POST" class="inline">
                                @csrf @method('PATCH')
                                <button class="px-2.5 py-1 bg-[#18181B] text-white text-[11px] font-bold">ACTIVATE</button>
                            </form>
                        @endif
                        <form action="{{ route('configuration.destroy', $cfg) }}" method="POST" class="inline">
                            @csrf @method('DELETE')
                            <button class="px-2.5 py-1 bg-red-800 text-white text-[11px] font-bold">DELETE</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-4 text-center text-zinc-600">Belum ada profil konfigurasi tersimpan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
