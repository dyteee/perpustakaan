<?php
// api_scanner.php — API Endpoint untuk Scanner Sirkulasi & Pencatatan Cepat
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (file_exists(__DIR__ . '/koneksi.php')) {
    require_once __DIR__ . '/koneksi.php';
} elseif (file_exists(__DIR__ . '/../koneksi.php')) {
    require_once __DIR__ . '/../koneksi.php';
} elseif (file_exists(dirname(__DIR__, 2) . '/koneksi.php')) {
    require_once dirname(__DIR__, 2) . '/koneksi.php';
} else {
    require_once 'koneksi.php';
}
require_once __DIR__ . '/member_code_helper.php';
ensureKodeAnggotaColumn($conn);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Helper: Ekstrak ID dari format BK-000150 atau MBR-000005
function extractIdFromCode($code, $prefix = 'BK-') {
    $code = trim($code);
    if (stripos($code, $prefix) === 0) {
        $numPart = substr($code, strlen($prefix));
        return intval($numPart);
    }
    return is_numeric($code) ? intval($code) : 0;
}

// Helper: Cari anggota berdasarkan kode_anggota (2026-000001), MBR-XXXXXX, NISN, username, atau email
function findMemberByIdentifier(mysqli $conn, string $code, bool $allowLike = true): ?array {
    $code = trim($code);
    if ($code === '') {
        return null;
    }

    // 1. Cek kode_anggota exact (format 2026-000001, 2027-000001, dst)
    if (preg_match('/^\d{4}-\d{4,}$/', $code)) {
        $st = mysqli_prepare($conn, "SELECT id, kode_anggota, username, email, role, nisn, kelas, jurusan, foto_profil FROM users WHERE kode_anggota = ? LIMIT 1");
        mysqli_stmt_bind_param($st, "s", $code);
        mysqli_stmt_execute($st);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        if ($row) {
            return $row;
        }
    }

    $extractedId = extractUserIdFromMemberCode($code);

    if ($allowLike) {
        $likePattern = '%' . $code . '%';
        $st = mysqli_prepare(
            $conn,
            "SELECT id, kode_anggota, username, email, role, nisn, kelas, jurusan, foto_profil
             FROM users
             WHERE id = ? OR kode_anggota = ? OR nisn = ? OR username = ? OR email = ? OR username LIKE ?
             ORDER BY (kode_anggota = ?) DESC, (nisn = ?) DESC, (username = ?) DESC
             LIMIT 1"
        );
        mysqli_stmt_bind_param($st, "issssssss", $extractedId, $code, $code, $code, $code, $likePattern, $code, $code, $code);
    } else {
        $st = mysqli_prepare(
            $conn,
            "SELECT id, kode_anggota, username, email, role, nisn, kelas, jurusan, foto_profil
             FROM users
             WHERE id = ? OR kode_anggota = ? OR nisn = ? OR username = ? OR email = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param($st, "issss", $extractedId, $code, $code, $code, $code);
    }

    mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    return $row ?: null;
}

// Helper: Parse format barcode buku dan eksemplar unik (misal BK-000016-02)
function parseBookCodeDetails($code) {
    $code = trim($code);
    $bookId = 0;
    $copyNumber = null;
    $copyBarcode = '';

    if (preg_match('/^BK-?(\d+)(?:-(\d+))?$/i', $code, $m)) {
        $bookId = intval($m[1]);
        if (isset($m[2]) && $m[2] !== '') {
            $copyNumber = intval($m[2]);
            $copyBarcode = sprintf('BK-%06d-%02d', $bookId, $copyNumber);
        } else {
            $copyBarcode = sprintf('BK-%06d', $bookId);
        }
    } elseif (is_numeric($code)) {
        $bookId = intval($code);
        $copyBarcode = sprintf('BK-%06d', $bookId);
    }

    return [
        'book_id' => $bookId,
        'copy_number' => $copyNumber,
        'copy_barcode' => $copyBarcode,
        'is_copy' => ($copyNumber !== null),
        'raw_code' => $code,
    ];
}

// Helper: Ambil tarif denda per hari dari pengaturan database (default 1000)
function getTarifDenda($conn) {
    static $cachedTarif = null;
    if ($cachedTarif !== null) return $cachedTarif;
    $res = @mysqli_query($conn, "SELECT nilai FROM pengaturan WHERE kunci = 'tarif_denda' LIMIT 1");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        if (is_numeric($row['nilai'])) {
            $cachedTarif = intval($row['nilai']);
            return $cachedTarif;
        }
    }
    $cachedTarif = 1000;
    return $cachedTarif;
}

