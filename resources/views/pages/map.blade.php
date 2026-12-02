@extends('layouts.app')

@section('title', 'Denah')

@section('content')
@php $admin = auth()->user()?->isAdmin(); @endphp
<div class="surface-card p-4">
    <h1 class="page-title">Denah lokasi node</h1>
    <p class="text-xs text-zinc-600 mt-1">Posisi tiap ESP32 di denah gedung. Warna penanda: hijau = normal, merah = offline / server DOWN / insiden terbuka, oranye berkedip = gerakan terdeteksi.
        @if($admin) Admin dapat menggeser penanda dengan drag; posisi tersimpan otomatis. @endif</p>
</div>

@if($admin)
<div class="surface-card p-4 flex flex-wrap items-end gap-3">
    <form method="POST" action="{{ route('map.upload') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
        @csrf
        <div>
            <label for="denah" class="label block mb-1">Gambar denah (PNG / JPG / WebP, maks 4 MB)</label>
            <input id="denah" type="file" name="denah" accept="image/png,image/jpeg,image/webp" required class="surface-well px-3 py-2 text-xs">
        </div>
        <button class="btn">Unggah</button>
    </form>
    @if($imageUrl)
    <form method="POST" action="{{ route('map.image.destroy') }}" onsubmit="return confirm('Hapus gambar denah?')">@csrf @method('DELETE')
        <button class="btn btn-danger">Hapus gambar</button></form>
    @endif
</div>
@endif

<div id="corr-banner" class="surface-card border-l-4 border-l-red-700 px-4 py-3 text-sm text-red-900" hidden></div>

<div class="surface-card p-4">
    <div id="plan" class="relative w-full surface-well overflow-hidden select-none" style="touch-action:none; {{ $imageUrl ? '' : 'aspect-ratio:16/9;' }}">
        @if($imageUrl)
            <img id="plan-img" src="{{ $imageUrl }}" alt="Denah gedung" class="block w-full h-auto pointer-events-none" draggable="false">
        @else
            <div class="absolute inset-0 flex items-center justify-center label !text-sm text-center p-4">Belum ada gambar denah. {{ $admin ? 'Unggah gambar di atas.' : 'Minta admin mengunggahnya.' }}</div>
        @endif
    </div>
    <div class="flex flex-wrap gap-4 mt-3 text-xs">
        <span><i class="inline-block w-3 h-3 rounded-full align-middle" style="background:#15803D"></i> Normal</span>
        <span><i class="inline-block w-3 h-3 rounded-full align-middle" style="background:#B91C1C"></i> Masalah</span>
        <span><i class="inline-block w-3 h-3 rounded-full align-middle" style="background:#C2410C"></i> Gerakan</span>
        <span><i class="inline-block w-3 h-3 rounded-full align-middle" style="background:#71717A"></i> Nonaktif</span>
    </div>
</div>

@if($admin)
<div class="surface-card p-4">
    <p class="label mb-2">Node belum ditempatkan di denah muncul di pojok kiri atas; geser ke posisi sebenarnya.</p>
</div>
@endif
@endsection

@push('scripts')
<style>
    .pin { position:absolute; transform:translate(-50%,-50%); display:flex; flex-direction:column; align-items:center; gap:2px; }
    .pin-dot { width:22px; height:22px; border-radius:9999px; border:3px solid #fff; box-shadow:0 1px 4px rgba(0,0,0,.5); }
    .pin-label { background:rgba(24,24,27,.88); color:#fff; font-size:11px; font-weight:600; padding:1px 6px; white-space:nowrap; }
    .pin-sub { font-size:10px; color:#fff; background:rgba(24,24,27,.7); padding:0 5px; white-space:nowrap; }
    .pin.admin { cursor:grab; } .pin.drag { cursor:grabbing; z-index:5; }
    @keyframes pinpulse { 0%,100%{ box-shadow:0 0 0 0 rgba(194,65,12,.7);} 50%{ box-shadow:0 0 0 10px rgba(194,65,12,0);} }
    .pin-dot.pulse { animation:pinpulse 1s infinite; }
    @media (prefers-reduced-motion: reduce) { .pin-dot.pulse { animation:none; } }
</style>
<script>
(function () {
    const ADMIN = @json((bool) $admin);
    const plan = document.getElementById('plan');
    const banner = document.getElementById('corr-banner');
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const POS_URL = id => @json(url('/nodes')) + '/' + id + '/position';
    const pins = {};
    let dragging = false;

    function color(n, corr) {
        if (!n.active) return '#71717A';
        if (!n.online || n.servers_down > 0 || n.open > 0 || corr) return '#B91C1C';
        if (n.motion) return '#C2410C';
        return '#15803D';
    }

    function ensurePin(n) {
        if (pins[n.id]) return pins[n.id];
        const el = document.createElement('div');
        el.className = 'pin' + (ADMIN ? ' admin' : '');
        const dot = document.createElement('div'); dot.className = 'pin-dot';
        const label = document.createElement('div'); label.className = 'pin-label'; label.textContent = n.name;
        const sub = document.createElement('div'); sub.className = 'pin-sub';
        el.append(dot, label, sub);
        plan.appendChild(el);
        if (ADMIN) attachDrag(el, n.id);
        return pins[n.id] = { el, dot, sub };
    }

    function attachDrag(el, id) {
        el.addEventListener('pointerdown', e => {
            dragging = true; el.classList.add('drag'); el.setPointerCapture(e.pointerId); e.preventDefault();
        });
        el.addEventListener('pointermove', e => {
            if (!dragging || !el.classList.contains('drag')) return;
            const r = plan.getBoundingClientRect();
            const x = Math.min(100, Math.max(0, (e.clientX - r.left) / r.width * 100));
            const y = Math.min(100, Math.max(0, (e.clientY - r.top) / r.height * 100));
            el.style.left = x + '%'; el.style.top = y + '%'; el.dataset.x = x; el.dataset.y = y;
        });
        el.addEventListener('pointerup', async () => {
            dragging = false; el.classList.remove('drag');
            if (el.dataset.x === undefined) return;
            try {
                await fetch(POS_URL(id), {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ x: Number(el.dataset.x), y: Number(el.dataset.y) }),
                });
            } catch (e) {}
        });
    }

    async function tick() {
        if (dragging) return;
        try {
            const r = await fetch(@json(url('/api/map/status')), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!r.ok) return;
            const d = await r.json();
            const corr = new Set(d.correlated_nodes || []);
            d.nodes.forEach(n => {
                const p = ensurePin(n);
                p.el.style.left = (n.x ?? 4) + '%';
                p.el.style.top = (n.y ?? 6) + '%';
                p.dot.style.background = color(n, corr.has(n.id));
                p.dot.classList.toggle('pulse', n.online && n.motion);
                p.sub.textContent = n.servers_total ? 'Server ' + n.servers_up + '/' + n.servers_total + ' UP' : (n.online ? 'Online' : 'Offline');
            });
            if (d.correlated_open > 0) {
                banner.hidden = false;
                banner.textContent = d.correlated_open + ' insiden terkorelasi terbuka — kejadian serupa di beberapa node sekaligus. Lihat menu Incidents.';
            } else banner.hidden = true;
        } catch (e) {}
    }
    tick(); setInterval(tick, 2000);
})();
</script>
@endpush
