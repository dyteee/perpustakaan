<?php
@session_start();
error_reporting(0);
header('Content-Type: application/json');

// Hanya admin & guru yang boleh import buku
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'guru'])) {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Unauthorized"]);
    return;
}

try {
    include 'koneksi.php';
    include 'google_books_helper.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "Metode tidak valid."]);
        return;
    }

    if (empty($_FILES['excelFile']['tmp_name'])) {
        echo json_encode(["status" => "error", "message" => "File Excel wajib diunggah!"]);
        return;
    }

    $ext = strtolower(pathinfo($_FILES['excelFile']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
        echo json_encode(["status" => "error", "message" => "Format file harus .xlsx, .xls, atau .csv"]);
        return;
    }

    // Deteksi PhpSpreadsheet
    $useSpreadsheet = class_exists('\PhpOffice\PhpSpreadsheet\IOFactory');
    if (!$useSpreadsheet) {
        foreach ([__DIR__ . '/vendor/autoload.php', __DIR__ . '/../vendor/autoload.php', __DIR__ . '/../../vendor/autoload.php'] as $path) {
            if (file_exists($path)) {
                require_once $path;
                if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                    $useSpreadsheet = true;
                    break;
                }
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
                'judul'       => trim($line[0] ?? ''),
                'penulis'     => trim($line[1] ?? ''),
                'kategori'    => trim($line[2] ?? 'Umum'),
                'stok'        => intval($line[3] ?? 1),
                'call_number' => trim($line[4] ?? ''),
            ];
        }
        fclose($tmp);

    } elseif ($useSpreadsheet) {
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
                if (count($col) >= 5) break;
            }
            if (empty($col[0])) continue;
            $rows[] = [
                'judul'       => $col[0] ?? '',
                'penulis'     => $col[1] ?? '',
                'kategori'    => ($col[2] !== '') ? $col[2] : 'Umum',
                'stok'        => max(0, intval($col[3] ?? 1)),
                'call_number' => $col[4] ?? '',
            ];
        }
    } else {
        echo json_encode([
            "status"  => "error",
            "message" => "Library PhpSpreadsheet tidak ditemukan. Gunakan format .csv, atau install via Composer: composer require phpoffice/phpspreadsheet"
        ]);
        return;
    }

    if (empty($rows)) {
        echo json_encode(["status" => "error", "message" => "Data tidak ditemukan atau file kosong. Pastikan ada header di baris pertama."]);
        return;
    }

    $berhasil  = 0;
    $gagal     = 0;
    $errorList = [];

    // Mengecek apakah kolom call_number ada
    $cek_kolom = mysqli_query($conn, "SHOW COLUMNS FROM buku LIKE 'call_number'");
    $has_call_number = mysqli_num_rows($cek_kolom) > 0;

    if ($has_call_number) {
        $stmtInsert = mysqli_prepare($conn,
            "INSERT INTO buku (judul, penulis, kategori, file_pdf, cover, jumlah_baca, stok, call_number)
             VALUES (?, ?, ?, '', ?, 0, ?, ?)");
    } else {
        $stmtInsert = mysqli_prepare($conn,
            "INSERT INTO buku (judul, penulis, kategori, file_pdf, cover, jumlah_baca, stok)
             VALUES (?, ?, ?, '', ?, 0, ?)");
    }

    if (!$stmtInsert) {
        echo json_encode(["status" => "error", "message" => "Gagal menyiapkan query database buku: " . mysqli_error($conn)]);
        return;
    }

    foreach ($rows as $i => $r) {
        $baris    = $i + 2;
        $judul    = $r['judul'];
        $penulis  = $r['penulis'];
        $kategori = ($r['kategori'] !== '') ? $r['kategori'] : 'Umum';
        $stok     = max(0, intval($r['stok']));
        $call_number = $r['call_number'];

        if ($judul === '' || $penulis === '') {
            $gagal++;
            $errorList[] = "Baris $baris: Judul dan Penulis tidak boleh kosong.";
            continue;
        }

        if (mb_strlen($judul) > 255) {
            $gagal++;
            $errorList[] = "Baris $baris: Judul terlalu panjang (maks 255 karakter).";
            continue;
        }
        if (mb_strlen($kategori) > 100) $kategori = mb_substr($kategori, 0, 100);

        // Fetch cover image automatically
        $folder = rtrim(str_replace('resources/legacy', 'public/uploads', str_replace('\\', '/', __DIR__)), '/') . '/';
        // Assume isbn might be in the data, but currently $r only has judul, penulis, dll. We'll use judul.
        $isbn = ''; // For CSV we don't have ISBN yet, so just search by title
        $newCoverName = fetchGoogleBooksCover($judul, $isbn, $folder);

        if ($has_call_number) {
            mysqli_stmt_bind_param($stmtInsert, "ssssis", $judul, $penulis, $kategori, $newCoverName, $stok, $call_number);
        } else {
            mysqli_stmt_bind_param($stmtInsert, "ssssi", $judul, $penulis, $kategori, $newCoverName, $stok);
        }
        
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
} catch (\Throwable $e) {
    echo json_encode(["status" => "error", "message" => "Terjadi kesalahan (Throwable): " . $e->getMessage()]);
}