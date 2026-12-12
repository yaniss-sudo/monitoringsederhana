@extends('layouts.app')

@section('title', 'Denah')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/oversee-map.css') }}">
@endpush

@section('content')
@php $admin = auth()->user()?->isAdmin(); @endphp

<div id="map-root"
     data-admin="{{ $admin ? '1' : '0' }}"
     data-pos-base-url="{{ url('/nodes') }}"
     data-status-url="{{ url('/api/map/status') }}"
     class="space-y-4">

    <div class="ax-card p-4">
        <h1 class="page-title">Denah lokasi node</h1>
        <p class="text-xs text-[#9ca3af] mt-1">
            Posisi tiap node di denah gedung. Warna penanda: hijau = normal, merah = offline / server DOWN / insiden terbuka, merah berkedip = node ikut insiden terkorelasi yang masih terbuka, abu = nonaktif.
            @if($admin) Admin dapat menggeser penanda dengan drag; posisi tersimpan otomatis. @endif
        </p>
    </div>

    @if($admin)
    <div class="ax-card p-4 flex flex-wrap items-end gap-3">
        <form method="POST" action="{{ route('map.upload') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="denah" class="label block mb-1">Gambar denah (PNG / JPG / WebP, maks 4 MB)</label>
                <input id="denah" type="file" name="denah" accept="image/png,image/jpeg,image/webp" required class="ax-card-2 px-3 py-2 text-xs">
            </div>
            <button class="ax-btn">Unggah</button>
        </form>
        @if($imageUrl)
        <form method="POST" action="{{ route('map.image.destroy') }}" onsubmit="return confirm('Hapus gambar denah?')">
            @csrf
            @method('DELETE')
            <button class="ax-btn ax-btn-danger">Hapus gambar</button>
        </form>
        @endif
    </div>
    @endif

    <div id="corr-banner" class="ax-card border-l-4 border-l-red-700 px-4 py-3 text-sm text-red-400" hidden></div>

    <div class="ax-card p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-[#1f1f2e]">
            <div>
                <h2 class="text-sm font-semibold text-white">Peta Gedung &amp; Visualisasi 3D</h2>
                <p class="label mt-0.5">Geser pin di panel 2D untuk mengatur koordinat; panel 3D otomatis menyinkronkan posisi secara langsung.</p>
            </div>
            <div class="flex items-center gap-1.5" role="group" aria-label="Mode tampilan denah">
                <button type="button" data-map-view="split" class="ax-map3d-btn is-active">Split 2D + 3D</button>
                <button type="button" data-map-view="3d" class="ax-map3d-btn">3D Saja</button>
                <button type="button" data-map-view="2d" class="ax-map3d-btn">2D Saja</button>
            </div>
        </div>

        <div id="map-views-grid" class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
            <!-- Panel Denah 3D -->
            <div id="map-col-3d">
                <div class="text-xs font-semibold text-[#9ca3af] mb-2">Tampilan Denah 3D</div>
                <div id="map-3d-stage" class="ax-map3d-stage" data-image-url="{{ $imageUrl ?? '' }}">
                    <div class="ax-map3d-controls">
                        <button type="button" id="map3d-btn-top" class="ax-map3d-btn">Tampak Atas</button>
                        <button type="button" id="map3d-btn-reset" class="ax-map3d-btn">Reset Sudut</button>
                    </div>
                    <div id="map3d-hud" class="ax-map3d-hud is-hidden" aria-live="polite">
                        <div class="flex items-center justify-between gap-3">
                            <span id="map3d-hud-name" class="text-xs font-bold text-white">–</span>
                            <span id="map3d-hud-status" class="text-[11px] font-bold">–</span>
                        </div>
                        <div id="map3d-hud-meta" class="mono text-[11px] text-muted mt-1">–</div>
                    </div>
                </div>
            </div>

            <!-- Panel Denah 2D (Editor Drag Pin) -->
            <div id="map-col-2d">
                <div class="text-xs font-semibold text-[#9ca3af] mb-2">Editor Posisi 2D {{ $admin ? '(Drag Pin)' : '' }}</div>
                <div id="plan" class="ax-plan-stage relative w-full ax-card-2 overflow-hidden select-none {{ $imageUrl ? '' : 'is-empty' }}">
                    @if($imageUrl)
                        <img id="plan-img" src="{{ $imageUrl }}" alt="Denah gedung" class="block w-full h-auto pointer-events-none" draggable="false">
                    @else
                        <div class="absolute inset-0 flex items-center justify-center ax-label !text-sm text-center p-4">Belum ada gambar denah. {{ $admin ? 'Unggah gambar di atas.' : 'Minta admin mengunggahnya.' }}</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-4 mt-3 text-xs">
            <span><i class="ax-legend-dot ax-legend-ok"></i> Normal</span>
            <span><i class="ax-legend-dot ax-legend-crit"></i> Masalah (offline / server DOWN / insiden)</span>
            <span><i class="ax-legend-dot ax-legend-mute"></i> Nonaktif</span>
        </div>
    </div>

    @if($admin)
    <div class="ax-card p-4">
        <p class="label mb-0">Node belum ditempatkan di denah muncul di pojok kiri atas; geser ke posisi sebenarnya.</p>
    </div>
    @endif
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/oversee-map.js') }}" defer></script>
    <script type="module" src="{{ asset('js/oversee-map-3d.js') }}"></script>
@endpush
