<?php
// cetak_struk_peminjaman.php — Halaman Cetak Struk Bukti Peminjaman Buku
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

if (file_exists(__DIR__ . '/koneksi.php')) {
    require_once __DIR__ . '/koneksi.php';
} elseif (file_exists(__DIR__ . '/../koneksi.php')) {
    require_once __DIR__ . '/../koneksi.php';
} else {
    require_once 'koneksi.php';
}
require_once __DIR__ . '/member_code_helper.php';
ensureKodeAnggotaColumn($conn);

// Ambil tarif denda keterlambatan dari pengaturan
$tarifDenda = 1000;
$resTarif = @mysqli_query($conn, "SELECT nilai FROM pengaturan WHERE kunci = 'tarif_denda' LIMIT 1");
if ($resTarif && ($rowTarif = mysqli_fetch_assoc($resTarif)) && is_numeric($rowTarif['nilai'])) {
    $tarifDenda = max(0, intval($rowTarif['nilai']));
}

// Parameter URL
$rawIds = trim((string)($_GET['ids'] ?? ''));
$singleId = intval($_GET['id'] ?? $_GET['pinjam_id'] ?? 0);
$userIdParam = intval($_GET['user_id'] ?? 0);
$activeOnly = (($_GET['active'] ?? '') === '1');
$laravelLoanId = intval($_GET['laravel_loan_id'] ?? 0);
$autoPrint = (($_GET['autoprint'] ?? '') === '1');
$paperParam = strtolower(trim((string)($_GET['paper'] ?? '80mm')));
if (!in_array($paperParam, ['80mm', '58mm', 'a5'], true)) {
    $paperParam = '80mm';
}

$loanIds = [];
if ($rawIds !== '') {
    foreach (explode(',', $rawIds) as $part) {
        $idVal = intval(trim($part));
        if ($idVal > 0 && !in_array($idVal, $loanIds, true)) {
            $loanIds[] = $idVal;
        }
    }
}
if ($singleId > 0 && !in_array($singleId, $loanIds, true)) {
    $loanIds[] = $singleId;
}

$loans = [];

/**
 * Normalisasi baris peminjaman dari query DB agar seragam.
 */
function normalizeLoanReceiptRow(array $row): array
{
    $uid = intval($row['user_id'] ?? 0);
    $memberCode = formatMemberCodeFromRow([
        'id' => $uid,
        'kode_anggota' => $row['kode_anggota'] ?? ''
    ]);

    $username = trim((string)($row['user_nama'] ?? $row['username'] ?? '-'));
    if ($username === '') {
        $username = '-';
    }

    $role = trim((string)($row['user_role'] ?? $row['role'] ?? 'siswa'));
    if ($role === '') {
        $role = 'siswa';
    }

    $judul = trim((string)($row['judul_buku'] ?? $row['title'] ?? '-'));
    if ($judul === '') {
        $judul = '-';
    }

    $barcodeBuku = trim((string)($row['barcode_buku'] ?? $row['book_copy_code'] ?? ''));
    if ($barcodeBuku === '' && !empty($row['buku_id'])) {
        $barcodeBuku = 'BK-' . str_pad((string)intval($row['buku_id']), 6, '0', STR_PAD_LEFT);
    }

    return [
        'id'              => intval($row['id'] ?? 0),
        'user_id'         => $uid,
        'username'        => $username,
        'role'            => $role,
        'member_code'     => $memberCode,
        'nisn'            => trim((string)($row['nisn'] ?? '')),
        'nis'             => trim((string)($row['nis'] ?? '')),
        'kelas'           => trim((string)($row['kelas'] ?? '')),
        'jurusan'         => trim((string)($row['jurusan'] ?? '')),
        'buku_id'         => intval($row['buku_id'] ?? $row['book_id'] ?? 0),
        'judul_buku'      => $judul,
        'penulis'         => trim((string)($row['penulis'] ?? $row['author'] ?? '')),
        'barcode_buku'    => $barcodeBuku,
        'nomor_eksemplar' => intval($row['nomor_eksemplar'] ?? $row['copy_number'] ?? 0),
        'tgl_pinjam'      => (string)($row['tgl_pinjam'] ?? $row['loan_date'] ?? ''),
        'tgl_kembali'     => (string)($row['tgl_kembali'] ?? $row['due_date'] ?? ''),
        'status'          => strtolower(trim((string)($row['status'] ?? 'dipinjam'))),
    ];
}

