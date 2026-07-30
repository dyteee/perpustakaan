<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Menampilkan halaman laporan.
     */
    public function index(Request $request): View
    {
        $month = $request->input('month', date('m'));
        $year = $request->input('year', date('Y'));

        $loans = Loan::with(['user', 'book'])
            ->whereMonth('loan_date', $month)
            ->whereYear('loan_date', $year)
            ->latest()
            ->get();

        $totalLoans = $loans->count();
        $totalReturned = $loans->where('status', 'returned')->count();
        $totalBorrowed = $loans->where('status', 'borrowed')->count();
        $totalFine = $loans->sum('fine');

        return view('reports.index', compact(
            'loans',
            'month',
            'year',
            'totalLoans',
            'totalReturned',
            'totalBorrowed',
            'totalFine'
        ));
    }

    /**
     * Export laporan peminjaman ke CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $month = $request->input('month', date('m'));
        $year = $request->input('year', date('Y'));

        $loans = Loan::with(['user', 'book'])
            ->whereMonth('loan_date', $month)
            ->whereYear('loan_date', $year)
            ->latest()
            ->get();

        $filename = "laporan_peminjaman_{$year}_{$month}.csv";

        return response()->streamDownload(function () use ($loans) {
            $handle = fopen('php://output', 'w');

            // BOM for Excel UTF-8
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Header
            fputcsv($handle, [
                'No',
                'Peminjam',
                'Judul Buku',
                'Tanggal Pinjam',
                'Tanggal Jatuh Tempo',
                'Tanggal Kembali',
                'Status',
                'Denda (Rp)',
            ]);

            // Data
            foreach ($loans as $index => $loan) {
                fputcsv($handle, [
                    $index + 1,
                    $loan->user->username ?? '-',
                    $loan->book->title ?? '-',
                    $loan->loan_date?->format('d/m/Y') ?? '-',
                    $loan->due_date?->format('d/m/Y') ?? '-',
                    $loan->return_date?->format('d/m/Y') ?? '-',
                    $loan->status === 'borrowed' ? 'Dipinjam' : 'Dikembalikan',
                    number_format($loan->fine, 0, ',', '.'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
