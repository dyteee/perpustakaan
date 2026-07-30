<?php
// get_laporan_bulanan.php — Data grafik laporan bulanan
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Akses ditolak."]);
    return;
}

include 'koneksi.php';

$bulan = intval($_GET['bulan'] ?? date('n'));
$tahun = intval($_GET['tahun'] ?? date('Y'));

if ($bulan < 1 || $bulan > 12) $bulan = intval(date('n'));
if ($tahun < 2020 || $tahun > 2100) $tahun = intval(date('Y'));

$bln = str_pad($bulan, 2, '0', STR_PAD_LEFT);

// ============================================================
// 1. KUNJUNGAN PER JURUSAN — dipisah Siswa vs Guru
//    Admin dikecualikan dari semua data kunjungan
//    Fallback: gunakan peminjaman sebagai proxy kunjungan
// ============================================================
$kunjunganSiswa = [];
$kunjunganGuru  = [];

// Cek apakah tabel kunjungan ada
$cekTabel = mysqli_query($conn, "SHOW TABLES LIKE 'kunjungan'");
$adaTabelKunjungan = ($cekTabel !== false) ? (mysqli_num_rows($cekTabel) > 0) : false;

if ($adaTabelKunjungan) {
    // Kunjungan SISWA per jurusan+kelas (exclude admin)
    $sqlKunjSiswa = "
        SELECT jurusan,
               COALESCE(NULLIF(kelas,''), '—') AS kelas,
               COUNT(*) AS total
        FROM kunjungan
        WHERE MONTH(tgl_kunjung) = ? AND YEAR(tgl_kunjung) = ?
          AND role = 'siswa'
        GROUP BY jurusan, kelas
        ORDER BY total DESC
    ";
    $stmtKS = mysqli_prepare($conn, $sqlKunjSiswa);
    mysqli_stmt_bind_param($stmtKS, "ii", $bulan, $tahun);
    mysqli_stmt_execute($stmtKS);
    $resKS = mysqli_stmt_get_result($stmtKS);
    while ($row = mysqli_fetch_assoc($resKS)) {
        $kunjunganSiswa[] = $row;
    }

    // Kunjungan GURU per jurusan (exclude admin)
    $sqlKunjGuru = "
        SELECT jurusan, COUNT(*) AS total
        FROM kunjungan
        WHERE MONTH(tgl_kunjung) = ? AND YEAR(tgl_kunjung) = ?
          AND role = 'guru'
        GROUP BY jurusan
        ORDER BY total DESC
    ";
    $stmtKG = mysqli_prepare($conn, $sqlKunjGuru);
    mysqli_stmt_bind_param($stmtKG, "ii", $bulan, $tahun);
    mysqli_stmt_execute($stmtKG);
    $resKG = mysqli_stmt_get_result($stmtKG);
    while ($row = mysqli_fetch_assoc($resKG)) {
        $kunjunganGuru[] = $row;
    }
}

// Fallback: gunakan peminjaman jika kunjungan kosong
$cekKolom = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'jurusan'");
$adaKolomJurusan = ($cekKolom !== false) ? (mysqli_num_rows($cekKolom) > 0) : false;

