<?php
@set_time_limit(300);
@ini_set('max_execution_time', '300');
@ini_set('memory_limit', '512M');
@ini_set('display_errors', '0');
error_reporting(0);
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Cek akses admin dari native session maupun Laravel Auth session
$isAdmin = false;
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $isAdmin = true;
} elseif (class_exists('\Illuminate\Support\Facades\Auth') && \Illuminate\Support\Facades\Auth::check()) {
    $user = \Illuminate\Support\Facades\Auth::user();
    if ($user && $user->role === 'admin') {
        $isAdmin = true;
    }
} elseif (function_exists('session') && session('role') === 'admin') {
    $isAdmin = true;
}

if (!$isAdmin) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Sesi login admin telah habis, silakan login ulang."]);
    exit;
}

include 'koneksi.php';
if (!isset($conn) || !$conn) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "Koneksi database tidak tersedia."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "Metode request tidak valid."]);
    exit;
}

if (empty($_FILES['excelFile']['tmp_name'])) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "File Excel wajib diunggah!"]);
    exit;
}

$ext = strtolower(pathinfo($_FILES['excelFile']['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "Format file harus .xlsx, .xls, atau .csv"]);
    exit;
}

// Deteksi PhpSpreadsheet
$useSpreadsheet = class_exists('\PhpOffice\PhpSpreadsheet\IOFactory');
if (!$useSpreadsheet) {
    foreach ([
        __DIR__ . '/vendor/autoload.php',
        __DIR__ . '/../vendor/autoload.php',
        __DIR__ . '/../../vendor/autoload.php'
    ] as $path) {
        if (file_exists($path)) {
            require_once $path;
            if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                $useSpreadsheet = true;
                break;
            }
        }
    }
}

$rawRows = [];

if ($ext === 'csv') {
    $raw = file_get_contents($_FILES['excelFile']['tmp_name']);
    // Hapus BOM UTF-8 jika ada
    if (substr($raw, 0, 3) === "\xEF\xBB\xBF") {
        $raw = substr($raw, 3);
    }
    $tmp = tmpfile();
    fwrite($tmp, $raw);
    rewind($tmp);
    while (($line = fgetcsv($tmp, 0, ',')) !== false) {
        if (count($line) === 1) {
            $line = str_getcsv($line[0], ';');
        }
        $line = array_map(function($c) { return trim((string)$c); }, $line);
        if (count(array_filter($line, function($v) { return $v !== ''; })) === 0) {
            continue;
        }
        $rawRows[] = $line;
    }
    fclose($tmp);
} elseif ($useSpreadsheet) {
    try {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($_FILES['excelFile']['tmp_name']);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true); // Super cepat & hemat memori
        }
        $spreadsheet = $reader->load($_FILES['excelFile']['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($sheet->getRowIterator() as $row) {
            $cells = $row->getCellIterator();
            $cells->setIterateOnlyExistingCells(false);
            $col = [];
            foreach ($cells as $cell) {
                $val = $cell->getValue();
                if ($val instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
                    $val = $val->getPlainText();
                }
                $col[] = trim((string)$val);
            }
            if (count(array_filter($col, function($v) { return $v !== ''; })) === 0) {
                continue;
            }
            $rawRows[] = $col;
        }
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    } catch (\Throwable $e) {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(["status" => "error", "message" => "Gagal membaca berkas Excel: " . $e->getMessage()]);
        exit;
    }
} else {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        "status"  => "error",
        "message" => "Library PhpSpreadsheet tidak ditemukan. Gunakan format .csv atau pasang phpoffice/phpspreadsheet."
    ]);
    exit;
}

if (empty($rawRows)) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "Data tidak ditemukan atau file kosong."]);
    exit;
}

// Deteksi struktur header kolom secara cerdas
$header = $rawRows[0];
$isHeader = false;
$colMap = [
    'username' => -1,
    'nisn'     => -1,
    'password' => -1,
    'role'     => -1,
    'jurusan'  => -1,
    'kelas'    => -1,
];

