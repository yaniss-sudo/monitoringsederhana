@extends('layouts.app')

@section('title', 'Test Speed')

@section('content')
<div class="ax-card p-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Test speed &amp; kualitas link</h1>
        <p class="text-xs text-[#9ca3af] mt-0.5">Dua segmen: jalur nirkabel perangkat ↔ gateway (langsung dari node) dan throughput internet dari server. Hasil uji tersimpan di Logs; bila lambat atau loss tinggi, ditandai Peringatan.</p>
    </div>
    <button onclick="runFullSpeedTest()" id="ax-btn-bench" class="ax-btn">Jalankan uji kecepatan</button>
</div>

<div class="space-y-2">
    <h2 class="text-sm font-bold text-white">Segmen A — link nirkabel perangkat <span id="link-state" class="ml-1"></span></h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="ax-card p-4">
            <span class="ax-label">RTT gateway</span>
            <div id="esp-rtt" class="mono text-2xl font-bold text-white mt-1">{{ number_format((float) ($latestWave->gateway_rtt ?? 0), 1) }} ms</div>
            <p class="label mt-1">ICMP echo node ↔ router</p>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Packet loss</span>
            <div id="esp-loss" class="mono text-2xl font-bold {{ (float) ($latestWave->packet_loss ?? 0) > 10 ? 'text-red-400' : 'text-emerald-400' }} mt-1">
                {{ number_format((float) ($latestWave->packet_loss ?? 0), 1) }}%
            </div>
            <p class="label mt-1">Rasio paket ICMP hilang</p>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Upload telemetri</span>
            <div id="esp-ul" class="mono text-2xl font-bold text-white mt-1">{{ number_format((float) ($latestWave->upload_kbps ?? 0), 1) }} Kbps</div>
            <p class="label mt-1">HTTP POST node → Laravel</p>
        </div>
    </div>
</div>

<div class="space-y-2">
    <h2 class="text-sm font-bold text-white">Segmen B — WAN &amp; DNS server</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="ax-card p-4">
            <span class="ax-label">Kecepatan unduh WAN</span>
            <div id="wan-dl" class="mono text-2xl font-bold text-white mt-1">-- Mbps</div>
            <p class="label mt-1">Unduh payload uji 2 MB</p>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Resolusi DNS</span>
            <div id="wan-dns" class="mono text-2xl font-bold text-white mt-1">-- ms</div>
            <p class="label mt-1">Lookup domain eksternal</p>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Status WAN</span>
            <div id="wan-status" class="mono text-xl font-bold text-white mt-1">IDLE</div>
            <p class="label mt-1">Klik tombol di atas untuk menguji</p>
        </div>
    </div>
</div>

<div class="ax-card overflow-x-auto">
    <div class="px-4 py-3 border-b border-[#1f1f2e] text-sm font-bold text-white">Riwayat uji kecepatan</div>
    <table class="ax-table w-full text-xs">
        <thead>
            <tr><th>Waktu</th><th>Metrik utama</th><th>Detail</th></tr>
        </thead>
        <tbody>
            @forelse($history as $row)
                <tr>
                    <td class="mono whitespace-nowrap">{{ $row->created_at->format('d M Y H:i:s') }}</td>
                    <td class="mono font-semibold">{{ $row->metric_value }}</td>
                    <td class="mono">{{ $row->details }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="!py-8 text-center text-[#9ca3af]">Belum ada riwayat pengujian kecepatan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
const lossEl = document.getElementById('esp-loss');
const linkState = document.getElementById('link-state');
function setLinkState(text, cls) {
    const el = document.createElement('span');
    el.className = 'ax-badge ' + cls;
    el.textContent = text;
    linkState.replaceChildren(el);
}

async function pollLiveEspLink() {
    try {
        const res = await fetch('/api/wifi-sensing/stream');
        const json = await res.json();
        if (!json.online || !json.latest) { setLinkState('Node offline', 'ax-badge-crit'); return; }
        setLinkState('Live', 'ax-badge-ok');
        const loss = Number(json.latest.packet_loss) || 0;
        document.getElementById('esp-rtt').textContent = `${(Number(json.latest.gateway_rtt) || 0).toFixed(1)} ms`;
        lossEl.textContent = `${loss.toFixed(1)}%`;
        lossEl.className = 'mono text-2xl font-bold mt-1 ' + (loss > 10 ? 'text-red-400' : 'text-emerald-400');
        document.getElementById('esp-ul').textContent = `${(Number(json.latest.upload_kbps) || 0).toFixed(1)} Kbps`;
    } catch (e) {}
}
pollLiveEspLink();
setInterval(pollLiveEspLink, 1000);

async function runFullSpeedTest() {
    const btn = document.getElementById('ax-btn-bench');
    btn.disabled = true;
    btn.textContent = 'Menguji…';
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
        btn.textContent = 'Jalankan uji kecepatan';
    }
}
</script>
@endpush
