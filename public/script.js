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
  // Matikan kamera jika berpindah dari scanner atau dashboard
  if (page !== 'scanner' && typeof stopKioskCamera === 'function') {
    stopKioskCamera();
    var kBox = document.getElementById('kioskCameraBox');
    if (kBox) kBox.style.display = 'none';
    var kBtn = document.getElementById('btnToggleKioskCam');
    if (kBtn) kBtn.textContent = 'Buka Kamera';
  }
  if (page !== 'dashboard' && typeof dashHtml5QrCode !== 'undefined' && dashHtml5QrCode) {
    if (typeof toggleDashCamera === 'function') {
      var dBox = document.getElementById('dashCameraBox');
      if (dBox && dBox.style.display !== 'none') toggleDashCamera();
    }
  }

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
    'scanner': 'Scanner Sirkulasi',
    'buku': 'Koleksi Buku',
    'tambah-buku': 'Tambah Buku',
    'tambah-anggota': 'Tambah Anggota',
    'statistik': 'Statistik & Grafik',
    'riwayat': 'Riwayat Bacaan',
    'peminjaman': 'Data Peminjaman',
    'denda': 'Denda & Pengembalian',
    'kunjungan': 'Log Kunjungan',
    'laporan-bulanan': 'Laporan Bulanan',
    'tentang': 'Tentang'
  };
  var topEl = document.getElementById('adminTopbarTitle');
  if (topEl) topEl.textContent = titles[page] || page;

  aktifAdminSubpage = page;

  // Render chart jika statistik
  if (page === 'statistik') {
    setTimeout(updateChart, 100);
  }

  // Load laporan bulanan jika halaman laporan bulanan
  if (page === 'laporan-bulanan') {
    setTimeout(initLaporanBulanan, 50);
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
   MODAL GANTI PASSWORD SISWA (LOGIN PERTAMA KALI)
   ============================================================ */
function bukaModalGantiPassword() {
  var m = document.getElementById('modalGantiPassword');
  if (!m) return;
  var alertEl = document.getElementById('gpAlert');
  if (alertEl) {
    alertEl.style.display = 'none';
    alertEl.textContent = '';
  }
  var newPass = document.getElementById('gpNewPass');
  var confPass = document.getElementById('gpConfirmPass');
  if (newPass) newPass.value = '';
  if (confPass) confPass.value = '';
  cekKekuatanPassword();
  m.classList.add('show');
}

function tutupModalGantiPassword() {
  var m = document.getElementById('modalGantiPassword');
  if (m) m.classList.remove('show');
}

function togglePassField(fieldId, btn) {
  var inp = document.getElementById(fieldId);
  if (!inp) return;
  if (inp.type === 'password') {
    inp.type = 'text';
    btn.textContent = '🙈';
  } else {
    inp.type = 'password';
    btn.textContent = '👁️';
  }
}

function cekKekuatanPassword() {
  var p = (document.getElementById('gpNewPass') ? document.getElementById('gpNewPass').value : '') || '';
  var countEl = document.getElementById('gpCharCount');
  var barEl   = document.getElementById('gpStrengthBar');
  var statusEl= document.getElementById('gpStrengthStatus');
  if (countEl) countEl.textContent = p.length;

  if (!barEl) return;
  if (p.length === 0) {
    barEl.style.width = '0%';
    if (statusEl) { statusEl.textContent = ''; }
    return;
  }

  var score = 0;
  if (p.length >= 8) score += 40;
  if (/[0-9]/.test(p)) score += 20;
  if (/[a-z]/.test(p) && /[A-Z]/.test(p)) score += 20;
  if (/[^a-zA-Z0-9]/.test(p)) score += 20;

  if (p.length < 8) {
    barEl.style.width = Math.min(30, (p.length / 8) * 30) + '%';
    barEl.style.background = '#ef4444';
    if (statusEl) {
      statusEl.textContent = 'Kurang ' + (8 - p.length) + ' karakter';
      statusEl.style.color = '#ef4444';
    }
  } else if (score < 60) {
    barEl.style.width = '65%';
    barEl.style.background = '#f59e0b';
    if (statusEl) {
      statusEl.textContent = 'Cukup';
      statusEl.style.color = '#f59e0b';
    }
  } else {
    barEl.style.width = '100%';
    barEl.style.background = '#10b981';
    if (statusEl) {
      statusEl.textContent = 'Kuat ✓';
      statusEl.style.color = '#10b981';
    }
  }
  cekKesesuaianPassword();
}

function cekKesesuaianPassword() {
  var p1 = (document.getElementById('gpNewPass') ? document.getElementById('gpNewPass').value : '') || '';
  var p2 = (document.getElementById('gpConfirmPass') ? document.getElementById('gpConfirmPass').value : '') || '';
  var matchEl = document.getElementById('gpMatchText');
  if (!matchEl) return;

  if (p2.length === 0) {
    matchEl.style.display = 'none';
    return;
  }
  matchEl.style.display = 'block';
  if (p1 === p2) {
    matchEl.textContent = '✓ Password cocok';
    matchEl.style.color = '#10b981';
  } else {
    matchEl.textContent = '✗ Konfirmasi password belum cocok';
    matchEl.style.color = '#ef4444';
  }
}

function submitGantiPassword() {
  var p1 = (document.getElementById('gpNewPass') ? document.getElementById('gpNewPass').value : '') || '';
  var p2 = (document.getElementById('gpConfirmPass') ? document.getElementById('gpConfirmPass').value : '') || '';
  var alertEl = document.getElementById('gpAlert');
  var btn = document.getElementById('btnSubmitGP');

  function showAlert(msg, isSuccess) {
    if (!alertEl) { alert(msg); return; }
    alertEl.style.display = 'block';
    if (isSuccess) {
      alertEl.style.background = '#dcfce7';
      alertEl.style.color = '#15803d';
      alertEl.style.border = '1px solid #86efac';
    } else {
      alertEl.style.background = '#fee2e2';
      alertEl.style.color = '#b91c1c';
      alertEl.style.border = '1px solid #fca5a5';
    }
    alertEl.textContent = msg;
  }

  if (p1.length < 8) {
    showAlert('Password baru minimal harus 8 karakter demi keamanan akun!', false);
    return;
  }

  if (p1 !== p2) {
    showAlert('Konfirmasi password tidak cocok dengan password baru!', false);
    return;
  }

  if (btn) {
    btn.disabled = true;
    btn.textContent = 'Menyimpan…';
  }

  var fd = new FormData();
  fd.append('new_password', p1);
  fd.append('confirm_password', p2);

  fetch('ganti_password.php', {
    method: 'POST',
    body: fd
  })
  .then(function(res) { return res.json(); })
  .then(function(data) {
    if (btn) {
      btn.disabled = false;
      btn.textContent = 'Simpan Password';
    }
    if (data.status === 'success') {
      showAlert(data.message || 'Password berhasil diperbarui!', true);
      setTimeout(function() {
        tutupModalGantiPassword();
      }, 1400);
    } else {
      showAlert(data.message || 'Gagal mengubah password.', false);
    }
  })
  .catch(function(err) {
    if (btn) {
      btn.disabled = false;
      btn.textContent = 'Simpan Password';
    }
    showAlert('Terjadi gangguan koneksi ke server saat mengubah password.', false);
  });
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
        localStorage.setItem("userId", data.user_id || data.id || 1);
        localStorage.setItem("nisn", data.nisn || "");
        localStorage.setItem("memberCode", data.member_code || (new Date().getFullYear() + '-' + String(data.user_id || data.id || 1).padStart(6, '0')));
        localStorage.setItem("jurusan", data.jurusan || "");
        localStorage.setItem("kelas", data.kelas || "");
        localStorage.setItem("fotoProfil", data.foto_profil || "");
        // Catat kunjungan hari ini ke server
        fetch("catat_kunjungan.php", {method:"POST"}).catch(function(){});
        tampil(data.role);

        // Jika siswa pertama kali login, tampilkan pop up ganti password
        if (data.role === "siswa" && (data.is_first_login == 1 || data.is_first_login === true)) {
          setTimeout(function() {
            bukaModalGantiPassword();
          }, 450);
        }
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
        localStorage.setItem("userId", data.user_id || data.id || 1);
        localStorage.setItem("nisn", data.nisn || "");
        localStorage.setItem("memberCode", data.member_code || (new Date().getFullYear() + '-' + String(data.user_id || data.id || 1).padStart(6, '0')));
        localStorage.setItem("jurusan", data.jurusan || "");
        localStorage.setItem("kelas", data.kelas || "");
        localStorage.setItem("fotoProfil", data.foto_profil || "");
        fetch("catat_kunjungan.php", {method:"POST"}).catch(function(){});
        tampil(data.role);
        if (data.role === "siswa" && (data.is_first_login == 1 || data.is_first_login === true)) {
          setTimeout(function() {
            bukaModalGantiPassword();
          }, 450);
        }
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
    var initialPage = 'dashboard';
    if (window.location.hash) {
      var h = window.location.hash.replace('#', '');
      if (document.getElementById('sp-' + h)) initialPage = h;
    }
    adminNav(initialPage);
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
    var defAdmin = "assets/default-avatar.svg";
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
          "<button class='btn btn-outline btn-xs' onclick=\"window.open('cetak_label_buku.php?buku_id=" + b.id + "','_blank')\" title='Cetak Barcode Label'>Label</button>"+
          "<button class='btn btn-gold btn-xs' onclick=\"bukaModalStok(" + b.id + "," + stok + ",'" + esc(b.judul).replace(/'/g, "\\'") + "')\" title='Kelola Stok'>Stok</button>"+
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
    container.innerHTML +=
      '<div class="book-card">'+
        '<div class="book-cover">'+coverHtml+'</div>'+
        '<div class="book-body">'+
          '<div class="book-badge">'+esc(b.kategori||"Umum")+'</div>'+
          '<div class="book-title">'+esc(b.judul)+'</div>'+
          '<div class="book-author">'+esc(b.penulis)+'</div>'+
          '<div class="book-meta">'+
            '<span id="meta-baca-'+b.id+'">'+jumlahBaca+' kali dibaca</span>'+
            stokBadge+
          '</div>'+
          '<div class="book-actions">'+
            '<button class="btn btn-primary btn-sm" style="font-weight:700" onclick="window.location.href=\'detail.php?id='+b.id+'\'">Detail</button>'+
            '<button class="btn btn-gold btn-sm" style="font-weight:700" onclick="bacaBuku(\''+esc(b.file_pdf)+'\','+b.id+')">Baca</button>'+
            btnPinjam+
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
    btnContainer.innerHTML = '<button class="btn btn-outline" style="padding:10px 24px" onclick="halamanBukuSekarang++; renderBukuList(\''+containerId+'\', \''+esc(kategori)+'\', \''+esc(keyword)+'\')">Muat Lebih Banyak Buku</button>';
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
  
  var botwContainer = document.getElementById('siswaBukuOfTheWeek');
  var botwSection = document.getElementById('siswaBukuOfTheWeekSection');
  if (botwContainer && botwSection) {
    if (buku.length > 0) {
      var sorted = buku.slice().sort(function(a, b) {
        return (parseInt(b.jumlah_baca) || 0) - (parseInt(a.jumlah_baca) || 0);
      });
      var botw = sorted[0];
      
      var hasCover = botw.cover && botw.cover.trim() !== '';
      var coverHtml = hasCover
        ? '<img src="uploads/'+esc(botw.cover.trim())+'" style="width:100%;height:100%;object-fit:cover" onerror="this.style.display=\'none\'">'
        : '';
      var jumlahBaca = parseInt(botw.jumlah_baca) || 0;
      var stok = parseInt(botw.stok) || 0;
      var stokBadge = stok > 0
        ? '<span style="font-size:11px;font-weight:700;color:#065f46;background:#d1fae5;padding:2px 9px;border-radius:20px">Stok: '+stok+'</span>'
        : '<span style="font-size:11px;font-weight:700;color:#991b1b;background:#fee2e2;padding:2px 9px;border-radius:20px">Stok Habis</span>';
      var btnPinjam = stok > 0
        ? '<button class="btn btn-sm" style="background:linear-gradient(135deg,#1d6fa4,#2889c8);color:#fff;border:none;font-weight:700" onclick="pinjamBuku('+botw.id+',\''+esc(botw.judul)+'\')">Pinjam</button>'
        : '<button class="btn btn-sm" style="background:#d1d5db;color:#6b7280;border:none;cursor:not-allowed;font-weight:700" disabled title="Stok habis">Habis</button>';
        
      botwContainer.innerHTML =
        '<div class="book-card">'+
          '<div class="book-cover">'+coverHtml+
            '<div style="position:absolute; top:10px; left:10px; background:var(--gold); color:var(--navy); padding:4px 10px; border-radius:8px; font-size:11px; font-weight:bold; box-shadow:0 4px 12px rgba(0,0,0,0.3);">#1 MINGGU INI</div>'+
          '</div>'+
          '<div class="book-body">'+
            '<div class="book-badge">'+esc(botw.kategori||"Umum")+'</div>'+
            '<div class="book-title">'+esc(botw.judul)+'</div>'+
            '<div class="book-author">'+esc(botw.penulis)+'</div>'+
            '<div class="book-meta">'+
              '<span id="meta-baca-'+botw.id+'">'+jumlahBaca+' kali dibaca</span>'+
              stokBadge+
            '</div>'+
            '<div class="book-actions">'+
              '<button class="btn btn-primary btn-sm" style="font-weight:700" onclick="window.location.href=\'detail.php?id='+botw.id+'\'">Detail</button>'+
              '<button class="btn btn-gold btn-sm" style="font-weight:700" onclick="bacaBuku(\''+esc(botw.file_pdf)+'\','+botw.id+')">Baca</button>'+
              btnPinjam+
            '</div>'+
          '</div>'+
        '</div>';
      botwSection.style.display = 'block';
    } else {
      botwSection.style.display = 'none';
    }
  }
}

function filterBuku(containerId, keyword) {
  halamanBukuSekarang = 1;
  var kat = containerId === "listBukuGuru" ? aktifKategoriGuru : aktifKategoriSiswa;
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
          gradient.addColorStop(0, '#38bdf8');
          gradient.addColorStop(1, '#0284c7');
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
    var btnStruk = '<button class="btn btn-sm" style="background:#0284c7;color:#fff;border:none" onclick="cetakStrukPeminjaman('+p.id+')" title="Cetak Struk Peminjaman">🖨️ Struk</button>';
    var aksiHtml = p.status === 'dipinjam' || (p.status === 'terlambat' && !p.tgl_kembali_aktual)
      ? '<div style="display:flex;gap:6px;flex-wrap:wrap"><button class="btn btn-sm" style="background:var(--success);color:#fff;border:none" onclick="kembalikanBuku('+p.id+',\''+esc(p.judul_buku)+'\')">Kembalikan</button>' +
        (p.status === 'dipinjam' ? '<button class="btn btn-sm" style="background:var(--gold);color:#fff;border:none" onclick="perpanjangBuku('+p.id+',\''+esc(p.judul_buku)+'\')">Perpanjang</button>' : '') +
        btnStruk + '</div>'
      : '<div style="display:flex;gap:6px;align-items:center">' + btnStruk + '</div>';
    tbody.innerHTML +=
      '<tr>'+
        '<td><strong>'+esc(p.judul_buku)+'</strong>' +
          (p.barcode_buku ? '<div style="margin-top:2px"><span style="font-size:10px;font-family:monospace;background:#e0f2fe;color:#0369a1;padding:1px 5px;border-radius:4px;font-weight:700">🏷️ ' + esc(p.barcode_buku) + (p.nomor_eksemplar ? ' (Eks. ' + p.nomor_eksemplar + ')' : '') + '</span></div>' : '') +
        '</td>'+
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
    var nisn = (p.nisn || '').toLowerCase();
    return p.username.toLowerCase().indexOf(kw) !== -1 || p.judul_buku.toLowerCase().indexOf(kw) !== -1 || nisn.indexOf(kw) !== -1;
  });
  if (filtered.length === 0) {
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:32px;color:var(--gray)">Tidak ada data peminjaman.</td></tr>';
    return;
  }
  tbody.innerHTML = '';
  filtered.forEach(function(p, i) {
    var statusHtml = badgeStatus(p.status);
    var btnStruk = '<button class="btn btn-sm" style="background:#0284c7;color:#fff;border:none" onclick="cetakStrukPeminjaman('+p.id+')" title="Cetak Struk Peminjaman">🖨️ Struk</button>';
    var aksiHtml = p.status === 'dipinjam' || (p.status === 'terlambat' && !p.tgl_kembali_aktual)
      ? '<div style="display:flex;gap:6px;flex-wrap:wrap"><button class="btn btn-sm" style="background:var(--success);color:#fff;border:none" onclick="kembalikanBukuAdmin('+p.id+',\''+esc(p.judul_buku)+'\',\''+esc(p.username)+'\')">Kembalikan</button>' +
        (p.status === 'dipinjam' ? '<button class="btn btn-sm" style="background:var(--gold);color:#fff;border:none" onclick="perpanjangBuku('+p.id+',\''+esc(p.judul_buku)+'\')">Perpanjang</button>' : '') +
        btnStruk + '</div>'
      : '<div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap"><span style="color:var(--gray);font-size:12px">Selesai (' + (p.tgl_kembali_aktual ? formatTglDate(p.tgl_kembali_aktual) : '-') + ')</span>' + btnStruk + '</div>';
    tbody.innerHTML +=
      '<tr>'+
        '<td style="color:var(--gray);font-size:12px">'+(i+1)+'</td>'+
        '<td><strong>'+esc(p.username)+'</strong>' + (p.nisn ? '<div style="font-size:11px;color:#0284c7;font-family:monospace;font-weight:600">NISN: '+esc(p.nisn)+'</div>' : '') + '</td>'+
        '<td><span class="pill pill-navy">'+esc(p.role)+'</span></td>'+
        '<td><strong>'+esc(p.judul_buku)+'</strong>' +
          (p.barcode_buku ? '<div style="margin-top:3px"><span class="pill" style="font-size:10px;font-family:monospace;background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;padding:1px 6px;border-radius:4px;font-weight:700">🏷️ ' + esc(p.barcode_buku) + (p.nomor_eksemplar ? ' (Eks. ' + p.nomor_eksemplar + ')' : '') + '</span></div>' : '') +
        '</td>'+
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
    'dipinjam':     ['var(--gold)',    'Dipinjam'],
    'dikembalikan': ['var(--success)', 'Dikembalikan'],
    'terlambat':    ['var(--danger)',  'Terlambat']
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
   CETAK STRUK PEMINJAMAN
   ============================================================ */
function cetakStrukPeminjaman(loanIds, autoPrint) {
  var idsList = [];
  if (Array.isArray(loanIds)) {
    idsList = loanIds.map(function(v){ return parseInt(v, 10); }).filter(function(v){ return v > 0; });
  } else if (typeof loanIds === 'string') {
    idsList = loanIds.split(',').map(function(v){ return parseInt(v.trim(), 10); }).filter(function(v){ return v > 0; });
  } else {
    var num = parseInt(loanIds, 10);
    if (num > 0) idsList = [num];
  }
  if (idsList.length === 0) {
    alert('ID peminjaman tidak ditemukan untuk mencetak struk.');
    return;
  }
  var url = 'cetak_struk_peminjaman.php?ids=' + encodeURIComponent(idsList.join(',')) + (autoPrint ? '&autoprint=1' : '');
  window.open(url, '_blank');
}

function cetakStrukAktifUser(userId, autoPrint) {
  var uid = parseInt(userId, 10);
  if (!uid || uid <= 0) return;
  var url = 'cetak_struk_peminjaman.php?user_id=' + encodeURIComponent(uid) + '&active=1' + (autoPrint ? '&autoprint=1' : '');
  window.open(url, '_blank');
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
    .then(function(r) {
      return r.text().then(function(text) {
        try {
          return JSON.parse(text);
        } catch(e) {
          var titleMatch = text.match(/<title[^>]*>([^<]+)<\/title>/i);
          var snippet = titleMatch ? titleMatch[1].trim() : text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().substring(0, 160);
          throw new Error('Server error (HTTP ' + r.status + ')' + (snippet ? ': ' + snippet : ''));
        }
      });
    })
    .then(function(data) {
      prog.classList.remove('show'); btn.disabled = false;
      tampilHasilImport('resultAnggota', data);
      if (typeof muatAnggota === 'function' && data.berhasil > 0) {
        muatAnggota();
      }
    })
    .catch(function(err) {
      prog.classList.remove('show'); btn.disabled = false;
      var msg = (err && err.message) ? err.message : 'Gagal terhubung ke server.';
      tampilHasilImport('resultAnggota', { status: 'error', message: msg });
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
    .then(function(r) {
      return r.text().then(function(text) {
        try {
          return JSON.parse(text);
        } catch(e) {
          var titleMatch = text.match(/<title[^>]*>([^<]+)<\/title>/i);
          var snippet = titleMatch ? titleMatch[1].trim() : text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().substring(0, 160);
          throw new Error('Server error (HTTP ' + r.status + ')' + (snippet ? ': ' + snippet : ''));
        }
      });
    })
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
      var msg = (err && err.message) ? err.message : 'Gagal terhubung ke server.';
      tampilHasilImport('resultBuku', { status: 'error', message: msg });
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
    var defAvatar = "assets/default-avatar.svg";
    var foto = (a.foto_profil && a.foto_profil.trim() !== '') ? 'uploads/'+esc(a.foto_profil) : defAvatar;
    var badgeClass = a.role === 'admin' ? 'badge-primary' : (a.role === 'guru' ? 'badge-warning' : 'badge-success');
    var badge = '<span class="badge ' + badgeClass + '">' + a.role.toUpperCase() + '</span>';
    var infoClass = a.role === 'siswa' ? esc(a.jurusan) + ' - ' + esc(a.kelas) : esc(a.jurusan);
    
    var mCode = a.member_code || a.kode_anggota || (new Date().getFullYear() + '-' + String(a.id).padStart(6, '0'));
    var nisnText = a.nisn ? ('<span style="font-family:\'JetBrains Mono\',monospace;font-size:11px;color:#0284c7;font-weight:700">' + esc(mCode) + ' • NISN: ' + esc(a.nisn) + '</span>') : ('<span style="font-family:\'JetBrains Mono\',monospace;font-size:11px;color:#64748b">' + esc(mCode) + '</span>');
    html += '<tr>' +
      '<td><img src="'+foto+'" style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:1px solid #e2e8f0" onerror="this.src=\''+defAvatar+'\'"></td>' +
      '<td><div><strong>' + esc(a.username) + '</strong></div><div>' + nisnText + '</div></td>' +
      '<td>' + badge + '</td>' +
      '<td>' + infoClass + '</td>' +
      '<td style="text-align:right;white-space:nowrap">' +
        '<button class="btn btn-xs btn-outline" onclick="bukaKartuDariUser(' + a.id + ')" style="padding:4px 8px;font-size:11px;font-weight:700;color:#0284c7;border-color:#0284c7;margin-right:6px" title="Lihat Kartu & Barcode Siswa">🪪 Barcode</button>' +
        '<button class="btn btn-xs btn-danger" onclick="hapusAnggota(' + a.id + ', \'' + esc(a.username) + '\')">Hapus</button>' +
      '</td>' +
    '</tr>';
  });
  tbody.innerHTML = html;
}

function bukaKartuDariUser(id) {
  var user = null;
  if (typeof daftarAnggota !== 'undefined') {
    for (var i = 0; i < daftarAnggota.length; i++) {
      if (parseInt(daftarAnggota[i].id) === parseInt(id)) {
        user = daftarAnggota[i];
        break;
      }
    }
  }
  lihatKartuAnggota(user);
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
// KARTU ANGGOTA & BARCODE SISWA
// ============================================================
var currentKartuUserId = 0;

function lihatKartuAnggota(targetUser) {
  var r = targetUser ? (targetUser.role || 'siswa') : (localStorage.getItem("login") || 'siswa');
  var username = targetUser ? (targetUser.username || '') : (localStorage.getItem("userLogin") || 'Pengguna');
  var foto = targetUser ? (targetUser.foto_profil || '') : (localStorage.getItem("fotoProfil") || '');
  var jurusan = targetUser ? (targetUser.jurusan || '') : (localStorage.getItem("jurusan") || '');
  var kelas = targetUser ? (targetUser.kelas || '') : (localStorage.getItem("kelas") || '');
  var nisn = targetUser ? (targetUser.nisn || '') : (localStorage.getItem("nisn") || '');
  var userId = targetUser ? (targetUser.id || 1) : (parseInt(localStorage.getItem("userId")) || 1);
  currentKartuUserId = userId;

  var memberCode = (targetUser && (targetUser.member_code || targetUser.kode_anggota))
    ? (targetUser.member_code || targetUser.kode_anggota)
    : ((!targetUser && localStorage.getItem("memberCode")) || (new Date().getFullYear() + '-' + String(userId).padStart(6, '0')));
  
  var elNama = document.getElementById('kartuNama');
  var elPeran = document.getElementById('kartuPeran');
  var elId = document.getElementById('kartuId');
  var elNisn = document.getElementById('kartuNisn');
  var elTtl = document.getElementById('kartuTtl');
  var elTahun = document.getElementById('kartuTahun');
  var elJurusan = document.getElementById('kartuJurusan');
  var elModal = document.getElementById('modalKartuAnggota');

  if (elNama) elNama.textContent = username;
  if (elPeran) elPeran.textContent = r.toUpperCase();
  if (elId) elId.textContent = memberCode;
  if (elNisn) elNisn.textContent = nisn || '-';
  if (elTtl) {
    var tmpL = targetUser ? (targetUser.tempat_lahir || '') : '';
    var tglL = targetUser ? (targetUser.tanggal_lahir || '') : '';
    var ttlOut = '-';
    if (tglL && /^\d{4}-\d{2}-\d{2}$/.test(tglL)) {
      var bln = {'01':'Januari','02':'Februari','03':'Maret','04':'April','05':'Mei','06':'Juni','07':'Juli','08':'Agustus','09':'September','10':'Oktober','11':'November','12':'Desember'};
      var pts = tglL.split('-');
      var tglText = parseInt(pts[2], 10) + ' ' + (bln[pts[1]] || pts[1]) + ' ' + pts[0];
      ttlOut = tmpL ? (tmpL + ', ' + tglText) : tglText;
    } else if (tmpL) {
      ttlOut = tmpL;
    }
    elTtl.textContent = ttlOut;
  }
  if (elTahun) elTahun.textContent = new Date().getFullYear();

  if (elJurusan) {
    if (r === 'siswa') {
      elJurusan.textContent = kelas || jurusan || 'Umum';
    } else if (r === 'guru') {
      elJurusan.textContent = jurusan || 'Tenaga Pendidik';
    } else {
      elJurusan.textContent = 'Administrator';
    }
  }

  var avatarContainer = document.getElementById('kartuAvatar');
  if (avatarContainer) {
    if (foto && foto.trim() !== '') {
      avatarContainer.innerHTML = '<img src="uploads/' + esc(foto) + '" style="width:100%;height:100%;object-fit:cover">';
    } else {
      avatarContainer.innerHTML = '';
    }
  }

  // Generate Barcode Siswa (Code128)
  var bcSvg = document.getElementById('kartuBarcodeSvg');
  var bcText = document.getElementById('kartuBarcodeText');
  var barcodeVal = memberCode;
  if (bcText) bcText.textContent = barcodeVal;
  
  if (bcSvg && typeof JsBarcode !== 'undefined') {
    try {
      JsBarcode(bcSvg, barcodeVal, {
        format: "CODE128",
        width: 1.5,
        height: 46,
        displayValue: false,
        margin: 0
      });
    } catch(e) {
      console.warn("Gagal render JsBarcode:", e);
    }
  }

  // Generate QR Code Siswa
  var qrWrap = document.getElementById('kartuQrCodeWrap');
  if (qrWrap && typeof QRCode !== 'undefined') {
    qrWrap.innerHTML = '';
    try {
      new QRCode(qrWrap, {
        text: barcodeVal,
        width: 40,
        height: 40,
        colorDark: "#0f172a",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.M
      });
    } catch(e) {
      console.warn("Gagal render QRCode:", e);
    }
  }
  
  if (elModal) elModal.classList.add('show');
}

function cetakKartuSiswaSatuan() {
  if (currentKartuUserId > 0) {
    window.open('cetak_kartu_siswa.php?id=' + currentKartuUserId, '_blank');
  } else {
    window.open('cetak_kartu_siswa.php', '_blank');
  }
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
        btn.textContent = favoritIds.indexOf(bid) !== -1 ? '❤️' : '🤍';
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
        var btn = document.querySelector('.btn-favorit[data-buku-id="'+bukuId+'"]');
        if (btn) btn.textContent = d.action === 'added' ? '❤️' : '🤍';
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
var currentTarifDenda = 1000;

function muatDenda() {
  fetch('get_denda.php?filter=' + filterDendaAktif)
    .then(function(r){ return r.json(); })
    .then(function(d) {
      if (d.status !== 'success') return;
      dataDenda = d.data;
      setEl('totalDendaBelumLunas', 'Rp ' + d.total_belum_lunas.toLocaleString('id-ID'));
      setEl('jumlahKasusDenda', dataDenda.length);
      if (d.tarif_denda !== undefined) {
        currentTarifDenda = parseInt(d.tarif_denda) || 1000;
        var lblTarif = document.getElementById('labelTarifDenda');
        if (lblTarif) lblTarif.textContent = 'Rp ' + currentTarifDenda.toLocaleString('id-ID') + '/hari';
      }
      renderTabelDenda();
    }).catch(function(){});
}

function bukaModalAturTarifDenda() {
  var modal = document.getElementById('modalAturTarifDenda');
  if (!modal) return;
  modal.classList.add('show');
  var inp = document.getElementById('inputTarifDendaBaru');
  if (inp) {
    inp.value = currentTarifDenda || 1000;
    setTimeout(function() { inp.focus(); inp.select(); }, 150);
  }
}

function tutupModalAturTarifDenda() {
  var modal = document.getElementById('modalAturTarifDenda');
  if (modal) modal.classList.remove('show');
}

function setTarifDendaCepat(val) {
  var inp = document.getElementById('inputTarifDendaBaru');
  if (inp) inp.value = val;
}

function simpanTarifDenda() {
  var inp = document.getElementById('inputTarifDendaBaru');
  var val = parseInt(inp ? inp.value : 0);
  if (isNaN(val) || val < 0) {
    alert('Masukkan nominal tarif denda yang valid!');
    return;
  }
  var chk = document.getElementById('checkUpdateActiveLoans');
  var updateActive = (chk && chk.checked) ? 1 : 0;

  var fd = new FormData();
  fd.append('action', 'set_tarif');
  fd.append('tarif', val);
  fd.append('update_active', updateActive);
  fd.append('admin_token', 'smeksa_admin');

  fetch('lunas_denda.php', { method: 'POST', body: fd })
    .then(function(r){
      return r.text().then(function(t) {
        try {
          return JSON.parse(t);
        } catch (e) {
          throw new Error('Respon server bukan JSON: ' + (t.replace(/<[^>]*>/g, '').trim().substring(0, 200) || 'Error ' + r.status));
        }
      });
    })
    .then(function(d) {
      if (d.status === 'success') {
        tampilNotif(d.message, 'success');
        tutupModalAturTarifDenda();
        currentTarifDenda = val;
        var lblTarif = document.getElementById('labelTarifDenda');
        if (lblTarif) lblTarif.textContent = 'Rp ' + val.toLocaleString('id-ID') + '/hari';
        muatDenda();
      } else {
        alert(d.message || 'Gagal menyimpan tarif denda');
      }
    })
    .catch(function(err){
      alert('Gagal menyimpan tarif denda: ' + err.message);
    });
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
    var btnEdit = '<button class="btn btn-sm btn-outline" style="font-size:11px;margin-right:4px;border-color:#f59e0b;color:#d97706;background:#fffbeb;font-weight:700;padding:4px 9px;border-radius:5px" onclick="bukaModalEditDenda('+p.id+', '+parseInt(p.denda)+', \''+esc(p.username)+'\', \''+esc(p.judul_buku)+'\')">✏️ Edit Denda</button>';
    var btnLunas = !lunas
      ? '<button class="btn btn-sm" style="background:var(--success);color:#fff;border:none;font-size:11px;font-weight:700;padding:4px 9px;border-radius:5px" onclick="tandaiLunasDenda('+p.id+')">Tandai Lunas</button>'
      : '';
    var aksi = '<div style="display:flex;gap:4px;align-items:center">' + btnEdit + btnLunas + '</div>';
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

function bukaModalEditDenda(pinjamId, dendaSaatIni, username, judul) {
  var modal = document.getElementById('modalEditNominalDenda');
  if (!modal) return;
  modal.classList.add('show');

  var idEl = document.getElementById('editDendaPinjamId');
  if (idEl) idEl.value = pinjamId;

  var namaEl = document.getElementById('editDendaNama');
  if (namaEl) namaEl.textContent = username || '-';

  var judulEl = document.getElementById('editDendaJudul');
  if (judulEl) judulEl.textContent = judul || '-';

  var lamaEl = document.getElementById('editDendaLama');
  if (lamaEl) lamaEl.textContent = 'Rp ' + Number(dendaSaatIni || 0).toLocaleString('id-ID');

  var inp = document.getElementById('inputNominalDendaBaru');
  if (inp) {
    inp.value = dendaSaatIni || 0;
    setTimeout(function() { inp.focus(); inp.select(); }, 150);
  }
}

function tutupModalEditDenda() {
  var modal = document.getElementById('modalEditNominalDenda');
  if (modal) modal.classList.remove('show');
}

function setNominalDendaCepat(val) {
  var inp = document.getElementById('inputNominalDendaBaru');
  if (inp) inp.value = val;
}

function simpanEditNominalDenda() {
  var pinjamId = document.getElementById('editDendaPinjamId').value;
  var inp = document.getElementById('inputNominalDendaBaru');
  var nominal = parseInt(inp ? inp.value : 0);
  if (isNaN(nominal) || nominal < 0) {
    alert('Masukkan nominal denda yang valid (angka >= 0)!');
    return;
  }

  var fd = new FormData();
  fd.append('pinjam_id', pinjamId);
  fd.append('action', 'update_nominal');
  fd.append('nominal', nominal);
  fd.append('admin_token', 'smeksa_admin');

  fetch('lunas_denda.php', { method: 'POST', body: fd })
    .then(function(r){
      return r.text().then(function(t) {
        try {
          return JSON.parse(t);
        } catch (e) {
          throw new Error('Respon server bukan JSON: ' + (t.replace(/<[^>]*>/g, '').trim().substring(0, 200) || 'Error ' + r.status));
        }
      });
    })
    .then(function(d) {
      tampilNotif(d.message, d.status === 'success' ? 'success' : 'danger');
      tutupModalEditDenda();
      if (d.status === 'success') {
        if (typeof muatDenda === 'function') muatDenda();
      }
    })
    .catch(function(err){
      alert('Gagal memperbarui denda: ' + (err.message || err));
    });
}

function tandaiLunasDenda(pinjamId) {
  showModal('', 'Konfirmasi Pelunasan', 'Tandai denda ini sebagai sudah lunas?', function() {
    var fd = new FormData();
    fd.append('pinjam_id', pinjamId);
    fd.append('admin_token', 'smeksa_admin');
    fetch('lunas_denda.php', { method: 'POST', body: fd })
      .then(function(r){ return r.json(); })
      .then(function(d) {
        tampilNotif(d.message, d.status === 'success' ? 'success' : 'danger');
        if (d.status === 'success') muatDenda();
      }).catch(function(err){
        alert('Gagal memproses pelunasan: ' + err);
      });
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
        '<div class="book-cover">'+coverHtml+'</div>'+
        '<div class="book-body">'+
          '<div class="book-badge">'+esc(b.kategori||'Umum')+'</div>'+
          '<div class="book-title">'+esc(b.judul)+'</div>'+
          '<div class="book-author">'+esc(b.penulis)+'</div>'+
          '<div class="book-meta">'+
            '<span>'+( parseInt(b.jumlah_baca)||0)+' kali dibaca</span>'+
            stokBadge+
          '</div>'+
          '<div class="book-actions">'+
            '<button class="btn btn-primary btn-sm" style="font-weight:700" onclick="window.location.href=\'detail.php?id='+b.id+'\'">Detail</button>'+
            '<button class="btn btn-gold btn-sm" style="font-weight:700" onclick="bacaBuku(\''+esc(b.file_pdf)+'\','+b.id+')">Baca</button>'+
            btnPinjam+
            '<button class="btn btn-sm btn-favorit" data-buku-id="'+b.id+'" style="background:none;border:1.5px solid #e2ddd5;border-radius:8px;padding:4px 8px;cursor:pointer;font-size:16px" onclick="toggleFavorit('+b.id+',\''+esc(b.judul)+'\')" title="'+(isFav?'Hapus favorit':'Tambah favorit')+'">'+( isFav?'❤️':'🤍')+'</button>'+
            '<button class="btn btn-sm" style="background:#f3f4f6;color:var(--text);border:none;border-radius:8px;padding:4px 8px;cursor:pointer;font-size:12px" onclick="bukaModalUlasan('+b.id+',\''+esc(b.judul)+'\')">⭐ Ulasan</button>'+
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
  if (!preloader) return;
  
  var w = 0;
  var dismissed = false;
  var intv = setInterval(function() {
    w += Math.random() * 20;
    if (w > 90) w = 90;
    if (prog) prog.style.width = w + "%";
  }, 80);

  function dismissPreloader() {
    if (dismissed) return;
    dismissed = true;
    clearInterval(intv);
    if (prog) prog.style.width = "100%";
    setTimeout(function() {
      if (preloader) {
        preloader.classList.add("hide");
        setTimeout(function() { 
          if (preloader && preloader.parentNode) preloader.parentNode.removeChild(preloader);
        }, 500);
      }
    }, 300);
  }

  if (document.readyState === "complete") {
    dismissPreloader();
  } else {
    window.addEventListener("load", dismissPreloader);
    // Hard fallback: dalam 1.2 detik preloader DIJAMIN hilang agar tidak pernah stuck di logo
    setTimeout(dismissPreloader, 1200);
  }
});

// ============================================================
// 14. SISTEM SCANNER SIRKULASI & BARCODE / QR CODE WORKSTATION
// ============================================================
var dashScanMode = 'kembali';
var kioskScanMode = 'kembali';
var dashHtml5QrCode = null;
var kioskHtml5QrCode = null;
var kioskAudioEnabled = true;
var currentKioskBook = null;
var currentKioskMember = null;
var currentKioskActiveLoan = null;
var kioskBatchBooks = []; // Keranjang peminjaman batch (bisa lebih dari 3 buku dalam 1 transaksi)
var kioskReturnBatch = []; // Keranjang pengembalian batch (bisa lebih dari 3 buku dalam 1 transaksi)

// ---- Web Audio API Synthesizer (Tanpa file eksternal) ----
function playBeep(type) {
  if (!kioskAudioEnabled) return;
  try {
    var AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) return;
    var ctx = new AudioContext();
    var osc = ctx.createOscillator();
    var gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);

    if (type === 'success') {
      osc.frequency.setValueAtTime(880, ctx.currentTime); // A5
      gain.gain.setValueAtTime(0.2, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.15);
      osc.start(ctx.currentTime);
      osc.stop(ctx.currentTime + 0.15);
    } else if (type === 'return') {
      osc.frequency.setValueAtTime(659.25, ctx.currentTime); // E5
      osc.frequency.setValueAtTime(1046.5, ctx.currentTime + 0.1); // C6
      gain.gain.setValueAtTime(0.25, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.25);
      osc.start(ctx.currentTime);
      osc.stop(ctx.currentTime + 0.25);
    } else if (type === 'error') {
      osc.type = 'sawtooth';
      osc.frequency.setValueAtTime(220, ctx.currentTime);
      gain.gain.setValueAtTime(0.3, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.25);
      osc.start(ctx.currentTime);
      osc.stop(ctx.currentTime + 0.25);
    }
  } catch (e) {
    console.warn('AudioContext beep error:', e);
  }
}

function toggleKioskAudio() {
  kioskAudioEnabled = !kioskAudioEnabled;
  var btn = document.getElementById('btnKioskAudio');
  if (btn) {
    btn.textContent = kioskAudioEnabled ? 'Suara ON' : 'Suara OFF';
    btn.style.color = kioskAudioEnabled ? '#0284c7' : '#64748b';
  }
}

// ------------------------------------------------------------
// DASHBOARD SCANNER WIDGET LOGIC
// ------------------------------------------------------------
function setDashScanMode(mode) {
  dashScanMode = mode;
  var btnK = document.getElementById('btnDashModeKembali');
  var btnP = document.getElementById('btnDashModePinjam');
  var inp = document.getElementById('dashScanInput');

  if (mode === 'kembali') {
    if (btnK) { btnK.className = 'btn btn-primary'; btnK.style.fontSize = '12px'; }
    if (btnP) { btnP.className = 'btn btn-outline'; btnP.style.fontSize = '12px'; }
    if (inp) inp.placeholder = 'Arahkan scanner ke Barcode buku untuk PENGEMBALIAN CEPAT (contoh: BK-000150)...';
  } else {
    if (btnK) { btnK.className = 'btn btn-outline'; btnK.style.fontSize = '12px'; }
    if (btnP) { btnP.className = 'btn btn-primary'; btnP.style.fontSize = '12px'; }
    if (inp) inp.placeholder = 'Arahkan scanner ke Barcode buku untuk PEMINJAMAN CEPAT...';
  }
  var resBox = document.getElementById('dashScanResult');
  if (resBox) resBox.style.display = 'none';
}

function getScannerSupportedFormats() {
  if (typeof Html5QrcodeSupportedFormats !== 'undefined') {
    return [
      Html5QrcodeSupportedFormats.QR_CODE,
      Html5QrcodeSupportedFormats.CODE_128,
      Html5QrcodeSupportedFormats.CODE_39,
      Html5QrcodeSupportedFormats.EAN_13,
      Html5QrcodeSupportedFormats.EAN_8,
      Html5QrcodeSupportedFormats.UPC_A,
      Html5QrcodeSupportedFormats.UPC_E,
      Html5QrcodeSupportedFormats.CODABAR,
      Html5QrcodeSupportedFormats.ITF
    ];
  }
  return undefined;
}

function toggleDashCamera() {
  var box = document.getElementById('dashCameraBox');
  var btn = document.getElementById('btnDashCam');
  if (!box) return;

  if (box.style.display === 'none' || box.style.display === '') {
    box.style.display = 'block';
    if (btn) btn.innerHTML = 'Tutup Kamera';

    if (typeof Html5Qrcode === 'undefined') {
      alert('Library Html5Qrcode belum selesai dimuat. Harap periksa koneksi internet atau gunakan tombol "Ambil Foto Barcode".');
      box.style.display = 'none';
      if (btn) btn.innerHTML = 'Buka Kamera';
      return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      if (window.isSecureContext === false && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
        alert('Browser memblokir kamera di HTTP biasa (IP LAN). Buka melalui http://localhost:8000 atau http://localhost/perpustakaan, ATAU gunakan tombol "Foto Kamera HP".');
      } else {
        alert('Browser tidak mendukung video stream langsung. Silakan gunakan tombol "Foto Kamera HP".');
      }
      box.style.display = 'none';
      if (btn) btn.innerHTML = 'Buka Kamera';
      return;
    }

    if (!dashHtml5QrCode) {
      dashHtml5QrCode = new Html5Qrcode('dashCameraPreview', {
        formatsToSupport: getScannerSupportedFormats(),
        verbose: false
      });
    }

    var config = {
      fps: 15,
      qrbox: function(w, h) {
        var min = Math.min(w, h);
        return { width: Math.floor(min * 0.88), height: Math.floor(min * 0.58) };
      },
      aspectRatio: 1.333334
    };

    var onScan = function(decodedText) {
      playBeep('success');
      var inp = document.getElementById('dashScanInput');
      if (inp) inp.value = decodedText;
      prosesScanInputDash();
      toggleDashCamera(); // Tutup setelah deteksi
    };

    // Jalankan kamera dengan fallback berurutan
    dashHtml5QrCode.start({ facingMode: "environment" }, config, onScan, function(){})
      .catch(function(errEnv) {
        console.warn('FacingMode environment gagal di dashboard, coba user...', errEnv);
        return dashHtml5QrCode.start({ facingMode: "user" }, config, onScan, function(){});
      })
      .catch(function(errUser) {
        console.warn('FacingMode user gagal di dashboard, coba deteksi list kamera...', errUser);
        return Html5Qrcode.getCameras().then(function(cameras) {
          if (cameras && cameras.length > 0) {
            return dashHtml5QrCode.start(cameras[0].id, config, onScan, function(){});
          }
          throw new Error('Tidak ada kamera yang dapat dibuka.');
        });
      })
      .catch(function(errFinal) {
        console.error('Gagal mengakses kamera dash:', errFinal);
        var msg = 'Gagal mengakses kamera.';
        if (errFinal.name === 'NotAllowedError' || (errFinal.message && errFinal.message.toLowerCase().indexOf('permission') !== -1)) {
          msg = 'Izin kamera ditolak. Harap izinkan akses kamera di ikon gembok pada address bar browser Anda (pilih Allow/Izinkan).';
        } else if (errFinal.name === 'NotFoundError') {
          msg = 'Kamera tidak ditemukan. Gunakan tombol "Ambil Foto Barcode (Kamera HP)".';
        } else if (errFinal.name === 'NotReadableError') {
          msg = 'Kamera sedang digunakan oleh aplikasi lain (misal Zoom, Meet, atau kamera lain).';
        } else {
          msg += ' ' + (errFinal.message || '');
        }
        alert(msg);
        box.style.display = 'none';
        if (btn) btn.innerHTML = 'Buka Kamera';
      });
  } else {
    if (dashHtml5QrCode) {
      dashHtml5QrCode.stop().then(function() {
        dashHtml5QrCode.clear();
      }).catch(function(){});
    }
    box.style.display = 'none';
    if (btn) btn.innerHTML = 'Buka Kamera';
  }
}

function scanFromFileDash(e) {
  var file = e.target.files && e.target.files[0];
  if (!file) return;

  if (typeof Html5Qrcode === 'undefined') {
    alert('Library Html5Qrcode belum selesai dimuat.');
    return;
  }

  if (!dashHtml5QrCode) {
    dashHtml5QrCode = new Html5Qrcode('dashCameraPreview', {
      formatsToSupport: getScannerSupportedFormats()
    });
  }

  dashHtml5QrCode.scanFile(file, false)
    .then(function(decodedText) {
      playBeep('success');
      var inp = document.getElementById('dashScanInput');
      if (inp) inp.value = decodedText;
      prosesScanInputDash();
    })
    .catch(function(err) {
      alert('Tidak dapat mendeteksi Barcode atau QR Code dari gambar ini. Pastikan gambar jelas dan tidak buram.');
    })
    .finally(function() {
      e.target.value = '';
    });
}

function prosesScanInputDash() {
  var inp = document.getElementById('dashScanInput');
  if (!inp) return;
  var code = inp.value.trim();
  if (!code) {
    alert('Masukkan atau scan barcode buku atau kartu siswa terlebih dahulu!');
    return;
  }

  var resBox = document.getElementById('dashScanResult');
  if (resBox) {
    resBox.style.display = 'block';
    resBox.innerHTML = '<div style="text-align:center;padding:12px;color:#0284c7">🔍 Memverifikasi kode <strong>' + esc(code) + '</strong>...</div>';
  }

  // Jika kode adalah Barcode Siswa (format 2026-000001 / 2027-000001 atau format lama MBR-)
  if (/^(20\d{2}-\d{5,}|MBR-\d+)$/i.test(code)) {
    handleScanMemberDash(code);
    return;
  }

  fetch('api_scanner.php?action=lookup_book&code=' + encodeURIComponent(code))
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.status !== 'success') {
        // Coba periksa apakah kode adalah NISN atau Username Siswa
        fetch('api_scanner.php?action=lookup_member&code=' + encodeURIComponent(code))
          .then(function(rMem){ return rMem.json(); })
          .then(function(dMem) {
            if (dMem.status === 'success') {
              handleScanMemberDash(code, dMem.member);
            } else {
              playBeep('error');
              if (resBox) {
                resBox.innerHTML = '<div style="color:#ef4444;font-weight:600">❌ ' + esc(data.message) + '</div>';
              }
            }
          })
          .catch(function() {
            playBeep('error');
            if (resBox) {
              resBox.innerHTML = '<div style="color:#ef4444;font-weight:600">❌ ' + esc(data.message) + '</div>';
            }
          });
        return;
      }

      playBeep('success');
      var b = data.book;
      var loan = data.active_loan;
      var html = '';

      var activeCode = b.is_copy_scan ? b.scanned_copy_barcode : b.barcode_code;
      var copyBadge = b.is_copy_scan 
        ? '<span class="pill" style="background:#0284c7;color:#fff;font-weight:700;font-size:11px;margin-left:6px">Salinan #' + b.scanned_copy_number + ' (' + esc(b.scanned_copy_barcode) + ')</span>' 
        : '';

      if (dashScanMode === 'kembali') {
        if (!loan) {
          var noLoanMsg = b.is_copy_scan
            ? '<strong>Salinan di Rak:</strong> Salinan #' + b.scanned_copy_number + ' ("<em>' + esc(b.judul) + '</em>" • ' + esc(b.scanned_copy_barcode) + ') sedang tidak dipinjam. Salinan ini sudah tersedia di perpustakaan.'
            : '<strong>Buku di Rak:</strong> Buku "<em>' + esc(b.judul) + '</em>" (' + b.barcode_code + ') sedang tidak dipinjam. Tidak perlu dikembalikan.';
          html = '<div style="background:#fef3c7;border:1px solid #fde047;border-radius:8px;padding:12px;color:#92400e;display:flex;align-items:center;gap:12px">' +
                 '<span style="font-size:24px">ℹ️</span>' +
                 '<div>' + noLoanMsg + '</div>' +
                 '</div>';
        } else {
          var lateInfo = loan.days_late > 0 
            ? '<span style="color:#ef4444;font-weight:700">Terlambat ' + loan.days_late + ' hari (Denda: Rp ' + Number(loan.fine_amount).toLocaleString('id-ID') + ')</span>'
            : '<span style="color:#10b981;font-weight:700">Tepat Waktu (Tidak Ada Denda)</span>';

          html = '<div style="display:flex;flex-direction:column;gap:14px">' +
                 '  <div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap">' +
                 '    <div style="display:flex;gap:14px;align-items:center">' +
                 '      <div style="width:48px;height:48px;border-radius:10px;background:#e0f2fe;color:#0284c7;display:flex;align-items:center;justify-content:center;font-size:24px">📖</div>' +
                 '      <div>' +
                 '        <div style="font-size:11px;font-weight:700;color:#0369a1">' + activeCode + copyBadge + ' • ' + esc(b.call_number || '') + '</div>' +
                 '        <div style="font-size:15px;font-weight:800;color:#0f172a">' + esc(b.judul) + '</div>' +
                 '        <div style="font-size:12px;color:#64748b;margin-top:2px">Peminjam Terdaftar: <strong>' + esc(loan.username) + '</strong> ' + (loan.nisn ? ('(NISN: ' + esc(loan.nisn) + ')') : '') + ' • ' + lateInfo + '</div>' +
                 '      </div>' +
                 '    </div>' +
                 '  </div>' +
                 '  <div style="display:flex;gap:12px;align-items:flex-end;background:#f8fafc;padding:12px;border-radius:8px;border:1.5px solid #bae6fd;flex-wrap:wrap">' +
                 '    <div style="flex:1;min-width:240px">' +
                 '      <label style="display:block;font-size:11px;font-weight:700;color:#0369a1;margin-bottom:4px">Nama atau NISN Siswa yang Mengembalikan:</label>' +
                 '      <div style="display:flex;gap:8px;align-items:center">' +
                 '        <input type="text" id="dashReturnerScan" value="' + esc(loan.username) + '" placeholder="Scan kartu siswa atau ketik Nama / NISN pengembali..." style="flex:1;padding:10px 14px;border:1.5px solid #cbd5e1;border-radius:6px;font-size:13px" onkeydown="if(event.key===\'Enter\')eksekusiDashQuickReturn(\'' + esc(activeCode) + '\')">' +
                 '        <button type="button" class="btn btn-outline" onclick="bukaModalTemukanSiswa(\'dashReturnerScan\')" style="white-space:nowrap;padding:10px 14px;border-color:#0284c7;color:#0284c7;background:#f0f9ff;font-weight:700;display:inline-flex;align-items:center;gap:6px" title="Cari data siswa dari daftar">🔍 Temukan Siswa</button>' +
                 '      </div>' +
                 '    </div>' +
                 '    <button class="btn btn-primary" onclick="eksekusiDashQuickReturn(\'' + esc(activeCode) + '\')" style="padding:10px 22px;font-weight:700">✓ Konfirmasi Pengembalian</button>' +
                 '  </div>' +
                 '</div>';
        }
      } else {
        // Mode Pinjam
        if (b.is_copy_scan && loan) {
          html = '<div style="background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:14px;color:#991b1b;display:flex;align-items:center;gap:12px">' +
                 '<span style="font-size:24px">⚠️</span>' +
                 '<div>' +
                 '  <div style="font-weight:800;font-size:14px">Salinan Ini Sudah Dipinjam</div>' +
                 '  <div style="margin-top:2px">Salinan #' + b.scanned_copy_number + ' (<strong>' + esc(b.scanned_copy_barcode) + '</strong>) dari buku "<em>' + esc(b.judul) + '</em>" sedang dipinjam oleh <strong>' + esc(loan.username) + '</strong>.</div>' +
                 '  <div style="font-size:12px;margin-top:4px;color:#7f1d1d">Silakan gunakan dan scan salinan/eksemplar lain yang tersedia di rak. (Total stok: ' + b.stok + ')</div>' +
                 '</div>' +
                 '</div>';
        } else if (parseInt(b.stok) <= 0) {
          html = '<div style="background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:12px;color:#991b1b">' +
                 '❌ Stok buku "' + esc(b.judul) + '" habis (0 eksemplar). Tidak dapat dipinjam.' +
                 '</div>';
        } else {
          html = '<div style="display:flex;flex-direction:column;gap:12px">' +
                 '  <div style="display:flex;gap:12px;align-items:center">' +
                 '    <div style="width:40px;height:40px;border-radius:8px;background:#e0f2fe;color:#0284c7;display:flex;align-items:center;justify-content:center;font-size:20px">📖</div>' +
                 '    <div>' +
                 '      <div style="font-size:14px;font-weight:700">' + esc(b.judul) + ' ' + copyBadge + ' <span class="pill" style="background:#d1fae5;color:#065f46">Stok: ' + b.stok + '</span></div>' +
                 '      <div style="font-size:11px;color:#64748b">' + activeCode + ' • ' + esc(b.penulis) + '</div>' +
                 '    </div>' +
                 '  </div>' +
                 '  <div style="background:#f8fafc;padding:12px;border-radius:8px;border:1.5px solid #bae6fd">' +
                 '    <label style="display:block;font-size:11px;font-weight:700;color:#0369a1;margin-bottom:6px">Nama Lengkap atau NISN Siswa Peminjam:</label>' +
                 '    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">' +
                 '      <input type="text" id="dashMemberScan" placeholder="Scan kartu siswa / ketik NISN atau Nama Siswa..." style="flex:1;min-width:200px;padding:10px 14px;border:1.5px solid #cbd5e1;border-radius:6px;font-size:13px" onkeydown="if(event.key===\'Enter\')eksekusiDashQuickLoan(\'' + esc(activeCode) + '\')">' +
                 '      <button type="button" class="btn btn-outline" onclick="bukaModalTemukanSiswa(\'dashMemberScan\')" style="white-space:nowrap;padding:10px 14px;border-color:#0284c7;color:#0284c7;background:#f0f9ff;font-weight:700;display:inline-flex;align-items:center;gap:6px" title="Cari data siswa dari database">🔍 Temukan Siswa</button>' +
                 '      <button class="btn btn-primary" onclick="eksekusiDashQuickLoan(\'' + esc(activeCode) + '\')" style="padding:10px 20px;font-weight:700">Pinjamkan Buku</button>' +
                 '    </div>' +
                 '  </div>' +
                 '</div>';
        }
      }

      if (resBox) resBox.innerHTML = html;
    })
    .catch(function(err) {
      if (resBox) resBox.innerHTML = '<div style="color:#ef4444">Error koneksi: ' + err + '</div>';
    });
}

function eksekusiDashQuickReturn(bookCode) {
  var retInp = document.getElementById('dashReturnerScan');
  var returnerCode = retInp ? retInp.value.trim() : '';

  var fd = new FormData();
  fd.append('action', 'quick_return');
  fd.append('book_code', bookCode);
  if (returnerCode) {
    fd.append('returner_code', returnerCode);
  }

  fetch('api_scanner.php', { method: 'POST', body: fd })
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.status === 'success') {
        playBeep('return');
        var resBox = document.getElementById('dashScanResult');
        if (resBox) {
          resBox.innerHTML = '<div style="background:#d1fae5;border:1px solid #a7f3d0;border-radius:8px;padding:14px;color:#065f46;display:flex;align-items:center;gap:12px">' +
                             '<span style="font-size:28px">✅</span>' +
                             '<div>' +
                             '  <div style="font-weight:800;font-size:14px">' + esc(data.message) + '</div>' +
                             '  <div style="font-size:12px;margin-top:2px">Buku: <strong>' + esc(data.details.book_title) + '</strong> | Peminjam: ' + esc(data.details.borrower) + ' | Pengembali: <strong>' + esc(data.details.returner) + '</strong> | ' + (data.details.fine > 0 ? ('Denda: ' + data.details.fine_formatted) : 'Bebas Denda') + '</div>' +
                             '</div>' +
                             '</div>';
        }
        var inp = document.getElementById('dashScanInput');
        if (inp) inp.value = '';
        tambahLogScanner('Kembali', bookCode, data.details.book_title, data.details.returner || data.details.borrower, data.details.fine > 0 ? ('Denda ' + data.details.fine_formatted) : 'Tepat Waktu');
        // Refresh data buku & peminjaman secara realtime
        if (typeof muatDataBuku === 'function') muatDataBuku();
        if (typeof muatDataPeminjaman === 'function') muatDataPeminjaman();
        if (typeof updateStatPeminjaman === 'function') updateStatPeminjaman();
      } else {
        playBeep('error');
        alert(data.message);
      }
    })
    .catch(function(err) {
      playBeep('error');
      alert('Gagal memproses pengembalian: ' + err);
    });
}

