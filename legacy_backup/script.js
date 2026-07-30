/* ============================================================
   GLOBALS
   ============================================================ */
var chartInstance = null;
var buku = [];
var riwayatBaca = [];
var daftarAnggota = [];
var logKunjungan = [];
var halamanBukuSekarang = 1;
var bukuPerHalaman = 12;
var aktifKategoriGuru  = "Semua";
var aktifKategoriSiswa = "Semua";
var aktifKategoriSemuaSiswa = "Semua";
var aktifAdminSubpage  = "dashboard";

/* ============================================================
   UTILS
   ============================================================ */
function esc(str) {
  if (!str) return "";
  return String(str).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;");
}

function tanggalSekarang() {
  return new Date().toLocaleDateString('id-ID', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
}

/* ============================================================
   SIDEBAR ADMIN NAV
   ============================================================ */
function adminNav(page) {
  // Sembunyikan semua sub-pages
  document.querySelectorAll('.admin-subpage').forEach(function(el) {
    el.classList.remove('aktif');
  });

  // Tampilkan sub-page yang dipilih
  var target = document.getElementById('sp-' + page);
  if (target) target.classList.add('aktif');

  // Update sidebar active state
  document.querySelectorAll('.sb-item').forEach(function(el) {
    el.classList.remove('active');
  });
  var sbEl = document.getElementById('sb-' + page);
  if (sbEl) sbEl.classList.add('active');

  // Update topbar title
  var titles = {
    'dashboard': 'Dashboard',
    'buku': 'Koleksi Buku',
    'tambah-buku': 'Tambah Buku',
    'tambah-anggota': 'Tambah Anggota',
    'statistik': 'Statistik & Grafik',
    'riwayat': 'Riwayat Bacaan',
    'peminjaman': 'Data Peminjaman',
    'tentang': 'Tentang'
  };
  var topEl = document.getElementById('adminTopbarTitle');
  if (topEl) topEl.textContent = titles[page] || page;

  aktifAdminSubpage = page;

  // Render chart jika statistik
  if (page === 'statistik') {
    setTimeout(updateChart, 100);
  }

  // Load peminjaman jika halaman peminjaman
  if (page === 'peminjaman') {
    muatDataPeminjaman();
  }

  // Mobile: tutup sidebar
  closeSidebar();

  // Scroll ke atas
  window.scrollTo(0, 0);
  document.documentElement.scrollTop = 0;
  document.body.scrollTop = 0;
}

/* ============================================================
   SIDEBAR TOGGLE (MOBILE)
   ============================================================ */
function toggleSidebar() {
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sbOverlay');
  sidebar.classList.toggle('open');
  overlay.classList.toggle('show');
}

function closeSidebar() {
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sbOverlay');
  sidebar.classList.remove('open');
  overlay.classList.remove('show');
}

/* ============================================================
   MODAL
   ============================================================ */
var modalCallback = null;

function showModal(icon, title, body, onConfirm) {
  document.getElementById('modalIcon').textContent = icon;
  document.getElementById('modalTitle').textContent = title;
  document.getElementById('modalBody').textContent = body;
  modalCallback = onConfirm;
  document.getElementById('modalOverlay').classList.add('show');
}

function closeModal() {
  document.getElementById('modalOverlay').classList.remove('show');
  modalCallback = null;
}

function confirmModal() {
  var cb = modalCallback;
  modalCallback = null;
  document.getElementById('modalOverlay').classList.remove('show');
  if (typeof cb === 'function') cb();
}

/* ============================================================
   LOGIN
   ============================================================ */
function login() {
  var e = document.getElementById("email").value.trim();
  var p = document.getElementById("password").value.trim();
  var r = document.getElementById("role").value;
  var err = document.getElementById("loginError");
  var btn = document.getElementById("btnLogin");

  err.classList.remove("show");
  if (!e || !p || !r) { err.textContent = "Harap isi semua field!"; err.classList.add("show"); return; }

  btn.innerHTML = '<span class="spinner"></span> Memverifikasi…';
  btn.disabled = true;

  var fd = new FormData();
  fd.append("email", e); fd.append("password", p); fd.append("role", r);

  fetch("login.php", {method:"POST", body:fd})
    .then(function(res){ return res.json(); })
    .then(function(data) {
      btn.textContent = "Masuk ke Sistem";
      btn.disabled = false;
      if (data.status === "success") {
        localStorage.setItem("login", data.role);
        localStorage.setItem("userLogin", data.username);
        localStorage.setItem("jurusan", data.jurusan || "");
        localStorage.setItem("kelas", data.kelas || "");
        localStorage.setItem("fotoProfil", data.foto_profil || "");
        // Catat kunjungan hari ini ke server
        
        tampil(data.role);
      } else {
        err.textContent = data.message || "Login gagal!";
        err.classList.add("show");
      }
    })
    .catch(function() {
      btn.textContent = "Masuk ke Sistem";
      btn.disabled = false;
      err.textContent = "Tidak dapat terhubung ke server. Pastikan XAMPP aktif.";
      err.classList.add("show");
    });
}

function handleGoogleResponse(response) {
  var fd = new FormData();
  fd.append("credential", response.credential);
  
  fetch("google_login.php", {method:"POST", body:fd})
    .then(function(res){ return res.json(); })
    .then(function(data) {
      if (data.status === "success") {
        localStorage.setItem("login", data.role);
        localStorage.setItem("userLogin", data.username);
        localStorage.setItem("jurusan", data.jurusan || "");
        localStorage.setItem("kelas", data.kelas || "");
        localStorage.setItem("fotoProfil", data.foto_profil || "");
        
        tampil(data.role);
      } else if (data.status === "error_not_registered") {
        var msgHtml = '<div style="font-size:14px; color:var(--navy); margin-bottom: 20px;">' +
                      'Email Anda belum terdaftar. Silakan daftar terlebih dahulu di perpustakaan atau hubungi Admin.' +
                      '</div>' +
                      '<a href="https://wa.me/6289696379493" target="_blank" onclick="closeModal()" style="display:inline-flex; align-items:center; gap:8px; background:#25D366; color:#fff; padding:12px 24px; border-radius:12px; text-decoration:none; font-weight:600; font-size:15px; box-shadow:0 4px 12px rgba(37,211,102,0.3); transition:transform 0.2s;">' +
                      '<svg width="22" height="22" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>' +
                      'Chat WhatsApp Admin' +
                      '</a>';
        
        document.getElementById('modalIcon').textContent = 'ℹ️';
        document.getElementById('modalTitle').textContent = 'Akun Belum Terdaftar';
        document.getElementById('modalBody').innerHTML = msgHtml;
        
        // Hide modal actions (the default "Ya, Lanjutkan" buttons)
        var actions = document.querySelector('.modal-actions');
        if(actions) actions.style.display = 'none';
        
        modalCallback = function(){};
        document.getElementById('modalOverlay').classList.add('show');
        
        // Restore actions display when modal closes so it doesn't break other modals
        var oldClose = closeModal;
        window.closeModal = function() {
          if(actions) actions.style.display = '';
          oldClose();
          window.closeModal = oldClose; // restore
        };
      } else {
        var err = document.getElementById("loginError");
        err.textContent = data.message || "Login Google gagal!";
        err.classList.add("show");
      }
    })
    .catch(function() {
      var err = document.getElementById("loginError");
      err.textContent = "Tidak dapat terhubung ke server.";
      err.classList.add("show");
    });
}

function konfirmasiLogout() {
  showModal('Keluar', 'Keluar dari Sistem', 'Apakah Anda yakin ingin logout dari sistem?', function() {
    localStorage.removeItem("login");
    localStorage.removeItem("userLogin");
    localStorage.removeItem("jurusan");
    localStorage.removeItem("kelas");
    localStorage.removeItem("fotoProfil");
    try { fetch("logout.php", {method:"POST"}); } catch(e) {}
    setTimeout(function() { window.location.href = window.location.pathname; }, 100);
  });
}

function tampil(r) {
  // Sembunyikan semua
  var loginEl = document.getElementById("loginPage");
  if (loginEl) { loginEl.classList.remove("aktif"); loginEl.style.display = "none"; }

  var navEl = document.getElementById("navbar");
  if (navEl) { navEl.classList.remove("aktif"); navEl.style.display = ""; }

  var adminLayout = document.getElementById("adminLayout");
  if (adminLayout) adminLayout.classList.remove("aktif");

  ["guruPage","siswaPage","aboutPage"].forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove("aktif");
  });

  var nama = localStorage.getItem("userLogin") || "";

  if (r === "admin") {
    // Tampilkan admin layout dengan sidebar
    if (adminLayout) adminLayout.classList.add("aktif");
    setEl("sapaAdmin", nama);
    setEl("profilNamaAdmin", nama);
    setEl("sbNamaAdmin", nama);
    setEl("tanggalAdmin", tanggalSekarang());
    setEl("tanggalAdminTopbar", tanggalSekarang());
    adminNav('dashboard');
    // Mulai sistem notifikasi peminjaman
    mulaiPollingNotif();
    muatAnggota();
    muatKunjungan();
  } else {
    // Guru & Siswa pakai navbar biasa
    if (navEl) { navEl.classList.add("aktif"); navEl.style.display = ""; }
    document.getElementById("namaUserLogin").textContent = nama;

    var page = document.getElementById(r + "Page");
    if (page) { page.classList.add("aktif"); page.style.display = ""; }

    if (r === "guru") {
      setEl("sapaGuru", nama);
      setEl("profilNamaGuru", nama);
      setEl("tanggalGuru", tanggalSekarang());
    } else if (r === "siswa") {
      setEl("sapaSiswa", nama);
      setEl("profilNamaSiswa", nama);
      setEl("tanggalSiswa", tanggalSekarang());
    }
  }

  setFotoProfilUI(r);

  muatDataBuku();
  muatRiwayat();
  // Jika guru atau siswa, muat data peminjaman mereka
  if (r === 'guru' || r === 'siswa') {
    muatPeminjamanUser(r);
  }

  // Check in kunjungan jika role siswa atau guru
  if (r === 'siswa' || r === 'guru') {
    fetch('cek_kunjungan.php')
      .then(function(res){ return res.json(); })
      .then(function(d){
        if (d.status === 'success' && !d.checked_in) {
          document.getElementById('modalCheckIn').classList.add('show');
        }
      })
      .catch(function(){});
  }
}

function muatRiwayat() {
  fetch('get_riwayat.php')
    .then(function(res){ return res.json(); })
    .then(function(data) {
      if(Array.isArray(data)) riwayatBaca = data;
      renderRiwayat();
      renderStats();
    })
    .catch(function(){});
}

function muatAnggota() {
  fetch('get_users.php')
    .then(function(res){ return res.json(); })
    .then(function(data) {
      if(Array.isArray(data)) daftarAnggota = data;
      renderTabelAnggota();
    })
    .catch(function(){});
}

function muatKunjungan() {
  fetch('get_kunjungan.php')
    .then(function(res){ return res.json(); })
    .then(function(data) {
      if(Array.isArray(data)) logKunjungan = data;
      renderTabelKunjungan();
    })
    .catch(function(){});
}

function setEl(id, val) {
  var el = document.getElementById(id);
  if (el) el.textContent = val;
}

function setFotoProfilUI(r) {
  var foto = localStorage.getItem("fotoProfil");
  var path = foto ? "uploads/" + foto : "";
  
  if (r === "admin") {
    var defAdmin = "data:image/svg+xml;charset=UTF-8,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 24 24%27 fill=%27none%27 stroke=%27%23ffffff%27 stroke-width=%272%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27 style=%27background:%23122859%27%3E%3Cpath d=%27M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2%27/%3E%3Ccircle cx=%2712%27 cy=%277%27 r=%274%27/%3E%3C/svg%3E";
    var av1 = document.getElementById("avatarAdmin");
    var av2 = document.getElementById("sbAvatarAdmin");
    if (av1) av1.src = foto ? path : defAdmin;
    if (av2) av2.src = foto ? path : defAdmin;
  } else if (r === "guru") {
    var avG = document.getElementById("avatarGuru");
    if (avG) {
      if (foto) {
        avG.innerHTML = '<img src="' + path + '" style="width:100%;height:100%;object-fit:cover">';
      } else {
        avG.innerHTML = 'G';
      }
    }
  } else if (r === "siswa") {
    var avS = document.getElementById("avatarSiswa");
    if (avS) {
      if (foto) {
        avS.innerHTML = '<img src="' + path + '" style="width:100%;height:100%;object-fit:cover">';
      } else {
        avS.innerHTML = 'S';
      }
    }
  }
}

function bukaModalFoto() {
  document.getElementById("uprofFile").value = "";
  document.getElementById("uprofPreview").innerHTML = "";
  document.getElementById("uprofNotif").innerHTML = "";
  document.getElementById("modalUpdateProfil").classList.add("show");
}

function simpanFotoProfil() {
  var file = document.getElementById('uprofFile');
  var notif = document.getElementById('uprofNotif');
  if (!file.files || !file.files.length) { 
    notif.innerHTML = '<div class="notif notif-warning">Pilih file gambar dulu!</div>'; 
    return; 
  }
  var btn = document.getElementById('btnSimpanProfil');
  btn.disabled = true; btn.textContent = 'Menyimpan...';
  
  var fd = new FormData();
  fd.append('foto_profil', file.files[0]);
  
  fetch('upload_profil.php', {method:'POST', body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
      btn.disabled = false; btn.textContent = 'Simpan Foto';
      notif.innerHTML = '<div class="notif notif-'+(d.status==='success'?'success':'danger')+'">'+d.message+'</div>';
      if (d.status==='success') {
        localStorage.setItem("fotoProfil", d.foto);
        setFotoProfilUI(localStorage.getItem("login"));
        setTimeout(function(){ document.getElementById("modalUpdateProfil").classList.remove("show"); }, 1500);
      }
    })
    .catch(function(){ 
      btn.disabled=false; btn.textContent='Simpan Foto'; 
      notif.innerHTML='<div class="notif notif-danger">Gagal terhubung.</div>'; 
    });
}

