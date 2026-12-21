<?php
// cetak_kartu_siswa.php — Halaman Cetak Barcode & Kartu Anggota Siswa
if (file_exists(__DIR__ . '/koneksi.php')) {
    require_once __DIR__ . '/koneksi.php';
} elseif (file_exists(__DIR__ . '/../koneksi.php')) {
    require_once __DIR__ . '/../koneksi.php';
} else {
    require_once 'koneksi.php';
}
require_once __DIR__ . '/member_code_helper.php';
ensureKodeAnggotaColumn($conn);

$singleId = intval($_GET['id'] ?? $_GET['user_id'] ?? 0);
$presetKelas = strtolower(trim($_GET['kelas'] ?? ''));
$showAllMode = (($_GET['all'] ?? '') === '1');
$autoPrint   = (($_GET['autoprint'] ?? '') === '1');

$where = "WHERE role IN ('siswa', 'guru')
          AND username NOT IN ('Nama', 'NISN / NIS', 'Sakit', 'Izin', 'Alpa', 'curl_test_user')
          AND username NOT LIKE 'speed_user_%'
          AND username NOT LIKE ': %Orang%'
          AND username NOT REGEXP '^[0-9]{9,10} / [0-9]+$'";
$params = [];
$types = "";

if ($singleId > 0) {
    $where .= " AND id = ?";
    $params[] = $singleId;
    $types .= "i";
}

$sql = "SELECT id, kode_anggota, username, email, role, nisn, nis, kelas, jurusan, tempat_lahir, tanggal_lahir, foto_profil 
        FROM users 
        $where 
        ORDER BY (role = 'siswa') DESC, (kelas LIKE 'X %') DESC, kode_anggota ASC, username ASC";
$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$bulanIndo = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni',
    '07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'
];

$students = [];
$jurusanList = [];
$kelasList = [];
$countKelas10 = 0;