// -------------------------------------------------------------------------
// 1. LOOKUP BOOK
// -------------------------------------------------------------------------
if ($action === 'lookup_book') {
    $code = trim($_GET['code'] ?? $_POST['code'] ?? '');
    if (empty($code)) {
        echo json_encode(['status' => 'error', 'message' => 'Kode atau ID buku tidak boleh kosong']);
        exit;
    }

    $parsed = parseBookCodeDetails($code);
    $extractedId = $parsed['book_id'];
    
    // Cari buku berdasarkan id, call_number, atau isbn
    $sql = "SELECT id, call_number, judul, penulis, penerbit, kategori, cover, stok, isbn, file_pdf 
            FROM buku 
            WHERE id = ? OR call_number = ? OR isbn = ? OR judul = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isss", $extractedId, $code, $code, $code);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $book = mysqli_fetch_assoc($res);

    if (!$book) {
        echo json_encode(['status' => 'error', 'message' => 'Buku dengan kode "' . htmlspecialchars($code) . '" tidak ditemukan.']);
        exit;
    }

    $book['barcode_code'] = 'BK-' . str_pad($book['id'], 6, '0', STR_PAD_LEFT);
    $book['is_copy_scan'] = $parsed['is_copy'];
    $book['scanned_copy_barcode'] = $parsed['is_copy'] ? $parsed['copy_barcode'] : null;
    $book['scanned_copy_number'] = $parsed['copy_number'];

    // Cari apakah buku/salinan sedang dipinjam (active loan)
    $activeLoan = null;
    if ($parsed['is_copy']) {
        // 1. Coba exact match barcode eksemplar
        $loanSql = "SELECT p.*, u.nisn, u.kelas, u.jurusan, u.email 
                    FROM peminjaman p 
                    LEFT JOIN users u ON p.user_id = u.id 
                    WHERE p.buku_id = ? AND p.barcode_buku = ? AND (p.status = 'dipinjam' OR p.status = 'terlambat' OR p.status = 'menunggu_kembali')
                    ORDER BY p.id DESC LIMIT 1";
        $loanStmt = mysqli_prepare($conn, $loanSql);
        mysqli_stmt_bind_param($loanStmt, "is", $book['id'], $parsed['copy_barcode']);
        mysqli_stmt_execute($loanStmt);
        $activeLoan = mysqli_fetch_assoc(mysqli_stmt_get_result($loanStmt));

        // 2. Fallback: coba match nomor eksemplar
        if (!$activeLoan && !empty($parsed['copy_number'])) {
            $loanSql = "SELECT p.*, u.nisn, u.kelas, u.jurusan, u.email 
                        FROM peminjaman p 
                        LEFT JOIN users u ON p.user_id = u.id 
                        WHERE p.buku_id = ? AND p.nomor_eksemplar = ? AND (p.status = 'dipinjam' OR p.status = 'terlambat' OR p.status = 'menunggu_kembali')
                        ORDER BY p.id DESC LIMIT 1";
            $loanStmt = mysqli_prepare($conn, $loanSql);
            $cNum = intval($parsed['copy_number']);
            mysqli_stmt_bind_param($loanStmt, "ii", $book['id'], $cNum);
            mysqli_stmt_execute($loanStmt);
            $activeLoan = mysqli_fetch_assoc(mysqli_stmt_get_result($loanStmt));
        }

        // 3. Fallback: jika buku sedang dipinjam tapi tanpa barcode eksemplar khusus
        if (!$activeLoan) {
            $loanSql = "SELECT p.*, u.nisn, u.kelas, u.jurusan, u.email 
                        FROM peminjaman p 
                        LEFT JOIN users u ON p.user_id = u.id 
                        WHERE p.buku_id = ? AND (p.status = 'dipinjam' OR p.status = 'terlambat' OR p.status = 'menunggu_kembali')
                        ORDER BY p.id DESC LIMIT 1";
            $loanStmt = mysqli_prepare($conn, $loanSql);
            mysqli_stmt_bind_param($loanStmt, "i", $book['id']);
            mysqli_stmt_execute($loanStmt);
            $activeLoan = mysqli_fetch_assoc(mysqli_stmt_get_result($loanStmt));
        }
    } else {
        $loanSql = "SELECT p.*, u.nisn, u.kelas, u.jurusan, u.email 
                    FROM peminjaman p 
                    LEFT JOIN users u ON p.user_id = u.id 
                    WHERE p.buku_id = ? AND (p.status = 'dipinjam' OR p.status = 'terlambat' OR p.status = 'menunggu_kembali')
                    ORDER BY p.id DESC LIMIT 1";
        $loanStmt = mysqli_prepare($conn, $loanSql);
        mysqli_stmt_bind_param($loanStmt, "i", $book['id']);
        mysqli_stmt_execute($loanStmt);
        $activeLoan = mysqli_fetch_assoc(mysqli_stmt_get_result($loanStmt));
    }

    if ($activeLoan) {
        $today = new DateTime();
        $dueDate = new DateTime($activeLoan['tgl_kembali']);
        $daysLate = 0;
        $fine = 0;
        if ($today > $dueDate) {
            $diff = $today->diff($dueDate);
            $daysLate = $diff->days;
            $fine = $daysLate * getTarifDenda($conn);
        }
        $activeLoan['days_late'] = $daysLate;
        $activeLoan['fine_amount'] = $fine;
    }

    echo json_encode([
        'status' => 'success',
        'book' => $book,
        'active_loan' => $activeLoan,
        'parsed_copy' => $parsed
    ]);
    exit;
}

// -------------------------------------------------------------------------
// 1b. SEARCH STUDENTS / MEMBERS (MODAL TEMUKAN SISWA)
// -------------------------------------------------------------------------
if ($action === 'search_students') {
    $q = trim($_GET['q'] ?? $_POST['q'] ?? '');
    $role = trim($_GET['role'] ?? '');

    $where = "WHERE 1=1";
    $params = [];
    $types = "";

    if ($role) {
        $where .= " AND role = ?";
        $params[] = $role;
        $types .= "s";
    } else {
        $where .= " AND role IN ('siswa', 'guru')";
    }

    if ($q !== '') {
        $like = '%' . $q . '%';
        $where .= " AND (username LIKE ? OR nisn LIKE ? OR kode_anggota LIKE ? OR kelas LIKE ? OR jurusan LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= "sssss";
    }

    $sql = "SELECT id, kode_anggota, username, email, role, nisn, kelas, jurusan, foto_profil 
            FROM users 
            $where 
            ORDER BY (role = 'siswa') DESC, username ASC 
            LIMIT 60";
    $stmt = mysqli_prepare($conn, $sql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $students = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $row['member_code'] = formatMemberCodeFromRow($row);
        $students[] = $row;
    }

    echo json_encode(['status' => 'success', 'data' => $students, 'total' => count($students)]);
    exit;
}

// -------------------------------------------------------------------------
// 2. LOOKUP MEMBER
// -------------------------------------------------------------------------
if ($action === 'lookup_member') {
    $code = trim($_GET['code'] ?? $_POST['code'] ?? '');
    if (empty($code)) {
        echo json_encode(['status' => 'error', 'message' => 'Kode atau identitas anggota tidak boleh kosong']);
        exit;
    }

    $member = findMemberByIdentifier($conn, $code, false);

    if (!$member) {
        echo json_encode(['status' => 'error', 'message' => 'Anggota dengan kode/NISN "' . htmlspecialchars($code) . '" tidak ditemukan.']);
        exit;
    }

    $member['member_code'] = formatMemberCodeFromRow($member);

    // Hitung peminjaman aktif anggota
    // Hitung peminjaman aktif anggota & ambil daftar buku yang sedang dipinjam
    $loansList = [];
    $lSql = "SELECT p.*, b.cover, b.penulis, b.call_number, b.isbn 
             FROM peminjaman p 
             LEFT JOIN buku b ON p.buku_id = b.id 
             WHERE p.user_id = ? AND (p.status = 'dipinjam' OR p.status = 'terlambat' OR p.status = 'menunggu_kembali')
             ORDER BY p.id DESC";
    $lStmt = mysqli_prepare($conn, $lSql);
    mysqli_stmt_bind_param($lStmt, "i", $member['id']);
    mysqli_stmt_execute($lStmt);
    $lRes = mysqli_stmt_get_result($lStmt);
    $today = new DateTime();
    while ($lRow = mysqli_fetch_assoc($lRes)) {
        $dueDate = new DateTime($lRow['tgl_kembali']);
        $daysLate = 0;
        $fine = 0;
        if ($today > $dueDate) {
            $diff = $today->diff($dueDate);
            $daysLate = $diff->days;
            $fine = $daysLate * getTarifDenda($conn);
        }
        $lRow['days_late'] = $daysLate;
        $lRow['fine_amount'] = $fine;
        $lRow['fine_formatted'] = 'Rp ' . number_format($fine, 0, ',', '.');
        $lRow['barcode_code'] = !empty($lRow['barcode_buku']) ? $lRow['barcode_buku'] : ('BK-' . str_pad($lRow['buku_id'], 6, '0', STR_PAD_LEFT));
        $lRow['scanned_copy_barcode'] = !empty($lRow['barcode_buku']) ? $lRow['barcode_buku'] : null;
        $lRow['scanned_copy_number'] = !empty($lRow['nomor_eksemplar']) ? intval($lRow['nomor_eksemplar']) : null;
        $loansList[] = $lRow;
    }
    $activeCount = count($loansList);

    // Batas peminjaman fleksibel: siswa sampai 10 buku, guru sampai 15 buku
    $limit = (strtolower($member['role']) === 'siswa') ? 10 : 15;
    $member['active_loans_count'] = $activeCount;
    $member['active_loans'] = $loansList;
    $member['loan_limit'] = $limit;
    $member['can_borrow'] = ($activeCount < $limit);

    echo json_encode([
        'status' => 'success',
        'member' => $member
    ]);
    exit;
}

