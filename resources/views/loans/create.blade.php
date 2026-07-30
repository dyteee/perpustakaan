@extends('layouts.admin')

@section('title', 'Tambah Peminjaman')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
        <!-- Decor -->
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-soft-yellow/80 rounded-full blur-2xl"></div>

        <div class="relative z-10">
            <div class="mb-8">
                <h2 class="text-3xl font-bold font-kids text-primary mb-2">Tambah Peminjaman</h2>
                <p class="text-gray-500 font-medium">Catat peminjaman buku baru untuk anggota perpustakaan.</p>
            </div>

            @if ($errors->any())
                <div class="mb-6 bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-2xl">
                    <ul class="list-disc list-inside font-medium">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('loans.store') }}" class="space-y-6">
                @csrf

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label class="block text-primary font-bold mb-2" for="user_id">Peminjam</label>
                    <select name="user_id" id="user_id"
                            class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-soft-yellow bg-white shadow-sm outline-none cursor-pointer"
                            required>
                        <option value="">-- Pilih Peminjam --</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->username }} ({{ $user->role }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label class="block text-primary font-bold mb-2" for="book_id">Buku</label>
                    <select name="book_id" id="book_id"
                            class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-soft-yellow bg-white shadow-sm outline-none cursor-pointer"
                            required>
                        <option value="">-- Pilih Buku --</option>
                        @foreach($books as $book)
                            <option value="{{ $book->id }}" {{ old('book_id') == $book->id ? 'selected' : '' }}>
                                {{ $book->title }} (Stok: {{ $book->available_stock }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label class="block text-primary font-bold mb-2" for="loan_date">Tanggal Pinjam</label>
                    <input type="date" name="loan_date" id="loan_date"
                           value="{{ old('loan_date', date('Y-m-d')) }}"
                           class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-soft-yellow bg-white shadow-sm outline-none"
                           required>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label class="block text-primary font-bold mb-2" for="due_date">Tanggal Jatuh Tempo</label>
                    <input type="date" name="due_date" id="due_date"
                           value="{{ old('due_date', date('Y-m-d', strtotime('+7 days'))) }}"
                           class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-soft-yellow bg-white shadow-sm outline-none"
                           required>
                </div>

                <div class="flex items-center justify-end gap-4 mt-8 pt-6 border-t border-gray-100">
                    <a href="{{ route('loans.index') }}" class="px-6 py-3 rounded-full font-bold text-gray-500 hover:bg-gray-100 transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="bg-secondary text-white px-8 py-3 rounded-full font-bold shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all flex items-center gap-2">
                        <span class="material-symbols-outlined">save</span>
                        Simpan Peminjaman
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