function eksekusiDashQuickLoan(bookCode) {
  var memInp = document.getElementById('dashMemberScan');
  var memberCode = memInp ? memInp.value.trim() : '';
  if (!memberCode) {
    alert('Masukkan Nama Siswa atau NISN yang meminjam buku!');
    return;
  }

  var fd = new FormData();
  fd.append('action', 'quick_loan');
  fd.append('book_code', bookCode);
  fd.append('member_code', memberCode);
  fd.append('duration_days', 7);

  fetch('api_scanner.php', { method: 'POST', body: fd })
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.status === 'success') {
        playBeep('success');
        var loanId = (data.loan && data.loan.id) ? data.loan.id : (data.loan_id || 0);
        var resBox = document.getElementById('dashScanResult');
        if (resBox) {
          resBox.innerHTML = '<div style="background:#d1fae5;border:1px solid #a7f3d0;border-radius:8px;padding:14px;color:#065f46;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">' +
                             '<div style="display:flex;align-items:center;gap:12px">' +
                             '  <span style="font-size:28px">🎉</span>' +
                             '  <div>' +
                             '    <div style="font-weight:800;font-size:14px">' + esc(data.message) + '</div>' +
                             '    <div style="font-size:12px;margin-top:2px">Buku: <strong>' + esc(data.loan.book_title) + '</strong> | Dipinjam oleh: <strong>' + esc(data.loan.borrower) + '</strong> (NISN: ' + esc(data.loan.nisn || '-') + ') | Jatuh tempo: ' + data.loan.due_date + '</div>' +
                             '  </div>' +
                             '</div>' +
                             (loanId ? ('<button type="button" class="btn btn-sm" onclick="cetakStrukPeminjaman(' + loanId + ', true)" style="background:#0369a1;color:#fff;border:none;font-weight:700;padding:8px 14px;border-radius:8px;cursor:pointer;white-space:nowrap">🖨️ Cetak Struk</button>') : '') +
                             '</div>';
        }
        var inp = document.getElementById('dashScanInput');
        if (inp) inp.value = '';
        tambahLogScanner('Pinjam', bookCode, data.loan.book_title, data.loan.borrower, 'Jatuh Tempo ' + data.loan.due_date, loanId);
        if (typeof muatDataBuku === 'function') muatDataBuku();
        if (typeof muatDataPeminjaman === 'function') muatDataPeminjaman();
        if (typeof updateStatPeminjaman === 'function') updateStatPeminjaman();
      } else {
        playBeep('error');
        alert(data.message);
      }
    })
    .catch(function(err) {
      playBeep('error');
      alert('Gagal memproses pengembalian: ' + err);
    });
}

