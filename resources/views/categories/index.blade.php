@extends('layouts.admin')

@section('title', 'Kategori Buku')

@section('content')
<div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
    <!-- Decor -->
    <div class="absolute -top-10 -right-10 w-40 h-40 bg-candy-pink/50 rounded-full blur-2xl"></div>
    <div class="absolute bottom-10 -left-10 w-32 h-32 bg-sky-blue/50 rounded-full blur-2xl"></div>

    <div class="relative z-10">
        <!-- Flash Message -->
        @if(session('success'))
            <div class="mb-6 bg-mint/50 border border-mint text-primary px-4 py-3 rounded-2xl flex items-center gap-3">
                <span class="material-symbols-outlined text-green-600">check_circle</span>
                <span class="font-bold">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-6 bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-2xl flex items-center gap-3">
                <span class="material-symbols-outlined">error</span>
                <span class="font-bold">{{ session('error') }}</span>
            </div>
        @endif

        <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
            <div>
                <h2 class="text-3xl font-bold font-kids text-primary mb-2">Kategori Buku</h2>
                <p class="text-gray-500 font-medium">Kelola berbagai macam kategori buku di sini.</p>
            </div>
            <a href="{{ route('categories.create') }}" class="bg-primary text-white px-6 py-3 rounded-full font-bold shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all flex items-center gap-2">
                <span class="material-symbols-outlined">add_circle</span>
                Tambah Kategori
            </a>
        </div>

        <form method="GET" action="{{ route('categories.index') }}" class="flex flex-wrap gap-4 mb-8 bg-gray-50 p-4 rounded-2xl border border-gray-100">
            <div class="flex-1 min-w-[200px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Kategori..."
                       class="w-full border-none rounded-full px-6 py-3 focus:ring-4 focus:ring-candy-pink bg-white shadow-sm outline-none">
            </div>
            <button type="submit" class="bg-secondary text-white px-8 py-3 rounded-full font-bold hover:bg-secondary/90 transition-colors shadow-sm">
                Cari
            </button>
            @if(request('search'))
                <a href="{{ route('categories.index') }}" class="px-6 py-3 rounded-full font-bold text-gray-500 hover:bg-gray-200 transition-colors">
                    Reset
                </a>
            @endif
        </form>

        <div class="bg-white rounded-2xl overflow-hidden border border-gray-100">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-primary font-bold">
                            <th class="p-4 whitespace-nowrap">No</th>
                            <th class="p-4 whitespace-nowrap">Nama Kategori</th>
                            <th class="p-4 min-w-[250px]">Deskripsi</th>
                            <th class="p-4 whitespace-nowrap text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($categories as $category)
                            <tr class="hover:bg-gray-50/50 transition-colors group">
                                <td class="p-4 text-gray-500">
                                    {{ $loop->iteration + ($categories->currentPage() - 1) * $categories->perPage() }}
                                </td>
                                <td class="p-4 font-bold text-primary">
                                    {{ $category->name }}
                                </td>
                                <td class="p-4 text-gray-500">
                                    {{ $category->description ?? '-' }}
                                </td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('categories.edit', $category) }}" class="w-10 h-10 rounded-xl bg-soft-yellow text-secondary flex items-center justify-center hover:scale-110 transition-transform tooltip-trigger" title="Edit">
                                            <span class="material-symbols-outlined text-sm">edit</span>
                                        </a>
                                        <form action="{{ route('categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus kategori ini?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-10 h-10 rounded-xl bg-candy-pink text-red-500 flex items-center justify-center hover:scale-110 transition-transform tooltip-trigger" title="Hapus">
                                                <span class="material-symbols-outlined text-sm">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center text-gray-400 font-medium">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-4xl mb-2">category</span>
                                        Belum ada data kategori.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($categories->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $categories->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
