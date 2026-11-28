@extends('layouts.app')

@section('title', 'Search Networks')

@section('content')
<div class="surface-card p-4">
    <h1 class="text-base font-bold uppercase text-zinc-950">Wireless Spectrum Scanner &amp; Target AP</h1>
    <p class="text-xs text-zinc-600">Tambahkan atau pilih Access Point target untuk dikunci pada konfigurasi aktif</p>
</div>

<!-- Form Tambah AP -->
<form method="POST" action="{{ route('search.store') }}" class="surface-card p-4 grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
    @csrf
    <div>
        <label class="block mono text-[11px] font-bold mb-1">SSID</label>
        <input type="text" name="ssid" placeholder="5G" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div>
        <label class="block mono text-[11px] font-bold mb-1">BSSID (MAC)</label>
        <input type="text" name="bssid" placeholder="A4:50:46:8C:19:2E" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div>
        <label class="block mono text-[11px] font-bold mb-1">CHANNEL</label>
        <input type="number" name="channel" value="6" min="1" max="14" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div>
        <label class="block mono text-[11px] font-bold mb-1">RSSI (dBm)</label>
        <input type="number" name="rssi" value="-45" min="-100" max="0" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div>
        <label class="block mono text-[11px] font-bold mb-1">SECURITY</label>
        <select name="security" class="w-full surface-well px-2.5 py-2 mono text-xs">
            <option value="WPA2-PSK">WPA2-PSK</option>
            <option value="WPA3-SAE">WPA3-SAE</option>
            <option value="OPEN">OPEN</option>
        </select>
    </div>
    <button type="submit" class="mono text-xs font-bold px-4 py-2 bg-[#18181B] text-white hover:bg-zinc-800">
        + ADD AP
    </button>
</form>

<!-- Tabel AP -->
<div class="surface-card overflow-x-auto">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-[#CFCFCF] border-b border-[#A3A3A3] mono text-[11px] uppercase">
                <th class="p-3">SSID</th>
                <th class="p-3">BSSID</th>
                <th class="p-3">CH</th>
                <th class="p-3">RSSI</th>
                <th class="p-3">SECURITY</th>
                <th class="p-3 text-right">ACTIONS</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#B5B5B5] mono text-xs">
            @forelse($networks as $net)
                <tr class="{{ $net->is_target ? 'bg-[#DFDFDF]' : '' }}">
                    <td class="p-3 font-bold">{{ $net->ssid }}</td>
                    <td class="p-3">{{ $net->bssid }}</td>
                    <td class="p-3">CH {{ $net->channel }}</td>
                    <td class="p-3">{{ $net->rssi }} dBm</td>
                    <td class="p-3">{{ $net->security }}</td>
                    <td class="p-3 text-right space-x-1">
                        <form action="{{ route('search.select', $net) }}" method="POST" class="inline">
                            @csrf @method('PATCH')
                            <button class="px-3 py-1 text-[11px] font-bold {{ $net->is_target ? 'bg-emerald-800 text-white' : 'bg-[#18181B] text-white' }}">
                                {{ $net->is_target ? 'SELECTED TARGET' : 'SELECT TARGET' }}
                            </button>
                        </form>
                        <form action="{{ route('search.destroy', $net) }}" method="POST" class="inline">
                            @csrf @method('DELETE')
                            <button class="px-2.5 py-1 bg-red-800 text-white text-[11px] font-bold">DEL</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-4 text-center text-zinc-600">Daftar Access Point masih kosong.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
