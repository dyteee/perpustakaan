<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use App\Models\Visit;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard dengan statistik perpustakaan.
     */
    public function index()
    {
        return redirect('/');
    }
}
