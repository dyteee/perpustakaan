<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

// Hanya admin & guru yang boleh import buku
$isAdminOrGuru = false;
if (isset($_SESSION['role']) && in_array(strtolower($_SESSION['role']), ['admin', 'guru'])) {
    $isAdminOrGuru = true;
}

if (!$isAdminOrGuru) {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Sesi login admin telah habis, silakan login ulang."]);
    exit;
}

if (file_exists(__DIR__ . '/koneksi.php')) {
    require_once __DIR__ . '/koneksi.php';
} elseif (file_exists(__DIR__ . '/../koneksi.php')) {
    require_once __DIR__ . '/../koneksi.php';
} else {
    require_once 'koneksi.php';
}

if (function_exists('mysqli_report')) {
    @mysqli_report(MYSQLI_REPORT_OFF);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid."]);
    exit;
}

if (empty($_FILES['excelFile']['tmp_name'])) {
    echo json_encode(["status" => "error", "message" => "File Excel atau CSV wajib diunggah!"]);
    exit;
}

$ext = strtolower(pathinfo($_FILES['excelFile']['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
    echo json_encode(["status" => "error", "message" => "Format file harus .xlsx, .xls, atau .csv"]);
    exit;
}

// -------------------------------------------------------------------------
// 1. DETEKSI & LOAD PHPSPREADSHEET DARI VENDOR
// -------------------------------------------------------------------------
$useSpreadsheet = class_exists('\PhpOffice\PhpSpreadsheet\IOFactory');
if (!$useSpreadsheet) {
    $autoloadCandidates = [
        __DIR__ . '/vendor/autoload.php',
        __DIR__ . '/../vendor/autoload.php',
        __DIR__ . '/../../vendor/autoload.php',
        dirname(__DIR__, 2) . '/vendor/autoload.php',
        dirname(__DIR__, 3) . '/vendor/autoload.php',
        'c:/xampp/htdocs/perpustakaan/vendor/autoload.php',
    ];

    foreach ($autoloadCandidates as $path) {
        if (file_exists($path)) {
            require_once $path;
            if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                $useSpreadsheet = true;
                break;
            }
        }
    }
}

// -------------------------------------------------------------------------
// 2. HELPER DETEKSI HEADER KOLOM SECARA FLEKSIBEL
// -------------------------------------------------------------------------
function detectBookColumns(array $headerRow) {
    $map = [
        'judul'       => null,
        'penulis'     => null,
        'kategori'    => null,
        'stok'        => null,
        'penerbit'    => null,
        'isbn'        => null,
        'call_number' => null,
        'tahun'       => null,
    ];

    foreach ($headerRow as $idx => $headerText) {
        $clean = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', (string)$headerText)));
        if ($clean === '') continue;

        // Nomor Panggil / Call Number / No Klasifikasi DDC
        if ($map['call_number'] === null && (
            strpos($clean, 'panggil') !== false || 
            strpos($clean, 'callnumber') !== false || 
            strpos($clean, 'klasifikasi') !== false || 
            strpos($clean, 'ddc') !== false
        )) {
            $map['call_number'] = $idx;
        }
        // Judul buku
        elseif ($map['judul'] === null && (strpos($clean, 'judul') !== false || strpos($clean, 'title') !== false || strpos($clean, 'namabuku') !== false)) {
            $map['judul'] = $idx;
        }
        // Penulis / Pengarang
        elseif ($map['penulis'] === null && (strpos($clean, 'penulis') !== false || strpos($clean, 'pengarang') !== false || strpos($clean, 'author') !== false || strpos($clean, 'pencipta') !== false)) {
            $map['penulis'] = $idx;
        }
        // Penerbit
        elseif ($map['penerbit'] === null && (strpos($clean, 'penerbit') !== false || strpos($clean, 'publisher') !== false)) {
            $map['penerbit'] = $idx;
        }
        // Kategori / Genre (pastikan bukan klasifikasi / call number)
        elseif ($map['kategori'] === null && (strpos($clean, 'kategori') !== false || strpos($clean, 'category') !== false || strpos($clean, 'genre') !== false || strpos($clean, 'jenis') !== false)) {
            $map['kategori'] = $idx;
        }
        // ISBN / ISSN
        elseif ($map['isbn'] === null && (strpos($clean, 'isbn') !== false || strpos($clean, 'issn') !== false)) {
            $map['isbn'] = $idx;
        }
        // Tahun Terbit
        elseif ($map['tahun'] === null && (strpos($clean, 'tahun') !== false || strpos($clean, 'thn') !== false || strpos($clean, 'year') !== false)) {
            $map['tahun'] = $idx;
        }
        // Stok / Ketersediaan / Eksemplar
        elseif ($map['stok'] === null && (
            strpos($clean, 'stok') !== false || 
            strpos($clean, 'stock') !== false || 
            strpos($clean, 'jumlah') !== false || 
            strpos($clean, 'qty') !== false || 
            strpos($clean, 'eksemplar') !== false || 
            strpos($clean, 'salinan') !== false || 
            strpos($clean, 'total') !== false ||
            strpos($clean, 'ketersediaan') !== false ||
            strpos($clean, 'tersedia') !== false
        )) {
            $map['stok'] = $idx;
        }
    }

    // Fallback jika tidak ada header terdeteksi
    if ($map['judul'] === null) {
        $firstClean = isset($headerRow[0]) ? strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', (string)$headerRow[0]))) : '';
        if ($firstClean === 'no' || $firstClean === 'nomor' || is_numeric($firstClean)) {
            $map['judul'] = 1;
            $map['penulis'] = 2;
            $map['kategori'] = 4;
            $map['stok'] = 5;
        } else {
            $map['judul'] = 0;
            $map['penulis'] = 1;
            $map['kategori'] = 2;
            $map['stok'] = 3;
        }
    }

    if ($map['penulis'] === null) $map['penulis'] = ($map['judul'] === 1) ? 2 : 1;
    if ($map['kategori'] === null) $map['kategori'] = ($map['judul'] === 1) ? 4 : 2;
    if ($map['stok'] === null) $map['stok'] = ($map['judul'] === 1) ? 5 : 3;

    return $map;
}

// -------------------------------------------------------------------------
// 3. BACA DATA DARI FILE EXCEL / CSV
// -------------------------------------------------------------------------
$rawRows = [];
$rows = [];

if ($ext === 'csv') {
    $raw = file_get_contents($_FILES['excelFile']['tmp_name']);
    if (substr($raw, 0, 3) === "\xEF\xBB\xBF") {
        $raw = substr($raw, 3); // hapus UTF-8 BOM
    }
    $tmp = tmpfile();
    fwrite($tmp, $raw);
    rewind($tmp);
    while (($line = fgetcsv($tmp, 0, ',')) !== false) {
        if (count($line) === 1 && strpos($line[0], ';') !== false) {
            $line = str_getcsv($line[0], ';');
        }
        $rawRows[] = $line;
    }
    fclose($tmp);
} elseif ($useSpreadsheet) {
    try {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($_FILES['excelFile']['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($sheet->getRowIterator() as $row) {
            $cells = $row->getCellIterator();
            $cells->setIterateOnlyExistingCells(false);
            $col = [];
            foreach ($cells as $cell) {
                try {
                    $col[] = trim((string)$cell->getCalculatedValue());
                } catch (\Throwable $e) {
                    $col[] = trim((string)$cell->getValue());
                }
            }
            // Lewati baris yang seluruh kolomnya kosong
            if (count(array_filter($col)) === 0) continue;
            $rawRows[] = $col;
        }
    } catch (\Throwable $e) {
        echo json_encode(["status" => "error", "message" => "Gagal membaca file Excel: " . $e->getMessage()]);
        exit;
    }
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Library PhpSpreadsheet tidak ditemukan di sistem. Harap hubungi administrator."
    ]);
    exit;
}

