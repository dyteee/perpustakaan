<?php
// cetak_label_buku.php — Halaman Cetak Barcode & QR Code Label Buku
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
sort($categories);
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
            padding: 16px 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        .toolbar-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .header-title h1 {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
        }
        .header-title p {
            font-size: 13px;
            color: #64748b;
        }
        .toolbar-actions {
            display: flex;
            gap: 10px;
            align-items: center;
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
        .btn-primary {
            background: #0284c7;
            color: white;
        }
        .btn-primary:hover {
            background: #0369a1;
        }
        .btn-outline {
            background: white;
            border: 1px solid #cbd5e1;
            color: #334155;
        }
        .btn-outline:hover {
            background: #f8fafc;
        }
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
            min-width: 220px;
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
        }

        /* Label Grid Layout (A4 Sticker Compatible) */
        .labels-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
            gap: 16px;
        }

        .label-card {
            background: white;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            padding: 12px 14px;
            page-break-inside: avoid;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            transition: transform .15s, box-shadow .15s;
        }
        .label-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .label-card.hidden-by-filter,
        .label-card.hidden-by-selection {
            display: none !important;
        }

        .label-header {
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 6px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .lib-name {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #0284c7;
        }
        .book-callno {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 700;
            background: #e0f2fe;
            color: #0369a1;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .book-info {
            margin-bottom: 10px;
        }
        .book-title {
            font-size: 12px;
            font-weight: 700;
            line-height: 1.35;
            color: #0f172a;
            max-height: 34px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        .book-meta {
            font-size: 10px;
            color: #64748b;
            margin-top: 3px;
        }

        .code-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px;
        }

        .barcode-wrap {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            overflow: hidden;
        }
        .barcode-wrap svg {
            width: 100%;
            max-height: 48px;
        }
        .barcode-text {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: 1.5px;
            margin-top: 2px;
        }

        .qrcode-wrap {
            width: 54px;
            height: 54px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            padding: 3px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        .qrcode-wrap img {
            width: 100% !important;
            height: 100% !important;
        }

        /* PRINT STYLES */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .labels-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
            }
            .label-card {
                border: 1px solid #000;
                box-shadow: none;
                padding: 8px;
            }
            .code-container {
                background: white;
                border: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <div class="header-toolbar no-print">
        <div class="toolbar-top">
            <div class="header-title">
                <h1>🏷️ Cetak Label Barcode &amp; QR Code Buku</h1>
                <p>Format Stiker Label Standar Perpustakaan Digital SMKN 1 Ketapang</p>
            </div>
            <div class="toolbar-actions">
                <a href="./" class="btn btn-outline">← Kembali ke Dashboard</a>
                <a href="books-labels/print" class="btn btn-outline" style="border-color:#0284c7;color:#0284c7">Tampilan Label Grid Modern</a>
                <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak Label Sekarang (CTRL+P)</button>
            </div>
        </div>

        <div class="toolbar-filter">
            <div class="filter-controls">
                <input type="text" id="filterKeyword" class="filter-input" placeholder="🔍 Cari judul, penulis, kode..." oninput="filterLabels()">
                <select id="filterKategori" class="filter-select" onchange="filterLabels()">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline" style="padding:8px 12px;font-size:12px" onclick="pilihSemuaLabel(true)">✓ Pilih Semua</button>
                <button class="btn btn-outline" style="padding:8px 12px;font-size:12px" onclick="pilihSemuaLabel(false)">✕ Kosongkan Pilihan</button>
            </div>
            <div style="font-size:13px;color:#64748b;font-weight:600">
                Menampilkan <strong id="lblCount" style="color:#0284c7"><?= count($books) ?></strong> dari <?= count($books) ?> label
            </div>
        </div>
    </div>

    <div class="labels-grid" id="labelsGrid">
        <?php foreach ($books as $b): ?>
        <div class="label-card" data-title="<?= strtolower(htmlspecialchars($b['judul'] . ' ' . $b['penulis'] . ' ' . $b['code'] . ' ' . $b['call_number'])) ?>" data-kategori="<?= htmlspecialchars($b['kategori'] ?? 'Umum') ?>">
            <div class="label-header">
                <span class="lib-name">SMKN 1 KETAPANG</span>
                <div style="display:flex;align-items:center;gap:6px">
                    <span class="book-callno"><?= htmlspecialchars($b['call_number'] ?: ('ID:' . $b['id'])) ?></span>
                    <label class="no-print" style="cursor:pointer" title="Centang untuk cetak">
                        <input type="checkbox" class="cb-label" checked onchange="toggleLabelCheck(this)">
                    </label>
                </div>
            </div>
            <div class="book-info">
                <div class="book-title" title="<?= htmlspecialchars($b['judul']) ?>">
                    <?= htmlspecialchars($b['judul']) ?>
                </div>
                <div class="book-meta">
                    <?= htmlspecialchars($b['penulis'] ?: 'Penulis Umum') ?> • <?= htmlspecialchars($b['kategori'] ?: 'Umum') ?>
                </div>
            </div>
            <div class="code-container">
                <div class="barcode-wrap">
                    <svg class="barcode-item" data-code="<?= $b['code'] ?>"></svg>
                    <div class="barcode-text"><?= $b['code'] ?></div>
                </div>
                <div class="qrcode-wrap" id="qr-<?= $b['id'] ?>" data-qr="<?= $b['code'] ?>"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <script>
        // Inisialisasi Barcode Code 128 untuk semua item
        document.querySelectorAll('.barcode-item').forEach(function(el) {
            var code = el.getAttribute('data-code');
            if (typeof JsBarcode !== 'undefined') {
                JsBarcode(el, code, {
                    format: "CODE128",
                    width: 1.4,
                    height: 38,
                    displayValue: false,
                    margin: 0
                });
            }
        });

        // Inisialisasi QR Code
        document.querySelectorAll('.qrcode-wrap').forEach(function(el) {
            var qrText = el.getAttribute('data-qr');
            if (typeof QRCode !== 'undefined') {
                new QRCode(el, {
                    text: qrText,
                    width: 48,
                    height: 48,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        });

        function filterLabels() {
            var kw = (document.getElementById('filterKeyword').value || '').toLowerCase().trim();
            var kat = (document.getElementById('filterKategori').value || '').trim();
            var cards = document.querySelectorAll('.label-card');
            var visible = 0;

            cards.forEach(function(card) {
                var titleText = card.getAttribute('data-title') || '';
                var cardKat = card.getAttribute('data-kategori') || '';

                var matchKw = !kw || titleText.indexOf(kw) !== -1;
                var matchKat = !kat || cardKat === kat;

                if (matchKw && matchKat) {
                    card.classList.remove('hidden-by-filter');
                    visible++;
                } else {
                    card.classList.add('hidden-by-filter');
                }
            });

            var countEl = document.getElementById('lblCount');
            if (countEl) countEl.textContent = visible;
        }

        function toggleLabelCheck(cb) {
            var card = cb.closest('.label-card');
            if (!card) return;
            if (cb.checked) {
                card.classList.remove('hidden-by-selection');
            } else {
                card.classList.add('hidden-by-selection');
            }
        }

        function pilihSemuaLabel(checked) {
            document.querySelectorAll('.label-card').forEach(function(card) {
                if (card.classList.contains('hidden-by-filter')) return;
                var cb = card.querySelector('.cb-label');
                if (cb) {
                    cb.checked = checked;
                    toggleLabelCheck(cb);
                }
            });
        }
    </script>
</body>
</html>
