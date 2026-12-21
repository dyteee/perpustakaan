<?php
// pinjam_buku.php — Proses peminjaman buku
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['guru','siswa'])) {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya guru dan siswa."]);
    exit;
}

include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid"]);
    exit;
}

$rawBukuIds = $_POST['buku_ids'] ?? $_POST['buku_id'] ?? 0;
$bukuIds = [];
if (is_array($rawBukuIds)) {
    $bukuIds = array_map('intval', $rawBukuIds);
} elseif (is_string($rawBukuIds) && (strpos($rawBukuIds, '[') === 0 || strpos($rawBukuIds, ',') !== false)) {
    $decoded = json_decode($rawBukuIds, true);
    if (is_array($decoded)) {
        $bukuIds = array_map('intval', $decoded);
    } else {
        $bukuIds = array_map('intval', explode(',', $rawBukuIds));
    }
} else {
    $val = intval($rawBukuIds);
    if ($val > 0) $bukuIds[] = $val;
}

$bukuIds = array_unique(array_filter($bukuIds, function($id) { return $id > 0; }));

if (empty($bukuIds)) {
    echo json_encode(["status" => "error", "message" => "Pilih minimal 1 buku yang valid"]);
    exit;
}

$user_id  = intval($_SESSION['user_id']);
$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Cek batas maks peminjaman (siswa: 10, guru: 15) — bisa lebih dari 3 buku
$batas = ($role === "siswa") ? 10 : 15;
$cekJml = mysqli_prepare($conn, "SELECT COUNT(*) as jumlah FROM peminjaman WHERE user_id = ? AND (status = 'dipinjam' OR status = 'terlambat')");
mysqli_stmt_bind_param($cekJml, "i", $user_id);
mysqli_stmt_execute($cekJml);
$resJml = mysqli_stmt_get_result($cekJml);
$rowJml = mysqli_fetch_assoc($resJml);
$aktif = intval($rowJml["jumlah"] ?? 0);

if ($aktif + count($bukuIds) > $batas) {
    echo json_encode(["status" => "error", "message" => "Batas peminjaman Anda adalah $batas buku. Anda saat ini meminjam $aktif buku dan mencoba meminjam " . count($bukuIds) . " buku lagi."]);
    exit;
}

// Cek apakah kolom kategori_buku sudah ada di tabel peminjaman
$cekKol = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'kategori_buku'");
$adaKol = ($cekKol !== false) ? (mysqli_num_rows($cekKol) > 0) : false;

$tgl_kembali = date('Y-m-d', strtotime('+7 days'));
$berhasil = [];
$loan_ids = [];
$gagal = [];

foreach ($bukuIds as $buku_id) {
    // Cek apakah buku ada dan stok tersedia
    $cekBuku = mysqli_prepare($conn, "SELECT id, judul, kategori, stok FROM buku WHERE id = ?");
    mysqli_stmt_bind_param($cekBuku, "i", $buku_id);
    mysqli_stmt_execute($cekBuku);
    $resBuku = mysqli_stmt_get_result($cekBuku);
    $buku    = mysqli_fetch_assoc($resBuku);

    if (!$buku) {
        $gagal[] = "Buku ID $buku_id tidak ditemukan";
        continue;
    }

    if (intval($buku['stok']) <= 0) {
        $gagal[] = "Stok buku \"{$buku['judul']}\" habis";
        continue;
    }

    // Cek apakah user sudah pernah meminjam buku ini dan belum dikembalikan
    $cekPinjam = mysqli_prepare($conn,
        "SELECT id FROM peminjaman WHERE user_id = ? AND buku_id = ? AND (status = 'dipinjam' OR status = 'terlambat')"
    );
    mysqli_stmt_bind_param($cekPinjam, "ii", $user_id, $buku_id);
    mysqli_stmt_execute($cekPinjam);
    mysqli_stmt_store_result($cekPinjam);

    if (mysqli_stmt_num_rows($cekPinjam) > 0) {
        $gagal[] = "Buku \"{$buku['judul']}\" sedang Anda pinjam";
        mysqli_stmt_close($cekPinjam);
        continue;
    }
    mysqli_stmt_close($cekPinjam);

    $judul_buku   = $buku['judul'];
    $kategori_buku = $buku['kategori'] ?: 'Umum';

    if ($adaKol) {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO peminjaman (user_id, username, role, buku_id, judul_buku, kategori_buku, tgl_kembali, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'dipinjam')"
        );
        mysqli_stmt_bind_param($stmt, "ississs", $user_id, $username, $role, $buku_id, $judul_buku, $kategori_buku, $tgl_kembali);
    } else {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO peminjaman (user_id, username, role, buku_id, judul_buku, tgl_kembali, status)
             VALUES (?, ?, ?, ?, ?, ?, 'dipinjam')"
        );
        mysqli_stmt_bind_param($stmt, "ississ", $user_id, $username, $role, $buku_id, $judul_buku, $tgl_kembali);
    }

    if (mysqli_stmt_execute($stmt)) {
        $pinjam_id_baru = mysqli_insert_id($conn);
        mysqli_query($conn, "UPDATE buku SET stok = stok - 1 WHERE id = $buku_id AND stok > 0");
        if (mysqli_affected_rows($conn) <= 0) {
            mysqli_query($conn, "DELETE FROM peminjaman WHERE id = $pinjam_id_baru");
            $gagal[] = "Stok buku \"$judul_buku\" baru saja habis";
            mysqli_stmt_close($stmt);
            continue;
        }

        $ket = "Dipinjam oleh $username ($role)";
        @mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES ($buku_id, '".mysqli_real_escape_string($conn, $buku['judul'])."', -1, '".mysqli_real_escape_string($conn,$ket)."', '".mysqli_real_escape_string($conn,$username)."')");
        @mysqli_query($conn, "UPDATE books SET stock = GREATEST(0, stock - 1) WHERE id = $buku_id");
        @mysqli_query($conn, "INSERT INTO loans (user_id, book_id, loan_date, due_date, status, fine, created_at, updated_at) VALUES ($user_id, $buku_id, CURDATE(), '$tgl_kembali', 'borrowed', 0, NOW(), NOW())");

        $berhasil[] = $judul_buku;
        $loan_ids[] = $pinjam_id_baru;
    } else {
        $gagal[] = "Gagal memproses \"$judul_buku\"";
    }
    mysqli_stmt_close($stmt);
}

if (!empty($berhasil)) {
    $pesan = count($berhasil) . " buku berhasil dipinjam (" . implode(', ', $berhasil) . ")! Harap kembalikan sebelum " . date('d/m/Y', strtotime($tgl_kembali)) . ".";
    if (!empty($gagal)) {
        $pesan .= " (Catatan: " . implode('; ', $gagal) . ")";
    }
    echo json_encode([
        "status"      => "success",
        "message"     => $pesan,
        "count"       => count($berhasil),
        "tgl_kembali" => $tgl_kembali,
        "loan_ids"    => $loan_ids
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => !empty($gagal) ? implode('; ', $gagal) : "Gagal memproses peminjaman buku."
    ]);
}
exit;