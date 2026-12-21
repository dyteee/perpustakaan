@extends('layouts.app')

@section('title', 'Peminjaman Buku')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Peminjaman Buku</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pantau sirkulasi peminjaman, batas jatuh tempo, dan pengembalian</p>
        </div>

        @if(Auth::user()->isAdmin())
        <div>
            <a href="{{ route('loans.create') }}" 
               class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 active:scale-[0.98] text-white font-semibold text-sm shadow-md shadow-brand-500/20 transition duration-150">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Catat Peminjaman
            </a>
        </div>
        @endif
    </div>

    <!-- Status Filter Pills (Calm, Neutral) -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-3 sm:p-4 shadow-xs">
        <form method="GET" action="{{ route('loans.index') }}" class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400 mr-2 hidden sm:inline">Status:</span>
            
            <a href="{{ route('loans.index') }}" 
               class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ !request('status') ? 'bg-slate-100 text-slate-900 font-bold border border-slate-200' : 'text-slate-600 hover:bg-slate-50' }}">
                Semua Peminjaman
            </a>
            
            <a href="{{ route('loans.index', ['status' => 'borrowed']) }}" 
               class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ request('status') === 'borrowed' ? 'bg-amber-50 text-amber-900 font-bold border border-amber-200' : 'text-slate-600 hover:bg-slate-50' }}">
                Sedang Dipinjam
            </a>
            
            <a href="{{ route('loans.index', ['status' => 'returned']) }}" 
               class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ request('status') === 'returned' ? 'bg-emerald-50 text-emerald-900 font-bold border border-emerald-200' : 'text-slate-600 hover:bg-slate-50' }}">
                Sudah Kembali
            </a>
        </form>
    </div>

    <!-- Mobile View: Cards (< md) -->
    <div class="grid grid-cols-1 gap-3 sm:hidden">
        @forelse($loans as $loan)
            <div class="bg-white rounded-3xl border border-slate-200/80 p-4 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold text-slate-900 text-sm leading-snug">
                            {{ $loan->book->title ?? 'Buku Tidak Diketahui' }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Peminjam: <strong class="text-slate-700">{{ $loan->user->username ?? '-' }}</strong>
                        </p>
                    </div>

                    <!-- Status Badge -->
                    @if($loan->status === 'borrowed')
                        @if($loan->isOverdue())
                            <span class="px-2.5 py-1 text-[10px] font-semibold rounded-full bg-rose-50 text-rose-700 border border-rose-200/80 shrink-0">
                                Terlambat
                            </span>
                        @else
                            <span class="px-2.5 py-1 text-[10px] font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-200/80 shrink-0">
                                Dipinjam
                            </span>
                        @endif
                    @else
                        <span class="px-2.5 py-1 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/80 shrink-0">
                            Kembali
                        </span>
                    @endif
                </div>

                <!-- Dates Grid -->
                <div class="grid grid-cols-2 gap-2 p-2.5 rounded-2xl bg-slate-50 text-[11px] border border-slate-100">
                    <div>
                        <span class="text-slate-400 block">Tgl Pinjam:</span>
                        <span class="font-semibold text-slate-700">{{ $loan->loan_date?->format('d/m/Y') ?: '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Jatuh Tempo:</span>
                        <span class="font-semibold {{ $loan->isOverdue() && $loan->status === 'borrowed' ? 'text-rose-600' : 'text-slate-700' }}">
                            {{ $loan->due_date?->format('d/m/Y') ?: '-' }}
                        </span>
                    </div>
                </div>

                <!-- Fine Info & Action -->
                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                    <div>
                        @if($loan->fine_amount > 0)
                            <span class="text-rose-600 font-bold">
                                Denda: Rp{{ number_format($loan->fine_amount, 0, ',', '.') }}
                            </span>
                        @else
                            <span class="text-slate-400">Tidak ada denda</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ url('cetak_struk_peminjaman.php?laravel_loan_id=' . $loan->id) }}" target="_blank"
                           class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold text-xs border border-sky-200 transition">
                            🖨️ Struk
                        </a>
                        @if(Auth::user()->isAdmin() && $loan->status === 'borrowed')
                        <form method="POST" action="{{ route('loans.return', $loan) }}" onsubmit="return confirm('Proses pengembalian buku ini?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" 
                                    class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-xs border border-slate-200 transition">
                                ✓ Kembalikan
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl border border-slate-200/80 p-8 text-center text-slate-400">
                Tidak ada data peminjaman.
            </div>
        @endforelse
    </div>

    <!-- Desktop View: Table (>= md) -->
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
                        <th class="px-6 py-4">Denda</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($loans as $loan)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4 text-xs font-semibold text-slate-400">
                                {{ $loop->iteration }}
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-900">
                                {{ $loan->user->username ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-slate-800 max-w-xs font-medium truncate">
                                {{ $loan->book->title ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-500">
                                {{ $loan->loan_date?->format('d/m/Y') ?: '-' }}
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold {{ $loan->isOverdue() && $loan->status === 'borrowed' ? 'text-rose-600' : 'text-slate-600' }}">
                                {{ $loan->due_date?->format('d/m/Y') ?: '-' }}
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-500">
                                {{ $loan->return_date?->format('d/m/Y') ?: '-' }}
                            </td>
                            <td class="px-6 py-4">
                                @if($loan->status === 'borrowed')
                                    @if($loan->isOverdue())
                                        <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full bg-rose-50 text-rose-700 border border-rose-200/80">
                                            Terlambat
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-200/80">
                                            Dipinjam
                                        </span>
                                    @endif
                                @else
                                    <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                        Dikembalikan
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs">
                                @if($loan->fine_amount > 0)
                                    <span class="text-rose-600 font-bold">
                                        Rp{{ number_format($loan->fine_amount, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    <a href="{{ url('cetak_struk_peminjaman.php?laravel_loan_id=' . $loan->id) }}" target="_blank"
                                       class="inline-flex items-center px-2.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold text-xs transition border border-sky-200">
                                        🖨️ Struk
                                    </a>
                                    @if(Auth::user()->isAdmin())
                                        @if($loan->status === 'borrowed')
                                        <form method="POST" action="{{ route('loans.return', $loan) }}" onsubmit="return confirm('Proses pengembalian buku ini?');" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" 
                                                    class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-xs transition border border-slate-200">
                                                Kembalikan
                                            </button>
                                        </form>
                                        @else
                                        <span class="text-xs text-slate-400 font-medium">Selesai</span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                Tidak ada data peminjaman.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
