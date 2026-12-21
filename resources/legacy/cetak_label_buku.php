<?php
// cetak_label_buku.php — Halaman Cetak Barcode & QR Code Label Buku
// Format: 1 Lembar Kertas A4 = 15 Label (3 Kolom x 5 Baris)
// Fitur: Pilihan Mulai dari Lembar/Page Mana Saja, Batch 5 Lembar (75 Label), Anti-Lag & Anti-Dobel
if (file_exists(__DIR__ . '/koneksi.php')) {
    require_once __DIR__ . '/koneksi.php';
} elseif (file_exists(__DIR__ . '/../koneksi.php')) {
    require_once __DIR__ . '/../koneksi.php';
} elseif (file_exists(dirname(__DIR__, 2) . '/koneksi.php')) {
    require_once dirname(__DIR__, 2) . '/koneksi.php';
} else {
    require_once 'koneksi.php';
}

$singleId = intval($_GET['buku_id'] ?? $_GET['id'] ?? 0);

$books = [];
$categories = [];

// Cek ketersediaan tabel 'books' (Laravel) atau 'buku' (Legacy)
$hasBooksTable = false;
$checkTbl = @mysqli_query($conn, "SHOW TABLES LIKE 'books'");
if ($checkTbl && mysqli_num_rows($checkTbl) > 0) {
    $hasBooksTable = true;
}

if ($hasBooksTable) {
    $whereClause = "";
    if ($singleId > 0) {
        $whereClause = " WHERE b.id = " . intval($singleId);
    }

    $query = "SELECT b.id, 
                     COALESCE(b.title, bk.judul, 'Tanpa Judul') AS judul,
                     COALESCE(b.author, bk.penulis, 'Penulis Umum') AS penulis,
                     COALESCE(c.name, bk.kategori, 'Umum') AS kategori,
                     COALESCE(b.call_number, '') AS call_number,
                     COALESCE(b.isbn, '') AS isbn,
                     COALESCE(b.stock, bk.stok, 0) AS stok
              FROM books b
              LEFT JOIN categories c ON b.category_id = c.id
              LEFT JOIN buku bk ON b.id = bk.id" . $whereClause . "
              ORDER BY b.id ASC";

    $res = @mysqli_query($conn, $query);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['code'] = 'BK-' . str_pad($row['id'], 6, '0', STR_PAD_LEFT);
            $books[] = $row;
            $kat = trim($row['kategori'] ?? 'Umum');
            if ($kat && !in_array($kat, $categories)) {
                $categories[] = $kat;
            }
        }
    }
}

// Fallback ke tabel 'buku' jika data masih kosong
if (empty($books)) {
    if ($singleId > 0) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $singleId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
        }
    } else {
        $res = mysqli_query($conn, "SELECT * FROM buku ORDER BY id ASC");
    }

    if (!empty($res)) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['code'] = 'BK-' . str_pad($row['id'], 6, '0', STR_PAD_LEFT);
            $row['call_number'] = $row['call_number'] ?? '';
            $books[] = $row;
            $kat = trim($row['kategori'] ?? 'Umum');
            if ($kat && !in_array($kat, $categories)) {
                $categories[] = $kat;
            }
        }
    }
}

// Siapkan data label per eksemplar sesuai stok buku
$labels = [];
$totalCopiesCount = 0;
foreach ($books as $b) {
    $stok = max(1, intval($b['stok']));
    $totalCopiesCount += $stok;
    for ($c = 1; $c <= $stok; $c++) {
        $lbl = $b;
        $lbl['copy_number'] = $c;
        $lbl['total_copies'] = $stok;
        $lbl['copy_code'] = sprintf('BK-%06d-%02d', $b['id'], $c);
        $lbl['badge_eksemplar'] = sprintf('Eks. %02d/%02d', $c, $stok);
        $labels[] = $lbl;
    }
}