// -------------------------------------------------------------------------
// 3. QUICK LOAN (PENCATATAN PINJAM DARI SCANNER)
// -------------------------------------------------------------------------
if ($action === 'quick_loan') {
    $bookCode = trim($_POST['book_code'] ?? '');
    $memberCode = trim($_POST['member_code'] ?? '');
    $days = intval($_POST['duration_days'] ?? 7);
    if ($days <= 0) $days = 7;

    if (empty($bookCode) || empty($memberCode)) {
        echo json_encode(['status' => 'error', 'message' => 'Barcode Buku dan Nama / NISN Siswa wajib diisi']);
        exit;
    }

    // Cari User fleksibel: kode_anggota (2026-000001), ID, NISN, Username exact, atau Username mirip (LIKE)
    $user = findMemberByIdentifier($conn, $memberCode, true);
    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'Siswa dengan Nama atau NISN "' . htmlspecialchars($memberCode) . '" tidak ditemukan. Pastikan data siswa sudah terdaftar.']);
        exit;
    }

    // Cek limit pinjam (bisa lebih dari 3 buku, batas maks siswa: 10, guru: 15)
    $maxLimit = (strtolower($user['role']) === 'siswa') ? 10 : 15;
    $stmtC = mysqli_prepare($conn, "SELECT COUNT(*) as jml FROM peminjaman WHERE user_id = ? AND (status = 'dipinjam' OR status = 'terlambat')");
    mysqli_stmt_bind_param($stmtC, "i", $user['id']);
    mysqli_stmt_execute($stmtC);
    $countRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtC));
    if (intval($countRow['jml']) >= $maxLimit) {
        echo json_encode(['status' => 'error', 'message' => 'Batas peminjaman ' . $user['username'] . ' penuh (' . $maxLimit . ' buku). Harap kembalikan buku sebelumnya terlebih dahulu.']);
        exit;
    }

    // Parse kode buku & eksemplar
    $parsedBook = parseBookCodeDetails($bookCode);
    $bookId = $parsedBook['book_id'];

    $stmtB = mysqli_prepare($conn, "SELECT id, judul, kategori, stok FROM buku WHERE id = ? OR call_number = ? OR isbn = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtB, "iss", $bookId, $bookCode, $bookCode);
    mysqli_stmt_execute($stmtB);
    $book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtB));
    if (!$book) {
        echo json_encode(['status' => 'error', 'message' => 'Buku dengan kode "' . htmlspecialchars($bookCode) . '" tidak ditemukan di katalog perpustakaan.']);
        exit;
    }

    if (intval($book['stok']) <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Stok buku "' . $book['judul'] . '" sedang kosong (habis dipinjam).']);
        exit;
    }

    // Tentukan nomor eksemplar & barcode eksemplar unik
    $targetCopyNum = null;
    $targetCopyBarcode = null;

    if ($parsedBook['is_copy']) {
        $targetCopyNum = $parsedBook['copy_number'];
        $targetCopyBarcode = $parsedBook['copy_barcode'];

        // Cek apakah nomor eksemplar ini sedang dipinjam oleh seseorang
        $stmtCheckCopy = mysqli_prepare($conn, "SELECT id, username FROM peminjaman WHERE buku_id = ? AND barcode_buku = ? AND (status = 'dipinjam' OR status = 'terlambat') LIMIT 1");
        mysqli_stmt_bind_param($stmtCheckCopy, "is", $book['id'], $targetCopyBarcode);
        mysqli_stmt_execute($stmtCheckCopy);
        $resCopy = mysqli_stmt_get_result($stmtCheckCopy);
        if ($busyCopy = mysqli_fetch_assoc($resCopy)) {
            echo json_encode([
                'status' => 'error', 
                'message' => 'Salinan #' . $targetCopyNum . ' (' . $targetCopyBarcode . ') dari buku "' . $book['judul'] . '" saat ini sedang dipinjam oleh ' . $busyCopy['username'] . '. Silakan gunakan eksemplar/salinan buku yang lain.'
            ]);
            exit;
        }
    } else {
        // Ambil daftar eksemplar yang sedang dipinjam
        $stmtBusy = mysqli_prepare($conn, "SELECT nomor_eksemplar FROM peminjaman WHERE buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat')");
        mysqli_stmt_bind_param($stmtBusy, "i", $book['id']);
        mysqli_stmt_execute($stmtBusy);
        $busyRes = mysqli_stmt_get_result($stmtBusy);
        $busyCopies = [];
        while ($bRow = mysqli_fetch_assoc($busyRes)) {
            if (!empty($bRow['nomor_eksemplar'])) {
                $busyCopies[] = intval($bRow['nomor_eksemplar']);
            }
        }

        // Cari nomor eksemplar pertama yang masih tersedia
        $maxStock = max(1, intval($book['stok']));
        for ($i = 1; $i <= $maxStock + 5; $i++) {
            if (!in_array($i, $busyCopies)) {
                $targetCopyNum = $i;
                break;
            }
        }
        if (!$targetCopyNum) $targetCopyNum = 1;
        $targetCopyBarcode = sprintf('BK-%06d-%02d', $book['id'], $targetCopyNum);
    }

    // Cek apakah user sedang meminjam salinan / buku yang sama
    if ($parsedBook['is_copy']) {
        $stmtExist = mysqli_prepare($conn, "SELECT id FROM peminjaman WHERE user_id = ? AND barcode_buku = ? AND (status = 'dipinjam' OR status = 'terlambat')");
        mysqli_stmt_bind_param($stmtExist, "is", $user['id'], $targetCopyBarcode);
    } else {
        $stmtExist = mysqli_prepare($conn, "SELECT id FROM peminjaman WHERE user_id = ? AND buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat')");
        mysqli_stmt_bind_param($stmtExist, "ii", $user['id'], $book['id']);
    }
    mysqli_stmt_execute($stmtExist);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmtExist)) > 0) {
        $itemDesc = $parsedBook['is_copy'] ? ('salinan ' . $targetCopyBarcode) : 'buku ini';
        echo json_encode(['status' => 'error', 'message' => 'Siswa ' . $user['username'] . ' sedang meminjam ' . $itemDesc . ' dan belum mengembalikannya.']);
        exit;
    }

    // Hitung tanggal
    $tglPinjam = date('Y-m-d H:i:s');
    $tglKembali = date('Y-m-d', strtotime("+$days days"));
    $status = 'dipinjam';

    // Insert ke tabel peminjaman lengkap dengan barcode_buku & nomor_eksemplar
    $ins = mysqli_prepare($conn, "INSERT INTO peminjaman (user_id, username, role, buku_id, judul_buku, kategori_buku, barcode_buku, nomor_eksemplar, tgl_pinjam, tgl_kembali, status, denda, denda_lunas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)");
    mysqli_stmt_bind_param($ins, "ississsisss", $user['id'], $user['username'], $user['role'], $book['id'], $book['judul'], $book['kategori'], $targetCopyBarcode, $targetCopyNum, $tglPinjam, $tglKembali, $status);
    
    if (mysqli_stmt_execute($ins)) {
        $loanId = mysqli_insert_id($conn);

        // Kurangi stok buku di tabel buku & books
        mysqli_query($conn, "UPDATE buku SET stok = GREATEST(0, stok - 1) WHERE id = " . intval($book['id']));
        @mysqli_query($conn, "UPDATE books SET stock = GREATEST(0, stock - 1) WHERE id = " . intval($book['id']));

        // Log stok
        $adminUser = $_SESSION['username'] ?? 'admin';
        $judulEsc = mysqli_real_escape_string($conn, $book['judul']);
        $admEsc = mysqli_real_escape_string($conn, $adminUser);
        $keteranganStok = 'Peminjaman salinan #' . $targetCopyNum . ' (' . $targetCopyBarcode . ') oleh ' . $user['username'] . ($user['nisn'] ? (' (NISN: ' . $user['nisn'] . ')') : '');
        $ketEsc = mysqli_real_escape_string($conn, $keteranganStok);
        @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES (" . intval($book['id']) . ", '$judulEsc', -1, '$ketEsc', '$admEsc')");

        // Sync ke tabel loans (Laravel) dengan book_copy_code & copy_number
        $codeEsc = mysqli_real_escape_string($conn, $targetCopyBarcode);
        @mysqli_query($conn, "INSERT INTO loans (user_id, book_id, book_copy_code, copy_number, loan_date, due_date, status, fine, created_at, updated_at) VALUES (" . intval($user['id']) . ", " . intval($book['id']) . ", '$codeEsc', " . intval($targetCopyNum) . ", '" . date('Y-m-d') . "', '" . $tglKembali . "', 'borrowed', 0, NOW(), NOW())");

        echo json_encode([
            'status' => 'success',
            'message' => 'Peminjaman berhasil dicatat untuk ' . $user['username'] . '! (Salinan #' . $targetCopyNum . ' • ' . $targetCopyBarcode . ')',
            'loan_id' => $loanId,
            'loan' => [
                'id' => $loanId,
                'book_title' => $book['judul'],
                'copy_barcode' => $targetCopyBarcode,
                'copy_number' => $targetCopyNum,
                'borrower' => $user['username'],
                'nisn' => $user['nisn'] ?? '-',
                'role' => $user['role'],
                'due_date' => $tglKembali,
                'remaining_stock' => max(0, intval($book['stok']) - 1)
            ]
        ]);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan transaksi: ' . mysqli_error($conn)]);
        exit;
    }
}

