<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stiker QR Aset {{ $asset->code }} — {{ $asset->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .sticker-card {
                box-shadow: none !important;
                border: 2px solid #0f172a !important;
                margin: 0 auto !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 font-sans antialiased flex flex-col items-center justify-center p-4 sm:p-8">
    @php
        $resolvedQrUrl = $qrUrl ?? route('assets.show', $asset);
    @endphp

    {{-- Toolbar Cetak (sembunyi saat print) --}}
    <div class="no-print w-full max-w-md mb-5 flex items-center justify-between gap-3">
        <a
            href="{{ route('assets.show', $asset) }}"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-2xs hover:bg-slate-50"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali</span>
        </a>
        <button
            type="button"
            onclick="window.print()"
            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 cursor-pointer"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
            </svg>
            <span>Cetak Stiker</span>
        </button>
    </div>

    {{-- Stiker QR Code Print-Ready --}}
    <div
        class="sticker-card w-full max-w-md rounded-2xl border-2 border-slate-900 bg-white p-6 sm:p-8 shadow-lg text-center"
        x-data="qrCodeSvg(@js($resolvedQrUrl), 260)"
    >
        <div class="border-b border-slate-200 pb-4 mb-5">
            <p class="text-[11px] font-bold uppercase tracking-widest text-slate-500">General Affair • Inventaris Aset</p>
            <p class="mt-1 font-mono text-2xl font-extrabold tracking-tight text-slate-900">{{ $asset->code }}</p>
        </div>

        <div class="mx-auto inline-flex items-center justify-center p-3 rounded-xl border border-slate-200 bg-white">
            <div
                x-show="svgHtml"
                x-html="svgHtml"
                class="w-60 h-60 sm:w-64 sm:h-64 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full"
                aria-label="QR Code Stiker {{ $asset->code }}"
            ></div>
            <div x-show="!svgHtml && !error" class="w-60 h-60 flex items-center justify-center text-xs text-slate-400">
                Membuat QR Code...
            </div>
            <div x-show="error" x-cloak class="w-60 h-60 flex items-center justify-center text-xs text-rose-500">
                Gagal merender QR Code.
            </div>
        </div>

        <div class="mt-5 pt-4 border-t border-slate-200 space-y-1">
            <h1 class="text-lg font-bold text-slate-900 leading-snug">{{ $asset->name }}</h1>
            @if ($asset->location)
                <p class="text-sm font-medium text-slate-600">
                    Lokasi: <span class="text-slate-900">{{ $asset->location->name }}</span>
                </p>
            @endif
            @if ($asset->category)
                <p class="text-xs text-slate-500">Kategori: {{ $asset->category }}</p>
            @endif
        </div>
    </div>
</body>
</html>
