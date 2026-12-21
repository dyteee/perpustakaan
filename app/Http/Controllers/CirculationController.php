<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CirculationController extends Controller
{
    /**
     * Lookup data buku via scan barcode / QR / nomor panggil / ISBN / ID.
     */
    public function lookupBook(Request $request): JsonResponse
    {
        $query = $request->input('code') ?? $request->input('query');
        if (!$query) {
            return response()->json([
                'success' => false,
                'message' => 'Kode buku atau barcode tidak boleh kosong.',
            ], 422);
        }

        $parsed = Book::parseCopyCode($query);
        $book = Book::findByCode($query);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Buku dengan kode/barcode "' . e($query) . '" tidak ditemukan dalam katalog.',
            ], 404);
        }

        $book->load('category');
        
        $activeLoan = null;
        if ($parsed['is_copy']) {
            $activeLoan = Loan::with(['user', 'book'])
                ->where('book_id', $book->id)
                ->where('book_copy_code', $parsed['copy_barcode'])
                ->where('status', 'borrowed')
                ->latest('loan_date')
                ->first();
        } else {
            $activeLoan = Loan::findActiveLoanByBook($book->id);
        }

        $activeLoanData = null;
        if ($activeLoan) {
            $activeLoanData = [
                'id' => $activeLoan->id,
                'user_id' => $activeLoan->user_id,
                'user_name' => $activeLoan->user->username ?? 'Anggota #' . $activeLoan->user_id,
                'user_nisn' => $activeLoan->user->nisn ?? '-',
                'user_kelas' => $activeLoan->user->kelas ?? '',
                'user_jurusan' => $activeLoan->user->jurusan ?? '',
                'loan_date' => $activeLoan->loan_date ? $activeLoan->loan_date->format('d/m/Y') : '-',
                'due_date' => $activeLoan->due_date ? $activeLoan->due_date->format('d/m/Y') : '-',
                'is_overdue' => $activeLoan->isOverdue(),
                'days_late' => $activeLoan->days_late,
                'calculated_fine' => $activeLoan->calculateFine(),
                'formatted_fine' => 'Rp' . number_format($activeLoan->calculateFine(), 0, ',', '.'),
            ];
        }

        return response()->json([
            'success' => true,
            'book' => [
                'id' => $book->id,
                'book_code' => $book->book_code,
                'is_copy_scan' => $parsed['is_copy'],
                'copy_barcode' => $parsed['copy_barcode'],
                'copy_number' => $parsed['copy_number'],
                'title' => $book->title,
                'author' => $book->author,
                'isbn' => $book->isbn ?: '-',
                'call_number' => $book->call_number ?: '-',
                'category_name' => $book->category->name ?? 'Umum',
                'stock' => $book->stock,
                'available_stock' => $book->available_stock,
                'is_available' => $book->isAvailable(),
                'cover_url' => $book->cover_image_url,
            ],
            'active_loan' => $activeLoanData,
        ]);
    }

    /**
     * Lookup data peminjam (anggota/siswa/guru) via scan QR/Barcode NISN, ID, username.
     */
    public function lookupMember(Request $request): JsonResponse
    {
        $query = $request->input('code') ?? $request->input('query');
        if (!$query) {
            return response()->json([
                'success' => false,
                'message' => 'Kode kartu anggota atau NISN tidak boleh kosong.',
            ], 422);
        }

        $user = User::findByCode($query);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Anggota dengan NISN / ID "' . e($query) . '" tidak ditemukan.',
            ], 404);
        }

        $activeLoansCount = Loan::where('user_id', $user->id)
            ->where('status', 'borrowed')
            ->count();

        $overdueLoansCount = Loan::where('user_id', $user->id)
            ->where('status', 'borrowed')
            ->where('due_date', '<', now())
            ->count();

        return response()->json([
            'success' => true,
            'member' => [
                'id' => $user->id,
                'member_code' => $user->member_code,
                'username' => $user->username,
                'nisn' => $user->nisn ?: '-',
                'role' => ucfirst($user->role),
                'kelas' => $user->kelas ?: '-',
                'jurusan' => $user->jurusan ?: '-',
                'active_loans_count' => $activeLoansCount,
                'overdue_loans_count' => $overdueLoansCount,
            ],
        ]);
    }

    /**
     * Proses cepat peminjaman via Scanner.
     */
    public function quickLoan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required'],
            'book_id' => ['required'],
            'loan_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
        ]);

        // Resolusi user
        $user = is_numeric($validated['user_id'])
            ? User::find(intval($validated['user_id']))
            : User::findByCode($validated['user_id']);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Data peminjam (anggota) tidak valid.',
            ], 422);
        }

        // Resolusi buku & eksemplar
        $inputBook = (string)$validated['book_id'];
        $parsedBook = Book::parseCopyCode($inputBook);
        $book = is_numeric($inputBook)
            ? Book::find(intval($inputBook))
            : Book::findByCode($inputBook);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Buku tidak ditemukan.',
            ], 422);
        }

        // Cek ketersediaan
        if (!$book->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Stok buku "' . $book->title . '" sedang kosong atau sudah habis dipinjam.',
            ], 422);
        }

        // Tentukan target eksemplar
        $targetCopyNum = null;
        $targetCopyBarcode = null;

        if ($parsedBook['is_copy']) {
            $targetCopyNum = $parsedBook['copy_number'];
            $targetCopyBarcode = $parsedBook['copy_barcode'];

            // Cek apakah copy barcode ini sedang dipinjam
            $copyBorrowed = Loan::where('book_id', $book->id)
                ->where('book_copy_code', $targetCopyBarcode)
                ->where('status', 'borrowed')
                ->with('user')
                ->first();

            if ($copyBorrowed) {
                return response()->json([
                    'success' => false,
                    'message' => 'Salinan #' . $targetCopyNum . ' (' . $targetCopyBarcode . ') dari buku "' . $book->title . '" saat ini sedang dipinjam oleh ' . ($copyBorrowed->user->username ?? 'anggota lain') . '. Silakan pilih salinan lain.',
                ], 422);
            }
        } else {
            // Auto assign copy number pertama yang belum dipinjam
            $busyCopies = Loan::where('book_id', $book->id)
                ->where('status', 'borrowed')
                ->pluck('copy_number')
                ->filter()
                ->all();

            $maxStock = max(1, (int)$book->stock);
            for ($i = 1; $i <= $maxStock + 5; $i++) {
                if (!in_array($i, $busyCopies)) {
                    $targetCopyNum = $i;
                    break;
                }
            }
            if (!$targetCopyNum) $targetCopyNum = 1;
            $targetCopyBarcode = sprintf('BK-%06d-%02d', $book->id, $targetCopyNum);
        }

        // Cek apakah user sedang meminjam buku/salinan yang sama dan belum dikembalikan
        $alreadyBorrowedQuery = Loan::where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->where('status', 'borrowed');

        if ($parsedBook['is_copy']) {
            $alreadyBorrowedQuery->where('book_copy_code', $targetCopyBarcode);
        }

        $alreadyBorrowed = $alreadyBorrowedQuery->exists();

        if ($alreadyBorrowed) {
            $itemDesc = $parsedBook['is_copy'] ? ('salinan ' . $targetCopyBarcode) : 'buku ini';
            return response()->json([
                'success' => false,
                'message' => 'Anggota ini (' . $user->username . ') sedang meminjam ' . $itemDesc . ' dan belum mengembalikannya.',
            ], 422);
        }

        $loanDate = $validated['loan_date'] ?? Carbon::now()->format('Y-m-d');
        $dueDate = $validated['due_date'] ?? Carbon::now()->addDays(7)->format('Y-m-d');

        if (Carbon::parse($dueDate)->lte(Carbon::parse($loanDate))) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal jatuh tempo harus setelah tanggal pinjam.',
            ], 422);
        }

        $loan = Loan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'book_copy_code' => $targetCopyBarcode,
            'copy_number' => $targetCopyNum,
            'loan_date' => $loanDate,
            'due_date' => $dueDate,
            'status' => 'borrowed',
            'fine' => 0,
        ]);

        $loan->load(['user', 'book']);

        // Sinkronisasi otomatis ke tabel peminjaman & buku
        try {
            \Illuminate\Support\Facades\DB::table('peminjaman')->insert([
                'user_id' => $user->id,
                'username' => $user->username,
                'role' => in_array($user->role, ['guru', 'siswa']) ? $user->role : 'siswa',
                'buku_id' => $book->id,
                'judul_buku' => $book->title,
                'kategori_buku' => $book->category->name ?? 'Umum',
                'barcode_buku' => $targetCopyBarcode,
                'nomor_eksemplar' => $targetCopyNum,
                'tgl_pinjam' => Carbon::parse($loanDate)->format('Y-m-d H:i:s'),
                'tgl_kembali' => Carbon::parse($dueDate)->format('Y-m-d'),
                'status' => 'dipinjam',
                'denda' => 0,
                'denda_lunas' => 0,
            ]);
            \Illuminate\Support\Facades\DB::table('buku')->where('id', $book->id)->decrement('stok', 1);
        } catch (\Exception $e) {}

        return response()->json([
            'success' => true,
            'message' => 'Peminjaman berhasil dicatat untuk ' . $user->username . '! (Salinan #' . $targetCopyNum . ' • ' . $targetCopyBarcode . ')',
            'loan' => [
                'id' => $loan->id,
                'member_name' => $user->username,
                'member_nisn' => $user->nisn ?? '-',
                'book_title' => $book->title,
                'book_code' => $book->book_code,
                'copy_barcode' => $targetCopyBarcode,
                'copy_number' => $targetCopyNum,
                'loan_date' => Carbon::parse($loan->loan_date)->format('d/m/Y'),
                'due_date' => Carbon::parse($loan->due_date)->format('d/m/Y'),
                'available_stock' => $book->available_stock,
            ],
        ]);
    }

    /**
     * Proses cepat pengembalian via Scanner (Hanya dengan 1x scan kode buku!).
     */
    public function quickReturn(Request $request): JsonResponse
    {
        $code = $request->input('code') ?? $request->input('book_id') ?? $request->input('loan_id');

        if (!$code) {
            return response()->json([
                'success' => false,
                'message' => 'Kode barcode buku atau ID peminjaman harus disertakan.',
            ], 422);
        }

        $loan = null;

        // Jika dikirim langsung ID pinjaman numerik spesifik
        if ($request->has('loan_id') && is_numeric($request->input('loan_id'))) {
            $loan = Loan::with(['user', 'book'])->find(intval($request->input('loan_id')));
        }

        // Cari berdasarkan buku yang discan
        if (!$loan) {
            $parsedBook = Book::parseCopyCode((string)$code);
            $book = is_numeric($code)
                ? Book::find(intval($code))
                : Book::findByCode($code);

            if (!$book) {
                return response()->json([
                    'success' => false,
                    'message' => 'Buku dengan kode/barcode "' . e($code) . '" tidak ditemukan.',
                ], 404);
            }

            // 1. Coba cari spesifik copy barcode jika yang discan adalah format eksemplar
            if ($parsedBook['is_copy']) {
                $loan = Loan::with(['user', 'book'])
                    ->where('book_id', $book->id)
                    ->where('book_copy_code', $parsedBook['copy_barcode'])
                    ->where('status', 'borrowed')
                    ->latest('loan_date')
                    ->first();
            }

            // 2. Fallback jika tidak ditemukan spesifik copy
            if (!$loan) {
                $loan = Loan::findActiveLoanByBook($book->id);
            }

            if (!$loan) {
                $copyInfo = $parsedBook['is_copy'] ? (' (Salinan ' . $parsedBook['copy_barcode'] . ')') : '';
                return response()->json([
                    'success' => false,
                    'message' => 'Buku "' . $book->title . '"' . $copyInfo . ' saat ini TIDAK dalam status dipinjam. Stok buku tersedia di perpustakaan.',
                ], 400);
            }
        }

        if ($loan->status === 'returned') {
            return response()->json([
                'success' => false,
                'message' => 'Buku ini sudah tercatat dikembalikan sebelumnya pada ' . ($loan->return_date ? $loan->return_date->format('d/m/Y') : '-'),
            ], 400);
        }

        $returnDate = Carbon::now();
        $fine = $loan->calculateFine();

        $loan->update([
            'return_date' => $returnDate,
            'status' => 'returned',
            'fine' => $fine,
        ]);

        $loan->load(['user', 'book']);

        // Siswa yang mengembalikan (jika diinputkan pengembali berbeda)
        $returnerName = $loan->user->username ?? 'Anggota';
        $returnerNisn = $loan->user->nisn ?? '-';
        if ($returnerInput = ($request->input('returner_code') ?? $request->input('member_code'))) {
            $returnerUser = User::findByCode($returnerInput);
            if ($returnerUser) {
                $returnerName = $returnerUser->username;
                $returnerNisn = $returnerUser->nisn ?? '-';
            }
        }

        // Sinkronisasi ke tabel peminjaman & buku
        try {
            $pQuery = \Illuminate\Support\Facades\DB::table('peminjaman')
                ->where('buku_id', $loan->book_id)
                ->where('status', 'dipinjam');

            if (!empty($loan->book_copy_code)) {
                $pQuery->where('barcode_buku', $loan->book_copy_code);
            }

            $affected = $pQuery->update([
                'status' => 'dikembalikan',
                'tgl_kembali_aktual' => $returnDate->format('Y-m-d H:i:s'),
                'denda' => $fine,
                'denda_lunas' => ($fine > 0) ? 0 : 1,
            ]);

            if ($affected === 0) {
                \Illuminate\Support\Facades\DB::table('peminjaman')
                    ->where('buku_id', $loan->book_id)
                    ->where('status', 'dipinjam')
                    ->limit(1)
                    ->update([
                        'status' => 'dikembalikan',
                        'tgl_kembali_aktual' => $returnDate->format('Y-m-d H:i:s'),
                        'denda' => $fine,
                        'denda_lunas' => ($fine > 0) ? 0 : 1,
                    ]);
            }
            \Illuminate\Support\Facades\DB::table('buku')->where('id', $loan->book_id)->increment('stok', 1);
        } catch (\Exception $e) {}

        $fineMessage = '';
        if ($fine > 0) {
            $fineMessage = ' (Terlambat ' . $loan->days_late . ' hari, denda: Rp' . number_format($fine, 0, ',', '.') . ')';
        }

        return response()->json([
            'success' => true,
            'message' => 'Buku "' . ($loan->book->title ?? '-') . '" berhasil dikembalikan oleh ' . $returnerName . '!' . $fineMessage,
            'return' => [
                'loan_id' => $loan->id,
                'member_name' => $loan->user->username ?? '-',
                'member_nisn' => $loan->user->nisn ?? '-',
                'returner_name' => $returnerName,
                'returner_nisn' => $returnerNisn,
                'book_title' => $loan->book->title ?? '-',
                'book_code' => $loan->book->book_code ?? '-',
                'return_date' => $returnDate->format('d/m/Y H:i'),
                'fine' => $fine,
                'formatted_fine' => 'Rp' . number_format($fine, 0, ',', '.'),
                'days_late' => $loan->days_late,
                'available_stock' => $loan->book ? $loan->book->available_stock : 0,
            ],
        ]);
    }

    /**
     * Halaman cetak barcode & QR code label stiker buku (tunggal atau masal).
     */
    public function printLabels(Request $request): View
    {
        $query = Book::with('category')->orderBy('id', 'asc');

        if ($bookId = $request->input('book_id')) {
            $query->where('id', $bookId);
        } elseif ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        } elseif ($search = $request->input('search')) {
            $query->where('title', 'like', "%{$search}%")
                  ->orWhere('call_number', 'like', "%{$search}%");
        }

        // Default ambil 12 buku per halaman agar rendering barcode eksemplar tetap ringan dan cepat
        $perPage = intval($request->input('per_page', 12));
        if ($perPage <= 0 || $perPage > 60) {
            $perPage = 12;
        }
        $books = $query->paginate($perPage)->withQueryString();

        return view('books.barcode-labels', compact('books'));
    }
}