while ($row = mysqli_fetch_assoc($res)) {
    $row['member_code'] = formatMemberCodeFromRow($row);
    $row['barcode_val'] = $row['member_code'];

    $kRaw = trim($row['kelas'] ?? '');
    $jRaw = trim($row['jurusan'] ?? '');
    $isKelas10 = ($row['role'] === 'siswa' && preg_match('/^(X|10)(\s|$)/i', $kRaw));
    if ($isKelas10) {
        $countKelas10++;
        $row['grade_group'] = '10';
        $row['display_kelas'] = $kRaw;
    } elseif ($kRaw === 'XI') {
        $row['grade_group'] = '11';
        $row['display_kelas'] = 'XI';
    } elseif ($kRaw === 'XII') {
        $row['grade_group'] = '12';
        $row['display_kelas'] = 'XII';
    } else {
        $row['grade_group'] = '';
        $row['display_kelas'] = $kRaw;
    }

    // Format T.T.L (Tempat, Tanggal Lahir)
    $tmpLhr = trim($row['tempat_lahir'] ?? '');
    $tglLhr = trim($row['tanggal_lahir'] ?? '');
    $ttlStr = '';
    if ($tglLhr && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tglLhr, $tm)) {
        $tglFmt = intval($tm[3]) . ' ' . ($bulanIndo[$tm[2]] ?? $tm[2]) . ' ' . $tm[1];
        $ttlStr = $tmpLhr ? ($tmpLhr . ', ' . $tglFmt) : $tglFmt;
    } elseif ($tmpLhr) {
        $ttlStr = $tmpLhr;
    }
    $row['ttl_formatted'] = $ttlStr;

    $students[] = $row;

    if ($jRaw && !in_array($jRaw, $jurusanList)) $jurusanList[] = $jRaw;
    if ($row['display_kelas'] && !in_array($row['display_kelas'], $kelasList)) $kelasList[] = $row['display_kelas'];
}
sort($jurusanList);
sort($kelasList);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu & Barcode Siswa — Perpustakaan SMKN 1 Ketapang</title>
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
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 24px;
        }
        .header-toolbar {
            background: white;
            border-radius: 14px;
            padding: 18px 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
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
            gap: 10px;
        }
        .header-title p {
            font-size: 13px;
            color: #64748b;
            margin-top: 2px;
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
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all .2s;
        }
        .btn-primary { background: #0284c7; color: white; }
        .btn-primary:hover { background: #0369a1; }
        .btn-outline { background: white; border: 1.5px solid #cbd5e1; color: #334155; }
        .btn-outline:hover { background: #f8fafc; border-color: #94a3b8; }
        
        .toolbar-filter {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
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
        .filter-input:focus { border-color: #0284c7; }
        .filter-select {
            padding: 8px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
            background: #fff;
            outline: none;
        }

        /* GRID KARTU SISWA (DEPAN & BELAKANG BERDAMPINGAN) */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(520px, 1fr));
            gap: 20px;
            justify-items: center;
        }

        /* CARD ANGGOTA PERPUSTAKAAN — 2 SISI (DEPAN | BELAKANG) */
        .member-card {
            width: 100%;
            max-width: 560px;
            background: #f5f5f4;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
            page-break-inside: avoid;
            display: flex;
            flex-direction: row;
            position: relative;
            transition: all .2s;
            color: #111827;
        }
        .member-card:hover {
            box-shadow: 0 10px 26px rgba(249,115,22,0.18);
            border-color: #fb923c;
        }
        .member-card.hidden-by-filter,
        .member-card.hidden-by-selection,
        .member-card.hidden-by-slide {
            display: none !important;
        }
        .card-front,
        .card-back {
            width: 50%;
            flex: 0 0 50%;
            display: flex;
            flex-direction: column;
            position: relative;
            background: #f5f5f4;
        }
        .card-back {
            border-left: 1.5px dashed #94a3b8;
        }
        @media (max-width: 580px) {
            .cards-grid {
                grid-template-columns: 1fr;
            }
            .member-card {
                flex-direction: column;
                max-width: 300px;
            }
            .card-front,
            .card-back {
                width: 100%;
                flex: 1 1 auto;
            }
            .card-back {
                border-left: none;
                border-top: 1.5px dashed #94a3b8;
            }
        }

        /* SLIDE & PAGINATION BAR */
        .slide-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .slide-nav-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-slide {
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
            color: #0369a1;
            font-weight: 700;
            font-size: 13px;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all .15s ease;
        }
        .btn-slide:hover:not(:disabled) {
            background: #e0f2fe;
            border-color: #0284c7;
            color: #0284c7;
            transform: translateY(-1px);
        }
        .btn-slide:disabled {
            opacity: 0.45;
            cursor: not-allowed;
            background: #f1f5f9;
            border-color: #e2e8f0;
            color: #94a3b8;
        }
        .slide-pill-badge {
            background: #0284c7;
            color: white;
            font-weight: 800;
            font-size: 13px;
            padding: 6px 14px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            box-shadow: 0 2px 6px rgba(2,132,199,0.25);
        }
        .slide-dots-container {
            display: flex;
            align-items: center;
            gap: 4px;
            overflow-x: auto;
            max-width: 360px;
            padding: 2px 4px;
        }
        .slide-dot-btn {
            min-width: 34px;
            height: 34px;
            padding: 0 8px;
            border-radius: 8px;
            border: 1.5px solid #e2e8f0;
            background: #fff;
            color: #475569;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all .15s;
        }
        .slide-dot-btn:hover {
            border-color: #0284c7;
            color: #0284c7;
        }
        .slide-dot-btn.active {
            background: #0284c7;
            color: white;
            border-color: #0284c7;
            box-shadow: 0 2px 6px rgba(2,132,199,0.3);
        }
        .slide-status-info {
            font-size: 13px;
            color: #64748b;
            font-weight: 600;
        }
        .slide-status-info strong {
            color: #0284c7;
        }
        .cards-grid.slide-transition {
            animation: slideFadeIn .3s ease-out;
        }
        @keyframes slideFadeIn {
            from {
                opacity: 0;
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card-checkbox {
            position: absolute;
            top: 6px;
            right: 6px;
            z-index: 20;
            width: 17px;
            height: 17px;
            cursor: pointer;
            accent-color: #f97316;
        }

        /* TOP STRIP & ORANGE HEADER */
        .card-top-strip {
            position: relative;
            height: 22px;
            background: #f5f5f4;
            overflow: hidden;
        }
        .card-top-pill {
            position: absolute;
            top: 4px;
            left: -6px;
            width: 108px;
            height: 14px;
            background: #f97316;
            border-radius: 0 999px 999px 0;
            display: flex;
            align-items: center;
            gap: 5px;
            padding-left: 12px;
        }
        .card-top-pill span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #facc15;
            display: block;
        }
        .card-top-grey-dots {
            position: absolute;
            top: 3px;
            right: 8px;
            width: 96px;
            height: 18px;
            background-image: radial-gradient(#9ca3af 1.4px, transparent 1.4px);
            background-size: 7px 6px;
            opacity: 0.7;
        }

        .card-header-band {
            position: relative;
            background: #f97316;
            color: #ffffff;
            padding: 14px 12px 12px;
            margin: 0;
            border-radius: 0 0 10px 10px;
            text-align: center;
        }
        .card-header-yellow-pill {
            position: absolute;
            top: 0;
            left: -4px;
            width: 56px;
            height: 18px;
            background: #facc15;
            border-radius: 0 999px 999px 0;
        }
        .card-header-diamonds {
            position: absolute;
            top: 5px;
            left: 58px;
            display: flex;
            gap: 4px;
        }
        .card-header-diamonds span {
            width: 5px;
            height: 5px;
            background: #facc15;
            transform: rotate(45deg);
            display: block;
        }
        .card-header-logo-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 4px;
            margin-bottom: 5px;
        }
        .card-header-logo-row img {
            height: 32px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 1px 3px rgba(0,0,0,0.22));
        }
        .card-header-titles .inst-title {
            font-size: 12.5px;
            font-weight: 800;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #ffffff;
            text-shadow: 0 1px 2px rgba(0,0,0,0.18);
            line-height: 1.15;
        }
        .card-header-titles .sub-title {
            font-size: 6.2px;
            font-weight: 600;
            color: #fff7ed;
            letter-spacing: 0.1px;
            line-height: 1.3;
            margin-top: 3px;
            text-transform: uppercase;
        }

        /* TITLE + ORANGE DOTS + PHOTO */
        .card-body {
            position: relative;
            padding: 10px 14px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
        }
        .card-dots-tl {
            position: absolute;
            top: 8px;
            left: 6px;
            width: 28px;
            height: 28px;
            background-image: radial-gradient(#f97316 1.6px, transparent 1.6px);
            background-size: 7px 7px;
        }
        .card-title-text {
            font-size: 12.5px;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: #111827;
            text-transform: uppercase;
            margin-bottom: 8px;
            text-align: center;
        }
        .card-avatar {
            width: 74px;
            height: 92px;
            border: 2px solid #f97316;
            background: #ffffff;
            object-fit: cover;
            display: block;
            margin-bottom: 10px;
            flex-shrink: 0;
        }
        .card-info {
            width: 100%;
            font-size: 9.5px;
            line-height: 1.45;
            color: #111827;
        }
        .card-meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .card-meta-table td {
            padding: 1.5px 0;
            vertical-align: top;
            font-size: 9.5px;
        }
        .card-meta-label {
            width: 60px;
            font-weight: 700;
            color: #1e293b;
            white-space: nowrap;
        }
        .card-meta-sep {
            width: 9px;
            text-align: center;
            font-weight: 700;
            color: #1e293b;
        }
        .card-meta-val {
            font-weight: 700;
            color: #0f172a;
            word-break: break-word;
        }

        /* SISI BELAKANG: TATA TERTIB & BARCODE BESAR */
        .card-back-body {
            padding: 10px 14px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            flex: 1;
        }
        .tata-tertib-title {
            font-size: 11px;
            font-weight: 800;
            text-align: center;
            text-transform: uppercase;
            color: #111827;
            line-height: 1.25;
            margin-bottom: 6px;
        }
        .tata-tertib-list {
            width: 100%;
            padding-left: 13px;
            margin: 0 0 8px;
            font-size: 7.5px;
            line-height: 1.38;
            color: #1e293b;
            text-align: left;
        }
        .tata-tertib-list li {
            margin-bottom: 4px;
        }
        .card-back-barcode {
            width: 100%;
            background: #ffffff;
            border: 1px solid #fed7aa;
            border-radius: 6px;
            padding: 6px 8px;
            text-align: center;
            margin-top: auto;
        }
        .card-back-barcode svg {
            width: 100%;
            max-width: 210px;
            height: 44px;
            display: block;
            margin: 0 auto;
        }
        .barcode-code-text {
            font-family: 'JetBrains Mono', monospace;
            font-size: 9.5px;
            font-weight: 700;
            color: #111827;
            letter-spacing: 2.5px;
            margin-top: 3px;
        }
        .card-back-footer {
            height: 24px;
            background: #f97316;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            font-size: 7.5px;
            font-weight: 700;
            padding: 0 10px;
            margin-top: 4px;
        }
        .card-back-footer span {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }

        /* BOTTOM FOOTER ACCENTS (DEPAN) */
        .card-footer-accent {
            position: relative;
            height: 24px;
            background: #f5f5f4;
            overflow: hidden;
            margin-top: 4px;
        }
        .card-chevrons {
            position: absolute;
            left: 8px;
            bottom: 4px;
            display: flex;
            align-items: center;
        }
        .card-bottom-bar-main {
            position: absolute;
            left: 0;
            bottom: 0;
            width: 36%;
            height: 9px;
            background: #f97316;
            border-radius: 0 4px 0 0;
        }
        .card-bottom-bar-thin {
            position: absolute;
            left: 36%;
            right: 0;
            bottom: 0;
            height: 4px;
            background: #f97316;
        }
        .card-dots-br {
            position: absolute;
            right: 6px;
            bottom: 6px;
            width: 28px;
            height: 18px;
            background-image: radial-gradient(#f97316 1.5px, transparent 1.5px);
            background-size: 7px 6px;
        }

        /* ================= PRINT CSS OPTIMIZATION (2 KOLOM x 2 BARIS = 4 KARTU 2-SISI / HALAMAN A4 LANDSCAPE) ================= */
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
        @media print {
            body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .header-toolbar, .slide-bar, .no-print, .card-checkbox, #printProgressBanner {
                display: none !important;
            }
            .cards-grid {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 8mm 10mm !important;
                justify-items: stretch !important;
            }
            .member-card {
                max-width: none !important;
                width: 100% !important;
                height: 90mm !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 8px !important;
                box-shadow: none !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
                background: #f5f5f4 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .card-front, .card-back {
                background: #f5f5f4 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .card-back {
                border-left: 1.5px dashed #94a3b8 !important;
            }
            .card-top-strip {
                height: 16px !important;
            }
            .card-header-band {
                padding: 8px 8px 7px !important;
                background: #f97316 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .card-header-logo-row {
                margin-top: 2px !important;
                margin-bottom: 3px !important;
            }
            .card-header-logo-row img {
                height: 26px !important;
            }
            .card-header-titles .inst-title {
                font-size: 10.5px !important;
            }
            .card-header-titles .sub-title {
                font-size: 5.2px !important;
            }
            .card-body {
                padding: 6px 10px 4px !important;
            }
            .card-title-text {
                font-size: 10.5px !important;
                margin-bottom: 5px !important;
            }
            .card-avatar {
                width: 60px !important;
                height: 74px !important;
                margin-bottom: 6px !important;
            }
            .card-meta-table td {
                font-size: 8px !important;
                padding: 1px 0 !important;
            }
            .card-meta-label {
                width: 50px !important;
            }
            .card-back-body {
                padding: 6px 10px 4px !important;
            }
            .tata-tertib-title {
                font-size: 9.5px !important;
                margin-bottom: 4px !important;
            }
            .tata-tertib-list {
                font-size: 6.4px !important;
                line-height: 1.32 !important;
                margin-bottom: 4px !important;
                padding-left: 11px !important;
            }
            .tata-tertib-list li {
                margin-bottom: 2.5px !important;
            }
            .card-back-barcode {
                padding: 4px 6px !important;
            }
            .card-back-barcode svg {
                height: 36px !important;
            }
            .barcode-code-text {
                font-size: 8px !important;
                letter-spacing: 2px !important;
            }
            .card-back-footer {
                height: 20px !important;
                font-size: 6.8px !important;
                background: #f97316 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .card-footer-accent {
                height: 20px !important;
            }
            /* Jika mode cetak slide saat ini */
            body.print-current-slide .member-card.hidden-by-slide {
                display: none !important;
            }
            /* Jika mode cetak semua slide */
            body.print-all-slides .member-card:not(.hidden-by-filter):not(.hidden-by-selection) {
                display: flex !important;
            }
        }
    </style>
</head>
<body>

    <!-- TOOLBAR ATAS -->
    <div class="header-toolbar">
        <div class="toolbar-top">
            <div class="header-title">
                <h1>
                    <span>🪪</span> Cetak Barcode &amp; Kartu Siswa
                </h1>
                <p>Cetak kartu anggota resmi &amp; barcode siswa untuk sirkulasi peminjaman/pengembalian kilat di perpustakaan.</p>
            </div>
            <div class="toolbar-actions">
                <a href="./" class="btn btn-outline">← Kembali ke Dashboard</a>
                <button onclick="cetakSlideIni()" class="btn btn-primary" title="Cetak barcode yang sedang tampil di slide ini">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Cetak Slide Ini (<span id="lblCurSlidePrintCount">50 Barcode</span>)
                </button>
                <button onclick="cetakSemuaSlide()" id="btnCetakSemuaPdf" class="btn btn-outline" style="border-color:#0284c7;color:#0284c7;font-weight:700" title="Render &amp; Cetak PDF seluruh kartu terpilih di semua slide">
                    🖨️ Cetak / Simpan PDF Semua (<span id="lblTotalPrintCount"><?= count($students) ?></span>)
                </button>
                <a href="kartu_barcode_kelas_10.pdf" target="_blank" id="btnDownloadPdfKelas10" class="btn btn-outline" style="display:<?= file_exists(dirname(__DIR__, 2) . '/public/kartu_barcode_kelas_10.pdf') ? 'inline-flex' : 'none' ?>;border-color:#059669;color:#059669;background:#ecfdf5;font-weight:700">
                    📄 Buka PDF Kelas 10
                </a>
            </div>
        </div>

        <div id="printProgressBanner" style="display:none;margin-top:12px;padding:10px 14px;border-radius:8px;background:#e0f2fe;border:1px solid #7dd3fc;color:#0369a1;font-size:13px;font-weight:700"></div>

        <div class="toolbar-filter">
            <div class="filter-controls">
                <input type="text" id="filterKeyword" class="filter-input" placeholder="🔍 Cari Nama Siswa, NISN, atau Kode..." onkeyup="filterCards()">
                
                <select id="filterJurusan" class="filter-select" onchange="filterCards()">
                    <option value="">Semua Jurusan (<?= count($jurusanList) ?>)</option>
                    <?php foreach ($jurusanList as $jur): ?>
                        <option value="<?= htmlspecialchars($jur) ?>"><?= htmlspecialchars($jur) ?></option>
                    <?php endforeach; ?>
                </select>

                <select id="filterKelas" class="filter-select" onchange="filterCards()">
                    <option value="">Semua Kelas</option>
                    <option value="__GRADE_10__" <?= ($presetKelas === '10' || $presetKelas === 'x') ? 'selected' : '' ?>>🎓 Semua Kelas 10 / X (<?= $countKelas10 ?> Siswa)</option>
                    <option value="__GRADE_11__" <?= ($presetKelas === '11' || $presetKelas === 'xi') ? 'selected' : '' ?>>Kelas 11 / XI</option>
                    <option value="__GRADE_12__" <?= ($presetKelas === '12' || $presetKelas === 'xii') ? 'selected' : '' ?>>Kelas 12 / XII</option>
                    <?php foreach ($kelasList as $kls): ?>
                        <option value="<?= htmlspecialchars($kls) ?>"><?= htmlspecialchars($kls) ?></option>
                    <?php endforeach; ?>
                </select>

                <select id="filterRole" class="filter-select" onchange="filterCards()">
                    <option value="">Siswa &amp; Guru</option>
                    <option value="siswa" selected>Hanya Siswa</option>
                    <option value="guru">Hanya Guru</option>
                </select>
            </div>

            <div style="font-size: 13px; color: #475569; display: flex; align-items: center; gap: 12px">
                <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer; font-weight: 600">
                    <input type="checkbox" id="checkAll" checked onchange="toggleSelectAll(this.checked)" style="accent-color: #0284c7">
                    Pilih Semua
                </label>
                <span>|</span>
                <span>Total Cocok: <strong id="lblCount" style="color: #0284c7"><?= count($students) ?></strong> siswa</span>
            </div>
        </div>
    </div>

    <!-- SLIDE & PAGINATION BAR (ATAS) -->
    <div class="slide-bar">
        <div class="slide-nav-group">
            <div class="slide-pill-badge">
                SLIDE <span class="curSlideNum">1</span> / <span class="totalSlideNum">1</span>
            </div>
            <span class="slide-status-info slideRangeText">Menampilkan 1–50 dari <?= count($students) ?> siswa</span>
        </div>

        <div class="slide-nav-group">
            <button type="button" class="btn-slide btnSlidePrev" onclick="prevSlide()" title="Slide Sebelumnya (Shortcut: Panah Kiri ←)">
                ◀ Slide Sebelumnya
            </button>
            
            <div class="slide-dots-container" id="slideDotsContainer"></div>

            <button type="button" class="btn-slide btnSlideNext" onclick="nextSlide()" title="Slide Berikutnya (Shortcut: Panah Kanan →)">
                Slide Berikutnya ▶
            </button>
        </div>

        <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:#475569">
            <label for="selectPerPage" style="font-weight:600">Tampilkan per slide:</label>
            <select id="selectPerPage" class="filter-select" onchange="changePerPage(this.value)" style="padding:6px 10px;font-weight:700;color:#0369a1">
                <option value="50" <?= !$showAllMode ? 'selected' : '' ?>>50 Barcode (Default)</option>
                <option value="25">25 Barcode</option>
                <option value="100">100 Barcode</option>
                <option value="all" <?= $showAllMode ? 'selected' : '' ?>>Semua Barcode</option>
            </select>
        </div>
    </div>

    <!-- GRID KARTU SISWA -->
    <div class="cards-grid slide-transition" id="containerCards">
        <?php foreach ($students as $stu): 
            $fotoRel = $stu['foto_profil'] ? 'uploads/' . htmlspecialchars($stu['foto_profil']) : '';
            $fotoExists = false;
            if ($fotoRel) {
                $fotoExists = file_exists(__DIR__ . '/' . $fotoRel) || file_exists(dirname(__DIR__, 2) . '/public/' . $fotoRel);
            }
            $nisn = $stu['nisn'] ? htmlspecialchars($stu['nisn']) : '-';
            $displayKls = $stu['display_kelas'] ?? '';
            $jurVal = trim($stu['jurusan'] ?? '');
            $kelasDisplay = $displayKls ?: ($jurVal ?: (($stu['role'] === 'guru') ? 'Guru' : 'Umum'));
            $ttlDisplay = $stu['ttl_formatted'] ? htmlspecialchars($stu['ttl_formatted']) : '-';
        ?>
        <div class="member-card" 
             data-name="<?= htmlspecialchars(strtolower($stu['username'])) ?>"
             data-nisn="<?= htmlspecialchars(strtolower($stu['nisn'] ?? '')) ?>"
             data-code="<?= htmlspecialchars(strtolower($stu['member_code'])) ?>"
             data-jurusan="<?= htmlspecialchars($stu['jurusan'] ?? '') ?>"
             data-kelas="<?= htmlspecialchars($displayKls) ?>"
             data-grade="<?= htmlspecialchars($stu['grade_group'] ?? '') ?>"
             data-role="<?= htmlspecialchars($stu['role']) ?>">
            
            <input type="checkbox" class="card-checkbox" checked onchange="toggleCardCheck(this)">

            <!-- ================= SISI DEPAN ================= -->
            <div class="card-front">
                <div class="card-top-strip">
                    <div class="card-top-pill"><span></span><span></span><span></span><span></span></div>
                    <div class="card-top-grey-dots"></div>
                </div>

                <div class="card-header-band">
                    <div class="card-header-yellow-pill"></div>
                    <div class="card-header-diamonds"><span></span><span></span><span></span><span></span><span></span></div>
                    <div class="card-header-logo-row">
                        <img src="assets/logo-kalbar.svg" alt="Logo Kalimantan Barat">
                        <img src="assets/logo.png" alt="Logo SMKN 1 Ketapang">
                    </div>
                    <div class="card-header-titles">
                        <div class="inst-title">SMK NEGERI 1 KETAPANG</div>
                        <div class="sub-title">
                            JALAN WOLTER MONGINSIDI NO.40, DESA BARU, BENUA KAYONG, KETAPANG.<br>
                            KALIMANTAN BARAT | KODEPOS : 78821
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="card-dots-tl"></div>
                    <div class="card-title-text">KARTU PERPUSTAKAAN</div>

                    <?php if ($fotoExists): ?>
                        <img src="<?= $fotoRel ?>" class="card-avatar" alt="Foto">
                    <?php else: ?>
                        <div class="card-avatar"></div>
                    <?php endif; ?>

                    <div class="card-info">
                        <table class="card-meta-table">
                            <tr>
                                <td class="card-meta-label">ID Anggota</td>
                                <td class="card-meta-sep">:</td>
                                <td class="card-meta-val" style="font-family:'JetBrains Mono',monospace;color:#ea580c"><?= htmlspecialchars($stu['member_code']) ?></td>
                            </tr>
                            <tr>
                                <td class="card-meta-label">Nama</td>
                                <td class="card-meta-sep">:</td>
                                <td class="card-meta-val"><?= htmlspecialchars($stu['username']) ?></td>
                            </tr>
                            <tr>
                                <td class="card-meta-label">NISN</td>
                                <td class="card-meta-sep">:</td>
                                <td class="card-meta-val"><?= $nisn ?></td>
                            </tr>
                            <tr>
                                <td class="card-meta-label">Kelas</td>
                                <td class="card-meta-sep">:</td>
                                <td class="card-meta-val"><?= htmlspecialchars($kelasDisplay) ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="card-footer-accent">
                    <div class="card-chevrons">
                        <svg width="52" height="18" viewBox="0 0 56 20">
                            <polygon points="0,0 10,0 18,10 10,20 0,20 8,10" fill="#facc15"/>
                            <polygon points="14,0 24,0 32,10 24,20 14,20 22,10" fill="#fb923c"/>
                            <polygon points="28,0 38,0 46,10 38,20 28,20 36,10" fill="#f97316"/>
                        </svg>
                    </div>
                    <div class="card-bottom-bar-main"></div>
                    <div class="card-bottom-bar-thin"></div>
                    <div class="card-dots-br"></div>
                </div>
            </div>

            <!-- ================= SISI BELAKANG ================= -->
            <div class="card-back">
                <div class="card-top-strip">
                    <div class="card-top-pill"><span></span><span></span><span></span><span></span></div>
                    <div class="card-top-grey-dots"></div>
                </div>

                <div class="card-header-band">
                    <div class="card-header-yellow-pill"></div>
                    <div class="card-header-diamonds"><span></span><span></span><span></span><span></span><span></span></div>
                    <div class="card-header-logo-row">
                        <img src="assets/logo-kalbar.svg" alt="Logo Kalimantan Barat">
                        <img src="assets/logo.png" alt="Logo SMKN 1 Ketapang">
                    </div>
                    <div class="card-header-titles">
                        <div class="inst-title">SMK NEGERI 1 KETAPANG</div>
                        <div class="sub-title">
                            JALAN WOLTER MONGINSIDI NO.40, DESA BARU, BENUA KAYONG, KETAPANG.<br>
                            KALIMANTAN BARAT | KODEPOS : 78821
                        </div>
                    </div>
                </div>

                <div class="card-back-body">
                    <div>
                        <div class="tata-tertib-title">
                            TATA TERTIB<br>PEMAKAIAN KARTU
                        </div>
                        <ul class="tata-tertib-list">
                            <li>Kartu ini merupakan identitas resmi anggota Perpustakaan SMK Negeri 1 Ketapang dan tidak dapat dipindahtangankan.</li>
                            <li>Kartu wajib dibawa dan ditunjukkan setiap kali berkunjung serta melakukan peminjaman dan pengembalian buku.</li>
                            <li>Bagi yang menemukan kartu ini, harap mengembalikannya ke Perpustakaan SMK Negeri 1 Ketapang.</li>
                        </ul>
                    </div>

                    <div class="card-back-barcode">
                        <svg class="barcode-svg" data-code="<?= $stu['barcode_val'] ?>"></svg>
                        <div class="barcode-code-text"><?= $stu['barcode_val'] ?></div>
                    </div>
                </div>

                <div class="card-back-footer">
                    <span>
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.07 21 3 13.93 3 5a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.46.57 3.58a1 1 0 0 1-.25 1.01l-2.2 2.2z"/></svg>
                        (0534) 31555
                    </span>
                    <span>
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        smkn1ketapang.sch.id
                    </span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- SLIDE & PAGINATION BAR (BAWAH) -->
    <div class="slide-bar" style="margin-top:24px">
        <div class="slide-nav-group">
            <div class="slide-pill-badge">
                SLIDE <span class="curSlideNum">1</span> / <span class="totalSlideNum">1</span>
            </div>
            <span class="slide-status-info slideRangeText">Menampilkan 1–50 dari <?= count($students) ?> siswa</span>
        </div>

        <div class="slide-nav-group">
            <button type="button" class="btn-slide btnSlidePrev" onclick="prevSlide()" title="Slide Sebelumnya (Shortcut: Panah Kiri ←)">
                ◀ Slide Sebelumnya
            </button>
            <button type="button" class="btn-slide btnSlideNext" onclick="nextSlide()" title="Slide Berikutnya (Shortcut: Panah Kanan →)">
                Slide Berikutnya ▶
            </button>
        </div>
    </div>

    <!-- SCRIPT BARCODE & SLIDE SYSTEM -->
    <script>
        var currentPage = 1;
        var perPage = <?= $showAllMode ? "'all'" : "50" ?>;
        var matchingCards = [];

        function renderBarcodeForCard(card) {
            if (card.dataset.rendered === '1') return;
            card.dataset.rendered = '1';

            var bcSvg = card.querySelector('.barcode-svg');
            if (bcSvg && typeof JsBarcode !== 'undefined') {
                var code = bcSvg.getAttribute('data-code');
                try {
                    JsBarcode(bcSvg, code, {
                        format: "CODE128",
                        width: 1.5,
                        height: 48,
                        displayValue: false,
                        margin: 0
                    });
                } catch(e) {
                    console.warn("JsBarcode error:", e);
                }
            }
        }

        function filterCards() {
            var kw = (document.getElementById('filterKeyword').value || '').toLowerCase().trim();
            var jur = (document.getElementById('filterJurusan').value || '').trim();
            var kls = (document.getElementById('filterKelas').value || '').trim();
            var role = (document.getElementById('filterRole').value || '').trim();

            var allCards = Array.from(document.querySelectorAll('.member-card'));
            matchingCards = [];

            allCards.forEach(function(card) {
                var name = card.getAttribute('data-name') || '';
                var nisn = card.getAttribute('data-nisn') || '';
                var code = card.getAttribute('data-code') || '';
                var cardJur = card.getAttribute('data-jurusan') || '';
                var cardKls = card.getAttribute('data-kelas') || '';
                var cardGrade = card.getAttribute('data-grade') || '';
                var cardRole = card.getAttribute('data-role') || '';

                var matchKw = !kw || name.indexOf(kw) !== -1 || nisn.indexOf(kw) !== -1 || code.indexOf(kw) !== -1;
                var matchJur = !jur || cardJur === jur;
                var matchKls = true;
                if (kls === '__GRADE_10__') {
                    matchKls = (cardGrade === '10');
                } else if (kls === '__GRADE_11__') {
                    matchKls = (cardGrade === '11');
                } else if (kls === '__GRADE_12__') {
                    matchKls = (cardGrade === '12');
                } else if (kls) {
                    matchKls = (cardKls === kls);
                }
                var matchRole = !role || cardRole === role;

                if (matchKw && matchJur && matchKls && matchRole) {
                    card.classList.remove('hidden-by-filter');
                    matchingCards.push(card);
                } else {
                    card.classList.add('hidden-by-filter');
                    card.classList.add('hidden-by-slide');
                }
            });

            var countEl = document.getElementById('lblCount');
            if (countEl) countEl.textContent = matchingCards.length;

            var totalPrintCountEl = document.getElementById('lblTotalPrintCount');
            if (totalPrintCountEl) totalPrintCountEl.textContent = matchingCards.length;

            currentPage = 1;
            applySlidePagination();
        }

        function applySlidePagination() {
            var totalItems = matchingCards.length;
            var totalPages = perPage === 'all' ? 1 : Math.max(1, Math.ceil(totalItems / perPage));

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            var startIdx = perPage === 'all' ? 0 : (currentPage - 1) * perPage;
            var endIdx = perPage === 'all' ? totalItems : Math.min(startIdx + perPage, totalItems);

            matchingCards.forEach(function(card, idx) {
                if (idx >= startIdx && idx < endIdx) {
                    card.classList.remove('hidden-by-slide');
                    renderBarcodeForCard(card);
                } else {
                    card.classList.add('hidden-by-slide');
                }
            });

            var curCount = Math.max(0, endIdx - startIdx);
            var curSlidePrintEl = document.getElementById('lblCurSlidePrintCount');
            if (curSlidePrintEl) curSlidePrintEl.textContent = curCount + ' Barcode';

            updateSlideControls(totalItems, totalPages, startIdx, endIdx);

            var grid = document.getElementById('containerCards');
            if (grid) {
                grid.classList.remove('slide-transition');
                void grid.offsetWidth;
                grid.classList.add('slide-transition');
            }
        }

        function updateSlideControls(totalItems, totalPages, startIdx, endIdx) {
            document.querySelectorAll('.curSlideNum').forEach(function(el) { el.textContent = currentPage; });
            document.querySelectorAll('.totalSlideNum').forEach(function(el) { el.textContent = totalPages; });

            var rangeText = totalItems > 0 
                ? ('Menampilkan Barcode ' + (startIdx + 1) + ' – ' + endIdx + ' dari ' + totalItems + ' siswa')
                : 'Tidak ada data siswa yang cocok dengan filter';
            document.querySelectorAll('.slideRangeText').forEach(function(el) { el.textContent = rangeText; });

            document.querySelectorAll('.btnSlidePrev').forEach(function(btn) { btn.disabled = (currentPage <= 1); });
            document.querySelectorAll('.btnSlideNext').forEach(function(btn) { btn.disabled = (currentPage >= totalPages); });

            var dotsContainer = document.getElementById('slideDotsContainer');
            if (dotsContainer) {
                dotsContainer.innerHTML = '';
                if (totalPages <= 1) {
                    dotsContainer.style.display = 'none';
                } else {
                    dotsContainer.style.display = 'flex';
                    for (var p = 1; p <= totalPages; p++) {
                        var dot = document.createElement('button');
                        dot.type = 'button';
                        dot.className = 'slide-dot-btn' + (p === currentPage ? ' active' : '');
                        dot.textContent = p;
                        dot.title = 'Buka Slide ' + p;
                        dot.onclick = (function(pageNum) {
                            return function() { goToSlide(pageNum); };
                        })(p);
                        dotsContainer.appendChild(dot);
                    }
                }
            }
        }

        function nextSlide() {
            var totalPages = perPage === 'all' ? 1 : Math.ceil(matchingCards.length / perPage);
            if (currentPage < totalPages) {
                currentPage++;
                applySlidePagination();
                window.scrollTo({ top: 120, behavior: 'smooth' });
            }
        }

        function prevSlide() {
            if (currentPage > 1) {
                currentPage--;
                applySlidePagination();
                window.scrollTo({ top: 120, behavior: 'smooth' });
            }
        }

        function goToSlide(pageNum) {
            currentPage = pageNum;
            applySlidePagination();
            window.scrollTo({ top: 120, behavior: 'smooth' });
        }

        function changePerPage(val) {
            perPage = (val === 'all') ? 'all' : parseInt(val);
            currentPage = 1;
            applySlidePagination();
        }

        function toggleCardCheck(cb) {
            var card = cb.closest('.member-card');
            if (!card) return;
            if (cb.checked) {
                card.classList.remove('hidden-by-selection');
            } else {
                card.classList.add('hidden-by-selection');
            }
        }

        function toggleSelectAll(checked) {
            document.querySelectorAll('.member-card').forEach(function(card) {
                if (card.classList.contains('hidden-by-filter')) return;
                var cb = card.querySelector('.card-checkbox');
                if (cb) {
                    cb.checked = checked;
                    toggleCardCheck(cb);
                }
            });
        }

        function cetakSlideIni() {
            document.body.classList.remove('print-all-slides');
            document.body.classList.add('print-current-slide');
            window.print();
        }

        function cetakSemuaSlide() {
            var list = matchingCards.filter(function(card) {
                return !card.classList.contains('hidden-by-selection');
            });
            if (list.length === 0) {
                alert('Tidak ada kartu yang dipilih untuk dicetak.');
                return;
            }

            var banner = document.getElementById('printProgressBanner');
            var btn = document.getElementById('btnCetakSemuaPdf');
            if (btn) btn.disabled = true;
            if (banner) {
                banner.style.display = 'block';
                banner.textContent = '⏳ Menyiapkan barcode & QR untuk ' + list.length + ' kartu (0 / ' + list.length + ')...';
            }

            var idx = 0;
            var batchSize = 40;
            function renderBatch() {
                var end = Math.min(idx + batchSize, list.length);
                for (; idx < end; idx++) {
                    renderBarcodeForCard(list[idx]);
                }
                if (banner) {
                    banner.textContent = '⏳ Menyiapkan barcode & QR untuk ' + list.length + ' kartu (' + idx + ' / ' + list.length + ')...';
                }
                if (idx < list.length) {
                    setTimeout(renderBatch, 10);
                } else {
                    if (banner) banner.style.display = 'none';
                    if (btn) btn.disabled = false;
                    document.body.classList.remove('print-current-slide');
                    document.body.classList.add('print-all-slides');
                    setTimeout(function() {
                        window.print();
                    }, 300);
                }
            }
            renderBatch();
        }

        // Navigasi Shortcut Keyboard (Panah Kiri & Kanan untuk Ganti Slide)
        document.addEventListener('keydown', function(e) {
            if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'SELECT')) return;
            if (e.key === 'ArrowLeft') {
                prevSlide();
            } else if (e.key === 'ArrowRight') {
                nextSlide();
            }
        });

        // Jalankan slide pagination saat pertama kali dibuka
        filterCards();
    </script>
</body>
</html>
