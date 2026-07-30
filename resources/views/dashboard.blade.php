@extends('layouts.admin')

@section('title', 'Dashboard Utama')

@section('content')
<div class="space-y-6">
    <!-- Welcome Banner -->
    <div class="bg-primary rounded-[32px] p-8 text-white relative overflow-hidden soft-shadow">
        <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -z-0 translate-x-1/3 -translate-y-1/3"></div>
        <div class="absolute bottom-0 left-1/4 w-48 h-48 bg-secondary/20 rounded-full blur-3xl -z-0"></div>
        
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h3 class="text-3xl font-bold font-kids mb-2">Selamat Datang, {{ Auth::user()->name ?? 'Admin' }}!</h3>
                <p class="text-primary-fixed-dim opacity-90 max-w-xl">
                    Senang melihat Anda kembali. Berikut adalah ringkasan aktivitas di Perpustakaan Anak hari ini.
                </p>
            </div>
            <div class="flex-shrink-0">
                <a href="{{ route('books.index') }}" class="bg-white text-primary px-6 py-3 rounded-full font-bold shadow-lg hover:shadow-xl transition-all hover:-translate-y-1 inline-flex items-center gap-2">
                    <span class="material-symbols-outlined">add</span>
                    Tambah Buku
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Stat Card 1 -->
        <div class="bg-white rounded-[24px] p-6 soft-shadow border border-white hover:border-mint transition-colors group">
            <div class="flex items-center justify-between mb-4">
                
                <span class="text-4xl font-bold text-primary">{{ $totalBooks ?? 0 }}</span>
            </div>
            <p class="text-gray-500 font-medium">Total Buku Cerita</p>
        </div>

        <!-- Stat Card 2 -->
        <div class="bg-white rounded-[24px] p-6 soft-shadow border border-white hover:border-sky-blue transition-colors group">
            <div class="flex items-center justify-between mb-4">
                
                <span class="text-4xl font-bold text-primary">{{ $totalUsers ?? 0 }}</span>
            </div>
            <p class="text-gray-500 font-medium">Total Anggota</p>
        </div>

        <!-- Stat Card 3 -->
        <div class="bg-white rounded-[24px] p-6 soft-shadow border border-white hover:border-soft-yellow transition-colors group">
            <div class="flex items-center justify-between mb-4">
                
                <span class="text-4xl font-bold text-primary">{{ $activeLoans ?? 0 }}</span>
            </div>
            <p class="text-gray-500 font-medium">Buku Sedang Dibaca</p>
        </div>

        <!-- Stat Card 4 -->
        <div class="bg-white rounded-[24px] p-6 soft-shadow border border-white hover:border-candy-pink transition-colors group">
            <div class="flex items-center justify-between mb-4">
                
                <span class="text-4xl font-bold text-primary">{{ $todayVisits ?? 0 }}</span>
            </div>
            <p class="text-gray-500 font-medium">Kunjungan Hari Ini</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Loans -->
        <div class="lg:col-span-2 bg-white rounded-[32px] p-8 soft-shadow">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-primary">Peminjaman Terkini</h3>
                <a href="{{ route('loans.index') }}" class="text-sm font-bold text-secondary hover:text-primary transition-colors">Lihat Semua</a>
            </div>
            
            @if(isset($recentLoans) && $recentLoans->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="text-gray-400 text-sm border-b border-gray-100">
                                <th class="pb-3 font-medium">Peminjam</th>
                                <th class="pb-3 font-medium">Buku</th>
                                <th class="pb-3 font-medium">Tanggal</th>
                                <th class="pb-3 font-medium text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach($recentLoans as $loan)
                            <tr class="group hover:bg-sky-blue/10 transition-colors">
                                <td class="py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center text-primary font-bold text-xs">
                                            {{ substr($loan->user->name ?? 'U', 0, 1) }}
                                        </div>
                                        <span class="font-medium text-gray-800">{{ $loan->user->name ?? 'Unknown' }}</span>
                                    </div>
                                </td>
                                <td class="py-4">
                                    <span class="text-gray-600 truncate max-w-[200px] block" title="{{ $loan->book->title ?? '-' }}">{{ $loan->book->title ?? '-' }}</span>
                                </td>
                                <td class="py-4 text-gray-500 text-sm">{{ $loan->loan_date?->format('d M Y') }}</td>
                                <td class="py-4 text-center">
                                    @if($loan->status === 'borrowed')
                                        @if($loan->isOverdue())
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-candy-pink text-red-700">Terlambat</span>
                                        @else
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-soft-yellow text-secondary">Dipinjam</span>
                                        @endif
                                    @else
                                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-mint text-primary">Kembali</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8">
                    
                    <p class="text-gray-500">Belum ada peminjaman baru</p>
                </div>
            @endif
        </div>

        <!-- Recent Books -->
        <div class="bg-white rounded-[32px] p-8 soft-shadow">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-primary">Buku Terbaru</h3>
            </div>
            
            @if(isset($recentBooks) && $recentBooks->count() > 0)
                <div class="space-y-4">
                    @foreach($recentBooks as $book)
                    <div class="flex gap-4 group">
                        @if($book->cover_image)
                        <div class="w-16 h-20 bg-sky-blue rounded-xl flex-shrink-0 overflow-hidden flex items-center justify-center">
                                <img src="{{ asset('storage/' . $book->cover_image) }}" alt="Cover" class="w-full h-full object-cover">
                        </div>
                            @endif
                        <div class="flex flex-col justify-center">
                            <h4 class="font-bold text-gray-800 line-clamp-1 group-hover:text-primary transition-colors">{{ $book->title }}</h4>
                            <p class="text-sm text-gray-500">{{ $book->author }}</p>
                            <span class="inline-block px-2 py-0.5 bg-gray-100 text-gray-600 text-xs rounded mt-1 w-max">{{ $book->category->name ?? 'Umum' }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8">
                    <p class="text-gray-500">Koleksi buku masih kosong</p>
                </div>
            @endif
            
            <a href="{{ route('books.index') }}" class="mt-6 block w-full py-3 text-center rounded-xl bg-gray-50 text-gray-600 font-bold hover:bg-gray-100 transition-colors">
                Lihat Katalog Penuh
            </a>
        </div>
    </div>
</div>
@endsection
