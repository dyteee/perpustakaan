<?php
@session_start();
error_reporting(0);
header('Content-Type: application/json');

// Hanya admin yang boleh import
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya admin."]);
    return;
}

try {
    include 'koneksi.php';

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
        // Deteksi encoding & BOM
        $raw = file_get_contents($_FILES['excelFile']['tmp_name']);
        // Hapus BOM UTF-8 jika ada
        if (substr($raw, 0, 3) === "\xEF\xBB\xBF") $raw = substr($raw, 3);
        $tmp = tmpfile();
        fwrite($tmp, $raw);
        rewind($tmp);
        $isFirst = true;
        while (($line = fgetcsv($tmp, 0, ',')) !== false) {
            // Jika baris pertama/kedua adalah header yang mengandung kata 'Nama', lewati
            if (stripos(implode(',', $line), 'Nama') !== false) continue;
            
            // Coba delimiter titik koma jika hanya 1 kolom
            if (count($line) === 1) {
                $line = str_getcsv($line[0], ';');
            }
            if (count($line) < 4) continue;
            
            // Format: No (0), Nama (1), NISN (2), Password (3), Jurusan (4), Kelas (5)
            $nama    = trim($line[1] ?? '');
            $nisn    = trim($line[2] ?? '');
            $passwd  = trim($line[3] ?? '');
            $jurs    = trim($line[4] ?? '');
            $kls     = trim($line[5] ?? '');
            
            // Auto-detect role: kelas kosong = guru, ada isi = siswa
            $rl      = ($kls === '') ? 'guru' : 'siswa';
            $rows[] = [
                'nama'     => $nama,
                'nisn'     => $nisn, 
                'username' => $nama, // Username diganti menggunakan Nama
                'password' => $passwd,
                'role'     => $rl,
                'jurusan'  => $jurs,
                'kelas'    => $kls,
            ];
        }
        fclose($tmp);

    } elseif ($useSpreadsheet) {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($_FILES['excelFile']['tmp_name']);
        $sheet  = $spreadsheet->getActiveSheet();
        foreach ($sheet->getRowIterator() as $row) {
            $cells = $row->getCellIterator();
            $cells->setIterateOnlyExistingCells(false);
            $col = [];
            foreach ($cells as $cell) {
                $col[] = trim((string)$cell->getValue());
                if (count($col) >= 6) break;
            }
            
            // Skip baris kosong atau baris header
            if (empty($col[1]) && empty($col[2])) continue;
            if (stripos(implode(',', $col), 'Nama') !== false) continue;

            $nama    = $col[1] ?? '';
            $nisn    = $col[2] ?? '';
            $passwd  = $col[3] ?? '';
            $jurs    = $col[4] ?? '';
            $kls     = $col[5] ?? '';
            $rl      = ($kls === '') ? 'guru' : 'siswa';
            
            $rows[] = [
                'nama'     => $nama,
                'nisn'     => $nisn, 
                'username' => $nama, // Username diganti menggunakan Nama
                'password' => $passwd,
                'role'     => $rl,
                'jurusan'  => $jurs,
                'kelas'    => $kls,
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
    $duplikat  = 0;
    $errorList = [];

    // Cek ketersediaan kolom nama/name di tabel users
    $cek_name = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'name'");
    $has_name = mysqli_num_rows($cek_name) > 0;
    
    $cek_nama = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'nama'");
    $has_nama = mysqli_num_rows($cek_nama) > 0;

    $stmtCheck  = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? OR nisn = ?");
    
    if ($has_name) {
        $stmtInsert = mysqli_prepare($conn, "INSERT INTO users (name, username, nisn, password, role, jurusan, kelas) VALUES (?, ?, ?, ?, ?, ?, ?)");
    } elseif ($has_nama) {
        $stmtInsert = mysqli_prepare($conn, "INSERT INTO users (nama, username, nisn, password, role, jurusan, kelas) VALUES (?, ?, ?, ?, ?, ?, ?)");
    } else {
        $stmtInsert = mysqli_prepare($conn, "INSERT INTO users (username, nisn, password, role, jurusan, kelas) VALUES (?, ?, ?, ?, ?, ?)");
    }

    if (!$stmtCheck || !$stmtInsert) {
        echo json_encode(["status" => "error", "message" => "Gagal menyiapkan query database: " . mysqli_error($conn)]);
        return;
    }

    foreach ($rows as $i => $r) {
        $baris    = $i + 2;
        $nama     = $r['nama'];
        $nisn     = $r['nisn'] ?? '';
        $username = $r['username'];
        $password = $r['password'];
        $role     = $r['role'];
        $jurusan  = $r['jurusan'];
        $kelas    = $r['kelas']; // boleh kosong untuk guru

        // Validasi wajib
        if ($username === '' || $password === '') {
            $gagal++;
            $errorList[] = "Baris $baris: username/nisn dan password tidak boleh kosong.";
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

        // Jika nama kosong, gunakan username sebagai fallback
        if ($nama === '') $nama = $username;

        // kelas boleh '' (guru umumnya tidak ada kelas)
        // tabel kelas = varchar(20) NOT NULL → '' valid

        // Cek duplikat username atau nisn
        mysqli_stmt_bind_param($stmtCheck, "ss", $username, $nisn);
        mysqli_stmt_execute($stmtCheck);
        mysqli_stmt_store_result($stmtCheck);
        if (mysqli_stmt_num_rows($stmtCheck) > 0) {
            $duplikat++;
            $errorList[] = "Baris $baris: Nama '$username' atau NISN '$nisn' sudah terdaftar, dilewati.";
            continue;
        }

        // Hash password — bcrypt ~60 kar, kolom varchar(100) cukup
        $hashedPwd = password_hash($password, PASSWORD_DEFAULT);

        if ($has_name || $has_nama) {
            mysqli_stmt_bind_param($stmtInsert, "sssssss", $nama, $username, $nisn, $hashedPwd, $role, $jurusan, $kelas);
        } else {
            mysqli_stmt_bind_param($stmtInsert, "ssssss", $username, $nisn, $hashedPwd, $role, $jurusan, $kelas);
        }
        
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
} catch (\Throwable $e) {
    echo json_encode(["status" => "error", "message" => "Terjadi kesalahan (Throwable): " . $e->getMessage()]);
}