// Jika dipanggil dari halaman Laravel loans.index (?laravel_loan_id=...)
if (empty($loanIds) && $laravelLoanId > 0) {
    $stmtLr = @mysqli_prepare(
        $conn,
        "SELECT l.*, u.kode_anggota, u.nisn, u.nis, u.kelas, u.jurusan, u.username AS user_nama, u.role AS user_role, b.title, b.author
         FROM loans l
         LEFT JOIN users u ON l.user_id = u.id
         LEFT JOIN books b ON l.book_id = b.id
         WHERE l.id = ? LIMIT 1"
    );
    if ($stmtLr) {
        mysqli_stmt_bind_param($stmtLr, "i", $laravelLoanId);
        mysqli_stmt_execute($stmtLr);
        $resLr = mysqli_stmt_get_result($stmtLr);
        $lr = $resLr ? mysqli_fetch_assoc($resLr) : null;
        mysqli_stmt_close($stmtLr);

        if ($lr) {
            $lrUid = intval($lr['user_id'] ?? 0);
            $lrBid = intval($lr['book_id'] ?? 0);
            $lrCopy = trim((string)($lr['book_copy_code'] ?? ''));
            $lrDate = trim((string)($lr['loan_date'] ?? ''));

            // Coba cari padanan id di tabel peminjaman
            $stmtMatch = @mysqli_prepare(
                $conn,
                "SELECT id FROM peminjaman
                 WHERE user_id = ? AND buku_id = ?
                   AND (? = '' OR barcode_buku = ? OR DATE(tgl_pinjam) = ?)
                 ORDER BY id DESC LIMIT 1"
            );
            if ($stmtMatch) {
                mysqli_stmt_bind_param($stmtMatch, "iisss", $lrUid, $lrBid, $lrCopy, $lrCopy, $lrDate);
                mysqli_stmt_execute($stmtMatch);
                $resMatch = mysqli_stmt_get_result($stmtMatch);
                if ($mRow = mysqli_fetch_assoc($resMatch)) {
                    $loanIds[] = intval($mRow['id']);
                }
                mysqli_stmt_close($stmtMatch);
            }

            if (empty($loanIds)) {
                $statusMap = $lr['status'] === 'returned' ? 'dikembalikan' : 'dipinjam';
                $lr['buku_id'] = $lrBid;
                $lr['judul_buku'] = $lr['title'] ?? '-';
                $lr['barcode_buku'] = $lrCopy;
                $lr['nomor_eksemplar'] = $lr['copy_number'] ?? 0;
                $lr['tgl_pinjam'] = $lr['created_at'] ?: $lr['loan_date'];
                $lr['tgl_kembali'] = $lr['due_date'];
                $lr['status'] = $statusMap;
                $loans[] = normalizeLoanReceiptRow($lr);
            }
        }
    }
}

$baseSelect = "SELECT p.*, u.kode_anggota, u.nisn, u.nis, u.kelas, u.jurusan,
                      u.username AS user_nama, u.role AS user_role,
                      b.penulis, b.isbn, b.call_number
               FROM peminjaman p
               LEFT JOIN users u ON p.user_id = u.id
               LEFT JOIN buku b ON p.buku_id = b.id";