function handleScanMemberDash(code, preloadedMember) {
  var resBox = document.getElementById('dashScanResult');
  if (preloadedMember) {
    renderScanMemberDashResult(preloadedMember);
    return;
  }

  fetch('api_scanner.php?action=lookup_member&code=' + encodeURIComponent(code))
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.status === 'success') {
        playBeep('success');
        renderScanMemberDashResult(data.member);
      } else {
        playBeep('error');
        if (resBox) {
          resBox.innerHTML = '<div style="color:#ef4444;font-weight:600">❌ ' + esc(data.message) + '</div>';
        }
      }
    })
    .catch(function(err) {
      if (resBox) resBox.innerHTML = '<div style="color:#ef4444">Error koneksi: ' + err + '</div>';
    });
}

function renderScanMemberDashResult(m) {
  playBeep('success');
  var resBox = document.getElementById('dashScanResult');
  if (!resBox) return;

  var kelasJurusan = [m.kelas, m.jurusan].filter(Boolean).join(' - ') || 'Umum';
  var html = '<div style="display:flex;flex-direction:column;gap:12px">' +
             '  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">' +
             '    <div style="display:flex;align-items:center;gap:12px">' +
             '      <div style="width:46px;height:46px;border-radius:50%;background:#0284c7;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:18px;border:2px solid #bae6fd">' + esc(m.username.charAt(0).toUpperCase()) + '</div>' +
             '      <div>' +
             '        <div style="font-size:11px;font-weight:700;color:#0369a1">' + m.member_code + (m.nisn ? (' • NISN: ' + esc(m.nisn)) : '') + ' • <span class="pill pill-gold" style="font-size:9px">' + esc(m.role).toUpperCase() + '</span></div>' +
             '        <div style="font-size:15px;font-weight:800;color:#0f172a">' + esc(m.username) + ' <span style="font-size:12px;color:#64748b;font-weight:500">(' + esc(kelasJurusan) + ')</span></div>' +
             '        <div style="font-size:11px;color:#0284c7;font-weight:600;margin-top:2px">Pinjaman Aktif: ' + m.active_loans_count + ' / ' + m.loan_limit + ' buku (Sisa kuota: ' + Math.max(0, m.loan_limit - m.active_loans_count) + ' buku)</div>' +
             '      </div>' +
             '    </div>' +
             '    <button class="btn btn-outline btn-xs" onclick="adminNav(\'scanner\')" style="border-color:#0284c7;color:#0284c7;font-weight:700">Buka Workstation Scanner (Multi-Buku)</button>' +
             '  </div>';

  if (dashScanMode === 'kembali') {
    if (m.active_loans && m.active_loans.length > 0) {
      var loanIds = m.active_loans.map(function(l){ return l.id; });
      var totalDenda = 0;
      m.active_loans.forEach(function(l){ totalDenda += (parseInt(l.fine_amount) || 0); });

      html += '  <div style="background:#f8fafc;padding:12px;border-radius:10px;border:1.5px solid #bae6fd">' +
              '    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;flex-wrap:wrap">' +
              '      <strong style="font-size:13px;color:#0369a1">Daftar Buku Pinjaman Aktif (' + m.active_loans.length + ' Buku)</strong>' +
              '      <div style="display:flex;align-items:center;gap:8px">' +
              '        <span style="font-size:12px;font-weight:700;color:' + (totalDenda > 0 ? '#ef4444' : '#10b981') + '">' + (totalDenda > 0 ? ('Total Denda: Rp ' + totalDenda.toLocaleString('id-ID')) : 'Tepat Waktu') + '</span>' +
              '        <button type="button" class="btn btn-xs" onclick="cetakStrukPeminjaman(\'' + loanIds.join(',') + '\')" style="background:#0284c7;color:#fff;border:none;font-weight:700;padding:4px 10px;border-radius:6px;cursor:pointer">🖨️ Cetak Struk</button>' +
              '      </div>' +
              '    </div>' +
              '    <div style="display:flex;flex-direction:column;gap:6px;max-height:160px;overflow-y:auto">';
      
      m.active_loans.forEach(function(l) {
        var lateText = l.fine_amount > 0 ? ('<span style="color:#ef4444;font-weight:700">Terlambat ' + l.days_late + ' hari (Denda: Rp ' + Number(l.fine_amount).toLocaleString('id-ID') + ')</span>') : '<span style="color:#10b981">Tepat Waktu</span>';
        html += '      <div style="display:flex;justify-content:space-between;align-items:center;background:#fff;border:1px solid #e2e8f0;border-radius:6px;padding:6px 10px;font-size:12px">' +
                '        <div><strong>' + esc(l.judul_buku) + '</strong> <span style="font-size:11px;color:#64748b">(' + l.barcode_code + ')</span></div>' +
                '        <div style="font-size:11px">' + lateText + '</div>' +
                '      </div>';
      });

      html += '    </div>' +
              '    <div style="margin-top:10px;text-align:right">' +
              '      <button class="btn btn-primary" onclick=\'eksekusiDashBatchReturn(' + JSON.stringify(loanIds) + ', "' + esc(m.username).replace(/"/g, '&quot;') + '")\' style="padding:10px 20px;font-weight:700">' +
              '        ✓ Kembalikan Semua (' + m.active_loans.length + ' Buku Sekaligus dalam 1 Transaksi)' +
              '      </button>' +
              '    </div>' +
              '  </div>';
    } else {
      html += '  <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px;color:#166534;font-size:13px">' +
              '    ℹ️ Siswa <strong>' + esc(m.username) + '</strong> tidak memiliki buku pinjaman aktif saat ini.' +
              '  </div>';
    }
  } else {
    // Mode Pinjam
    html += '  <div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;padding:12px;font-size:13px;color:#0369a1">' +
            '    Siswa <strong>' + esc(m.username) + '</strong> siap meminjam. Sekarang arahkan scanner ke Barcode buku yang ingin dipinjam (bisa lebih dari 3 buku).' +
            '  </div>';
  }

  html += '</div>';
  resBox.innerHTML = html;
}

