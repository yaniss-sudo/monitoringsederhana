@extends('layouts.app')

@section('title', 'Nodes')

@section('content')
<div class="ax-card p-4">
    <h1 class="page-title">Nodes &amp; Telegram</h1>
    <p class="text-xs text-[#9ca3af] mt-1">Satu node = satu perangkat di satu jaringan atau lokasi. Tiap node punya token sendiri untuk mengirim data ke server ini.</p>
</div>

@if(session('success'))
    <div class="ax-card p-3 text-sm text-green-400">
        {{ session('success') }}
    </div>
@endif

@if(session('new_token'))
    <div class="ax-card border-l-4 border-l-amber-600 p-4 space-y-2">
        <p class="text-sm font-semibold text-white">Token untuk node “{{ session('new_token')['name'] }}”</p>
        <p class="text-xs text-[#9ca3af]">Salin sekarang dan tempel ke firmware (<span class="mono">NODE_TOKEN</span>). Token tidak disimpan dan tidak akan ditampilkan lagi.</p>
        <div class="flex flex-wrap items-center gap-2">
            <code id="new-token" class="ax-card-2 mono text-xs px-3 py-2 break-all">{{ session('new_token')['token'] }}</code>
            <button type="button" class="ax-btn ax-btn-ghost" onclick="navigator.clipboard.writeText(document.getElementById('new-token').textContent.trim()); this.textContent='Tersalin';">Salin</button>
        </div>
    </div>
@endif

@php
    $tgMin  = strtoupper((string) config('wids.telegram.min_severity', 'WARNING'));
    $tgText = ['INFO' => 'Info', 'WARNING' => 'Peringatan', 'CRITICAL' => 'Kritis'];
@endphp

<div class="ax-card p-4 space-y-3">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-white">
                Notifikasi Telegram
                <span class="ax-badge {{ $telegramReady ? 'ax-badge-ok' : 'ax-badge-mute' }}">
                    {{ $telegramReady ? 'Aktif' : 'Belum diatur' }}
                </span>
            </p>
            <p class="text-xs text-[#9ca3af] mt-1">
                Isi <span class="mono">TELEGRAM_BOT_TOKEN</span> dan
                <span class="mono">TELEGRAM_CHAT_ID</span> di file
                <span class="mono">.env</span>, lalu jalankan
                <span class="mono">php artisan config:clear</span>.
                Tingkat minimum notifikasi:
                <strong>{{ $tgText[$tgMin] ?? $tgMin }}</strong>.
            </p>
        </div>

        @if($telegramReady)
            <form method="POST" action="{{ route('telegram.test') }}">
                @csrf
                <button class="ax-btn ax-btn-ghost">Kirim pesan tes</button>
            </form>
        @endif
    </div>

    <div class="ax-card-2 p-3 text-xs text-[#9ca3af] leading-relaxed">
        <p class="font-semibold text-white mb-1">Notifikasi otomatis</p>
        <ul class="list-disc pl-4 space-y-0.5">
            <li>Serangan WiFi dan insiden kontrol akses bertingkat Peringatan / Kritis.</li>
            <li>Server target DOWN dan pulih.</li>
            <li>Node offline dan online kembali.</li>
            <li>Insiden terkorelasi di dua node atau lebih.</li>
        </ul>
        <p class="mt-1.5">Hasil speed test tidak dikirim.</p>
    </div>
</div>

