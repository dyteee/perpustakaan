<?php
session_start();
if (!isset($_SESSION['role'])) { header("Location: index.html"); return; }
include 'koneksi.php';
$id = intval($_GET['id'] ?? 0);
if (!$id) { echo "ID tidak ditemukan!"; return; }
$sql  = "SELECT *, COALESCE(stok,0) AS stok FROM buku WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$buku   = mysqli_fetch_assoc($result);
if (!$buku) { echo "Buku tidak ditemukan!"; return; }
$sessionKey = 'baca_' . $id;
if (!isset($_SESSION[$sessionKey])) {
    $_SESSION[$sessionKey] = true;
}
$bukuId = intval($buku['id']);
$judul  = htmlspecialchars($buku['judul']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?php echo $judul; ?> — Perpustakaan Digital</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root{--navy:#0a1f44;--navy2:#122859;--gold:#c9a84c;--gold-lt:#e8c97a;--cream:#f8f5ef;--white:#ffffff;--gray:#6b7280;--radius:14px}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{font-family:'DM Sans',sans-serif;background:var(--cream);color:#1a1a2e;min-height:100%}
.topbar{background:var(--navy);padding:14px 24px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 4px 20px rgba(0,0,0,.2)}
.topbar-brand{display:flex;align-items:center;gap:10px;color:white;font-size:14px;font-weight:600;font-family:'Playfair Display',serif}
.topbar-brand .dot{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-lt));display:flex;align-items:center;justify-content:center;font-size:16px}
.btn-back{padding:8px 18px;background:transparent;border:1.5px solid rgba(255,255,255,.25);border-radius:8px;color:rgba(255,255,255,.85);font-family:'DM Sans',sans-serif;font-size:12px;font-weight:600;cursor:pointer;transition:.2s}
.btn-back:hover{background:rgba(255,255,255,.1)}
.container{max-width:960px;margin:36px auto;padding:0 20px 60px}
.hero-card{background:linear-gradient(135deg,var(--navy) 0%,var(--navy2) 60%,#1a3a7a 100%);border-radius:20px;padding:36px;display:flex;gap:32px;align-items:flex-start;margin-bottom:24px;position:relative;overflow:hidden}
.hero-card::before{content:'';position:absolute;right:-40px;top:-40px;width:250px;height:250px;border-radius:50%;background:radial-gradient(circle,rgba(201,168,76,.15) 0%,transparent 70%)}
.cover-wrap{flex-shrink:0;width:160px}
.cover-wrap img{width:160px;height:220px;object-fit:cover;border-radius:12px;box-shadow:0 16px 40px rgba(0,0,0,.4);border:3px solid rgba(255,255,255,.15);pointer-events:none;-webkit-user-drag:none}
.cover-placeholder{width:160px;height:220px;border-radius:12px;background:linear-gradient(135deg,rgba(255,255,255,.1),rgba(255,255,255,.05));border:2px solid rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;font-size:64px}
.hero-info{flex:1;padding-top:8px}
.hero-badge{display:inline-block;padding:4px 14px;border-radius:20px;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;background:rgba(201,168,76,.2);border:1px solid rgba(201,168,76,.35);color:var(--gold-lt);margin-bottom:14px}
.hero-title{font-family:'Playfair Display',serif;font-size:26px;font-weight:700;color:white;line-height:1.3;margin-bottom:8px}
.hero-author{font-size:15px;color:rgba(255,255,255,.7);margin-bottom:18px}
.hero-stat{font-size:13px;color:rgba(255,255,255,.55);margin-bottom:4px}
.hero-stat strong{color:var(--gold-lt)}
.protect-badge{display:inline-flex;align-items:center;gap:6px;margin-top:14px;padding:6px 14px;background:rgba(201,168,76,.12);border:1px solid rgba(201,168,76,.25);border-radius:20px;font-size:11px;color:rgba(255,255,255,.6);font-weight:600}
.info-card{background:white;border-radius:var(--radius);padding:28px;box-shadow:0 4px 20px rgba(10,31,68,.08);border:1px solid rgba(10,31,68,.06);margin-bottom:20px}
.info-card h3{font-family:'Playfair Display',serif;font-size:16px;font-weight:700;color:var(--navy);margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid #f0ede6}
.info-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f8f5ef;font-size:14px}
.info-row:last-child{border-bottom:none}
.info-label{color:var(--gray);font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.7px}
.info-value{color:#1a1a2e;font-weight:500}

/* ── PDF VIEWER CUSTOM ── */
.viewer-card{background:white;border-radius:var(--radius);padding:24px;box-shadow:0 4px 20px rgba(10,31,68,.08);border:1px solid rgba(10,31,68,.06)}
.viewer-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px}
.viewer-header h3{font-family:'Playfair Display',serif;font-size:16px;font-weight:700;color:var(--navy)}
.viewer-notice{display:inline-flex;align-items:center;gap:6px;font-size:11px;color:var(--gray);background:#f8f5ef;padding:5px 12px;border-radius:20px;border:1px solid #e8e0d5}

/* Navigasi halaman */
.pdf-nav{display:flex;align-items:center;justify-content:center;gap:12px;margin-bottom:12px}
.pdf-nav button{padding:7px 18px;border:1.5px solid var(--navy);border-radius:8px;background:white;color:var(--navy);font-family:'DM Sans',sans-serif;font-size:13px;font-weight:600;cursor:pointer;transition:.2s}
.pdf-nav button:hover{background:var(--navy);color:white}
.pdf-nav button:disabled{opacity:.35;cursor:not-allowed}
.pdf-nav span{font-size:13px;color:var(--gray)}

/* Canvas wrapper — shield mencegah klik kanan & drag */
.pdf-outer{position:relative;border-radius:10px;overflow:hidden;background:#525659;min-height:400px;display:flex;align-items:center;justify-content:center}
.pdf-shield{position:absolute;inset:0;z-index:10;cursor:default}
.pdf-watermark{position:absolute;inset:0;z-index:5;display:flex;align-items:center;justify-content:center;pointer-events:none;overflow:hidden}
.pdf-watermark-text{font-size:32px;font-weight:700;color:rgba(0,0,0,0.08);transform:rotate(-35deg);white-space:nowrap;user-select:none;font-family:'DM Sans',sans-serif;letter-spacing:2px;text-align:center;line-height:1.4}
.pdf-canvas{display:block;max-width:100%;margin:0 auto;border-radius:4px}
.pdf-loading{color:rgba(255,255,255,.7);font-size:14px;padding:40px}

@media(max-width:640px){
  .hero-card{flex-direction:column;align-items:center;text-align:center;padding:24px}
  .cover-wrap img,.cover-placeholder{width:130px;height:180px}
  .hero-title{font-size:20px}
  .container{padding:0 14px 48px}
}
</style>
</head>
<body>
<div class="topbar">
  <div class="topbar-brand">
    <div class="dot">📚</div>
    Perpustakaan Digital SMKN 1 Ketapang
  </div>
  <button class="btn-back" onclick="history.back()">← Kembali</button>
</div>

<div class="container">
  <!-- HERO -->
  <div class="hero-card">
    <div class="cover-wrap">
      <?php $coverFile = trim($buku['cover'] ?? ''); ?>
      <?php if ($coverFile !== ''): ?>
        <img src="uploads/<?php echo htmlspecialchars($coverFile); ?>" alt="Cover" draggable="false" oncontextmenu="return false" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <div class="cover-placeholder" style="display:none">📖</div>
      <?php else: ?>
        <div class="cover-placeholder">📖</div>
      <?php endif; ?>
    </div>
    <div class="hero-info">
      <div class="hero-badge"><?php echo htmlspecialchars($buku['kategori'] ?: 'Umum'); ?></div>
      <h1 class="hero-title"><?php echo $judul; ?></h1>
      <div class="hero-author">oleh <?php echo htmlspecialchars($buku['penulis']); ?></div>
      <div class="hero-stat">Telah dibaca <strong><?php echo intval($buku['jumlah_baca']); ?> kali</strong></div>
      <div class="protect-badge">🔒 Dokumen Terlindungi — Hanya Baca</div>
    </div>
  </div>

  <!-- INFO -->
  <div class="info-card">
    <h3>Informasi Buku</h3>
    <div class="info-row"><span class="info-label">Judul</span><span class="info-value"><?php echo $judul; ?></span></div>
    <div class="info-row"><span class="info-label">Penulis</span><span class="info-value"><?php echo htmlspecialchars($buku['penulis']); ?></span></div>
    <div class="info-row"><span class="info-label">Kategori</span><span class="info-value"><?php echo htmlspecialchars($buku['kategori'] ?: 'Umum'); ?></span></div>
    <div class="info-row"><span class="info-label">Stok Tersedia</span><span class="info-value"><?php
      $stok = intval($buku['stok'] ?? 0);
      echo $stok > 0
        ? '<span style="color:#065f46;font-weight:700;background:#d1fae5;padding:3px 12px;border-radius:20px;font-size:13px">'.$stok.' buku</span>'
        : '<span style="color:#991b1b;font-weight:700;background:#fee2e2;padding:3px 12px;border-radius:20px;font-size:13px">Stok Habis</span>';
    ?></span></div>
    <div class="info-row"><span class="info-label">Total Dibaca</span><span class="info-value"><?php echo intval($buku['jumlah_baca']); ?> kali</span></div>
    <div class="info-row"><span class="info-label">Ditambahkan</span><span class="info-value"><?php echo $buku['created_at'] ? date('d F Y', strtotime($buku['created_at'])) : '—'; ?></span></div>
  </div>

  <!-- VIEWER PDF.js — render ke canvas, tidak ada toolbar/download -->
  <div class="viewer-card">
    <div class="viewer-header">
      <h3>Baca Buku</h3>
      <div class="viewer-notice">🔒 Download tidak diizinkan</div>
    </div>

    <!-- Navigasi halaman -->
    <div class="pdf-nav">
      <button id="btnPrev" onclick="halamanSebelum()" disabled>← Sebelum</button>
      <span id="infoHalaman">Memuat...</span>
      <button id="btnNext" onclick="halamanBerikut()" disabled>Berikut →</button>
    </div>

    <div class="pdf-outer">
      <!-- Shield transparan mencegah klik kanan & drag pada canvas -->
      <div class="pdf-shield"
           oncontextmenu="return false"
           ondragstart="return false"
           onselectstart="return false"></div>
      <div class="pdf-watermark">
        <div class="pdf-watermark-text">
          Dibaca oleh<br><?php echo htmlspecialchars($_SESSION['username'] ?? 'Siswa'); ?>
        </div>
      </div>
      <div class="pdf-loading" id="pdfLoading">⏳ Memuat buku...</div>
      <canvas class="pdf-canvas" id="pdfCanvas" style="display:none"></canvas>
    </div>

    <!-- Tombol Pinjam -->
    <div style="text-align:center; margin-top:24px;">
      <button id="btnPinjam" style="background:var(--gold); color:var(--navy); border:none; padding:12px 24px; font-weight:700; border-radius:8px; cursor:pointer; font-family:'DM Sans',sans-serif; font-size:14px; box-shadow:0 4px 12px rgba(201,168,76,.3);" onclick="ajukanPinjam()">Pinjam Buku Ini</button>
    </div>
  </div>
</div>

<!-- PDF.js dari CDN resmi Mozilla -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
// Konfigurasi PDF.js worker
pdfjsLib.GlobalWorkerOptions.workerSrc =
  'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

function ajukanPinjam() {
  if (!confirm('Anda yakin ingin meminjam buku ini?')) return;
  
  var btn = document.getElementById('btnPinjam');
  var oriText = btn.textContent;
  btn.textContent = 'Memproses...';
  btn.disabled = true;

  var fd = new FormData();
  fd.append('buku_id', <?php echo $bukuId; ?>);
  
  fetch('pinjam_buku.php', { method: 'POST', body: fd })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        alert(data.message);
        if (data.status === 'success') {
           btn.textContent = 'Menunggu Persetujuan';
        } else {
           btn.textContent = oriText;
           btn.disabled = false;
        }
    })
    .catch(function() {
        alert('Gagal terhubung ke server');
        btn.textContent = oriText;
        btn.disabled = false;
    });
}

var pdfDoc     = null;
var halamanKini = 1;
var totalHalaman = 0;
var canvas     = document.getElementById('pdfCanvas');
var ctx        = canvas.getContext('2d');
var loading    = document.getElementById('pdfLoading');
var btnPrev    = document.getElementById('btnPrev');
var btnNext    = document.getElementById('btnNext');
var infoHal    = document.getElementById('infoHalaman');

// Load PDF dari proxy — URL asli tidak pernah terekspos
pdfjsLib.getDocument('serve_pdf.php?id=<?php echo $bukuId; ?>').promise
  .then(function(doc) {
    pdfDoc = doc;
    totalHalaman = doc.numPages;
    loading.style.display = 'none';
    canvas.style.display  = 'block';
    renderHalaman(1);
  })
  .catch(function(err) {
    loading.textContent = '❌ Gagal memuat buku. Coba refresh halaman.';
    console.error(err);
  });

function renderHalaman(num) {
  infoHal.textContent = 'Halaman ' + num + ' / ' + totalHalaman;
  btnPrev.disabled = (num <= 1);
  btnNext.disabled = (num >= totalHalaman);

  pdfDoc.getPage(num).then(function(page) {
    // Sesuaikan lebar dengan container
    var containerW = canvas.parentElement.clientWidth - 32;
    var viewport   = page.getViewport({ scale: 1 });
    var scale      = containerW / viewport.width;
    var scaled     = page.getViewport({ scale: scale });

    canvas.width  = scaled.width;
    canvas.height = scaled.height;

    page.render({ canvasContext: ctx, viewport: scaled });
  });
}

function halamanSebelum() {
  if (halamanKini > 1) { halamanKini--; renderHalaman(halamanKini); }
}

function halamanBerikut() {
  if (halamanKini < totalHalaman) { halamanKini++; renderHalaman(halamanKini); }
}

/* ── Blokir klik kanan, Ctrl+S, Ctrl+P, F12 ── */
document.addEventListener('contextmenu', function(e){ e.preventDefault(); });
document.addEventListener('keydown', function(e) {
  if (e.ctrlKey && ['s','S','p','P','u','U'].indexOf(e.key) !== -1) { e.preventDefault(); return false; }
  if (e.key === 'F12') { e.preventDefault(); return false; }
});
document.addEventListener('dragstart', function(e){ e.preventDefault(); });

/* ── Sembunyikan saat print ── */
(function(){
  var s = document.createElement('style');
  s.innerHTML = '@media print { body { display:none !important; } }';
  document.head.appendChild(s);
})();
</script>
</body>
</html>