// -------------------------------------------------------------------------
// 4. QUICK RETURN (PENCATATAN PENGEMBALIAN BUKU DENGAN IDENTITAS PENGEMBALI)
// -------------------------------------------------------------------------
if ($action === 'quick_return') {
    $bookCode = trim($_POST['book_code'] ?? '');
    $returnerCode = trim($_POST['returner_code'] ?? $_POST['member_code'] ?? '');

    if (empty($bookCode)) {
        echo json_encode(['status' => 'error', 'message' => 'Kode atau Barcode buku wajib diisi']);
        exit;
    }

    $parsedBook = parseBookCodeDetails($bookCode);
    $bookId = $parsedBook['book_id'];

    // Cari buku
    $stmtB = mysqli_prepare($conn, "SELECT id, judul, stok FROM buku WHERE id = ? OR call_number = ? OR isbn = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtB, "iss", $bookId, $bookCode, $bookCode);
    mysqli_stmt_execute($stmtB);
    $book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtB));
    if (!$book) {
        echo json_encode(['status' => 'error', 'message' => 'Buku dengan kode tersebut tidak ditemukan.']);
        exit;
    }

    // Resolusi siswa pengembali jika diinputkan
    $returnerUser = !empty($returnerCode) ? findMemberByIdentifier($conn, $returnerCode, true) : null;

    // Cari transaksi peminjaman aktif untuk buku ini
    $loan = null;

    // 1. Jika kode adalah kode eksemplar unik (misal BK-000016-02), cari pinjaman spesifik untuk eksemplar ini
    if ($parsedBook['is_copy']) {
        $stmtCopyLoan = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE buku_id = ? AND barcode_buku = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') LIMIT 1");
        mysqli_stmt_bind_param($stmtCopyLoan, "is", $book['id'], $parsedBook['copy_barcode']);
        mysqli_stmt_execute($stmtCopyLoan);
        $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCopyLoan));
    }

    // 2. Jika belum ditemukan dan ada returnerUser, cari peminjaman milik user tersebut
    if (!$loan && $returnerUser) {
        $stmtSpec = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE buku_id = ? AND user_id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') LIMIT 1");
        mysqli_stmt_bind_param($stmtSpec, "ii", $book['id'], $returnerUser['id']);
        mysqli_stmt_execute($stmtSpec);
        $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSpec));
    }

    // 3. Fallback: jika peminjaman lama belum memiliki barcode_buku, ambil peminjaman aktif terakhir buku ini
    if (!$loan) {
        $sqlLoan = "SELECT * FROM peminjaman 
                    WHERE buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali')
                    ORDER BY id DESC LIMIT 1";
        $stmtL = mysqli_prepare($conn, $sqlLoan);
        mysqli_stmt_bind_param($stmtL, "i", $book['id']);
        mysqli_stmt_execute($stmtL);
        $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtL));
    }

    if (!$loan) {
        $copyNote = $parsedBook['is_copy'] ? (' (Salinan ' . $parsedBook['copy_barcode'] . ')') : '';
        echo json_encode([
            'status' => 'error',
            'message' => 'Tidak ada data peminjaman aktif untuk buku "' . $book['judul'] . '"' . $copyNote . '. Buku ini berstatus sudah di rak.'
        ]);
        exit;
    }

    // Hitung keterlambatan dan denda
    $today = new DateTime();
    $dueDate = new DateTime($loan['tgl_kembali']);
    $daysLate = 0;
    $fine = 0;
    if ($today > $dueDate) {
        $diff = $today->diff($dueDate);
        $daysLate = $diff->days;
        $fine = $daysLate * getTarifDenda($conn);
    }

    if (isset($_POST['fine_override']) && is_numeric($_POST['fine_override']) && intval($_POST['fine_override']) >= 0) {
        $fine = intval($_POST['fine_override']);
    }

    $nowStr = date('Y-m-d H:i:s');
    $updateSql = "UPDATE peminjaman SET 
                    status = 'dikembalikan', 
                    tgl_kembali_aktual = ?, 
                    denda = ?, 
                    denda_lunas = " . ($fine > 0 ? "0" : "1") . "
                  WHERE id = ?";
    $stmtU = mysqli_prepare($conn, $updateSql);
    mysqli_stmt_bind_param($stmtU, "sii", $nowStr, $fine, $loan['id']);
    
    if (mysqli_stmt_execute($stmtU)) {
        // Kembalikan stok buku di buku & books
        mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id = " . intval($book['id']));
        @mysqli_query($conn, "UPDATE books SET stock = stock + 1 WHERE id = " . intval($book['id']));

        // Nama yang mengembalikan
        $namaPengembali = $returnerUser ? $returnerUser['username'] : (!empty($returnerCode) ? $returnerCode : $loan['username']);
        $nisnPengembali = $returnerUser ? ($returnerUser['nisn'] ?? '-') : '-';

        // Log stok
        $adminUser = $_SESSION['username'] ?? 'admin';
        $judulEsc = mysqli_real_escape_string($conn, $book['judul']);
        $admEsc = mysqli_real_escape_string($conn, $adminUser);
        $copyKet = !empty($loan['barcode_buku']) ? (' (' . $loan['barcode_buku'] . ')') : '';
        $ketPengembalian = 'Pengembalian' . $copyKet . ' via scanner oleh ' . $namaPengembali . ' (Peminjam: ' . $loan['username'] . ')';
        $ketEsc = mysqli_real_escape_string($conn, $ketPengembalian);
        @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES (" . intval($book['id']) . ", '$judulEsc', 1, '$ketEsc', '$admEsc')");

        // Sync ke tabel Laravel (loans)
        if (!empty($loan['barcode_buku'])) {
            $bcEsc = mysqli_real_escape_string($conn, $loan['barcode_buku']);
            @mysqli_query($conn, "UPDATE loans SET status = 'returned', return_date = '" . date('Y-m-d') . "', fine = " . $fine . " WHERE book_id = " . intval($book['id']) . " AND book_copy_code = '$bcEsc' AND status = 'borrowed' ORDER BY id DESC LIMIT 1");
        }
        @mysqli_query($conn, "UPDATE loans SET status = 'returned', return_date = '" . date('Y-m-d') . "', fine = " . $fine . " WHERE book_id = " . intval($book['id']) . " AND status = 'borrowed' ORDER BY id DESC LIMIT 1");

        $fineMsg = ($fine > 0) ? (' (Terlambat ' . $daysLate . ' hari, denda: Rp ' . number_format($fine, 0, ',', '.') . ')') : ' (Tepat Waktu)';
        $copyBadgeMsg = !empty($loan['barcode_buku']) ? (' [' . $loan['barcode_buku'] . ']') : '';

        echo json_encode([
            'status' => 'success',
            'message' => 'Buku "' . $book['judul'] . '"' . $copyBadgeMsg . ' berhasil dikembalikan oleh ' . $namaPengembali . '!' . $fineMsg,
            'details' => [
                'loan_id' => $loan['id'],
                'book_title' => $book['judul'],
                'copy_barcode' => $loan['barcode_buku'] ?? '',
                'copy_number' => $loan['nomor_eksemplar'] ?? 1,
                'borrower' => $loan['username'],
                'returner' => $namaPengembali,
                'returner_nisn' => $nisnPengembali,
                'return_time' => $nowStr,
                'days_late' => $daysLate,
                'fine' => $fine,
                'fine_formatted' => 'Rp ' . number_format($fine, 0, ',', '.')
            ]
        ]);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal memproses pengembalian: ' . mysqli_error($conn)]);
        exit;
    }
}