if (empty($rawRows)) {
    echo json_encode(["status" => "error", "message" => "File Excel/CSV kosong atau tidak berisi data."]);
    exit;
}

// -------------------------------------------------------------------------
// 3. DETEKSI HEADER KOLOM DARI 10 BARIS PERTAMA (MULTI-ROW / BANNER SUPPORT)
// -------------------------------------------------------------------------
$bestHeaderIdx = 0;
$bestScore = 0;
$headerKeywords = ['judul', 'title', 'namabuku', 'pengarang', 'penulis', 'author', 'penerbit', 'publisher', 'kategori', 'genre', 'klasifikasi', 'stok', 'stock', 'jumlah', 'isbn', 'panggil'];

$scanLimit = min(10, count($rawRows));
for ($i = 0; $i < $scanLimit; $i++) {
    $rowText = strtolower(implode(' ', array_slice($rawRows[$i], 0, 20)));
    $score = 0;
    foreach ($headerKeywords as $kw) {
        if (strpos($rowText, $kw) !== false) {
            $score++;
        }
    }
    if ($score > $bestScore) {
        $bestScore = $score;
        $bestHeaderIdx = $i;
    }
}

$headerRow = $rawRows[$bestHeaderIdx];

// Cek sub-header pada baris berikutnya jika ada (misal baris IMPRESUM yang membawahi PENERBIT / TAHUN)
if (isset($rawRows[$bestHeaderIdx + 1])) {
    $nextRow = $rawRows[$bestHeaderIdx + 1];
    $hasSubHeader = false;
    foreach ($nextRow as $subVal) {
        $cleanSub = strtolower(trim((string)$subVal));
        if (strpos($cleanSub, 'penerbit') !== false || strpos($cleanSub, 'tahun') !== false || strpos($cleanSub, 'tempat') !== false) {
            $hasSubHeader = true;
            break;
        }
    }
    if ($hasSubHeader) {
        foreach ($nextRow as $colIdx => $subVal) {
            if (trim((string)$subVal) !== '' && empty(trim((string)($headerRow[$colIdx] ?? '')))) {
                $headerRow[$colIdx] = trim((string)$subVal);
            }
        }
        $bestHeaderIdx++; // Lewati baris sub-header
    }
}

