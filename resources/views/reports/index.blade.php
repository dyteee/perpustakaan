@extends('layouts.admin')

@section('title', 'Laporan')

@section('content')
<div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
    <!-- Decor -->
    <div class="absolute -top-10 -right-10 w-40 h-40 bg-candy-pink/50 rounded-full blur-2xl"></div>
    <div class="absolute bottom-10 -left-10 w-32 h-32 bg-sky-blue/50 rounded-full blur-2xl"></div>

    <div class="relative z-10">
        <div class="mb-8">
            <h2 class="text-3xl font-bold font-kids text-primary mb-2">Laporan Peminjaman</h2>
            <p class="text-gray-500 font-medium">Lihat ringkasan dan detail transaksi peminjaman buku.</p>
        </div>

        {{-- Filter Bulan & Tahun --}}
        <div class="mb-8 flex flex-col md:flex-row justify-between items-end gap-4 bg-gray-50 p-4 rounded-2xl border border-gray-100">
            <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap gap-4 items-end flex-1">
                <div class="w-full md:w-auto">
                    <label class="block text-primary font-bold mb-2 ml-2">Bulan</label>
                    <select name="month" class="w-full border-none rounded-full px-6 py-3 focus:ring-4 focus:ring-candy-pink bg-white shadow-sm outline-none cursor-pointer">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}" {{ $month == str_pad($m, 2, '0', STR_PAD_LEFT) ? 'selected' : '' }}>
                                {{ DateTime::createFromFormat('!m', $m)->format('F') }}
                            </option>
                        @endfor
                    </select>
                </div>
                <div class="w-full md:w-auto">
                    <label class="block text-primary font-bold mb-2 ml-2">Tahun</label>
                    <select name="year" class="w-full border-none rounded-full px-6 py-3 focus:ring-4 focus:ring-candy-pink bg-white shadow-sm outline-none cursor-pointer">
                        @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <button type="submit" class="bg-secondary text-white px-8 py-3 rounded-full font-bold hover:bg-secondary/90 transition-colors shadow-sm mt-4 md:mt-0 w-full md:w-auto">
                    Tampilkan
                </button>
            </form>
            <a href="{{ route('reports.export', ['month' => $month, 'year' => $year]) }}"
               class="bg-mint text-green-700 px-6 py-3 rounded-full font-bold shadow-sm hover:shadow-md hover:-translate-y-1 transition-all flex items-center justify-center gap-2 w-full md:w-auto">
                Export CSV
            </a>
        </div>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-sky-blue border border-sky-blue/50 rounded-2xl p-6 text-center shadow-sm">
                <p class="text-3xl font-bold text-primary mb-1">{{ $totalLoans }}</p>
                <p class="text-sm font-bold text-gray-600">Total Peminjaman</p>
            </div>
            <div class="bg-soft-yellow border border-soft-yellow/50 rounded-2xl p-6 text-center shadow-sm">
                <p class="text-3xl font-bold text-secondary mb-1">{{ $totalBorrowed }}</p>
                <p class="text-sm font-bold text-gray-600">Masih Dipinjam</p>
            </div>
            <div class="bg-mint border border-mint/50 rounded-2xl p-6 text-center shadow-sm">
                <p class="text-3xl font-bold text-green-700 mb-1">{{ $totalReturned }}</p>
                <p class="text-sm font-bold text-gray-600">Dikembalikan</p>
            </div>
            <div class="bg-candy-pink border border-candy-pink/50 rounded-2xl p-6 text-center shadow-sm">
                <p class="text-3xl font-bold text-red-600 mb-1">Rp{{ number_format($totalFine, 0, ',', '.') }}</p>
                <p class="text-sm font-bold text-gray-600">Total Denda</p>
            </div>
        </div>

        {{-- Tabel Detail --}}
        <div class="bg-white rounded-2xl overflow-hidden border border-gray-100">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-primary font-bold">
                            <th class="p-4 whitespace-nowrap">No</th>
                            <th class="p-4 whitespace-nowrap">Peminjam</th>
                            <th class="p-4 whitespace-nowrap">Buku</th>
                            <th class="p-4 whitespace-nowrap">Tgl Pinjam</th>
                            <th class="p-4 whitespace-nowrap">Jatuh Tempo</th>
                            <th class="p-4 whitespace-nowrap">Tgl Kembali</th>
                            <th class="p-4 whitespace-nowrap text-center">Status</th>
                            <th class="p-4 whitespace-nowrap">Denda</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($loans as $index => $loan)
                            <tr class="hover:bg-gray-50/50 transition-colors group">
                                <td class="p-4 text-gray-500">{{ $index + 1 }}</td>
                                <td class="p-4 font-bold text-primary">{{ $loan->user->username ?? '-' }}</td>
                                <td class="p-4 text-gray-600 font-medium">{{ $loan->book->title ?? '-' }}</td>
                                <td class="p-4 text-gray-500">{{ $loan->loan_date?->format('d/m/Y') }}</td>
                                <td class="p-4 text-gray-500">{{ $loan->due_date?->format('d/m/Y') ?? '-' }}</td>
                                <td class="p-4 text-gray-500">{{ $loan->return_date?->format('d/m/Y') ?? '-' }}</td>
                                <td class="p-4 text-center">
                                    @if($loan->status === 'borrowed')
                                        @if($loan->isOverdue())
                                            <span class="px-3 py-1 text-xs font-bold rounded-full bg-candy-pink text-red-600">Terlambat</span>
                                        @else
                                            <span class="px-3 py-1 text-xs font-bold rounded-full bg-soft-yellow text-secondary">Dipinjam</span>
                                        @endif
                                    @else
                                        <span class="px-3 py-1 text-xs font-bold rounded-full bg-mint text-green-700">Dikembalikan</span>
                                    @endif
                                </td>
                                <td class="p-4">
                                    @if($loan->fine > 0)
                                        <span class="text-red-600 font-bold bg-candy-pink px-2 py-1 rounded-lg">Rp{{ number_format($loan->fine, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-gray-400 font-medium">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-4xl mb-2">event_note</span>
                                        Tidak ada data peminjaman pada bulan ini.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
