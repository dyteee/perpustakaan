@extends('layouts.app')

@section('title', 'Laporan Peminjaman')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Laporan Peminjaman</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Rekapitulasi sirkulasi buku dan denda per periode bulan</p>
        </div>
        
        <div>
            <a href="{{ route('reports.export', ['month' => $month, 'year' => $year]) }}"
               class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 active:scale-[0.98] text-white font-semibold text-sm shadow-md shadow-brand-500/20 transition duration-150">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                Export CSV
            </a>
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-col sm:flex-row items-end gap-3">
            <div class="w-full sm:w-48">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Bulan</label>
                <div class="relative">
                    <select name="month" class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200 text-sm text-slate-800 appearance-none focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-600 transition">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}" {{ $month == str_pad($m, 2, '0', STR_PAD_LEFT) ? 'selected' : '' }}>
                                {{ DateTime::createFromFormat('!m', $m)->format('F') }}
                            </option>
                        @endfor
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="w-full sm:w-36">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Tahun</label>
                <div class="relative">
                    <select name="year" class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200 text-sm text-slate-800 appearance-none focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-600 transition">
                        @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>

            <button type="submit" 
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm transition duration-150 shadow-xs">
                Tampilkan
            </button>
        </form>
    </div>

    <!-- 4 Clean Summary Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Peminjaman -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs">
            <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center mb-2.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $totalLoans }}</p>
            <p class="text-xs font-medium text-slate-500 mt-1">Total Transaksi</p>
        </div>

        <!-- Masih Dipinjam -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs">
            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center mb-2.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $totalBorrowed }}</p>
            <p class="text-xs font-medium text-slate-500 mt-1">Masih Dipinjam</p>
        </div>

        <!-- Dikembalikan -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs">
            <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center mb-2.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $totalReturned }}</p>
            <p class="text-xs font-medium text-slate-500 mt-1">Telah Kembali</p>
        </div>

        <!-- Total Denda -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs">
            <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center mb-2.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="text-xl sm:text-2xl font-bold {{ $totalFine > 0 ? 'text-rose-600' : 'text-slate-900' }}">Rp{{ number_format($totalFine, 0, ',', '.') }}</p>
            <p class="text-xs font-medium text-slate-500 mt-1">Total Denda</p>
        </div>
    </div>

    <!-- Mobile View: Cards (< sm) -->
    <div class="grid grid-cols-1 gap-3 sm:hidden">
        @forelse($loans as $index => $loan)
            <div class="bg-white rounded-3xl border border-slate-200/80 p-4 shadow-2xs space-y-2">
                <div class="flex justify-between items-start gap-2">
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-semibold text-slate-400 block">#{{ $index + 1 }}</span>
                        <h4 class="font-bold text-slate-900 text-sm truncate">{{ $loan->book->title ?? '-' }}</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Peminjam: <strong class="text-slate-700">{{ $loan->user->username ?? '-' }}</strong></p>
                    </div>
                    <div>
                        @if($loan->status === 'borrowed')
                            @if($loan->isOverdue())
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-rose-50 text-rose-700 border border-rose-200/60">Terlambat</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-200/60">Dipinjam</span>
                            @endif
                        @else
                            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/60">Kembali</span>
                        @endif
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-500 pt-2 border-t border-slate-100">
                    <div>Pinjam: {{ $loan->loan_date?->format('d/m/Y') }}</div>
                    <div>Kembali: {{ $loan->return_date?->format('d/m/Y') ?? '-' }}</div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl border border-slate-200/80 p-8 text-center text-slate-400">
                Tidak ada data peminjaman pada periode ini.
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
                        <th class="px-6 py-4">Peminjam</th>
                        <th class="px-6 py-4">Buku</th>
                        <th class="px-6 py-4">Tgl Pinjam</th>
                        <th class="px-6 py-4">Jatuh Tempo</th>
                        <th class="px-6 py-4">Tgl Kembali</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Denda</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($loans as $index => $loan)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4 text-xs font-semibold text-slate-400">{{ $index + 1 }}</td>
                            <td class="px-6 py-4 font-bold text-slate-900">{{ $loan->user->username ?? '-' }}</td>
                            <td class="px-6 py-4 font-medium text-slate-800 max-w-xs truncate">{{ $loan->book->title ?? '-' }}</td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ $loan->loan_date?->format('d/m/Y') }}</td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ $loan->due_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ $loan->return_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-6 py-4">
                                @if($loan->status === 'borrowed')
                                    @if($loan->isOverdue())
                                        <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full bg-rose-50 text-rose-700 border border-rose-200/80">Terlambat</span>
                                    @else
                                        <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-200/80">Dipinjam</span>
                                    @endif
                                @else
                                    <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/80">Dikembalikan</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right text-xs">
                                @if(($loan->fine ?? $loan->fine_amount ?? 0) > 0)
                                    <span class="text-rose-600 font-bold">Rp{{ number_format(($loan->fine ?? $loan->fine_amount), 0, ',', '.') }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                Tidak ada data peminjaman pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