function kembaliDashboard() {
  var r = localStorage.getItem("login");
  document.getElementById("aboutPage").classList.remove("aktif");
  if (r === "admin") {
    var adminLayout = document.getElementById("adminLayout");
    if (adminLayout) adminLayout.classList.add("aktif");
  } else {
    var pg = document.getElementById(r + "Page");
    if (pg) pg.classList.add("aktif");
  }
}

function bukaAbout() {
  ["adminPage","guruPage","siswaPage"].forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove("aktif");
  });
  document.getElementById("aboutPage").classList.add("aktif");
}

/* ============================================================
   REGISTER
   ============================================================ */
function toggleJurusanField() {
  var role = document.getElementById("regRole").value;
  var fieldJurusan = document.getElementById("fieldJurusan");
  var fieldKelas   = document.getElementById("fieldKelas");
  var selJurusan   = document.getElementById("regJurusan");
  var fieldKelasNote = document.getElementById("fieldKelasNote");
  if (role === 'siswa') {
    fieldJurusan.style.display = '';
    fieldKelas.style.display   = '';
    if (fieldKelasNote) fieldKelasNote.textContent = 'Masukkan kelas siswa (misal: X AK 1)';
    // Reset opsi agar sesuai siswa
   
    selJurusan.innerHTML =
      '<option value="">— Pilih Jurusan —</option>' +
      '<option value="AK">AK (Akutansi)</option>' +
      '<option value="MP">MP (Manejemen Perkantoran)</option>' +
      '<option value="BD">BD (Bisnis Digital)</option>' +
      '<option value="ULW">ULW (Usaha Layanan Wisata)</option>' +
      '<option value="TKJ">TKJ (Teknik Komputer dan Jaringan)</option>' +
      '<option value="PH">PH (Perhotelan)</option>' +
      '<option value="LPB">LPB (Layanan Perbankan)</option>' +
      '<option value="DKV">DKV (Desain Komunikasi Visual)</option>'+
      '<option value="AKC">AKC (Asisten Keperawatan Cargiver)</option>'+
      '<option value="KL">KL (Kuliner)</option>'+
      '<option value="FKK">FKK (Farmasi Klinis dam Komunitas)</option>';



  } else if (role === 'guru') {
    fieldJurusan.style.display = '';
    fieldKelas.style.display   = 'none';
    selJurusan.innerHTML =
      '<option value="">— Pilih Bidang —</option>' +
      '<option value="Kepala Sekolah">Kepala Sekolah</option>' +
      '<option value="Wakil Kepala Sekolah">Wakil Kepala Sekolah</option>' +
      '<option value="Kepala Tata Usaha">Kepala Tata Usaha</option>' +
      '<option value="Staff Tata Usaha">Staff Tata Usaha</option>' +
      '<option value="Ketua Jurusan">Ketua Jurusan</option>' +
      '<option value="Guru Mata Pelajaran">Guru Mata Pelajaran </option>' +
      '<option value="Guru BK">Guru BK</option>' +
      '<option value="Pustakawan">Pustakawan</option>';
  } else {
    fieldJurusan.style.display = 'none';
    fieldKelas.style.display   = 'none';
    selJurusan.value = '';
  }
}


function register() {
  var role    = document.getElementById("regRole").value;
  var user    = document.getElementById("regUser").value.trim();
  var email   = document.getElementById("regEmail").value.trim();
  var pass    = document.getElementById("regPass").value.trim();
  var jurusan = document.getElementById("regJurusan") ? document.getElementById("regJurusan").value.trim() : '';
  var kelas   = document.getElementById("regKelas") ? document.getElementById("regKelas").value.trim() : '';
  if (!role || !user || !email || !pass) { tampilNotif("Harap isi semua field akun!", "warning"); return; }
  if ((role === 'siswa' || role === 'guru') && !jurusan) {
    tampilNotif("Harap pilih jurusan/bidang!", "warning"); return;
  }
  if (role === 'siswa' && !kelas) {
    tampilNotif("Harap isi kelas siswa!", "warning"); return;
  }
  var fd = new FormData();
  fd.append("role", role); fd.append("username", user); fd.append("email", email); fd.append("password", pass);
  fd.append("jurusan", jurusan);
  if (kelas) fd.append("kelas", kelas);
  fetch("register.php", {method:"POST", body:fd})
    .then(function(res){ return res.json(); })
    .then(function(data) {
      tampilNotif(data.message, data.status === "success" ? "success" : "danger");
      if (data.status === "success") resetFormAnggota();
    })
    .catch(function(){ tampilNotif("Tidak dapat terhubung ke server.", "danger"); });
}

function resetFormAnggota() {
  document.getElementById("regUser").value    = "";
  document.getElementById("regPass").value    = "";
  document.getElementById("regRole").value    = "";
  if (document.getElementById("regJurusan")) document.getElementById("regJurusan").value = "";
  if (document.getElementById("regKelas"))   document.getElementById("regKelas").value   = "";
  var fieldJurusan = document.getElementById("fieldJurusan");
  if (fieldJurusan) fieldJurusan.style.display = 'none';
  var fieldKelas = document.getElementById("fieldKelas");
  if (fieldKelas) fieldKelas.style.display = 'none';
}

function resetPassword() {
  var email = document.getElementById("resetEmail").value.trim();
  var pass = document.getElementById("resetPass").value.trim();
  var notifEl = document.getElementById("notifReset");
  if (!email || !pass) {
    if (notifEl) notifEl.innerHTML = '<div class="notif notif-warning">Harap isi email dan password baru!</div>';
    return;
  }
  var fd = new FormData();
  fd.append("email", email);
  fd.append("new_password", pass);
  fetch("reset_password.php", {method:"POST", body:fd})
    .then(function(res){ return res.json(); })
    .then(function(data) {
      var tipe = data.status === "success" ? "notif-success" : "notif-danger";
      if (notifEl) notifEl.innerHTML = '<div class="notif ' + tipe + '">' + esc(data.message) + '</div>';
      if (data.status === "success") resetFormReset();
      setTimeout(function(){ if (notifEl) notifEl.innerHTML = ""; }, 4000);
    })
    .catch(function(){
      if (notifEl) notifEl.innerHTML = '<div class="notif notif-danger">Tidak dapat terhubung ke server.</div>';
    });
}

function resetFormReset() {
  document.getElementById("resetUser").value = "";
  document.getElementById("resetPass").value = "";
}

/* ============================================================
   COVER PREVIEW
   ============================================================ */
document.addEventListener("DOMContentLoaded", function() {
  var cf = document.getElementById("coverFile");
  if (cf) {
    cf.addEventListener("change", function() {
      var prev = document.getElementById("previewCover");
      if (cf.files && cf.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
          prev.innerHTML = '<img src="'+e.target.result+'" style="height:100px;border-radius:9px;margin-top:4px;border:2px solid #dde3ee">';
        };
        reader.readAsDataURL(cf.files[0]);
      } else { prev.innerHTML = ""; }
    });
  }
});

/* ============================================================
   TAMBAH BUKU
   ============================================================ */
function tambahBuku() {
  var judul   = document.getElementById("judul").value.trim();
  var penulis = document.getElementById("penulis").value.trim();
  var kat     = document.getElementById("kategori").value;
  var pdfInput   = document.getElementById("pdfFile");
  var coverInput = document.getElementById("coverFile");

  if (!judul || !penulis) { tampilNotif("Judul dan penulis harus diisi!", "warning"); return; }
  if (!pdfInput.files.length) { tampilNotif("Pilih file PDF terlebih dahulu!", "warning"); return; }

  var fd = new FormData();
  fd.append("judul", judul); fd.append("penulis", penulis); fd.append("kategori", kat);
  var stok = parseInt((document.getElementById("stokBuku")||{}).value) || 1;
  fd.append("stok", stok);
  fd.append("pdfFile", pdfInput.files[0]);
  if (coverInput.files.length) fd.append("coverFile", coverInput.files[0]);

  document.getElementById("uploadProgress").style.display = "block";

  fetch("upload.php", {method:"POST", body:fd})
    .then(function(res){ return res.json(); })
    .then(function(data) {
      document.getElementById("uploadProgress").style.display = "none";
      tampilNotif(data.message, data.status === "success" ? "success" : "danger");
      if (data.status === "success") {
        document.getElementById("judul").value = "";
        document.getElementById("penulis").value = "";
        document.getElementById("pdfFile").value = "";
        document.getElementById("coverFile").value = "";
        document.getElementById("previewCover").innerHTML = "";
        if (document.getElementById("stokBuku")) document.getElementById("stokBuku").value = "1";
        muatDataBuku();
      }
    })
    .catch(function() {
      document.getElementById("uploadProgress").style.display = "none";
      tampilNotif("Gagal terhubung ke server.", "danger");
    });
}

/* ============================================================
   KELOLA STOK (Admin)
   ============================================================ */
function bukaModalStok(bukuId, stokSaatIni, judul) {
  document.getElementById('stokBukuId').value   = bukuId;
  document.getElementById('stokSaatIni').textContent = stokSaatIni;
  document.getElementById('stokModalJudul').textContent = judul;
  document.getElementById('stokJumlah').value   = 1;
  document.getElementById('stokMode').value     = 'tambah';
  document.getElementById('stokJumlahLabel').textContent = 'Jumlah Tambahan';
  document.getElementById('modalStok').classList.add('show');
}

function tutupModalStok() {
  document.getElementById('modalStok').classList.remove('show');
}

document.addEventListener('DOMContentLoaded', function() {
  var modeEl = document.getElementById('stokMode');
  if (modeEl) {
    modeEl.addEventListener('change', function() {
      var lbl = document.getElementById('stokJumlahLabel');
      lbl.textContent = this.value === 'set' ? 'Set Stok Menjadi' : 'Jumlah Tambahan';
    });
  }
  var overlay = document.getElementById('modalStok');
  if (overlay) {
    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) tutupModalStok();
    });
  }
});

function simpanStok() {
  var id     = document.getElementById('stokBukuId').value;
  var jumlah = parseInt(document.getElementById('stokJumlah').value);
  var mode   = document.getElementById('stokMode').value;
  if (isNaN(jumlah) || jumlah < 0) { tampilNotif('Jumlah tidak valid!', 'warning'); return; }
  if (mode === 'tambah' && jumlah === 0) { tampilNotif('Jumlah tambahan harus lebih dari 0!', 'warning'); return; }
  var fd = new FormData();
  fd.append('buku_id', id);
  fd.append('jumlah', jumlah);
  fd.append('mode', mode);
  fetch('tambah_stok.php', {method:'POST', body:fd})
    .then(function(res){ return res.json(); })
    .then(function(data) {
      tampilNotif(data.message, data.status === 'success' ? 'success' : 'danger');
      if (data.status === 'success') {
        tutupModalStok();
        muatDataBuku();
      }
    })
    .catch(function(){ tampilNotif('Gagal terhubung ke server.', 'danger'); });
}

/* ============================================================
   HAPUS BUKU
   ============================================================ */
function hapusBukuDatabase(id) {
  var judulBuku = "buku ini";
  for (var i=0; i<buku.length; i++) { if (buku[i].id == id) { judulBuku = buku[i].judul; break; } }
  showModal('Hapus', 'Hapus Buku', 'Yakin ingin menghapus "'+judulBuku+'"? File PDF dan cover juga akan dihapus permanen.', function() {
    var fd = new FormData(); fd.append("id", id);
    fetch("hapus_buku.php", {method:"POST", body:fd})
      .then(function(res){ return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === "success" ? "success" : "danger");
        if (data.status === "success") muatDataBuku();
      })
      .catch(function(){ tampilNotif("Gagal terhubung ke server.", "danger"); });
  });
}

/* ============================================================
   BACA BUKU
   ============================================================ */
function bacaBuku(namaFile, idBuku) {
  // Catat riwayat ke server
  var fd = new FormData();
  fd.append("id", idBuku);
  fetch("tambah_baca.php", {method: "POST", body: fd})
    .then(function() {
      window.location.href = 'detail.php?id=' + parseInt(idBuku, 10);
    })
    .catch(function() {
      window.location.href = 'detail.php?id=' + parseInt(idBuku, 10);
    });


}

function hapusRiwayat() {
  showModal('Hapus', 'Hapus Semua Riwayat', 'Apakah Anda yakin ingin menghapus seluruh riwayat bacaan? Tindakan ini tidak dapat dibatalkan.', function() {
    fetch("hapus_riwayat.php", { method: "POST" })
      .then(function(res) { return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === "success" ? "success" : "danger");
        if (data.status === "success") {
          muatRiwayat();
        }
      })
      .catch(function() { tampilNotif("Gagal terhubung ke server.", "danger"); });
  });
}

function hapusRiwayatItem(id) {
  showModal('Hapus', 'Hapus Riwayat', 'Yakin ingin menghapus item riwayat ini?', function() {
    var fd = new FormData();
    fd.append('id', id);
    fetch("hapus_riwayat_item.php", { method: "POST", body: fd })
      .then(function(res) { return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === "success" ? "success" : "danger");
        if (data.status === "success") {
          muatRiwayat();
        }
      })
      .catch(function() { tampilNotif("Gagal terhubung ke server.", "danger"); });
  });
}