foreach ($header as $idx => $val) {
    $v = strtolower(trim($val));
    if (preg_match('/^(user|username|nama\s*pengguna|nama\s*siswa|nama|name)$/i', $v)) {
        if ($colMap['username'] === -1) $colMap['username'] = $idx;
        $isHeader = true;
    } elseif (preg_match('/^(nisn|nis|nip|no\s*induk)$/i', $v)) {
        if ($colMap['nisn'] === -1) $colMap['nisn'] = $idx;
        $isHeader = true;
    } elseif (preg_match('/^(pass|password|sandi|kata\s*sandi)$/i', $v)) {
        if ($colMap['password'] === -1) $colMap['password'] = $idx;
        $isHeader = true;
    } elseif (preg_match('/^(role|peran|level|tipe)$/i', $v)) {
        if ($colMap['role'] === -1) $colMap['role'] = $idx;
        $isHeader = true;
    } elseif (preg_match('/^(jurusan|prodi|program|keahlian)$/i', $v)) {
        if ($colMap['jurusan'] === -1) $colMap['jurusan'] = $idx;
        $isHeader = true;
    } elseif (preg_match('/^(kelas|rombel|tingkat)$/i', $v)) {
        if ($colMap['kelas'] === -1) $colMap['kelas'] = $idx;
        $isHeader = true;
    }
}

$startRowIdx = 0;
if ($isHeader) {
    $startRowIdx = 1;
} else {
    // Fallback jika tidak ada header teks
    $colCount = count($rawRows[0]);
    if ($colCount >= 6) {
        $colMap = [
            'username' => 1,
            'nisn'     => 2,
            'password' => 3,
            'role'     => -1,
            'jurusan'  => 4,
            'kelas'    => 5,
        ];
    } else {
        $colMap = [
            'username' => 0,
            'password' => 1,
            'role'     => 2,
            'jurusan'  => 3,
            'kelas'    => 4,
            'nisn'     => -1,
        ];
    }
}

if ($colMap['username'] === -1) $colMap['username'] = 0;
if ($colMap['password'] === -1) $colMap['password'] = 1;

$parsedRows = [];
for ($i = $startRowIdx; $i < count($rawRows); $i++) {
    $row = $rawRows[$i];
    $u = trim($row[$colMap['username']] ?? '');
    $p = trim($row[$colMap['password']] ?? '');
    $r = ($colMap['role'] !== -1) ? strtolower(trim($row[$colMap['role']] ?? '')) : '';
    $j = ($colMap['jurusan'] !== -1) ? trim($row[$colMap['jurusan']] ?? '') : '';
    $k = ($colMap['kelas'] !== -1) ? trim($row[$colMap['kelas']] ?? '') : '';
    $n = ($colMap['nisn'] !== -1) ? trim($row[$colMap['nisn']] ?? '') : '';

    if ($u === '' && $p === '') {
        continue;
    }

    $parsedRows[] = [
        'row_number' => $i + 1,
        'username'   => $u,
        'password'   => $p,
        'role'       => $r,
        'jurusan'    => $j,
        'kelas'      => $k,
        'nisn'       => $n,
    ];
}

if (empty($parsedRows)) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "Data pengguna tidak ditemukan dalam file."]);
    exit;
}

// Muat daftar pengguna yang sudah ada di database untuk deteksi duplikat cepat & akurat
$existingUsernames = [];
$existingNisns = [];

$resCheck = mysqli_query($conn, "SELECT LOWER(TRIM(username)) AS uname, TRIM(nisn) AS nsn FROM users");
if ($resCheck) {
    while ($row = mysqli_fetch_assoc($resCheck)) {
        if (!empty($row['uname'])) {
            $existingUsernames[$row['uname']] = true;
        }
        if (!empty($row['nsn'])) {
            $existingNisns[$row['nsn']] = true;
        }
    }
}

$berhasil     = 0;
$gagal        = 0;
$duplikat     = 0;
$errorList    = [];
$pwdHashCache = [];

