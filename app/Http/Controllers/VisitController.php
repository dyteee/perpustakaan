<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VisitController extends Controller
{
    /**
     * Menampilkan daftar kunjungan.
     */
    public function index(Request $request): View
    {
        $query = Visit::with('user')->latest();

        // Filter berdasarkan tanggal
        if ($date = $request->input('date')) {
            $query->whereDate('visit_date', $date);
        }

        // User biasa hanya lihat kunjungannya sendiri
        if (!Auth::user()->isAdmin()) {
            $query->where('user_id', Auth::id());
        }

        $visits = $query->paginate(15)->withQueryString();
        $todayCheckedIn = Visit::where('user_id', Auth::id())
            ->whereDate('visit_date', today())
            ->exists();

        return view('visits.index', compact('visits', 'todayCheckedIn'));
    }

    /**
     * Catat kunjungan (check-in).
     */
    public function store(Request $request)
    {
        if (!Auth::check()) {
            if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                return response()->json(["status" => "skip", "reason" => "not logged in"]);
            }
            return redirect()->route('login');
        }

        // Cek apakah sudah check-in hari ini
        $alreadyVisited = Visit::where('user_id', Auth::id())
            ->whereDate('visit_date', today())
            ->exists();

        if ($alreadyVisited) {
            if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                return response()->json(["status" => "skip", "reason" => "already recorded today"]);
            }
            return back()->with('error', 'Anda sudah melakukan check-in hari ini.');
        }

        Visit::create([
            'user_id' => Auth::id(),
            'visit_date' => today(),
        ]);

        if ($request->expectsJson() || $request->isXmlHttpRequest()) {
            return response()->json(["status" => "success"]);
        }
        return back()->with('success', 'Check-in berhasil! Selamat datang di perpustakaan.');
    }
}