sort($categories);
$labelsPerSheet = 15; // 1 lembar kertas A4 = 15 label (3 kolom x 5 baris)
$totalSheetsGlobal = max(1, ceil(count($labels) / $labelsPerSheet));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label Barcode Buku — Perpustakaan SMKN 1 Ketapang</title>
    <script src="assets/JsBarcode.all.min.js"></script>
    <script>
    if (typeof JsBarcode === 'undefined') {
        document.write('<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"><\/script>');
    }
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0284c7;
            --primary-dark: #0369a1;
            --navy: #0f172a;
            --gray-lt: #f8fafc;
            --border: #e2e8f0;
            --success: #16a34a;
            --success-bg: #dcfce7;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 20px;
        }
        .header-toolbar {
            background: white;
            border-radius: 16px;
            padding: 18px 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.04);
            border: 1px solid #e2e8f0;
        }
        .toolbar-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .header-title h1 {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .header-title p {
            font-size: 13px;
            color: #64748b;
            margin-top: 3px;
        }
        .toolbar-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all .2s;
        }
        .btn-primary {
            background: #0284c7;
            color: white;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.3);
        }
        .btn-primary:hover {
            background: #0369a1;
            transform: translateY(-1px);
        }
        .btn-outline {
            background: white;
            border: 1.5px solid #cbd5e1;
            color: #334155;
        }
        .btn-outline:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }
        .btn-danger-outline {
            background: white;
            border: 1.5px solid #fecaca;
            color: #dc2626;
        }
        .btn-danger-outline:hover {
            background: #fef2f2;
            border-color: #f87171;
        }

        /* Stats Banner */
        .stats-banner {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            padding: 12px 18px;
            border-radius: 12px;
            margin-top: 14px;
        }
        .stat-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
        }
        .stat-pill {
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 800;
            font-size: 13px;
        }
        .pill-unprinted {
            background: #e0f2fe;
            color: #0369a1;
        }
        .pill-printed {
            background: #dcfce7;
            color: #166534;
        }
        .pill-total {
            background: #f1f5f9;
            color: #334155;
        }

        /* Tab Navigation */
        .tab-nav {
            display: flex;
            gap: 8px;
            margin-top: 16px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 8px;
            flex-wrap: wrap;
        }
        .tab-btn {
            background: none;
            border: none;
            font-size: 13px;
            font-weight: 700;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            color: #64748b;
            transition: all .2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .tab-btn:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .tab-btn.active {
            background: #0284c7;
            color: white;
            box-shadow: 0 2px 6px rgba(2, 132, 199, 0.25);
        }

        .toolbar-filter {
            margin-top: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .filter-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filter-input {
            padding: 8px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
            outline: none;
            min-width: 240px;
        }
        .filter-input:focus {
            border-color: #0284c7;
        }
        .filter-select {
            padding: 8px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
            background: #fff;
            outline: none;
            font-weight: 600;
        }

        /* Label Grid Layout (Tampilan Layar Monitor) */
        .labels-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
            gap: 16px;
        }

        .label-card {
            background: white;
            border: 1.5px solid #0f172a;
            border-radius: 10px;
            padding: 12px 14px;
            page-break-inside: avoid;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            box-shadow: 0 1px 4px rgba(0,0,0,0.05);
            transition: transform .15s, box-shadow .15s, border-color .15s;
        }
        .label-card:hover {
            box-shadow: 0 6px 16px rgba(0,0,0,0.08);
            border-color: #0284c7;
        }
        .label-card.is-printed-card {
            background: #f8fafc;
            border-color: #86efac;
        }
        .label-card.hidden-by-filter,
        .label-card.hidden-by-selection,
        .label-card.hidden-by-tab {
            display: none !important;
        }

        /* 3-Column Header persis foto */
        .label-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            border-bottom: 1.5px dashed #cbd5e1;
            padding-bottom: 4px;
            margin-bottom: 6px;
            position: relative;
        }
        .header-col-left {
            display: flex;
            flex-direction: column;
            text-align: left;
        }
        .brand-line {
            font-size: 10.5px;
            font-weight: 800;
            color: #0284c7;
            line-height: 1.15;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .header-col-mid {
            display: flex;
            flex-direction: column;
            text-align: center;
            font-family: 'JetBrains Mono', monospace;
        }
        .eks-title {
            font-size: 9.5px;
            color: #64748b;
            line-height: 1.15;
        }
        .eks-val {
            font-size: 9.5px;
            font-weight: 700;
            color: #64748b;
            line-height: 1.15;
        }
        .header-col-right {
            display: flex;
            flex-direction: column;
            text-align: right;
            font-family: 'JetBrains Mono', monospace;
        }
        .call-top {
            font-size: 11px;
            font-weight: 800;
            color: #0284c7;
            line-height: 1.15;
        }
        .call-bottom {
            font-size: 10px;
            font-weight: 700;
            color: #0284c7;
            line-height: 1.15;
        }

        .book-info {
            margin-bottom: 6px;
        }
        .book-title {
            font-size: 11.5px;
            font-weight: 800;
            line-height: 1.25;
            color: #0f172a;
            max-height: 30px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            text-transform: uppercase;
        }
        .book-meta {
            font-size: 9.5px;
            color: #475569;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .code-container {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 8px;
            margin-top: 4px;
        }

        .barcode-wrap {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .barcode-wrap svg {
            width: 100%;
            height: 38px;
            max-height: 40px;
        }
        .barcode-text {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: 2px;
            margin-top: 2px;
            text-align: center;
        }

        .qrcode-wrap {
            width: 48px;
            height: 48px;
            min-width: 48px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            padding: 2px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }
        .qrcode-wrap img {
            width: 100% !important;
            height: 100% !important;
        }

        /* Card Action Buttons */
        .card-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px dashed #e2e8f0;
            font-size: 11px;
        }
        .badge-status-printed {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 10px;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 6px;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        .badge-status-unprinted {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #64748b;
        }

        /* Toast Notification */
        #toastBox {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #0f172a;
            color: white;
            padding: 14px 22px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            font-size: 13px;
            font-weight: 600;
            z-index: 10000;
            display: none;
            align-items: center;
            gap: 12px;
            border: 1px solid #334155;
            animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        #printContainer {
            display: none;
        }

        /* =========================================================================
           PRINT STYLES — PRESISI 100% SAMA PERSIS LEMBAR 1-10 YANG SUDAH DICETAK
           Ukuran Label Fisik: 61.65mm x 46.30mm (3 Kolom x 5 Baris, Gap: 2.38mm)
           Margin Kertas A4: 10.2mm (Default Chrome Print Margin)
           ========================================================================= */
        @media print {
            @page {
                size: A4 portrait;
                margin: 10.2mm; /* Persis 10.19mm margin Chrome cetakan lembar 1-10 */
            }
            body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
                overflow: visible !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print, #printProgressBox, #loadMoreSection, #scrollSentinel, #toastBox, .header-toolbar, #labelsGrid {
                display: none !important;
            }
            
            #printContainer {
                display: block !important;
            }

            /* 1 Lembar Kertas A4 = 15 Label (3 Kolom x 5 Baris)
               Ukuran & Posisi 100% Identik dengan Lembar 1-10 */
            .print-sheet {
                display: grid !important;
                grid-template-columns: repeat(3, 61.65mm) !important;
                grid-template-rows: repeat(5, 46.30mm) !important;
                gap: 2.38mm !important;
                width: 189.7mm !important;
                height: 241.1mm !important;
                max-height: 241.1mm !important;
                page-break-after: always !important;
                break-after: page !important;
                box-sizing: border-box !important;
                overflow: hidden !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .print-sheet:last-of-type {
                page-break-after: auto !important;
                break-after: auto !important;
            }

            .print-sheet .label-card {
                width: 61.65mm !important;
                height: 46.30mm !important;
                max-width: 61.9mm !important;
                max-height: 46.57mm !important;
                border: 1px solid #000 !important;
                border-radius: 8px !important;
                box-shadow: none !important;
                padding: 8px !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                background: white !important;
                box-sizing: border-box !important;
            }

            .print-sheet .label-header {
                border-bottom: 1.5px dashed #cbd5e1 !important;
                padding-bottom: 3px !important;
                margin-bottom: 4px !important;
                display: flex !important;
                align-items: flex-start !important;
                justify-content: space-between !important;
            }
            .print-sheet .brand-line {
                font-size: 10px !important;
                font-weight: 800 !important;
                color: #0284c7 !important;
                line-height: 1.15 !important;
            }
            .print-sheet .eks-title {
                font-size: 9.5px !important;
                color: #64748b !important;
                line-height: 1.15 !important;
            }
            .print-sheet .eks-val {
                font-size: 9.5px !important;
                font-weight: 700 !important;
                color: #64748b !important;
                line-height: 1.15 !important;
            }
            .print-sheet .call-top {
                font-size: 11px !important;
                font-weight: 800 !important;
                color: #0284c7 !important;
                line-height: 1.15 !important;
            }
            .print-sheet .call-bottom {
                font-size: 10px !important;
                font-weight: 700 !important;
                color: #0284c7 !important;
                line-height: 1.15 !important;
            }

            .print-sheet .book-info {
                margin-bottom: 3px !important;
            }
            .print-sheet .book-title {
                font-size: 11px !important;
                font-weight: 800 !important;
                line-height: 1.25 !important;
                max-height: 28px !important;
                color: #0f172a !important;
                text-transform: uppercase !important;
                overflow: hidden !important;
                display: -webkit-box !important;
                -webkit-line-clamp: 2 !important;
                -webkit-box-orient: vertical !important;
            }
            .print-sheet .book-meta {
                font-size: 9.5px !important;
                color: #475569 !important;
                margin-top: 1px !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }

            .print-sheet .code-container {
                background: white !important;
                border: none !important;
                padding: 0 !important;
                gap: 6px !important;
                display: flex !important;
                align-items: flex-end !important;
                justify-content: space-between !important;
            }
            .print-sheet .barcode-wrap {
                flex: 1 !important;
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                overflow: hidden !important;
            }
            .print-sheet .barcode-wrap svg {
                width: 100% !important;
                max-height: 32px !important;
                height: 32px !important;
            }
            .print-sheet .barcode-text {
                font-family: 'JetBrains Mono', monospace !important;
                font-size: 10px !important;
                font-weight: 700 !important;
                color: #000 !important;
                margin-top: 2px !important;
                letter-spacing: 1.5px !important;
                text-align: center !important;
            }
            .print-sheet .qrcode-wrap {
                width: 44px !important;
                height: 44px !important;
                min-width: 44px !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 6px !important;
                padding: 2px !important;
                background: white !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
            }
            .print-sheet .qrcode-wrap img {
                width: 100% !important;
                height: 100% !important;
            }

            .print-sheet .card-actions, 
            .print-sheet .cb-label,
            .print-sheet .cb-wrap {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <!-- Toast Notifikasi Interaktif -->
    <div id="toastBox" class="no-print">
        <span id="toastIcon">✅</span>
        <span id="toastMsg">Notifikasi</span>
    </div>

    <!-- Container Print Lembar A4 (Hanya tampil saat proses print ke kertas) -->
    <div id="printContainer"></div>

    <div class="header-toolbar no-print">
        <div class="toolbar-top">
            <div class="header-title">
                <h1>🏷️ Cetak Label Barcode &amp; QR Code Buku</h1>
                <p>Format Stiker <strong>15 Label per Lembar A4 (3 Kolom × 5 Baris)</strong> — SMKN 1 Ketapang</p>
            </div>
            <div class="toolbar-actions">
                <a href="./" class="btn btn-outline">← Dashboard</a>
                
                <button onclick="tandaiLembar1Sampai10Selesai()" class="btn btn-outline" style="border-color:#16a34a;color:#166534;background:#f0fdf4;font-size:12px" title="Tandai Lembar 1 s/d 10 (150 label pertama) sudah selesai dicetak">
                    ✅ Tandai Lembar 1-10 Selesai
                </button>

                <button onclick="konfirmasiResetRiwayat()" class="btn btn-danger-outline" title="Reset semua tanda sudah dicetak">
                    🔄 Reset Riwayat
                </button>
            </div>
        </div>

        <!-- =========================================================================
             PANEL PILIH MULAI DARI LEMBAR/PAGE MANA (1 LEMBAR = 15 LABEL)
             ========================================================================= -->
        <div class="page-range-toolbar" style="margin-top:14px;background:#f0f9ff;border:1.5px solid #7dd3fc;border-radius:14px;padding:12px 18px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                <span style="font-size:14px;font-weight:800;color:#0369a1;display:flex;align-items:center;gap:6px">
                    <span>📄</span> <span>Pilih Lembar Kertas:</span>
                </span>
                
                <!-- Input Mulai Lembar -->
                <div style="display:flex;align-items:center;gap:6px;background:white;padding:5px 12px;border-radius:10px;border:1.5px solid #0284c7">
                    <label for="inputStartPage" style="font-size:12px;font-weight:700;color:#334155">Mulai Lembar ke-</label>
                    <input type="number" id="inputStartPage" value="1" min="1" max="<?= $totalSheetsGlobal ?>" style="width:68px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:6px;font-weight:800;font-size:14px;color:#0369a1;text-align:center;outline:none" oninput="handlePageRangeChange('start')">
                </div>

                <!-- Input Sampai Lembar -->
                <div style="display:flex;align-items:center;gap:6px;background:white;padding:5px 12px;border-radius:10px;border:1.5px solid #0284c7">
                    <label for="inputEndPage" style="font-size:12px;font-weight:700;color:#334155">s/d Lembar ke-</label>
                    <input type="number" id="inputEndPage" value="5" min="1" max="<?= $totalSheetsGlobal ?>" style="width:68px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:6px;font-weight:800;font-size:14px;color:#0369a1;text-align:center;outline:none" oninput="handlePageRangeChange('end')">
                </div>

                <div style="font-size:12px;color:#0369a1;font-weight:700" id="pageRangeLabelSummary">
                    👉 Mencetak 5 Lembar = 75 Label (15 Label/Lembar, Label #1 s/d #75)
                </div>
            </div>

            <!-- Tombol Navigasi Lembar & Tombol Cetak -->
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <button type="button" class="btn btn-outline" style="padding:6px 12px;font-size:12px;background:white" onclick="stepPageRange(-5)" title="Mundur 5 lembar">
                    ◀ -5 Lembar
                </button>
                <button type="button" class="btn btn-outline" style="padding:6px 12px;font-size:12px;background:white" onclick="stepPageRange(5)" title="Maju 5 lembar">
                    +5 Lembar ▶
                </button>
                <button type="button" class="btn btn-outline" style="padding:6px 14px;font-size:12px;background:#fef3c7;color:#92400e;border-color:#f59e0b;font-weight:800" onclick="setLembarAwal(11)" title="Lanjutkan cetak mulai Lembar 11 (karena Lembar 1-10 sudah dicetak)">
                    ⏩ Mulai Lembar 11
                </button>
                <button type="button" class="btn btn-outline" style="padding:6px 14px;font-size:12px;background:#e0f2fe;color:#0369a1;border-color:#0284c7;font-weight:800" onclick="lompatKeLembarBelumDicetak()" title="Lompat ke lembar paling awal yang belum selesai dicetak">
                    ⚡ Lompat ke Belum Dicetak
                </button>
                
                <!-- TOMBOL EKSEKUSI CETAK -->
                <button onclick="cetakRentangLembar()" class="btn btn-primary" id="btnCetakBatch" style="font-size:13px;padding:9px 18px;font-weight:800">
                    🖨️ Cetak Lembar 1 s/d 5 (75 Label)
                </button>
            </div>
        </div>

        <!-- STATS & KEMAJUAN PENCETAKAN -->
        <div class="stats-banner">
            <div class="stat-item">
                <span>Belum Dicetak:</span>
                <span class="stat-pill pill-unprinted" id="statUnprinted">0 Label</span>
                <span style="font-size:11px;color:#0284c7;font-weight:700" id="statUnprintedSheets">(~0 Lembar)</span>
            </div>
            <div class="stat-item">
                <span>Sudah Dicetak:</span>
                <span class="stat-pill pill-printed" id="statPrinted">0 Label</span>
                <span style="font-size:11px;color:#166534;font-weight:700" id="statPrintedSheets">(~0 Lembar)</span>
            </div>
            <div class="stat-item">
                <span>Total Koleksi:</span>
                <span class="stat-pill pill-total" id="statTotal"><?= count($labels) ?> Label</span>
                <span style="font-size:11px;color:#475569;font-weight:700">(Total: <?= $totalSheetsGlobal ?> Lembar A4 @ 15 Label)</span>
            </div>
            <div style="margin-left:auto;font-size:12px;color:#10b981;font-weight:700;display:flex;align-items:center;gap:6px">
                <span>⚡ Format Hemat &amp; Presisi (15 Label per Kertas A4)</span>
            </div>
        </div>

        <!-- TAB NAVIGASI STATUS CETAK -->
        <div class="tab-nav">
            <button class="tab-btn active" id="tabUnprinted" onclick="setTabFilter('unprinted')">
                ⏳ Belum Dicetak (<span id="tabCountUnprinted">0</span>)
            </button>
            <button class="tab-btn" id="tabPrinted" onclick="setTabFilter('printed')">
                ✅ Sudah Dicetak (<span id="tabCountPrinted">0</span>)
            </button>
            <button class="tab-btn" id="tabAll" onclick="setTabFilter('all')">
                📋 Semua Label (<span id="tabCountAll"><?= count($labels) ?></span>)
            </button>
        </div>

        <!-- KONTROL PENCARIAN & KATEGORI -->
        <div class="toolbar-filter">
            <div class="filter-controls">
                <input type="text" id="filterKeyword" class="filter-input" placeholder="🔍 Cari judul, penulis, barcode (BK-...)..." oninput="filterLabels()">
                <select id="filterModeCetak" class="filter-select" onchange="filterLabels()" style="background:#e0f2fe;color:#0369a1;border-color:#7dd3fc">
                    <option value="semua_stok" selected>📦 Per Eksemplar Sesuai Stok (Barcode Unik)</option>
                    <option value="per_judul">📄 1 Label Per Judul Saja</option>
                </select>
                <select id="filterKategori" class="filter-select" onchange="filterLabels()">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline" style="padding:7px 11px;font-size:12px" onclick="pilihSemuaLabel(true)">✓ Centang Semua</button>
                <button class="btn btn-outline" style="padding:7px 11px;font-size:12px" onclick="pilihSemuaLabel(false)">✕ Kosongkan</button>
            </div>
            <div style="font-size:13px;color:#64748b;font-weight:600">
                Menampilkan <strong id="lblCount" style="color:#0284c7">0</strong> label pada tampilan layar
            </div>
        </div>
    </div>

    <!-- Grid Label Layar (Dimuat bertahap secara halus) -->
    <div class="labels-grid" id="labelsGrid"></div>

    <!-- Tombol & Kontrol Muat Lebih Banyak (Hidden saat print) -->
    <div id="loadMoreSection" class="no-print" style="margin-top:24px;text-align:center;padding:18px;background:white;border-radius:14px;border:1.5px solid #e2e8f0;box-shadow:0 1px 3px rgba(0,0,0,0.04)">
        <div id="loadStatusText" style="font-size:13px;color:#64748b;font-weight:600;margin-bottom:12px">
            Menampilkan <strong id="bottomCount" style="color:#0284c7">0</strong> dari <strong id="bottomTotal">0</strong> label
        </div>
        <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap">
            <button id="btnLoadMore" onclick="renderNextBatch(30)" class="btn btn-outline" style="border-color:#0284c7;color:#0284c7;background:#f0f9ff;font-weight:700">
                ➕ Tampilkan 30 Label Berikutnya (2 Lembar)
            </button>
            <button onclick="cetakRentangLembar()" class="btn btn-primary" style="font-weight:700">
                🖨️ Cetak Lembar Pilihan Sekarang
            </button>
        </div>
    </div>

    <!-- Sentinel untuk auto-load saat scroll mendekati bawah -->
    <div id="scrollSentinel" style="height:30px;margin-top:10px"></div>

    <script>
        // Data seluruh eksemplar buku dari database
        const ALL_LABELS = <?= json_encode($labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        
        // Konstanta Jumlah Label per 1 Lembar Kertas A4 (3 Kolom x 5 Baris)
        const LABELS_PER_SHEET = 15;

        // Kunci penyimpanan status di browser local storage (persisten dan instan)
        const STORAGE_KEY = 'perpustakaan_smkn1_printed_labels_v2';

        function loadPrintedSet() {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                return raw ? new Set(JSON.parse(raw)) : new Set();
            } catch (e) {
                return new Set();
            }
        }

        function savePrintedSet() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(Array.from(printedCodesSet)));
            } catch (e) {
                console.error("Gagal menyimpan riwayat cetak ke localStorage", e);
            }
        }

        let printedCodesSet = loadPrintedSet();
        let currentTab = 'unprinted';
        let filteredLabels = [];
        let renderedCount = 0;
        const BATCH_SIZE = 30; // Muat 30 kartu (2 lembar) per scroll di layar
        let isRendering = false;
        const unselectedCodes = new Set();

        function esc(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function showToast(msg, icon = '✅') {
            const toast = document.getElementById('toastBox');
            const msgEl = document.getElementById('toastMsg');
            const iconEl = document.getElementById('toastIcon');
            if (!toast) return;

            msgEl.textContent = msg;
            iconEl.textContent = icon;
            toast.style.display = 'flex';

            clearTimeout(window._toastTimer);
            window._toastTimer = setTimeout(function() {
                toast.style.display = 'none';
            }, 5500);
        }

        function getTotalSheets() {
            return Math.max(1, Math.ceil(filteredLabels.length / LABELS_PER_SHEET));
        }

        function handlePageRangeChange(source) {
            const total = getTotalSheets();
            const inputStart = document.getElementById('inputStartPage');
            const inputEnd = document.getElementById('inputEndPage');
            
            let start = parseInt(inputStart.value) || 1;
            let end = parseInt(inputEnd.value) || start;

            if (start < 1) start = 1;
            if (start > total) start = total;

            if (source === 'start') {
                end = Math.min(start + 4, total); // Otomatis rentang 5 lembar (75 label)
                inputEnd.value = end;
            }

            if (end < start) end = start;
            if (end > total) end = total;

            inputStart.value = start;
            inputEnd.value = end;

            updateRangeUI(start, end, total);
        }

        function updateRangeUI(start, end, total) {
            const count = end - start + 1;
            const startLabel = (start - 1) * LABELS_PER_SHEET + 1;
            const endLabel = Math.min(end * LABELS_PER_SHEET, filteredLabels.length);
            const totalLabels = Math.max(0, endLabel - startLabel + 1);

            const summaryEl = document.getElementById('pageRangeLabelSummary');
            if (summaryEl) {
                if (start === end) {
                    summaryEl.innerHTML = '👉 Mencetak <strong>Lembar ' + start + ' Saja</strong> (' + totalLabels + ' Label: #' + startLabel + ' s/d #' + endLabel + ')';
                } else {
                    summaryEl.innerHTML = '👉 Mencetak <strong>' + count + ' Lembar</strong> (' + totalLabels + ' Label: Lembar ' + start + ' s/d ' + end + ', Label #' + startLabel + ' s/d #' + endLabel + ')';
                }
            }

            const btn = document.getElementById('btnCetakBatch');
            if (btn) {
                if (start === end) {
                    btn.innerHTML = '🖨️ Cetak Lembar ' + start + ' (' + totalLabels + ' Label)';
                } else {
                    btn.innerHTML = '🖨️ Cetak Lembar ' + start + ' s/d ' + end + ' (' + totalLabels + ' Label)';
                }
            }
        }

        function stepPageRange(delta) {
            const total = getTotalSheets();
            const inputStart = document.getElementById('inputStartPage');
            const inputEnd = document.getElementById('inputEndPage');

            let curStart = parseInt(inputStart.value) || 1;
            let curEnd = parseInt(inputEnd.value) || curStart;
            let span = Math.max(1, curEnd - curStart + 1);

            let newStart = curStart + delta;
            if (newStart < 1) newStart = 1;
            if (newStart > total) newStart = total;

            let newEnd = Math.min(newStart + span - 1, total);

            inputStart.value = newStart;
            inputEnd.value = newEnd;

            updateRangeUI(newStart, newEnd, total);
        }

        function lompatKeLembarBelumDicetak() {
            let firstUnprintedIndex = -1;
            for (let i = 0; i < filteredLabels.length; i++) {
                if (!printedCodesSet.has(filteredLabels[i].copy_code)) {
                    firstUnprintedIndex = i;
                    break;
                }
            }

            const total = getTotalSheets();
            if (firstUnprintedIndex === -1) {
                alert('Semua label pada tampilan ini sudah selesai dicetak!\nBuka tab "Sudah Dicetak" atau gunakan "Reset Riwayat" jika ingin mencetak ulang.');
                return;
            }

            const targetSheet = Math.floor(firstUnprintedIndex / LABELS_PER_SHEET) + 1;
            const inputStart = document.getElementById('inputStartPage');
            const inputEnd = document.getElementById('inputEndPage');

            inputStart.value = targetSheet;
            inputEnd.value = Math.min(targetSheet + 4, total);

            updateRangeUI(targetSheet, parseInt(inputEnd.value), total);
            showToast('Lompat ke Lembar ' + targetSheet + ' (belum dicetak)!', '⚡');
        }

        function setLembarAwal(page) {
            const total = getTotalSheets();
            const inputStart = document.getElementById('inputStartPage');
            const inputEnd = document.getElementById('inputEndPage');
            let p = Math.max(1, Math.min(parseInt(page) || 1, total));
            inputStart.value = p;
            inputEnd.value = Math.min(p + 4, total);
            updateRangeUI(p, parseInt(inputEnd.value), total);
            showToast('Diatur siap mencetak mulai Lembar ' + p + ' s/d ' + inputEnd.value + '!', '⏩');
        }

        function tandaiLembar1Sampai10Selesai() {
            const count = Math.min(150, ALL_LABELS.length);
            for (let i = 0; i < count; i++) {
                printedCodesSet.add(ALL_LABELS[i].copy_code);
            }
            savePrintedSet();
            setLembarAwal(11);
            filterLabels();
            showToast('Berhasil! Lembar 1 s/d 10 (150 label) ditandai sudah dicetak. Siap lanjut Lembar 11!', '✅');
        }

        function setTabFilter(tab) {
            currentTab = tab;
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            if (tab === 'unprinted') document.getElementById('tabUnprinted').classList.add('active');
            else if (tab === 'printed') document.getElementById('tabPrinted').classList.add('active');
            else if (tab === 'all') document.getElementById('tabAll').classList.add('active');

            filterLabels();
        }

        function parseCallNumber(callNo, idVal) {
            const raw = (callNo || '').trim();
            if (!raw) {
                return { top: 'ID: ' + idVal, bottom: '' };
            }
            const matchC = raw.match(/([Cc]\s*\.\s*\d+.*)/);
            if (matchC) {
                const top = raw.substring(0, matchC.index).trim();
                const bottom = matchC[1].trim();
                return { top: top || raw, bottom: bottom };
            }
            const parts = raw.split(/\s+/);
            if (parts.length >= 2) {
                return { top: parts[0], bottom: parts.slice(1).join(' ') };
            }
            return { top: raw, bottom: '' };
        }

        // Buat DOM Element kartu label
        function createCardElement(lbl, isForPrint = false, sheetNumber = null) {
            const card = document.createElement('div');
            card.className = 'label-card';
            card.setAttribute('data-code', lbl.copy_code);
            card.setAttribute('data-id', lbl.id);
            card.setAttribute('data-copy', lbl.copy_number);

            const isPrinted = printedCodesSet.has(lbl.copy_code);
            if (isPrinted && !isForPrint) {
                card.classList.add('is-printed-card');
            }

            const isChecked = !unselectedCodes.has(lbl.copy_code);
            if (!isChecked && !isForPrint) {
                card.classList.add('hidden-by-selection');
            }

            const callObj = parseCallNumber(lbl.call_number, lbl.id);
            const copyPad = String(lbl.copy_number).padStart(2, '0');
            const totalPad = String(lbl.total_copies || 1).padStart(2, '0');
            const eksVal = copyPad + '/' + totalPad;

            const penulis = lbl.penulis || 'Penulis Umum';
            const kategori = lbl.kategori || 'Umum';

            const statusBadgeHtml = isPrinted
                ? '<span class="badge-status-printed" id="badge-' + esc(lbl.copy_code) + '">✅ Sudah Dicetak</span>'
                : '<span class="badge-status-unprinted" id="badge-' + esc(lbl.copy_code) + '">⏳ Belum Dicetak</span>';

            const toggleActionText = isPrinted ? '↩️ Jadikan Belum Dicetak' : '✓ Tandai Sudah Dicetak';

            const actionFooterHtml = isForPrint ? '' :
                '<div class="card-actions no-print">' +
                    '<div style="display:flex;align-items:center;gap:6px">' +
                        '<label style="cursor:pointer;display:inline-flex;align-items:center;gap:4px" title="Centang untuk dipilih">' +
                            '<input type="checkbox" class="cb-label" ' + (isChecked ? 'checked' : '') + ' onchange="toggleLabelCheck(this)">' +
                            '<span style="font-size:10px;font-weight:600;color:#64748b">Pilih</span>' +
                        '</label>' +
                        statusBadgeHtml +
                    '</div>' +
                    '<div style="display:flex;gap:6px">' +
                        '<button type="button" class="btn btn-outline" style="padding:3px 8px;font-size:10px" onclick="togglePrintStatusSingle(\'' + esc(lbl.copy_code) + '\')">' + toggleActionText + '</button>' +
                        '<button type="button" class="btn btn-primary" style="padding:3px 8px;font-size:10px" onclick="cetakSatuKartu(\'' + esc(lbl.copy_code) + '\')">🖨️ Cetak Ini</button>' +
                    '</div>' +
                '</div>';

            const uniqueId = (isForPrint ? 'print-qr-' : 'qr-') + lbl.id + '-' + lbl.copy_number + '-' + Math.floor(Math.random()*100000);

            card.innerHTML = 
                '<div class="label-header">' +
                    '<div class="header-col-left">' +
                        '<div class="brand-line">SMKN 1</div>' +
                        '<div class="brand-line">KETAPANG</div>' +
                    '</div>' +
                    '<div class="header-col-mid">' +
                        '<div class="eks-title">Eks.</div>' +
                        '<div class="eks-val">' + esc(eksVal) + '</div>' +
                    '</div>' +
                    '<div class="header-col-right">' +
                        '<div class="call-top">' + esc(callObj.top) + '</div>' +
                        (callObj.bottom ? '<div class="call-bottom">' + esc(callObj.bottom) + '</div>' : '') +
                    '</div>' +
                '</div>' +
                '<div class="book-info">' +
                    '<div class="book-title" title="' + esc(lbl.judul) + '">' + esc(lbl.judul) + '</div>' +
                    '<div class="book-meta">' + esc(penulis) + ' • ' + esc(kategori) + '</div>' +
                '</div>' +
                '<div class="code-container">' +
                    '<div class="barcode-wrap">' +
                        '<svg class="barcode-item" data-code="' + esc(lbl.copy_code) + '"></svg>' +
                        '<div class="barcode-text">' + esc(lbl.copy_code) + '</div>' +
                    '</div>' +
                    '<div class="qrcode-wrap" id="' + uniqueId + '" data-qr="' + esc(lbl.copy_code) + '"></div>' +
                '</div>' +
                actionFooterHtml;

            return card;
        }

        // Render Barcode Code 128 & QR Code
        function initCodesForNewCards(cards, isForPrint = false) {
            cards.forEach(function(card) {
                card.setAttribute('data-rendered', '1');
                const code = card.getAttribute('data-code');

                // Render Barcode Code 128
                const svg = card.querySelector('.barcode-item');
                if (svg && typeof JsBarcode !== 'undefined') {
                    try {
                        JsBarcode(svg, code, {
                            format: "CODE128",
                            width: 1.35,
                            height: isForPrint ? 32 : 38,
                            displayValue: false,
                            margin: 0,
                            lineColor: "#000000"
                        });
                    } catch (e) {
                        console.error("JsBarcode error for " + code, e);
                    }
                }

                // Render QR Code
                const qrBox = card.querySelector('.qrcode-wrap');
                if (qrBox && typeof QRCode !== 'undefined') {
                    try {
                        qrBox.innerHTML = '';
                        const qrSize = isForPrint ? 42 : 44;
                        new QRCode(qrBox, {
                            text: code,
                            width: qrSize,
                            height: qrSize,
                            colorDark: "#000000",
                            colorLight: "#ffffff",
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    } catch (e) {
                        console.error("QRCode error for " + code, e);
                    }
                }
            });
        }

        // Render batch kartu pada layar (screen preview)
        function renderNextBatch(size) {
            if (isRendering) return;
            if (renderedCount >= filteredLabels.length) return;

            isRendering = true;
            const batchSize = size || BATCH_SIZE;
            const grid = document.getElementById('labelsGrid');
            const nextIndex = Math.min(renderedCount + batchSize, filteredLabels.length);
            const fragment = document.createDocumentFragment();
            const newCards = [];

            for (let i = renderedCount; i < nextIndex; i++) {
                const sheetNumber = Math.floor(i / LABELS_PER_SHEET) + 1;
                const card = createCardElement(filteredLabels[i], false, sheetNumber);
                fragment.appendChild(card);
                newCards.push(card);
            }

            grid.appendChild(fragment);
            initCodesForNewCards(newCards, false);

            renderedCount = nextIndex;
            updateCountUI();
            isRendering = false;
        }

        // Filter dan Hitung Ulang Data
        function filterLabels() {
            const kw = (document.getElementById('filterKeyword').value || '').toLowerCase().trim();
            const kat = (document.getElementById('filterKategori').value || '').trim();
            const mode = (document.getElementById('filterModeCetak') ? document.getElementById('filterModeCetak').value : 'semua_stok');

            let globalUnprinted = 0;
            let globalPrinted = 0;
            ALL_LABELS.forEach(function(lbl) {
                if (printedCodesSet.has(lbl.copy_code)) globalPrinted++;
                else globalUnprinted++;
            });

            document.getElementById('statUnprinted').textContent = globalUnprinted + ' Label';
            document.getElementById('statUnprintedSheets').textContent = '(~' + Math.ceil(globalUnprinted / LABELS_PER_SHEET) + ' Lembar)';
            document.getElementById('statPrinted').textContent = globalPrinted + ' Label';
            document.getElementById('statPrintedSheets').textContent = '(~' + Math.ceil(globalPrinted / LABELS_PER_SHEET) + ' Lembar)';
            document.getElementById('tabCountUnprinted').textContent = globalUnprinted;
            document.getElementById('tabCountPrinted').textContent = globalPrinted;
            document.getElementById('tabCountAll').textContent = ALL_LABELS.length;

            filteredLabels = ALL_LABELS.filter(function(lbl) {
                const matchKw = !kw || 
                    lbl.judul.toLowerCase().indexOf(kw) !== -1 || 
                    lbl.penulis.toLowerCase().indexOf(kw) !== -1 || 
                    lbl.copy_code.toLowerCase().indexOf(kw) !== -1 ||
                    lbl.code.toLowerCase().indexOf(kw) !== -1 ||
                    (lbl.call_number && lbl.call_number.toLowerCase().indexOf(kw) !== -1);
                
                const matchKat = !kat || lbl.kategori === kat;
                const matchMode = (mode === 'semua_stok') || (parseInt(lbl.copy_number) === 1);

                const isPrinted = printedCodesSet.has(lbl.copy_code);
                let matchTab = true;
                if (currentTab === 'unprinted') {
                    matchTab = !isPrinted;
                } else if (currentTab === 'printed') {
                    matchTab = isPrinted;
                }

                return matchKw && matchKat && matchMode && matchTab;
            });

            // Update batas max input halaman
            const total = getTotalSheets();
            const inputStart = document.getElementById('inputStartPage');
            const inputEnd = document.getElementById('inputEndPage');
            if (inputStart) inputStart.max = total;
            if (inputEnd) inputEnd.max = total;

            handlePageRangeChange('render');

            // Reset tampilan grid layar
            const grid = document.getElementById('labelsGrid');
            if (grid) grid.innerHTML = '';
            renderedCount = 0;

            if (filteredLabels.length === 0) {
                let emptyMsg = 'Tidak ada label buku yang sesuai dengan filter.';
                if (currentTab === 'unprinted') {
                    emptyMsg = '🎉 Hebat! Semua label pada kategori ini sudah selesai dicetak. Buka tab "Sudah Dicetak" jika ingin melihat atau mencetak ulang.';
                } else if (currentTab === 'printed') {
                    emptyMsg = 'Belum ada label yang dicetak. Buka tab "Belum Dicetak" lalu pilih lembar yang ingin dicetak.';
                }
                grid.innerHTML = '<div style="grid-column:1/-1;background:white;padding:40px 20px;border-radius:14px;text-align:center;color:#64748b;border:1.5px dashed #cbd5e1;font-weight:600">' + emptyMsg + '</div>';
                updateCountUI();
                return;
            }

            renderNextBatch(BATCH_SIZE);
        }

        function updateCountUI() {
            const total = filteredLabels.length;
            const elTop = document.getElementById('lblCount');
            const elBot = document.getElementById('bottomCount');
            const elBotTot = document.getElementById('bottomTotal');
            const btnMore = document.getElementById('btnLoadMore');

            if (elTop) elTop.textContent = renderedCount;
            if (elBot) elBot.textContent = renderedCount;
            if (elBotTot) elBotTot.textContent = total;

            const isDone = (renderedCount >= total);
            if (btnMore) {
                btnMore.style.display = isDone ? 'none' : 'inline-flex';
                btnMore.textContent = '➕ Tampilkan 30 Label Berikutnya (Sisa ' + (total - renderedCount) + ')';
            }
        }

        // =========================================================================
        // FITUR UTAMA: CETAK RENTANG LEMBAR (1 LEMBAR = 15 LABEL)
        // =========================================================================
        function cetakRentangLembar() {
            const total = getTotalSheets();
            const inputStart = document.getElementById('inputStartPage');
            const inputEnd = document.getElementById('inputEndPage');

            const startSheet = Math.max(1, Math.min(parseInt(inputStart.value) || 1, total));
            const endSheet = Math.max(startSheet, Math.min(parseInt(inputEnd.value) || startSheet, total));
            const sheetCount = endSheet - startSheet + 1;

            const startIndex = (startSheet - 1) * LABELS_PER_SHEET;
            const endIndex = Math.min(endSheet * LABELS_PER_SHEET, filteredLabels.length);
            const targetBatch = filteredLabels.slice(startIndex, endIndex);

            if (targetBatch.length === 0) {
                alert('Tidak ada label pada rentang lembar yang dipilih.');
                return;
            }

            const printContainer = document.getElementById('printContainer');
            printContainer.innerHTML = '';
            const cardsToInit = [];

            for (let s = startSheet; s <= endSheet; s++) {
                const sIndex = (s - 1) * LABELS_PER_SHEET;
                const eIndex = Math.min(s * LABELS_PER_SHEET, filteredLabels.length);
                const sheetBatch = filteredLabels.slice(sIndex, eIndex);

                if (sheetBatch.length > 0) {
                    const sheetDiv = document.createElement('div');
                    sheetDiv.className = 'print-sheet';

                    sheetBatch.forEach(lbl => {
                        const card = createCardElement(lbl, true, s);
                        sheetDiv.appendChild(card);
                        cardsToInit.push(card);
                    });

                    printContainer.appendChild(sheetDiv);
                }
            }

            initCodesForNewCards(cardsToInit, true);

            // Tandai seluruh kode dalam rentang lembar ini sebagai SUDAH DICETAK
            targetBatch.forEach(lbl => {
                printedCodesSet.add(lbl.copy_code);
            });
            savePrintedSet();

            // Panggil dialog print
            setTimeout(function() {
                window.print();

                setTimeout(function() {
                    printContainer.innerHTML = '';
                    filterLabels();

                    // Otomatis majukan rentang lembar ke batch berikutnya
                    const nextStart = endSheet + 1;
                    if (nextStart <= total) {
                        inputStart.value = nextStart;
                        inputEnd.value = Math.min(nextStart + (sheetCount - 1), total);
                        updateRangeUI(nextStart, parseInt(inputEnd.value), total);
                    }

                    const sisa = ALL_LABELS.length - printedCodesSet.size;
                    const sisaLembar = Math.ceil(sisa / LABELS_PER_SHEET);
                    showToast('✅ Berhasil mencetak Lembar ' + startSheet + ' s/d ' + endSheet + ' (' + targetBatch.length + ' label)! Pengaturan otomatis dimajukan ke Lembar ' + (endSheet + 1) + '.', '🖨️');
                }, 400);
            }, 120);
        }

        // Cetak 1 KARTU SAJA
        function cetakSatuKartu(code) {
            const lbl = ALL_LABELS.find(l => l.copy_code === code);
            if (!lbl) return;

            const printContainer = document.getElementById('printContainer');
            printContainer.innerHTML = '';

            const sheetDiv = document.createElement('div');
            sheetDiv.className = 'print-sheet';
            const card = createCardElement(lbl, true);
            sheetDiv.appendChild(card);
            printContainer.appendChild(sheetDiv);

            initCodesForNewCards([card], true);

            printedCodesSet.add(code);
            savePrintedSet();

            setTimeout(function() {
                window.print();
                setTimeout(function() {
                    printContainer.innerHTML = '';
                    filterLabels();
                    showToast('Label ' + code + ' selesai dicetak!', '🖨️');
                }, 400);
            }, 100);
        }

        // Toggle Status Cetak Per Kartu Manual
        function togglePrintStatusSingle(code) {
            if (printedCodesSet.has(code)) {
                printedCodesSet.delete(code);
                showToast('Status label ' + code + ' dikembalikan ke antrean: Belum Dicetak.', '⏳');
            } else {
                printedCodesSet.add(code);
                showToast('Status label ' + code + ' ditandai: Sudah Dicetak.', '✅');
            }
            savePrintedSet();
            filterLabels();
        }

        // Konfirmasi Reset Riwayat Cetak
        function konfirmasiResetRiwayat() {
            const konfirmasi = confirm(
                "APAKAH ANDA YAKIN INGIN MERESET RIWAYAT CETAK?\n\n" +
                "Semua label (" + printedCodesSet.size + " yang sudah dicetak) akan dikembalikan ke status 'Belum Dicetak'.\n\n" +
                "Klik OK untuk mereset, atau Batal untuk membatalkan."
            );
            if (konfirmasi) {
                printedCodesSet.clear();
                savePrintedSet();
                filterLabels();
                showToast('Riwayat cetak berhasil direset! Semua label siap dicetak dari awal.', '🔄');
            }
        }

        // Toggle centang label
        function toggleLabelCheck(cb) {
            const card = cb.closest('.label-card');
            if (!card) return;
            const code = card.getAttribute('data-code');
            if (cb.checked) {
                card.classList.remove('hidden-by-selection');
                if (code) unselectedCodes.delete(code);
            } else {
                card.classList.add('hidden-by-selection');
                if (code) unselectedCodes.add(code);
            }
        }

        // Centang Semua / Kosongkan Pilihan
        function pilihSemuaLabel(checked) {
            if (checked) {
                unselectedCodes.clear();
            } else {
                filteredLabels.forEach(function(lbl) {
                    unselectedCodes.add(lbl.copy_code);
                });
            }

            document.querySelectorAll('#labelsGrid .label-card').forEach(function(card) {
                const cb = card.querySelector('.cb-label');
                if (cb) {
                    cb.checked = checked;
                    if (checked) {
                        card.classList.remove('hidden-by-selection');
                    } else {
                        card.classList.add('hidden-by-selection');
                    }
                }
            });
        }

        // Observer Infinite Scroll untuk Tampilan Layar
        document.addEventListener('DOMContentLoaded', function() {
            filterLabels();

            const sentinel = document.getElementById('scrollSentinel');
            if ('IntersectionObserver' in window && sentinel) {
                const observer = new IntersectionObserver(function(entries) {
                    if (entries[0].isIntersecting && renderedCount < filteredLabels.length && !isRendering) {
                        renderNextBatch(BATCH_SIZE);
                    }
                }, { rootMargin: '300px' });
                observer.observe(sentinel);
            }
        });

        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            if (renderedCount === 0) {
                filterLabels();
            }
        }
    </script>
</body>
</html>
