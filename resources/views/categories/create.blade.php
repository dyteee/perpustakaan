@extends('layouts.admin')

@section('title', 'Tambah Kategori Baru')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
        <!-- Decor -->
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-sky-blue/50 rounded-full blur-2xl"></div>

        <div class="relative z-10">
            <div class="mb-8">
                <h2 class="text-3xl font-bold font-kids text-primary mb-2">Tambah Kategori Baru</h2>
                <p class="text-gray-500 font-medium">Buat kategori baru untuk mengelompokkan koleksi buku.</p>
            </div>

            <form action="{{ route('categories.store') }}" method="POST" class="space-y-6">
                @csrf
                
                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label for="name" class="block text-primary font-bold mb-2">Nama Kategori</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" 
                           class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none" required>
                    @error('name')
                        <p class="text-red-500 text-sm mt-2 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">error</span>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label for="description" class="block text-primary font-bold mb-2">Deskripsi (Opsional)</label>
                    <textarea name="description" id="description" rows="3" 
                              class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-red-500 text-sm mt-2 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">error</span>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-4 mt-8 pt-6 border-t border-gray-100">
                    <a href="{{ route('categories.index') }}" class="px-6 py-3 rounded-full font-bold text-gray-500 hover:bg-gray-100 transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="bg-primary text-white px-8 py-3 rounded-full font-bold shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all flex items-center gap-2">
                        <span class="material-symbols-outlined">save</span>
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
