<?php
// api_scanner.php — API Endpoint untuk Scanner Sirkulasi & Pencatatan Cepat
session_start();
header('Content-Type: application/json; charset=utf-8');

if (file_exists(__DIR__ . '/koneksi.php')) {
    require_once __DIR__ . '/koneksi.php';
} elseif (file_exists(__DIR__ . '/../koneksi.php')) {
    require_once __DIR__ . '/../koneksi.php';
} elseif (file_exists(dirname(__DIR__, 2) . '/koneksi.php')) {
    require_once dirname(__DIR__, 2) . '/koneksi.php';
} else {
    require_once 'koneksi.php';
}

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

// -------------------------------------------------------------------------
// 1. LOOKUP BOOK
// -------------------------------------------------------------------------
if ($action === 'lookup_book') {
    $code = trim($_GET['code'] ?? $_POST['code'] ?? '');
    if (empty($code)) {
        echo json_encode(['status' => 'error', 'message' => 'Kode atau ID buku tidak boleh kosong']);
        exit;
    }

    $extractedId = extractIdFromCode($code, 'BK-');
    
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

    // Cari apakah buku sedang dipinjam (active loan)
    $loanSql = "SELECT p.*, u.nisn, u.kelas, u.jurusan, u.email 
                FROM peminjaman p 
                LEFT JOIN users u ON p.user_id = u.id 
                WHERE p.buku_id = ? AND (p.status = 'dipinjam' OR p.status = 'terlambat' OR p.status = 'menunggu_kembali')
                ORDER BY p.id DESC LIMIT 1";
    $loanStmt = mysqli_prepare($conn, $loanSql);
    mysqli_stmt_bind_param($loanStmt, "i", $book['id']);
    mysqli_stmt_execute($loanStmt);
    $loanRes = mysqli_stmt_get_result($loanStmt);
    $activeLoan = mysqli_fetch_assoc($loanRes);

    if ($activeLoan) {
        $today = new DateTime();
        $dueDate = new DateTime($activeLoan['tgl_kembali']);
        $daysLate = 0;
        $fine = 0;
        if ($today > $dueDate) {
            $diff = $today->diff($dueDate);
            $daysLate = $diff->days;
            $fine = $daysLate * 1000; // Rp 1.000 per hari terlambat
        }
        $activeLoan['days_late'] = $daysLate;
        $activeLoan['fine_amount'] = $fine;
    }

    echo json_encode([
        'status' => 'success',
        'book' => $book,
        'active_loan' => $activeLoan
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
        $where .= " AND (username LIKE ? OR nisn LIKE ? OR kelas LIKE ? OR jurusan LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= "ssss";
    }

    $sql = "SELECT id, username, email, role, nisn, kelas, jurusan, foto_profil 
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
        $row['member_code'] = 'MBR-' . str_pad($row['id'], 6, '0', STR_PAD_LEFT);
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

    $extractedId = extractIdFromCode($code, 'MBR-');

    $sql = "SELECT id, username, email, role, nisn, kelas, jurusan, foto_profil 
            FROM users 
            WHERE id = ? OR nisn = ? OR username = ? OR email = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isss", $extractedId, $code, $code, $code);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $member = mysqli_fetch_assoc($res);

    if (!$member) {
        echo json_encode(['status' => 'error', 'message' => 'Anggota dengan kode/NISN "' . htmlspecialchars($code) . '" tidak ditemukan.']);
        exit;
    }

    $member['member_code'] = 'MBR-' . str_pad($member['id'], 6, '0', STR_PAD_LEFT);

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
            $fine = $daysLate * 1000;
        }
        $lRow['days_late'] = $daysLate;
        $lRow['fine_amount'] = $fine;
        $lRow['fine_formatted'] = 'Rp ' . number_format($fine, 0, ',', '.');
        $lRow['barcode_code'] = 'BK-' . str_pad($lRow['buku_id'], 6, '0', STR_PAD_LEFT);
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

    // Cari User fleksibel: ID, NISN, Username exact, atau Username mirip (LIKE)
    $userId = extractIdFromCode($memberCode, 'MBR-');
    $likePattern = '%' . $memberCode . '%';
    $stmtU = mysqli_prepare($conn, "SELECT id, username, role, nisn, kelas, jurusan FROM users WHERE id = ? OR nisn = ? OR username = ? OR username LIKE ? ORDER BY (username = ?) DESC, (nisn = ?) DESC LIMIT 1");
    mysqli_stmt_bind_param($stmtU, "isssss", $userId, $memberCode, $memberCode, $likePattern, $memberCode, $memberCode);
    mysqli_stmt_execute($stmtU);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtU));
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

    // Cari Buku
    $bookId = extractIdFromCode($bookCode, 'BK-');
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

    // Cek apakah user sedang meminjam buku yang sama
    $stmtExist = mysqli_prepare($conn, "SELECT id FROM peminjaman WHERE user_id = ? AND buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat')");
    mysqli_stmt_bind_param($stmtExist, "ii", $user['id'], $book['id']);
    mysqli_stmt_execute($stmtExist);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmtExist)) > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Siswa ' . $user['username'] . ' sedang meminjam buku ini dan belum mengembalikannya.']);
        exit;
    }

    // Hitung tanggal
    $tglPinjam = date('Y-m-d H:i:s');
    $tglKembali = date('Y-m-d', strtotime("+$days days"));
    $status = 'dipinjam';

    // Insert ke tabel peminjaman
    $ins = mysqli_prepare($conn, "INSERT INTO peminjaman (user_id, username, role, buku_id, judul_buku, kategori_buku, tgl_pinjam, tgl_kembali, status, denda, denda_lunas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)");
    mysqli_stmt_bind_param($ins, "ississsss", $user['id'], $user['username'], $user['role'], $book['id'], $book['judul'], $book['kategori'], $tglPinjam, $tglKembali, $status);
    
    if (mysqli_stmt_execute($ins)) {
        $loanId = mysqli_insert_id($conn);

        // Kurangi stok buku di tabel buku & books
        mysqli_query($conn, "UPDATE buku SET stok = GREATEST(0, stok - 1) WHERE id = " . intval($book['id']));
        @mysqli_query($conn, "UPDATE books SET stock = GREATEST(0, stock - 1) WHERE id = " . intval($book['id']));

        // Log stok
        $adminUser = $_SESSION['username'] ?? 'admin';
        $judulEsc = mysqli_real_escape_string($conn, $book['judul']);
        $admEsc = mysqli_real_escape_string($conn, $adminUser);
        $keteranganStok = 'Peminjaman oleh ' . $user['username'] . ($user['nisn'] ? (' (NISN: ' . $user['nisn'] . ')') : '');
        $ketEsc = mysqli_real_escape_string($conn, $keteranganStok);
        @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES (" . intval($book['id']) . ", '$judulEsc', -1, '$ketEsc', '$admEsc')");

        // Sync ke tabel loans (Laravel)
        @mysqli_query($conn, "INSERT INTO loans (user_id, book_id, loan_date, due_date, status, fine, created_at, updated_at) VALUES (" . intval($user['id']) . ", " . intval($book['id']) . ", '" . date('Y-m-d') . "', '" . $tglKembali . "', 'borrowed', 0, NOW(), NOW())");

        echo json_encode([
            'status' => 'success',
            'message' => 'Peminjaman berhasil dicatat untuk ' . $user['username'] . '!',
            'loan' => [
                'id' => $loanId,
                'book_title' => $book['judul'],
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

    $bookId = extractIdFromCode($bookCode, 'BK-');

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
    $returnerUser = null;
    if (!empty($returnerCode)) {
        $retId = extractIdFromCode($returnerCode, 'MBR-');
        $likeRet = '%' . $returnerCode . '%';
        $stmtRet = mysqli_prepare($conn, "SELECT id, username, role, nisn FROM users WHERE id = ? OR nisn = ? OR username = ? OR username LIKE ? ORDER BY (username = ?) DESC, (nisn = ?) DESC LIMIT 1");
        mysqli_stmt_bind_param($stmtRet, "isssss", $retId, $returnerCode, $returnerCode, $likeRet, $returnerCode, $returnerCode);
        mysqli_stmt_execute($stmtRet);
        $returnerUser = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRet));
    }

    // Cari transaksi peminjaman aktif untuk buku ini
    $loan = null;
    if ($returnerUser) {
        // Coba cari apakah buku ini dipinjam khusus oleh user pengembali ini
        $stmtSpec = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE buku_id = ? AND user_id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') LIMIT 1");
        mysqli_stmt_bind_param($stmtSpec, "ii", $book['id'], $returnerUser['id']);
        mysqli_stmt_execute($stmtSpec);
        $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSpec));
    }

    if (!$loan) {
        // Jika tidak spesifik, cari peminjaman aktif terlama/terakhir dari buku ini
        $sqlLoan = "SELECT * FROM peminjaman 
                    WHERE buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali')
                    ORDER BY id DESC LIMIT 1";
        $stmtL = mysqli_prepare($conn, $sqlLoan);
        mysqli_stmt_bind_param($stmtL, "i", $book['id']);
        mysqli_stmt_execute($stmtL);
        $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtL));
    }

    if (!$loan) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Tidak ada data peminjaman aktif untuk buku "' . $book['judul'] . '". Buku ini berstatus sudah di rak.'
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
        $fine = $daysLate * 1000; // Rp 1.000 per hari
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
        $ketPengembalian = 'Pengembalian via scanner oleh ' . $namaPengembali . ' (Peminjam: ' . $loan['username'] . ')';
        $ketEsc = mysqli_real_escape_string($conn, $ketPengembalian);
        @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES (" . intval($book['id']) . ", '$judulEsc', 1, '$ketEsc', '$admEsc')");

        // Sync ke tabel Laravel (loans)
        @mysqli_query($conn, "UPDATE loans SET status = 'returned', return_date = '" . date('Y-m-d') . "', fine = " . $fine . " WHERE book_id = " . intval($book['id']) . " AND status = 'borrowed' ORDER BY id DESC LIMIT 1");

        $fineMsg = ($fine > 0) ? (' (Terlambat ' . $daysLate . ' hari, denda: Rp ' . number_format($fine, 0, ',', '.') . ')') : ' (Tepat Waktu)';

        echo json_encode([
            'status' => 'success',
            'message' => 'Buku "' . $book['judul'] . '" berhasil dikembalikan oleh ' . $namaPengembali . '!' . $fineMsg,
            'details' => [
                'loan_id' => $loan['id'],
                'book_title' => $book['judul'],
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
    $userId = extractIdFromCode($memberCode, 'MBR-');
    $likePattern = '%' . $memberCode . '%';
    $stmtU = mysqli_prepare($conn, "SELECT id, username, role, nisn, kelas, jurusan FROM users WHERE id = ? OR nisn = ? OR username = ? OR username LIKE ? ORDER BY (username = ?) DESC, (nisn = ?) DESC LIMIT 1");
    mysqli_stmt_bind_param($stmtU, "isssss", $userId, $memberCode, $memberCode, $likePattern, $memberCode, $memberCode);
    mysqli_stmt_execute($stmtU);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtU));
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

    // Verifikasi setiap buku terlebih dahulu sebelum diproses
    $booksToProcess = [];
    $processedCodes = [];
    foreach ($bookCodes as $bCode) {
        $bCode = trim($bCode);
        if (empty($bCode) || in_array($bCode, $processedCodes)) continue;
        $processedCodes[] = $bCode;

        $bookId = extractIdFromCode($bCode, 'BK-');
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

        // Cek apakah user sedang meminjam buku ini
        $stmtEx = mysqli_prepare($conn, "SELECT id FROM peminjaman WHERE user_id = ? AND buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat')");
        mysqli_stmt_bind_param($stmtEx, "ii", $user['id'], $bData['id']);
        mysqli_stmt_execute($stmtEx);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmtEx)) > 0) {
            echo json_encode(['status' => 'error', 'message' => $user['username'] . ' saat ini sedang meminjam buku "' . $bData['judul'] . '" dan belum mengembalikannya.']);
            exit;
        }

        $booksToProcess[] = $bData;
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

    foreach ($booksToProcess as $b) {
        $ins = mysqli_prepare($conn, "INSERT INTO peminjaman (user_id, username, role, buku_id, judul_buku, kategori_buku, tgl_pinjam, tgl_kembali, status, denda, denda_lunas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)");
        mysqli_stmt_bind_param($ins, "ississsss", $user['id'], $user['username'], $user['role'], $b['id'], $b['judul'], $b['kategori'], $tglPinjam, $tglKembali, $status);
        if (mysqli_stmt_execute($ins)) {
            $loanId = mysqli_insert_id($conn);
            mysqli_query($conn, "UPDATE buku SET stok = GREATEST(0, stok - 1) WHERE id = " . intval($b['id']));
            @mysqli_query($conn, "UPDATE books SET stock = GREATEST(0, stock - 1) WHERE id = " . intval($b['id']));

            $judulEsc = mysqli_real_escape_string($conn, $b['judul']);
            $admEsc = mysqli_real_escape_string($conn, $adminUser);
            $keteranganStok = 'Peminjaman batch oleh ' . $user['username'] . ($user['nisn'] ? (' (NISN: ' . $user['nisn'] . ')') : '');
            $ketEsc = mysqli_real_escape_string($conn, $keteranganStok);
            @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES (" . intval($b['id']) . ", '$judulEsc', -1, '$ketEsc', '$admEsc')");
            @mysqli_query($conn, "INSERT INTO loans (user_id, book_id, loan_date, due_date, status, fine, created_at, updated_at) VALUES (" . intval($user['id']) . ", " . intval($b['id']) . ", '" . date('Y-m-d') . "', '" . $tglKembali . "', 'borrowed', 0, NOW(), NOW())");

            $successList[] = [
                'id' => $loanId,
                'book_id' => $b['id'],
                'book_title' => $b['judul'],
                'barcode_code' => 'BK-' . str_pad($b['id'], 6, '0', STR_PAD_LEFT)
            ];
        }
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Sukses! Berhasil meminjam ' . count($successList) . ' buku dalam satu transaksi konfirmasi untuk ' . $user['username'] . '.',
        'count' => count($successList),
        'borrower' => $user['username'],
        'nisn' => $user['nisn'] ?? '-',
        'due_date' => $tglKembali,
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
    $returnerUser = null;
    if (!empty($returnerCode)) {
        $retId = extractIdFromCode($returnerCode, 'MBR-');
        $likeRet = '%' . $returnerCode . '%';
        $stmtRet = mysqli_prepare($conn, "SELECT id, username, role, nisn FROM users WHERE id = ? OR nisn = ? OR username = ? OR username LIKE ? ORDER BY (username = ?) DESC, (nisn = ?) DESC LIMIT 1");
        mysqli_stmt_bind_param($stmtRet, "isssss", $retId, $returnerCode, $returnerCode, $likeRet, $returnerCode, $returnerCode);
        mysqli_stmt_execute($stmtRet);
        $returnerUser = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRet));
    }

    $nowStr = date('Y-m-d H:i:s');
    $today = new DateTime();
    $adminUser = $_SESSION['username'] ?? 'admin';
    $admEsc = mysqli_real_escape_string($conn, $adminUser);

    $returnedDetails = [];
    $totalFine = 0;

    foreach ($items as $item) {
        $itemStr = trim((string)$item);
        if (empty($itemStr)) continue;

        // Cek apakah item berupa loan_id atau kode buku
        $loan = null;
        $book = null;

        if (is_numeric($itemStr) && intval($itemStr) > 0 && stripos($itemStr, 'BK-') === false) {
            // Bisa loan_id atau book_id
            $stmtL = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') LIMIT 1");
            mysqli_stmt_bind_param($stmtL, "i", $itemStr);
            mysqli_stmt_execute($stmtL);
            $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtL));
        }

        if (!$loan) {
            // Lookup via book code
            $bookId = extractIdFromCode($itemStr, 'BK-');
            $stmtB = mysqli_prepare($conn, "SELECT id, judul, stok FROM buku WHERE id = ? OR call_number = ? OR isbn = ? LIMIT 1");
            mysqli_stmt_bind_param($stmtB, "iss", $bookId, $itemStr, $itemStr);
            mysqli_stmt_execute($stmtB);
            $book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtB));

            if ($book) {
                // Cari pinjaman aktif
                if ($returnerUser) {
                    $stmtSpec = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE buku_id = ? AND user_id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') LIMIT 1");
                    mysqli_stmt_bind_param($stmtSpec, "ii", $book['id'], $returnerUser['id']);
                    mysqli_stmt_execute($stmtSpec);
                    $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSpec));
                }
                if (!$loan) {
                    $stmtL = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat' OR status = 'menunggu_kembali') ORDER BY id DESC LIMIT 1");
                    mysqli_stmt_bind_param($stmtL, "i", $book['id']);
                    mysqli_stmt_execute($stmtL);
                    $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtL));
                }
            }
        } else {
            // Dapatkan buku dari loan
            $resB = mysqli_query($conn, "SELECT id, judul, stok FROM buku WHERE id = " . intval($loan['buku_id']));
            $book = mysqli_fetch_assoc($resB);
        }

        if (!$loan || !$book) continue;

        // Hitung denda jika terlambat
        $dueDate = new DateTime($loan['tgl_kembali']);
        $daysLate = 0;
        $fine = 0;
        if ($today > $dueDate) {
            $diff = $today->diff($dueDate);
            $daysLate = $diff->days;
            $fine = $daysLate * 1000;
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
            $ketPengembalian = 'Pengembalian batch oleh ' . $namaPengembali . ' (Peminjam: ' . $loan['username'] . ')';
            $ketEsc = mysqli_real_escape_string($conn, $ketPengembalian);
            @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES (" . intval($book['id']) . ", '$judulEsc', 1, '$ketEsc', '$admEsc')");
            @mysqli_query($conn, "UPDATE loans SET status = 'returned', return_date = '" . date('Y-m-d') . "', fine = " . $fine . " WHERE book_id = " . intval($book['id']) . " AND status = 'borrowed' ORDER BY id DESC LIMIT 1");

            $returnedDetails[] = [
                'loan_id' => $loan['id'],
                'book_id' => $book['id'],
                'book_title' => $book['judul'],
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
// 5. LIST BOOKS FOR BARCODES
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
