@extends('layouts.app')

@section('title', 'Configuration')

@section('content')
@php
    $admin = auth()->user()?->isAdmin();
    $input = 'w-full ax-card-2 px-3 py-2 mono text-xs';
@endphp
<div class="ax-card p-4">
    <h1 class="page-title">Konfigurasi node</h1>
    <p class="text-xs text-[#9ca3af] mt-1">Profil konfigurasi milik node yang sedang dipilih: alamat server, jaringan target, dan batas deteksi serangan. Node mengambil nilai profil aktif saat mengirim data.
        @unless($admin) <strong>Mode lihat saja:</strong> hanya admin yang dapat mengubah konfigurasi. @endunless</p>
</div>

<form method="POST"
      action="{{ $activeConfig ? route('configuration.update', $activeConfig) : route('configuration.store') }}"
      class="grid grid-cols-1 md:grid-cols-2 gap-4">
    @csrf
    @if($activeConfig) @method('PUT') @endif

    {{-- Backend masih mewajibkan kolom ini; deteksi gerakan sudah dihapus dari tampilan, jadi nilainya hanya diteruskan apa adanya. --}}
    <input type="hidden" name="csi_threshold" value="{{ old('csi_threshold', $activeConfig->csi_threshold ?? 3.87) }}">

    <fieldset @disabled(!$admin) class="ax-card p-5 space-y-3.5">
        <legend class="sr-only">Jaringan dan target AP</legend>
        <h2 class="text-sm font-bold text-white border-b border-[#1f1f2e] pb-2">1. Jaringan &amp; target AP</h2>

        <div>
            <label for="cfg-profile" class="label block mb-1">Nama profil</label>
            <input id="cfg-profile" type="text" name="profile_name" value="{{ old('profile_name', $activeConfig->profile_name ?? 'LAB-DEFAULT') }}" class="{{ $input }}" required>
        </div>

        <div>
            <label for="cfg-server" class="label block mb-1">IP &amp; port server Laravel</label>
            <input id="cfg-server" type="text" name="server_ip" value="{{ old('server_ip', $activeConfig->server_ip ?? '10.239.38.146:8000') }}" placeholder="192.168.1.10:8000" class="{{ $input }}" required>
        </div>

        <div>
            <label for="cfg-esp" class="label block mb-1">IP node</label>
            <input id="cfg-esp" type="text" name="esp_ip" value="{{ old('esp_ip', $activeConfig->esp_ip ?? '10.239.38.118') }}" placeholder="192.168.1.20" class="{{ $input }}" required>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <div class="sm:col-span-2">
                <label for="cfg-ssid" class="label block mb-1">SSID target</label>
                <input id="cfg-ssid" type="text" name="target_ssid" value="{{ old('target_ssid', $activeConfig->target_ssid ?? '5G') }}" class="{{ $input }}" required>
            </div>
            <div>
                <label for="cfg-ch" class="label block mb-1">Channel</label>
                <input id="cfg-ch" type="number" name="channel" min="1" max="14" value="{{ old('channel', $activeConfig->channel ?? 6) }}" class="{{ $input }}" required>
            </div>
        </div>

        <div>
            <label for="cfg-bssid" class="label block mb-1">BSSID target (opsional)</label>
            <input id="cfg-bssid" type="text" name="target_bssid" value="{{ old('target_bssid', $activeConfig->target_bssid ?? '') }}" placeholder="AA:BB:CC:DD:EE:FF" class="{{ $input }}">
            <p class="label mt-1">SSID yang sama dengan BSSID lain dianggap evil twin. Bisa dipilih cepat dari menu <a href="{{ route('search.index') }}" class="underline font-semibold">Target AP</a>.</p>
        </div>
    </fieldset>

    <fieldset @disabled(!$admin) class="ax-card p-5 space-y-3.5">
        <legend class="sr-only">Batas deteksi dan sampling</legend>
        <h2 class="text-sm font-bold text-white border-b border-[#1f1f2e] pb-2">2. Batas deteksi &amp; sampling</h2>

        <div>
            <label for="cfg-dos" class="label block mb-1">Batas deauth flood (pkt/s)</label>
            <input id="cfg-dos" type="number" name="dos_limit" min="1" value="{{ old('dos_limit', $activeConfig->dos_limit ?? 15) }}" class="{{ $input }}" required>
            <p class="label mt-1">Deauth/disassoc di atas nilai ini dicatat sebagai DEAUTH_FLOOD (kritis). Probe flood memakai 2× nilai ini.</p>
        </div>

        <div>
            <label for="cfg-int" class="label block mb-1">Interval sampling (ms)</label>
            <input id="cfg-int" type="number" name="sampling_interval" min="5" max="5000" value="{{ old('sampling_interval', $activeConfig->sampling_interval ?? 20) }}" class="{{ $input }}" required>
            <p class="label mt-1">Seberapa sering node mengukur dan mengirim data ke server.</p>
        </div>

        <div class="ax-card-2 p-3 text-xs text-[#9ca3af] leading-relaxed">
            Notifikasi Telegram, ambang kegagalan server, dan jendela korelasi insiden diatur lewat file <span class="mono">.env</span>
            @if($admin)(lihat <a href="{{ route('nodes.index') }}" class="underline font-semibold">Nodes &amp; Telegram</a>)@endif.
        </div>

        @if($admin)
        <div class="pt-2 flex flex-wrap gap-2">
            <button type="submit" class="ax-btn">{{ $activeConfig ? 'Perbarui profil aktif' : 'Simpan konfigurasi' }}</button>
            @if($activeConfig)
                <button type="submit" formaction="{{ route('configuration.store') }}" onclick="document.querySelector('input[name=_method]')?.remove()" class="ax-btn ax-btn-ghost">Simpan sebagai profil baru</button>
            @endif
        </div>
        @endif
    </fieldset>
</form>

<div class="ax-card overflow-x-auto">
    <div class="px-4 py-3 border-b border-[#1f1f2e] text-sm font-bold text-white">Profil tersimpan</div>
    <table class="ax-table w-full text-xs">
        <thead>
            <tr>
                <th>Profil</th>
                <th>Server / ESP</th>
                <th>AP target</th>
                <th>Batas deauth</th>
                <th>Status</th>
                @if($admin)<th class="text-right">Aksi</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($configs as $cfg)
                <tr>
                    <td class="font-semibold">{{ $cfg->profile_name }}</td>
                    <td class="mono">{{ $cfg->server_ip }} / {{ $cfg->esp_ip }}</td>
                    <td class="mono">{{ $cfg->target_ssid }} (CH {{ $cfg->channel }})</td>
                    <td class="mono">{{ $cfg->dos_limit }} pkt/s</td>
                    <td><span class="ax-badge {{ $cfg->is_active ? 'ax-badge-ok' : 'ax-badge-mute' }}">{{ $cfg->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    @if($admin)
                    <td class="text-right">
                        <div class="flex flex-wrap justify-end gap-1.5">
                            @if(!$cfg->is_active)
                                <form action="{{ route('configuration.activate', $cfg) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <button class="ax-btn">Aktifkan</button>
                                </form>
                            @endif
                            <form action="{{ route('configuration.destroy', $cfg) }}" method="POST" onsubmit="return confirm('Hapus profil {{ $cfg->profile_name }}?')">
                                @csrf @method('DELETE')
                                <button class="ax-btn ax-btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $admin ? 6 : 5 }}" class="!py-8 text-center text-[#9ca3af]">Belum ada profil konfigurasi tersimpan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