/* ============================================================
   NOTIF
   ============================================================ */
function tampilNotif(pesan, tipe) {
  var el = document.getElementById("notifArea");
  if (!el) return;
  el.innerHTML = '<div class="notif notif-'+tipe+'">'+esc(pesan)+'</div>';
  setTimeout(function(){ el.innerHTML = ""; }, 4000);
}

/* ============================================================
   DATA
   ============================================================ */
function muatDataBuku() {
  fetch("get_buku.php")
    .then(function(res){ return res.json(); })
    .then(function(data) {
      if (Array.isArray(data)) {
        buku = data;
        render();
      } else if (data && data.message === "Unauthorized") {
        // Session PHP expired — paksa login ulang
        localStorage.removeItem("login");
        localStorage.removeItem("userLogin");
        tampilNotif("Sesi Anda telah berakhir. Silakan login kembali.", "warning");
        setTimeout(function() {
          window.location.href = window.location.pathname;
        }, 2000);
      } else {
        tampilNotif("Gagal memuat data buku: " + (data.message || "Unknown error"), "danger");
      }
    })
    .catch(function(err){
      console.error("Gagal mengambil data:", err);
      tampilNotif("Tidak dapat terhubung ke server. Pastikan XAMPP aktif.", "danger");
    });
}

function render() {
  renderStats();
  renderAdmin();
  renderBukuList("listBukuGuru", aktifKategoriGuru, document.getElementById("searchGuru") ? document.getElementById("searchGuru").value : "");
  renderBukuList("listBukuSiswa", aktifKategoriSiswa, document.getElementById("searchSiswa") ? document.getElementById("searchSiswa").value : "");
  renderRiwayat();
  renderFilterKategori();
  renderSiswaExtra();
  if (aktifAdminSubpage === 'statistik') updateChart();
}

function renderStats() {
  var user = localStorage.getItem("userLogin") || "";
  var jd = riwayatBaca.filter(function(h){ return h.user === user; }).length;
  var totalBaca = buku.reduce(function(a,b){ return a + (parseInt(b.jumlah_baca)||0); }, 0);
  setEl("totalBukuGuru", buku.length);
  setEl("totalBukuSiswa", buku.length);
  setEl("totalBukuAdmin", buku.length);
  setEl("bukuDibacaGuru", jd);
  setEl("bukuDibacaSiswa", jd);
  setEl("totalBacaAdmin", totalBaca);
  setEl("totalRiwayat", riwayatBaca.length);
}

function renderAdmin() {
  var tabel = document.getElementById("tabelBuku");
  var stat  = document.getElementById("statistik");
  if (!tabel) return;

  var kw = (document.getElementById("searchAdmin") ? document.getElementById("searchAdmin").value : "").toLowerCase().trim();
  var filtered = kw === "" ? buku : buku.filter(function(b){
    return b.judul.toLowerCase().indexOf(kw) !== -1 || b.penulis.toLowerCase().indexOf(kw) !== -1;
  });

  tabel.innerHTML = "";
  if (stat) stat.innerHTML = "";

  if (filtered.length === 0) {
    tabel.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:32px;color:var(--gray)">Tidak ada buku ditemukan.</td></tr>';
    return;
  }

  filtered.forEach(function(b, i) {
    var tgl = b.created_at ? b.created_at.split(" ")[0] : "—";
    // FIX: pastikan jumlah_baca integer
    var jBaca = parseInt(b.jumlah_baca) || 0;
    var stok  = parseInt(b.stok) || 0;
    var stokPill = stok > 0
      ? "<span class='pill' style='background:#d1fae5;color:#065f46'>" + stok + " buku</span>"
      : "<span class='pill' style='background:#fee2e2;color:#991b1b'>Habis</span>";
    if (stat) stat.innerHTML += '<li style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--gray-lt);font-size:13px"><span>'+esc(b.judul)+'</span><span class="pill pill-gold">'+jBaca+'x</span></li>';
    tabel.innerHTML +=
      "<tr>"+
        "<td style='color:var(--gray);font-size:12px'>"+(i+1)+"</td>"+
        "<td><strong>"+esc(b.judul)+"</strong></td>"+
        "<td style='color:var(--gray)'>"+esc(b.penulis)+"</td>"+
        "<td><span class='pill pill-navy'>"+esc(b.kategori||"Umum")+"</span></td>"+
        "<td>"+stokPill+"</td>"+
        "<td><span class='pill pill-gold'>"+jBaca+"×</span></td>"+
        "<td style='color:var(--gray);font-size:12px'>"+tgl+"</td>"+
        "<td class='no-print' style='display:flex;gap:6px;flex-wrap:nowrap'>"+
          "<button class='btn btn-primary btn-xs' onclick=\"bacaBuku('"+esc(b.file_pdf)+"',"+b.id+")\">Baca</button>"+
          "<button class='btn btn-gold btn-xs' onclick=\"bukaModalStok("+b.id+","+stok+",\\'"+esc(b.judul)+"\\')\" title='Kelola Stok'> Stok</button>"+
          "<button class='btn btn-danger btn-xs' onclick=\"hapusBukuDatabase("+b.id+")\">Hapus</button>"+
        "</td>"+
      "</tr>";
  });
}

function renderBukuList(containerId, kategori, keyword) {
  var container = document.getElementById(containerId);
  if (!container) return;
  kategori = kategori || "Semua";
  keyword  = (keyword || "").toLowerCase().trim();

  var filtered = buku.filter(function(b) {
    var matchK = (kategori === "Semua") || (b.kategori || "Umum") === kategori;
    var matchS = keyword === "" || b.judul.toLowerCase().indexOf(keyword) !== -1 || b.penulis.toLowerCase().indexOf(keyword) !== -1;
    return matchK && matchS;
  });

  container.innerHTML = "";
  if (filtered.length === 0) {
    container.innerHTML = '<div class="empty-state"><p>Tidak ada buku ditemukan.</p></div>';
    return;
  }

  // Paginasi Frontend (UI Lazy Loading)
  var totalData = filtered.length;
  var maxItems = halamanBukuSekarang * bukuPerHalaman;
  if (containerId === "listBukuSiswa") {
    maxItems = 4;
  }
  var paginated = filtered.slice(0, maxItems);

  paginated.forEach(function(b) {
    var hasCover = b.cover && b.cover.trim() !== '';
    var coverHtml = hasCover
      ? '<img src="uploads/'+esc(b.cover.trim())+'" style="width:100%;height:100%;object-fit:cover" onerror="this.style.display=\'none\'">'
      : '';
    var jumlahBaca = parseInt(b.jumlah_baca) || 0;
    var stok = parseInt(b.stok) || 0;
    var stokBadge = stok > 0
      ? '<span style="font-size:11px;font-weight:700;color:#065f46;background:#d1fae5;padding:2px 9px;border-radius:20px">Stok: '+stok+'</span>'
      : '<span style="font-size:11px;font-weight:700;color:#991b1b;background:#fee2e2;padding:2px 9px;border-radius:20px">Stok Habis</span>';
    var btnPinjam = stok > 0
      ? '<button class="btn btn-sm" style="background:linear-gradient(135deg,#1d6fa4,#2889c8);color:#fff;border:none;font-weight:700" onclick="pinjamBuku('+b.id+',\''+esc(b.judul)+'\')">Pinjam</button>'
      : '<button class="btn btn-sm" style="background:#d1d5db;color:#6b7280;border:none;cursor:not-allowed;font-weight:700" disabled title="Stok habis">Habis</button>';
    var isFav = favoritIds.indexOf(b.id) !== -1;
    container.innerHTML +=
      '<div class="book-card">'+
        '<div class="book-cover">'+coverHtml+
          '<button class="btn-fav-topright '+(isFav?'active':'')+'" data-buku-id="'+b.id+'" onclick="toggleFavorit('+b.id+',\''+esc(b.judul)+'\')" title="'+(isFav?'Hapus favorit':'Tambah favorit')+'">'+(isFav ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>' : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>')+'</button>'+
          '<div class="book-overlay-actions">'+
            '<button class="btn btn-primary btn-sm" style="font-weight:700" onclick="window.location.href=\'detail.php?id='+b.id+'\'">Detail</button>'+
            '<button class="btn btn-gold btn-sm" style="font-weight:700" onclick="bacaBuku(\''+esc(b.file_pdf)+'\','+b.id+')">Baca</button>'+
            btnPinjam+
            '<button class="btn btn-sm" style="background:#f3f4f6;color:var(--text);border:none;border-radius:8px;font-weight:bold;margin-top:4px" onclick="bukaModalUlasan('+b.id+',\''+esc(b.judul)+'\')">⭐ Ulasan</button>'+
          '</div>'+
        '</div>'+
        '<div class="book-body">'+
          '<div class="book-badge">'+esc(b.kategori||"Umum")+'</div>'+
          '<div class="book-title">'+esc(b.judul)+'</div>'+
          '<div class="book-author">'+esc(b.penulis)+'</div>'+
          '<div class="book-meta">'+
            '<span id="meta-baca-'+b.id+'">'+jumlahBaca+' kali dibaca</span>'+
            stokBadge+
          '</div>'+
        '</div>'+
      '</div>';
  });

  // Tombol Load More
  if (maxItems < totalData) {
    var btnContainer = document.createElement("div");
    btnContainer.style.width = "100%";
    btnContainer.style.textAlign = "center";
    btnContainer.style.marginTop = "20px";
    if (containerId === "listBukuSiswa") {
      btnContainer.innerHTML = '<button class="btn btn-outline" style="padding:10px 24px" onclick="bukaSemuaBukuSiswa()">Lihat Lebih Banyak Buku</button>';
    } else {
      btnContainer.innerHTML = '<button class="btn btn-outline" style="padding:10px 24px" onclick="halamanBukuSekarang++; renderBukuList(\''+containerId+'\', \''+esc(kategori)+'\', \''+esc(keyword)+'\')">Muat Lebih Banyak Buku</button>';
    }
    container.appendChild(btnContainer);
  }
}

function renderSiswaExtra() {
  var role = localStorage.getItem("login");
  if (role !== "siswa") return;
  
  var hasNewBook = false;
  var oneWeekAgo = new Date();
  oneWeekAgo.setDate(oneWeekAgo.getDate() - 7);
  
  for (var i = 0; i < buku.length; i++) {
    if (buku[i].created_at) {
      var d = new Date(buku[i].created_at);
      if (d >= oneWeekAgo) {
        hasNewBook = true;
        break;
      }
    }
  }
  
  var notifEl = document.getElementById('siswaBukuBaruNotif');
  if (notifEl) {
    notifEl.style.display = hasNewBook ? 'flex' : 'none';
  }
  
var popContainer = document.getElementById('siswaBukuPopulerContainer');
  var popSection = document.getElementById('siswaBukuPopulerSection');
  if (popContainer && popSection) {
    if (buku.length > 0) {
      var sorted = buku.slice().sort(function(a, b) {
        return (parseInt(b.jumlah_baca) || 0) - (parseInt(a.jumlah_baca) || 0);
      });
      
      var htmlPopuler = '';
      var maxPop = Math.min(sorted.length, 5); // Ambil top 5
      var foundAny = false;
      
      for (var j = 0; j < maxPop; j++) {
        var b = sorted[j];
        if ((parseInt(b.jumlah_baca)||0) <= 0) continue; // Jangan tampilkan jika belum pernah dibaca sama sekali
        foundAny = true;
        
        var hasCover = b.cover && b.cover.trim() !== '';
        var coverHtml = hasCover
          ? '<img src="uploads/'+esc(b.cover.trim())+'" style="width:100%;height:100%;object-fit:cover" onerror="this.style.display=\'none\">'
          : '';
        var jumlahBaca = parseInt(b.jumlah_baca) || 0;
        var stok = parseInt(b.stok) || 0;
        var stokBadge = stok > 0
          ? '<span style="font-size:11px;font-weight:700;color:#065f46;background:#d1fae5;padding:2px 9px;border-radius:20px">Stok: '+stok+'</span>'
          : '<span style="font-size:11px;font-weight:700;color:#991b1b;background:#fee2e2;padding:2px 9px;border-radius:20px">Stok Habis</span>';
        var btnPinjam = stok > 0
          ? '<button class="btn btn-sm" style="background:linear-gradient(135deg,#1d6fa4,#2889c8);color:#fff;border:none;font-weight:700" onclick="pinjamBuku('+b.id+',\''+esc(b.judul)+'\')">Pinjam</button>'
          : '<button class="btn btn-sm" style="background:#d1d5db;color:#6b7280;border:none;cursor:not-allowed;font-weight:700" disabled title="Stok habis">Habis</button>';
          
        var rankBadge = '<div style="position:absolute; top:10px; left:10px; background:var(--gold); color:var(--navy); padding:4px 10px; border-radius:8px; font-size:11px; font-weight:bold; box-shadow:0 4px 12px rgba(0,0,0,0.3);">#'+(j+1)+'</div>';
          
        htmlPopuler +=
          '<div class="book-card" style="min-width: 260px; max-width: 260px; flex: 0 0 auto; white-space: normal;">'+
            '<div class="book-cover">'+coverHtml+rankBadge+
              '<div class="book-overlay-actions">'+
                '<button class="btn btn-primary btn-sm" style="font-weight:700" onclick="window.location.href=\'detail.php?id='+b.id+'\'">Detail</button>'+
                '<button class="btn btn-gold btn-sm" style="font-weight:700" onclick="bacaBuku(\''+esc(b.file_pdf)+'\','+b.id+')">Baca</button>'+
                btnPinjam+
              '</div>'+
            '</div>'+
            '<div class="book-body">'+
              '<div class="book-badge">'+esc(b.kategori||"Umum")+'</div>'+
              '<div class="book-title">'+esc(b.judul)+'</div>'+
              '<div class="book-author">'+esc(b.penulis)+'</div>'+
              '<div class="book-meta">'+
                '<span id="meta-baca-'+b.id+'">'+jumlahBaca+' kali dibaca</span>'+
                stokBadge+
              '</div>'+
            '</div>'+
          '</div>';
      }
      
      if (foundAny) {
        popContainer.innerHTML = htmlPopuler;
        popSection.style.display = 'block';
      } else {
        popSection.style.display = 'none';
      }
    } else {
      popSection.style.display = 'none';
    }
  }
}

