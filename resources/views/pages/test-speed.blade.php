@extends('layouts.app')

@section('title', 'Test Speed & Link Quality')

@section('content')
<div class="surface-card p-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-base font-bold uppercase text-zinc-950">Network Speed &amp; Link Quality Diagnostics</h1>
        <p class="text-xs text-zinc-600">Pengujian dua segmen: Jalur Nirkabel ESP32 ↔ Gateway &amp; Throughput Internet Server</p>
    </div>
    <button onclick="runFullSpeedTest()" id="btn-bench" class="mono text-xs font-bold px-4 py-2 bg-[#18181B] text-white hover:bg-zinc-800">
        RUN FULL SPEED TEST
    </button>
</div>

<!-- Segmen 1: Real-time ESP32 Wireless Link -->
<div class="space-y-2">
    <h2 class="mono text-xs font-bold uppercase text-zinc-700">Segment A — ESP32 Wireless Link (Live Telemetry)</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="surface-card p-4">
            <span class="mono text-[11px] text-zinc-600 uppercase">GATEWAY PING RTT</span>
            <div id="esp-rtt" class="mono text-2xl font-bold text-zinc-950 mt-1">{{ number_format($latestWave->gateway_rtt ?? 0, 1) }} ms</div>
            <p class="mono text-[11px] text-zinc-600 mt-1">ICMP Echo ESP32 ↔ Router</p>
        </div>
        <div class="surface-card p-4">
            <span class="mono text-[11px] text-zinc-600 uppercase">PACKET LOSS</span>
            <div id="esp-loss" class="mono text-2xl font-bold {{ ($latestWave->packet_loss ?? 0) > 10 ? 'text-red-800' : 'text-emerald-800' }} mt-1">
                {{ number_format($latestWave->packet_loss ?? 0, 1) }}%
            </div>
            <p class="mono text-[11px] text-zinc-600 mt-1">Rasio paket ICMP hilang</p>
        </div>
        <div class="surface-card p-4">
            <span class="mono text-[11px] text-zinc-600 uppercase">TELEMETRY UPLOAD RATE</span>
            <div id="esp-ul" class="mono text-2xl font-bold text-zinc-950 mt-1">{{ number_format($latestWave->upload_kbps ?? 0, 1) }} Kbps</div>
            <p class="mono text-[11px] text-zinc-600 mt-1">HTTP POST ESP32 → Laravel</p>
        </div>
    </div>
</div>

<!-- Segmen 2: Server WAN Speed Test -->
<div class="space-y-2">
    <h2 class="mono text-xs font-bold uppercase text-zinc-700">Segment B — Server WAN &amp; DNS Benchmark</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="surface-card p-4">
            <span class="mono text-[11px] text-zinc-600 uppercase">WAN DOWNLOAD SPEED</span>
            <div id="wan-dl" class="mono text-2xl font-bold text-zinc-950 mt-1">-- Mbps</div>
            <p class="mono text-[11px] text-zinc-600 mt-1">Throughput unduh 2MB probe</p>
        </div>
        <div class="surface-card p-4">
            <span class="mono text-[11px] text-zinc-600 uppercase">DNS RESOLUTION</span>
            <div id="wan-dns" class="mono text-2xl font-bold text-zinc-950 mt-1">-- ms</div>
            <p class="mono text-[11px] text-zinc-600 mt-1">Lookup resolver domain eksternal</p>
        </div>
        <div class="surface-card p-4">
            <span class="mono text-[11px] text-zinc-600 uppercase">WAN STATUS</span>
            <div id="wan-status" class="mono text-xl font-bold text-zinc-800 mt-1">IDLE</div>
            <p class="mono text-[11px] text-zinc-600 mt-1">Klik tombol di atas untuk uji</p>
        </div>
    </div>
</div>

<!-- Riwayat Uji Kecepatan -->
<div class="surface-card overflow-x-auto">
    <div class="px-4 py-3 border-b border-[#A3A3A3] mono text-xs font-bold uppercase">Speed Test Audit History</div>
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-[#CFCFCF] border-b border-[#A3A3A3] mono text-[11px] uppercase">
                <th class="p-3">TIMESTAMP</th>
                <th class="p-3">PRIMARY METRICS</th>
                <th class="p-3">DETAILS</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#B5B5B5] mono text-xs">
            @forelse($history as $row)
                <tr>
                    <td class="p-3 whitespace-nowrap">{{ $row->created_at->format('Y-m-d H:i:s') }}</td>
                    <td class="p-3 font-bold">{{ $row->metric_value }}</td>
                    <td class="p-3">{{ $row->details }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="p-4 text-center text-zinc-600">Belum ada riwayat pengujian kecepatan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
async function pollLiveEspLink() {
    try {
        const res = await fetch('/api/wifi-sensing/stream');
        const json = await res.json();
        if (json.online && json.latest) {
            document.getElementById('esp-rtt').textContent = `${Number(json.latest.gateway_rtt).toFixed(1)} ms`;
            document.getElementById('esp-loss').textContent = `${Number(json.latest.packet_loss).toFixed(1)}%`;
            document.getElementById('esp-ul').textContent = `${Number(json.latest.upload_kbps).toFixed(1)} Kbps`;
        }
    } catch (e) {}
}
setInterval(pollLiveEspLink, 1000);

async function runFullSpeedTest() {
    const btn = document.getElementById('btn-bench');
    btn.disabled = true;
    btn.textContent = 'RUNNING PROBE...';
    document.getElementById('wan-status').textContent = 'TESTING...';

    try {
        const res = await fetch('{{ route("speed.wan") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        const data = await res.json();

        document.getElementById('wan-dl').textContent = `${data.download_mbps} Mbps`;
        document.getElementById('wan-dns').textContent = `${data.dns_ms} ms`;
        document.getElementById('wan-status').textContent = data.wan_status;
        setTimeout(() => location.reload(), 900);
    } catch (err) {
        document.getElementById('wan-status').textContent = 'ERROR';
        btn.disabled = false;
        btn.textContent = 'RUN FULL SPEED TEST';
    }
}
</script>
@endpush