$colMap = detectBookColumns($headerRow);

// Tentukan indeks awal data buku
$startIndex = $bestHeaderIdx + 1;

// Cek jika baris berikutnya hanya berisi nomor panduan kolom (1, 2, 3, 4, 5...)
if (isset($rawRows[$startIndex])) {
    $isColNumberRow = true;
    $numCount = 0;
    foreach ($rawRows[$startIndex] as $val) {
        $valTrim = trim((string)$val);
        if ($valTrim === '') continue;
        if (!is_numeric($valTrim)) {
            $isColNumberRow = false;
            break;
        }
        $numCount++;
    }
    if ($isColNumberRow && $numCount >= 3) {
        $startIndex++; // Lewati baris penomoran kolom panduan
    }
}

for ($r = $startIndex; $r < count($rawRows); $r++) {
    $line = $rawRows[$r];
    if (empty($line)) continue;

    $judulIdx    = $colMap['judul'] ?? 0;
    $penulisIdx  = $colMap['penulis'] ?? 1;
    $kategoriIdx = $colMap['kategori'] ?? 2;
    $stokIdx     = $colMap['stok'] ?? 3;
    $penerbitIdx = $colMap['penerbit'] ?? null;
    $isbnIdx     = $colMap['isbn'] ?? null;
    $callNoIdx   = $colMap['call_number'] ?? null;

    $judul = trim((string)($line[$judulIdx] ?? ''));
    if ($judul === '') continue; // Lewati jika judul kosong

    // Lewati jika judul hanya berupa kata 'judul' atau header berulang
    if (in_array(strtolower($judul), ['judul', 'judul buku', 'title', 'nama buku', 'data buku'])) continue;

    $penulis = trim((string)($line[$penulisIdx] ?? 'Penulis Umum'));
    if ($penulis === '' || in_array(strtolower($penulis), ['penulis', 'pengarang', 'author'])) {
        $penulis = 'Penulis Umum';
    }

    $callNo = ($callNoIdx !== null && isset($line[$callNoIdx])) ? trim((string)$line[$callNoIdx]) : '';

    $kategori = ($kategoriIdx !== null && isset($line[$kategoriIdx]) && trim((string)$line[$kategoriIdx]) !== '')
        ? trim((string)$line[$kategoriIdx])
        : '';

    // Standarisasi kategori Fiksi / Non Fiksi jika dari file novel
    $katUpper = strtoupper($kategori);
    if ($katUpper === 'FIKSI' || $katUpper === 'NOVEL') {
        $kategori = 'Fiksi';
    } elseif ($katUpper === 'NON FIKSI' || $katUpper === 'NON-FIKSI') {
        $kategori = 'Non Fiksi';
    }

    // Filter otomatis: Lewati buku K13 / Non-Kurikulum Merdeka (kecuali buku fiksi / novel / non-fiksi)
    $isNovelOrFiksi = ($kategori === 'Fiksi' || $kategori === 'Non Fiksi' || $kategori === 'Sastra' || strpos($callNo, '813') !== false);
    if (!$isNovelOrFiksi) {
        $combinedCheck = strtolower($judul . ' ' . ($penerbitIdx !== null && isset($line[$penerbitIdx]) ? (string)$line[$penerbitIdx] : '') . ' ' . $callNo);
        $k13Patterns = ['k13', 'kur.13', 'kur. 13', 'kurikulum 2013', 'kurtilas', 'ki-kd', 'k1-kd', 'revisi 2017', 'revisi 2018', 'revisi 2016'];
        foreach ($k13Patterns as $pat) {
            if (strpos($combinedCheck, $pat) !== false) {
                continue 2; // Lewati baris ini jika mengandung indikasi K13
            }
        }
    }

    // Smart-fallback kategori jika kosong: gunakan nomor klasifikasi DDC atau 'Pelajaran'
    if ($kategori === '' || strtolower($kategori) === 'umum') {
        if (!empty($callNo)) {
            $ddc = intval(substr(trim($callNo), 0, 3));
            if ($ddc >= 0 && $ddc < 100) $kategori = 'Teknologi & Informasi';
            elseif ($ddc >= 100 && $ddc < 200) $kategori = 'Filsafat & Psikologi';
            elseif ($ddc >= 200 && $ddc < 300) $kategori = 'Agama';
            elseif ($ddc >= 300 && $ddc < 400) $kategori = 'Ilmu Sosial';
            elseif ($ddc >= 400 && $ddc < 500) $kategori = 'Bahasa';
            elseif ($ddc >= 500 && $ddc < 600) $kategori = 'Sains & Matematika';
            elseif ($ddc >= 600 && $ddc < 700) $kategori = 'Teknologi & Kejuruan';
            elseif ($ddc >= 700 && $ddc < 800) $kategori = 'Seni & Desain';
            elseif ($ddc >= 800 && $ddc < 900) $kategori = 'Sastra';
            elseif ($ddc >= 900 && $ddc < 1000) $kategori = 'Sejarah & Geografi';
            else $kategori = 'Pelajaran';
        } else {
            $kategori = 'Pelajaran';
        }
    }

    $stokRaw = ($stokIdx !== null && isset($line[$stokIdx])) ? trim((string)$line[$stokIdx]) : '1';
    $stok = max(0, intval(preg_replace('/[^0-9]/', '', $stokRaw) ?: 1));

    $penerbit = ($penerbitIdx !== null && isset($line[$penerbitIdx])) ? trim((string)$line[$penerbitIdx]) : '';
    $isbn     = ($isbnIdx !== null && isset($line[$isbnIdx])) ? trim((string)$line[$isbnIdx]) : '';

    $rows[] = [
        'judul'       => $judul,
        'penulis'     => $penulis,
        'kategori'    => $kategori,
        'stok'        => $stok,
        'penerbit'    => $penerbit,
        'isbn'        => $isbn,
        'call_number' => $callNo,
        'line_num'    => $r + 1,
    ];
}