if (empty($kunjunganSiswa)) {
    if ($adaKolomJurusan) {
        // Cek apakah kolom kelas ada
        $cekKelas = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'kelas'");
        $adaKelas = ($cekKelas !== false) ? (mysqli_num_rows($cekKelas) > 0) : false;
        if ($adaKelas) {
            $sqlFS = "
                SELECT COALESCE(NULLIF(u.jurusan,''), 'Umum') AS jurusan,
                       COALESCE(NULLIF(u.kelas,''), '—') AS kelas,
                       COUNT(DISTINCT p.user_id) AS total
                FROM peminjaman p
                JOIN users u ON p.user_id = u.id
                WHERE MONTH(p.tgl_pinjam) = ? AND YEAR(p.tgl_pinjam) = ?
                  AND p.role = 'siswa'
                GROUP BY jurusan, kelas ORDER BY total DESC
            ";
        } else {
            $sqlFS = "
                SELECT COALESCE(NULLIF(u.jurusan,''), 'Umum') AS jurusan,
                       '—' AS kelas,
                       COUNT(DISTINCT p.user_id) AS total
                FROM peminjaman p
                JOIN users u ON p.user_id = u.id
                WHERE MONTH(p.tgl_pinjam) = ? AND YEAR(p.tgl_pinjam) = ?
                  AND p.role = 'siswa'
                GROUP BY jurusan ORDER BY total DESC
            ";
        }
    } else {
        $sqlFS = "
            SELECT 'Siswa' AS jurusan, '—' AS kelas, COUNT(DISTINCT p.user_id) AS total
            FROM peminjaman p
            WHERE MONTH(p.tgl_pinjam) = ? AND YEAR(p.tgl_pinjam) = ?
              AND p.role = 'siswa'
        ";
    }
    $stmtFS = mysqli_prepare($conn, $sqlFS);
    mysqli_stmt_bind_param($stmtFS, "ii", $bulan, $tahun);
    mysqli_stmt_execute($stmtFS);
    $resFS = mysqli_stmt_get_result($stmtFS);
    while ($row = mysqli_fetch_assoc($resFS)) {
        $kunjunganSiswa[] = $row;
    }
}

if (empty($kunjunganGuru)) {
    if ($adaKolomJurusan) {
        $sqlFG = "
            SELECT COALESCE(NULLIF(u.jurusan,''), 'Guru') AS jurusan,
                   COUNT(DISTINCT p.user_id) AS total
            FROM peminjaman p
            JOIN users u ON p.user_id = u.id
            WHERE MONTH(p.tgl_pinjam) = ? AND YEAR(p.tgl_pinjam) = ?
              AND p.role = 'guru'
            GROUP BY jurusan ORDER BY total DESC
        ";
    } else {
        $sqlFG = "
            SELECT 'Guru' AS jurusan, COUNT(DISTINCT p.user_id) AS total
            FROM peminjaman p
            WHERE MONTH(p.tgl_pinjam) = ? AND YEAR(p.tgl_pinjam) = ?
              AND p.role = 'guru'
        ";
    }
    $stmtFG = mysqli_prepare($conn, $sqlFG);
    mysqli_stmt_bind_param($stmtFG, "ii", $bulan, $tahun);
    mysqli_stmt_execute($stmtFG);
    $resFG = mysqli_stmt_get_result($stmtFG);
    while ($row = mysqli_fetch_assoc($resFG)) {
        $kunjunganGuru[] = $row;
    }
}

// Tetap sediakan kunjunganPerJurusan (gabungan) untuk kompatibilitas
$kunjunganPerJurusan = array_merge($kunjunganSiswa, $kunjunganGuru);

// ============================================================
// 2. KATEGORI BUKU PALING BANYAK DIPINJAM
// ============================================================
$kategoriPinjam = [];

// Cek apakah kolom kategori_buku ada di peminjaman
$cekKatKol = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'kategori_buku'");
$adaKatKol  = ($cekKatKol !== false) ? (mysqli_num_rows($cekKatKol) > 0) : false;

if ($adaKatKol) {
    $sqlKat = "
        SELECT COALESCE(NULLIF(p.kategori_buku,''), 'Umum') AS kategori,
               COUNT(*) AS total
        FROM peminjaman p
        WHERE MONTH(p.tgl_pinjam) = ? AND YEAR(p.tgl_pinjam) = ?
        GROUP BY kategori
        ORDER BY total DESC
    ";
} else {
    // Join ke tabel buku
    $sqlKat = "
        SELECT COALESCE(NULLIF(b.kategori,''), 'Umum') AS kategori,
               COUNT(*) AS total
        FROM peminjaman p
        JOIN buku b ON p.buku_id = b.id
        WHERE MONTH(p.tgl_pinjam) = ? AND YEAR(p.tgl_pinjam) = ?
        GROUP BY kategori
        ORDER BY total DESC
    ";
}

$stmtKat = mysqli_prepare($conn, $sqlKat);
mysqli_stmt_bind_param($stmtKat, "ii", $bulan, $tahun);
mysqli_stmt_execute($stmtKat);
$resKat = mysqli_stmt_get_result($stmtKat);
while ($row = mysqli_fetch_assoc($resKat)) {
    $kategoriPinjam[] = $row;
}

