<?php
// kembalikan_buku.php — Proses pengembalian buku
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
if (!headers_sent()) {
    header('Content-Type: application/json');
}

require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['role'])) {
    if (function_exists('auth') && auth()->check()) {
        $_SESSION['role'] = auth()->user()->role;
        $_SESSION['user_id'] = auth()->id();
        $_SESSION['username'] = auth()->user()->username;
    } else {
        echo json_encode(["status" => "error", "message" => "Unauthorized"]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid"]);
    exit;
}

$rawPinjamIds = $_POST['pinjam_ids'] ?? $_POST['pinjam_id'] ?? 0;
$pinjamIds = [];
if (is_array($rawPinjamIds)) {
    $pinjamIds = array_map('intval', $rawPinjamIds);
} elseif (is_string($rawPinjamIds) && (strpos($rawPinjamIds, '[') === 0 || strpos($rawPinjamIds, ',') !== false)) {
    $decoded = json_decode($rawPinjamIds, true);
    if (is_array($decoded)) {
        $pinjamIds = array_map('intval', $decoded);
    } else {
        $pinjamIds = array_map('intval', explode(',', $rawPinjamIds));
    }
} else {
    $val = intval($rawPinjamIds);
    if ($val > 0) $pinjamIds[] = $val;
}

$pinjamIds = array_unique(array_filter($pinjamIds, function($id) { return $id > 0; }));

if (empty($pinjamIds)) {
    echo json_encode(["status" => "error", "message" => "ID peminjaman tidak valid"]);
    exit;
}

$role    = $_SESSION['role'];
$user_id = intval($_SESSION['user_id']);
$username_log = $_SESSION['username'] ?? 'sistem';

$sekarang = date('Y-m-d');
$berhasil = 0;
$totalDenda = 0;
$detailBuku = [];

// Pastikan kolom denda ada
@mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN IF NOT EXISTS denda INT DEFAULT 0");
@mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN IF NOT EXISTS denda_lunas TINYINT DEFAULT 0");

// Ambil tarif denda saat ini dari tabel pengaturan
$resTarif = @mysqli_query($conn, "SELECT nilai FROM pengaturan WHERE kunci = 'tarif_denda' LIMIT 1");
$rowTarif = $resTarif ? mysqli_fetch_assoc($resTarif) : null;
$tarifDenda = ($rowTarif && is_numeric($rowTarif['nilai'])) ? intval($rowTarif['nilai']) : 1000;

foreach ($pinjamIds as $pinjam_id) {
    if ($role === 'admin') {
        $cek = mysqli_prepare($conn, "SELECT id, buku_id, judul_buku, tgl_kembali, barcode_buku, nomor_eksemplar FROM peminjaman WHERE id = ? AND (status = 'dipinjam' OR (status = 'terlambat' AND tgl_kembali_aktual IS NULL))");
        mysqli_stmt_bind_param($cek, "i", $pinjam_id);
    } else {
        $cek = mysqli_prepare($conn, "SELECT id, buku_id, judul_buku, tgl_kembali, barcode_buku, nomor_eksemplar FROM peminjaman WHERE id = ? AND user_id = ? AND (status = 'dipinjam' OR (status = 'terlambat' AND tgl_kembali_aktual IS NULL))");
        mysqli_stmt_bind_param($cek, "ii", $pinjam_id, $user_id);
    }

    mysqli_stmt_execute($cek);
    $resCek = mysqli_stmt_get_result($cek);
    $data   = mysqli_fetch_assoc($resCek);
    mysqli_stmt_close($cek);

    if (!$data) continue;

    $isTerlambat = ($sekarang > $data['tgl_kembali']);
    $dendaAngka = 0;
    if ($isTerlambat) {
        $hariTerlambat = max(1, floor((strtotime($sekarang) - strtotime($data['tgl_kembali'])) / (60 * 60 * 24)));
        $dendaAngka = $hariTerlambat * $tarifDenda;
        $totalDenda += $dendaAngka;
    }

    $upd = mysqli_prepare($conn,
        "UPDATE peminjaman SET status = 'dikembalikan', tgl_kembali_aktual = NOW(), denda = ?, denda_lunas = " . ($dendaAngka > 0 ? "0" : "1") . " WHERE id = ? AND tgl_kembali_aktual IS NULL"
    );
    mysqli_stmt_bind_param($upd, "ii", $dendaAngka, $pinjam_id);
    if (mysqli_stmt_execute($upd) && mysqli_stmt_affected_rows($upd) > 0) {
        $bid = intval($data['buku_id']);
        mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id = $bid");
        $statusLog = $isTerlambat ? 'dikembalikan terlambat' : 'dikembalikan';
        $copyNote = !empty($data['barcode_buku']) ? (' (' . $data['barcode_buku'] . ')') : '';
        @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh)
            SELECT $bid, judul, 1, 'Dikembalikan $statusLog$copyNote', '".mysqli_real_escape_string($conn,$username_log)."'
            FROM buku WHERE id = $bid");
        @mysqli_query($conn, "UPDATE books SET stock = stock + 1 WHERE id = $bid");

        if (!empty($data['barcode_buku'])) {
            $bcEsc = mysqli_real_escape_string($conn, $data['barcode_buku']);
            @mysqli_query($conn, "UPDATE loans SET status = 'returned', return_date = CURDATE(), fine = " . $dendaAngka . " WHERE book_id = $bid AND book_copy_code = '$bcEsc' AND status = 'borrowed' ORDER BY id DESC LIMIT 1");
        }
        @mysqli_query($conn, "UPDATE loans SET status = 'returned', return_date = CURDATE(), fine = " . $dendaAngka . " WHERE book_id = $bid AND status = 'borrowed' ORDER BY id DESC LIMIT 1");
        
        $berhasil++;
        $badgeText = !empty($data['barcode_buku']) ? (' [' . $data['barcode_buku'] . ']') : '';
        $detailBuku[] = $data['judul_buku'] . $badgeText . ($dendaAngka > 0 ? " (Denda: Rp " . number_format($dendaAngka, 0, ',', '.') . ")" : "");
    }
    mysqli_stmt_close($upd);
}

if ($berhasil > 0) {
    $pesan = "$berhasil buku berhasil dikembalikan dalam satu transaksi konfirmasi!";
    if ($totalDenda > 0) {
        $pesan .= " Total denda: Rp " . number_format($totalDenda, 0, ',', '.') . ".";
    } else {
        $pesan .= " Semua tepat waktu. Terima kasih!";
    }
    echo json_encode([
        "status"         => "success",
        "message"        => $pesan,
        "count"          => $berhasil,
        "total_denda"    => $totalDenda,
        "status_kembali" => "dikembalikan"
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Peminjaman tidak ditemukan atau sudah dikembalikan sebelumnya."]);
}
exit;