function eksekusiDashBatchReturn(loanIds, returnerName) {
  if (!loanIds || loanIds.length === 0) return;

  var fd = new FormData();
  fd.append('action', 'batch_return');
  fd.append('items', JSON.stringify(loanIds));
  if (returnerName) fd.append('returner_code', returnerName);

  fetch('api_scanner.php', { method: 'POST', body: fd })
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.status === 'success') {
        playBeep('return');
        var resBox = document.getElementById('dashScanResult');
        if (resBox) {
          resBox.innerHTML = '<div style="background:#d1fae5;border:1px solid #a7f3d0;border-radius:8px;padding:14px;color:#065f46;display:flex;align-items:center;gap:12px">' +
                             '<span style="font-size:28px">✅</span>' +
                             '<div>' +
                             '  <div style="font-weight:800;font-size:14px">' + esc(data.message) + '</div>' +
                             '  <div style="font-size:12px;margin-top:2px">Siswa: <strong>' + esc(data.returner) + '</strong> | Jumlah: ' + data.count + ' Buku | Total Denda: ' + data.total_fine_formatted + '</div>' +
                             '</div>' +
                             '</div>';
        }
        var inp = document.getElementById('dashScanInput');
        if (inp) inp.value = '';
        if (data.details && data.details.length > 0) {
          data.details.forEach(function(d) {
            tambahLogScanner('Kembali', 'BK-' + String(d.book_id).padStart(6, '0'), d.book_title, data.returner, d.fine > 0 ? ('Denda ' + d.fine_formatted) : 'Tepat Waktu');
          });
        }
        if (typeof muatDataBuku === 'function') muatDataBuku();
        if (typeof muatDataPeminjaman === 'function') muatDataPeminjaman();
        if (typeof updateStatPeminjaman === 'function') updateStatPeminjaman();
      } else {
        playBeep('error');
        alert(data.message);
      }
    })
    .catch(function(err) {
      playBeep('error');
      alert('Gagal memproses pengembalian: ' + err);
    });
}

// ------------------------------------------------------------
// FULL KIOSK WORKSTATION SCANNER (#sp-scanner)
// ------------------------------------------------------------
function setKioskMode(mode) {
  kioskScanMode = mode;
  var btnK = document.getElementById('btnKioskModeKembali');
  var btnP = document.getElementById('btnKioskModePinjam');
  var badge = document.getElementById('kioskModeBadge');
  var memGrp = document.getElementById('kioskMemberInputGroup');
  var retGrp = document.getElementById('kioskReturnerInputGroup');
  var btnSub = document.getElementById('btnKioskSubmit');

  currentKioskBook = null;
  currentKioskMember = null;
  currentKioskActiveLoan = null;
  kioskBatchBooks = [];
  kioskReturnBatch = [];

  resetKioskBookCard();
  resetKioskMemberCard();
  hideKioskAlert();

  if (mode === 'kembali') {
    if (btnK) { btnK.className = 'btn btn-primary'; }
    if (btnP) { btnP.className = 'btn btn-outline'; }
    if (badge) { badge.textContent = 'MODE PENGEMBALIAN (MULTI-BUKU)'; badge.style.background = '#e0f2fe'; badge.style.color = '#0369a1'; }
    if (memGrp) memGrp.style.display = 'none';
    if (retGrp) retGrp.style.display = 'block';
    if (btnSub) { btnSub.disabled = true; btnSub.textContent = 'Scan Barcode Buku atau Scan Kartu Siswa...'; }
  } else {
    if (btnK) { btnK.className = 'btn btn-outline'; }
    if (btnP) { btnP.className = 'btn btn-primary'; }
    if (badge) { badge.textContent = 'MODE PEMINJAMAN (MULTI-BUKU)'; badge.style.background = '#fef3c7'; badge.style.color = '#92400e'; }
    if (memGrp) memGrp.style.display = 'block';
    if (retGrp) retGrp.style.display = 'none';
    if (btnSub) { btnSub.disabled = true; btnSub.textContent = 'Scan / Masukkan Siswa, lalu Scan Buku-Buku...'; }
  }
}

function resetKioskBookCard() {
  var c = document.getElementById('kioskBookCard');
  if (c) {
    if (kioskScanMode === 'pinjam') {
      c.innerHTML = '<div style="font-weight:700;font-size:14px;color:#0369a1;margin-bottom:4px">📚 Keranjang Peminjaman Siap</div>' +
                    '<div style="font-size:12px;color:#64748b">Scan kartu barcode siswa, lalu scan barcode buku-buku yang akan dipinjam (<strong>bisa lebih dari 3 buku</strong> dalam satu kali konfirmasi transaksi).</div>';
    } else {
      c.innerHTML = '<div style="font-weight:700;font-size:14px;color:#0369a1;margin-bottom:4px">🔄 Pengembalian Buku Siap</div>' +
                    '<div style="font-size:12px;color:#64748b">Scan barcode buku-buku atau scan barcode kartu siswa untuk memuat daftar pinjaman (<strong>bisa lebih dari 3 buku</strong> dalam satu kali konfirmasi transaksi).</div>';
    }
    c.style.border = '1.5px dashed #cbd5e1';
    c.style.background = '#f8fafc';
  }
}

function resetKioskMemberCard() {
  var c = document.getElementById('kioskMemberCard');
  if (c) {
    c.style.display = 'none';
    c.innerHTML = '';
  }
}

function showKioskAlert(msg, type) {
  var box = document.getElementById('kioskAlertBox');
  if (!box) return;
  box.style.display = 'block';
  if (type === 'error') {
    box.style.background = '#fee2e2';
    box.style.color = '#991b1b';
    box.style.border = '1px solid #fecaca';
    box.innerHTML = '<strong>Peringatan:</strong> ' + msg;
  } else if (type === 'warn') {
    box.style.background = '#fef3c7';
    box.style.color = '#92400e';
    box.style.border = '1px solid #fde047';
    box.innerHTML = msg;
  } else {
    box.style.background = '#d1fae5';
    box.style.color = '#065f46';
    box.style.border = '1px solid #a7f3d0';
    box.innerHTML = msg;
  }
}

function hideKioskAlert() {
  var box = document.getElementById('kioskAlertBox');
  if (box) box.style.display = 'none';
}

function toggleKioskCamera() {
  var box = document.getElementById('kioskCameraBox');
  var btn = document.getElementById('btnToggleKioskCam');
  if (!box) return;

  if (box.style.display === 'none' || box.style.display === '') {
    box.style.display = 'block';
    if (btn) btn.textContent = 'Tutup Kamera';

    if (typeof Html5Qrcode === 'undefined') {
      showKioskAlert('Library Html5Qrcode belum selesai dimuat. Harap periksa koneksi atau gunakan tombol "Ambil Foto Barcode".', 'error');
      box.style.display = 'none';
      if (btn) btn.textContent = 'Buka Kamera';
      return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      if (window.isSecureContext === false && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
        showKioskAlert('Kamera diblokir browser di alamat HTTP biasa (IP LAN). Buka melalui http://localhost:8000 atau http://localhost/perpustakaan, ATAU gunakan tombol "Foto Kamera HP".', 'error');
      } else {
        showKioskAlert('Perangkat tidak mendukung video stream langsung. Gunakan tombol "Foto Kamera HP".', 'error');
      }
      box.style.display = 'none';
      if (btn) btn.textContent = 'Buka Kamera';
      return;
    }

    if (!kioskHtml5QrCode) {
      kioskHtml5QrCode = new Html5Qrcode('kioskCameraView', {
        formatsToSupport: getScannerSupportedFormats(),
        verbose: false
      });
    }

    // Ambil list kamera untuk populate select dropdown
    Html5Qrcode.getCameras().then(function(cameras) {
      var sel = document.getElementById('kioskCamSelect');
      if (sel && cameras && cameras.length) {
        sel.innerHTML = '';
        cameras.forEach(function(cam, i) {
          sel.innerHTML += '<option value="' + cam.id + '">' + (cam.label || ('Kamera ' + (i+1))) + '</option>';
        });
      }
    }).catch(function(e) {
      console.log('List camera kiosk info:', e);
    });

    startKioskCamera({ facingMode: "environment" });
  } else {
    stopKioskCamera();
    box.style.display = 'none';
    if (btn) btn.textContent = 'Buka Kamera';
  }
}