$stmtInsert = mysqli_prepare($conn, "INSERT INTO users (username, nisn, password, role, jurusan, kelas) VALUES (?, ?, ?, ?, ?, ?)");
if (!$stmtInsert) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "Gagal menyiapkan query database: " . mysqli_error($conn)]);
    exit;
}

// Gunakan transaksi untuk optimasi penyimpanan massal
mysqli_begin_transaction($conn);

foreach ($parsedRows as $item) {
    $rowNum   = $item['row_number'];
    $username = $item['username'];
    $password = $item['password'];
    $role     = $item['role'];
    $jurusan  = $item['jurusan'];
    $kelas    = $item['kelas'];
    $nisn     = $item['nisn'];

    // Validasi wajib
    if ($username === '' || $password === '') {
        $gagal++;
        $errorList[] = "Baris $rowNum: Username dan password tidak boleh kosong.";
        continue;
    }

    // Role default
    if ($role === '') {
        $role = ($kelas === '') ? 'guru' : 'siswa';
    }
    if (!in_array($role, ['guru', 'siswa', 'admin'])) {
        $role = 'siswa';
    }

    // Jurusan default
    if ($jurusan === '') {
        $jurusan = ($role === 'guru') ? 'Guru' : 'Umum';
    }

    // Cek apakah user sudah ada (berdasarkan username atau NISN)
    $unameKey = strtolower($username);
    $isDup = false;
    $dupReason = '';

    if (isset($existingUsernames[$unameKey])) {
        $isDup = true;
        $dupReason = "Username '$username' sudah terdaftar";
    } elseif ($nisn !== '' && isset($existingNisns[$nisn])) {
        $isDup = true;
        $dupReason = "NISN '$nisn' sudah terdaftar";
    }

    // Jika sudah ada user yang sama, JANGAN ditambahkan (lewati)
    if ($isDup) {
        $duplikat++;
        $errorList[] = "Baris $rowNum: $dupReason, dilewati.";
        continue;
    }

    // Cache password hash untuk menghindari beban komputasi berulang
    if (isset($pwdHashCache[$password])) {
        $hashedPwd = $pwdHashCache[$password];
    } else {
        $hashedPwd = password_hash($password, PASSWORD_DEFAULT);
        $pwdHashCache[$password] = $hashedPwd;
    }

    $nisnParam = ($nisn !== '') ? $nisn : null;

    mysqli_stmt_bind_param($stmtInsert, "ssssss", $username, $nisnParam, $hashedPwd, $role, $jurusan, $kelas);

    if (mysqli_stmt_execute($stmtInsert)) {
        $berhasil++;
        // Tandai username dan nisn di memori agar baris berikutnya jika duplikat langsung dilewati
        $existingUsernames[$unameKey] = true;
        if ($nisn !== '') {
            $existingNisns[$nisn] = true;
        }
    } else {
        $errCode = mysqli_errno($conn);
        if ($errCode === 1062) {
            $duplikat++;
            $errorList[] = "Baris $rowNum: User '$username' sudah ada di sistem, dilewati.";
            $existingUsernames[$unameKey] = true;
            if ($nisn !== '') {
                $existingNisns[$nisn] = true;
            }
        } else {
            $gagal++;
            $errorList[] = "Baris $rowNum: Gagal menyimpan '$username' — " . mysqli_error($conn);
        }
    }
}

mysqli_commit($conn);
mysqli_stmt_close($stmtInsert);

$total = count($parsedRows);
ob_clean();
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    "status"   => "success",
    "berhasil" => $berhasil,
    "duplikat" => $duplikat,
    "gagal"    => $gagal,
    "total"    => $total,
    "errors"   => array_slice($errorList, 0, 30),
    "message"  => "Selesai! $berhasil pengguna baru berhasil ditambahkan." .
                  ($duplikat > 0 ? " $duplikat pengguna sudah ada dilewati." : "") .
                  ($gagal > 0 ? " $gagal data tidak valid." : "")
]);
exit;