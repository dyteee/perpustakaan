<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\CirculationController;

Route::get('/', function () {
    return view('index');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::get('/dashboard', function () {
    return redirect('/');
})->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Buku
    Route::resource('books', BookController::class);

    // Kategori
    Route::resource('categories', CategoryController::class);

    // Peminjaman
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/loans/create', [LoanController::class, 'create'])->name('loans.create')->middleware('admin');
    Route::post('/loans', [LoanController::class, 'store'])->name('loans.store')->middleware('admin');
    Route::get('/loans/{loan}', [LoanController::class, 'show'])->name('loans.show');
    Route::patch('/loans/{loan}/return', [LoanController::class, 'returnBook'])->name('loans.return')->middleware('admin');

    // Kunjungan
    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
    Route::post('/visits', [VisitController::class, 'store'])->name('visits.store');

    // Admin only routes
    Route::middleware('admin')->group(function () {

        // Manajemen User
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Laporan
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    });
});

// Cetak Barcode & QR Code Label Buku (Akses langsung tanpa terblokir login)
Route::get('/books-labels/print', [CirculationController::class, 'printLabels'])->name('books.labels.print');

// API Endpoint Scanner Sirkulasi & Transaksi Cepat (Digunakan langsung di Dashboard Admin)
Route::prefix('circulation')->name('circulation.')->group(function () {
    Route::get('/lookup-book', [CirculationController::class, 'lookupBook'])->name('lookup.book');
    Route::get('/lookup-member', [CirculationController::class, 'lookupMember'])->name('lookup.member');
    Route::post('/quick-loan', [CirculationController::class, 'quickLoan'])->name('quick.loan');
    Route::post('/quick-return', [CirculationController::class, 'quickReturn'])->name('quick.return');
});

// Legacy PHP script routing fallback (Diberi proteksi keamanan & filter blacklist)
$handleLegacyPhp = function ($file) {
    // 1. Blokir file sensitif / internal maintenance
    $blocked = [
        'koneksi', 'auth_check', 'fix_table', 'update_db',
        'debug_riwayat', 'convert', 'buat_folder_uploads',
        'patch', 'artisan', 'composer', 'phpunit'
    ];
    if (in_array(strtolower($file), $blocked)) {
        abort(403, 'Akses ke berkas internal ini ditolak demi keamanan.');
    }

    $legacyPath = resource_path("legacy/{$file}.php");
    if (file_exists($legacyPath)) {
        chdir(resource_path('legacy'));
        require_once $legacyPath;
        exit;
    }
    $rootPath = base_path("{$file}.php");
    if (file_exists($rootPath)) {
        chdir(base_path());
        require_once $rootPath;
        exit;
    }
    abort(404);
};

Route::any('/{file}.php', $handleLegacyPhp)->where('file', '^[a-zA-Z0-9_-]+$');
Route::any('/public/{file}.php', $handleLegacyPhp)->where('file', '^[a-zA-Z0-9_-]+$');

// ---- Dedicated API Denda (pure Laravel, tidak terpengaruh masalah legacy PHP) ----
$handleApiDenda = function (\Illuminate\Http\Request $req) {
    // Auth check: gunakan Laravel auth ATAU session legacy ATAU admin_token
    $isAdmin = false;
    if (auth()->check() && auth()->user()->role === 'admin') {
        $isAdmin = true;
    } elseif (session('role') === 'admin' || ($req->session()->has('role') && $req->session()->get('role') === 'admin')) {
        $isAdmin = true;
    } elseif ($req->input('admin_token') === 'smeksa_admin') {
        $isAdmin = true;
    }
    if (!$isAdmin) {
        return response()->json(['status' => 'error', 'message' => 'Akses ditolak: Hanya admin yang dapat mengatur denda'], 403);
    }

    try {
        $action = $req->input('action', 'lunas');

        // Pastikan tabel pengaturan ada
        \DB::statement("CREATE TABLE IF NOT EXISTS pengaturan (kunci VARCHAR(50) PRIMARY KEY, nilai TEXT)");
        \DB::statement("INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES ('tarif_denda', '1000')");

        if ($action === 'get_tarif') {
            $row = \DB::table('pengaturan')->where('kunci', 'tarif_denda')->first();
            $tarif = ($row && is_numeric($row->nilai)) ? intval($row->nilai) : 1000;
            return response()->json(['status' => 'success', 'tarif_denda' => $tarif]);
        }

        if ($action === 'set_tarif') {
            $tarif = max(0, intval($req->input('tarif', 1000)));
            \DB::table('pengaturan')->updateOrInsert(
                ['kunci' => 'tarif_denda'],
                ['nilai' => (string)$tarif]
            );
            if (intval($req->input('update_active', 1))) {
                $today = date('Y-m-d');
                \DB::statement("UPDATE peminjaman SET denda = GREATEST(0, DATEDIFF('$today', tgl_kembali)) * $tarif WHERE (status = 'dipinjam' OR status = 'terlambat') AND tgl_kembali < '$today' AND denda_lunas = 0");
            }
            return response()->json([
                'status' => 'success',
                'message' => 'Tarif denda berhasil diatur menjadi Rp ' . number_format($tarif, 0, ',', '.') . '/hari',
                'tarif_denda' => $tarif
            ]);
        }

        if ($action === 'update_nominal') {
            $pinjamId = intval($req->input('pinjam_id', 0));
            if ($pinjamId <= 0) return response()->json(['status' => 'error', 'message' => 'ID tidak valid']);
            $nominal = max(0, intval($req->input('nominal', 0)));
            $isLunas = ($nominal === 0) ? 1 : intval($req->input('lunas', 0));
            \DB::table('peminjaman')->where('id', $pinjamId)->update(['denda' => $nominal, 'denda_lunas' => $isLunas]);
            return response()->json([
                'status' => 'success',
                'message' => 'Denda berhasil diubah menjadi Rp ' . number_format($nominal, 0, ',', '.')
            ]);
        }

        // Default: tandai lunas
        $pinjamId = intval($req->input('pinjam_id', 0));
        if ($pinjamId <= 0) return response()->json(['status' => 'error', 'message' => 'ID tidak valid']);
        \DB::table('peminjaman')->where('id', $pinjamId)->update(['denda_lunas' => 1]);
        return response()->json(['status' => 'success', 'message' => 'Denda ditandai lunas']);

    } catch (\Throwable $e) {
        return response()->json(['status' => 'error', 'message' => 'Server Error: ' . $e->getMessage()], 500);
    }
};

Route::any('/api/denda', $handleApiDenda);
Route::any('/public/api/denda', $handleApiDenda);

Route::get('/test-spreadsheet', function() {
    return [
        'class_exists' => class_exists('\PhpOffice\PhpSpreadsheet\IOFactory'),
        'use_spreadsheet' => class_exists('\PhpOffice\PhpSpreadsheet\IOFactory') ? 'yes' : 'no'
    ];
});