function startKioskCamera(cameraConstraint) {
  if (!kioskHtml5QrCode) return;

  var config = {
    fps: 15,
    qrbox: function(w, h) {
      var min = Math.min(w, h);
      return { width: Math.floor(min * 0.88), height: Math.floor(min * 0.58) };
    },
    aspectRatio: 1.333334
  };

  var onScan = function(decodedText) {
    playBeep('success');
    var inp = document.getElementById('kioskScanInput');
    if (inp) inp.value = decodedText;
    prosesScanKiosk(decodedText);
  };

  // Coba constraint utama (biasanya environment / kamera belakang)
  kioskHtml5QrCode.start(
    cameraConstraint || { facingMode: "environment" },
    config,
    onScan,
    function() {}
  ).catch(function(err1) {
    console.warn('Kiosk primary camera failed, trying facingMode user...', err1);
    return kioskHtml5QrCode.start(
      { facingMode: 'user' },
      config,
      onScan,
      function() {}
    );
  }).catch(function(err2) {
    console.warn('Kiosk user camera failed, trying first device from getCameras...', err2);
    return Html5Qrcode.getCameras().then(function(cameras) {
      if (cameras && cameras.length > 0) {
        return kioskHtml5QrCode.start(cameras[0].id, config, onScan, function(){});
      }
      throw new Error('Tidak ada kamera yang tersedia.');
    });
  }).catch(function(errFinal) {
    console.error('Semua kamera kiosk gagal:', errFinal);
    var msg = 'Gagal mengakses kamera.';
    if (errFinal.name === 'NotAllowedError' || (errFinal.message && errFinal.message.toLowerCase().indexOf('permission') !== -1)) {
      msg = 'Izin kamera ditolak. Harap klik ikon gembok pada browser Anda dan ubah kamera menjadi "Allow" (Izinkan).';
    } else if (errFinal.name === 'NotFoundError') {
      msg = 'Kamera tidak ditemukan pada perangkat ini. Gunakan tombol "📸 Ambil Foto Barcode (Kamera HP)".';
    } else if (errFinal.name === 'NotReadableError') {
      msg = 'Kamera sedang digunakan aplikasi lain (Zoom/Meet/Kamera).';
    } else {
      msg += ' ' + (errFinal.message || '');
    }
    showKioskAlert(msg, 'error');
    var box = document.getElementById('kioskCameraBox');
    if (box) box.style.display = 'none';
    var btn = document.getElementById('btnToggleKioskCam');
    if (btn) btn.textContent = 'Buka Kamera';
  });
}

function stopKioskCamera() {
  if (kioskHtml5QrCode) {
    return kioskHtml5QrCode.stop().then(function() {
      kioskHtml5QrCode.clear();
    }).catch(function(){});
  }
}

function restartKioskCameraWithDeviceId(deviceId) {
  if (kioskHtml5QrCode) {
    stopKioskCamera().then(function() {
      startKioskCamera({ deviceId: { exact: deviceId } });
    }).catch(function() {
      startKioskCamera({ deviceId: { exact: deviceId } });
    });
  }
}

function scanFromFileKiosk(e) {
  var file = e.target.files && e.target.files[0];
  if (!file) return;

  if (typeof Html5Qrcode === 'undefined') {
    showKioskAlert('Library Html5Qrcode belum selesai dimuat.', 'error');
    return;
  }

  if (!kioskHtml5QrCode) {
    kioskHtml5QrCode = new Html5Qrcode('kioskCameraView', {
      formatsToSupport: getScannerSupportedFormats()
    });
  }

  kioskHtml5QrCode.scanFile(file, false)
    .then(function(decodedText) {
      playBeep('success');
      var inp = document.getElementById('kioskScanInput');
      if (inp) inp.value = decodedText;
      prosesScanKiosk(decodedText);
    })
    .catch(function(err) {
      showKioskAlert('Tidak dapat mendeteksi Barcode atau QR Code dari foto ini. Pastikan gambar jelas.', 'error');
    })
    .finally(function() {
      e.target.value = '';
    });
}

function prosesScanKiosk(valOverride) {
  var inp = document.getElementById('kioskScanInput');
  var code = (valOverride || (inp ? inp.value : '')).trim();
  if (!code) return;
  if (inp) inp.value = '';

  hideKioskAlert();

  // 1. Jika pengguna menekan tombol "Scan Kartu Siswa" khusus atau kode berawalan MBR-
  if (kioskScanFocusTarget) {
    kioskScanFocusTarget = null;
    handleScanMemberKiosk(code);
    return;
  }

  var isMemberCode = /^(20\d{2}-\d{5,}|MBR-\d+)$/i.test(code);
  if (isMemberCode) {
    handleScanMemberKiosk(code);
    return;
  }

  // 2. Jika bukan MBR-, coba lookup buku terlebih dahulu
  var card = document.getElementById('kioskBookCard');
  if (card && kioskBatchBooks.length === 0 && kioskReturnBatch.length === 0) {
    card.innerHTML = '<div style="padding:16px;color:#0284c7;font-weight:600;text-align:center">🔍 Memeriksa barcode <strong>' + esc(code) + '</strong>...</div>';
  }

  fetch('api_scanner.php?action=lookup_book&code=' + encodeURIComponent(code))
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.status === 'success') {
        // Barcode Buku Ditemukan!
        handleScanBookSuccess(data.book, data.active_loan);
      } else {
        // Jika tidak ditemukan sebagai buku, coba periksa apakah ini Barcode/NISN Siswa
        fetch('api_scanner.php?action=lookup_member&code=' + encodeURIComponent(code))
          .then(function(rMem){ return rMem.json(); })
          .then(function(dMem) {
            if (dMem.status === 'success') {
              handleScanMemberKiosk(code, dMem.member);
            } else {
              playBeep('error');
              showKioskAlert('Kode "' + esc(code) + '" tidak ditemukan sebagai Buku maupun Siswa/Anggota.', 'error');
              if (kioskScanMode === 'pinjam') {
                renderKioskBatchLoanCard();
              } else {
                renderKioskBatchReturnCard();
              }
            }
          })
          .catch(function() {
            playBeep('error');
            showKioskAlert(data.message, 'error');
            if (kioskScanMode === 'pinjam') renderKioskBatchLoanCard();
            else renderKioskBatchReturnCard();
          });
      }
    })
    .catch(function(err) {
      showKioskAlert('Gagal menghubungi server: ' + err, 'error');
    });
}

// ------------------------------------------------------------
// HANDLER: SCAN BUKU (MULTI-BUKU BATCH & PER-CODE EKSEMPLAR)
// ------------------------------------------------------------
function handleScanBookSuccess(book, activeLoan) {
  // Pastikan info barcode spesifik eksemplar tersimpan
  var copyCode = book.scanned_copy_barcode || (book.is_copy_scan ? book.copy_barcode : null) || book.barcode_code;
  book.scanned_copy_barcode = copyCode;

  if (kioskScanMode === 'pinjam') {
    // Mode Pinjam: Tambahkan ke keranjang batch peminjaman
    if (parseInt(book.stok) <= 0) {
      playBeep('error');
      showKioskAlert('Stok buku "<strong>' + esc(book.judul) + '</strong>" sedang habis (0 eksemplar). Tidak dapat dipinjam.', 'error');
      return;
    }

    // Jika yang discan adalah eksemplar fisik spesifik dan saat ini sedang dipinjam
    if (book.is_copy_scan && activeLoan) {
      playBeep('error');
      showKioskAlert('Salinan eksemplar <strong>' + esc(book.scanned_copy_barcode) + '</strong> sedang dipinjam oleh <strong>' + esc(activeLoan.username) + '</strong>! Silakan pilih eksemplar fisik buku lainnya.', 'error');
      return;
    }

    // Cek apakah salinan/kode buku ini sudah ada di keranjang batch saat ini (berdasarkan code/eksemplar unik)
    var targetCode = book.scanned_copy_barcode || book.barcode_code;
    var exists = kioskBatchBooks.some(function(b) {
      var bCode = b.scanned_copy_barcode || b.barcode_code;
      return bCode === targetCode;
    });
    if (exists) {
      playBeep('warn');
      showKioskAlert('Salinan buku "<strong>' + esc(targetCode) + '</strong>" (' + esc(book.judul) + ') sudah ada di daftar keranjang peminjaman!', 'warn');
      return;
    }

    // Cek batas kuota siswa jika siswa sudah dipilih
    var curCount = currentKioskMember ? currentKioskMember.active_loans_count : 0;
    var maxLimit = currentKioskMember ? currentKioskMember.loan_limit : 10;
    if (curCount + kioskBatchBooks.length + 1 > maxLimit) {
      playBeep('error');
      showKioskAlert('Batas kuota terlampaui! Anggota ' + esc(currentKioskMember.username) + ' saat ini meminjam ' + curCount + ' buku dan keranjang berisi ' + kioskBatchBooks.length + ' buku (Maksimal ' + maxLimit + ' buku).', 'error');
      return;
    }

    playBeep('success');
    kioskBatchBooks.push(book);
    currentKioskBook = book;
    renderKioskBatchLoanCard();
    var eksInfo = book.scanned_copy_number ? (' • Eks. #' + book.scanned_copy_number) : '';
    showKioskAlert('Salinan "<strong>' + esc(targetCode) + eksInfo + '</strong>" (' + esc(book.judul) + ') berhasil ditambahkan ke keranjang transaksi (Total: ' + kioskBatchBooks.length + ' buku).', 'success');

  } else {
    // Mode Pengembalian: Tambahkan ke keranjang pengembalian
    if (!activeLoan) {
      var unborrowedCode = book.scanned_copy_barcode || book.barcode_code;
      playBeep('warn');
      showKioskAlert('Salinan buku "<strong>' + esc(book.judul) + '</strong>" (' + esc(unborrowedCode) + ') sedang tidak tercatat dalam peminjaman aktif. Buku berstatus ada di rak.', 'warn');
      return;
    }

    var targetLoanId = activeLoan ? activeLoan.id : null;
    var targetCode = book.scanned_copy_barcode || (activeLoan && activeLoan.barcode_buku) || book.barcode_code;
    var existsRet = kioskReturnBatch.some(function(item) {
      if (targetLoanId && item.loan && item.loan.id === targetLoanId) return true;
      var itmCode = (item.book && item.book.scanned_copy_barcode) || (item.loan && item.loan.barcode_buku) || (item.book && item.book.barcode_code) || item.barcode_code;
      return itmCode && itmCode === targetCode;
    });

    if (existsRet) {
      playBeep('warn');
      showKioskAlert('Salinan buku "<strong>' + esc(targetCode) + '</strong>" (' + esc(book.judul) + ') sudah ada di daftar pengembalian!', 'warn');
      return;
    }

    playBeep('return');
    kioskReturnBatch.push({ book: book, loan: activeLoan });
    currentKioskBook = book;
    renderKioskBatchReturnCard();

    var retInp = document.getElementById('kioskReturnerInput');
    if (retInp && !retInp.value) {
      retInp.value = activeLoan.username;
    }

    var fineMsg = activeLoan.fine_amount > 0 ? (' (Denda: Rp ' + Number(activeLoan.fine_amount).toLocaleString('id-ID') + ')') : ' (Tepat Waktu)';
    var copyRetInfo = book.scanned_copy_barcode ? (' [' + book.scanned_copy_barcode + ']') : '';
    showKioskAlert('Buku "<strong>' + esc(book.judul) + '</strong>"' + copyRetInfo + ' ditambahkan ke daftar pengembalian' + fineMsg + '. Total: ' + kioskReturnBatch.length + ' buku.', 'success');
  }
}

// ------------------------------------------------------------
// HANDLER: SCAN KARTU / IDENTITAS SISWA
// ------------------------------------------------------------
function handleScanMemberKiosk(code, preloadedMember) {
  if (preloadedMember) {
    applyMemberDataKiosk(preloadedMember);
    return;
  }

  fetch('api_scanner.php?action=lookup_member&code=' + encodeURIComponent(code))
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.status === 'success') {
        playBeep('success');
        applyMemberDataKiosk(data.member);
      } else {
        playBeep('error');
        showKioskAlert(data.message, 'error');
      }
    })
    .catch(function(err) {
      showKioskAlert('Gagal memeriksa data siswa: ' + err, 'error');
    });
}

function applyMemberDataKiosk(m) {
  currentKioskMember = m;

  // Render Card Anggota
  var memCard = document.getElementById('kioskMemberCard');
  if (memCard) {
    memCard.style.display = 'block';
    memCard.innerHTML = '<div style="display:flex;align-items:center;gap:12px">' +
                        '  <div style="width:44px;height:44px;border-radius:50%;background:#0284c7;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:18px;border:2px solid #bae6fd">' + esc(m.username.charAt(0).toUpperCase()) + '</div>' +
                        '  <div style="flex:1">' +
                        '    <div style="display:flex;align-items:center;gap:8px">' +
                        '      <span style="font-size:11px;font-weight:700;color:#0369a1">' + m.member_code + (m.nisn ? (' • NISN: ' + esc(m.nisn)) : '') + '</span>' +
                        '      <span class="pill pill-gold" style="font-size:9px">' + esc(m.role).toUpperCase() + '</span>' +
                        '    </div>' +
                        '    <div style="font-size:15px;font-weight:800;color:#0f172a">' + esc(m.username) + ' <span style="font-size:12px;color:#64748b;font-weight:500">(' + esc([m.kelas, m.jurusan].filter(Boolean).join(' - ') || 'Umum') + ')</span></div>' +
                        '    <div style="font-size:11px;color:#0369a1;font-weight:600;margin-top:2px">Pinjaman Aktif: ' + m.active_loans_count + ' / ' + m.loan_limit + ' buku (Kuota Tersedia: ' + Math.max(0, m.loan_limit - m.active_loans_count) + ' buku)</div>' +
                        '  </div>' +
                        '</div>';
  }

  // Update input text
  var memInp = document.getElementById('kioskMemberInput');
  if (memInp) memInp.value = m.username;

  var retInp = document.getElementById('kioskReturnerInput');
  if (retInp) retInp.value = m.username;

  if (kioskScanMode === 'pinjam') {
    if (!m.can_borrow) {
      showKioskAlert('Batas pinjaman siswa <strong>' + esc(m.username) + '</strong> sudah penuh (' + m.loan_limit + ' buku). Harap kembalikan buku terlebih dahulu.', 'error');
    } else {
      showKioskAlert('Siswa <strong>' + esc(m.username) + '</strong> siap! Silakan scan barcode buku-buku yang akan dipinjam (<strong>bisa lebih dari 3 buku</strong> dalam 1 transaksi).', 'success');
    }
    evaluasiKioskPinjamReady();
  } else {
    // Mode Pengembalian: Jika siswa memiliki buku pinjaman aktif, muat otomatis ke daftar pengembalian
    if (m.active_loans && m.active_loans.length > 0) {
      kioskReturnBatch = [];
      m.active_loans.forEach(function(l) {
        kioskReturnBatch.push({
          book: { id: l.buku_id, judul: l.judul_buku, cover: l.cover, barcode_code: l.barcode_code },
          loan: l
        });
      });
      renderKioskBatchReturnCard();
      showKioskAlert('Ditemukan <strong>' + m.active_loans.length + ' buku pinjaman aktif</strong> atas nama ' + esc(m.username) + '. Klik tombol di bawah untuk mengembalikan semua sekaligus dalam 1 transaksi konfirmasi!', 'success');
    } else {
      showKioskAlert('Siswa <strong>' + esc(m.username) + '</strong> tidak memiliki buku pinjaman aktif saat ini.', 'warn');
      renderKioskBatchReturnCard();
    }
  }
}

// ------------------------------------------------------------
// RENDER KERANJANG PINJAM BATCH (BISA LEBIH DARI 3 BUKU)
// ------------------------------------------------------------
// ------------------------------------------------------------
// PENCARIAN BUKU MANUAL & PILIH EKSEMPLAR (MODAL & INLINE)
// ------------------------------------------------------------
var _cariBukuTimer = null;
var _cariBukuModalTimer = null;

function bukaModalCariBukuManual() {
  var modal = document.getElementById('modalCariBukuManual');
  if (!modal) return;
  modal.classList.add('show');

  var lblMode = document.getElementById('lblModalKioskMode');
  if (lblMode) {
    lblMode.textContent = (kioskScanMode === 'pinjam') ? 'PEMINJAMAN BUKU' : 'PENGEMBALIAN BUKU';
    lblMode.style.color = (kioskScanMode === 'pinjam') ? '#0284c7' : '#15803d';
  }

  var inp = document.getElementById('inputModalCariBuku');
  if (inp) {
    inp.value = '';
    setTimeout(function() { inp.focus(); }, 150);
  }

  var container = document.getElementById('containerHasilBukuModal');
  if (container) {
    container.innerHTML = '<div style="padding:28px 16px;text-align:center;color:#64748b">' +
                          '  <div style="font-size:28px;margin-bottom:6px">📚</div>' +
                          '  <div style="font-size:13px;font-weight:600">Ketik judul buku di atas untuk mencari...</div>' +
                          '</div>';
  }
  var counter = document.getElementById('counterBukuFound');
  if (counter) counter.textContent = 'Ketik judul untuk mulai mencari...';
}

function tutupModalCariBukuManual() {
  var modal = document.getElementById('modalCariBukuManual');
  if (modal) modal.classList.remove('show');
}

function debounceCariBukuModal() {
  clearTimeout(_cariBukuModalTimer);
  _cariBukuModalTimer = setTimeout(function() {
    var inp = document.getElementById('inputModalCariBuku');
    var q = inp ? inp.value.trim() : '';
    cariBukuModalSekarang(q);
  }, 250);
}

