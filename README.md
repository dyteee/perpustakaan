# Sistem Informasi Perpustakaan Digital — SMK Negeri 1 Ketapang

Aplikasi manajemen perpustakaan sekolah terpadu untuk **SMK Negeri 1 Ketapang** (Kalimantan Barat). Aplikasi ini menggabungkan **Laravel 12** dan modul **PHP Legacy API** dalam satu sistem yang mendukung operasional perpustakaan fisik (barcode scanner, kartu anggota depan-belakang, cetak struk peminjaman, denda dinamis) sekaligus koleksi bacaan digital (PDF).

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)
- [Struktur Direktori](#struktur-direktori)
- [Instalasi Lokal (XAMPP / Laravel)](#instalasi-lokal-xampp--laravel)
- [Catatan Deployment Shared Hosting](#catatan-deployment-shared-hosting)
- [Daftar Endpoint Penting](#daftar-endpoint-penting)

---

## Fitur Utama

### 1. Multi-Role & Autentikasi Anggota
- **3 Peran Pengguna:** `admin` (pustakawan/petugas), `guru`, dan `siswa`.
- **ID Anggota Otomatis Berbasis Tahun (`YYYY-NNNNNN`):** Setiap anggota memiliki kode unik seperti `2026-000001` yang otomatis berlanjut sesuai tahun pendaftaran (misal `2027-000001` pada tahun berikutnya), dikelola melalui `App\Models\User` dan `resources/legacy/member_code_helper.php`.
- Mendukung login menggunakan username, NISN, atau ID Anggota, serta opsi **Google Login** dan pengaturan profil/ganti kata sandi.

### 2. Scanner Sirkulasi & Pencarian Buku Manual
- Mendukung **USB Hardware Barcode Scanner**, **Kamera Perangkat** (`html5-qrcode`), dan **Upload Foto Barcode**.
- **Mode Peminjaman & Pengembalian:**
  - Transaksi cepat 1 buku (**Quick Scanner** di Dashboard) maupun banyak buku sekaligus dalam 1 konfirmasi (**Workstation Scanner / Batch Loan & Batch Return**).
  - **Pencarian Buku Manual:** Admin dapat mengetik judul buku dan memilih langsung **nomor eksemplar** yang tersedia (`BK-XXXXXX-XX`) untuk dipinjam atau dikembalikan.
- Log aktivitas sirkulasi sesi berjalan lengkap dengan tombol cetak struk langsung.

### 3. Sistem Cetak Struk Bukti Peminjaman (`cetak_struk_peminjaman.php`)
- Tersedia langsung setelah transaksi peminjaman di **Workstation Scanner**, **Dashboard Quick Scanner**, **Log Scanner**, **Tabel Data Peminjaman (Admin/Guru/Siswa)**, dan halaman daftar peminjaman Laravel (`/loans`).
- Mendukung **1 buku** maupun **gabungan banyak buku sekaligus** dalam satu struk (`?ids=...` atau `?user_id=...&active=1`).
- Menampilkan:
  - Identitas peminjam (**Nama Peminjam**, **ID Anggota**, **NISN**, **Status / Kelas / Jurusan**).
  - Daftar buku yang dipinjam, kode eksemplar, tanggal pinjam, dan **batas tanggal kembali**.
  - **Kotak Ketentuan & Peringatan Denda:** Mencantumkan peringatan bahwa **jika buku yang dipinjam hilang atau rusak berat, peminjam akan dikenakan denda atau wajib mengganti buku**, serta informasi tarif denda keterlambatan per hari.
  - Barcode Code-128 ID anggota untuk mempermudah pemindaian saat pengembalian.
- Mendukung pilihan ukuran kertas cetak: **Thermal 80mm**, **Thermal 58mm**, dan **Standar A5 / A4**.

### 4. Kartu Perpustakaan 2-Sisi (Depan-Belakang) & Barcode Siswa (`cetak_kartu_siswa.php`)
- Desain kartu potret **depan dan belakang berdampingan** dengan garis lipat putus-putus di tengah:
  - **Sisi Depan:** Header oranye **SMK Negeri 1 Ketapang** dengan **Logo Kalimantan Barat** & **Logo SMKN 1 Ketapang**, judul *Kartu Perpustakaan*, kotak pas foto, serta data **ID Anggota**, **Nama**, **NISN**, dan **Kelas**.
  - **Sisi Belakang:** **Tata Tertib Pemakaian Kartu**, **Barcode Code-128** berukuran besar, dan footer kontak sekolah `(0534) 31555` | `smkn1ketapang.sch.id`.
- Dilengkapi pencarian, filter jurusan/kelas/peran, sistem slide pagination, cetak slide aktif atau cetak semua PDF (`A4 Landscape`, 4 kartu depan-belakang per halaman), serta pratinjau kartu satuan di modal dashboard.

### 5. Manajemen Denda Dinamis
- Admin dapat mengatur **tarif denda keterlambatan per hari** langsung dari halaman **Manajemen Denda** (disimpan di tabel `pengaturan` kunci `tarif_denda`), termasuk opsi menghitung ulang denda pinjaman terlambat yang sedang aktif.
- Saat pengembalian di Workstation Scanner, admin juga dapat melakukan **edit/override nominal denda** per item bila diperlukan.
- Mendukung pelunasan denda (`lunas_denda.php`), filter status lunas/belum lunas, dan ekspor laporan denda ke CSV.

### 6. Katalog Buku, E-Book PDF & Label Barcode Buku
- Pengelolaan data koleksi buku (judul, penulis, penerbit, ISBN, call number, kategori, cover, jumlah stok per eksemplar, dan file PDF).
- Fitur **Baca PDF Online**, **Favorit**, **Riwayat Bacaan**, dan **Ulasan Buku** untuk guru & siswa.
- Cetak label barcode eksemplar buku melalui `cetak_label_buku.php` atau route Laravel `/books-labels/print`.

### 7. Import Massal Anggota & Buku (Excel / CSV)
- Mendukung import file `.csv`, `.xls`, dan `.xlsx` menggunakan `phpoffice/phpspreadsheet`.
- **Import Anggota (`import_users.php`):** Mendukung format standar maupun format ekspor Dapodik / daftar hadir (`NISN / NIS`, blok `Kelas : ...`), deteksi header otomatis, skip duplikat aman, dan pembuatan `kode_anggota` otomatis.
- **Import Buku (`import_buku.php`):** Menambahkan ratusan judul buku sekaligus dari spreadsheet.

### 8. Statistik, Grafik & Laporan
- Dashboard ringkasan koleksi, peminjaman aktif, dan keterlambatan.
- Grafik tren kunjungan 7 hari terakhir, 5 buku paling sering dipinjam/dibaca, jurusan paling aktif, serta ekspor laporan CSV (`export_laporan.php`).

---

## Teknologi yang Digunakan

- **Backend:** PHP `^8.2`, Laravel `^12.0`, MySQL / MariaDB
- **Library PHP:** `phpoffice/phpspreadsheet` `^5.8`
- **Frontend:** Blade, Vanilla JS (`public/script.js`), Tailwind CSS `^3.1` / `@tailwindcss/vite`, Alpine.js, Vite `^7.0`
- **Barcode & Scanner:** `jsbarcode`, `qrcode`, `html5-qrcode`

---

## Struktur Direktori

```text
perpustakaan/
├── app/
│   ├── Http/Controllers/     # Controller Laravel (Auth, Book, Loan, Circulation, dll.)
│   └── Models/               # Model Eloquent (User, Book, Loan, Category, Visit)
├── database/
│   └── migrations/           # Migrasi skema database (users, books, loans, visits, biodata, kode_anggota)
├── public/
│   ├── assets/               # Logo sekolah (logo.png), logo Kalbar (logo-kalbar.svg), JsBarcode lokal
│   ├── script.js             # Logika utama SPA dashboard admin, guru & siswa
│   ├── index.php             # Entry point Laravel
│   └── *.php                 # Bridge forwarder untuk shared hosting subfolder /public/
├── resources/
│   ├── legacy/               # Endpoint PHP native (sirkulasi, cetak kartu, cetak struk, import, denda, laporan)
│   └── views/                # Tampilan Blade (index.blade.php, loans, books, circulation, auth)
├── routes/
│   └── web.php               # Routing Laravel & fallback routing ke resources/legacy/*.php
└── bootstrap/app.php         # Konfigurasi middleware & pengecualian CSRF untuk endpoint legacy
```

---

## Instalasi Lokal (XAMPP / Laravel)

### Prasyarat
- PHP >= 8.2 (dengan ekstensi `mysqli`, `pdo_mysql`, `gd`, `zip`, `mbstring`)
- Composer
- Node.js & NPM
- MySQL / MariaDB (misal melalui XAMPP)

### Langkah Setup
1. **Salin proyek ke direktori web server** (misal `c:\xampp\htdocs\perpustakaan`).
2. **Install dependensi PHP dan JavaScript:**
   ```bash
   composer install
   npm install
   npm run build
   ```
3. **Konfigurasi Environment (`.env`):**
   Salin `.env.example` menjadi `.env` (jika belum ada), lalu sesuaikan koneksi database MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=perpustakaan
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. **Generate key & jalankan migrasi database:**
   ```bash
   php artisan key:generate
   php artisan migrate
   ```
   *(Jika Anda sudah memiliki file dump SQL database `perpustakaan`, impor terlebih dahulu ke MySQL sebelum atau sesuai kebutuhan migrasi.)*
5. **Jalankan aplikasi:**
   - Via Laravel Artisan server:
     ```bash
     php artisan serve
     ```
     Lalu buka `http://127.0.0.1:8000` di browser.
   - Atau via Apache XAMPP di `http://localhost/perpustakaan/public/`.

---

## Catatan Deployment Shared Hosting

Jika aplikasi dijalankan pada shared hosting dengan URL subfolder `/public/` (contoh: `https://domain-anda.com/public/`):
1. Semua pemanggilan endpoint di `public/script.js` menggunakan path relatif (tanpa awalan `/`) agar tidak keluar dari folder `/public/`.
2. File bridge berikut **wajib ikut berada di folder `public/`** agar langsung meneruskan eksekusi ke `resources/legacy/` menggunakan `chdir(...)`:
   - `public/api_scanner.php`
   - `public/cetak_kartu_siswa.php`
   - `public/cetak_struk_peminjaman.php`
   - `public/get_denda.php`
   - `public/lunas_denda.php`
   - `public/import_users.php`
   - `public/import_buku.php`
3. Pastikan folder `public/uploads/` dan `storage/` memiliki izin tulis (writable) untuk upload cover buku, file PDF, dan foto profil.
4. Setelah memperbarui view Blade atau konfigurasi, jalankan:
   ```bash
   php artisan view:clear
   php artisan config:clear
   ```

---

## Daftar Endpoint Penting

| Fitur | Endpoint | Keterangan |
|---|---|---|
| Halaman Utama / SPA | `/` | Dashboard Admin, Guru, dan Siswa |
| API Scanner Sirkulasi | `api_scanner.php` | `lookup_book`, `lookup_member`, `quick_loan`, `quick_return`, `batch_loan`, `batch_return` |
| Cetak Struk Peminjaman | `cetak_struk_peminjaman.php` | Parameter: `?ids=1,2`, `?id=1`, `?user_id=1&active=1`, `?laravel_loan_id=1`, `?paper=80mm\|58mm\|a5`, `?autoprint=1` |
| Cetak Kartu & Barcode Siswa | `cetak_kartu_siswa.php` | Parameter opsional: `?id=...`, `?kelas=10`, `?all=1`, `?autoprint=1` |
| Cetak Label Barcode Buku | `cetak_label_buku.php` / `/books-labels/print` | Cetak barcode & QR eksemplar buku |
| Manajemen Denda | `get_denda.php`, `lunas_denda.php`, `/api/denda` | Ambil daftar denda, ubah tarif denda, tandai lunas |
| Import Massal | `import_users.php`, `import_buku.php` | Upload `.csv`, `.xls`, atau `.xlsx` |
| Ekspor Laporan | `export_laporan.php` | Ekspor data laporan ke CSV |
