<?php
@set_time_limit(300);
@ini_set('max_execution_time', '300');
@ini_set('memory_limit', '512M');
@ini_set('display_errors', '0');
error_reporting(0);
ob_start();

// Shutdown handler: pastikan fatal error tidak pernah mengembalikan halaman HTML ke client
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            "status"  => "error",
            "message" => "Terjadi kesalahan fatal di server: " . $err['message']
        ]);
    }
});

function sendJsonResponse(array $payload): void {
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($payload);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

try {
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
        sendJsonResponse(["status" => "error", "message" => "Akses ditolak. Sesi login admin telah habis, silakan login ulang."]);
    }

    if (file_exists(__DIR__ . '/koneksi.php')) {
        require_once __DIR__ . '/koneksi.php';
    } elseif (file_exists(__DIR__ . '/../koneksi.php')) {
        require_once __DIR__ . '/../koneksi.php';
    } else {
        require_once 'koneksi.php';
    }

    if (!isset($conn) || !$conn) {
        sendJsonResponse(["status" => "error", "message" => "Koneksi database tidak tersedia."]);
    }

    require_once __DIR__ . '/member_code_helper.php';
    ensureKodeAnggotaColumn($conn);

    // Matikan exception mysqli otomatis di PHP 8.1+ agar error SQL tertangani rapi per baris
    if (function_exists('mysqli_report')) {
        @mysqli_report(MYSQLI_REPORT_OFF);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonResponse(["status" => "error", "message" => "Metode request tidak valid."]);
    }

    if (!isset($_FILES['excelFile'])) {
        sendJsonResponse(["status" => "error", "message" => "File Excel/CSV belum dipilih atau ukuran file melebihi batas upload server."]);
    }

    $uploadErr = $_FILES['excelFile']['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($uploadErr !== UPLOAD_ERR_OK) {
        $errMessages = [
            UPLOAD_ERR_INI_SIZE   => "Ukuran file melebihi batas upload_max_filesize pada konfigurasi PHP server.",
            UPLOAD_ERR_FORM_SIZE  => "Ukuran file melebihi batas maksimum form.",
            UPLOAD_ERR_PARTIAL    => "File hanya terunggah sebagian, silakan coba lagi.",
            UPLOAD_ERR_NO_FILE    => "File Excel wajib diunggah!",
            UPLOAD_ERR_NO_TMP_DIR => "Direktori temporary server tidak tersedia.",
            UPLOAD_ERR_CANT_WRITE => "Gagal menulis file ke penyimpanan sementara server.",
            UPLOAD_ERR_EXTENSION  => "Proses upload file dihentikan oleh ekstensi PHP."
        ];
        sendJsonResponse(["status" => "error", "message" => $errMessages[$uploadErr] ?? "Gagal mengunggah file (Kode: $uploadErr)."]);
    }

    $tmpPath = $_FILES['excelFile']['tmp_name'];
    if (empty($tmpPath) || !file_exists($tmpPath)) {
        sendJsonResponse(["status" => "error", "message" => "File Excel wajib diunggah!"]);
    }

    $ext = strtolower(pathinfo($_FILES['excelFile']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
        sendJsonResponse(["status" => "error", "message" => "Format file harus .xlsx, .xls, atau .csv"]);
    }

    // Deteksi PhpSpreadsheet
    $useSpreadsheet = class_exists('\PhpOffice\PhpSpreadsheet\IOFactory');
    if (!$useSpreadsheet) {
        foreach ([
            __DIR__ . '/vendor/autoload.php',
            __DIR__ . '/../vendor/autoload.php',
            __DIR__ . '/../../vendor/autoload.php',
            dirname(__DIR__, 2) . '/vendor/autoload.php',
            dirname(__DIR__, 3) . '/vendor/autoload.php',
            'c:/xampp/htdocs/perpustakaan/vendor/autoload.php',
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

    // Helper: parse HTML table (.xls hasil ekspor web/Dapodik) tanpa ketergantungan ekstensi DOM
    $parseHtmlTableFallback = function (string $content): array {
        $rows = [];
        if (preg_match_all('/<tr\b[^>]*>(.*?)<\/tr>/is', $content, $trMatches)) {
            foreach ($trMatches[1] as $trHtml) {
                $cols = [];
                if (preg_match_all('/<(?:td|th)\b[^>]*>(.*?)<\/(?:td|th)>/is', $trHtml, $tdMatches)) {
                    foreach ($tdMatches[1] as $cellHtml) {
                        $text = html_entity_decode(strip_tags($cellHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $text = trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $text)));
                        $cols[] = $text;
                    }
                }
                if (count(array_filter($cols, function ($v) { return $v !== ''; })) > 0) {
                    $rows[] = $cols;
                }
            }
        }
        return $rows;
    };

    // Helper: parse XML Spreadsheet 2003 (.xls)
    $parseXml2003Fallback = function (string $content): array {
        $rows = [];
        if (preg_match_all('/<(?:ss:)?Row\b[^>]*>(.*?)<\/(?:ss:)?Row>/is', $content, $rowMatches)) {
            foreach ($rowMatches[1] as $rowXml) {
                $cols = [];
                if (preg_match_all('/<(?:ss:)?Cell\b([^>]*)>(.*?)<\/(?:ss:)?Cell>/is', $rowXml, $cellMatches, PREG_SET_ORDER)) {
                    $colIdx = 0;
                    foreach ($cellMatches as $cm) {
                        if (preg_match('/ss:Index="(\d+)"/i', $cm[1], $idxM)) {
                            $targetIdx = max(0, intval($idxM[1]) - 1);
                            while ($colIdx < $targetIdx) {
                                $cols[] = '';
                                $colIdx++;
                            }
                        }
                        $val = '';
                        if (preg_match('/<(?:ss:)?Data\b[^>]*>(.*?)<\/(?:ss:)?Data>/is', $cm[2], $dataM)) {
                            $val = html_entity_decode(strip_tags($dataM[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        }
                        $cols[] = trim($val);
                        $colIdx++;
                    }
                }
                if (count(array_filter($cols, function ($v) { return $v !== ''; })) > 0) {
                    $rows[] = $cols;
                }
            }
        }
        return $rows;
    };

    // Helper: parse CSV/TSV teks
    $parseDelimitedText = function (string $raw): array {
        $rows = [];
        if (substr($raw, 0, 3) === "\xEF\xBB\xBF") {
            $raw = substr($raw, 3);
        } elseif (substr($raw, 0, 2) === "\xFF\xFE" || substr($raw, 0, 2) === "\xFE\xFF") {
            if (function_exists('mb_convert_encoding')) {
                $raw = mb_convert_encoding($raw, 'UTF-8', 'UTF-16');
            }
        }

        // Auto-detect delimiter dari baris pertama yang tidak kosong
        $delimiter = ',';
        $firstLine = strtok($raw, "\r\n");
        if ($firstLine !== false) {
            $tabCount = substr_count($firstLine, "\t");
            $semiCount = substr_count($firstLine, ';');
            $commaCount = substr_count($firstLine, ',');
            if ($tabCount >= $semiCount && $tabCount >= $commaCount && $tabCount > 0) {
                $delimiter = "\t";
            } elseif ($semiCount > $commaCount) {
                $delimiter = ';';
            }
        }

        $tmp = tmpfile();
        fwrite($tmp, $raw);
        rewind($tmp);
        while (($line = fgetcsv($tmp, 0, $delimiter)) !== false) {
            if (count($line) === 1 && $delimiter === ',' && strpos($line[0], ';') !== false) {
                $line = str_getcsv($line[0], ';');
            }
            $line = array_map(function ($c) { return trim((string)$c); }, $line);
            if (count(array_filter($line, function ($v) { return $v !== ''; })) === 0) {
                continue;
            }
            $rows[] = $line;
        }
        fclose($tmp);
        return $rows;
    };

    $rawRows = [];
    $headSample = @file_get_contents($tmpPath, false, null, 0, 4096) ?: '';
    $isOleBinary = (substr($headSample, 0, 4) === "\xD0\xCF\x11\xE0");
    $isZipBinary = (substr($headSample, 0, 2) === "PK");
    $isHtmlLike  = (!$isOleBinary && !$isZipBinary && preg_match('/<\s*(?:!doctype|html|table|thead|tbody|tr)\b/i', $headSample));
    $isXmlSheet  = (!$isOleBinary && !$isZipBinary && preg_match('/<\?xml|<(?:ss:)?Workbook\b/i', $headSample));

    if ($ext === 'csv') {
        $raw = @file_get_contents($tmpPath);
        if ($raw === false) {
            sendJsonResponse(["status" => "error", "message" => "Gagal membaca isi file CSV."]);
        }
        $rawRows = $parseDelimitedText($raw);
    } else {
        $spreadsheetErr = null;
        if ($useSpreadsheet) {
            try {
                // Pilih reader secara eksplisit jika signature jelas, karena tmp_name tidak berakhiran .xls/.xlsx
                $reader = null;
                if ($isOleBinary) {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xls');
                } elseif ($isZipBinary) {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
                } else {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($tmpPath);
                }

                if ($reader) {
                    if (method_exists($reader, 'setReadDataOnly')) {
                        $reader->setReadDataOnly(true);
                    }
                    if (method_exists($reader, 'setReadEmptyCells')) {
                        $reader->setReadEmptyCells(false);
                    }
                    if (method_exists($reader, 'setIncludeCharts')) {
                        $reader->setIncludeCharts(false);
                    }
                }

                $spreadsheet = $reader->load($tmpPath);
                $sheet = $spreadsheet->getActiveSheet();
                $maxDataRow = max(1, (int)$sheet->getHighestDataRow());
                $maxColStr  = $sheet->getHighestDataColumn();
                $maxColIdx  = min(80, max(1, \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($maxColStr)));
                $endColStr  = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($maxColIdx);

                foreach ($sheet->getRowIterator(1, $maxDataRow) as $row) {
                    $cells = $row->getCellIterator('A', $endColStr);
                    $cells->setIterateOnlyExistingCells(true);
                    $col = [];
                    $hasNonEmpty = false;
                    foreach ($cells as $cell) {
                        $cIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($cell->getColumn()) - 1;
                        $val = $cell->getValue();
                        if ($val instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
                            $val = $val->getPlainText();
                        } elseif (is_bool($val)) {
                            $val = $val ? '1' : '0';
                        } elseif (is_float($val) && floor($val) == $val && abs($val) < 1e15) {
                            $val = sprintf('%.0f', $val);
                        }
                        $strVal = trim((string)$val);
                        if ($strVal !== '') {
                            $hasNonEmpty = true;
                        }
                        $col[$cIdx] = $strVal;
                    }
                    if (!$hasNonEmpty) {
                        continue;
                    }
                    // Normalisasi array agar indeks 0..max terurut tanpa gap
                    $maxIdxInRow = max(array_keys($col));
                    $normRow = [];
                    for ($ci = 0; $ci <= $maxIdxInRow; $ci++) {
                        $normRow[] = $col[$ci] ?? '';
                    }
                    $rawRows[] = $normRow;
                }
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            } catch (\Throwable $e) {
                $spreadsheetErr = $e->getMessage();
                $rawRows = [];
            }
        }

        // Fallback jika PhpSpreadsheet tidak tersedia atau gagal membaca file .xls (HTML/XML/CSV berkedok .xls)
        if (empty($rawRows)) {
            if ($isHtmlLike) {
                $rawContent = @file_get_contents($tmpPath) ?: '';
                $rawRows = $parseHtmlTableFallback($rawContent);
            } elseif ($isXmlSheet) {
                $rawContent = @file_get_contents($tmpPath) ?: '';
                $rawRows = $parseXml2003Fallback($rawContent);
            } elseif (!$isOleBinary && !$isZipBinary) {
                $rawContent = @file_get_contents($tmpPath) ?: '';
                if ($rawContent !== '' && strpos($rawContent, "\x00\x00\x00") === false) {
                    $rawRows = $parseDelimitedText($rawContent);
                }
            }

            if (empty($rawRows)) {
                if ($spreadsheetErr) {
                    sendJsonResponse(["status" => "error", "message" => "Gagal membaca berkas Excel: " . $spreadsheetErr]);
                } elseif (!$useSpreadsheet) {
                    sendJsonResponse([
                        "status"  => "error",
                        "message" => "Library PhpSpreadsheet tidak ditemukan di server. Gunakan format .csv atau pasang phpoffice/phpspreadsheet."
                    ]);
                }
            }
        }
    }

    if (empty($rawRows)) {
        sendJsonResponse(["status" => "error", "message" => "Data tidak ditemukan atau file kosong."]);
    }

    // Helper normalisasi header
    $buildColMap = function (array $row): array {
        $map = [
            'username' => -1,
            'nisn'     => -1,
            'nis'      => -1,
            'nisn_nis' => -1,
            'password' => -1,
            'jk'       => -1,
            'role'     => -1,
            'jurusan'  => -1,
            'kelas'    => -1,
        ];
        $score = 0;

        foreach ($row as $idx => $val) {
            $v = strtolower(trim(preg_replace('/\s+/', ' ', (string)$val)));
            if ($v === '') continue;

            if (preg_match('/^(user|username|nama\s*pengguna|nama\s*lengkap|nama\s*siswa|nama\s*peserta(\s*didik)?|peserta\s*didik|nama(\s*\(.*\))?|name)$/i', $v)) {
                if ($map['username'] === -1) { $map['username'] = $idx; $score += 2; }
            } elseif (preg_match('/^nisn\s*\/\s*nis$/i', $v) || preg_match('/^nis\s*\/\s*nisn$/i', $v)) {
                if ($map['nisn_nis'] === -1) { $map['nisn_nis'] = $idx; $score += 2; }
            } elseif (preg_match('/^(nisn)$/i', $v)) {
                if ($map['nisn'] === -1) { $map['nisn'] = $idx; $score += 2; }
            } elseif (preg_match('/^(nis|nipd|nip|no\s*induk)$/i', $v)) {
                if ($map['nis'] === -1) { $map['nis'] = $idx; $score += 1; }
            } elseif (preg_match('/^(pass|password|sandi|kata\s*sandi)$/i', $v)) {
                if ($map['password'] === -1) { $map['password'] = $idx; $score += 2; }
            } elseif (preg_match('/^(jk|jenis\s*kelamin|kelamin|l\/p|gender)$/i', $v)) {
                if ($map['jk'] === -1) { $map['jk'] = $idx; $score += 1; }
            } elseif (preg_match('/^(role|peran|level|tipe)$/i', $v)) {
                if ($map['role'] === -1) { $map['role'] = $idx; $score += 2; }
            } elseif (preg_match('/^(jurusan|prodi|program|program\s*keahlian|kompetensi\s*keahlian|keahlian)$/i', $v)) {
                if ($map['jurusan'] === -1) { $map['jurusan'] = $idx; $score += 2; }
            } elseif (preg_match('/^(kelas|rombel|rombel\s*saat\s*ini|tingkat)$/i', $v)) {
                if ($map['kelas'] === -1) { $map['kelas'] = $idx; $score += 2; }
            }
        }

        // Jika hanya ada kolom NIS/NIPD tanpa NISN, pakai NIS/NIPD sebagai NISN
        if ($map['nisn'] === -1 && $map['nis'] !== -1) {
            $map['nisn'] = $map['nis'];
        }

        return ['map' => $map, 'score' => $score];
    };

    // Scan hingga 40 baris pertama untuk menemukan baris header (mendukung ekspor Dapodik / daftar hadir dengan kop)
    $bestHeaderIdx = -1;
    $bestScore = 0;
    $colMap = null;
    $scanLimit = min(40, count($rawRows));

    for ($r = 0; $r < $scanLimit; $r++) {
        $detected = $buildColMap($rawRows[$r]);
        if ($detected['score'] > $bestScore) {
            $bestScore = $detected['score'];
            $bestHeaderIdx = $r;
            $colMap = $detected['map'];
        }
    }

    $startRowIdx = 0;
    if ($bestHeaderIdx !== -1 && $bestScore >= 2) {
        $startRowIdx = $bestHeaderIdx + 1;
    } else {
        // Fallback jika tidak ada baris header teks yang dikenali
        $colCount = count($rawRows[0]);
        if ($colCount >= 6) {
            $colMap = [
                'username' => 1,
                'nisn'     => 2,
                'nis'      => -1,
                'nisn_nis' => -1,
                'password' => 3,
                'jk'       => -1,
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
                'nis'      => -1,
                'nisn_nis' => -1,
                'jk'       => -1,
            ];
        }
    }

    if ($colMap['username'] === -1) {
        $colMap['username'] = 0;
    }

    $currentSectionKelas = '';
    $parsedRows = [];
    for ($i = $startRowIdx; $i < count($rawRows); $i++) {
        $row = $rawRows[$i];
        $rowJoined = implode(' ', array_map('strval', $row));

        // Deteksi baris blok kelas pada ekspor multi-kelas (misal "Kelas : X TKJ 1" atau "Rombel : X AK 1")
        if (preg_match('/(?:kelas|rombel)\s*[:=]\s*([A-Za-z0-9\s\-]+?)(?:\s{2,}|$)/i', $rowJoined, $mSecKls)) {
            $candKls = trim($mSecKls[1]);
            if ($candKls !== '' && strlen($candKls) <= 30) {
                $currentSectionKelas = $candKls;
                continue;
            }
        }

        $u = trim((string)($row[$colMap['username']] ?? ''));
        $p = ($colMap['password'] !== -1) ? trim((string)($row[$colMap['password']] ?? '')) : '';
        $r = ($colMap['role'] !== -1) ? strtolower(trim((string)($row[$colMap['role']] ?? ''))) : '';
        $j = ($colMap['jurusan'] !== -1) ? trim((string)($row[$colMap['jurusan']] ?? '')) : '';
        $k = ($colMap['kelas'] !== -1) ? trim((string)($row[$colMap['kelas']] ?? '')) : '';
        $n = ($colMap['nisn'] !== -1) ? trim((string)($row[$colMap['nisn']] ?? '')) : '';
        $nisVal = ($colMap['nis'] !== -1) ? trim((string)($row[$colMap['nis']] ?? '')) : '';
        $jkVal = ($colMap['jk'] !== -1) ? trim((string)($row[$colMap['jk']] ?? '')) : '';

        // Parse kolom gabungan "NISN / NIS" (misal "0119821783 / 14408")
        if (($colMap['nisn_nis'] ?? -1) !== -1) {
            $nnRaw = trim((string)($row[$colMap['nisn_nis']] ?? ''));
            if (strtolower($nnRaw) === 'nisn / nis' || strtolower($nnRaw) === 'nis / nisn') {
                continue;
            }
            if (strpos($nnRaw, '/') !== false) {
                $parts = array_map('trim', explode('/', $nnRaw, 2));
                if ($n === '' && ($parts[0] ?? '') !== '') $n = $parts[0];
                if ($nisVal === '' && ($parts[1] ?? '') !== '') $nisVal = $parts[1];
            } elseif ($n === '' && $nnRaw !== '') {
                $n = $nnRaw;
            }
        }

        if ($k === '' && $currentSectionKelas !== '') {
            $k = $currentSectionKelas;
        }

        // Bersihkan nilai placeholder pada NISN
        if ($n === '-' || strtolower($n) === 'nisn' || strtolower($n) === 'nipd') {
            if (strtolower($n) === 'nisn' && in_array(strtolower($u), ['nama', 'username', 'nama lengkap', 'nama siswa'], true)) {
                continue; // lewati header berulang
            }
            if ($n === '-') $n = '';
        }

        // Lewati baris kosong, baris rekap absensi, atau baris header berulang
        if ($u === '' && $p === '' && $n === '') {
            continue;
        }
        $uLower = strtolower($u);
        if (in_array($uLower, ['nama', 'username', 'nama lengkap', 'nama siswa', 'nama peserta didik', 'nisn / nis', 'nis / nisn', 'sakit', 'izin', 'alpa', 'alfa', 'jumlah', 'total', 'keterangan'], true)) {
            continue;
        }
        if (preg_match('/^:\s*\d+\s*orang$/i', $u) || preg_match('/^\d{9,10}\s*\/\s*\d+$/', $u)) {
            continue;
        }

        // Jika file tidak punya kolom password (mis. ekspor Dapodik: Nama, NIPD, JK, NISN), gunakan NISN / NIS / JK / default
        if ($p === '') {
            if ($n !== '') {
                $p = $n;
            } elseif ($nisVal !== '') {
                $p = $nisVal;
            } elseif ($jkVal !== '') {
                $p = $jkVal;
            } elseif ($colMap['password'] === -1) {
                $p = '123456';
            }
        }

        $parsedRows[] = [
            'row_number' => $i + 1,
            'username'   => $u,
            'password'   => $p,
            'role'       => $r,
            'jurusan'    => $j,
            'kelas'      => $k,
            'nisn'       => $n,
            'nis'        => $nisVal,
        ];
    }

    if (empty($parsedRows)) {
        sendJsonResponse(["status" => "error", "message" => "Data pengguna tidak ditemukan dalam file."]);
    }

    // Cek panjang kolom kelas/username & ketersediaan kolom nis agar aman dari error "Data too long"
    $hasNisCol = false;
    $colCheckNis = @mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'nis'");
    if ($colCheckNis && mysqli_num_rows($colCheckNis) > 0) {
        $hasNisCol = true;
    }

    $kelasMaxLen = 20;
    $colCheckKelas = @mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'kelas'");
    if ($colCheckKelas && ($ckRow = mysqli_fetch_assoc($colCheckKelas))) {
        if (preg_match('/\((\d+)\)/', $ckRow['Type'] ?? '', $mLen)) {
            $kelasMaxLen = max(10, intval($mLen[1]));
        }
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

    $currentYear = date('Y');
    $nextKodeSeq = getNextKodeAnggotaSeq($conn, $currentYear);

    $insertSql = $hasNisCol
        ? "INSERT INTO users (kode_anggota, username, nisn, nis, password, role, jurusan, kelas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        : "INSERT INTO users (kode_anggota, username, nisn, password, role, jurusan, kelas) VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmtInsert = mysqli_prepare($conn, $insertSql);
    if (!$stmtInsert) {
        sendJsonResponse(["status" => "error", "message" => "Gagal menyiapkan query database: " . mysqli_error($conn)]);
    }

    $truncateStr = function (string $str, int $max): string {
        if ($max <= 0) return $str;
        return function_exists('mb_substr') ? mb_substr($str, 0, $max, 'UTF-8') : substr($str, 0, $max);
    };

    // Gunakan transaksi untuk optimasi penyimpanan massal
    mysqli_begin_transaction($conn);

    foreach ($parsedRows as $item) {
        $rowNum   = $item['row_number'];
        $username = $truncateStr($item['username'], 50);
        $password = $item['password'];
        $role     = $item['role'];
        $jurusan  = $truncateStr($item['jurusan'], 100);
        $kelas    = $truncateStr($item['kelas'], $kelasMaxLen);
        $nisn     = $truncateStr($item['nisn'], 50);
        $nis      = $truncateStr($item['nis'], 50);

        // Validasi wajib
        if ($username === '' || $password === '') {
            $gagal++;
            $errorList[] = "Baris $rowNum: Username dan password tidak boleh kosong.";
            continue;
        }

        // Role default
        if ($role === '') {
            // Jika ada nisn/nis/kelas atau tidak ada kolom role, anggap siswa jika ada kelas/nisn/nis
            $role = ($kelas === '' && $nisn === '' && $nis === '') ? 'guru' : 'siswa';
        }
        if (!in_array($role, ['guru', 'siswa', 'admin'], true)) {
            $role = 'siswa';
        }

        // Ekstrak jurusan otomatis dari kelas (misal "X TKJ 1" -> jurusan "TKJ") bila jurusan kosong
        if ($jurusan === '') {
            if ($role === 'guru') {
                $jurusan = 'Guru';
            } elseif ($kelas !== '' && preg_match('/^(?:X|XI|XII|10|11|12)\s+(.+)$/i', $kelas, $mJur)) {
                $jurusan = $truncateStr(trim($mJur[1]), 100);
            } else {
                $jurusan = 'Umum';
            }
        }

        // Cek apakah user sudah ada (berdasarkan username atau NISN)
        $unameKey = function_exists('mb_strtolower') ? mb_strtolower($username, 'UTF-8') : strtolower($username);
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

        // Cache password hash & gunakan bcrypt cost 4 agar impor ribuan siswa selesai dalam hitungan detik
        if (isset($pwdHashCache[$password])) {
            $hashedPwd = $pwdHashCache[$password];
        } else {
            $hashedPwd = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
            $pwdHashCache[$password] = $hashedPwd;
        }

        $nisnParam = ($nisn !== '') ? $nisn : null;
        $kodeAnggota = $currentYear . '-' . str_pad((string)$nextKodeSeq, 6, '0', STR_PAD_LEFT);

        if ($hasNisCol) {
            mysqli_stmt_bind_param($stmtInsert, "ssssssss", $kodeAnggota, $username, $nisnParam, $nis, $hashedPwd, $role, $jurusan, $kelas);
        } else {
            mysqli_stmt_bind_param($stmtInsert, "sssssss", $kodeAnggota, $username, $nisnParam, $hashedPwd, $role, $jurusan, $kelas);
        }

        if (mysqli_stmt_execute($stmtInsert)) {
            $berhasil++;
            $nextKodeSeq++;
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
    sendJsonResponse([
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

} catch (\Throwable $e) {
    if (isset($conn) && $conn) {
        @mysqli_rollback($conn);
    }
    sendJsonResponse([
        "status"  => "error",
        "message" => "Kesalahan server saat memproses import: " . $e->getMessage()
    ]);
}