if (empty($rows)) {
    echo json_encode(["status" => "error", "message" => "Data buku tidak ditemukan di dalam file. Pastikan ada baris judul buku."]);
    exit;
}

// -------------------------------------------------------------------------
// 4. PERSIAPAN TABEL DATABASE & SINKRONISASI LARAVEL
// -------------------------------------------------------------------------
$hasBooksTable = false;
$checkBooksTbl = @mysqli_query($conn, "SHOW TABLES LIKE 'books'");
if ($checkBooksTbl && mysqli_num_rows($checkBooksTbl) > 0) {
    $hasBooksTable = true;
}

$categoryCache = [];
if ($hasBooksTable) {
    $catRes = @mysqli_query($conn, "SELECT id, name FROM categories");
    if ($catRes) {
        while ($cRow = mysqli_fetch_assoc($catRes)) {
            $categoryCache[strtolower(trim($cRow['name']))] = intval($cRow['id']);
        }
    }
}

// -------------------------------------------------------------------------
// 5. EKSEKUSI INSERT DATA BUKU
// -------------------------------------------------------------------------
$berhasil  = 0;
$gagal     = 0;
$errorList = [];

$stmtInsertBuku = mysqli_prepare($conn,
    "INSERT INTO buku (call_number, judul, penulis, penerbit, kategori, isbn, file_pdf, cover, jumlah_baca, stok)
     VALUES (?, ?, ?, ?, ?, ?, '', '', 0, ?)"
);

