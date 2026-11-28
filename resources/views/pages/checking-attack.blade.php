@extends('layouts.app')

@section('title', 'Checking Attack (WIDS)')

@section('content')
<div class="surface-card p-4 flex flex-wrap items-center justify-between gap-3 border-l-4 border-l-zinc-900">
    <div>
        <h1 class="text-base font-bold uppercase text-zinc-950">Multi-Vector Wireless Intrusion Detection (WIDS)</h1>
        <p class="text-xs text-zinc-600">Inspeksi Frame 802.11 (Deauth 0xC0, Beacon 0x80, Probe Recon 0x40) &amp; Deteksi Evil Twin AP</p>
    </div>
    <span class="mono text-xs font-bold px-3 py-1 bg-[#18181B] text-white">
        LIMIT: {{ $config->dos_limit ?? 15 }} PKT/S
    </span>
</div>

<!-- 4 Kartu Deteksi Real-Time -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="surface-card p-4">
        <span class="mono text-[11px] text-zinc-600 uppercase">DEAUTH / DISASSOC</span>
        <div id="live-deauth" class="mono text-2xl font-bold mt-1">{{ $latestWave->deauth_pps ?? 0 }} <span class="text-xs font-normal">pkt/s</span></div>
        <p class="mono text-[10px] text-zinc-600 mt-1">Frame 0xC0 / 0xA0</p>
    </div>
    <div class="surface-card p-4">
        <span class="mono text-[11px] text-zinc-600 uppercase">BEACON FLOOD</span>
        <div id="live-beacon" class="mono text-2xl font-bold mt-1">{{ $latestWave->beacon_pps ?? 0 }} <span class="text-xs font-normal">pkt/s</span></div>
        <p class="mono text-[10px] text-zinc-600 mt-1">Frame 0x80 Broadcast</p>
    </div>
    <div class="surface-card p-4">
        <span class="mono text-[11px] text-zinc-600 uppercase">PROBE RECON SCAN</span>
        <div id="live-probe" class="mono text-2xl font-bold mt-1">{{ $latestWave->probe_pps ?? 0 }} <span class="text-xs font-normal">pkt/s</span></div>
        <p class="mono text-[10px] text-zinc-600 mt-1">Frame 0x40 Discovery</p>
    </div>
    <div class="surface-card p-4">
        <span class="mono text-[11px] text-zinc-600 uppercase">EVIL TWIN / ROGUE AP</span>
        <div id="live-rogue" class="mono text-2xl font-bold {{ ($latestWave->rogue_ap_count ?? 0) > 0 ? 'text-red-800' : 'text-emerald-800' }} mt-1">
            {{ ($latestWave->rogue_ap_count ?? 0) > 0 ? 'DETECTED' : 'CLEAN' }}
        </div>
        <p id="live-rogue-mac" class="mono text-[10px] text-zinc-600 mt-1">{{ $latestWave->rogue_bssid ?? 'No Spoofed BSSID' }}</p>
    </div>
</div>

<!-- Form Catat / Simulasi Insiden -->
<form method="POST" action="{{ route('attack.store') }}" class="surface-card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
    @csrf
    <div>
        <label class="block mono text-[11px] font-bold mb-1">ATTACK VECTOR</label>
        <select name="category" class="w-full surface-well px-2.5 py-2 mono text-xs">
            <option value="DEAUTH_FLOOD">DEAUTH_FLOOD (0xC0)</option>
            <option value="BEACON_FLOOD">BEACON_FLOOD (0x80)</option>
            <option value="EVIL_TWIN_AP">EVIL_TWIN_AP (SPOOF SSID)</option>
            <option value="PROBE_FLOOD">PROBE_FLOOD (0x40)</option>
        </select>
    </div>
    <div>
        <label class="block mono text-[11px] font-bold mb-1">SOURCE / ROGUE MAC</label>
        <input type="text" name="source_mac" placeholder="DE:AD:BE:EF:00:01" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div>
        <label class="block mono text-[11px] font-bold mb-1">RATE / COUNT</label>
        <input type="number" name="pkt_rate" value="45" min="1" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <button type="submit" class="mono text-xs font-bold px-4 py-2 bg-[#18181B] text-white">
        LOG INCIDENT
    </button>
</form>

<!-- Tabel Insiden WIDS -->
<div class="surface-card overflow-x-auto">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-[#CFCFCF] border-b border-[#A3A3A3] mono text-[11px] uppercase">
                <th class="p-3">TIME</th>
                <th class="p-3">VECTOR</th>
                <th class="p-3">SOURCE MAC</th>
                <th class="p-3">METRIC</th>
                <th class="p-3">STATUS</th>
                <th class="p-3 text-right">ACTION</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#B5B5B5] mono text-xs">
            @forelse($attacks as $atk)
                <tr>
                    <td class="p-3">{{ $atk->created_at->format('H:i:s') }}</td>
                    <td class="p-3 font-bold text-red-900">{{ $atk->category }}</td>
                    <td class="p-3">{{ $atk->source_mac ?? 'UNKNOWN' }}</td>
                    <td class="p-3">{{ $atk->metric_value }}</td>
                    <td class="p-3">
                        <span class="px-2 py-0.5 text-[10px] font-bold {{ $atk->status === 'OPEN' ? 'bg-red-800 text-white' : 'bg-emerald-800 text-white' }}">
                            {{ $atk->status }}
                        </span>
                    </td>
                    <td class="p-3 text-right">
                        @if($atk->status === 'OPEN')
                            <form action="{{ route('attack.resolve', $atk) }}" method="POST" class="inline">
                                @csrf @method('PATCH')
                                <button class="px-2.5 py-1 bg-[#18181B] text-white text-[11px] font-bold">RESOLVE</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-4 text-center text-zinc-600">Tidak ada ancaman WIDS yang tercatat.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
async function pollWidsLive() {
    try {
        const res = await fetch('/api/wifi-sensing/stream');
        const json = await res.json();
        if (!json.online || !json.latest) return;

        const d = json.latest;
        document.getElementById('live-deauth').innerHTML = `${d.deauth_pps} <span class="text-xs font-normal">pkt/s</span>`;
        document.getElementById('live-beacon').innerHTML = `${d.beacon_pps} <span class="text-xs font-normal">pkt/s</span>`;
        document.getElementById('live-probe').innerHTML  = `${d.probe_pps} <span class="text-xs font-normal">pkt/s</span>`;

        const rogueEl = document.getElementById('live-rogue');
        if (d.rogue_ap_count > 0) {
            rogueEl.textContent = 'DETECTED';
            rogueEl.className = 'mono text-2xl font-bold text-red-800 mt-1';
            document.getElementById('live-rogue-mac').textContent = d.rogue_bssid || 'Spoofed SSID';
        } else {
            rogueEl.textContent = 'CLEAN';
            rogueEl.className = 'mono text-2xl font-bold text-emerald-800 mt-1';
            document.getElementById('live-rogue-mac').textContent = 'No Spoofed BSSID';
        }
    } catch (e) {}
}
setInterval(pollWidsLive, 600);
</script>
@endpush
