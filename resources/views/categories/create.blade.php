@extends('layouts.app')

@section('title', 'Tambah Kategori Baru')

@section('content')
<div class="max-w-xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tambah Kategori</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Buat kategori baru untuk mengelompokkan koleksi buku</p>
        </div>
        <a href="{{ route('categories.index') }}" 
           class="text-xs font-semibold text-slate-500 hover:text-slate-900 transition">
            ← Kembali
        </a>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
        <form action="{{ route('categories.store') }}" method="POST" class="space-y-5">
            @csrf
            
            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Nama Kategori <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" 
                       placeholder="Contoh: Pemrograman Web, Sastra, Sains"
                       class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition @error('name') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror" 
                       required autofocus>
                @error('name')
                    <p class="text-rose-600 text-xs font-medium mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Deskripsi <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>
                <textarea name="description" id="description" rows="3" 
                          placeholder="Penjelasan singkat mengenai kategori ini..."
                          class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition @error('description') border-rose-400 @else border-slate-200 @enderror">{{ old('description') }}</textarea>
                @error('description')
                    <p class="text-rose-600 text-xs font-medium mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('categories.index') }}" 
                   class="px-5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm transition">
                    Batal
                </a>
                <button type="submit" 
                        class="px-6 py-2.5 rounded-2xl bg-sky-600 hover:bg-sky-500 active:scale-[0.99] text-white font-semibold text-sm shadow-md shadow-sky-600/20 transition">
                    Simpan Kategori
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