// ============================================================
// 3. RINGKASAN STATISTIK BULAN INI
// ============================================================
$ringkasan = [];

// Total peminjaman bulan ini
$r1 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM peminjaman WHERE MONTH(tgl_pinjam)=$bulan AND YEAR(tgl_pinjam)=$tahun");
$ringkasan['total_pinjam'] = intval(mysqli_fetch_assoc($r1)['c']);

// Total dikembalikan bulan ini
$r2 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM peminjaman WHERE MONTH(tgl_pinjam)=$bulan AND YEAR(tgl_pinjam)=$tahun AND status='dikembalikan'");
$ringkasan['dikembalikan'] = intval(mysqli_fetch_assoc($r2)['c']);

// Total terlambat bulan ini
$r3 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM peminjaman WHERE MONTH(tgl_pinjam)=$bulan AND YEAR(tgl_pinjam)=$tahun AND status='terlambat'");
$ringkasan['terlambat'] = intval(mysqli_fetch_assoc($r3)['c']);

// Anggota aktif (yang pernah pinjam bulan ini)
$r4 = mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) AS c FROM peminjaman WHERE MONTH(tgl_pinjam)=$bulan AND YEAR(tgl_pinjam)=$tahun");
$ringkasan['anggota_aktif'] = intval(mysqli_fetch_assoc($r4)['c']);

// Peminjam terbanyak bulan ini (exclude admin)
$r5 = mysqli_query($conn, "SELECT username, COUNT(*) AS c FROM peminjaman WHERE MONTH(tgl_pinjam)=$bulan AND YEAR(tgl_pinjam)=$tahun AND role != 'admin' GROUP BY username ORDER BY c DESC LIMIT 1");
$top = mysqli_fetch_assoc($r5);
$ringkasan['top_peminjam'] = $top ? $top['username'] . ' (' . $top['c'] . 'x)' : '—';

// Buku terpopuler bulan ini
$r6 = mysqli_query($conn, "SELECT judul_buku, COUNT(*) AS c FROM peminjaman WHERE MONTH(tgl_pinjam)=$bulan AND YEAR(tgl_pinjam)=$tahun GROUP BY judul_buku ORDER BY c DESC LIMIT 1");
$topB = mysqli_fetch_assoc($r6);
$ringkasan['top_buku'] = $topB ? $topB['judul_buku'] . ' (' . $topB['c'] . 'x)' : '—';

// ============================================================
// 4. TREN PEMINJAMAN HARIAN dalam bulan ini
// ============================================================
$trenHarian = [];
$sqlTren = "
    SELECT DAY(tgl_pinjam) AS hari, COUNT(*) AS total
    FROM peminjaman
    WHERE MONTH(tgl_pinjam) = ? AND YEAR(tgl_pinjam) = ?
    GROUP BY hari
    ORDER BY hari ASC
";
$stmtT = mysqli_prepare($conn, $sqlTren);
mysqli_stmt_bind_param($stmtT, "ii", $bulan, $tahun);
mysqli_stmt_execute($stmtT);
$resT = mysqli_stmt_get_result($stmtT);
while ($row = mysqli_fetch_assoc($resT)) {
    $trenHarian[intval($row['hari'])] = intval($row['total']);
}

// Lengkapi semua hari dalam bulan
$jumlahHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
$trenLengkap = [];
for ($h = 1; $h <= $jumlahHari; $h++) {
    $trenLengkap[] = ['hari' => $h, 'total' => $trenHarian[$h] ?? 0];
}

// ============================================================
// OUTPUT
// ============================================================
echo json_encode([
    "status"              => "success",
    "bulan"               => $bulan,
    "tahun"               => $tahun,
    "kunjungan_jurusan"   => $kunjunganPerJurusan,
    "kunjungan_siswa"     => $kunjunganSiswa,
    "kunjungan_guru"      => $kunjunganGuru,
    "kategori_pinjam"     => $kategoriPinjam,
    "ringkasan"           => $ringkasan,
    "tren_harian"         => $trenLengkap,
], JSON_UNESCAPED_UNICODE);