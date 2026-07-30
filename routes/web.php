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

Route::get('/', function () {
    $latestBooks = \App\Models\Book::latest()->take(5)->get();
    
    $myLoans = [];
    $user = null;
    
    if (Auth::check() && !Auth::user()->isAdmin()) {
        $user = Auth::user();
        $myLoans = \App\Models\Loan::with('book')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    return view('index', compact('latestBooks', 'myLoans', 'user'));
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Buku
    Route::get('/books/{book}/read', [BookController::class, 'read'])->name('books.read');
    Route::patch('/books/{book}/stock', [BookController::class, 'updateStock'])->name('books.updateStock');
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
        
        // Admin actions for loans
        Route::patch('/loans/{loan}/approve-borrow', [LoanController::class, 'approveBorrow'])->name('admin.loans.approve_borrow');
        Route::patch('/loans/{loan}/reject-borrow', [LoanController::class, 'rejectBorrow'])->name('admin.loans.reject_borrow');
        Route::patch('/loans/{loan}/approve-return', [LoanController::class, 'approveReturn'])->name('admin.loans.approve_return');
        Route::patch('/loans/{loan}/approve-extend', [LoanController::class, 'approveExtend'])->name('admin.loans.approve_extend');
    });

    // Profile photo upload
    Route::post('/profile/photo', [\App\Http\Controllers\ProfileController::class, 'updatePhoto'])->name('profile.photo');

    // User loan actions
    Route::post('/user/loans/request/{book}', [LoanController::class, 'requestBorrow'])->name('user.loans.request');
    Route::patch('/user/loans/{loan}/return', [LoanController::class, 'requestReturn'])->name('user.loans.return');
    Route::patch('/user/loans/{loan}/extend', [LoanController::class, 'requestExtend'])->name('user.loans.extend');
});

// Legacy PHP script routing fallback
Route::any('/{file}.php', function ($file) {
    $path = resource_path("legacy/{$file}.php");
    if (file_exists($path)) {
        chdir(resource_path('legacy'));
        require_once $path;
        exit;
    }
    abort(404);
});

Route::get('/test-spreadsheet', function() {
    return [
        'class_exists' => class_exists('\PhpOffice\PhpSpreadsheet\IOFactory'),
        'use_spreadsheet' => class_exists('\PhpOffice\PhpSpreadsheet\IOFactory') ? 'yes' : 'no'
    ];
});
