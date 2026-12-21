@extends('layouts.app')

@section('title', 'Kunjungan Perpustakaan')

@section('content')
<div class="space-y-6">
    <!-- Header & Quick Check-in Banner -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div class="space-y-1">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                    Buku Tamu Digital
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Kunjungan Perpustakaan</h1>
                <p class="text-xs sm:text-sm text-slate-500">Presensi kehadiran Anda saat berkunjung ke perpustakaan</p>
            </div>

            <!-- Check-in Action -->
            <div class="shrink-0">
                @if(!$todayCheckedIn)
                <form method="POST" action="{{ route('visits.store') }}">
                    @csrf
                    <button type="submit" 
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-2xl bg-emerald-700 hover:bg-emerald-800 active:scale-[0.99] text-white font-semibold text-sm shadow-xs transition duration-150">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Check-in Hari Ini
                    </button>
                </form>
                @else
                <div class="inline-flex items-center gap-2.5 px-5 py-2.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                    <div class="w-5 h-5 rounded-full bg-emerald-700 text-white flex items-center justify-center shrink-0 text-xs font-bold">
                        ✓
                    </div>
                    <span>Sudah Check-in Hari Ini</span>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Admin Filter Tanggal -->
    @if(Auth::user()->isAdmin())
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs">
        <form method="GET" action="{{ route('visits.index') }}" class="flex flex-col sm:flex-row items-center gap-3">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400 self-start sm:self-center">Pilih Tanggal:</span>
            <input type="date" name="date" value="{{ request('date', date('Y-m-d')) }}"
                   class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200 text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-600 transition">
            <div class="flex gap-2 w-full sm:w-auto">
                <button type="submit" 
                        class="flex-1 sm:flex-initial px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm transition shadow-xs">
                    Filter
                </button>
                @if(request('date'))
                <a href="{{ route('visits.index') }}" 
                   class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-sm transition">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>
    @endif

    <!-- Mobile View: Cards (< sm) -->
    <div class="grid grid-cols-1 gap-3 sm:hidden">
        @forelse($visits as $visit)
            <div class="bg-white rounded-3xl border border-slate-200/80 p-4 shadow-2xs flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-700 font-bold flex items-center justify-center text-xs">
                        {{ strtoupper(substr($visit->user->username ?? 'U', 0, 1)) }}
                    </div>
                    <div>
                        @if(Auth::user()->isAdmin())
                            <h4 class="font-bold text-slate-900 text-sm">{{ $visit->user->username ?? '-' }}</h4>
                            <span class="inline-block px-2 py-0.2 rounded-full text-[10px] font-semibold uppercase bg-slate-100 text-slate-700 border border-slate-200">
                                {{ $visit->user->role }}
                            </span>
                        @else
                            <h4 class="font-bold text-slate-900 text-sm">Kunjungan Terverifikasi</h4>
                            <span class="text-xs text-slate-400">{{ $visit->visit_date->format('d M Y') }}</span>
                        @endif
                    </div>
                </div>
                <div class="text-right text-xs">
                    <span class="font-mono font-semibold text-slate-700 block">{{ $visit->created_at?->format('H:i') ?? '-' }} WIB</span>
                    <span class="text-[11px] text-slate-400">{{ $visit->visit_date->format('d/m/Y') }}</span>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl border border-slate-200/80 p-8 text-center text-slate-400">
                Belum ada data kunjungan.
            </div>
        @endforelse
    </div>

    <!-- Desktop View: Table (>= sm) -->
    <div class="hidden sm:block bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs font-semibold text-slate-400 uppercase bg-slate-50/70 border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-4">No</th>
                        @if(Auth::user()->isAdmin())
                        <th class="px-6 py-4">Pengunjung</th>
                        <th class="px-6 py-4">Peran</th>
                        @endif
                        <th class="px-6 py-4">Tanggal Kunjungan</th>
                        <th class="px-6 py-4 text-right">Waktu Presensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($visits as $visit)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4 font-semibold text-slate-400 text-xs">
                                {{ $loop->iteration + ($visits->currentPage() - 1) * $visits->perPage() }}
                            </td>
                            @if(Auth::user()->isAdmin())
                            <td class="px-6 py-4 font-bold text-slate-900">
                                {{ $visit->user->username ?? '-' }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $visit->user->role }}
                                </span>
                            </td>
                            @endif
                            <td class="px-6 py-4 text-xs font-medium text-slate-700">
                                {{ $visit->visit_date->format('d F Y') }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono text-xs font-semibold text-slate-600">
                                {{ $visit->created_at?->format('H:i') ?? '-' }} WIB
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ Auth::user()->isAdmin() ? 5 : 3 }}" class="px-6 py-12 text-center text-slate-400">
                                Belum ada data kunjungan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    @if($visits->hasPages())
    <div class="mt-4">
        {{ $visits->links() }}
    </div>
    @endif
</div>
@endsection