function cariBukuModalSekarang(q) {
  var container = document.getElementById('containerHasilBukuModal');
  var counter = document.getElementById('counterBukuFound');
  if (!container) return;

  if (!q || q.length < 2) {
    container.innerHTML = '<div style="padding:24px 16px;text-align:center;color:#64748b">' +
                          '  <div style="font-size:24px;margin-bottom:4px">🔍</div>' +
                          '  <div style="font-size:12px">Ketik minimal 2 karakter judul buku...</div>' +
                          '</div>';
    if (counter) counter.textContent = 'Menunggu kata kunci...';
    return;
  }

  container.innerHTML = '<div style="padding:28px 16px;text-align:center;color:#64748b">' +
                        '  <div style="font-size:24px;margin-bottom:6px">⏳</div>' +
                        '  <div style="font-size:13px;font-weight:600">Mencari katalog buku...</div>' +
                        '</div>';
  if (counter) counter.textContent = 'Mencari...';

  fetch('api_scanner.php?action=search_books&q=' + encodeURIComponent(q))
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (data.status !== 'success' || !data.books || data.books.length === 0) {
        container.innerHTML = '<div style="padding:24px 16px;text-align:center;color:#ef4444">' +
                              '  <div style="font-size:24px;margin-bottom:4px">❌</div>' +
                              '  <div style="font-size:13px;font-weight:700">Tidak ada buku yang cocok dengan "' + esc(q) + '"</div>' +
                              '</div>';
        if (counter) counter.textContent = '0 buku ditemukan';
        return;
      }

      if (counter) counter.textContent = data.books.length + ' judul buku ditemukan';

      var html = '<div style="display:flex;flex-direction:column;gap:10px">';
      data.books.forEach(function(bk) {
        var stok = parseInt(bk.stok) || 0;
        var busyList = bk.busy_copies || [];
        var busyNums = busyList.map(function(c) { return c.num; });
        var hasActiveLoans = busyNums.length > 0;

        var opts = '';
        var firstValidNum = '';
        var totalCopies = Math.max(stok, busyNums.length > 0 ? Math.max.apply(null, busyNums) : 0, 1);

        if (kioskScanMode === 'kembali') {
          if (!hasActiveLoans) {
            opts = '<option value="">Semua eksemplar ada di rak (tidak sedang dipinjam)</option>';
          } else {
            for (var n = 1; n <= totalCopies; n++) {
              var isBusy = busyNums.indexOf(n) !== -1;
              var busyInfo = isBusy ? busyList.find(function(c){ return c.num === n; }) : null;
              if (isBusy) {
                if (!firstValidNum) firstValidNum = n;
                opts += '<option value="' + n + '"' + (firstValidNum === n ? ' selected' : '') + '>' +
                        'Eksemplar #' + n + ' (Sedang dipinjam' + (busyInfo && busyInfo.user ? (' oleh ' + esc(busyInfo.user)) : '') + ')' +
                        '</option>';
              } else {
                opts += '<option value="' + n + '" disabled style="color:#94a3b8">' +
                        'Eksemplar #' + n + ' (Ada di Rak - Tidak Dipinjam)' +
                        '</option>';
              }
            }
          }
        } else {
          // Mode Pinjam
          opts = '<option value="">— Pilih Nomor Eksemplar —</option>';
          for (var n = 1; n <= totalCopies; n++) {
            var isBusy = busyNums.indexOf(n) !== -1;
            var busyInfo = isBusy ? busyList.find(function(c){ return c.num === n; }) : null;
            if (!isBusy && !firstValidNum) firstValidNum = n;
            opts += '<option value="' + n + '"' + (isBusy ? ' disabled style="color:#94a3b8"' : (firstValidNum === n ? ' selected' : '')) + '>' +
                    'Eksemplar #' + n + (isBusy ? (' (Dipinjam' + (busyInfo && busyInfo.user ? (' oleh ' + esc(busyInfo.user)) : '') + ')') : ' (Tersedia di Rak)') +
                    '</option>';
          }
        }

        var btnAction = '';
        if (kioskScanMode === 'kembali') {
          if (!hasActiveLoans) {
            btnAction = '<button type="button" class="btn btn-outline" disabled style="padding:8px 14px;font-size:12px;opacity:0.6;cursor:not-allowed">Ada di Rak</button>';
          } else {
            btnAction = '<button type="button" class="btn btn-primary" onclick="pilihEksemplarBuku(' + bk.id + ', document.getElementById(\'modal_eks_' + bk.id + '\').value)" style="padding:8px 16px;font-size:12px;font-weight:700;cursor:pointer;background:#0284c7">✓ Masukkan</button>';
          }
        } else {
          if (stok <= 0) {
            btnAction = '<button type="button" class="btn btn-outline" disabled style="padding:8px 14px;font-size:12px;opacity:0.6;cursor:not-allowed">Stok Habis</button>';
          } else {
            btnAction = '<button type="button" class="btn btn-primary" onclick="pilihEksemplarBuku(' + bk.id + ', document.getElementById(\'modal_eks_' + bk.id + '\').value)" style="padding:8px 16px;font-size:12px;font-weight:700;cursor:pointer">+ Masukkan</button>';
          }
        }

        var statusBadge = '';
        if (kioskScanMode === 'kembali') {
          statusBadge = hasActiveLoans 
            ? '<span class="pill" style="background:#fee2e2;color:#991b1b;font-weight:700;font-size:10px">Sedang Dipinjam (' + busyNums.length + ' buku)</span>'
            : '<span class="pill" style="background:#d1fae5;color:#065f46;font-size:10px">Ada di Rak</span>';
        } else {
          statusBadge = '<span class="pill" style="background:#d1fae5;color:#065f46;font-size:10px">Stok: ' + stok + '</span>';
        }

        html += '<div style="border:1.5px solid #e2e8f0;border-radius:10px;padding:12px;background:#fff;display:flex;flex-direction:column;gap:8px">' +
                '  <div style="display:flex;gap:10px;align-items:flex-start">' +
                '    <div style="flex:1;min-width:0">' +
                '      <div style="display:flex;align-items:center;gap:6px;margin-bottom:2px">' +
                '        <span style="font-size:11px;font-weight:700;color:#0284c7;font-family:\'JetBrains Mono\',monospace">' + esc(bk.barcode_code) + (bk.call_number ? (' • ' + esc(bk.call_number)) : '') + '</span>' +
                '        ' + statusBadge +
                '      </div>' +
                '      <div style="font-size:14px;font-weight:800;color:#0f172a;line-height:1.3;margin:2px 0">' + esc(bk.judul) + '</div>' +
                '      <div style="font-size:11px;color:#64748b">' + esc(bk.penulis || '-') + ' • ' + esc(bk.penerbit || '-') + ' • ' + esc(bk.kategori || 'Umum') + '</div>' +
                '    </div>' +
                '  </div>' +
                '  <div style="display:flex;gap:8px;align-items:center;padding-top:6px;border-top:1px dashed #e2e8f0">' +
                '    <select id="modal_eks_' + bk.id + '" style="flex:1;padding:8px 10px;font-size:12px;border:1.5px solid #0284c7;border-radius:6px;outline:none;background:#f0f9ff;font-weight:600"' + (!hasActiveLoans && kioskScanMode === 'kembali' ? ' disabled' : '') + '>' +
                       opts +
                '    </select>' +
                '    ' + btnAction +
                '  </div>' +
                '</div>';
      });
      html += '</div>';
      container.innerHTML = html;
    })
    .catch(function(err) {
      container.innerHTML = '<div style="padding:16px;color:#ef4444;text-align:center">Gagal mencari buku: ' + esc(err) + '</div>';
    });
}

function pilihEksemplarBuku(bookId, copyNum) {
  var padId = String(bookId).padStart(6, '0');
  var targetBarcode = 'BK-' + padId;
  if (copyNum && parseInt(copyNum) > 0) {
    var padCopy = String(copyNum).padStart(2, '0');
    targetBarcode = 'BK-' + padId + '-' + padCopy;
  }

  fetch('api_scanner.php?action=lookup_book&code=' + encodeURIComponent(targetBarcode))
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.status === 'success') {
        handleScanBookSuccess(data.book, data.active_loan);
        tutupModalCariBukuManual();
        var panel = document.getElementById('panelCariBukuManual');
        if (panel) panel.style.display = 'none';
      } else {
        playBeep('error');
        alert(data.message || 'Gagal memuat informasi eksemplar buku.');
      }
    })
    .catch(function(err) {
      alert('Koneksi terganggu: ' + err);
    });
}

function bukaCariBukuManual() {
  bukaModalCariBukuManual();
}

function renderKioskBatchLoanCard() {
  var card = document.getElementById('kioskBookCard');
  if (!card) return;

  if (kioskBatchBooks.length === 0) {
    resetKioskBookCard();
    evaluasiKioskPinjamReady();
    return;
  }

  card.style.border = '1.5px solid #0284c7';
  card.style.background = '#fff';

  var html = '<div style="display:flex;flex-direction:column;gap:10px">';
  html += '  <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e2e8f0;padding-bottom:8px">' +
          '    <div>' +
          '      <strong style="font-size:14px;color:#0369a1">📚 Keranjang Peminjaman</strong> ' +
          '      <span class="pill" style="background:#d1fae5;color:#065f46;font-weight:700">' + kioskBatchBooks.length + ' Buku Terpilih</span>' +
          '    </div>' +
          '    <div style="display:flex;gap:6px">' +
          '      <button type="button" onclick="bukaCariBukuManual()" style="background:#0284c7;color:#fff;border:none;border-radius:5px;padding:3px 8px;font-size:11px;font-weight:700;cursor:pointer">🔍 Cari Manual</button>' +
          '      <button type="button" class="btn btn-outline btn-xs" onclick="bersihkanBatchPinjam()" style="color:#ef4444;border-color:#fecaca;padding:3px 8px;font-size:11px">Kosongkan</button>' +
          '    </div>' +
          '  </div>' +
          '  <div id="panelCariBukuManual" style="display:none;background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;padding:10px">' +
          '    <div style="font-size:12px;font-weight:700;color:#0369a1;margin-bottom:6px">🔍 Cari Buku Manual</div>' +
          '    <input id="inputCariBuku" type="text" placeholder="Ketik judul buku..." oninput="cariBukuManualInput(this.value)" style="width:100%;padding:6px 10px;border:1px solid #bae6fd;border-radius:6px;font-size:13px;box-sizing:border-box">' +
          '    <div id="hasilCariBuku" style="margin-top:8px;max-height:200px;overflow-y:auto"></div>' +
          '  </div>';

  html += '  <div style="max-height:220px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;padding-right:4px">';
  kioskBatchBooks.forEach(function(b, idx) {
    var coverImg = b.cover ? ('uploads/' + b.cover) : 'assets/logo.png';
    var displayCode = b.scanned_copy_barcode || b.barcode_code;
    var copyBadge = b.scanned_copy_number ? (' <span style="background:#0284c7;color:#fff;padding:2px 7px;border-radius:4px;font-size:10px;font-weight:700">Eks. #' + b.scanned_copy_number + '</span>') : '';
    html += '    <div style="display:flex;align-items:center;gap:10px;padding:8px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px">' +
            '      <img src="' + esc(coverImg) + '" onerror="this.src=\'assets/logo.png\'" style="width:36px;height:48px;object-fit:cover;border-radius:4px;border:1px solid #cbd5e1;flex-shrink:0">' +
            '      <div style="flex:1;min-width:0">' +
            '        <div style="font-size:11px;font-weight:700;color:#0369a1;font-family:\'JetBrains Mono\',monospace">' + esc(displayCode) + copyBadge + '</div>' +
            '        <div style="font-size:13px;font-weight:800;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(b.judul) + '</div>' +
            '        <div style="font-size:11px;color:#64748b">' + esc(b.kategori || 'Umum') + ' • Sisa stok: ' + b.stok + '</div>' +
            '      </div>' +
            '      <button type="button" onclick="hapusBukuBatchPinjam(' + idx + ')" style="background:none;border:none;color:#ef4444;font-size:16px;cursor:pointer;padding:4px 8px;font-weight:700" title="Hapus dari daftar">✕</button>' +
            '    </div>';
  });
  html += '  </div>';

  html += '  <div style="background:#f0f9ff;border-radius:6px;padding:8px 12px;font-size:11px;color:#0369a1;display:flex;justify-content:space-between;align-items:center">' +
          '    <span>Batas pinjaman: hingga 10 buku per transaksi konfirmasi</span>' +
          '    <strong>Total: ' + kioskBatchBooks.length + ' Eksemplar</strong>' +
          '  </div>';
  html += '</div>';

  card.innerHTML = html;
  evaluasiKioskPinjamReady();
}

function hapusBukuBatchPinjam(idx) {
  if (idx >= 0 && idx < kioskBatchBooks.length) {
    kioskBatchBooks.splice(idx, 1);
    renderKioskBatchLoanCard();
  }
}

function bersihkanBatchPinjam() {
  kioskBatchBooks = [];
  resetKioskBookCard();
  evaluasiKioskPinjamReady();
}

// ------------------------------------------------------------
// RENDER KERANJANG KEMBALI BATCH (BISA LEBIH DARI 3 BUKU)
// ------------------------------------------------------------
function renderKioskBatchReturnCard() {
  var card = document.getElementById('kioskBookCard');
  if (!card) return;

  if (kioskReturnBatch.length === 0) {
    resetKioskBookCard();
    var btnSub = document.getElementById('btnKioskSubmit');
    if (btnSub) { btnSub.disabled = true; btnSub.textContent = 'Scan Barcode Buku atau Scan Kartu Siswa...'; }
    return;
  }

  card.style.border = '1.5px solid #0284c7';
  card.style.background = '#fff';

  var totalDenda = 0;
  kioskReturnBatch.forEach(function(item) {
    var l = item.loan || item;
    totalDenda += (parseInt(l.fine_amount || l.fine) || 0);
  });

  var html = '<div style="display:flex;flex-direction:column;gap:10px">';
  html += '  <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e2e8f0;padding-bottom:8px">' +
          '    <div>' +
          '      <strong style="font-size:14px;color:#0369a1">🔄 Daftar Pengembalian Buku</strong> ' +
          '      <span class="pill" style="background:#e0f2fe;color:#0369a1;font-weight:700">' + kioskReturnBatch.length + ' Buku Terpilih</span>' +
          '    </div>' +
          '    <button type="button" class="btn btn-outline btn-xs" onclick="bersihkanBatchKembali()" style="color:#ef4444;border-color:#fecaca;padding:3px 8px;font-size:11px">Kosongkan</button>' +
          '  </div>';

  html += '  <div style="max-height:220px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;padding-right:4px">';
  kioskReturnBatch.forEach(function(item, idx) {
    var b = item.book || item;
    var l = item.loan || item;
    var judul = b.judul || l.judul_buku || 'Buku';
    var code = (b && b.scanned_copy_barcode) || (l && l.barcode_buku) || (b && b.barcode_code) || (l && l.barcode_code) || ('BK-' + String((b && b.id) || (l && l.buku_id) || '').padStart(6, '0'));
    var copyNum = (b && b.scanned_copy_number) || (l && l.nomor_eksemplar) || '';
    var copyBadge = copyNum ? (' <span style="background:#0284c7;color:#fff;padding:2px 7px;border-radius:4px;font-size:10px;font-weight:700">Eks. #' + copyNum + '</span>') : '';
    var fine = parseInt(l.fine_amount || l.fine) || 0;
    var daysLate = parseInt(l.days_late) || 0;
    var fineBadge = fine > 0 
      ? '<span style="color:#ef4444;font-weight:700">Terlambat ' + daysLate + ' hari (Denda: Rp ' + fine.toLocaleString('id-ID') + ')</span>'
      : '<span style="color:#10b981;font-weight:700">Tepat Waktu (Bebas Denda)</span>';

    html += '    <div style="display:flex;align-items:center;gap:10px;padding:8px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px">' +
            '      <div style="width:36px;height:44px;background:#e0f2fe;color:#0284c7;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">📖</div>' +
            '      <div style="flex:1;min-width:0">' +
            '        <div style="font-size:11px;font-weight:700;color:#0369a1;font-family:\'JetBrains Mono\',monospace">' + esc(code) + copyBadge + '</div>' +
            '        <div style="font-size:13px;font-weight:800;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(judul) + '</div>' +
            '        <div style="font-size:11px">' + fineBadge + ' • Peminjam: <strong>' + esc(l.username || (currentKioskMember ? currentKioskMember.username : 'Siswa')) + '</strong></div>' +
            '      </div>' +
            '      <button type="button" onclick="hapusBukuBatchKembali(' + idx + ')" style="background:none;border:none;color:#ef4444;font-size:16px;cursor:pointer;padding:4px 8px;font-weight:700" title="Hapus">✕</button>' +
            '    </div>';
  });
  html += '  </div>';

  html += '  <div style="background:' + (totalDenda > 0 ? '#fee2e2' : '#f0fdf4') + ';border:1px solid ' + (totalDenda > 0 ? '#fecaca' : '#bbf7d0') + ';border-radius:6px;padding:8px 12px;font-size:12px;display:flex;justify-content:space-between;align-items:center">' +
          '    <span>Total Pengembalian: <strong>' + kioskReturnBatch.length + ' Buku</strong></span>' +
          '    <strong style="color:' + (totalDenda > 0 ? '#991b1b' : '#15803d') + '">' + (totalDenda > 0 ? ('Total Denda: Rp ' + totalDenda.toLocaleString('id-ID')) : 'Bebas Denda') + '</strong>' +
          '  </div>';
  html += '</div>';

  card.innerHTML = html;

  var btnSub = document.getElementById('btnKioskSubmit');
  if (btnSub) {
    btnSub.disabled = false;
    btnSub.textContent = '✓ Konfirmasi Pengembalian (' + kioskReturnBatch.length + ' Buku Sekaligus)';
    btnSub.className = 'btn btn-primary';
  }
}

function hapusBukuBatchKembali(idx) {
  if (idx >= 0 && idx < kioskReturnBatch.length) {
    kioskReturnBatch.splice(idx, 1);
    renderKioskBatchReturnCard();
  }
}

function bersihkanBatchKembali() {
  kioskReturnBatch = [];
  resetKioskBookCard();
}

function lookupKioskMember() {
  var memInp = document.getElementById('kioskMemberInput');
  var code = memInp ? memInp.value.trim() : '';
  if (!code) {
    alert('Scan kartu barcode siswa atau masukkan Nama / NISN terlebih dahulu!');
    return;
  }
  handleScanMemberKiosk(code);
}

function lookupKioskReturner() {
  var retInp = document.getElementById('kioskReturnerInput');
  var code = retInp ? retInp.value.trim() : '';
  if (!code) {
    alert('Scan kartu barcode siswa atau masukkan Nama / NISN siswa yang mengembalikan!');
    return;
  }
  handleScanMemberKiosk(code);
}

var kioskScanFocusTarget = null;

