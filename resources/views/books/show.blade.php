@extends('layouts.admin')

@section('title', 'Detail Buku')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
        <!-- Decor -->
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-sky-blue/80 rounded-full blur-2xl"></div>

        <div class="relative z-10">
            <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-3xl font-bold font-kids text-primary mb-2">Detail Buku</h2>
                    <p class="text-gray-500 font-medium">Informasi lengkap tentang buku "{{ $book->title }}".</p>
                </div>
                <div class="flex gap-3">
                    <a href="{{ route('books.edit', $book) }}" class="bg-soft-yellow text-secondary px-6 py-3 rounded-full font-bold shadow-sm hover:shadow-md hover:-translate-y-1 transition-all flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm">edit</span>
                        Edit
                    </a>
                    <a href="{{ route('books.index') }}" class="text-secondary font-bold hover:underline flex items-center gap-1 px-4 py-3">
                        <span class="material-symbols-outlined">arrow_back</span>
                        Kembali
                    </a>
                </div>
            </div>

            <div class="flex flex-col md:flex-row gap-8">
                <div class="w-full md:w-1/3">
                    @if ($book->cover_image)
                        <img src="{{ $book->cover_image_url }}" alt="{{ $book->title }}"
                             class="w-full h-auto rounded-2xl shadow-md border border-gray-100 object-cover">
                    @else
                        <div class="w-full aspect-[3/4] bg-gray-100 rounded-2xl border-2 border-dashed border-gray-300 flex flex-col items-center justify-center text-gray-400">
                            <span class="material-symbols-outlined text-4xl mb-2">image_not_supported</span>
                            <span class="font-medium text-sm">Tidak ada cover</span>
                        </div>
                    @endif
                </div>
                <div class="w-full md:w-2/3 space-y-6">
                    <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100 grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <p class="text-sm font-bold text-gray-400 mb-1">Nomor Panggil</p>
                            <p class="font-bold text-primary text-lg">{{ $book->call_number ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-gray-400 mb-1">Stok (Jumlah)</p>
                            <p class="font-bold text-primary text-lg">{{ $book->stock ?? 0 }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="text-sm font-bold text-gray-400 mb-1">Judul Buku</p>
                            <p class="font-bold text-primary text-xl">{{ $book->title }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-gray-400 mb-1">Penulis</p>
                            <p class="font-bold text-primary text-lg">{{ $book->author }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-gray-400 mb-1">Tahun Terbit</p>
                            <p class="font-bold text-primary text-lg">{{ $book->year_published }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-gray-400 mb-1">ISBN</p>
                            <p class="font-bold text-primary text-lg">{{ $book->isbn ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-gray-400 mb-1">Kategori</p>
                            <p class="font-bold text-primary text-lg">{{ $book->category->name ?? '-' }}</p>
                        </div>
                    </div>

                    @if($book->description)
                    <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                        <p class="text-sm font-bold text-gray-400 mb-2">Deskripsi</p>
                        <p class="text-gray-700 leading-relaxed">{{ $book->description }}</p>
                    </div>
                    @endif

                    @if($book->pdf_file)
                    <div class="bg-candy-pink/30 p-6 rounded-2xl border border-candy-pink flex items-center justify-between">
                        <div>
                            <p class="text-sm font-bold text-red-400 mb-1">E-Book Digital</p>
                            <p class="font-bold text-red-600 text-lg">Tersedia format PDF</p>
                        </div>
                        <a href="{{ $book->pdf_file_url }}" target="_blank" class="bg-white text-red-500 px-6 py-3 rounded-full font-bold shadow-sm hover:shadow-md transition-all flex items-center gap-2">
                            <span class="material-symbols-outlined">picture_as_pdf</span>
                            Baca Sekarang
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