{{-- Kirim pesan manual Telegram --}}
<div class="ax-card p-4 space-y-3">
    <div>
        <h2 class="text-sm font-semibold text-white">Kirim Pesan Telegram</h2>
        <p class="text-xs text-[#9ca3af] mt-1">
            Tulis pesan manual untuk pemberitahuan penting ke Admin IT.
        </p>
    </div>

    @if($telegramReady)
        <form method="POST" action="{{ route('telegram.message') }}" class="space-y-3">
            @csrf

            <div>
                <label for="telegram-message" class="label block mb-1">Isi pesan</label>
                <textarea
                    id="telegram-message"
                    name="message"
                    rows="5"
                    maxlength="3500"
                    required
                    placeholder="Tulis pesan yang ingin dikirim ke Telegram..."
                    class="w-full ax-card-2 px-3 py-2 text-xs resize-y"
                >{{ old('message') }}</textarea>

                <div class="flex justify-between gap-2 mt-1">
                    @error('message')
                        <span class="text-xs text-red-400">{{ $message }}</span>
                    @else
                        <span class="text-xs text-[#9ca3af]">Maksimal 3500 karakter.</span>
                    @enderror

                    <span id="telegram-count" class="text-xs text-[#9ca3af]">0/3500</span>
                </div>
            </div>

            @error('telegram')
                <p class="text-xs text-red-400">{{ $message }}</p>
            @enderror

            <button type="submit" class="ax-btn">
                Kirim ke Telegram
            </button>
        </form>
    @else
        <p class="text-xs text-amber-400">
            Konfigurasi Telegram belum aktif. Isi token bot dan chat ID terlebih dahulu.
        </p>
    @endif
</div>

<form method="POST" action="{{ route('nodes.store') }}" class="ax-card p-4 grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
    @csrf
    <div>
        <label for="n-name" class="label block mb-1">Nama node</label>
        <input id="n-name" type="text" name="name" maxlength="100" required placeholder="Node Lab Jaringan" class="w-full ax-card-2 px-3 py-2 text-xs">
    </div>
    <div>
        <label for="n-loc" class="label block mb-1">Lokasi (opsional)</label>
        <input id="n-loc" type="text" name="location" maxlength="150" placeholder="Lab Jaringan Komputer" class="w-full ax-card-2 px-3 py-2 text-xs">
    </div>
    <button type="submit" class="ax-btn">Tambah node</button>
</form>

<div class="ax-card overflow-x-auto">
    <table class="ax-table w-full text-xs">
        <thead>
            <tr>
                <th>Node</th>
                <th>Status</th>
                <th>Data terakhir</th>
                <th>IP terakhir</th>
                <th>Insiden terbuka</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($nodes as $n)
            <tr>
                <td>
                    <div class="font-semibold text-white">{{ $n->name }}</div>
                    <div class="ax-label">{{ $n->location ?: 'Lokasi belum diisi' }}</div>
                </td>
                <td>
                    <span class="ax-badge {{ !$n->is_active ? 'ax-badge-mute' : ($n->isOnline() ? 'ax-badge-ok' : 'ax-badge-crit') }}">
                        {{ !$n->is_active ? 'Nonaktif' : ($n->isOnline() ? 'Online' : 'Offline') }}
                    </span>
                </td>
                <td class="mono">{{ $n->last_seen_at?->format('d M H:i:s') ?? 'Belum pernah' }}</td>
                <td class="mono">{{ $n->last_ip ?? '-' }}</td>
                <td class="mono">{{ $n->open_incidents }}</td>
                <td>
                    <div class="flex flex-wrap gap-1.5">
                        <form method="POST" action="{{ route('nodes.rotate', $n) }}" onsubmit="return confirm('Ganti token? Perangkat yang memakai token lama akan ditolak sampai firmware diperbarui.')">
                            @csrf
                            <button type="submit" class="ax-btn ax-btn-ghost">Ganti token</button>
                        </form>

                        <form method="POST" action="{{ route('nodes.toggle', $n) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="ax-btn ax-btn-ghost">
                                {{ $n->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('nodes.destroy', $n) }}" onsubmit="return confirm('Hapus node ini beserta SELURUH datanya?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ax-btn ax-btn-danger">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="label !text-sm p-4">
                    Belum ada node. Tambahkan node pertama di atas.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const textarea = document.getElementById('telegram-message');
    const counter = document.getElementById('telegram-count');

    if (!textarea || !counter) return;

    function updateCounter() {
        counter.textContent = textarea.value.length + '/3500';
    }

    textarea.addEventListener('input', updateCounter);
    updateCounter();
});
</script>
@endsection

