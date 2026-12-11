
@extends('layouts.app')

@section('title', 'QR Generator')

@section('content')
<div class="ax-card p-4 space-y-4">
    <div>
        <h1 class="page-title">QR Code Generator</h1>
        <p class="text-xs text-[#9ca3af] mt-1">
            Masukkan URL atau teks untuk menghasilkan QR Code.
        </p>
    </div>

    <form method="GET" action="{{ route('qr.generator') }}" class="space-y-3">
        <div>
            <label class="label block mb-1" for="qr-content">
                URL atau teks
            </label>
            <input
                id="qr-content"
                type="text"
                name="content"
                value="{{ request('content') }}"
                placeholder="https://example.com"
                required
                class="w-full ax-card-2 px-3 py-2 text-xs"
            >
        </div>

        <button type="submit" class="ax-btn">
            Generate QR Code
        </button>
    </form>

    @if(request('content'))
        <div class="ax-card-2 p-4 text-center space-y-3">
            <p class="text-sm font-semibold text-white">Hasil QR Code</p>

            <div id="qr-result" class="flex justify-center"></div>

            <p class="text-xs text-[#9ca3af] break-all">
                {{ request('content') }}
            </p>

            <button
                type="button"
                class="ax-btn ax-btn-ghost"
                onclick="downloadQR()"
            >
                Download PNG
            </button>
        </div>
    @endif
</div>

@if(request('content'))
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    const qrContent = @json(request('content'));

    const qr = new QRCode(document.getElementById('qr-result'), {
        text: qrContent,
        width: 220,
        height: 220,
        correctLevel: QRCode.CorrectLevel.H
    });

    function downloadQR() {
        const container = document.getElementById('qr-result');
        const image = container.querySelector('img');
        const canvas = container.querySelector('canvas');

        const link = document.createElement('a');
        link.download = 'qrcode.png';
        link.href = image?.src || canvas?.toDataURL('image/png');
        link.click();
    }
</script>
@endif
@endsection