// -------------------------------------------------------------------------
// 4b. BATCH LOAN (PEMINJAMAN LEBIH DARI 3 BUKU DALAM 1 KALI KONFIRMASI)
// -------------------------------------------------------------------------
if ($action === 'batch_loan') {
    $memberCode = trim($_POST['member_code'] ?? '');
    $days = intval($_POST['duration_days'] ?? 7);
    if ($days <= 0) $days = 7;

    $rawBookCodes = $_POST['book_codes'] ?? [];
    if (is_string($rawBookCodes)) {
        $decoded = json_decode($rawBookCodes, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $bookCodes = $decoded;
        } else {
            $bookCodes = array_filter(array_map('trim', explode(',', $rawBookCodes)));
        }
    } else {
        $bookCodes = is_array($rawBookCodes) ? $rawBookCodes : [];
    }

    if (empty($memberCode)) {
        echo json_encode(['status' => 'error', 'message' => 'Identitas siswa / anggota wajib diisi']);
        exit;
    }

    if (empty($bookCodes)) {
        echo json_encode(['status' => 'error', 'message' => 'Pilih minimal 1 buku untuk dipinjam']);
        exit;
    }

    // Resolusi Data Anggota
    $user = findMemberByIdentifier($conn, $memberCode, true);
    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'Anggota dengan kode/NISN/nama "' . htmlspecialchars($memberCode) . '" tidak ditemukan.']);
        exit;
    }

    // Cek limit peminjaman aktif anggota (siswa maks 10 buku, guru maks 15 buku)
    $maxLimit = (strtolower($user['role']) === 'siswa') ? 10 : 15;
    $stmtC = mysqli_prepare($conn, "SELECT COUNT(*) as jml FROM peminjaman WHERE user_id = ? AND (status = 'dipinjam' OR status = 'terlambat')");
    mysqli_stmt_bind_param($stmtC, "i", $user['id']);
    mysqli_stmt_execute($stmtC);
    $countRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtC));
    $currentActive = intval($countRow['jml'] ?? 0);
    $totalAfter = $currentActive + count($bookCodes);

    if ($totalAfter > $maxLimit) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Batas kuota terlampaui. ' . $user['username'] . ' saat ini memiliki ' . $currentActive . ' buku aktif, dan mencoba meminjam ' . count($bookCodes) . ' buku lagi (Maksimum ' . $maxLimit . ' buku).'
        ]);
        exit;
    }

    // Verifikasi setiap buku & eksemplar terlebih dahulu sebelum diproses
    $booksToProcess = [];
    $processedCodes = [];
    foreach ($bookCodes as $bCode) {
        $bCode = trim($bCode);
        if (empty($bCode) || in_array($bCode, $processedCodes)) continue;
        $processedCodes[] = $bCode;

        $parsedBook = parseBookCodeDetails($bCode);
        $bookId = $parsedBook['book_id'];

        $stmtB = mysqli_prepare($conn, "SELECT id, judul, kategori, stok FROM buku WHERE id = ? OR call_number = ? OR isbn = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtB, "iss", $bookId, $bCode, $bCode);
        mysqli_stmt_execute($stmtB);
        $bData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtB));
        if (!$bData) {
            echo json_encode(['status' => 'error', 'message' => 'Buku dengan kode "' . htmlspecialchars($bCode) . '" tidak ditemukan di katalog.']);
            exit;
        }

        if (intval($bData['stok']) <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Stok buku "' . $bData['judul'] . '" habis.']);
            exit;
        }

        // Tentukan nomor eksemplar & barcode eksemplar unik
        $targetCopyNum = null;
        $targetCopyBarcode = null;

        if ($parsedBook['is_copy']) {
            $targetCopyNum = $parsedBook['copy_number'];
            $targetCopyBarcode = $parsedBook['copy_barcode'];

            // Cek apakah nomor eksemplar ini sedang dipinjam oleh seseorang
            $stmtCheckCopy = mysqli_prepare($conn, "SELECT id, username FROM peminjaman WHERE buku_id = ? AND barcode_buku = ? AND (status = 'dipinjam' OR status = 'terlambat') LIMIT 1");
            mysqli_stmt_bind_param($stmtCheckCopy, "is", $bData['id'], $targetCopyBarcode);
            mysqli_stmt_execute($stmtCheckCopy);
            $resCopy = mysqli_stmt_get_result($stmtCheckCopy);
            if ($busyCopy = mysqli_fetch_assoc($resCopy)) {
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Salinan #' . $targetCopyNum . ' (' . $targetCopyBarcode . ') dari buku "' . $bData['judul'] . '" sedang dipinjam oleh ' . $busyCopy['username'] . '. Silakan gunakan salinan/eksemplar lain.'
                ]);
                exit;
            }

            // Cek apakah user sudah meminjam salinan persis ini
            $stmtEx = mysqli_prepare($conn, "SELECT id FROM peminjaman WHERE user_id = ? AND barcode_buku = ? AND (status = 'dipinjam' OR status = 'terlambat')");
            mysqli_stmt_bind_param($stmtEx, "is", $user['id'], $targetCopyBarcode);
            mysqli_stmt_execute($stmtEx);
            if (mysqli_num_rows(mysqli_stmt_get_result($stmtEx)) > 0) {
                echo json_encode(['status' => 'error', 'message' => $user['username'] . ' saat ini sudah meminjam salinan ' . $targetCopyBarcode . '.']);
                exit;
            }
        } else {
            // Auto assign copy number jika discan barcode buku induk
            $stmtBusy = mysqli_prepare($conn, "SELECT nomor_eksemplar FROM peminjaman WHERE buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat')");
            mysqli_stmt_bind_param($stmtBusy, "i", $bData['id']);
            mysqli_stmt_execute($stmtBusy);
            $busyRes = mysqli_stmt_get_result($stmtBusy);
            $busyCopies = [];
            while ($bRow = mysqli_fetch_assoc($busyRes)) {
                if (!empty($bRow['nomor_eksemplar'])) {
                    $busyCopies[] = intval($bRow['nomor_eksemplar']);
                }
            }
            foreach ($booksToProcess as $prev) {
                if ($prev['book']['id'] === $bData['id'] && !empty($prev['copy_number'])) {
                    $busyCopies[] = intval($prev['copy_number']);
                }
            }

            $maxStock = max(1, intval($bData['stok']));
            for ($i = 1; $i <= $maxStock + 10; $i++) {
                if (!in_array($i, $busyCopies)) {
                    $targetCopyNum = $i;
                    break;
                }
            }
            if (!$targetCopyNum) $targetCopyNum = 1;
            $targetCopyBarcode = sprintf('BK-%06d-%02d', $bData['id'], $targetCopyNum);
        }

        $booksToProcess[] = [
            'book' => $bData,
            'copy_barcode' => $targetCopyBarcode,
            'copy_number' => $targetCopyNum
        ];
    }

    if (empty($booksToProcess)) {
        echo json_encode(['status' => 'error', 'message' => 'Tidak ada buku valid yang dipilih untuk dipinjam.']);
        exit;
    }

    // Eksekusi peminjaman batch
    $tglPinjam = date('Y-m-d H:i:s');
    $tglKembali = date('Y-m-d', strtotime("+$days days"));
    $status = 'dipinjam';
    $adminUser = $_SESSION['username'] ?? 'admin';
    $successList = [];

    foreach ($booksToProcess as $item) {
        $b = $item['book'];
        $copyBarcode = $item['copy_barcode'];
        $copyNum = $item['copy_number'];

        $ins = mysqli_prepare($conn, "INSERT INTO peminjaman (user_id, username, role, buku_id, judul_buku, kategori_buku, barcode_buku, nomor_eksemplar, tgl_pinjam, tgl_kembali, status, denda, denda_lunas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)");
        mysqli_stmt_bind_param($ins, "ississsisss", $user['id'], $user['username'], $user['role'], $b['id'], $b['judul'], $b['kategori'], $copyBarcode, $copyNum, $tglPinjam, $tglKembali, $status);
        if (mysqli_stmt_execute($ins)) {
            $loanId = mysqli_insert_id($conn);
            mysqli_query($conn, "UPDATE buku SET stok = GREATEST(0, stok - 1) WHERE id = " . intval($b['id']));
            @mysqli_query($conn, "UPDATE books SET stock = GREATEST(0, stock - 1) WHERE id = " . intval($b['id']));

            $judulEsc = mysqli_real_escape_string($conn, $b['judul']);
            $admEsc = mysqli_real_escape_string($conn, $adminUser);
            $keteranganStok = 'Peminjaman batch salinan #' . $copyNum . ' (' . $copyBarcode . ') oleh ' . $user['username'] . ($user['nisn'] ? (' (NISN: ' . $user['nisn'] . ')') : '');
            $ketEsc = mysqli_real_escape_string($conn, $keteranganStok);
            @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES (" . intval($b['id']) . ", '$judulEsc', -1, '$ketEsc', '$admEsc')");

            $codeEsc = mysqli_real_escape_string($conn, $copyBarcode);
            @mysqli_query($conn, "INSERT INTO loans (user_id, book_id, book_copy_code, copy_number, loan_date, due_date, status, fine, created_at, updated_at) VALUES (" . intval($user['id']) . ", " . intval($b['id']) . ", '$codeEsc', " . intval($copyNum) . ", '" . date('Y-m-d') . "', '" . $tglKembali . "', 'borrowed', 0, NOW(), NOW())");

            $successList[] = [
                'id' => $loanId,
                'book_id' => $b['id'],
                'book_title' => $b['judul'],
                'barcode_code' => $copyBarcode,
                'copy_barcode' => $copyBarcode,
                'copy_number' => $copyNum
            ];
        }
    }

    $loanIds = array_map(function($item) {
        return $item['id'];
    }, $successList);

    echo json_encode([
        'status' => 'success',
        'message' => 'Sukses! Berhasil meminjam ' . count($successList) . ' buku dalam satu transaksi konfirmasi untuk ' . $user['username'] . '.',
        'count' => count($successList),
        'borrower' => $user['username'],
        'nisn' => $user['nisn'] ?? '-',
        'due_date' => $tglKembali,
        'loan_ids' => $loanIds,
        'loans' => $successList
    ]);
    exit;
}