if (!empty($loanIds)) {
    $idListSql = implode(',', array_map('intval', $loanIds));
    $res = @mysqli_query($conn, "$baseSelect WHERE p.id IN ($idListSql) ORDER BY FIELD(p.id, $idListSql)");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $loans[] = normalizeLoanReceiptRow($row);
        }
    }
} elseif ($userIdParam > 0) {
    $whereActive = $activeOnly ? "AND p.status IN ('dipinjam', 'terlambat')" : "";
    $stmtU = @mysqli_prepare($conn, "$baseSelect WHERE p.user_id = ? $whereActive ORDER BY p.tgl_pinjam DESC, p.id DESC LIMIT 25");
    if ($stmtU) {
        mysqli_stmt_bind_param($stmtU, "i", $userIdParam);
        mysqli_stmt_execute($stmtU);
        $resU = mysqli_stmt_get_result($stmtU);
        while ($resU && ($row = mysqli_fetch_assoc($resU))) {
            $loans[] = normalizeLoanReceiptRow($row);
        }
        mysqli_stmt_close($stmtU);
    }
}

// Data peminjam utama dari item pertama
$borrower = !empty($loans) ? $loans[0] : null;
$borrowerId = $borrower ? intval($borrower['user_id']) : 0;

// Cek apakah peminjam memiliki pinjaman aktif lainnya yang bisa digabung dalam 1 struk
$otherActiveCount = 0;
if ($borrowerId > 0) {
    $resAct = @mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM peminjaman WHERE user_id = $borrowerId AND status IN ('dipinjam', 'terlambat')");
    if ($resAct && ($rAct = mysqli_fetch_assoc($resAct))) {
        $otherActiveCount = intval($rAct['cnt']);
    }
}