function filterBuku(containerId, keyword) {
  halamanBukuSekarang = 1;
  var kat = containerId === "listBukuGuru" ? aktifKategoriGuru : aktifKategoriSiswa;
  if (containerId === "listSemuaBukuSiswa") kat = aktifKategoriSemuaSiswa;
  renderBukuList(containerId, kat, keyword);
}

function renderFilterKategori() {
  var kategoriList = ["Semua"];
  buku.forEach(function(b) {
    var k = b.kategori || "Umum";
    if (kategoriList.indexOf(k) === -1) kategoriList.push(k);
  });

  function buatFilter(elId, aktif, onKlik) {
    var el = document.getElementById(elId);
    if (!el) return;
    el.innerHTML = "";
    kategoriList.forEach(function(k) {
      var btn = document.createElement("button");
      btn.className = "chip" + (k === aktif ? " active" : "");
      btn.textContent = k;
      btn.onclick = function() { onKlik(k); };
      el.appendChild(btn);
    });
  }

  buatFilter("filterKategoriGuru", aktifKategoriGuru, function(k) {
    halamanBukuSekarang = 1;
    aktifKategoriGuru = k;
    var kw = document.getElementById("searchGuru") ? document.getElementById("searchGuru").value : "";
    renderBukuList("listBukuGuru", k, kw);
    renderFilterKategori();
  });
  buatFilter("filterKategoriSiswa", aktifKategoriSiswa, function(k) {
    halamanBukuSekarang = 1;
    aktifKategoriSiswa = k;
    var kw = document.getElementById("searchSiswa") ? document.getElementById("searchSiswa").value : "";
    renderBukuList("listBukuSiswa", k, kw);
    renderFilterKategori();
  });
  buatFilter("filterKategoriSemuaSiswa", aktifKategoriSemuaSiswa, function(k) {
    halamanBukuSekarang = 1;
    aktifKategoriSemuaSiswa = k;
    var kw = document.getElementById("searchSemuaSiswa") ? document.getElementById("searchSemuaSiswa").value : "";
    renderBukuList("listSemuaBukuSiswa", k, kw);
    renderFilterKategori();
  });
}

function renderRiwayat() {
  var containers = ["riwayat", "riwayatGuru", "riwayatSiswa"];
  var role = localStorage.getItem("login") || "";
  var user = localStorage.getItem("userLogin") || "";

  containers.forEach(function(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.innerHTML = "";
    
    if (riwayatBaca.length === 0) {
      el.innerHTML = '<li class="history-item" style="color:var(--gray)">Belum ada riwayat bacaan.</li>';
      return;
    }
    
    riwayatBaca.forEach(function(h) {
      // Tombol hapus muncul jika admin, atau jika item milik user tersebut
      var roleLower = role.toLowerCase();
      var canDelete = (roleLower === 'admin' || h.user === user);
      var btnHapus = canDelete 
        ? '<button class="btn-clear-file" onclick="hapusRiwayatItem('+h.id+')" title="Hapus" style="color:var(--danger);font-size:18px;margin-left:auto;opacity:0.7;background:none;border:none;cursor:pointer;padding:4px 8px">✕</button>'
        : '';
        
      el.innerHTML += 
        '<li class="history-item" style="display:flex;align-items:center;padding:12px 0;border-bottom:1px solid var(--gray-lt)">' +
          '<div class="history-dot" style="width:10px;height:10px;border-radius:50%;background:var(--gold);margin-right:12px;flex-shrink:0;box-shadow:0 0 5px rgba(201,168,76,0.3)"></div>' +
          '<div style="flex:1"><strong>'+esc(h.user)+'</strong> membaca <em>'+esc(h.buku)+'</em>' +
          '<div style="font-size:11px;color:var(--gray);margin-top:2px">'+h.waktu+'</div></div>' +
          btnHapus +
        '</li>';
    });
  });
}

function updateChart() {
  var canvas = document.getElementById("chartBuku");
  if (!canvas) return;
  if (chartInstance) chartInstance.destroy();
  var top = buku.slice(0, 10);
  chartInstance = new Chart(canvas, {
    type: "bar",
    data: {
      labels: top.map(function(b){ return b.judul.length > 18 ? b.judul.substring(0,18)+'…' : b.judul; }),
      datasets: [{
        label: "Dibaca",
        data: top.map(function(b){ return parseInt(b.jumlah_baca) || 0; }),
        backgroundColor: function(ctx) {
          var gradient = canvas.getContext('2d').createLinearGradient(0, 0, 0, 240);
          gradient.addColorStop(0, '#c9a84c');
          gradient.addColorStop(1, '#0a1f44');
          return gradient;
        },
        borderRadius: 8,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#6b7280' } },
        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.05)' }, ticks: { stepSize: 1, color: '#6b7280', font: { size: 11 } } }
      }
    }
  });
}



/* ============================================================
   INIT
   ============================================================ */
/* ============================================================
   PEMINJAMAN — DATA & RENDER
   ============================================================ */
var dataPeminjaman = [];
var filterPeminjamanAktif = 'semua';

function muatDataPeminjaman() {
  var url = 'get_peminjaman.php?filter=' + filterPeminjamanAktif;
  fetch(url)
    .then(function(res){ return res.json(); })
    .then(function(data) {
      if (Array.isArray(data)) {
        dataPeminjaman = data;
        renderTabelPeminjaman();
        updateStatPeminjaman();
      }
    })
    .catch(function(){ console.error("Gagal muat data peminjaman"); });
}

function muatPeminjamanUser(role) {
  fetch('get_peminjaman.php')
    .then(function(res){ return res.json(); })
    .then(function(data) {
      if (!Array.isArray(data)) return;
      var tbodyId = role === 'guru' ? 'tabelPeminjamanGuru' : 'tabelPeminjamanSiswa';
      renderTabelPeminjamanUser(tbodyId, data);
    })
    .catch(function(){});
}

function renderTabelPeminjamanUser(tbodyId, data) {
  var tbody = document.getElementById(tbodyId);
  if (!tbody) return;

  var role = tbodyId === 'tabelPeminjamanGuru' ? 'Guru' : 'Siswa';
  var pinjamAktif = data.filter(function(p){ return p.status === 'dipinjam'; }).length;
  var terlambat = data.filter(function(p){ return p.status === 'terlambat'; }).length;
  
  setEl("pinjamAktif" + role, pinjamAktif);
  setEl("terlambat" + role, terlambat);

  if (data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:24px;color:var(--gray)">Belum ada peminjaman.</td></tr>';
    return;
  }
  tbody.innerHTML = '';
  data.forEach(function(p) {
    var statusHtml = badgeStatus(p.status);
    var aksiHtml = p.status === 'dipinjam' || (p.status === 'terlambat' && !p.tgl_kembali_aktual)
      ? '<div style="display:flex;gap:6px;"><button class="btn btn-sm" style="background:var(--success);color:#fff;border:none" onclick="kembalikanBuku('+p.id+',\''+esc(p.judul_buku)+'\')">Kembalikan</button>' +
        (p.status === 'dipinjam' ? '<button class="btn btn-sm" style="background:var(--gold);color:#fff;border:none" onclick="perpanjangBuku('+p.id+',\''+esc(p.judul_buku)+'\')">Perpanjang</button>' : '') + '</div>'
      : '<span style="color:var(--gray);font-size:12px">—</span>';
    tbody.innerHTML +=
      '<tr>'+
        '<td><strong>'+esc(p.judul_buku)+'</strong></td>'+
        '<td style="font-size:12px;color:var(--gray)">'+formatTgl(p.tgl_pinjam)+'</td>'+
        '<td style="font-size:12px;color:var(--gray)">'+formatTglDate(p.tgl_kembali)+'</td>'+
        '<td>'+statusHtml+'</td>'+
        '<td>'+aksiHtml+'</td>'+
      '</tr>';
  });
}

function filterPeminjamanAdmin(filter) {
  filterPeminjamanAktif = filter;
  // Update active button style
  document.querySelectorAll('.pinjam-filter-btn').forEach(function(btn) {
    btn.classList.remove('active');
  });
  muatDataPeminjaman();
}

function renderTabelPeminjaman() {
  var tbody = document.getElementById('tabelPeminjaman');
  if (!tbody) return;
  var kw = (document.getElementById('searchPeminjaman') ? document.getElementById('searchPeminjaman').value : '').toLowerCase().trim();
  var filtered = dataPeminjaman.filter(function(p) {
    if (kw === '') return true;
    return p.username.toLowerCase().indexOf(kw) !== -1 || p.judul_buku.toLowerCase().indexOf(kw) !== -1;
  });
  if (filtered.length === 0) {
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:32px;color:var(--gray)">Tidak ada data peminjaman.</td></tr>';
    return;
  }
  tbody.innerHTML = '';
  filtered.forEach(function(p, i) {
    var statusHtml = badgeStatus(p.status);
    var aksiHtml = '';
    if (p.status === 'dipinjam' || (p.status === 'terlambat' && !p.tgl_kembali_aktual)) {
      aksiHtml = '<div style="display:flex;gap:6px;"><button class="btn btn-sm" style="background:var(--success);color:#fff;border:none" onclick="kembalikanBukuAdmin('+p.id+',\''+esc(p.judul_buku)+'\',\''+esc(p.username)+'\')">Kembalikan</button>' +
        (p.status === 'dipinjam' ? '<button class="btn btn-sm" style="background:var(--gold);color:#fff;border:none" onclick="perpanjangBuku('+p.id+',\''+esc(p.judul_buku)+'\')">Perpanjang</button>' : '') + '</div>';
    } else if (p.status === 'menunggu_pinjam') {
      aksiHtml = '<div style="display:flex;gap:6px;">' +
        '<button class="btn btn-sm" style="background:var(--success);color:#fff;border:none" onclick="setujuiPinjam('+p.id+',\''+esc(p.judul_buku)+'\',\''+esc(p.username)+'\')">Setujui</button>' +
        '<button class="btn btn-sm" style="background:var(--danger);color:#fff;border:none" onclick="tolakPinjam('+p.id+',\''+esc(p.judul_buku)+'\',\''+esc(p.username)+'\')">Tolak</button>' +
        '</div>';
    } else if (p.status === 'menunggu_kembali') {
      aksiHtml = '<div style="display:flex;gap:6px;">' +
        '<button class="btn btn-sm" style="background:var(--success);color:#fff;border:none" onclick="setujuiKembali('+p.id+',\''+esc(p.judul_buku)+'\',\''+esc(p.username)+'\')">Setujui</button>' +
        '<button class="btn btn-sm" style="background:var(--danger);color:#fff;border:none" onclick="tolakKembali('+p.id+',\''+esc(p.judul_buku)+'\',\''+esc(p.username)+'\')">Tolak</button>' +
        '</div>';
    } else {
      aksiHtml = '<span style="color:var(--gray);font-size:12px">Selesai</span>';
    }
    tbody.innerHTML +=
      '<tr>'+
        '<td style="color:var(--gray);font-size:12px">'+(i+1)+'</td>'+
        '<td><strong>'+esc(p.username)+'</strong></td>'+
        '<td><span class="pill pill-navy">'+esc(p.role)+'</span></td>'+
        '<td>'+esc(p.judul_buku)+'</td>'+
        '<td style="font-size:12px;color:var(--gray)">'+formatTgl(p.tgl_pinjam)+'</td>'+
        '<td style="font-size:12px;color:'+(isTerlambat(p) ? 'var(--danger)' : 'var(--gray)')+'"><strong>'+formatTglDate(p.tgl_kembali)+'</strong></td>'+
        '<td>'+statusHtml+'</td>'+
        '<td class="no-print">'+aksiHtml+'</td>'+
      '</tr>';
  });
}

function updateStatPeminjaman() {
  // Hitung dari seluruh data (bukan yang difilter) untuk stat card
  fetch('get_peminjaman.php?filter=semua')
    .then(function(res){ return res.json(); })
    .then(function(all) {
      if (!Array.isArray(all)) return;
      var dipinjam   = all.filter(function(p){ return p.status === 'dipinjam'; }).length;
      var terlambat  = all.filter(function(p){ return p.status === 'terlambat'; }).length;
      // Dashboard admin stat cards
      setEl('totalDipinjam', dipinjam);
      setEl('totalTerlambat', terlambat);
      // Sub-page peminjaman mini stats
      setEl('pinjamTotalAdmin', all.length);
      setEl('pinjamAktifAdmin', dipinjam);
      setEl('pinjamTerlambatAdmin', terlambat);
    })
    .catch(function(){});
}