$adminUser = $_SESSION['username'] ?? 'admin';
$admEsc = mysqli_real_escape_string($conn, $adminUser);

foreach ($rows as $r) {
    $baris      = $r['line_num'];
    $judul      = $r['judul'];
    $penulis    = $r['penulis'];
    $kategori   = $r['kategori'];
    $stok       = $r['stok'];
    $penerbit   = $r['penerbit'];
    $isbn       = $r['isbn'];
    $callNumber = $r['call_number'];

    if (mb_strlen($judul) > 255) {
        $judul = mb_substr($judul, 0, 255);
    }
    if (mb_strlen($penulis) > 255) {
        $penulis = mb_substr($penulis, 0, 255);
    }
    if (mb_strlen($kategori) > 100) {
        $kategori = mb_substr($kategori, 0, 100);
    }

    mysqli_stmt_bind_param($stmtInsertBuku, "ssssssi", $callNumber, $judul, $penulis, $penerbit, $kategori, $isbn, $stok);
    
    if (mysqli_stmt_execute($stmtInsertBuku)) {
        $newBookId = mysqli_insert_id($conn);
        $berhasil++;

        // Sync ke tabel books (Laravel) jika tersedia
        if ($hasBooksTable) {
            $katKey = strtolower(trim($kategori));
            $catId = $categoryCache[$katKey] ?? null;
            if (!$catId) {
                $insCat = mysqli_prepare($conn, "INSERT INTO categories (name, created_at, updated_at) VALUES (?, NOW(), NOW())");
                mysqli_stmt_bind_param($insCat, "s", $kategori);
                if (@mysqli_stmt_execute($insCat)) {
                    $catId = mysqli_insert_id($conn);
                    $categoryCache[$katKey] = $catId;
                } else {
                    $catId = 1;
                }
                @mysqli_stmt_close($insCat);
            }

            $stmtBooks = mysqli_prepare($conn,
                "INSERT INTO books (id, category_id, title, call_number, author, isbn, stock, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE 
                    category_id = VALUES(category_id),
                    title = VALUES(title),
                    call_number = VALUES(call_number),
                    author = VALUES(author),
                    isbn = VALUES(isbn),
                    stock = VALUES(stock),
                    updated_at = NOW()"
            );
            if ($stmtBooks) {
                $isbnVal = (trim((string)$isbn) !== '') ? trim((string)$isbn) : null;
                mysqli_stmt_bind_param($stmtBooks, "iissssi", $newBookId, $catId, $judul, $callNumber, $penulis, $isbnVal, $stok);
                @mysqli_stmt_execute($stmtBooks);
                @mysqli_stmt_close($stmtBooks);
            }
        }

        // Catat ke log stok
        $judulEsc = mysqli_real_escape_string($conn, $judul);
        $ketEsc = mysqli_real_escape_string($conn, 'Impor buku baru dari file spreadsheet (' . $stok . ' stok)');
        @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES ($newBookId, '$judulEsc', $stok, '$ketEsc', '$admEsc')");

    } else {
        $gagal++;
        $errorList[] = "Baris $baris: Gagal menyimpan '$judul' — " . mysqli_error($conn);
    }
}

mysqli_stmt_close($stmtInsertBuku);

$total = count($rows);
echo json_encode([
    "status"   => "success",
    "berhasil" => $berhasil,
    "gagal"    => $gagal,
    "total"    => $total,
    "errors"   => array_slice($errorList, 0, 20),
    "message"  => "Selesai! $berhasil dari $total buku berhasil diimpor. Gagal: $gagal."
]);