// -------------------------------------------------------------------------
// 4c. BATCH RETURN (PENGEMBALIAN LEBIH DARI 3 BUKU DALAM 1 KALI KONFIRMASI)
// -------------------------------------------------------------------------
if ($action === 'batch_return') {
    $returnerCode = trim($_POST['returner_code'] ?? $_POST['member_code'] ?? '');
    $rawItems = $_POST['items'] ?? $_POST['book_codes'] ?? $_POST['loan_ids'] ?? [];

    if (is_string($rawItems)) {
        $decoded = json_decode($rawItems, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $items = $decoded;
        } else {
            $items = array_filter(array_map('trim', explode(',', $rawItems)));
        }
    } else {
        $items = is_array($rawItems) ? $rawItems : [];
    }

    if (empty($items)) {
        echo json_encode(['status' => 'error', 'message' => 'Pilih atau scan minimal 1 buku untuk dikembalikan']);
        exit;
    }

    // Resolusi siswa pengembali jika diinputkan
    $returnerUser = !empty($returnerCode) ? findMemberByIdentifier($conn, $returnerCode, true) : null;

    $nowStr = date('Y-m-d H:i:s');
    $today = new DateTime();
    $adminUser = $_SESSION['username'] ?? 'admin';
    $admEsc = mysqli_real_escape_string($conn, $adminUser);

    $returnedDetails = [];
    $totalFine = 0;
    $processedLoanIds = [];
    $fineOverrides = json_decode($_POST['fine_overrides'] ?? '[]', true) ?? [];

    foreach ($items as $loopIdx => $item) {
        $itemStr = trim((string)$item);
        if (empty($itemStr)) continue;

        // Cek apakah item berupa loan_id atau kode buku
        $loan = null;
        $book = null;

        if (is_numeric($itemStr) && intval($itemStr) > 0 && stripos($itemStr, 'BK-') === false) {
            // Bisa loan_id
            $stmtL = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') LIMIT 1");
            mysqli_stmt_bind_param($stmtL, "i", $itemStr);
            mysqli_stmt_execute($stmtL);
            $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtL));
        }

        if (!$loan) {
            // Lookup via parsed book code
            $parsedBook = parseBookCodeDetails($itemStr);
            $bookId = $parsedBook['book_id'];

            // 1. Jika kode adalah eksemplar spesifik (misal BK-000209-01)
            if ($parsedBook['is_copy']) {
                $stmtCopy = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE barcode_buku = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') ORDER BY id DESC LIMIT 1");
                mysqli_stmt_bind_param($stmtCopy, "s", $parsedBook['copy_barcode']);
                mysqli_stmt_execute($stmtCopy);
                $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCopy));
            }

            // 2. Jika belum ditemukan, cari buku di katalog
            $stmtB = mysqli_prepare($conn, "SELECT id, judul, stok FROM buku WHERE id = ? OR call_number = ? OR isbn = ? LIMIT 1");
            mysqli_stmt_bind_param($stmtB, "iss", $bookId, $itemStr, $itemStr);
            mysqli_stmt_execute($stmtB);
            $book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtB));

            if ($book && !$loan) {
                // Cari pinjaman aktif untuk siswa pengembali
                if ($returnerUser) {
                    $stmtSpec = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE buku_id = ? AND user_id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') ORDER BY id DESC LIMIT 1");
                    mysqli_stmt_bind_param($stmtSpec, "ii", $book['id'], $returnerUser['id']);
                    mysqli_stmt_execute($stmtSpec);
                    $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSpec));
                }
                // Fallback pinjaman aktif terakhir
                if (!$loan) {
                    $stmtL = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') ORDER BY id DESC LIMIT 1");
                    mysqli_stmt_bind_param($stmtL, "i", $book['id']);
                    mysqli_stmt_execute($stmtL);
                    $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtL));
                }
            }
        }

        if ($loan && !$book) {
            // Dapatkan buku dari loan
            $resB = mysqli_query($conn, "SELECT id, judul, stok FROM buku WHERE id = " . intval($loan['buku_id']));
            $book = mysqli_fetch_assoc($resB);
        }

        if (!$loan || !$book) continue;
        if (in_array($loan['id'], $processedLoanIds)) continue;
        $processedLoanIds[] = $loan['id'];

        // Hitung denda jika terlambat
        $dueDate = new DateTime($loan['tgl_kembali']);
        $daysLate = 0;
        $fine = 0;
        if ($today > $dueDate) {
            $diff = $today->diff($dueDate);
            $daysLate = $diff->days;
            $fine = $daysLate * getTarifDenda($conn);
        }

        // Override denda jika admin menentukan nilai khusus
        if (isset($fineOverrides[$loopIdx]) && intval($fineOverrides[$loopIdx]) >= 0) {
            $fine = intval($fineOverrides[$loopIdx]);
            if ($fine !== ($daysLate * getTarifDenda($conn))) $daysLate = 0; // override manual
        }
        $totalFine += $fine;

        $updSql = "UPDATE peminjaman SET status = 'dikembalikan', tgl_kembali_aktual = ?, denda = ?, denda_lunas = " . ($fine > 0 ? "0" : "1") . " WHERE id = ?";
        $stmtU = mysqli_prepare($conn, $updSql);
        mysqli_stmt_bind_param($stmtU, "sii", $nowStr, $fine, $loan['id']);
        if (mysqli_stmt_execute($stmtU)) {
            mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id = " . intval($book['id']));
            @mysqli_query($conn, "UPDATE books SET stock = stock + 1 WHERE id = " . intval($book['id']));

            $namaPengembali = $returnerUser ? $returnerUser['username'] : (!empty($returnerCode) ? $returnerCode : $loan['username']);
            $judulEsc = mysqli_real_escape_string($conn, $book['judul']);
            $copyKet = !empty($loan['barcode_buku']) ? (' (' . $loan['barcode_buku'] . ')') : '';
            $ketPengembalian = 'Pengembalian batch' . $copyKet . ' oleh ' . $namaPengembali . ' (Peminjam: ' . $loan['username'] . ')';
            $ketEsc = mysqli_real_escape_string($conn, $ketPengembalian);
            @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES (" . intval($book['id']) . ", '$judulEsc', 1, '$ketEsc', '$admEsc')");

            if (!empty($loan['barcode_buku'])) {
                $bcEsc = mysqli_real_escape_string($conn, $loan['barcode_buku']);
                @mysqli_query($conn, "UPDATE loans SET status = 'returned', return_date = '" . date('Y-m-d') . "', fine = " . $fine . " WHERE book_id = " . intval($book['id']) . " AND book_copy_code = '$bcEsc' AND status = 'borrowed' ORDER BY id DESC LIMIT 1");
            }
            @mysqli_query($conn, "UPDATE loans SET status = 'returned', return_date = '" . date('Y-m-d') . "', fine = " . $fine . " WHERE book_id = " . intval($book['id']) . " AND status = 'borrowed' ORDER BY id DESC LIMIT 1");

            $returnedDetails[] = [
                'loan_id' => $loan['id'],
                'book_id' => $book['id'],
                'book_title' => $book['judul'],
                'copy_barcode' => $loan['barcode_buku'] ?? ('BK-' . str_pad($book['id'], 6, '0', STR_PAD_LEFT)),
                'copy_number' => $loan['nomor_eksemplar'] ?? 1,
                'borrower' => $loan['username'],
                'days_late' => $daysLate,
                'fine' => $fine,
                'fine_formatted' => 'Rp ' . number_format($fine, 0, ',', '.')
            ];
        }
    }

    if (empty($returnedDetails)) {
        echo json_encode(['status' => 'error', 'message' => 'Tidak ada buku aktif yang berhasil diproses pengembaliannya. Kemungkinan buku sudah dikembalikan sebelumnya.']);
        exit;
    }

    $namaPengembali = $returnerUser ? $returnerUser['username'] : (!empty($returnerCode) ? $returnerCode : 'Siswa');
    echo json_encode([
        'status' => 'success',
        'message' => 'Sukses! Berhasil mengembalikan ' . count($returnedDetails) . ' buku dalam satu kali transaksi konfirmasi oleh ' . $namaPengembali . '!' . ($totalFine > 0 ? (' Total denda: Rp ' . number_format($totalFine, 0, ',', '.')) : ' (Semua tepat waktu)'),
        'count' => count($returnedDetails),
        'total_fine' => $totalFine,
        'total_fine_formatted' => 'Rp ' . number_format($totalFine, 0, ',', '.'),
        'returner' => $namaPengembali,
        'details' => $returnedDetails
    ]);
    exit;
}