function badgeStatus(status) {
  var map = {
    'dipinjam':         ['var(--gold)',    'Dipinjam'],
    'dikembalikan':     ['var(--success)', 'Dikembalikan'],
    'terlambat':        ['var(--danger)',  'Terlambat'],
    'menunggu_pinjam':  ['#d97706',        'Menunggu (Pinjam)'],
    'menunggu_kembali': ['#d97706',        'Menunggu (Kembali)'],
    'ditolak_pinjam':   ['var(--danger)',  'Ditolak (Pinjam)'],
    'ditolak_kembali':  ['var(--danger)',  'Ditolak (Kembali)']
  };
  var s = map[status] || ['var(--gray)', status];
  return '<span class="pill" style="background:'+s[0]+'22;color:'+s[0]+';border:1px solid '+s[0]+'55;font-size:11px;white-space:nowrap">'+s[1]+'</span>';
}

function isTerlambat(p) {
  if (p.status !== 'dipinjam') return false;
  var hari = new Date(p.tgl_kembali);
  return hari < new Date();
}

function formatTgl(dtStr) {
  if (!dtStr) return '—';
  var d = new Date(dtStr);
  return d.toLocaleDateString('id-ID', {day:'2-digit', month:'short', year:'numeric'});
}

function formatTglDate(dtStr) {
  if (!dtStr) return '—';
  var parts = dtStr.split('-');
  if (parts.length !== 3) return dtStr;
  var bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  return parts[2] + ' ' + bulan[parseInt(parts[1])-1] + ' ' + parts[0];
}

/* ============================================================
   PINJAM BUKU (user action)
   ============================================================ */
function pinjamBuku(bukuId, judulBuku) {
  var role = localStorage.getItem('login');
  if (role === 'admin') {
    tampilNotif('Admin tidak bisa meminjam buku. Gunakan akun guru/siswa.', 'warning');
    return;
  }
  showModal('Pinjam', 'Pinjam Buku', 'Pinjam "'+judulBuku+'"?\n\nBatas pengembalian 7 hari dari sekarang.', function() {
    var fd = new FormData();
    fd.append('buku_id', bukuId);
    fetch('pinjam_buku.php', {method:'POST', body:fd})
      .then(function(res){ return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === 'success' ? 'success' : 'danger');
        if (data.status === 'success') {
          muatPeminjamanUser(role);
        }
      })
      .catch(function(){ tampilNotif('Gagal terhubung ke server.', 'danger'); });
  });
}

/* ============================================================
   KEMBALIKAN BUKU (user)
   ============================================================ */
function kembalikanBuku(pinjamId, judulBuku) {
  showModal('Kembali', 'Kembalikan Buku', 'Kembalikan "'+judulBuku+'"?', function() {
    var fd = new FormData();
    fd.append('pinjam_id', pinjamId);
    fetch('kembalikan_buku.php', {method:'POST', body:fd})
      .then(function(res){ return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === 'success' ? 'success' : 'danger');
        if (data.status === 'success') {
          var role = localStorage.getItem('login');
          muatPeminjamanUser(role);
        }
      })
      .catch(function(){ tampilNotif('Gagal terhubung ke server.', 'danger'); });
  });
}

/* ============================================================
   PERPANJANG BUKU (user/admin)
   ============================================================ */
function perpanjangBuku(pinjamId, judulBuku) {
  showModal('Perpanjang', 'Perpanjang Peminjaman', 'Perpanjang peminjaman "'+judulBuku+'" selama 3 hari?', function() {
    var fd = new FormData();
    fd.append('pinjam_id', pinjamId);
    fetch('perpanjang_buku.php', {method:'POST', body:fd})
      .then(function(res){ return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === 'success' ? 'success' : 'danger');
        if (data.status === 'success') {
          var role = localStorage.getItem('login');
          if (role === 'admin') {
             muatDataPeminjaman();
          } else {
             muatPeminjamanUser(role);
          }
        }
      })
      .catch(function(){ tampilNotif('Gagal terhubung ke server.', 'danger'); });
  });
}

/* ============================================================
   KEMBALIKAN BUKU (admin)
   ============================================================ */
function kembalikanBukuAdmin(pinjamId, judulBuku, namaUser) {
  showModal('Kembali', 'Proses Pengembalian', namaUser+' mengembalikan "'+judulBuku+'"?', function() {
    var fd = new FormData();
    fd.append('pinjam_id', pinjamId);
    fetch('kembalikan_buku.php', {method:'POST', body:fd})
      .then(function(res){ return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === 'success' ? 'success' : 'danger');
        if (data.status === 'success') {
          muatDataPeminjaman();
          updateStatPeminjaman();
        }
      })
      .catch(function(){ tampilNotif('Gagal terhubung ke server.', 'danger'); });
  });
}

/* ============================================================
   SISTEM NOTIFIKASI PEMINJAMAN (ADMIN)
   ============================================================ */
var notifData      = JSON.parse(localStorage.getItem('notifPeminjaman') || '[]');
var lastPinjamIds  = JSON.parse(localStorage.getItem('notifLastIds')    || '[]');
var notifPanelOpen = false;

// Simpan notif ke localStorage
function simpanNotif() {
  // Batasi maksimal 50 notif
  if (notifData.length > 50) notifData = notifData.slice(-50);
  localStorage.setItem('notifPeminjaman', JSON.stringify(notifData));
}

// Hitung notif yang belum dibaca
function hitungUnread() {
  return notifData.filter(function(n){ return !n.read; }).length;
}

// Update badge angka di bell DAN di sidebar
function updateNotifBadge() {
  var badge   = document.getElementById('notifBadge');
  var sbBadge = document.getElementById('sbNotifBadge');
  var count   = hitungUnread();

  if (badge) {
    if (count > 0) {
      badge.textContent = count > 99 ? '99+' : count;
      badge.classList.remove('hidden');
    } else {
      badge.classList.add('hidden');
    }
  }

  if (sbBadge) {
    if (count > 0) {
      sbBadge.textContent = count > 99 ? '99+' : count;
      sbBadge.classList.remove('hidden');
    } else {
      sbBadge.classList.add('hidden');
    }
  }
}

// Render isi panel notifikasi
function renderNotifPanel() {
  var body = document.getElementById('notifPanelBody');
  if (!body) return;
  if (notifData.length === 0) {
    body.innerHTML = '<div class="notif-empty">Belum ada notifikasi.</div>';
    return;
  }
  // Tampilkan dari terbaru
  var html = '';
  notifData.slice().reverse().forEach(function(n) {
    var readClass = n.read ? 'read' : 'unread';
    html +=
      '<div class="notif-item '+readClass+'" onclick="klikNotif(\''+n.id+'\')">'+
        '<div class="notif-dot"></div>'+
        '<div class="notif-item-content">'+
          '<div class="notif-item-title">'+esc(n.judul)+'</div>'+
          '<div class="notif-item-sub">'+esc(n.sub)+'</div>'+
        '</div>'+
        '<div class="notif-item-time">'+esc(n.waktu)+'</div>'+
      '</div>';
  });
  body.innerHTML = html;
}

// Klik salah satu notif → tandai dibaca, buka halaman peminjaman
function klikNotif(id) {
  notifData = notifData.map(function(n) {
    if (n.id === id) n.read = true;
    return n;
  });
  simpanNotif();
  updateNotifBadge();
  renderNotifPanel();
  closeNotifPanel();
  adminNav('peminjaman');
}

// Tandai semua dibaca
function tandaiSemuaNotifDibaca() {
  notifData = notifData.map(function(n){ n.read = true; return n; });
  simpanNotif();
  updateNotifBadge();
  renderNotifPanel();
}

// Toggle panel buka/tutup
function toggleNotifPanel() {
  var panel = document.getElementById('notifPanel');
  if (!panel) return;
  notifPanelOpen = !notifPanelOpen;
  if (notifPanelOpen) {
    panel.classList.add('show');
    renderNotifPanel();
  } else {
    panel.classList.remove('show');
  }
}

function closeNotifPanel() {
  var panel = document.getElementById('notifPanel');
  if (panel) panel.classList.remove('show');
  notifPanelOpen = false;
}

// Tutup panel jika klik di luar
document.addEventListener('click', function(e) {
  var wrap = document.getElementById('notifBellWrap');
  if (wrap && !wrap.contains(e.target)) {
    closeNotifPanel();
  }
});

// Cek peminjaman baru → bandingkan ID yang ada di server vs yang sudah diketahui
function cekPeminjamanBaru() {
  var role = localStorage.getItem('login');
  if (role !== 'admin') return; // hanya admin

  fetch('get_peminjaman.php?filter=dipinjam')
    .then(function(res){ return res.json(); })
    .then(function(data) {
      if (!Array.isArray(data)) return;

      var idsBaru = data.map(function(p){ return String(p.id); });

      // Pertama kali load → simpan semua ID yang ada, jangan tampilkan notif lama
      if (lastPinjamIds.length === 0 && idsBaru.length > 0) {
        lastPinjamIds = idsBaru;
        localStorage.setItem('notifLastIds', JSON.stringify(lastPinjamIds));
        updateNotifBadge();
        return;
      }

      // Cari ID yang benar-benar baru (belum ada di lastPinjamIds)
      var benarBaru = data.filter(function(p) {
        return lastPinjamIds.indexOf(String(p.id)) === -1;
      });

      if (benarBaru.length > 0) {
        benarBaru.forEach(function(p) {
          var now = new Date();
          var jam = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');
          notifData.push({
            id    : 'n_' + p.id + '_' + Date.now(),
            judul : p.username + ' meminjam buku',
            sub   : p.judul_buku + ' · Kembali: ' + formatTglDate(p.tgl_kembali),
            waktu : jam,
            read  : false
          });
          lastPinjamIds.push(String(p.id));
        });

        simpanNotif();
        localStorage.setItem('notifLastIds', JSON.stringify(lastPinjamIds));
        updateNotifBadge();

        // Jika panel sedang terbuka, refresh tampilannya
        if (notifPanelOpen) renderNotifPanel();

        // Update stat peminjaman di dashboard juga
        updateStatPeminjaman();
      }
    })
    .catch(function(){});
}

// Mulai polling setiap 30 detik setelah admin login
function mulaiPollingNotif() {
  cekPeminjamanBaru(); // langsung cek sekali
  setInterval(cekPeminjamanBaru, 30000);
}

// ============================================================

var savedRole = localStorage.getItem("login");
var validRoles = ["admin", "guru", "siswa"];
if (savedRole && validRoles.indexOf(savedRole) !== -1) {
  // Verifikasi dulu apakah session server masih aktif
  fetch("get_buku.php")
    .then(function(res){ return res.json(); })
    .then(function(data) {
      if (Array.isArray(data)) {
        // Session OK → lanjut tampil
        buku = data;
        tampil(savedRole);
        render();
      } else {
        // Session expired di server → paksa login ulang
        localStorage.removeItem("login");
        localStorage.removeItem("userLogin");
        var lp = document.getElementById("loginPage");
        lp.style.display = "";
        lp.classList.add("aktif");
        var err = document.getElementById("loginError");
        if (err) { err.textContent = "Sesi sebelumnya telah berakhir. Silakan login kembali."; err.classList.add("show"); }
      }
    })
    .catch(function() {
      // Server tidak bisa dihubungi (XAMPP mati, dll)
      localStorage.removeItem("login");
      localStorage.removeItem("userLogin");
      var lp = document.getElementById("loginPage");
      lp.style.display = "";
      lp.classList.add("aktif");
      var err = document.getElementById("loginError");
      if (err) { err.textContent = "Tidak dapat terhubung ke server. Pastikan XAMPP aktif."; err.classList.add("show"); }
    });
} else {
  localStorage.removeItem("login");
  localStorage.removeItem("userLogin");
  var lp = document.getElementById("loginPage");
  lp.style.display = "";
  lp.classList.add("aktif");
}

/* ============================================================
   RESPONSIVE: Chart & grid
   ============================================================ */
(function() {
  var mq = window.matchMedia("(max-width: 768px)");
  function handle(e) {
    var cg = document.querySelector('.chart-stat-grid');
    if (cg) cg.style.gridTemplateColumns = e.matches ? '1fr' : '1fr 1fr';
  }
  mq.addListener(handle);
  handle(mq);
})();

/* ============================================================
   IMPORT MASSAL — Drag & Drop + Upload
   ============================================================ */
function dzDragOver(e, zoneId) {
  e.preventDefault();
  document.getElementById(zoneId).classList.add('drag-over');
}
function dzDragLeave(zoneId) {
  document.getElementById(zoneId).classList.remove('drag-over');
}
function dzDrop(e, inputId, zoneId, chosenId, nameId) {
  e.preventDefault();
  document.getElementById(zoneId).classList.remove('drag-over');
  var files = e.dataTransfer.files;
  if (!files.length) return;
  try {
    var dt = new DataTransfer();
    dt.items.add(files[0]);
    document.getElementById(inputId).files = dt.files;
  } catch(ex) {}
  onFileChange(inputId, chosenId, nameId);
}
function onFileChange(inputId, chosenId, nameId) {
  var input  = document.getElementById(inputId);
  var chosen = document.getElementById(chosenId);
  var nameEl = document.getElementById(nameId);
  if (input && input.files && input.files[0]) {
    nameEl.textContent = input.files[0].name;
    chosen.classList.add('show');
  }
}
function clearFile(inputId, chosenId, nameId) {
  document.getElementById(inputId).value = '';
  document.getElementById(chosenId).classList.remove('show');
  document.getElementById(nameId).textContent = '—';
}

