@extends('layouts.app')

@section('title', 'Catat Peminjaman Baru')

@section('content')
<div class="max-w-xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Catat Peminjaman</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Input transaksi peminjaman buku untuk siswa atau guru</p>
        </div>
        <a href="{{ route('loans.index') }}" 
           class="text-xs font-semibold text-slate-500 hover:text-slate-900 transition">
            ← Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 text-xs sm:text-sm">
            <p class="font-bold mb-1">Periksa kembali data berikut:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('loans.store') }}" class="space-y-4">
            @csrf

            <!-- Peminjam (User) -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="user_id">
                    Peminjam (Anggota) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <select name="user_id" id="user_id"
                            class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border border-slate-200 text-slate-800 text-sm appearance-none focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition"
                            required>
                        <option value="">-- Pilih Peminjam --</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->username }} ({{ ucfirst($user->role) }})
                            </option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Buku -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="book_id">
                    Buku yang Dipinjam <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <select name="book_id" id="book_id"
                            class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border border-slate-200 text-slate-800 text-sm appearance-none focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition"
                            required>
                        <option value="">-- Pilih Judul Buku --</option>
                        @foreach($books as $book)
                            <option value="{{ $book->id }}" {{ old('book_id') == $book->id ? 'selected' : '' }}>
                                {{ $book->title }} (Sisa Stok: {{ $book->available_stock }})
                            </option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Tanggal Pinjam & Jatuh Tempo (Grid) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="loan_date">
                        Tanggal Pinjam <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="loan_date" id="loan_date"
                           value="{{ old('loan_date', date('Y-m-d')) }}"
                           class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border border-slate-200 text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition"
                           required>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="due_date">
                        Jatuh Tempo <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="due_date" id="due_date"
                           value="{{ old('due_date', date('Y-m-d', strtotime('+7 days'))) }}"
                           class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border border-slate-200 text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition"
                           required>
                </div>
            </div>

            <!-- Actions -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('loans.index') }}" 
                   class="px-5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm transition">
                    Batal
                </a>
                <button type="submit" 
                        class="px-6 py-2.5 rounded-2xl bg-sky-600 hover:bg-sky-500 active:scale-[0.99] text-white font-semibold text-sm shadow-md shadow-sky-600/20 transition">
                    Simpan Peminjaman
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
