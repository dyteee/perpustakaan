@extends('layouts.app')

@section('title', 'Koleksi Buku')

@section('content')
<div class="space-y-6">
    <!-- Header & Action Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Koleksi Pustaka</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Daftar semua koleksi buku dan bahan bacaan perpustakaan</p>
        </div>
        
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('books.labels.print') }}"
               class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-xs sm:text-sm shadow-2xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                </svg>
                Cetak Label Barcode
            </a>
            <a href="{{ route('books.create') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 active:scale-[0.98] text-white font-semibold text-xs sm:text-sm shadow-md shadow-brand-500/20 transition duration-150">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Buku Baru
            </a>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs">
        <form method="GET" action="{{ route('books.index') }}" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul buku atau penulis..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200 text-sm placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-600 transition">
            </div>

            <div class="sm:w-56 relative">
                <select name="category_id" 
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200 text-sm text-slate-700 appearance-none focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-600 transition">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" 
                        class="flex-1 sm:flex-initial px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm transition duration-150 shadow-xs">
                    Cari
                </button>
                @if(request('search') || request('category_id'))
                <a href="{{ route('books.index') }}" 
                   class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-sm transition duration-150">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Mobile View: Card Grid (Visible on < md) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 md:hidden">
        @forelse ($books as $book)
            <div class="bg-white rounded-3xl border border-slate-200/80 p-4 shadow-2xs flex flex-col justify-between hover:border-slate-300 transition duration-150">
                <div class="flex gap-3.5">
                    <!-- Thumbnail Cover -->
                    <div class="w-20 h-28 rounded-2xl overflow-hidden bg-slate-100 border border-slate-200/80 shrink-0">
                        @if ($book->cover_image)
                            <img src="{{ $book->cover_image_url }}" alt="{{ $book->title }}"
                                 class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center text-slate-300 bg-slate-50 p-2 text-center">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                                <span class="text-[9px] mt-1 font-semibold">No Cover</span>
                            </div>
                        @endif
                    </div>

                    <!-- Book Info -->
                    <div class="flex-1 min-w-0">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200 mb-1.5">
                            {{ $book->category->name ?? 'Umum' }}
                        </span>
                        <h3 class="font-bold text-slate-900 text-sm leading-snug line-clamp-2">
                            <a href="{{ route('books.show', $book) }}" class="hover:text-slate-600 transition">
                                {{ $book->title }}
                            </a>
                        </h3>
                        <p class="text-xs text-slate-500 mt-1 truncate">✍️ {{ $book->author }}</p>
                        <div class="flex items-center gap-3 text-[11px] text-slate-400 mt-1.5">
                            <span>Tahun: {{ $book->year_published ?: '-' }}</span>
                            @if($book->call_number)
                            <span>Panggil: {{ $book->call_number }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Action buttons -->
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-1.5">
                    <a href="{{ route('books.show', $book) }}" 
                       class="flex-1 text-center py-2 px-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                        Detail
                    </a>
                    <a href="{{ route('books.labels.print', ['book_id' => $book->id]) }}" target="_blank"
                       class="text-center py-2 px-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold text-xs border border-sky-200/60 transition" title="Cetak Barcode">
                        🏷️ Label
                    </a>
                    <a href="{{ route('books.edit', $book) }}"
                       class="flex-1 text-center py-2 px-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                        Edit
                    </a>
                    <form action="{{ route('books.destroy', $book) }}" method="POST" class="inline"
                          onsubmit="return confirm('Hapus buku ini dari daftar?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                class="p-2 rounded-xl text-rose-600 hover:bg-rose-50 transition"
                                title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-3xl border border-slate-200/80 p-8 text-center text-slate-400">
                <p class="font-medium text-slate-600">Tidak ada buku ditemukan.</p>
                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau tambah buku baru.</p>
            </div>
        @endforelse
    </div>

    <!-- Desktop View: Clean Table (Visible on >= md) -->
    <div class="hidden md:block bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs font-semibold text-slate-400 uppercase bg-slate-50/70 border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-4">No</th>
                        <th class="px-6 py-4">Cover</th>
                        <th class="px-6 py-4">Judul & Penulis</th>
                        <th class="px-6 py-4">Tahun</th>
                        <th class="px-6 py-4">ISBN</th>
                        <th class="px-6 py-4">Kategori</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($books as $book)
                        <tr class="hover:bg-slate-50/70 transition duration-150">
                            <td class="px-6 py-4 font-semibold text-slate-400 text-xs">
                                {{ $loop->iteration }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="w-12 h-16 rounded-xl overflow-hidden bg-slate-100 border border-slate-200/80 shrink-0">
                                    @if ($book->cover_image)
                                        <img src="{{ $book->cover_image_url }}" alt="{{ $book->title }}"
                                             class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-slate-300 text-[9px] font-bold">
                                            Cover
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <a href="{{ route('books.show', $book) }}" class="font-bold text-slate-900 hover:text-slate-600 transition block">
                                    {{ $book->title }}
                                </a>
                                <span class="text-xs text-slate-500">{{ $book->author }}</span>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600 font-medium">
                                {{ $book->year_published ?: '-' }}
                            </td>
                            <td class="px-6 py-4 text-xs font-mono text-slate-500">
                                {{ $book->isbn ?: '-' }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $book->category->name ?? '-' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('books.labels.print', ['book_id' => $book->id]) }}" target="_blank"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold text-xs transition border border-sky-200/60" title="Cetak Barcode & QR">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                    </svg>
                                    Label
                                </a>
                                <a href="{{ route('books.show', $book) }}"
                                   class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                                    Detail
                                </a>
                                <a href="{{ route('books.edit', $book) }}"
                                   class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                                    Edit
                                </a>
                                <form action="{{ route('books.destroy', $book) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Hapus buku ini dari daftar?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="inline-flex items-center px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs transition border border-rose-200/50">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                Belum ada buku yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