function tampilHasilImport(resultId, data) {
  var el = document.getElementById(resultId);
  if (!el) return;
  if (data.status === 'error') {
    el.className = 'import-result show err';
    el.innerHTML = '<div class="import-result-title">' + (data.message || 'Terjadi kesalahan') + '</div>';
    return;
  }
  var errHtml = '';
  if (data.errors && data.errors.length) {
    errHtml = '<ul class="import-error-list">';
    data.errors.forEach(function(e) { errHtml += '<li>' + e + '</li>'; });
    errHtml += '</ul>';
  }
  el.className = 'import-result show ' + (data.gagal > 0 ? 'err' : 'ok');
  el.innerHTML =
    '<div class="import-result-title">' + data.message + '</div>' +
    '<div class="import-stat-row">' +
      '<div class="import-stat"><strong style="color:#065f46">' + (data.berhasil||0) + '</strong><span>Berhasil</span></div>' +
      (data.duplikat !== undefined
        ? '<div class="import-stat"><strong style="color:#92400e">' + data.duplikat + '</strong><span>Duplikat</span></div>'
        : '') +
      '<div class="import-stat"><strong style="color:#991b1b">' + (data.gagal||0) + '</strong><span>Gagal</span></div>' +
      '<div class="import-stat"><strong style="color:#1a1a2e">' + (data.total||0) + '</strong><span>Total Baris</span></div>' +
    '</div>' + errHtml;
}

function doImportAnggota() {
  var input = document.getElementById('fileAnggota');
  if (!input || !input.files.length) { alert('Pilih file Excel/CSV terlebih dahulu!'); return; }
  var btn  = document.getElementById('btnImportAnggota');
  var prog = document.getElementById('progressAnggota');
  var res  = document.getElementById('resultAnggota');
  btn.disabled = true;
  res.className = 'import-result'; res.innerHTML = '';
  prog.classList.add('show');
  var fd = new FormData();
  fd.append('excelFile', input.files[0]);
  fetch('import_users.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      prog.classList.remove('show'); btn.disabled = false;
      tampilHasilImport('resultAnggota', data);
    })
    .catch(function(err) {
      prog.classList.remove('show'); btn.disabled = false;
      tampilHasilImport('resultAnggota', { status: 'error', message: 'Gagal terhubung ke server.' });
    });
}

function doImportBuku() {
  var input = document.getElementById('fileBuku');
  if (!input || !input.files.length) { alert('Pilih file Excel/CSV terlebih dahulu!'); return; }
  var btn  = document.getElementById('btnImportBuku');
  var prog = document.getElementById('progressBuku');
  var res  = document.getElementById('resultBuku');
  btn.disabled = true;
  res.className = 'import-result'; res.innerHTML = '';
  prog.classList.add('show');
  var fd = new FormData();
  fd.append('excelFile', input.files[0]);
  fetch('import_buku.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      prog.classList.remove('show'); btn.disabled = false;
      tampilHasilImport('resultBuku', data);
      // Refresh daftar buku di tabel admin
      fetch('get_buku.php').then(function(r){return r.json();}).then(function(d){
        if (Array.isArray(d)) { buku = d; render(); renderAdmin(); }
      }).catch(function(){});
    })
    .catch(function(err) {
      prog.classList.remove('show'); btn.disabled = false;
      tampilHasilImport('resultBuku', { status: 'error', message: 'Gagal terhubung ke server.' });
    });
}

// ============================================================
// DAFTAR ANGGOTA
// ============================================================
function renderTabelAnggota() {
  var tbody = document.getElementById("tabelDaftarAnggota");
  if (!tbody) return;
  var search = (document.getElementById("searchAnggota") ? document.getElementById("searchAnggota").value.toLowerCase() : "");
  var filterRole = (document.getElementById("filterRoleAnggota") ? document.getElementById("filterRoleAnggota").value : "");
  
  var filtered = daftarAnggota.filter(function(a) {
    var matchSearch = a.username.toLowerCase().indexOf(search) !== -1 || (a.jurusan || "").toLowerCase().indexOf(search) !== -1 || (a.kelas || "").toLowerCase().indexOf(search) !== -1;
    var matchRole = filterRole === "" || a.role === filterRole;
    return matchSearch && matchRole;
  });

  if (filtered.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:var(--gray);padding:24px">Tidak ada data anggota ditemukan.</td></tr>';
    return;
  }

  var html = "";
  filtered.forEach(function(a) {
    var defAvatar = "data:image/svg+xml;charset=UTF-8,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 24 24%27 fill=%27none%27 stroke=%27%23ffffff%27 stroke-width=%272%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27 style=%27background:%23122859%27%3E%3Cpath d=%27M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2%27/%3E%3Ccircle cx=%2712%27 cy=%277%27 r=%274%27/%3E%3C/svg%3E";
    var foto = (a.foto_profil && a.foto_profil.trim() !== '') ? 'uploads/'+esc(a.foto_profil) : defAvatar;
    var badgeClass = a.role === 'admin' ? 'pill-navy' : (a.role === 'guru' ? 'pill-gold' : 'pill-success');
    var badge = '<span class="pill ' + badgeClass + '">' + a.role.toUpperCase() + '</span>';
    var infoClass = a.role === 'siswa' ? esc(a.jurusan) + (a.kelas ? ' - ' + esc(a.kelas) : '') : (esc(a.jurusan) || '—');
    if (!infoClass) infoClass = '—';
    
    html += '<tr>' +
      '<td style="width:60px"><img src="'+foto+'" style="width:36px;height:36px;border-radius:50%;object-fit:cover" onerror="this.src=\''+defAvatar+'\'"></td>' +
      '<td><strong>' + esc(a.username) + '</strong></td>' +
      '<td>' + badge + '</td>' +
      '<td>' + infoClass + '</td>' +
      '<td style="text-align:right">' +
        '<button class="btn btn-xs btn-danger" onclick="hapusAnggota(' + a.id + ', \'' + esc(a.username) + '\')">Hapus</button>' +
      '</td>' +
    '</tr>';
  });
  tbody.innerHTML = html;
}

function hapusAnggota(id, username) {
  showModal('Hapus Akun', 'Hapus ' + username, 'Apakah Anda yakin ingin menghapus akun ' + username + ' secara permanen?', function() {
    var fd = new FormData();
    fd.append('id', id);
    fetch('hapus_user.php', { method: 'POST', body: fd })
      .then(function(r){ return r.json(); })
      .then(function(d){
        tampilNotif(d.message, d.status === 'success' ? 'success' : 'danger');
        if (d.status === 'success') muatAnggota();
      })
      .catch(function(){ tampilNotif('Gagal terhubung ke server', 'danger'); });
  });
}

// ============================================================
// LOG KUNJUNGAN
// ============================================================
function renderTabelKunjungan() {
  var tbody = document.getElementById("tabelLogKunjungan");
  if (!tbody) return;
  if (logKunjungan.length === 0) {
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--gray);padding:24px">Belum ada kunjungan tercatat.</td></tr>';
    return;
  }
  var html = "";
  logKunjungan.forEach(function(k) {
    var badgeClass = k.role === 'admin' ? 'badge-primary' : (k.role === 'guru' ? 'badge-warning' : 'badge-success');
    var badge = '<span class="badge ' + badgeClass + '">' + k.role.toUpperCase() + '</span>';
    var info = (k.jurusan || "") + (k.kelas ? " / " + k.kelas : "");
    if (!info.trim()) info = "—";

    html += '<tr>' +
      '<td style="color:var(--gray);font-size:12px">' + k.created_at + '</td>' +
      '<td><strong>' + esc(k.username) + '</strong></td>' +
      '<td>' + badge + '</td>' +
      '<td>' + esc(info) + '</td>' +
    '</tr>';
  });
  tbody.innerHTML = html;
}

// ============================================================
// KARTU ANGGOTA
// ============================================================
function lihatKartuAnggota() {
  var r = localStorage.getItem("login");
  var username = localStorage.getItem("userLogin");
  var foto = localStorage.getItem("fotoProfil");
  var jurusan = localStorage.getItem("jurusan") || "";
  var kelas = localStorage.getItem("kelas") || "";
  
  var elNama = document.getElementById('kartuNama');
  var elPeran = document.getElementById('kartuPeran');
  var elId = document.getElementById('kartuId');
  var elTahun = document.getElementById('kartuTahun');
  var elJurusan = document.getElementById('kartuJurusan');
  var elModal = document.getElementById('modalKartuAnggota');

  if (elNama) elNama.textContent = username;
  if (elPeran) elPeran.textContent = r.toUpperCase();
  if (elId) elId.textContent = 'MBR-' + new Date().getFullYear() + '-' + Math.floor(1000 + Math.random() * 9000);
  if (elTahun) elTahun.textContent = new Date().getFullYear();
  
  if (elJurusan) {
    if (r === 'siswa') {
      elJurusan.textContent = (jurusan || 'Siswa') + (kelas ? ' - ' + kelas : '');
    } else if (r === 'guru') {
      elJurusan.textContent = jurusan || 'Tenaga Pendidik';
    } else {
      elJurusan.textContent = 'Administrator';
    }
  }

  var avatarContainer = document.getElementById('kartuAvatar');
  if (avatarContainer) {
    if (foto && foto.trim() !== '') {
      avatarContainer.innerHTML = '<img src="uploads/' + foto + '" style="width:100%;height:100%;object-fit:cover">';
    } else {
      avatarContainer.innerHTML = '<span style="color:#000;font-size:32px;font-weight:700">' + (username ? username.charAt(0).toUpperCase() : '?') + '</span>';
    }
  }
  
  if (elModal) elModal.classList.add('show');
}
// ============================================================
// FITUR BARU — TAMBAHAN LENGKAP
// ============================================================

// ---- 1. ISBN / tahun / penerbit di form tambah buku ----
// Patch fungsi tambahBuku agar kirim juga isbn, tahun_terbit, penerbit
var _tambahBukuOri = tambahBuku;
tambahBuku = function() {
  // Inject field baru ke FormData sebelum kirim
  var origFetch = window.fetch;
  window.fetch = function(url, opts) {
    if (url === 'upload.php' && opts && opts.body instanceof FormData) {
      var fd = opts.body;
      var isbn = (document.getElementById('isbn')||{}).value || '';
      var tahun = (document.getElementById('tahunTerbit')||{}).value || '';
      var penerbit = (document.getElementById('penerbit')||{}).value || '';
      fd.append('isbn', isbn);
      fd.append('tahun_terbit', tahun);
      fd.append('penerbit', penerbit);
      window.fetch = origFetch;
      return origFetch(url, opts);
    }
    window.fetch = origFetch;
    return origFetch(url, opts);
  };
  _tambahBukuOri();
};


// ---- 3. NOTIFIKASI JATUH TEMPO ----
function cekJatuhTempo(peminjaman, role) {
  var today = new Date();
  var sebentar = [];
  peminjaman.forEach(function(p) {
    if (p.status !== 'dipinjam') return;
    var batas = new Date(p.tgl_kembali);
    var selisih = Math.ceil((batas - today) / (1000 * 60 * 60 * 24));
    if (selisih <= 2 && selisih >= 0) {
      sebentar.push({ judul: p.judul_buku, selisih: selisih });
    } else if (selisih < 0) {
      sebentar.push({ judul: p.judul_buku, selisih: selisih, terlambat: true });
    }
  });

  var bannerId = role === 'guru' ? 'bannerJatuhTempoGuru' : 'bannerJatuhTempoSiswa';
  var existing = document.getElementById(bannerId);
  if (existing) existing.remove();

  if (sebentar.length === 0) return;

  var pesan = sebentar.map(function(item) {
    if (item.terlambat) return '<strong>' + esc(item.judul) + '</strong>: Sudah terlambat ' + Math.abs(item.selisih) + ' hari!';
    if (item.selisih === 0) return '<strong>' + esc(item.judul) + '</strong>: Jatuh tempo HARI INI!';
    return '<strong>' + esc(item.judul) + '</strong>: Jatuh tempo ' + item.selisih + ' hari lagi';
  }).join('<br>');

  var banner = document.createElement('div');
  banner.id = bannerId;
  banner.className = 'banner-jatuh-tempo';
  banner.innerHTML = '<span class="banner-icon">⏰</span><div><strong>Perhatian!</strong><br>' + pesan + '</div>';

  var pageId = role === 'guru' ? 'guruPage' : 'siswaPage';
  var page = document.getElementById(pageId);
  if (page) page.insertBefore(banner, page.firstChild);
}

// Override muatPeminjamanUser untuk cek jatuh tempo
var _muatPeminjamanOri = muatPeminjamanUser;
muatPeminjamanUser = function(role) {
  fetch('get_peminjaman.php')
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (Array.isArray(data)) cekJatuhTempo(data, role);
    })
    .catch(function(){});
  if (typeof _muatPeminjamanOri === 'function') _muatPeminjamanOri(role);
};

// ---- 4. ULASAN / RATING ----
var ratingDipilih = 0;

