<?php
// cetak_kartu_siswa.php — Halaman Cetak Barcode & Kartu Anggota Siswa
if (file_exists(__DIR__ . '/koneksi.php')) {
    require_once __DIR__ . '/koneksi.php';
} elseif (file_exists(__DIR__ . '/../koneksi.php')) {
    require_once __DIR__ . '/../koneksi.php';
} else {
    require_once 'koneksi.php';
}

$singleId = intval($_GET['id'] ?? $_GET['user_id'] ?? 0);
$where = "WHERE role IN ('siswa', 'guru')";
$params = [];
$types = "";

if ($singleId > 0) {
    $where .= " AND id = ?";
    $params[] = $singleId;
    $types .= "i";
}

$sql = "SELECT id, username, email, role, nisn, kelas, jurusan, foto_profil 
        FROM users 
        $where 
        ORDER BY (role = 'siswa') DESC, kelas ASC, jurusan ASC, username ASC";
$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$students = [];
$jurusanList = [];
$kelasList = [];

while ($row = mysqli_fetch_assoc($res)) {
    $row['member_code'] = 'MBR-' . str_pad($row['id'], 6, '0', STR_PAD_LEFT);
    // Kode barcode yang dipakai untuk scan: MBR-XXXXXX atau NISN jika ada
    $row['barcode_val'] = $row['member_code'];
    $students[] = $row;

    $j = trim($row['jurusan'] ?? '');
    if ($j && !in_array($j, $jurusanList)) $jurusanList[] = $j;
    $k = trim($row['kelas'] ?? '');
    if ($k && !in_array($k, $kelasList)) $kelasList[] = $k;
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

        /* GRID KARTU SISWA */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
            gap: 20px;
        }

        /* CARD ANGGOTA PERPUSTAKAAN */
        .member-card {
            background: white;
            border: 1.5px solid #cbd5e1;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.04);
            page-break-inside: avoid;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: all .2s;
        }
        .member-card:hover {
            box-shadow: 0 8px 24px rgba(2,132,199,0.12);
            border-color: #38bdf8;
        }
        .member-card.hidden-by-filter,
        .member-card.hidden-by-selection,
        .member-card.hidden-by-slide {
            display: none !important;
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
            top: 10px;
            right: 10px;
            z-index: 10;
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #0284c7;
        }

        .card-header-band {
            background: linear-gradient(135deg, #0369a1, #0284c7);
            color: white;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 2px solid #38bdf8;
        }
        .card-header-band img {
            height: 32px;
            width: auto;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
        }
        .card-header-titles {
            line-height: 1.2;
        }
        .card-header-titles .inst-title {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .card-header-titles .sub-title {
            font-size: 9px;
            color: #e0f2fe;
            letter-spacing: 0.3px;
        }

        .card-body {
            padding: 16px;
            display: flex;
            gap: 14px;
            align-items: flex-start;
        }
        .card-avatar {
            width: 72px;
            height: 88px;
            border-radius: 8px;
            border: 2px solid #bae6fd;
            object-fit: cover;
            background: #f0f9ff;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: 800;
            color: #0284c7;
        }
        .card-info {
            flex: 1;
            min-width: 0;
        }
        .card-name {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 2px;
        }
        .card-badge {
            display: inline-block;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 2px 8px;
            border-radius: 4px;
            background: #e0f2fe;
            color: #0369a1;
            margin-bottom: 6px;
        }
        .card-meta-row {
            font-size: 11px;
            color: #475569;
            margin-bottom: 2px;
            display: flex;
            gap: 4px;
        }
        .card-meta-row strong {
            color: #0f172a;
            font-weight: 700;
        }

        /* SECTION BARCODE */
        .card-barcode-section {
            background: #f8fafc;
            border-top: 1px dashed #cbd5e1;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .barcode-col {
            flex: 1;
            text-align: center;
        }
        .barcode-col svg {
            width: 100%;
            max-width: 200px;
            height: 38px;
            display: block;
            margin: 0 auto;
        }
        .barcode-code-text {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 700;
            color: #0369a1;
            letter-spacing: 1px;
            margin-top: 2px;
        }
        .qr-col {
            width: 50px;
            height: 50px;
            flex-shrink: 0;
            background: #fff;
            padding: 2px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .qr-col img, .qr-col canvas {
            width: 100% !important;
            height: 100% !important;
        }

        .card-footer {
            background: #ffffff;
            border-top: 1px solid #f1f5f9;
            padding: 6px 14px;
            font-size: 9px;
            color: #94a3b8;
            text-align: center;
            letter-spacing: 0.3px;
        }

        /* ================= PRINT CSS OPTIMIZATION ================= */
        @media print {
            body {
                background: white !important;
                padding: 0 !important;
            }
            .header-toolbar, .slide-bar, .no-print, .card-checkbox {
                display: none !important;
            }
            .cards-grid {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 12px !important;
            }
            .member-card {
                border: 1.5px solid #000 !important;
                box-shadow: none !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .card-header-band {
                background: #0284c7 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color: #fff !important;
            }
            .card-badge {
                background: #e0f2fe !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .card-barcode-section {
                background: #fff !important;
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
                <a href="index.html" class="btn btn-outline">← Kembali ke Dashboard</a>
                <button onclick="cetakSlideIni()" class="btn btn-primary" title="Cetak 50 barcode yang sedang tampil di slide ini">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Cetak Slide Ini (<span id="lblCurSlidePrintCount">50 Barcode</span>)
                </button>
                <button onclick="cetakSemuaSlide()" class="btn btn-outline" style="border-color:#0284c7;color:#0284c7;font-weight:700" title="Cetak seluruh barcode terpilih di semua slide">
                    🖨️ Cetak Semua Slide (<span id="lblTotalPrintCount"><?= count($students) ?></span>)
                </button>
            </div>
        </div>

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
                    <option value="">Semua Kelas (<?= count($kelasList) ?>)</option>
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
                <option value="50" selected>50 Barcode (Default)</option>
                <option value="25">25 Barcode</option>
                <option value="100">100 Barcode</option>
                <option value="all">Semua Barcode</option>
            </select>
        </div>
    </div>

    <!-- GRID KARTU SISWA -->
    <div class="cards-grid slide-transition" id="containerCards">
        <?php foreach ($students as $stu): 
            $foto = $stu['foto_profil'] ? 'uploads/' . htmlspecialchars($stu['foto_profil']) : '';
            $inisial = strtoupper(substr($stu['username'], 0, 1));
            $nisn = $stu['nisn'] ? htmlspecialchars($stu['nisn']) : '-';
            $kelasJur = trim(($stu['kelas'] ?? '') . ' ' . ($stu['jurusan'] ?? ''));
            if (!$kelasJur) $kelasJur = 'Umum';
        ?>
        <div class="member-card" 
             data-name="<?= htmlspecialchars(strtolower($stu['username'])) ?>"
             data-nisn="<?= htmlspecialchars(strtolower($stu['nisn'] ?? '')) ?>"
             data-code="<?= htmlspecialchars(strtolower($stu['member_code'])) ?>"
             data-jurusan="<?= htmlspecialchars($stu['jurusan'] ?? '') ?>"
             data-kelas="<?= htmlspecialchars($stu['kelas'] ?? '') ?>"
             data-role="<?= htmlspecialchars($stu['role']) ?>">
            
            <input type="checkbox" class="card-checkbox" checked onchange="toggleCardCheck(this)">

            <!-- HEADER BAND KARTU -->
            <div class="card-header-band">
                <img src="assets/logo.png" alt="Logo">
                <div class="card-header-titles">
                    <div class="inst-title">Perpustakaan Digital SMKN 1 Ketapang</div>
                    <div class="sub-title">Kartu Anggota Resmi &amp; Barcode Sirkulasi</div>
                </div>
            </div>

            <!-- BODY KARTU -->
            <div class="card-body">
                <?php if ($foto && file_exists(__DIR__ . '/' . $foto)): ?>
                    <img src="<?= $foto ?>" class="card-avatar" alt="Foto">
                <?php else: ?>
                    <div class="card-avatar"><?= $inisial ?></div>
                <?php endif; ?>

                <div class="card-info">
                    <div class="card-badge"><?= strtoupper($stu['role']) ?></div>
                    <div class="card-name" title="<?= htmlspecialchars($stu['username']) ?>"><?= htmlspecialchars($stu['username']) ?></div>
                    <div class="card-meta-row"><span>NISN:</span> <strong><?= $nisn ?></strong></div>
                    <div class="card-meta-row"><span>Kelas / Jurusan:</span> <strong><?= htmlspecialchars($kelasJur) ?></strong></div>
                    <div class="card-meta-row"><span>ID Anggota:</span> <strong style="font-family:'JetBrains Mono',monospace;color:#0284c7"><?= $stu['member_code'] ?></strong></div>
                </div>
            </div>

            <!-- BARCODE & QR CODE SECTION -->
            <div class="card-barcode-section">
                <div class="barcode-col">
                    <svg class="barcode-svg" data-code="<?= $stu['barcode_val'] ?>"></svg>
                    <div class="barcode-code-text"><?= $stu['barcode_val'] ?><?= $stu['nisn'] ? (' (' . $stu['nisn'] . ')') : '' ?></div>
                </div>
                <div class="qr-col" data-qr="<?= $stu['barcode_val'] ?>"></div>
            </div>

            <!-- FOOTER -->
            <div class="card-footer">
                Tunjukkan barcode ini ke scanner perpustakaan untuk pinjam &amp; kembali buku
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
        var perPage = 50; // DEFAULT 50 BARCODE SESUAI PERMINTAAN USER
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
                        width: 1.35,
                        height: 38,
                        displayValue: false,
                        margin: 0
                    });
                } catch(e) {
                    console.warn("JsBarcode error:", e);
                }
            }

            var qrCol = card.querySelector('.qr-col');
            if (qrCol && typeof QRCode !== 'undefined') {
                var qrText = qrCol.getAttribute('data-qr');
                qrCol.innerHTML = '';
                try {
                    new QRCode(qrCol, {
                        text: qrText,
                        width: 46,
                        height: 46,
                        colorDark: "#0284c7",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.M
                    });
                } catch(e) {
                    console.warn("QRCode error:", e);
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
                var cardRole = card.getAttribute('data-role') || '';

                var matchKw = !kw || name.indexOf(kw) !== -1 || nisn.indexOf(kw) !== -1 || code.indexOf(kw) !== -1;
                var matchJur = !jur || cardJur === jur;
                var matchKls = !kls || cardKls === kls;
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
            // Render barcode seluruh kartu sebelum dialog cetak
            matchingCards.forEach(function(card) {
                renderBarcodeForCard(card);
            });
            document.body.classList.remove('print-current-slide');
            document.body.classList.add('print-all-slides');
            setTimeout(function() {
                window.print();
            }, 200);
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