// -------------------------------------------------------------------------
// 5. SEARCH BOOKS (manual search by title/code/isbn)
// -------------------------------------------------------------------------
if ($action === 'search_books') {
    $q = trim($_GET['q'] ?? $_POST['q'] ?? '');
    if (empty($q)) {
        echo json_encode(['status' => 'error', 'message' => 'Kata kunci pencarian tidak boleh kosong']);
        exit;
    }
    $likeQ = '%' . $q . '%';
    $bookIdQ = is_numeric($q) ? intval($q) : 0;
    $stmt = mysqli_prepare($conn, "SELECT id, call_number, judul, penulis, penerbit, kategori, stok, isbn
        FROM buku WHERE judul LIKE ? OR call_number LIKE ? OR isbn LIKE ? OR id = ?
        ORDER BY judul ASC LIMIT 20");
    mysqli_stmt_bind_param($stmt, "sssi", $likeQ, $likeQ, $likeQ, $bookIdQ);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $books = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $row['barcode_code'] = 'BK-' . str_pad($row['id'], 6, '0', STR_PAD_LEFT);
        // Cari eksemplar yang sedang dipinjam
        $stmtBusy = mysqli_prepare($conn, "SELECT id, barcode_buku, nomor_eksemplar, username FROM peminjaman WHERE buku_id = ? AND (status='dipinjam' OR status='terlambat' OR status='menunggu_kembali')");
        mysqli_stmt_bind_param($stmtBusy, "i", $row['id']);
        mysqli_stmt_execute($stmtBusy);
        $busyRes = mysqli_stmt_get_result($stmtBusy);
        $busyCopies = [];
        $occupiedNums = [];
        while ($br = mysqli_fetch_assoc($busyRes)) {
            $num = intval($br['nomor_eksemplar']);
            if ($num <= 0) {
                for ($k = 1; $k <= 100; $k++) {
                    if (!in_array($k, $occupiedNums)) { $num = $k; break; }
                }
            }
            $occupiedNums[] = $num;
            $busyCopies[] = [
                'loan_id' => intval($br['id']),
                'num' => $num,
                'code' => $br['barcode_buku'] ?: sprintf('BK-%06d-%02d', $row['id'], $num),
                'user' => $br['username'] ?? ''
            ];
        }
        $row['busy_copies'] = $busyCopies;
        $row['active_loans_count'] = count($busyCopies);
        $books[] = $row;
    }
    echo json_encode(['status' => 'success', 'books' => $books]);
    exit;
}

// -------------------------------------------------------------------------
// 6. LIST BOOKS FOR BARCODES
// -------------------------------------------------------------------------
if ($action === 'list_books') {
    $res = mysqli_query($conn, "SELECT id, call_number, judul, penulis, penerbit, kategori, stok, isbn FROM buku ORDER BY id ASC");
    $books = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $row['barcode_code'] = 'BK-' . str_pad($row['id'], 6, '0', STR_PAD_LEFT);
        $books[] = $row;
    }
    echo json_encode(['status' => 'success', 'data' => $books]);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Action tidak dikenali']);