function bukaModalUlasan(bukuId, judulBuku) {
  document.getElementById('ulasanBukuId').value = bukuId;
  document.getElementById('ulasanJudul').textContent = 'Ulasan: ' + judulBuku;
  document.getElementById('ulasanSubjudul').textContent = '';
  document.getElementById('ulasanNotif').innerHTML = '';
  setRating(0);
  document.getElementById('ulasanKomentar').value = '';

  fetch('get_ulasan.php?buku_id=' + bukuId)
    .then(function(r){ return r.json(); })
    .then(function(d) {
      if (d.status === 'success') {
        // Isi rating user sebelumnya
        if (d.user_sudah_review) {
          setRating(d.user_rating);
          document.getElementById('ulasanKomentar').value = d.user_komentar;
          document.getElementById('btnSimpanUlasan').textContent = 'Update Ulasan';
        } else {
          document.getElementById('btnSimpanUlasan').textContent = 'Simpan Ulasan';
        }
        // Tampilkan summary
        var avg = d.avg_rating;
        var total = d.total;
        var bintangStr = '';
        for (var i = 1; i <= 5; i++) bintangStr += (i <= Math.round(avg) ? '★' : '☆');
        document.getElementById('ulasanSummary').innerHTML =
          total > 0
          ? bintangStr + ' <strong>' + avg + '</strong> dari 5 · ' + total + ' ulasan'
          : 'Belum ada ulasan. Jadilah yang pertama!';
        // Render daftar ulasan
        var listEl = document.getElementById('listUlasan');
        if (d.ulasan.length === 0) {
          listEl.innerHTML = '<div style="font-size:12px;color:var(--gray);text-align:center;padding:12px">Belum ada ulasan.</div>';
        } else {
          listEl.innerHTML = d.ulasan.map(function(u) {
            var bintang = '';
            for (var i = 1; i <= 5; i++) bintang += (i <= u.rating ? '★' : '☆');
            return '<div style="padding:10px;background:var(--gray-lt);border-radius:8px">' +
              '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">' +
              '<strong style="font-size:12px">' + esc(u.username) + '</strong>' +
              '<span style="color:#f59e0b;font-size:13px">' + bintang + '</span></div>' +
              '<div style="font-size:12px;color:var(--gray)">' + esc(u.komentar || '—') + '</div>' +
              '<div style="font-size:10px;color:var(--gray);margin-top:4px">' + u.created_at + '</div>' +
              '</div>';
          }).join('');
        }
      }
    }).catch(function(){});

  document.getElementById('modalUlasan').classList.add('show');
}

function tutupModalUlasan() {
  document.getElementById('modalUlasan').classList.remove('show');
}

function setRating(val) {
  ratingDipilih = val;
  document.getElementById('ulasanRating').value = val;
  var stars = document.querySelectorAll('#starRating .star');
  stars.forEach(function(s, idx) {
    s.textContent = (idx < val) ? '★' : '☆';
    s.style.color = (idx < val) ? '#f59e0b' : '#d1d5db';
  });
}

function simpanUlasan() {
  var bukuId = document.getElementById('ulasanBukuId').value;
  var rating = parseInt(document.getElementById('ulasanRating').value);
  var komentar = document.getElementById('ulasanKomentar').value.trim();

  if (!rating) { tampilNotifModal('ulasanNotif', 'Pilih rating bintang dulu!', 'warning'); return; }

  var fd = new FormData();
  fd.append('buku_id', bukuId);
  fd.append('rating', rating);
  fd.append('komentar', komentar);

  fetch('simpan_ulasan.php', { method: 'POST', body: fd })
    .then(function(r){ return r.json(); })
    .then(function(d) {
      tampilNotifModal('ulasanNotif', d.message, d.status === 'success' ? 'success' : 'danger');
      if (d.status === 'success') {
        setTimeout(function() { tutupModalUlasan(); }, 1200);
      }
    }).catch(function(){ tampilNotifModal('ulasanNotif', 'Gagal terhubung.', 'danger'); });
}

function tampilNotifModal(elId, pesan, tipe) {
  var el = document.getElementById(elId);
  if (!el) return;
  var bg = tipe === 'success' ? '#d1fae5' : tipe === 'warning' ? '#fff3cd' : '#fee2e2';
  var col = tipe === 'success' ? '#065f46' : tipe === 'warning' ? '#92400e' : '#991b1b';
  el.innerHTML = '<div style="padding:8px 12px;border-radius:8px;font-size:13px;background:'+bg+';color:'+col+'">'+esc(pesan)+'</div>';
}

// ---- 5. FAVORIT ----
var favoritIds = [];

function muatFavorit(role) {
  fetch('get_favorit.php')
    .then(function(r){ return r.json(); })
    .then(function(d) {
      if (d.status !== 'success') return;
      favoritIds = d.favorit.map(function(b){ return b.id; });
      var containerId = role === 'guru' ? 'listFavoritGuru' : 'listFavoritSiswa';
      renderFavoritList(containerId, d.favorit);
      // Update tombol heart di semua buku card
      document.querySelectorAll('.btn-favorit').forEach(function(btn) {
        var bid = parseInt(btn.getAttribute('data-buku-id'));
        btn.innerHTML = favoritIds.indexOf(bid) !== -1 ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>' : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>';
      });
      document.querySelectorAll('.btn-fav-topright').forEach(function(btn) {
        var bid = parseInt(btn.getAttribute('data-buku-id'));
        var isF = favoritIds.indexOf(bid) !== -1;
        btn.innerHTML = isF ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>' : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>';
        if (isF) btn.classList.add('active');
        else btn.classList.remove('active');
      });
    }).catch(function(){});
}

function renderFavoritList(containerId, list) {
  var container = document.getElementById(containerId);
  if (!container) return;
  if (list.length === 0) {
    container.innerHTML = '<div class="empty-state"><p>Belum ada buku favorit.</p></div>';
    return;
  }
  container.innerHTML = list.map(function(b) {
    var hasCover = b.cover && b.cover.trim() !== '';
    var coverHtml = hasCover
      ? '<img src="uploads/'+esc(b.cover.trim())+'" style="width:100%;height:100%;object-fit:cover">'
      : '';
    return '<div class="book-card">' +
      '<div class="book-cover">'+coverHtml+'</div>' +
      '<div class="book-body">' +
        '<div class="book-badge">'+esc(b.kategori||'Umum')+'</div>' +
        '<div class="book-title">'+esc(b.judul)+'</div>' +
        '<div class="book-author">'+esc(b.penulis)+'</div>' +
        '<div class="book-actions">' +
          '<button class="btn btn-gold btn-sm" onclick="bacaBuku(\''+esc(b.file_pdf)+'\','+b.id+')">Baca</button>' +
          '<button class="btn btn-sm" style="background:#fee2e2;color:#991b1b;border:none" onclick="toggleFavorit('+b.id+',\''+esc(b.judul)+'\')">❌ Hapus</button>' +
        '</div>' +
      '</div>' +
    '</div>';
  }).join('');
}

function toggleFavorit(bukuId, judulBuku) {
  var fd = new FormData();
  fd.append('buku_id', bukuId);
  fetch('toggle_favorit.php', { method: 'POST', body: fd })
    .then(function(r){ return r.json(); })
    .then(function(d) {
      tampilNotif(d.message, d.status === 'success' ? 'success' : 'danger');
      if (d.status === 'success') {
        var role = localStorage.getItem('login');
        muatFavorit(role);
        // Update icon di kartu buku
        document.querySelectorAll('.btn-fav-topright[data-buku-id="'+bukuId+'"]').forEach(function(btn) {
            btn.innerHTML = d.action === 'added' ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>' : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>';
            if (d.action === 'added') btn.classList.add('active');
            else btn.classList.remove('active');
        });
        var oldBtn = document.querySelector('.btn-favorit[data-buku-id="'+bukuId+'"]');
        if (oldBtn) oldBtn.textContent = d.action === 'added' ? '❤️' : '🤍';
      }
    }).catch(function(){});
}

// Patch renderBukuList untuk tambah tombol favorit & ulasan
var _renderBukuListOri = renderBukuList;
renderBukuList = function(containerId, kategori, keyword) {
  _renderBukuListOri(containerId, kategori, keyword);
  // Setelah render, tambah tombol favorit & ulasan ke setiap card
  setTimeout(function() {
    var container = document.getElementById(containerId);
    if (!container) return;
    var cards = container.querySelectorAll('.book-card');
    var filtered = buku.filter(function(b) {
      var matchK = (!kategori || kategori === 'Semua') || (b.kategori || 'Umum') === kategori;
      var kw2 = (keyword || '').toLowerCase();
      var matchS = !kw2 || b.judul.toLowerCase().indexOf(kw2) !== -1 || b.penulis.toLowerCase().indexOf(kw2) !== -1;
      return matchK && matchS;
    });
    cards.forEach(function(card, idx) {
      if (!filtered[idx]) return;
      var b = filtered[idx];
      var isFav = favoritIds.indexOf(b.id) !== -1;
      var actions = card.querySelector('.book-actions');
      if (actions && !card.querySelector('.btn-favorit')) {
        var btnFav = document.createElement('button');
        btnFav.className = 'btn btn-sm btn-favorit';
        btnFav.style.cssText = 'background:none;border:1.5px solid #e2ddd5;border-radius:8px;padding:4px 8px;cursor:pointer;font-size:16px';
        btnFav.setAttribute('data-buku-id', b.id);
        btnFav.textContent = isFav ? '❤️' : '🤍';
        btnFav.title = isFav ? 'Hapus dari favorit' : 'Tambah ke favorit';
        btnFav.onclick = function() { toggleFavorit(b.id, b.judul); };
        actions.appendChild(btnFav);

        var btnUlasan = document.createElement('button');
        btnUlasan.className = 'btn btn-sm';
        btnUlasan.style.cssText = 'background:#f3f4f6;color:var(--text);border:none;border-radius:8px;padding:4px 8px;cursor:pointer;font-size:12px';
        btnUlasan.title = 'Tulis ulasan';
        btnUlasan.textContent = '⭐ Ulasan';
        btnUlasan.onclick = function() { bukaModalUlasan(b.id, b.judul); };
        actions.appendChild(btnUlasan);
      }
    });
  }, 100);
};

// ---- 6. MANAJEMEN DENDA ----
var dataDenda = [];
var filterDendaAktif = 'semua';

function muatDenda() {
  fetch('get_denda.php?filter=' + filterDendaAktif)
    .then(function(r){ return r.json(); })
    .then(function(d) {
      if (d.status !== 'success') return;
      dataDenda = d.data;
      setEl('totalDendaBelumLunas', 'Rp ' + d.total_belum_lunas.toLocaleString('id-ID'));
      setEl('jumlahKasusDenda', dataDenda.length);
      renderTabelDenda();
    }).catch(function(){});
}

function filterDenda(filter) {
  filterDendaAktif = filter;
  document.querySelectorAll('.denda-filter-btn').forEach(function(btn) {
    btn.classList.remove('active');
  });
  event.target.classList.add('active');
  muatDenda();
}

function renderTabelDenda() {
  var tbody = document.getElementById('tabelDenda');
  if (!tbody) return;
  if (dataDenda.length === 0) {
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:24px;color:var(--gray)">Tidak ada data denda.</td></tr>';
    return;
  }
  tbody.innerHTML = dataDenda.map(function(p, i) {
    var lunas = parseInt(p.denda_lunas);
    var badge = lunas
      ? '<span class="pill pill-lunas">✓ Lunas</span>'
      : '<span class="pill pill-belum">Belum Lunas</span>';
    var aksi = !lunas
      ? '<button class="btn btn-sm" style="background:var(--success);color:#fff;border:none;font-size:11px" onclick="tandaiLunasDenda('+p.id+')">Tandai Lunas</button>'
      : '—';
    return '<tr>' +
      '<td style="font-size:12px;color:var(--gray)">'+(i+1)+'</td>' +
      '<td><strong>'+esc(p.username)+'</strong><br><span style="font-size:11px;color:var(--gray)">'+esc(p.role)+'</span></td>' +
      '<td style="font-size:12px">'+esc(p.judul_buku)+'</td>' +
      '<td style="font-size:11px;color:var(--gray)">'+formatTgl(p.tgl_pinjam)+'</td>' +
      '<td style="font-size:11px;color:var(--danger)">'+esc(p.tgl_kembali)+'</td>' +
      '<td><strong style="color:var(--danger)">Rp '+parseInt(p.denda).toLocaleString('id-ID')+'</strong></td>' +
      '<td>'+badge+'</td>' +
      '<td>'+aksi+'</td>' +
    '</tr>';
  }).join('');
}

function tandaiLunasDenda(pinjamId) {
  showModal('', 'Konfirmasi Pelunasan', 'Tandai denda ini sebagai sudah lunas?', function() {
    var fd = new FormData();
    fd.append('pinjam_id', pinjamId);
    fetch('lunas_denda.php', { method: 'POST', body: fd })
      .then(function(r){ return r.json(); })
      .then(function(d) {
        tampilNotif(d.message, d.status === 'success' ? 'success' : 'danger');
        if (d.status === 'success') muatDenda();
      }).catch(function(){});
  });
}

