<?php
session_start();
header('Content-Type: application/json');

// Hanya admin yang boleh import
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya admin."]);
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
    // Deteksi encoding & BOM
    $raw = file_get_contents($_FILES['excelFile']['tmp_name']);
    // Hapus BOM UTF-8 jika ada
    if (substr($raw, 0, 3) === "\xEF\xBB\xBF") $raw = substr($raw, 3);
    $tmp = tmpfile();
    fwrite($tmp, $raw);
    rewind($tmp);
    $isFirst = true;
    while (($line = fgetcsv($tmp, 0, ',')) !== false) {
        if ($isFirst) { $isFirst = false; continue; } // skip header
        // Coba delimiter titik koma jika hanya 1 kolom
        if (count($line) === 1) {
            $line = str_getcsv($line[0], ';');
        }
        if (count($line) < 3) continue;
        $rows[] = [
            'username' => trim($line[0] ?? ''),
            'password' => trim($line[1] ?? ''),
            'role'     => strtolower(trim($line[2] ?? '')),
            'jurusan'  => trim($line[3] ?? ''),
            'kelas'    => trim($line[4] ?? ''),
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
                if (count($col) >= 5) break;
            }
            if (empty($col[0])) continue;
            $rows[] = [
                'username' => $col[0] ?? '',
                'password' => $col[1] ?? '',
                'role'     => strtolower($col[2] ?? ''),
                'jurusan'  => $col[3] ?? '',
                'kelas'    => $col[4] ?? '',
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
$duplikat  = 0;
$errorList = [];

$stmtCheck  = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
// Kolom: username, password, role (enum: admin/guru/siswa), jurusan, kelas
$stmtInsert = mysqli_prepare($conn,
    "INSERT INTO users (username, password, role, jurusan, kelas) VALUES (?, ?, ?, ?, ?)");

foreach ($rows as $i => $r) {
    $baris    = $i + 2;
    $username = $r['username'];
    $password = $r['password'];
    $role     = $r['role'];
    $jurusan  = $r['jurusan'];
    $kelas    = $r['kelas']; // boleh kosong, tabel izinkan NOT NULL → simpan ''

    // Validasi wajib
    if ($username === '' || $password === '' || $role === '') {
        $gagal++;
        $errorList[] = "Baris $baris: username, password, dan role tidak boleh kosong.";
        continue;
    }

    // Sesuaikan dengan enum tabel: 'admin','guru','siswa'
    if (!in_array($role, ['guru', 'siswa', 'admin'])) {
        $gagal++;
        $errorList[] = "Baris $baris: Role '$role' tidak valid (isi: guru atau siswa).";
        continue;
    }

    // Default jurusan jika kosong
    if ($jurusan === '') {
        $jurusan = ($role === 'guru') ? 'Guru' : 'Umum';
    }

    // kelas boleh '' (guru umumnya tidak ada kelas)
    // tabel kelas = varchar(20) NOT NULL → '' valid

    // Cek duplikat username
    mysqli_stmt_bind_param($stmtCheck, "s", $username);
    mysqli_stmt_execute($stmtCheck);
    mysqli_stmt_store_result($stmtCheck);
    if (mysqli_stmt_num_rows($stmtCheck) > 0) {
        $duplikat++;
        $errorList[] = "Baris $baris: Username '$username' sudah ada, dilewati.";
        continue;
    }

    // Hash password — bcrypt ~60 kar, kolom varchar(100) cukup
    $hashedPwd = password_hash($password, PASSWORD_DEFAULT);

    mysqli_stmt_bind_param($stmtInsert, "sssss", $username, $hashedPwd, $role, $jurusan, $kelas);
    if (mysqli_stmt_execute($stmtInsert)) {
        $berhasil++;
    } else {
        $gagal++;
        $errorList[] = "Baris $baris: Gagal simpan '$username' — " . mysqli_error($conn);
    }
}

mysqli_stmt_close($stmtCheck);
mysqli_stmt_close($stmtInsert);

$total = count($rows);
echo json_encode([
    "status"   => "success",
    "berhasil" => $berhasil,
    "duplikat" => $duplikat,
    "gagal"    => $gagal,
    "total"    => $total,
    "errors"   => array_slice($errorList, 0, 20),
    "message"  => "Selesai! $berhasil dari $total baris berhasil diimpor. Duplikat: $duplikat. Gagal: $gagal."
]);