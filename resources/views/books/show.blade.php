@extends('layouts.app')

@section('title', $book->title)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb / Back button -->
    <div class="flex items-center justify-between">
        <a href="{{ route('books.index') }}" 
           class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-slate-900 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Kembali ke Daftar Buku
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('books.edit', $book) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit Buku
            </a>
        </div>
    </div>

    <!-- Main Detail Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
        <div class="flex flex-col md:flex-row gap-6 sm:gap-8 items-start">
            <!-- Book Cover -->
            <div class="w-full md:w-56 flex-shrink-0 flex justify-center">
                <div class="w-44 sm:w-52 h-64 sm:h-72 rounded-2xl overflow-hidden bg-slate-100 border border-slate-200 shadow-sm">
                    @if ($book->cover_image)
                        <img src="{{ $book->cover_image_url }}" alt="{{ $book->title }}"
                             class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-300 p-4 text-center">
                            <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span class="text-xs font-semibold mt-2 text-slate-400">Tidak Ada Cover</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Book Meta & Info -->
            <div class="flex-1 w-full space-y-4">
                <div>
                    <div class="flex items-center gap-2 flex-wrap mb-2">
                        <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                            {{ $book->category->name ?? 'Umum' }}
                        </span>
                        @if($book->year_published)
                        <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                            Tahun {{ $book->year_published }}
                        </span>
                        @endif
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight leading-snug">
                        {{ $book->title }}
                    </h1>
                    <p class="text-sm font-medium text-slate-500 mt-1">
                        Penulis: <span class="text-slate-800 font-semibold">{{ $book->author }}</span>
                    </p>
                </div>

                <!-- Info Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 p-4 rounded-2xl bg-slate-50/70 border border-slate-100 text-xs">
                    <div>
                        <span class="text-slate-400 block font-medium uppercase tracking-wider text-[10px]">No. Panggil</span>
                        <span class="font-semibold text-slate-800 text-sm mt-0.5 block">{{ $book->call_number ?: '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block font-medium uppercase tracking-wider text-[10px]">ISBN</span>
                        <span class="font-mono font-semibold text-slate-800 text-sm mt-0.5 block">{{ $book->isbn ?: '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block font-medium uppercase tracking-wider text-[10px]">Stok Tersedia</span>
                        <span class="font-semibold text-emerald-800 text-sm mt-0.5 block">{{ $book->available_stock ?? '-' }} buku</span>
                    </div>
                </div>

                <!-- Deskripsi Sinopsis -->
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Sinopsis / Ringkasan</h3>
                    <div class="text-sm text-slate-600 leading-relaxed bg-slate-50/40 p-4 rounded-2xl border border-slate-100 whitespace-pre-line">
                        {{ $book->description ?: 'Belum ada deskripsi untuk buku ini.' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BEGIN: Barcode & QR Code Section for Scanning -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6 pb-4 border-b border-slate-100">
            <div>
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-sky-50 text-sky-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                    </span>
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight">Kode Barcode &amp; QR Buku untuk Discan</h2>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Kode resmi untuk scan peminjaman dan pengembalian di sirkulasi admin</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('books.labels.print', ['book_id' => $book->id]) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-md shadow-brand-500/20 active:scale-95 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Label Stiker Ini</span>
                </a>
                <a href="{{ url('/') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    Kembali ke Dashboard Utama
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
            <!-- 1D Barcode (Code 128) Box -->
            <div class="p-6 rounded-2xl bg-slate-50/80 border border-slate-200 flex flex-col items-center justify-center text-center space-y-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Barcode Fisik (Code 128)</span>
                
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs w-full max-w-sm flex items-center justify-center overflow-hidden">
                    <svg id="book-barcode" class="max-w-full h-16"></svg>
                </div>

                <div class="space-y-1">
                    <span class="font-mono text-base font-extrabold text-slate-800">{{ $book->book_code }}</span>
                    <p class="text-[11px] text-slate-500">Dapat discan dengan scanner barcode laser/CCD USB atau kamera</p>
                </div>
            </div>

            <!-- 2D QR Code Box -->
            <div class="p-6 rounded-2xl bg-slate-50/80 border border-slate-200 flex flex-col items-center justify-center text-center space-y-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">QR Code Digital</span>
                
                <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-2xs">
                    <div id="book-qrcode" class="w-36 h-36 flex items-center justify-center"></div>
                </div>

                <div class="space-y-1">
                    <span class="font-mono text-xs font-bold text-slate-600">Scan via Kamera HP / Tablet</span>
                    <p class="text-[11px] text-slate-400">Membaca langsung kode: <strong class="text-slate-700 font-mono">{{ $book->book_code }}</strong></p>
                </div>
            </div>
        </div>
    </div>
    <!-- END: Barcode & QR Code Section -->
</div>

<!-- JSBarcode & QRCode.js scripts -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const bookCode = "{{ $book->book_code }}";

    // 1. Render Barcode Code 128
    if (typeof JsBarcode === 'function') {
        try {
            JsBarcode("#book-barcode", bookCode, {
                format: "CODE128",
                lineColor: "#0f172a",
                width: 2,
                height: 55,
                displayValue: true,
                fontSize: 14,
                font: "monospace",
                margin: 0
            });
        } catch (e) {
            console.error("JsBarcode error:", e);
        }
    }

    // 2. Render QR Code
    if (typeof QRCode === 'function') {
        try {
            new QRCode(document.getElementById("book-qrcode"), {
                text: bookCode,
                width: 140,
                height: 140,
                colorDark: "#0f172a",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        } catch (e) {
            console.error("QRCode error:", e);
        }
    }
});
</script>
@endsection
