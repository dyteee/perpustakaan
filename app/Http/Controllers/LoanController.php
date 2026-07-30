<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoanController extends Controller
{
    /**
     * Menampilkan daftar peminjaman.
     * Admin melihat semua, user biasa hanya melihat miliknya.
     */
    public function index(Request $request): View
    {
        $query = Loan::with(['user', 'book'])->latest();

        // Filter berdasarkan status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // User biasa hanya melihat peminjamannya sendiri
        if (!Auth::user()->isAdmin()) {
            $query->where('user_id', Auth::id());
        }

        $loans = $query->paginate(10)->withQueryString();

        return view('loans.index', compact('loans'));
    }

    /**
     * Menampilkan form untuk membuat peminjaman baru (admin only).
     */
    public function create(): View
    {
        $users = User::orderBy('username')->get();
        $books = Book::where('stock', '>', 0)->orderBy('title')->get();

        return view('loans.create', compact('users', 'books'));
    }

    /**
     * Menyimpan peminjaman baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'book_id' => ['required', 'exists:books,id'],
            'loan_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after:loan_date'],
        ], [
            'user_id.required' => 'Peminjam wajib dipilih.',
            'book_id.required' => 'Buku wajib dipilih.',
            'loan_date.required' => 'Tanggal pinjam wajib diisi.',
            'due_date.required' => 'Tanggal kembali wajib diisi.',
            'due_date.after' => 'Tanggal kembali harus setelah tanggal pinjam.',
        ]);

        // Cek ketersediaan buku
        $book = Book::findOrFail($validated['book_id']);
        if (!$book->isAvailable()) {
            return back()->withErrors(['book_id' => 'Stok buku tidak tersedia.'])->withInput();
        }

        Loan::create([
            'user_id' => $validated['user_id'],
            'book_id' => $validated['book_id'],
            'loan_date' => $validated['loan_date'],
            'due_date' => $validated['due_date'],
            'status' => 'borrowed',
            'fine' => 0,
        ]);

        return redirect()->route('loans.index')->with('success', 'Peminjaman berhasil dicatat.');
    }

    /**
     * Menampilkan detail peminjaman.
     */
    public function show(Loan $loan): View
    {
        $loan->load(['user', 'book']);

        // User biasa hanya boleh lihat peminjamannya sendiri
        if (!Auth::user()->isAdmin() && $loan->user_id !== Auth::id()) {
            abort(403);
        }

        return view('loans.show', compact('loan'));
    }

    /**
     * Proses pengembalian buku.
     */
    public function returnBook(Loan $loan): RedirectResponse
    {
        if ($loan->status === 'returned') {
            return back()->with('error', 'Buku ini sudah dikembalikan sebelumnya.');
        }

        $returnDate = Carbon::now();
        $fine = $loan->calculateFine();

        $loan->update([
            'return_date' => $returnDate,
            'status' => 'returned',
            'fine' => $fine,
        ]);

        $message = 'Buku berhasil dikembalikan.';
        if ($fine > 0) {
            $message .= ' Denda keterlambatan: Rp' . number_format($fine, 0, ',', '.');
        }

        return redirect()->route('loans.index')->with('success', $message);
    }

    // --- USER ACTIONS ---

    /**
     * User request to borrow a book from homepage.
     */
    public function requestBorrow(Book $book): RedirectResponse
    {
        $user = Auth::user();

        // Check if user already has this book borrowed or pending
        $existingLoan = Loan::where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->whereIn('status', ['pending', 'borrowed', 'pending_extend', 'pending_return'])
            ->first();

        if ($existingLoan) {
            return back()->with('error', 'Anda sudah meminjam atau sedang mengajukan pinjaman untuk buku ini.');
        }

        if (!$book->isAvailable()) {
            return back()->with('error', 'Maaf, stok buku sedang kosong.');
        }

        Loan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'loan_date' => now(),
            'status' => 'pending',
            'fine' => 0,
        ]);

        return back()->with('success', 'Permintaan peminjaman berhasil dikirim. Menunggu persetujuan admin.');
    }

    /**
     * User request to return a book.
     */
    public function requestReturn(Loan $loan): RedirectResponse
    {
        if ($loan->user_id !== Auth::id()) abort(403);

        if ($loan->status === 'borrowed' || $loan->status === 'pending_extend') {
            $loan->update(['status' => 'pending_return']);
            return back()->with('loan_success', 'Permintaan pengembalian buku terkirim. Menunggu konfirmasi admin.');
        }

        return back()->with('error', 'Status peminjaman tidak valid.');
    }

    /**
     * User request to extend a loan.
     */
    public function requestExtend(Loan $loan): RedirectResponse
    {
        if ($loan->user_id !== Auth::id()) abort(403);

        if ($loan->status === 'borrowed') {
            $loan->update(['status' => 'pending_extend']);
            return back()->with('loan_success', 'Permintaan perpanjangan buku terkirim. Menunggu konfirmasi admin.');
        }

        return back()->with('error', 'Status peminjaman tidak valid.');
    }


    // --- ADMIN ACTIONS ---

    public function approveBorrow(Loan $loan): RedirectResponse
    {
        if ($loan->status !== 'pending') {
            return back()->with('error', 'Status peminjaman bukan pending.');
        }

        // Verify stock again
        if (!$loan->book->isAvailable()) {
            $loan->update(['status' => 'rejected']);
            return back()->with('error', 'Stok buku habis. Permintaan otomatis ditolak.');
        }

        $loan->update([
            'status' => 'borrowed',
            'loan_date' => now(),
            'due_date' => now()->addDays(7),
        ]);

        return back()->with('success', 'Peminjaman disetujui.');
    }

    public function rejectBorrow(Loan $loan): RedirectResponse
    {
        if ($loan->status !== 'pending') {
            return back()->with('error', 'Status peminjaman bukan pending.');
        }

        $loan->update(['status' => 'rejected']);
        return back()->with('success', 'Peminjaman ditolak.');
    }

    public function approveReturn(Loan $loan): RedirectResponse
    {
        if (!in_array($loan->status, ['pending_return', 'borrowed', 'pending_extend'])) {
            return back()->with('error', 'Peminjaman tidak dapat dikembalikan.');
        }

        $returnDate = Carbon::now();
        $fine = $loan->calculateFine();

        $loan->update([
            'return_date' => $returnDate,
            'status' => 'returned',
            'fine' => $fine,
        ]);

        $message = 'Pengembalian dikonfirmasi.';
        if ($fine > 0) {
            $message .= ' Denda keterlambatan: Rp' . number_format($fine, 0, ',', '.');
        }

        return back()->with('success', $message);
    }

    public function approveExtend(Loan $loan): RedirectResponse
    {
        if ($loan->status !== 'pending_extend') {
            return back()->with('error', 'Bukan permintaan perpanjangan.');
        }

        $newDueDate = $loan->due_date ? Carbon::parse($loan->due_date)->addDays(7) : now()->addDays(7);

        $loan->update([
            'status' => 'borrowed',
            'due_date' => $newDueDate,
        ]);

        return back()->with('success', 'Perpanjangan disetujui (+7 hari).');
    }
}
