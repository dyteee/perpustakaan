@extends('layouts.app')

@section('title', 'Cetak Label Barcode & QR Code Buku')

@section('content')
<div class="space-y-6">
    <!-- Header with Controls (Hidden during print) -->
    <div class="no-print bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-xl bg-sky-50 text-sky-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                    </span>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Cetak Label Barcode &amp; QR Code Buku</h1>
                        <p class="text-xs text-slate-500">Format <strong>15 Label per Lembar A4 (3 Kolom × 5 Baris)</strong> — Anti-Lag &amp; Bebas Pilih Halaman</p>
                    </div>
                </div>
            </div>

            <!-- Print Actions -->
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('books.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    ← Kembali ke Buku
                </a>
                <a href="{{ url('/') }}" class="px-4 py-2.5 rounded-xl bg-sky-50 text-sky-700 hover:bg-sky-100 text-xs font-semibold transition border border-sky-200">
                    ← Kembali ke Dashboard
                </a>

                <button type="button" onclick="resetBladePrinted()" class="px-3.5 py-2.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-bold transition" title="Reset riwayat label yang sudah dicetak">
                    🔄 Reset Riwayat
                </button>
            </div>
        </div>

        <!-- Panel Pilih Rentang Lembar (1 Lembar = 15 Label) -->
        <div class="mt-4 p-3.5 rounded-2xl bg-sky-50 border border-sky-200 flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="font-extrabold text-sky-900 flex items-center gap-1.5">
                    <span>📄</span> <span>Pilih Lembar Kertas:</span>
                </span>
                
                <div class="flex items-center gap-1.5 bg-white px-2.5 py-1 rounded-xl border border-sky-300">
                    <span class="font-semibold text-slate-600">Mulai:</span>
                    <input type="number" id="bladeStartPage" value="1" min="1" class="w-14 text-center font-bold text-sky-700 border-none outline-none" oninput="handleBladePageChange('start')">
                </div>

                <div class="flex items-center gap-1.5 bg-white px-2.5 py-1 rounded-xl border border-sky-300">
                    <span class="font-semibold text-slate-600">Sampai:</span>
                    <input type="number" id="bladeEndPage" value="5" min="1" class="w-14 text-center font-bold text-sky-700 border-none outline-none" oninput="handleBladePageChange('end')">
                </div>

                <span class="text-sky-800 font-bold" id="bladeRangeSummary">
                    👉 5 Lembar = 75 Label (15 Label/Lembar)
                </span>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" onclick="stepBladePages(-5)" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50 transition">
                    ◀ -5
                </button>
                <button type="button" onclick="stepBladePages(5)" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50 transition">
                    +5 ▶
                </button>
                <button type="button" onclick="jumpBladeUnprinted()" class="px-3 py-1.5 rounded-lg border border-sky-300 bg-white text-sky-700 font-bold hover:bg-sky-50 transition">
                    ⚡ Lompat ke Belum Dicetak
                </button>
                <button type="button" onclick="cetakBatchBlade()" id="btnBladeCetakBatch" class="px-4 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold shadow-sm transition">
                    🖨️ Cetak Lembar 1 s/d 5 (75 Label)
                </button>
            </div>
        </div>

        <!-- Stats Bar & Tabs -->
        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="font-semibold text-slate-500">Status Halaman Ini:</span>
                <span class="px-2.5 py-1 rounded-lg bg-sky-100 text-sky-800 font-bold" id="bladeStatUnprinted">0 Belum Dicetak</span>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-bold" id="bladeStatPrinted">0 Sudah Dicetak</span>
            </div>

            <!-- Tab Filter Status -->
            <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl">
                <button type="button" onclick="setBladeTab('unprinted')" id="bladeTabUnprinted" class="px-3 py-1.5 rounded-lg text-xs font-bold transition bg-white text-sky-700 shadow-xs">
                    ⏳ Belum Dicetak
                </button>
                <button type="button" onclick="setBladeTab('printed')" id="bladeTabPrinted" class="px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-600 hover:text-slate-900">
                    ✅ Sudah Dicetak
                </button>
                <button type="button" onclick="setBladeTab('all')" id="bladeTabAll" class="px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-600 hover:text-slate-900">
                    📋 Semua
                </button>
            </div>

            <div class="flex items-center gap-3">
                <select id="modeBladeCetak" onchange="toggleBladePrintMode(this.value)" class="px-2.5 py-1.5 rounded-lg border border-sky-300 bg-sky-50 text-sky-800 font-bold outline-none text-xs">
                    <option value="semua_stok" selected>📦 Cetak Per Eksemplar Sesuai Stok</option>
                    <option value="per_judul">📄 Cetak 1 Label Per Judul Saja</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Printable Grid of Labels (Screen View) -->
    <div id="labels-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($books as $book)
            @php
                $copies = max(1, (int)$book->stock);
            @endphp
            @for($copy = 1; $copy <= $copies; $copy++)
                @php
                    $copyBarcode = sprintf('BK-%06d-%02d', $book->id, $copy);
                    $callRaw = trim($book->call_number ?? '');
                    $callTop = $callRaw;
                    $callBottom = '';
                    if (preg_match('/([Cc]\s*\.\s*\d+.*)/', $callRaw, $mCall)) {
                        $callTop = trim(substr($callRaw, 0, strpos($callRaw, $mCall[0])));
                        $callBottom = trim($mCall[1]);
                    } elseif (str_contains($callRaw, ' ')) {
                        $parts = explode(' ', $callRaw, 2);
                        $callTop = $parts[0];
                        $callBottom = $parts[1];
                    }
                    if (!$callTop) {
                        $callTop = 'ID: ' . $book->id;
                    }
                @endphp
                <div class="label-card bg-white rounded-xl border border-slate-900 p-3 shadow-xs flex flex-col justify-between transition-all"
                     data-code="{{ $copyBarcode }}"
                     data-copy="{{ $copy }}">
                    <!-- Header Label 3 Kolom Persis Foto -->
                    <div class="label-header flex items-start justify-between border-b border-dashed border-slate-300 pb-1 mb-1.5">
                        <div class="flex flex-col text-left">
                            <span class="text-[10.5px] font-extrabold text-sky-600 uppercase leading-tight">SMKN 1</span>
                            <span class="text-[10.5px] font-extrabold text-sky-600 uppercase leading-tight">KETAPANG</span>
                        </div>
                        <div class="flex flex-col text-center font-mono">
                            <span class="text-[9.5px] text-slate-500 leading-tight">Eks.</span>
                            <span class="text-[9.5px] font-bold text-slate-500 leading-tight">{{ sprintf('%02d/%02d', $copy, $copies) }}</span>
                        </div>
                        <div class="flex flex-col text-right font-mono">
                            <span class="text-[11px] font-extrabold text-sky-600 leading-tight">{{ $callTop }}</span>
                            @if($callBottom)
                            <span class="text-[10px] font-bold text-sky-600 leading-tight">{{ $callBottom }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Book Title & Meta -->
                    <div class="mb-1.5">
                        <h3 class="font-extrabold text-slate-900 text-xs line-clamp-2 leading-tight uppercase" title="{{ $book->title }}">
                            {{ $book->title }}
                        </h3>
                        <div class="text-[9.5px] text-slate-500 mt-0.5 truncate">
                            {{ $book->author ?: 'Penulis Umum' }} • {{ $book->category->name ?? 'Umum' }}
                        </div>
                    </div>

                    <!-- Codes Container (QR + Barcode) -->
                    <div class="code-container flex items-end justify-between gap-2">
                        <!-- 1D Barcode -->
                        <div class="barcode-wrap flex-1 flex flex-col items-center justify-center overflow-hidden">
                            <svg class="barcode-svg w-full h-9" data-code="{{ $copyBarcode }}"></svg>
                            <div class="font-mono text-[9.5px] font-bold text-slate-900 tracking-widest mt-0.5 text-center">
                                {{ $copyBarcode }}
                            </div>
                        </div>

                        <!-- QR Code -->
                        <div class="qrcode-wrap w-11 h-11 shrink-0 p-0.5 bg-white border border-slate-300 rounded-md flex items-center justify-center">
                            <div class="qr-code-box" data-code="{{ $copyBarcode }}"></div>
                        </div>
                    </div>

                    <!-- Status & Actions (Screen Only) -->
                    <div class="no-print mt-2 pt-1.5 border-t border-dashed border-slate-200 flex items-center justify-between text-[9px]">
                        <span class="sheet-badge-blade text-sky-700 font-bold"></span>
                        <div class="flex items-center gap-1.5">
                            <span class="badge-printed-status px-2 py-0.5 rounded font-bold text-[9px]"></span>
                            <button type="button" onclick="toggleBladeCardStatus('{{ $copyBarcode }}')" class="text-slate-500 hover:text-sky-600 font-semibold underline text-[9px]">
                                Ubah
                            </button>
                        </div>
                    </div>
                </div>
            @endfor
        @empty
            <div class="col-span-full bg-white p-12 rounded-2xl border border-slate-200 text-center text-slate-400">
                Tidak ada buku yang dipilih untuk dicetak.
            </div>
        @endforelse
    </div>

    <!-- Pagination (Hidden in print) -->
    <div class="no-print mt-6">
        {{ $books->links() }}
    </div>
</div>

<!-- Print Stylesheet — Presisi Lembar A4 (15 Label per Lembar, 3 Kolom x 5 Baris) -->
<style>
@media print {
    @page {
        size: A4 portrait;
        margin: 10.2mm; /* Persis sama dengan cetakan Lembar 1-10 */
    }

    nav, aside, header, footer, .no-print, [data-purpose="top-navigation-bar"], [data-purpose="sidebar-navigation"], [data-purpose="dashboard-footer"] {
        display: none !important;
    }

    body, html, main, .flex-1 {
        background: white !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Hanya cetak batch terpilih */
    body.blade-batch-printing .label-card:not(.blade-target-batch) {
        display: none !important;
    }

    #labels-container {
        display: grid !important;
        grid-template-columns: repeat(3, 61.65mm) !important;
        grid-auto-rows: 46.30mm !important;
        gap: 2.38mm !important;
        padding: 0 !important;
        margin: 0 !important;
        width: 189.7mm !important;
    }

    .label-card {
        width: 61.65mm !important;
        height: 46.30mm !important;
        max-width: 61.9mm !important;
        max-height: 46.57mm !important;
        border: 1px solid #000 !important;
        border-radius: 8px !important;
        padding: 8px !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        box-shadow: none !important;
        background: white !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        box-sizing: border-box !important;
    }

    .label-header {
        border-bottom: 1.5px dashed #cbd5e1 !important;
        padding-bottom: 3px !important;
        margin-bottom: 4px !important;
        display: flex !important;
        align-items: flex-start !important;
        justify-content: space-between !important;
    }

    .code-container {
        display: flex !important;
        align-items: flex-end !important;
        justify-content: space-between !important;
        gap: 6px !important;
        background: transparent !important;
        border: none !important;
        padding: 0 !important;
    }

    .barcode-wrap svg {
        height: 32px !important;
        max-height: 32px !important;
    }

    .qrcode-wrap {
        width: 44px !important;
        height: 44px !important;
        min-width: 44px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        padding: 2px !important;
    }

    /* Break halaman otomatis setiap 15 label (kelipatan 15 = 1 lembar A4) */
    .label-card.blade-target-batch:nth-of-type(15n) {
        page-break-after: always !important;
        break-after: page !important;
    }
}
</style>

<!-- JSBarcode & QRCode.js CDNs -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
const BLADE_STORAGE_KEY = 'perpustakaan_smkn1_printed_labels_v2';
const BLADE_LABELS_PER_SHEET = 15;

function getBladePrintedSet() {
    try {
        const raw = localStorage.getItem(BLADE_STORAGE_KEY);
        return raw ? new Set(JSON.parse(raw)) : new Set();
    } catch (e) {
        return new Set();
    }
}

function saveBladePrintedSet(set) {
    try {
        localStorage.setItem(BLADE_STORAGE_KEY, JSON.stringify(Array.from(set)));
    } catch (e) {}
}

let bladePrintedSet = getBladePrintedSet();
let bladeCurrentTab = 'unprinted';

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.barcode-svg').forEach(function(el) {
        const code = el.getAttribute('data-code');
        if (code && typeof JsBarcode === 'function') {
            try {
                JsBarcode(el, code, {
                    format: "CODE128",
                    lineColor: "#0f172a",
                    width: 1.25,
                    height: 32,
                    displayValue: false,
                    margin: 0
                });
            } catch (e) {
                console.error("Barcode generation error for " + code, e);
            }
        }
    });

    document.querySelectorAll('.qr-code-box').forEach(function(el) {
        const code = el.getAttribute('data-code');
        if (code && typeof QRCode === 'function') {
            try {
                el.innerHTML = '';
                new QRCode(el, {
                    text: code,
                    width: 38,
                    height: 38,
            try {
                el.innerHTML = '';
                new QRCode(el, {
                    text: code,
                    width: 34,
                    height: 34,
                    colorDark: "#0f172a",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M
                });
            } catch (e) {
                console.error("QR Code generation error for " + code, e);
            }
        }
    });

    refreshBladeUI();
});

function getBladeTotalSheets() {
    const cards = Array.from(document.querySelectorAll('.label-card'));
    return Math.max(1, Math.ceil(cards.length / BLADE_LABELS_PER_SHEET));
}

function handleBladePageChange(source) {
    const total = getBladeTotalSheets();
    const inputStart = document.getElementById('bladeStartPage');
    const inputEnd = document.getElementById('bladeEndPage');

    let start = parseInt(inputStart.value) || 1;
    let end = parseInt(inputEnd.value) || start;

    if (start < 1) start = 1;
    if (start > total) start = total;

    if (source === 'start') {
        end = Math.min(start + 4, total);
        inputEnd.value = end;
    }

    if (end < start) end = start;
    if (end > total) end = total;

    inputStart.value = start;
    inputEnd.value = end;

    updateBladeRangeUI(start, end, total);
}

function updateBladeRangeUI(start, end, total) {
    const count = end - start + 1;
    const totalLabels = count * BLADE_LABELS_PER_SHEET;
    const summary = document.getElementById('bladeRangeSummary');
    const btn = document.getElementById('btnBladeCetakBatch');

    if (summary) {
        summary.textContent = '👉 ' + count + ' Lembar = ' + totalLabels + ' Label (Lembar ' + start + ' s/d ' + end + ')';
    }
    if (btn) {
        btn.textContent = (start === end)
            ? '🖨️ Cetak Lembar ' + start + ' (15 Label)'
            : '🖨️ Cetak Lembar ' + start + ' s/d ' + end + ' (' + totalLabels + ' Label)';
    }
}

function stepBladePages(delta) {
    const total = getBladeTotalSheets();
    const inputStart = document.getElementById('bladeStartPage');
    const inputEnd = document.getElementById('bladeEndPage');

    let curStart = parseInt(inputStart.value) || 1;
    let curEnd = parseInt(inputEnd.value) || curStart;
    let span = Math.max(1, curEnd - curStart + 1);

    let newStart = curStart + delta;
    if (newStart < 1) newStart = 1;
    if (newStart > total) newStart = total;

    let newEnd = Math.min(newStart + span - 1, total);
    inputStart.value = newStart;
    inputEnd.value = newEnd;

    updateBladeRangeUI(newStart, newEnd, total);
}

function jumpBladeUnprinted() {
    const cards = Array.from(document.querySelectorAll('.label-card'));
    let unprintedIdx = -1;
    for (let i = 0; i < cards.length; i++) {
        if (!bladePrintedSet.has(cards[i].getAttribute('data-code'))) {
            unprintedIdx = i;
            break;
        }
    }
    const total = getBladeTotalSheets();
    if (unprintedIdx === -1) {
        alert('Semua label pada halaman ini sudah dicetak!');
        return;
    }

    const targetSheet = Math.floor(unprintedIdx / BLADE_LABELS_PER_SHEET) + 1;
    document.getElementById('bladeStartPage').value = targetSheet;
    document.getElementById('bladeEndPage').value = Math.min(targetSheet + 4, total);

    updateBladeRangeUI(targetSheet, Math.min(targetSheet + 4, total), total);
}

function setBladeTab(tab) {
    bladeCurrentTab = tab;
    const btnUnprinted = document.getElementById('bladeTabUnprinted');
    const btnPrinted = document.getElementById('bladeTabPrinted');
    const btnAll = document.getElementById('bladeTabAll');

    [btnUnprinted, btnPrinted, btnAll].forEach(b => {
        b.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-600 hover:text-slate-900';
    });

    if (tab === 'unprinted') {
        btnUnprinted.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition bg-white text-sky-700 shadow-xs';
    } else if (tab === 'printed') {
        btnPrinted.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition bg-white text-emerald-700 shadow-xs';
    } else {
        btnAll.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition bg-white text-slate-800 shadow-xs';
    }

    refreshBladeUI();
}

function refreshBladeUI() {
    let unprinted = 0;
    let printed = 0;
    const cards = Array.from(document.querySelectorAll('.label-card'));

    cards.forEach(function(card, idx) {
        const code = card.getAttribute('data-code');
        const isPrinted = bladePrintedSet.has(code);
        const badge = card.querySelector('.badge-printed-status');
        const sheetBadge = card.querySelector('.sheet-badge-blade');

        const sheetNumber = Math.floor(idx / BLADE_LABELS_PER_SHEET) + 1;
        if (sheetBadge) {
            sheetBadge.textContent = '📄 Lembar ' + sheetNumber;
        }

        if (isPrinted) {
            printed++;
            card.classList.add('border-emerald-300', 'bg-emerald-50/20');
            if (badge) {
                badge.className = 'badge-printed-status px-2 py-0.5 rounded font-bold text-[9px] bg-emerald-100 text-emerald-800 border border-emerald-200';
                badge.textContent = '✅ Sudah Dicetak';
            }
        } else {
            unprinted++;
            card.classList.remove('border-emerald-300', 'bg-emerald-50/20');
            if (badge) {
                badge.className = 'badge-printed-status px-2 py-0.5 rounded font-bold text-[9px] bg-slate-100 text-slate-600';
                badge.textContent = '⏳ Belum Dicetak';
            }
        }

        let show = true;
        if (bladeCurrentTab === 'unprinted' && isPrinted) show = false;
        if (bladeCurrentTab === 'printed' && !isPrinted) show = false;

        card.style.display = show ? '' : 'none';
    });

    const unprintedSheets = Math.ceil(unprinted / BLADE_LABELS_PER_SHEET);
    const printedSheets = Math.ceil(printed / BLADE_LABELS_PER_SHEET);
    document.getElementById('bladeStatUnprinted').textContent = unprinted + ' Belum Dicetak (~' + unprintedSheets + ' Lembar)';
    document.getElementById('bladeStatPrinted').textContent = printed + ' Sudah Dicetak (~' + printedSheets + ' Lembar)';

    handleBladePageChange('render');
}

function cetakBatchBlade() {
    const total = getBladeTotalSheets();
    const inputStart = document.getElementById('bladeStartPage');
    const inputEnd = document.getElementById('bladeEndPage');

    const startSheet = Math.max(1, Math.min(parseInt(inputStart.value) || 1, total));
    const endSheet = Math.max(startSheet, Math.min(parseInt(inputEnd.value) || startSheet, total));
    const sheetSpan = endSheet - startSheet + 1;

    const cards = Array.from(document.querySelectorAll('.label-card'));
    const startIdx = (startSheet - 1) * BLADE_LABELS_PER_SHEET;
    const endIdx = Math.min(endSheet * BLADE_LABELS_PER_SHEET, cards.length);
    const targetCards = cards.slice(startIdx, endIdx);

    if (targetCards.length === 0) {
        alert('Tidak ada kartu pada lembar yang dipilih.');
        return;
    }

    cards.forEach(c => c.classList.remove('blade-target-batch'));
    targetCards.forEach(c => {
        c.classList.add('blade-target-batch');
        bladePrintedSet.add(c.getAttribute('data-code'));
    });

    saveBladePrintedSet(bladePrintedSet);
    document.body.classList.add('blade-batch-printing');

    setTimeout(function() {
        window.print();
        setTimeout(function() {
            document.body.classList.remove('blade-batch-printing');
            cards.forEach(c => c.classList.remove('blade-target-batch'));

            // Majukan halaman otomatis
            const nextStart = endSheet + 1;
            if (nextStart <= total) {
                inputStart.value = nextStart;
                inputEnd.value = Math.min(nextStart + (sheetSpan - 1), total);
                updateBladeRangeUI(nextStart, parseInt(inputEnd.value), total);
            }

            refreshBladeUI();
        }, 400);
    }, 120);
}

function toggleBladeCardStatus(code) {
    if (bladePrintedSet.has(code)) {
        bladePrintedSet.delete(code);
    } else {
        bladePrintedSet.add(code);
    }
    saveBladePrintedSet(bladePrintedSet);
    refreshBladeUI();
}

function resetBladePrinted() {
    if (confirm("Reset seluruh status cetak di halaman ini?")) {
        bladePrintedSet.clear();
        saveBladePrintedSet(bladePrintedSet);
        refreshBladeUI();
    }
}

function toggleBladePrintMode(mode) {
    document.querySelectorAll('.label-card').forEach(function(card) {
        var copy = parseInt(card.getAttribute('data-copy') || '1');
        if (mode === 'per_judul' && copy > 1) {
            card.style.display = 'none';
        } else {
            card.style.display = '';
        }
    });
}
</script>
@endsection