// ---- 7. STATISTIK LANJUTAN ----
function muatStatistikLanjut() {
  fetch('get_statistik_lanjut.php')
    .then(function(r){ return r.json(); })
    .then(function(d) {
      if (d.status !== 'success') return;

      // Buku populer
      var elPop = document.getElementById('bukuPopuler');
      if (elPop) elPop.innerHTML = d.buku_populer.map(function(b, i) {
        return '<li style="display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid var(--gray-lt)">' +
          '<span>'+(i+1)+'. '+esc(b.judul_buku)+'</span>' +
          '<span class="pill pill-gold">'+b.total+'×</span></li>';
      }).join('') || '<li style="color:var(--gray);font-size:12px">Belum ada data</li>';

      // Buku dibaca
      var elBaca = document.getElementById('bukuDibaca');
      if (elBaca) elBaca.innerHTML = d.buku_dibaca.map(function(b, i) {
        return '<li style="display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid var(--gray-lt)">' +
          '<span>'+(i+1)+'. '+esc(b.judul)+'</span>' +
          '<span class="pill pill-navy">'+b.jumlah_baca+'×</span></li>';
      }).join('') || '<li style="color:var(--gray);font-size:12px">Belum ada data</li>';

      // Jurusan aktif
      var elJur = document.getElementById('jurusanAktif');
      if (elJur) elJur.innerHTML = d.jurusan_aktif.map(function(j, i) {
        return '<li style="display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid var(--gray-lt)">' +
          '<span>'+(i+1)+'. '+esc(j.jurusan||'Tidak Diketahui')+'</span>' +
          '<span class="pill" style="background:#e0e7ff;color:#3730a3">'+j.total+' peminjaman</span></li>';
      }).join('') || '<li style="color:var(--gray);font-size:12px">Belum ada data</li>';

      // Chart tren kunjungan
      var ctxTren = document.getElementById('chartTren');
      if (ctxTren && typeof Chart !== 'undefined') {
        var labels = d.tren_kunjungan.map(function(k){ return k.tgl_kunjung; });
        var values = d.tren_kunjungan.map(function(k){ return k.total; });
        if (window._chartTren) window._chartTren.destroy();
        window._chartTren = new Chart(ctxTren, {
          type: 'line',
          data: {
            labels: labels,
            datasets: [{ label: 'Kunjungan', data: values, borderColor: '#c9a84c', backgroundColor: 'rgba(201,168,76,.15)', tension: 0.4, fill: true, pointRadius: 4 }]
          },
          options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
        });
      }
    }).catch(function(){});
}

// ---- 8. EXPORT LAPORAN ----
function doExport(tipe) {
  event.preventDefault();
  var bulan = (document.getElementById('exportBulan')||{}).value || new Date().getMonth()+1;
  var tahun = (document.getElementById('exportTahun')||{}).value || new Date().getFullYear();
  var url = 'export_laporan.php?tipe='+tipe+'&bulan='+bulan+'&tahun='+tahun;
  window.open(url, '_blank');
}

// ---- 9. FILTER STOK di buku user ----
var _filterBukuOri = filterBuku;
filterBuku = function(containerId, keyword) {
  halamanBukuSekarang = 1;
  var kat = containerId === 'listBukuGuru' ? aktifKategoriGuru : aktifKategoriSiswa;
  var filterStokId = containerId === 'listBukuGuru' ? 'filterStokGuru' : 'filterStokSiswa';
  var filterStok = (document.getElementById(filterStokId)||{}).value || '';

  // Filter lokal by stok
  var bukuFiltered = buku;
  if (filterStok === 'tersedia') {
    bukuFiltered = buku.filter(function(b){ return parseInt(b.stok) > 0; });
  }

  // Render manual dengan data yang sudah difilter
  var container = document.getElementById(containerId);
  if (!container) return;
  var kw = (keyword || '').toLowerCase().trim();
  var filtered = bukuFiltered.filter(function(b) {
    var matchK = (!kat || kat === 'Semua') || (b.kategori || 'Umum') === kat;
    var matchS = !kw || b.judul.toLowerCase().indexOf(kw) !== -1 || b.penulis.toLowerCase().indexOf(kw) !== -1;
    return matchK && matchS;
  });

  container.innerHTML = '';
  if (filtered.length === 0) {
    container.innerHTML = '<div class="empty-state"><p>Tidak ada buku ditemukan.</p></div>';
    return;
  }

  filtered.slice(0, halamanBukuSekarang * (typeof bukuPerHalaman !== 'undefined' ? bukuPerHalaman : 12)).forEach(function(b) {
    var hasCover = b.cover && b.cover.trim() !== '';
    var coverHtml = hasCover
      ? '<img src="uploads/'+esc(b.cover.trim())+'" style="width:100%;height:100%;object-fit:cover" onerror="this.style.display=\'none\'">'
      : '';
    var stok = parseInt(b.stok) || 0;
    var stokBadge = stok > 0
      ? '<span style="font-size:11px;font-weight:700;color:#065f46;background:#d1fae5;padding:2px 9px;border-radius:20px">Stok: '+stok+'</span>'
      : '<span style="font-size:11px;font-weight:700;color:#991b1b;background:#fee2e2;padding:2px 9px;border-radius:20px">Stok Habis</span>';
    var btnPinjam = stok > 0
      ? '<button class="btn btn-sm" style="background:linear-gradient(135deg,#1d6fa4,#2889c8);color:#fff;border:none;font-weight:700" onclick="pinjamBuku('+b.id+',\''+esc(b.judul)+'\')">Pinjam</button>'
      : '<button class="btn btn-sm" style="background:#d1d5db;color:#6b7280;border:none;cursor:not-allowed;font-weight:700" disabled>Habis</button>';
    var isFav = favoritIds.indexOf(b.id) !== -1;
    container.innerHTML +=
      '<div class="book-card">'+
        '<div class="book-cover">'+coverHtml+
          '<button class="btn-fav-topright '+(isFav?'active':'')+'" data-buku-id="'+b.id+'" onclick="toggleFavorit('+b.id+',\''+esc(b.judul)+'\')" title="'+(isFav?'Hapus favorit':'Tambah favorit')+'">'+(isFav ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>' : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>')+'</button>'+
          '<div class="book-overlay-actions">'+
            '<button class="btn btn-primary btn-sm" style="font-weight:700" onclick="window.location.href=\'detail.php?id='+b.id+'\'">Detail</button>'+
            '<button class="btn btn-gold btn-sm" style="font-weight:700" onclick="bacaBuku(\''+esc(b.file_pdf)+'\','+b.id+')">Baca</button>'+
            btnPinjam+
            '<button class="btn btn-sm" style="background:#f3f4f6;color:var(--text);border:none;border-radius:8px;font-weight:bold;margin-top:4px" onclick="bukaModalUlasan('+b.id+',\''+esc(b.judul)+'\')">⭐ Ulasan</button>'+
          '</div>'+
        '</div>'+
        '<div class="book-body">'+
          '<div class="book-badge">'+esc(b.kategori||'Umum')+'</div>'+
          '<div class="book-title">'+esc(b.judul)+'</div>'+
          '<div class="book-author">'+esc(b.penulis)+'</div>'+
          '<div class="book-meta">'+
            '<span>'+( parseInt(b.jumlah_baca)||0)+' kali dibaca</span>'+
            stokBadge+
          '</div>'+
        '</div>'+
      '</div>';
  });
};

// ---- 10. PATCH adminNav agar muat data denda & statistik lanjut ----
var _adminNavOri = adminNav;
adminNav = function(page) {
  _adminNavOri(page);
  if (page === 'denda') muatDenda();
  if (page === 'statistik') muatStatistikLanjut();
};

// ---- 11. PATCH tampil() agar muat favorit ----
var _tampilOri = tampil;
tampil = function(r) {
  _tampilOri(r);
  if (r === 'guru' || r === 'siswa') {
    setTimeout(function() { muatFavorit(r); }, 800);
    setTimeout(function() { muatPeminjamanUser(r); }, 500);
  }
};

// ---- 12. Set bulan default di export ----
document.addEventListener('DOMContentLoaded', function() {
  var exportBulan = document.getElementById('exportBulan');
  if (exportBulan) exportBulan.value = new Date().getMonth() + 1;
  var exportTahun = document.getElementById('exportTahun');
  if (exportTahun) exportTahun.value = new Date().getFullYear();
});

// ---- 13. Preloader Animation ----
document.addEventListener("DOMContentLoaded", function() {
  var prog = document.querySelector(".tech-progress-fill");
  var preloader = document.getElementById("techPreloader");
  if (!preloader || !prog) return;
  
  var w = 0;
  var intv = setInterval(function() {
    w += Math.random() * 15;
    if (w > 90) w = 90;
    prog.style.width = w + "%";
  }, 100);

  window.addEventListener("load", function() {
    clearInterval(intv);
    prog.style.width = "100%";
    setTimeout(function() {
      preloader.classList.add("hide");
      setTimeout(function() { preloader.remove(); }, 600);
    }, 700); // Tahan sebentar setelah 100%
  });
});



function prosesCheckIn() {
  fetch("catat_kunjungan.php", {method:"POST"})
    .then(function(res){ return res.json(); })
    .then(function(d){
      if (d.status === 'success' || (d.status === 'skip' && d.reason === 'already recorded today')) {
        tampilNotifModal('checkInNotif', 'Check in berhasil! Selamat membaca.', 'success');
        setTimeout(function(){
          document.getElementById('modalCheckIn').classList.remove('show');
        }, 1500);
      } else {
        tampilNotifModal('checkInNotif', 'Gagal check in: ' + (d.message||''), 'danger');
      }
    })
    .catch(function(){
      tampilNotifModal('checkInNotif', 'Gagal terhubung ke server', 'danger');
    });
}


function toggleCustomSelect(el) {
  var wrapper = el.parentElement;
  wrapper.classList.toggle('open');
  el.classList.toggle('open');
}
function selectCustomRole(el) {
  var val = el.getAttribute('data-value');
  var text = el.innerText;
  var wrapper = el.parentElement.parentElement;
  var trigger = wrapper.querySelector('.custom-select-trigger');
  
  wrapper.querySelector('#customSelectText').innerText = text;
  wrapper.classList.remove('open');
  trigger.classList.remove('open');
  
  var realSelect = document.getElementById('role');
  realSelect.value = val;
  var event = new Event('change');
  realSelect.dispatchEvent(event);
}
document.addEventListener('click', function(e) {
  var wraps = document.querySelectorAll('.custom-select-wrapper');
  for (var i = 0; i < wraps.length; i++) {
    if (!wraps[i].contains(e.target)) {
      wraps[i].classList.remove('open');
      wraps[i].querySelector('.custom-select-trigger').classList.remove('open');
    }
  }
});
// ---- Manajemen Navigasi Siswa ----
function bukaSemuaBukuSiswa() {
  document.getElementById('siswaPage').style.display = 'none';
  document.getElementById('semuaBukuSiswaPage').style.display = 'block';
  halamanBukuSekarang = 1;
  var kw = document.getElementById("searchSemuaSiswa") ? document.getElementById("searchSemuaSiswa").value : "";
  renderBukuList('listSemuaBukuSiswa', aktifKategoriSemuaSiswa, kw);
  renderFilterKategori();
  window.scrollTo(0,0);
}

function kembaliSiswaDashboard() {
  document.getElementById('semuaBukuSiswaPage').style.display = 'none';
  document.getElementById('siswaPage').style.display = 'block';
  window.scrollTo(0,0);
}

/* ============================================================
   KONFIRMASI PEMINJAMAN & PENGEMBALIAN (admin)
   ============================================================ */
function setujuiPinjam(pinjamId, judulBuku, namaUser) {
  showModal('Setujui', 'Setujui Peminjaman', 'Setujui peminjaman "'+judulBuku+'" oleh '+namaUser+'?', function() {
    var fd = new FormData();
    fd.append('pinjam_id', pinjamId);
    fetch('setujui_pinjam.php', {method:'POST', body:fd})
      .then(function(res){ return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === 'success' ? 'success' : 'danger');
        if (data.status === 'success') { muatDataPeminjaman(); updateStatPeminjaman(); }
      })
      .catch(function(){ tampilNotif('Gagal terhubung ke server.', 'danger'); });
  });
}

function tolakPinjam(pinjamId, judulBuku, namaUser) {
  showModal('Tolak', 'Tolak Peminjaman', 'Tolak peminjaman "'+judulBuku+'" oleh '+namaUser+'?', function() {
    var fd = new FormData();
    fd.append('pinjam_id', pinjamId);
    fetch('tolak_pinjam.php', {method:'POST', body:fd})
      .then(function(res){ return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === 'success' ? 'success' : 'danger');
        if (data.status === 'success') { muatDataPeminjaman(); updateStatPeminjaman(); }
      })
      .catch(function(){ tampilNotif('Gagal terhubung ke server.', 'danger'); });
  });
}

function setujuiKembali(pinjamId, judulBuku, namaUser) {
  showModal('Setujui', 'Setujui Pengembalian', 'Setujui pengembalian "'+judulBuku+'" oleh '+namaUser+'?', function() {
    var fd = new FormData();
    fd.append('pinjam_id', pinjamId);
    fetch('setujui_kembali.php', {method:'POST', body:fd})
      .then(function(res){ return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === 'success' ? 'success' : 'danger');
        if (data.status === 'success') { muatDataPeminjaman(); updateStatPeminjaman(); }
      })
      .catch(function(){ tampilNotif('Gagal terhubung ke server.', 'danger'); });
  });
}

function tolakKembali(pinjamId, judulBuku, namaUser) {
  showModal('Tolak', 'Tolak Pengembalian', 'Tolak pengembalian "'+judulBuku+'" oleh '+namaUser+'?', function() {
    var fd = new FormData();
    fd.append('pinjam_id', pinjamId);
    fetch('tolak_kembali.php', {method:'POST', body:fd})
      .then(function(res){ return res.json(); })
      .then(function(data) {
        tampilNotif(data.message, data.status === 'success' ? 'success' : 'danger');
        if (data.status === 'success') { muatDataPeminjaman(); updateStatPeminjaman(); }
      })
      .catch(function(){ tampilNotif('Gagal terhubung ke server.', 'danger'); });
  });
}
