@extends('layouts.admin')

@section('title', 'Koleksi Buku')

@section('content')
<div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
    <!-- Decor -->
    <div class="absolute -top-10 -right-10 w-40 h-40 bg-sky-blue/30 rounded-full blur-2xl"></div>

    <div class="relative z-10">
        <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
            <div>
                <p class="text-gray-500 font-medium">Kelola semua buku di perpustakaan digital ini.</p>
            </div>
            <a href="{{ route('books.create') }}" class="bg-primary text-white px-6 py-3 rounded-full font-bold shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all flex items-center gap-2">
                <span class="material-symbols-outlined">add_circle</span>
                Tambah Buku Baru
            </a>
        </div>

        <form method="GET" action="{{ route('books.index') }}" class="flex flex-wrap gap-4 mb-8 bg-gray-50 p-4 rounded-2xl border border-gray-100">
            <div class="flex-1 min-w-[200px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul atau penulis..."
                       class="w-full border-none rounded-full px-6 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">
            </div>
            <div class="w-full md:w-auto">
                <select name="category_id" class="w-full md:w-auto border-none rounded-full px-6 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none text-gray-700">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="bg-secondary text-white font-bold py-3 px-6 rounded-full shadow-md hover:bg-secondary/90 transition-colors">Cari</button>
            @if(request('search') || request('category_id'))
                <a href="{{ route('books.index') }}" class="bg-gray-200 text-gray-700 font-bold py-3 px-6 rounded-full hover:bg-gray-300 transition-colors">Reset</a>
            @endif
        </form>

        <div class="overflow-x-auto rounded-2xl border border-gray-100 bg-white">
            <table class="min-w-full text-left">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-6 py-4 font-bold rounded-tl-2xl">Buku</th>
                        <th class="px-6 py-4 font-bold">Kategori</th>
                        <th class="px-6 py-4 font-bold text-center">Stok</th>
                        <th class="px-6 py-4 font-bold text-center">Media</th>
                        <th class="px-6 py-4 font-bold text-right rounded-tr-2xl">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($books as $book)
                        <tr class="hover:bg-sky-blue/10 transition-colors group">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-16 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0 flex items-center justify-center">
                                        @if ($book->cover_image)
                                            <img src="{{ asset('storage/' . $book->cover_image) }}" alt="Cover" class="w-full h-full object-cover">
                                        @else
                                            <span class="material-symbols-outlined text-gray-300">image</span>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="font-bold text-primary text-lg">{{ $book->title }}</p>
                                        <p class="text-sm text-gray-500">{{ $book->author }} ({{ $book->year_published ?? '-' }})</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 bg-mint text-primary rounded-full text-xs font-bold border border-mint">
                                    {{ $book->category->name ?? '-' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <form action="{{ route('books.updateStock', $book) }}" method="POST" class="flex items-center justify-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="stock" value="{{ $book->stock ?? 0 }}" min="0" class="w-16 text-center rounded-lg border-gray-200 py-1 px-1 focus:ring-sky-blue text-sm font-bold {{ ($book->stock > 0) ? 'text-green-600' : 'text-red-500' }}">
                                    <button type="submit" class="bg-primary text-white px-2 py-1 rounded-lg hover:bg-secondary transition-colors text-xs font-bold" title="Update Stok">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4 text-center space-x-2">
                                @if($book->pdf_file)
                                    <a href="{{ $book->pdf_file_url }}" target="_blank" class="text-red-500 hover:text-red-700 transition-colors inline-block" title="Lihat PDF">
                                        <span class="material-symbols-outlined">picture_as_pdf</span>
                                    </a>
                                @else
                                    <span class="material-symbols-outlined text-gray-300" title="Tidak ada PDF">picture_as_pdf</span>
                                @endif
                                
                                @if($book->cover_image)
                                    <a href="{{ $book->cover_image_url }}" target="_blank" class="text-blue-500 hover:text-blue-700 transition-colors inline-block" title="Lihat Cover">
                                        <span class="material-symbols-outlined">image</span>
                                    </a>
                                @else
                                    <span class="material-symbols-outlined text-gray-300" title="Tidak ada Cover">image</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <a href="{{ route('books.edit', $book) }}" class="inline-flex items-center justify-center w-10 h-10 bg-soft-yellow text-secondary rounded-full hover:scale-110 transition-transform shadow-sm" title="Edit Buku">
                                    <span class="material-symbols-outlined text-xl">edit</span>
                                </a>
                                <form action="{{ route('books.destroy', $book) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus buku ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center w-10 h-10 bg-candy-pink text-red-600 rounded-full hover:scale-110 transition-transform shadow-sm" title="Hapus Buku">
                                        <span class="material-symbols-outlined text-xl">delete</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <span class="material-symbols-outlined text-gray-300 text-4xl">auto_stories</span>
                                </div>
                                <p class="text-gray-500 font-medium">Belum ada buku dalam koleksi.</p>
                                <a href="{{ route('books.create') }}" class="text-primary font-bold hover:underline mt-2 inline-block">Tambah Buku Sekarang</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="mt-6">
            {{ method_exists($books, 'links') ? $books->links() : '' }}
        </div>
    </div>
</div>
@endsection
