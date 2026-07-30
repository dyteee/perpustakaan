<?php
// export_laporan.php — Export laporan ke CSV
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "Akses ditolak"; return;
}

include 'koneksi.php';

$tipe  = $_GET['tipe'] ?? 'peminjaman';
$bulan = intval($_GET['bulan'] ?? date('n'));
$tahun = intval($_GET['tahun'] ?? date('Y'));
$bln   = str_pad($bulan, 2, '0', STR_PAD_LEFT);

$namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

if ($tipe === 'peminjaman') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_peminjaman_'.$bln.'_'.$tahun.'.csv"');
    echo "\xEF\xBB\xBF"; // BOM UTF-8
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No', 'Nama', 'Role', 'Judul Buku', 'Kategori', 'Tgl Pinjam', 'Batas Kembali', 'Tgl Kembali Aktual', 'Status', 'Denda']);
    $res = mysqli_query($conn, "SELECT * FROM peminjaman WHERE MONTH(tgl_pinjam) = $bulan AND YEAR(tgl_pinjam) = $tahun ORDER BY tgl_pinjam DESC");
    $i = 1;
    while ($r = mysqli_fetch_assoc($res)) {
        $denda = isset($r['denda']) ? 'Rp '.number_format($r['denda'],0,',','.') : '-';
        fputcsv($out, [$i++, $r['username'], ucfirst($r['role']), $r['judul_buku'], $r['kategori_buku'], $r['tgl_pinjam'], $r['tgl_kembali'], $r['tgl_kembali_aktual'] ?? '-', ucfirst($r['status']), $denda]);
    }
    fclose($out);
} elseif ($tipe === 'kunjungan') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_kunjungan_'.$bln.'_'.$tahun.'.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No', 'Username', 'Role', 'Jurusan', 'Kelas', 'Tanggal Kunjungan']);
    $res = mysqli_query($conn, "SELECT * FROM kunjungan WHERE MONTH(tgl_kunjung) = $bulan AND YEAR(tgl_kunjung) = $tahun ORDER BY tgl_kunjung DESC");
    $i = 1;
    while ($r = mysqli_fetch_assoc($res)) {
        fputcsv($out, [$i++, $r['username'], ucfirst($r['role']), $r['jurusan'], $r['kelas'], $r['tgl_kunjung']]);
    }
    fclose($out);
} elseif ($tipe === 'denda') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_denda_'.$bln.'_'.$tahun.'.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No', 'Nama', 'Role', 'Judul Buku', 'Tgl Pinjam', 'Batas Kembali', 'Hari Terlambat', 'Denda', 'Status Denda']);
    $cekKol = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'denda'");
    if (mysqli_num_rows($cekKol) > 0) {
        $res = mysqli_query($conn, "SELECT * FROM peminjaman WHERE denda > 0 AND YEAR(tgl_pinjam) = $tahun ORDER BY tgl_pinjam DESC");
        $i = 1;
        while ($r = mysqli_fetch_assoc($res)) {
            $hari = max(0, floor((strtotime($r['tgl_kembali_aktual'] ?? date('Y-m-d')) - strtotime($r['tgl_kembali'])) / 86400));
            fputcsv($out, [$i++, $r['username'], ucfirst($r['role']), $r['judul_buku'], $r['tgl_pinjam'], $r['tgl_kembali'], $hari, 'Rp '.number_format($r['denda'],0,',','.'), $r['denda_lunas'] ? 'Lunas' : 'Belum Lunas']);
        }
    }
    fclose($out);
}