function bukaScanKameraSiswa(targetInputId) {
  kioskScanFocusTarget = targetInputId || (kioskScanMode === 'pinjam' ? 'kioskMemberInput' : 'kioskReturnerInput');
  var box = document.getElementById('kioskCameraBox');
  if (!box || box.style.display === 'none') {
    toggleKioskCamera();
  }
  if (box) {
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  var roleLabel = (targetInputId === 'kioskReturnerInput' || kioskScanMode === 'kembali') ? 'Siswa yang Mengembalikan Buku' : 'Siswa Peminjam Buku';
  showKioskAlert('📷 <strong>Kamera Scanner Siap:</strong> Arahkan kartu barcode siswa (<strong>' + roleLabel + '</strong>) ke kotak kamera.', 'info');
}

function evaluasiKioskPinjamReady() {
  var btnSub = document.getElementById('btnKioskSubmit');
  if (!btnSub) return;

  if (kioskBatchBooks.length > 0 && currentKioskMember && currentKioskMember.can_borrow) {
    btnSub.disabled = false;
    btnSub.textContent = '✓ Konfirmasi Peminjaman (' + kioskBatchBooks.length + ' Buku) untuk ' + esc(currentKioskMember.username);
    btnSub.className = 'btn btn-primary';
  } else if (!currentKioskMember) {
    btnSub.disabled = true;
    btnSub.textContent = kioskBatchBooks.length > 0 ? 'Scan / Masukkan Siswa Peminjam (' + kioskBatchBooks.length + ' Buku Terpilih)...' : 'Scan / Masukkan Siswa Peminjam...';
  } else if (kioskBatchBooks.length === 0) {
    btnSub.disabled = true;
    btnSub.textContent = 'Scan Barcode Buku yang Akan Dipinjam...';
  } else if (!currentKioskMember.can_borrow) {
    btnSub.disabled = true;
    btnSub.textContent = 'Batas Kuota Siswa Penuh';
  }
}

function submitKioskAction() {
  if (kioskScanMode === 'kembali') {
    submitKioskReturn();
  } else {
    submitKioskLoan();
  }
}

// ------------------------------------------------------------
// EKSEKUSI PENGEMBALIAN BATCH (BISA LEBIH DARI 3 BUKU)
// ------------------------------------------------------------
function submitKioskReturn() {
  if (kioskReturnBatch.length === 0) {
    alert('Scan atau pilih minimal 1 buku yang akan dikembalikan!');
    return;
  }

  var retInp = document.getElementById('kioskReturnerInput');
  var returnerCode = retInp ? retInp.value.trim() : (currentKioskMember ? currentKioskMember.username : '');

  var itemsPayload = kioskReturnBatch.map(function(item) {
    if (item.loan && item.loan.id) return item.loan.id;
    if (item.id) return item.id;
    if (item.book && (item.book.scanned_copy_barcode || item.book.barcode_code)) {
      return item.book.scanned_copy_barcode || item.book.barcode_code;
    }
    if (item.loan && item.loan.barcode_buku) return item.loan.barcode_buku;
    return item.scanned_copy_barcode || item.barcode_code;
  });

  var hasExplicitOverrides = kioskReturnBatch.some(function(item) {
    return item._fine_override !== undefined;
  });

  var fineOverrides = kioskReturnBatch.map(function(item) {
    return (item._fine_override !== undefined) ? item._fine_override : null;
  });

  var fd = new FormData();
  fd.append('action', 'batch_return');
  fd.append('items', JSON.stringify(itemsPayload));
  if (hasExplicitOverrides) {
    fd.append('fine_overrides', JSON.stringify(fineOverrides));
  }
  if (returnerCode) {
    fd.append('returner_code', returnerCode);
  }

  var btnSub = document.getElementById('btnKioskSubmit');
  if (btnSub) { btnSub.disabled = true; btnSub.textContent = 'Memproses ' + kioskReturnBatch.length + ' Pengembalian Buku...'; }

  fetch('api_scanner.php', { method: 'POST', body: fd })
    .then(function(r){
      return r.text().then(function(t) {
        try {
          return JSON.parse(t);
        } catch (e) {
          throw new Error('Respon server: ' + (t.replace(/<[^>]*>/g, '').trim().substring(0, 180) || 'Error ' + r.status));
        }
      });
    })
    .then(function(data) {
      if (data.status === 'success') {
        playBeep('return');
        showKioskAlert('✅ ' + data.message, 'success');

        // Log setiap buku ke tabel aktivitas sirkulasi
        if (data.details && data.details.length > 0) {
          data.details.forEach(function(d) {
            var logCode = d.copy_barcode || ('BK-' + String(d.book_id).padStart(6, '0'));
            tambahLogScanner('Kembali', logCode, d.book_title, data.returner || d.borrower, d.fine > 0 ? ('Denda ' + d.fine_formatted) : 'Tepat Waktu');
          });
        }

        kioskReturnBatch = [];
        resetKioskBookCard();
        currentKioskBook = null;
        if (retInp) retInp.value = '';
        if (btnSub) { btnSub.disabled = true; btnSub.textContent = 'Selesai! Siap Transaksi Baru'; }
        if (typeof muatDataBuku === 'function') muatDataBuku();
        if (typeof muatDataPeminjaman === 'function') muatDataPeminjaman();
        if (typeof updateStatPeminjaman === 'function') updateStatPeminjaman();
      } else {
        playBeep('error');
        showKioskAlert(data.message, 'error');
        if (btnSub) { btnSub.disabled = false; btnSub.textContent = 'Coba Lagi'; }
      }
    })
    .catch(function(err) {
      playBeep('error');
      showKioskAlert('Error koneksi: ' + err, 'error');
      if (btnSub) { btnSub.disabled = false; btnSub.textContent = 'Coba Lagi'; }
    });
}

// ------------------------------------------------------------
// EKSEKUSI PEMINJAMAN BATCH (BISA LEBIH DARI 3 BUKU & PER EKSEMPLAR)
// ------------------------------------------------------------
function submitKioskLoan() {
  if (kioskBatchBooks.length === 0) {
    alert('Scan barcode buku yang akan dipinjam terlebih dahulu!');
    return;
  }
  if (!currentKioskMember) {
    alert('Scan kartu barcode siswa atau masukkan Nama / NISN siswa terlebih dahulu!');
    return;
  }

  var bookCodes = kioskBatchBooks.map(function(b) { return b.scanned_copy_barcode || b.barcode_code; });

  var fd = new FormData();
  fd.append('action', 'batch_loan');
  fd.append('book_codes', JSON.stringify(bookCodes));
  fd.append('member_code', currentKioskMember.member_code);
  fd.append('duration_days', 7);

  var btnSub = document.getElementById('btnKioskSubmit');
  if (btnSub) { btnSub.disabled = true; btnSub.textContent = 'Menyimpan ' + kioskBatchBooks.length + ' Peminjaman Buku...'; }

  fetch('api_scanner.php', { method: 'POST', body: fd })
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.status === 'success') {
        playBeep('success');
        var loanIds = (data.loan_ids && data.loan_ids.length)
          ? data.loan_ids
          : ((data.loans || []).map(function(l){ return l.id; }).filter(Boolean));
        var btnStrukHtml = loanIds.length
          ? '<div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">' +
            '  <button type="button" class="btn btn-sm" onclick="cetakStrukPeminjaman(\'' + loanIds.join(',') + '\', true)" style="background:#0369a1;color:#fff;border:none;font-weight:700;padding:7px 14px;border-radius:7px;cursor:pointer;display:inline-flex;align-items:center;gap:6px">🖨️ Cetak Struk Peminjaman (' + loanIds.length + ' Buku)</button>' +
            '  <button type="button" class="btn btn-sm" onclick="cetakStrukPeminjaman(\'' + loanIds.join(',') + '\', false)" style="background:#fff;color:#0369a1;border:1.5px solid #0284c7;font-weight:700;padding:7px 12px;border-radius:7px;cursor:pointer">👁️ Lihat Struk</button>' +
            '</div>'
          : '';
        showKioskAlert('🎉 ' + esc(data.message) + ' (Jatuh tempo: <strong>' + esc(data.due_date) + '</strong>)' + btnStrukHtml, 'success');

        if (data.loans && data.loans.length > 0) {
          data.loans.forEach(function(l) {
            tambahLogScanner('Pinjam', l.copy_barcode || l.barcode_code, l.book_title, data.borrower, 'Jatuh tempo: ' + data.due_date, l.id);
          });
        }

        kioskBatchBooks = [];
        resetKioskBookCard();
        resetKioskMemberCard();
        currentKioskBook = null;
        currentKioskMember = null;
        var memInp = document.getElementById('kioskMemberInput');
        if (memInp) memInp.value = '';
        if (btnSub) { btnSub.disabled = true; btnSub.textContent = 'Selesai! Siap Transaksi Baru'; }
        if (typeof muatDataBuku === 'function') muatDataBuku();
        if (typeof muatDataPeminjaman === 'function') muatDataPeminjaman();
        if (typeof updateStatPeminjaman === 'function') updateStatPeminjaman();
      } else {
        playBeep('error');
        showKioskAlert(data.message, 'error');
        if (btnSub) { btnSub.disabled = false; btnSub.textContent = 'Coba Lagi'; }
      }
    })
    .catch(function(err) {
      playBeep('error');
      showKioskAlert('Error koneksi: ' + err, 'error');
      if (btnSub) { btnSub.disabled = false; btnSub.textContent = 'Coba Lagi'; }
    });
}

// ------------------------------------------------------------
// LOG AKTIVITAS SCANNER SESI INI
// ------------------------------------------------------------
function tambahLogScanner(jenis, kode, judul, peminjam, status, loanId) {
  var tbody = document.getElementById('bodyLogScanner');
  if (!tbody) return;

  var trEmpty = tbody.querySelector('td[colspan="6"]');
  if (trEmpty) tbody.innerHTML = '';

  var now = new Date();
  var timeStr = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ':' + String(now.getSeconds()).padStart(2, '0');
  var badgeJenis = jenis === 'Pinjam'
    ? '<span class="pill pill-gold">PINJAM</span>'
    : '<span class="pill" style="background:#d1fae5;color:#065f46">KEMBALI</span>';
  var strukAction = (jenis === 'Pinjam' && loanId)
    ? ' <button type="button" class="btn btn-xs" onclick="cetakStrukPeminjaman(' + parseInt(loanId, 10) + ')" style="margin-left:6px;background:#0284c7;color:#fff;border:none;padding:2px 8px;border-radius:5px;font-size:11px;font-weight:700;cursor:pointer">🖨️ Struk</button>'
    : '';

  var row = '<tr>' +
            '  <td style="font-family:monospace;font-size:12px">' + timeStr + '</td>' +
            '  <td>' + badgeJenis + '</td>' +
            '  <td style="font-family:monospace;font-weight:700;color:#0284c7">' + esc(kode) + '</td>' +
            '  <td><strong>' + esc(judul) + '</strong></td>' +
            '  <td>' + esc(peminjam) + '</td>' +
            '  <td style="font-size:12px">' + esc(status) + strukAction + '</td>' +
            '</tr>';
  tbody.insertAdjacentHTML('afterbegin', row);
}

function bersihkanLogScanner() {
  var tbody = document.getElementById('bodyLogScanner');
  if (tbody) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--gray)">Belum ada aktivitas scan pada sesi ini.</td></tr>';
  }
}

// ------------------------------------------------------------
// GLOBAL HARDWARE USB BARCODE SCANNER LISTENER
// ------------------------------------------------------------
var _usbBarcodeBuffer = '';
var _usbBarcodeTimeout = null;

document.addEventListener('keydown', function(e) {
  // Hanya aktif jika sedang berada di adminLayout
  var adminLayout = document.getElementById('adminLayout');
  if (!adminLayout || adminLayout.offsetParent === null) return;

  var target = e.target;
  var isScanInput = (target && (target.id === 'dashScanInput' || target.id === 'kioskScanInput' || target.id === 'kioskMemberInput' || target.id === 'dashMemberScan' || target.id === 'dashReturnerScan' || target.id === 'kioskReturnerInput'));

  // Jika kursor sedang aktif di kolom scanner, biarkan browser menangani secara native
  if (isScanInput) {
    if (e.key === 'Enter') {
      _usbBarcodeBuffer = '';
      if (_usbBarcodeTimeout) clearTimeout(_usbBarcodeTimeout);
    }
    return;
  }

  // Jangan tangkap jika kursor sedang aktif di input teks biasa (search, form tambah buku, dsb)
  var isNormalInput = target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable);
  if (isNormalInput) return;

  // Tangkap tombol Enter yang dikirim oleh alat Scanner
  if (e.key === 'Enter') {
    if (_usbBarcodeBuffer && _usbBarcodeBuffer.length >= 3) {
      var scannedCode = _usbBarcodeBuffer.trim();
      _usbBarcodeBuffer = '';
      if (_usbBarcodeTimeout) clearTimeout(_usbBarcodeTimeout);
      e.preventDefault();

      // Jika subpage workstation scanner aktif
      var spScanner = document.getElementById('sp-scanner');
      if (spScanner && spScanner.classList.contains('aktif')) {
        var kioskInp = document.getElementById('kioskScanInput');
        if (kioskInp) {
          kioskInp.value = scannedCode;
          kioskInp.focus();
        }
        prosesScanKiosk(scannedCode);
      } else {
        // Di dashboard utama
        var dashInp = document.getElementById('dashScanInput');
        if (dashInp) {
          dashInp.value = scannedCode;
          dashInp.focus();
        }
        prosesScanInputDash();
      }
    } else {
      _usbBarcodeBuffer = '';
    }
    return;
  }

  // Kumpulkan karakter yang diketik oleh barcode scanner
  if (e.key && e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
    _usbBarcodeBuffer += e.key;

    // Reset buffer jika dalam 500ms tidak ada ketikan lanjutan
    if (_usbBarcodeTimeout) clearTimeout(_usbBarcodeTimeout);
    _usbBarcodeTimeout = setTimeout(function() {
      _usbBarcodeBuffer = '';
    }, 500);
  }
});

// Auto-focus ke input barcode saat halaman Dashboard terbuka
window.addEventListener('load', function() {
  setTimeout(function() {
    var dashInp = document.getElementById('dashScanInput');
    if (dashInp && dashInp.offsetParent !== null) {
      dashInp.focus();
    }
  }, 800);
});

/* ============================================================
   MODAL TEMUKAN & PILIH DATA SISWA / ANGGOTA
   ============================================================ */
var targetInputTemukanSiswa = 'dashMemberScan';
var timerDebounceCariSiswa = null;

function bukaModalTemukanSiswa(targetInputId) {
  targetInputTemukanSiswa = targetInputId || 'dashMemberScan';
  
  var modal = document.getElementById('modalTemukanSiswa');
  if (!modal) return;
  modal.classList.add('show');

  var lbl = document.getElementById('lblTargetField');
  if (lbl) {
    if (targetInputId === 'dashMemberScan' || targetInputId === 'kioskMemberInput') {
      lbl.textContent = 'Peminjam Buku';
      lbl.style.background = '#e0f2fe';
      lbl.style.color = '#0369a1';
    } else {
      lbl.textContent = 'Pengembali Buku';
      lbl.style.background = '#dcfce7';
      lbl.style.color = '#15803d';
    }
  }

  var inpTarget = document.getElementById(targetInputTemukanSiswa);
  var valAwal = (inpTarget && inpTarget.value.trim() !== '') ? inpTarget.value.trim() : '';
  
  var inpCari = document.getElementById('inputCariSiswa');
  if (inpCari) {
    inpCari.value = valAwal;
    setTimeout(function() {
      inpCari.focus();
      inpCari.select();
    }, 150);
  }

  cariSiswaSekarang(valAwal);
}

function tutupModalTemukanSiswa() {
  tutupCameraModalSiswa();
  var modal = document.getElementById('modalTemukanSiswa');
  if (modal) modal.classList.remove('show');
}

function debounceCariSiswa() {
  clearTimeout(timerDebounceCariSiswa);
  timerDebounceCariSiswa = setTimeout(function() {
    var inp = document.getElementById('inputCariSiswa');
    var q = inp ? inp.value.trim() : '';
    cariSiswaSekarang(q);
  }, 250);
}

function cariSiswaSekarang(query) {
  if (query === undefined) {
    var inp = document.getElementById('inputCariSiswa');
    query = inp ? inp.value.trim() : '';
  }

  var selRole = document.getElementById('filterRoleSiswa');
  var role = selRole ? selRole.value : '';

  var container = document.getElementById('containerHasilSiswa');
  var counter = document.getElementById('counterSiswaFound');
  if (counter) counter.textContent = 'Mencari data siswa...';
  if (container) {
    container.innerHTML = '<div style="padding:28px 16px;text-align:center;color:#64748b">' +
                          '  <div style="font-size:24px;margin-bottom:6px">⏳</div>' +
                          '  <div style="font-size:13px;font-weight:600">Sedang memuat data dari database...</div>' +
                          '</div>';
  }

  var url = 'api_scanner.php?action=search_students&q=' + encodeURIComponent(query) + '&role=' + encodeURIComponent(role);
  fetch(url)
    .then(function(r){ return r.json(); })
    .then(function(res) {
      if (res && res.status === 'success') {
        renderHasilSiswa(res.data, query);
      } else {
        if (container) container.innerHTML = '<div style="padding:16px;color:#ef4444;text-align:center">Gagal memuat data: ' + esc(res ? res.message : 'Error') + '</div>';
      }
    })
    .catch(function(err) {
      // Fallback jika API terganggu: pakai daftarAnggota lokal
      if (typeof daftarAnggota !== 'undefined' && daftarAnggota.length > 0) {
        var filtered = daftarAnggota.filter(function(u) {
          if (role && u.role !== role) return false;
          if (!query) return true;
          var qL = query.toLowerCase();
          return (u.username && u.username.toLowerCase().indexOf(qL) !== -1) ||
                 (u.nisn && String(u.nisn).toLowerCase().indexOf(qL) !== -1) ||
                 (u.kelas && u.kelas.toLowerCase().indexOf(qL) !== -1) ||
                 (u.jurusan && u.jurusan.toLowerCase().indexOf(qL) !== -1);
        });
        renderHasilSiswa(filtered, query);
      } else {
        if (container) container.innerHTML = '<div style="padding:16px;color:#ef4444;text-align:center">Error koneksi: ' + esc(err) + '</div>';
      }
    });
}

