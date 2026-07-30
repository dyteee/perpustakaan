<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard dengan statistik perpustakaan.
     */
    public function index(): \Illuminate\View\View | \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();

        if (!$user->isAdmin()) {
            return redirect('/');
        }

        // Admin Dashboard
        $totalBooks = Book::count();
        $totalCategories = Category::count();
        $totalUsers = User::count();
        $activeLoans = Loan::where('status', 'borrowed')->count();
        $overdueLoans = Loan::where('status', 'borrowed')
            ->where('due_date', '<', now())
            ->count();
        $todayVisits = Visit::whereDate('visit_date', today())->count();

        $recentBooks = Book::with('category')->latest()->take(5)->get();
        $recentLoans = Loan::with(['user', 'book'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalBooks',
            'totalCategories',
            'totalUsers',
            'activeLoans',
            'overdueLoans',
            'todayVisits',
            'recentBooks',
            'recentLoans'
        ));
    }
}