$firstId = $borrower ? intval($borrower['id'] ?: $laravelLoanId) : 0;
$noStruk = 'STR-' . date('Ymd') . '-' . str_pad((string)$firstId, 4, '0', STR_PAD_LEFT);
$petugasNama = trim((string)($_SESSION['username'] ?? ''));
if ($petugasNama === '' || (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin')) {
    $petugasNama = 'Petugas Perpustakaan';
}

function fmtTanggalIndo(?string $dateStr, bool $withTime = false): string
{
    $dateStr = trim((string)$dateStr);
    if ($dateStr === '') {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $mIdx = intval(date('n', $ts)) - 1;
    $tgl = date('d', $ts) . ' ' . ($bulan[$mIdx] ?? date('m', $ts)) . ' ' . date('Y', $ts);
    if ($withTime && preg_match('/\d{2}:\d{2}/', $dateStr)) {
        $tgl .= ' ' . date('H:i', $ts);
    }
    return $tgl;
}

$logoExists = file_exists(__DIR__ . '/assets/logo.png') || file_exists(dirname(__DIR__, 2) . '/public/assets/logo.png');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk Peminjaman <?= htmlspecialchars($noStruk) ?> — Perpustakaan SMKN 1 Ketapang</title>
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
  <style>
    :root {
      --bg: #eef2f6;
      --card: #ffffff;
      --ink: #111827;
      --muted: #4b5563;
      --border: #cbd5e1;
      --accent: #0369a1;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Segoe UI', Arial, sans-serif;
      background: var(--bg);
      color: var(--ink);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 20px 12px 40px;
    }

    /* Toolbar Layar (disembunyikan saat print) */
    .toolbar {
      width: 100%;
      max-width: 720px;
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px 16px;
      margin-bottom: 18px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
    }

    .toolbar-group {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 700;
      padding: 8px 14px;
      cursor: pointer;
      text-decoration: none;
      border: 1px solid #cbd5e1;
      background: #fff;
      color: #1e293b;
      transition: all 0.15s;
    }
    .btn:hover { background: #f8fafc; }
    .btn-primary {
      background: var(--accent);
      border-color: var(--accent);
      color: #fff;
    }
    .btn-primary:hover { background: #075985; }
    .btn-active {
      background: #e0f2fe;
      border-color: #0284c7;
      color: #0369a1;
    }
    .btn-warn {
      background: #fef3c7;
      border-color: #f59e0b;
      color: #92400e;
    }

    /* Kontainer Struk */
    .struk-wrap {
      width: 80mm;
      background: #fff;
      color: #000;
      padding: 14px 14px 18px;
      border: 1px solid #d1d5db;
      border-radius: 6px;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.09);
      font-size: 12px;
      line-height: 1.45;
    }

    body.paper-58mm .struk-wrap {
      width: 58mm;
      padding: 10px 8px 14px;
      font-size: 10.5px;
    }

    body.paper-a5 .struk-wrap {
      width: 148mm;
      max-width: 100%;
      padding: 22px 24px;
      font-size: 13px;
    }

    .header {
      text-align: center;
      padding-bottom: 10px;
      border-bottom: 1.5px dashed #111;
    }
    .header img.logo {
      width: 38px;
      height: 38px;
      object-fit: contain;
      margin-bottom: 4px;
    }
    body.paper-58mm .header img.logo { width: 30px; height: 30px; }
    .header .instansi-top {
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.8px;
      text-transform: uppercase;
    }
    .header .instansi-nama {
      font-size: 13.5px;
      font-weight: 800;
      text-transform: uppercase;
      margin-top: 1px;
    }
    body.paper-58mm .header .instansi-nama { font-size: 11.5px; }
    .header .alamat {
      font-size: 10px;
      color: #374151;
      margin-top: 2px;
    }
    .judul-struk {
      margin-top: 8px;
      padding: 4px 6px;
      border-top: 1px solid #111;
      border-bottom: 1px solid #111;
      font-weight: 800;
      font-size: 11.5px;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      background: #f9fafb;
    }

    .meta-table {
      width: 100%;
      border-collapse: collapse;
      margin: 8px 0;
      font-size: 11px;
    }
    body.paper-58mm .meta-table { font-size: 10px; }
    body.paper-a5 .meta-table { font-size: 12.5px; }
    .meta-table td {
      padding: 2px 0;
      vertical-align: top;
    }
    .meta-table td.lbl {
      width: 34%;
      color: #374151;
      white-space: nowrap;
      padding-right: 4px;
    }
    .meta-table td.sep {
      width: 10px;
      text-align: center;
    }
    .meta-table td.val {
      font-weight: 600;
      word-break: break-word;
    }

    .section-divider {
      border-top: 1.5px dashed #111;
      margin: 8px 0;
    }

    .section-title {
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      margin-bottom: 5px;
    }

    .borrower-box {
      background: #f8fafc;
      border: 1px solid #d1d5db;
      border-radius: 4px;
      padding: 6px 8px;
      margin-bottom: 8px;
    }

    .book-list {
      display: flex;
      flex-direction: column;
      gap: 7px;
      margin-bottom: 8px;
    }

    .book-item {
      border-bottom: 1px dotted #9ca3af;
      padding-bottom: 6px;
    }
    .book-item:last-child {
      border-bottom: none;
      padding-bottom: 2px;
    }
    .book-title {
      font-weight: 800;
      font-size: 12px;
      line-height: 1.3;
    }
    body.paper-58mm .book-title { font-size: 10.5px; }
    .book-sub {
      font-size: 10.5px;
      color: #1f2937;
      margin-top: 2px;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 4px;
    }
    body.paper-58mm .book-sub { font-size: 9.5px; }
    .book-code {
      font-family: 'Courier New', monospace;
      font-weight: 700;
    }
    .due-highlight {
      font-weight: 800;
      text-decoration: underline;
    }

    .total-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-weight: 800;
      font-size: 12px;
      padding: 5px 0;
      border-top: 1px solid #111;
      border-bottom: 1px solid #111;
      margin: 6px 0 8px;
    }

    /* Kotak Peringatan Denda & Kehilangan */
    .warning-box {
      border: 1.5px solid #111;
      background: #fffbeb;
      padding: 8px 9px;
      border-radius: 4px;
      margin-top: 8px;
      font-size: 10.5px;
      line-height: 1.4;
    }
    body.paper-58mm .warning-box {
      font-size: 9.5px;
      padding: 6px;
    }
    .warning-box .warn-head {
      font-weight: 900;
      text-transform: uppercase;
      font-size: 11px;
      margin-bottom: 4px;
      display: flex;
      align-items: center;
      gap: 4px;
    }
    .warning-box ol {
      padding-left: 15px;
    }
    .warning-box li {
      margin-bottom: 3px;
    }
    .warning-box li:last-child {
      margin-bottom: 0;
    }

    .ttd-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      text-align: center;
      margin-top: 12px;
      font-size: 10.5px;
    }
    .ttd-space {
      height: 36px;
    }
    .ttd-line {
      border-top: 1px solid #374151;
      padding-top: 2px;
      font-weight: 700;
      font-size: 10px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .barcode-box {
      text-align: center;
      margin-top: 10px;
      padding-top: 8px;
      border-top: 1.5px dashed #111;
    }
    .barcode-box svg {
      max-width: 100%;
      height: auto;
    }
    .barcode-caption {
      font-family: 'Courier New', monospace;
      font-size: 10px;
      font-weight: 700;
      margin-top: 1px;
    }
    .footer-note {
      text-align: center;
      font-size: 10px;
      color: #374151;
      margin-top: 8px;
    }

    .empty-state {
      max-width: 460px;
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 28px 22px;
      text-align: center;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
    }

    @media print {
      @page {
        margin: 4mm;
      }
      body {
        background: #fff !important;
        padding: 0 !important;
        margin: 0 !important;
        display: block;
      }
      .no-print {
        display: none !important;
      }
      .struk-wrap {
        border: none !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        margin: 0 auto !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
      .warning-box {
        background: #fff !important;
      }
      .borrower-box {
        background: #fff !important;
      }
    }
  </style>
</head>
<body class="paper-<?= htmlspecialchars($paperParam) ?>">

  <div class="toolbar no-print">
    <div class="toolbar-group">
      <span style="font-size:12px;font-weight:700;color:#475569">Ukuran Kertas:</span>
      <button type="button" class="btn <?= $paperParam === '80mm' ? 'btn-active' : '' ?>" onclick="setPaperSize('80mm', this)">Thermal 80mm</button>
      <button type="button" class="btn <?= $paperParam === '58mm' ? 'btn-active' : '' ?>" onclick="setPaperSize('58mm', this)">Thermal 58mm</button>
      <button type="button" class="btn <?= $paperParam === 'a5' ? 'btn-active' : '' ?>" onclick="setPaperSize('a5', this)">Standar A5 / A4</button>
    </div>

    <div class="toolbar-group">
      <?php if ($borrowerId > 0 && $otherActiveCount > count($loans) && !$activeOnly): ?>
        <a href="?user_id=<?= $borrowerId ?>&active=1&paper=<?= urlencode($paperParam) ?>" class="btn btn-warn" title="Gabungkan semua buku yang sedang dipinjam peminjam ini ke dalam 1 struk">
          📚 Gabungkan Semua Aktif (<?= $otherActiveCount ?> Buku)
        </a>
      <?php endif; ?>
      <?php if (!empty($loans)): ?>
        <button type="button" class="btn btn-primary" onclick="window.print()">
          🖨️ Cetak Struk / Simpan PDF
        </button>
      <?php endif; ?>
      <button type="button" class="btn" onclick="window.close(); if(!window.closed){ history.back(); }">
        ✕ Tutup
      </button>
    </div>
  </div>

  <?php if (empty($loans)): ?>
    <div class="empty-state">
      <div style="font-size:36px;margin-bottom:8px">🧾</div>
      <h2 style="font-size:18px;margin-bottom:6px">Data Struk Peminjaman Tidak Ditemukan</h2>
      <p style="font-size:13px;color:#4b5563;margin-bottom:16px">
        Transaksi peminjaman yang diminta tidak tersedia atau sudah dihapus dari database.
      </p>
      <button type="button" class="btn btn-primary" onclick="window.close(); if(!window.closed){ history.back(); }">Kembali</button>
    </div>
  <?php else: ?>
    <?php
      $kelasJurusan = trim(implode(' ', array_filter([$borrower['kelas'], $borrower['jurusan']])));
      $roleLabel = strtoupper($borrower['role']) === 'GURU' ? 'Guru / Pendidik' : 'Siswa';
      $tglPinjamStruk = fmtTanggalIndo($borrower['tgl_pinjam'], true);
    ?>
    <div class="struk-wrap" id="strukContainer">
      <!-- HEADER PERPUSTAKAAN -->
      <div class="header">
        <?php if ($logoExists): ?>
          <img src="assets/logo.png" alt="Logo Sekolah" class="logo" onerror="this.style.display='none'">
        <?php endif; ?>
        <div class="instansi-top">Perpustakaan Sekolah</div>
        <div class="instansi-nama">SMK Negeri 1 Ketapang</div>
        <div class="alamat">Jl. Wolter Monginsidi No. 40, Ketapang, Kalbar</div>
        <div class="judul-struk">Struk Bukti Peminjaman Buku</div>
      </div>

      <!-- INFO TRANSAKSI -->
      <table class="meta-table">
        <tr>
          <td class="lbl">No. Struk</td>
          <td class="sep">:</td>
          <td class="val" style="font-family:monospace"><?= htmlspecialchars($noStruk) ?></td>
        </tr>
        <tr>
          <td class="lbl">Tgl Transaksi</td>
          <td class="sep">:</td>
          <td class="val"><?= htmlspecialchars($tglPinjamStruk) ?></td>
        </tr>
        <tr>
          <td class="lbl">Waktu Cetak</td>
          <td class="sep">:</td>
          <td class="val"><?= htmlspecialchars(date('d/m/Y H:i')) ?> WIB</td>
        </tr>
        <tr>
          <td class="lbl">Petugas</td>
          <td class="sep">:</td>
          <td class="val"><?= htmlspecialchars($petugasNama) ?></td>
        </tr>
      </table>

      <!-- IDENTITAS PEMINJAM -->
      <div class="borrower-box">
        <div class="section-title" style="margin-bottom:3px">Identitas Peminjam</div>
        <table class="meta-table" style="margin:0">
          <tr>
            <td class="lbl">Nama Peminjam</td>
            <td class="sep">:</td>
            <td class="val" style="font-size:12.5px;font-weight:800"><?= htmlspecialchars($borrower['username']) ?></td>
          </tr>
          <tr>
            <td class="lbl">ID Anggota</td>
            <td class="sep">:</td>
            <td class="val" style="font-family:monospace"><?= htmlspecialchars($borrower['member_code']) ?></td>
          </tr>
          <?php if ($borrower['nisn'] !== ''): ?>
          <tr>
            <td class="lbl">NISN</td>
            <td class="sep">:</td>
            <td class="val" style="font-family:monospace"><?= htmlspecialchars($borrower['nisn']) ?></td>
          </tr>
          <?php endif; ?>
          <tr>
            <td class="lbl">Status / Kelas</td>
            <td class="sep">:</td>
            <td class="val"><?= htmlspecialchars($roleLabel . ($kelasJurusan !== '' ? ' • ' . $kelasJurusan : '')) ?></td>
          </tr>
        </table>
      </div>

      <!-- DAFTAR BUKU DIPINJAM -->
      <div class="section-title">Daftar Buku yang Dipinjam (<?= count($loans) ?>)</div>
      <div class="book-list">
        <?php foreach ($loans as $idx => $item): ?>
          <div class="book-item">
            <div class="book-title">
              <?= ($idx + 1) ?>. <?= htmlspecialchars($item['judul_buku']) ?>
            </div>
            <div class="book-sub">
              <span class="book-code">
                <?= htmlspecialchars($item['barcode_buku']) ?><?= $item['nomor_eksemplar'] > 0 ? ' (Eks. #' . $item['nomor_eksemplar'] . ')' : '' ?>
              </span>
              <span>
                Status: <strong><?= strtoupper(htmlspecialchars($item['status'])) ?></strong>
              </span>
            </div>
            <div class="book-sub">
              <span>Pinjam: <?= htmlspecialchars(fmtTanggalIndo($item['tgl_pinjam'], false)) ?></span>
              <span>Kembali: <span class="due-highlight"><?= htmlspecialchars(fmtTanggalIndo($item['tgl_kembali'], false)) ?></span></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="total-row">
        <span>Total Buku Dipinjam</span>
        <span><?= count($loans) ?> Eksemplar</span>
      </div>

      <!-- KETENTUAN & PERINGATAN BUKU HILANG / DENDA -->
      <div class="warning-box">
        <div class="warn-head">⚠️ PERHATIAN / KETENTUAN PEMINJAMAN:</div>
        <ol>
          <li>
            <strong>Jika buku yang dipinjam hilang atau rusak berat, peminjam akan dikenakan denda atau wajib mengganti buku sesuai ketentuan Perpustakaan SMKN 1 Ketapang.</strong>
          </li>
          <li>
            <?php if ($tarifDenda > 0): ?>
              Keterlambatan pengembalian buku dikenakan denda <strong>Rp <?= number_format($tarifDenda, 0, ',', '.') ?> / hari</strong> per buku.
            <?php else: ?>
              Harap mengembalikan buku tepat waktu sesuai tanggal jatuh tempo di atas.
            <?php endif; ?>
          </li>
          <li>
            Simpan struk ini sebagai bukti peminjaman yang sah dan bawa saat mengembalikan buku.
          </li>
        </ol>
      </div>

      <!-- TANDA TANGAN -->
      <div class="ttd-grid">
        <div>
          <div>Peminjam,</div>
          <div class="ttd-space"></div>
          <div class="ttd-line"><?= htmlspecialchars($borrower['username']) ?></div>
        </div>
        <div>
          <div>Petugas,</div>
          <div class="ttd-space"></div>
          <div class="ttd-line"><?= htmlspecialchars($petugasNama) ?></div>
        </div>
      </div>

      <!-- BARCODE ANGGOTA -->
      <div class="barcode-box">
        <svg id="barcodeMemberStruk"></svg>
        <div class="barcode-caption">ID: <?= htmlspecialchars($borrower['member_code']) ?></div>
      </div>

      <div class="footer-note">
        Terima kasih — Salam Literasi SMKN 1 Ketapang
      </div>
    </div>

    <script>
      function setPaperSize(size, btnEl) {
        document.body.classList.remove('paper-80mm', 'paper-58mm', 'paper-a5');
        document.body.classList.add('paper-' + size);
        document.querySelectorAll('.toolbar .btn').forEach(function(b) {
          if (b.textContent.indexOf('Thermal') !== -1 || b.textContent.indexOf('Standar') !== -1) {
            b.classList.remove('btn-active');
          }
        });
        if (btnEl) btnEl.classList.add('btn-active');
      }

      document.addEventListener('DOMContentLoaded', function() {
        if (typeof JsBarcode !== 'undefined') {
          try {
            JsBarcode('#barcodeMemberStruk', <?= json_encode($borrower['member_code']) ?>, {
              format: 'CODE128',
              width: 1.5,
              height: 34,
              displayValue: false,
              margin: 2
            });
          } catch (e) {}
        }
        <?php if ($autoPrint): ?>
        setTimeout(function() { window.print(); }, 450);
        <?php endif; ?>
      });
    </script>
  <?php endif; ?>
</body>
</html>