function renderHasilSiswa(list, query) {
  var container = document.getElementById('containerHasilSiswa');
  var counter = document.getElementById('counterSiswaFound');
  if (!container) return;

  if (counter) {
    counter.textContent = 'Menampilkan ' + list.length + ' siswa / anggota' + (query ? (' untuk kata kunci "' + esc(query) + '"') : '');
  }

  if (!list || list.length === 0) {
    container.innerHTML = '<div style="padding:36px 16px;text-align:center;color:#64748b">' +
                          '  <div style="font-size:36px;margin-bottom:8px">👥</div>' +
                          '  <div style="font-weight:700;font-size:14px;color:#334155">Tidak Ada Siswa Ditemukan</div>' +
                          '  <div style="font-size:12px;margin-top:4px">Coba periksa ejaan nama, NISN, atau ganti filter role.</div>' +
                          '</div>';
    return;
  }

  var html = '<div style="display:flex;flex-direction:column;gap:8px">';
  list.forEach(function(u) {
    var inisial = u.username ? u.username.charAt(0).toUpperCase() : '?';
    var fotoHtml = u.foto_profil 
      ? '<img src="uploads/' + esc(u.foto_profil) + '" style="width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid #bae6fd;flex-shrink:0">' 
      : '<div style="width:42px;height:42px;border-radius:50%;background:#e0f2fe;color:#0284c7;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:16px;border:2px solid #bae6fd;flex-shrink:0">' + esc(inisial) + '</div>';

    var roleBadge = u.role === 'guru' 
      ? '<span class="pill" style="background:#fef3c7;color:#92400e;font-size:10px;font-weight:700">Guru</span>' 
      : '<span class="pill" style="background:#e0f2fe;color:#0369a1;font-size:10px;font-weight:700">Siswa</span>';

    var kelasJurusan = [u.kelas, u.jurusan].filter(Boolean).join(' - ') || 'Umum';

    html += '<div style="display:flex;justify-content:space-between;align-items:center;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;padding:10px 14px;transition:all .15s;gap:12px">' +
            '  <div style="display:flex;align-items:center;gap:12px;flex:1;min-width:0">' +
                 fotoHtml +
            '    <div style="flex:1;min-width:0">' +
            '      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">' +
            '        <span style="font-weight:800;font-size:14px;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(u.username) + '</span>' +
                     roleBadge +
            '      </div>' +
            '      <div style="display:flex;gap:8px;font-size:11px;color:#64748b;margin-top:2px;flex-wrap:wrap;align-items:center">' +
            '        <span style="font-family:\'JetBrains Mono\',monospace;font-weight:700;color:#0284c7">' + (u.nisn ? ('NISN: ' + esc(u.nisn)) : ('ID: ' + (u.member_code || u.id))) + '</span>' +
            '        <span>•</span>' +
            '        <span>' + esc(kelasJurusan) + '</span>' +
            '      </div>' +
            '    </div>' +
            '  </div>' +
            '  <button type="button" class="btn btn-primary" onclick="pilihSiswaDariModal(\'' + esc(u.username).replace(/'/g, "\\'") + '\', \'' + esc(u.nisn || '') + '\', ' + u.id + ', \'' + esc(u.role) + '\', \'' + esc(u.member_code || '') + '\')" style="padding:8px 16px;font-size:12px;font-weight:700;white-space:nowrap;border-radius:6px;cursor:pointer">' +
            '    ✓ Pilih Siswa' +
            '  </button>' +
            '</div>';
  });
  html += '</div>';

  container.innerHTML = html;
}

function pilihSiswaDariModal(nama, nisn, id, role, memberCode) {
  var target = document.getElementById(targetInputTemukanSiswa);
  if (target) {
    target.value = nama;
    target.dispatchEvent(new Event('input'));
  }

  tutupModalTemukanSiswa();

  var resolvedCode = nisn || memberCode || (new Date().getFullYear() + '-' + String(id).padStart(6, '0')) || nama;
  // Jika target adalah Kiosk Member Input (Peminjaman), langsung jalankan lookup anggota
  if (targetInputTemukanSiswa === 'kioskMemberInput') {
    handleScanMemberKiosk(resolvedCode);
  } else if (targetInputTemukanSiswa === 'kioskReturnerInput') {
    // Mode Pengembalian: langsung muat data siswa dan daftar buku yang sedang dipinjam!
    handleScanMemberKiosk(resolvedCode);
  } else if (targetInputTemukanSiswa === 'dashMemberScan') {
    if (target) {
      target.style.borderColor = '#10b981';
      target.style.background = '#f0fdf4';
      setTimeout(function() {
        target.style.borderColor = '#cbd5e1';
        target.style.background = '#ffffff';
      }, 1500);
      target.focus();
    }
  } else if (targetInputTemukanSiswa === 'dashReturnerScan') {
    if (target) {
      target.style.borderColor = '#10b981';
      target.style.background = '#f0fdf4';
      setTimeout(function() {
        target.style.borderColor = '#cbd5e1';
        target.style.background = '#ffffff';
      }, 1500);
      target.focus();
    }
  }

  playBeep('success');
}

var modalSiswaQrCode = null;

function toggleCameraModalSiswa() {
  var wrap = document.getElementById('modalSiswaCameraWrap');
  if (!wrap) return;
  if (wrap.style.display !== 'none') {
    tutupCameraModalSiswa();
  } else {
    wrap.style.display = 'block';
    if (typeof Html5Qrcode === 'undefined') {
      alert('Library scanner belum selesai dimuat.');
      return;
    }
    if (!modalSiswaQrCode) {
      modalSiswaQrCode = new Html5Qrcode('modalSiswaCameraView', {
        formatsToSupport: getScannerSupportedFormats()
      });
    }
    var config = { fps: 15, qrbox: { width: 220, height: 160 }, aspectRatio: 1.333334 };
    modalSiswaQrCode.start(
      { facingMode: 'environment' },
      config,
      function(decodedText) {
        playBeep('success');
        tutupCameraModalSiswa();
        fetch('api_scanner.php?action=lookup_member&code=' + encodeURIComponent(decodedText))
          .then(function(r){ return r.json(); })
          .then(function(d){
            if (d && d.status === 'success') {
              pilihSiswaDariModal(d.member.username, d.member.nisn, d.member.id, d.member.role);
            } else {
              var inp = document.getElementById('inputCariSiswa');
              if (inp) {
                inp.value = decodedText;
                cariSiswaSekarang(decodedText);
              }
            }
          })
          .catch(function() {
            var inp = document.getElementById('inputCariSiswa');
            if (inp) {
              inp.value = decodedText;
              cariSiswaSekarang(decodedText);
            }
          });
      },
      function() {}
    ).catch(function(err) {
      console.warn('Modal student camera start error:', err);
    });
  }
}

function tutupCameraModalSiswa() {
  var wrap = document.getElementById('modalSiswaCameraWrap');
  if (wrap) wrap.style.display = 'none';
  if (modalSiswaQrCode) {
    modalSiswaQrCode.stop().then(function() {
      modalSiswaQrCode.clear();
    }).catch(function(){});
  }
}

/* ============================================================
   LAPORAN BULANAN (IN-APP INTEGRATED — BIRU LAUT & PUTIH)
   ============================================================ */
var lbChartSiswa    = null;
var lbChartGuru     = null;
var lbChartKategori = null;
var lbChartTren     = null;

var LB_NAMA_BULAN = [
  '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

var LB_PALETTE_OCEAN = [
  '#0284c7', '#0ea5e9', '#38bdf8', '#0369a1', '#0284c7',
  '#06b6d4', '#6366f1', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6'
];

var LB_PALETTE_GURU = [
  '#0d9488', '#14b8a6', '#10b981', '#059669', '#34d399',
  '#2dd4bf', '#047857', '#065f46', '#6ee7b7', '#14b8a6'
];

var LB_PALETTE_PASTEL = [
  'rgba(2,132,199,0.85)',  'rgba(14,165,233,0.85)', 'rgba(56,189,248,0.85)',
  'rgba(6,182,212,0.85)',  'rgba(99,102,241,0.85)', 'rgba(16,185,129,0.85)',
  'rgba(245,158,11,0.85)', 'rgba(236,72,153,0.85)', 'rgba(139,92,246,0.85)'
];

var lbInitDone = false;
function initLaporanBulanan() {
  var selTahun = document.getElementById('lbSelTahun');
  var selBulan = document.getElementById('lbSelBulan');
  if (!selTahun || !selBulan) return;

  if (!lbInitDone) {
    var now   = new Date();
    var tahun = now.getFullYear();
    var bulan = now.getMonth() + 1;

    selTahun.innerHTML = '';
    for (var y = tahun; y >= tahun - 4; y--) {
      var opt = document.createElement('option');
      opt.value = y; opt.textContent = y;
      if (y === tahun) opt.selected = true;
      selTahun.appendChild(opt);
    }
    selBulan.value = bulan;
    lbInitDone = true;
  }

  muatLaporanBulanan();
}

function muatLaporanBulanan() {
  var selBulan = document.getElementById('lbSelBulan');
  var selTahun = document.getElementById('lbSelTahun');
  if (!selBulan || !selTahun) return;

  var bulan = selBulan.value;
  var tahun = selTahun.value;

  var judulEl = document.getElementById('lbJudulBulan');
  if (judulEl) {
    judulEl.textContent = 'Periode: ' + LB_NAMA_BULAN[parseInt(bulan, 10)] + ' ' + tahun;
  }

  setLbLoading('lbWrapSiswa');
  setLbLoading('lbWrapGuru');
  setLbLoading('lbWrapKategori');
  setLbLoading('lbWrapTren');

  var legS = document.getElementById('lbLegendSiswa'); if (legS) legS.innerHTML = '';
  var legG = document.getElementById('lbLegendGuru');  if (legG) legG.innerHTML = '';
  var legK = document.getElementById('lbLegendKategori'); if (legK) legK.innerHTML = '';
  resetLbStats();

  fetch('get_laporan_bulanan.php?bulan=' + bulan + '&tahun=' + tahun)
    .then(function(res) { return res.json(); })
    .then(function(data) {
      if (data.status !== 'success') {
        var msg = data.message || 'Gagal memuat data laporan';
        showLbError('lbWrapSiswa', msg);
        showLbError('lbWrapGuru', msg);
        showLbError('lbWrapKategori', msg);
        showLbError('lbWrapTren', msg);
        return;
      }
      renderLbStatCards(data.ringkasan || {});
      renderLbChartSiswa(data.kunjungan_siswa || []);
      renderLbChartGuru(data.kunjungan_guru || []);
      renderLbChartKategori(data.kategori_pinjam || []);
      renderLbChartTren(data.tren_harian || [], bulan, tahun);
    })
    .catch(function(err) {
      var msg = 'Tidak dapat terhubung ke server';
      showLbError('lbWrapSiswa', msg);
      showLbError('lbWrapGuru', msg);
      showLbError('lbWrapKategori', msg);
      showLbError('lbWrapTren', msg);
    });
}

function resetLbStats() {
  ['lb_s1', 'lb_s2', 'lb_s3', 'lb_s4', 'lb_s5', 'lb_s6'].forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.textContent = '—';
  });
}

function renderLbStatCards(r) {
  var s1 = document.getElementById('lb_s1'); if (s1) s1.textContent = r.total_pinjam ?? 0;
  var s2 = document.getElementById('lb_s2'); if (s2) s2.textContent = r.dikembalikan ?? 0;
  var s3 = document.getElementById('lb_s3'); if (s3) s3.textContent = r.terlambat ?? 0;
  var s4 = document.getElementById('lb_s4'); if (s4) s4.textContent = r.anggota_aktif ?? 0;
  var s5 = document.getElementById('lb_s5'); if (s5) s5.textContent = r.top_peminjam || '—';
  var s6 = document.getElementById('lb_s6');
  if (s6) {
    var tb = r.top_buku || '—';
    s6.textContent = tb.length > 28 ? tb.substring(0, 28) + '…' : tb;
    s6.title = tb;
  }
}

function renderLbChartSiswa(data) {
  var wrap = document.getElementById('lbWrapSiswa');
  if (!wrap) return;
  if (!data || data.length === 0) {
    showLbEmpty('lbWrapSiswa', 'Belum ada data kunjungan siswa bulan ini');
    return;
  }

  wrap.innerHTML = '<canvas id="cvLbSiswa"></canvas>';
  var ctx = document.getElementById('cvLbSiswa').getContext('2d');

  var labels = data.map(function(d) {
    var label = d.jurusan || '—';
    if (d.kelas && d.kelas !== '—') label += ' · ' + d.kelas;
    return label;
  });
  var values = data.map(function(d) { return parseInt(d.total, 10) || 0; });
  var total  = values.reduce(function(a, b) { return a + b; }, 0);
  var colors = data.map(function(_, i) { return LB_PALETTE_OCEAN[i % LB_PALETTE_OCEAN.length]; });

  if (lbChartSiswa) {
    try { lbChartSiswa.destroy(); } catch(e){}
  }

  lbChartSiswa = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Kunjungan',
        data: values,
        backgroundColor: colors,
        borderRadius: 8,
        borderSkipped: false,
        barThickness: 28,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(ctx) {
              var pct = total > 0 ? Math.round(ctx.raw / total * 100) : 0;
              return ' ' + ctx.raw + ' kunjungan (' + pct + '%)';
            }
          }
        }
      },
      scales: {
        x: { beginAtZero: true, grid: { color: 'rgba(2,132,199,0.06)' }, ticks: { stepSize: 1, font: { size: 12 } } },
        y: { grid: { display: false }, ticks: { font: { size: 12, weight: '600' }, color: '#0f172a' } }
      }
    }
  });

  var leg = document.getElementById('lbLegendSiswa');
  if (leg) {
    leg.innerHTML = '';
    data.forEach(function(d, i) {
      var pct = total > 0 ? Math.round(parseInt(d.total, 10) / total * 100) : 0;
      var labelLeg = escHtml(d.jurusan || '—');
      if (d.kelas && d.kelas !== '—') labelLeg += ' <span style="font-size:11px;color:#64748b;font-weight:400">Kelas ' + escHtml(d.kelas) + '</span>';
      leg.innerHTML +=
        '<div style="display:flex;align-items:center;gap:10px;font-size:13px">' +
          '<div style="width:12px;height:12px;border-radius:3px;flex-shrink:0;background:' + colors[i] + '"></div>' +
          '<span style="flex:1;color:#0f172a">' + labelLeg + '</span>' +
          '<span style="font-weight:700;color:#0284c7;font-size:14px">' + d.total + '</span>' +
          '<span style="font-size:11px;color:#64748b">(' + pct + '%)</span>' +
        '</div>';
    });
  }
}

function renderLbChartGuru(data) {
  var wrap = document.getElementById('lbWrapGuru');
  if (!wrap) return;
  if (!data || data.length === 0) {
    showLbEmpty('lbWrapGuru', 'Belum ada data kunjungan guru bulan ini');
    return;
  }

  wrap.innerHTML = '<canvas id="cvLbGuru"></canvas>';
  var ctx = document.getElementById('cvLbGuru').getContext('2d');

  var labels = data.map(function(d) { return d.jurusan || '—'; });
  var values = data.map(function(d) { return parseInt(d.total, 10) || 0; });
  var total  = values.reduce(function(a, b) { return a + b; }, 0);
  var colors = data.map(function(_, i) { return LB_PALETTE_GURU[i % LB_PALETTE_GURU.length]; });

  if (lbChartGuru) {
    try { lbChartGuru.destroy(); } catch(e){}
  }

  lbChartGuru = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Kunjungan',
        data: values,
        backgroundColor: colors,
        borderRadius: 8,
        borderSkipped: false,
        barThickness: 28,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(ctx) {
              var pct = total > 0 ? Math.round(ctx.raw / total * 100) : 0;
              return ' ' + ctx.raw + ' kunjungan (' + pct + '%)';
            }
          }
        }
      },
      scales: {
        x: { beginAtZero: true, grid: { color: 'rgba(2,132,199,0.06)' }, ticks: { stepSize: 1, font: { size: 12 } } },
        y: { grid: { display: false }, ticks: { font: { size: 12, weight: '600' }, color: '#0f172a' } }
      }
    }
  });

  var leg = document.getElementById('lbLegendGuru');
  if (leg) {
    leg.innerHTML = '';
    data.forEach(function(d, i) {
      var pct = total > 0 ? Math.round(parseInt(d.total, 10) / total * 100) : 0;
      leg.innerHTML +=
        '<div style="display:flex;align-items:center;gap:10px;font-size:13px">' +
          '<div style="width:12px;height:12px;border-radius:3px;flex-shrink:0;background:' + colors[i] + '"></div>' +
          '<span style="flex:1;color:#0f172a">' + escHtml(d.jurusan || '—') + '</span>' +
          '<span style="font-weight:700;color:#0d9488;font-size:14px">' + d.total + '</span>' +
          '<span style="font-size:11px;color:#64748b">(' + pct + '%)</span>' +
        '</div>';
    });
  }
}

function renderLbChartKategori(data) {
  var wrap = document.getElementById('lbWrapKategori');
  if (!wrap) return;
  if (!data || data.length === 0) {
    showLbEmpty('lbWrapKategori', 'Belum ada data peminjaman bulan ini');
    return;
  }

  wrap.innerHTML = '<canvas id="cvLbKategori"></canvas>';
  var ctx = document.getElementById('cvLbKategori').getContext('2d');

  var labels = data.map(function(d) { return d.kategori || 'Lainnya'; });
  var values = data.map(function(d) { return parseInt(d.total, 10) || 0; });
  var total  = values.reduce(function(a, b) { return a + b; }, 0);
  var colors = data.map(function(_, i) { return LB_PALETTE_PASTEL[i % LB_PALETTE_PASTEL.length]; });

  if (lbChartKategori) {
    try { lbChartKategori.destroy(); } catch(e){}
  }

  lbChartKategori = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: labels,
      datasets: [{
        data: values,
        backgroundColor: colors,
        borderWidth: 2,
        borderColor: '#ffffff',
        hoverOffset: 8,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '62%',
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(ctx) {
              var pct = total > 0 ? Math.round(ctx.raw / total * 100) : 0;
              return ' ' + ctx.raw + ' peminjaman (' + pct + '%)';
            }
          }
        }
      }
    }
  });

  var leg = document.getElementById('lbLegendKategori');
  if (leg) {
    leg.innerHTML = '';
    data.forEach(function(d, i) {
      var pct = total > 0 ? Math.round(parseInt(d.total, 10) / total * 100) : 0;
      leg.innerHTML +=
        '<div style="display:flex;align-items:center;gap:10px;font-size:13px">' +
          '<div style="width:12px;height:12px;border-radius:3px;flex-shrink:0;background:' + colors[i] + '"></div>' +
          '<span style="flex:1;color:#0f172a">' + escHtml(d.kategori || '—') + '</span>' +
          '<span style="font-weight:700;color:#0284c7;font-size:14px">' + d.total + '</span>' +
          '<span style="font-size:11px;color:#64748b">(' + pct + '%)</span>' +
        '</div>';
    });
  }
}

function renderLbChartTren(data, bulan, tahun) {
  var wrap = document.getElementById('lbWrapTren');
  if (!wrap) return;
  if (!data || data.length === 0) {
    showLbEmpty('lbWrapTren', 'Belum ada data tren peminjaman bulan ini');
    return;
  }

  wrap.innerHTML = '<canvas id="cvLbTren"></canvas>';
  var ctx = document.getElementById('cvLbTren').getContext('2d');

  var labels = data.map(function(d) { return d.hari; });
  var values = data.map(function(d) { return parseInt(d.total, 10) || 0; });

  var gradient = ctx.createLinearGradient(0, 0, 0, 240);
  gradient.addColorStop(0, 'rgba(2, 132, 199, 0.28)');
  gradient.addColorStop(1, 'rgba(2, 132, 199, 0.01)');

  if (lbChartTren) {
    try { lbChartTren.destroy(); } catch(e){}
  }

  lbChartTren = new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: 'Peminjaman',
        data: values,
        borderColor: '#0284c7',
        backgroundColor: gradient,
        borderWidth: 2.5,
        pointBackgroundColor: '#0284c7',
        pointBorderColor: '#ffffff',
        pointBorderWidth: 2,
        pointRadius: 4,
        pointHoverRadius: 7,
        fill: true,
        tension: 0.35,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            title: function(items) {
              return 'Tanggal ' + items[0].label + ' ' + LB_NAMA_BULAN[parseInt(bulan, 10)] + ' ' + tahun;
            },
            label: function(ctx) { return ' ' + ctx.raw + ' peminjaman'; }
          }
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { font: { size: 11 }, color: '#64748b', maxTicksLimit: 15 }
        },
        y: {
          beginAtZero: true,
          grid: { color: 'rgba(2,132,199,0.06)' },
          ticks: { stepSize: 1, font: { size: 11 }, color: '#64748b' }
        }
      }
    }
  });
}

function setLbLoading(id) {
  var el = document.getElementById(id);
  if (el) el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#0284c7;font-size:13px;gap:8px"><span>⏳</span> Memuat data laporan...</div>';
}
function showLbEmpty(id, msg) {
  var el = document.getElementById(id);
  if (el) el.innerHTML = '<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:#64748b;font-size:13px;gap:6px"><span style="font-size:24px">📭</span><span>' + escHtml(msg) + '</span></div>';
}
function showLbError(id, msg) {
  var el = document.getElementById(id);
  if (el) el.innerHTML = '<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:#ef4444;font-size:13px;gap:6px"><span style="font-size:24px">⚠️</span><span>' + escHtml(msg) + '</span></div>';
}
function escHtml(s) {
  return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function cetakLaporanBulanan() {
  window.print();
}


