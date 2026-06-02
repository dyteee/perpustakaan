<?php
session_start();
header('Content-Type: application/json');

// Hanya admin & guru yang boleh import buku
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'guru'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid."]);
    exit;
}

if (empty($_FILES['excelFile']['tmp_name'])) {
    echo json_encode(["status" => "error", "message" => "File Excel wajib diunggah!"]);
    exit;
}

$ext = strtolower(pathinfo($_FILES['excelFile']['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
    echo json_encode(["status" => "error", "message" => "Format file harus .xlsx, .xls, atau .csv"]);
    exit;
}

// Deteksi PhpSpreadsheet
$useSpreadsheet = false;
foreach ([__DIR__ . '/vendor/autoload.php', __DIR__ . '/../vendor/autoload.php'] as $path) {
    if (file_exists($path)) {
        require_once $path;
        if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            $useSpreadsheet = true;
            break;
        }
    }
}

$rows = [];

if ($ext === 'csv') {
    $raw = file_get_contents($_FILES['excelFile']['tmp_name']);
    if (substr($raw, 0, 3) === "\xEF\xBB\xBF") $raw = substr($raw, 3); // hapus BOM
    $tmp = tmpfile();
    fwrite($tmp, $raw);
    rewind($tmp);
    $isFirst = true;
    while (($line = fgetcsv($tmp, 0, ',')) !== false) {
        if ($isFirst) { $isFirst = false; continue; }
        if (count($line) === 1) $line = str_getcsv($line[0], ';');
        if (count($line) < 2) continue;
        $rows[] = [
            'judul'    => trim($line[0] ?? ''),
            'penulis'  => trim($line[1] ?? ''),
            'kategori' => trim($line[2] ?? 'Umum'),
            'stok'     => intval($line[3] ?? 1),
        ];
    }
    fclose($tmp);

} elseif ($useSpreadsheet) {
    try {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($_FILES['excelFile']['tmp_name']);
        $sheet  = $spreadsheet->getActiveSheet();
        $isFirst = true;
        foreach ($sheet->getRowIterator() as $row) {
            if ($isFirst) { $isFirst = false; continue; }
            $cells = $row->getCellIterator();
            $cells->setIterateOnlyExistingCells(false);
            $col = [];
            foreach ($cells as $cell) {
                $col[] = trim((string)$cell->getValue());
                if (count($col) >= 4) break;
            }
            if (empty($col[0])) continue;
            $rows[] = [
                'judul'    => $col[0] ?? '',
                'penulis'  => $col[1] ?? '',
                'kategori' => ($col[2] !== '') ? $col[2] : 'Umum',
                'stok'     => max(0, intval($col[3] ?? 1)),
            ];
        }
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Gagal membaca Excel: " . $e->getMessage()]);
        exit;
    }
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Library PhpSpreadsheet tidak ditemukan. Gunakan format .csv, atau install via Composer: composer require phpoffice/phpspreadsheet"
    ]);
    exit;
}

if (empty($rows)) {
    echo json_encode(["status" => "error", "message" => "Data tidak ditemukan atau file kosong. Pastikan ada header di baris pertama."]);
    exit;
}

$berhasil  = 0;
$gagal     = 0;
$errorList = [];

// Kolom tabel buku: id, judul, penulis, file_pdf, jumlah_baca, created_at, kategori, cover, stok
// file_pdf & cover dikosongkan dulu (bisa diisi upload PDF manual nanti)
// jumlah_baca default 0, created_at default current_timestamp
$stmtInsert = mysqli_prepare($conn,
    "INSERT INTO buku (judul, penulis, kategori, file_pdf, cover, jumlah_baca, stok)
     VALUES (?, ?, ?, '', '', 0, ?)");

foreach ($rows as $i => $r) {
    $baris    = $i + 2;
    $judul    = $r['judul'];
    $penulis  = $r['penulis'];
    $kategori = ($r['kategori'] !== '') ? $r['kategori'] : 'Umum';
    $stok     = max(0, intval($r['stok']));

    if ($judul === '' || $penulis === '') {
        $gagal++;
        $errorList[] = "Baris $baris: Judul dan Penulis tidak boleh kosong.";
        continue;
    }

    // judul = varchar(255), penulis = varchar(255), kategori = varchar(100)
    if (mb_strlen($judul) > 255) {
        $gagal++;
        $errorList[] = "Baris $baris: Judul terlalu panjang (maks 255 karakter).";
        continue;
    }
    if (mb_strlen($kategori) > 100) $kategori = mb_substr($kategori, 0, 100);

    mysqli_stmt_bind_param($stmtInsert, "sssi", $judul, $penulis, $kategori, $stok);
    if (mysqli_stmt_execute($stmtInsert)) {
        $berhasil++;
    } else {
        $gagal++;
        $errorList[] = "Baris $baris: Gagal simpan '$judul' — " . mysqli_error($conn);
    }
}

mysqli_stmt_close($stmtInsert);

$total = count($rows);
echo json_encode([
    "status"   => "success",
    "berhasil" => $berhasil,
    "gagal"    => $gagal,
    "total"    => $total,
    "errors"   => array_slice($errorList, 0, 20),
    "message"  => "Selesai! $berhasil dari $total buku berhasil diimpor. Gagal: $gagal. (File PDF belum ada — upload PDF per buku via menu Tambah Buku.)"
]);