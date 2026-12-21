@extends('layouts.app')

@section('title', 'Daftar Akun')

@section('content')
<div class="w-full max-w-lg mx-auto py-6 sm:py-10">
    <div class="bg-white border border-slate-200/80 shadow-md shadow-slate-100 rounded-3xl p-6 sm:p-8 transition-all duration-200">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-slate-100 border border-slate-200 text-slate-800 mb-3 shadow-2xs">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Daftar Akun Baru</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Buat akun anggota untuk mulai meminjam buku</p>
        </div>

        <form method="POST" action="/register" class="space-y-4">
            @csrf

            <!-- Username -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="username">
                    Username <span class="text-rose-500">*</span>
                </label>
                <input class="w-full px-4 py-3 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm placeholder-slate-400 transition duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 @error('username') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror" 
                       id="username" 
                       type="text" 
                       name="username" 
                       value="{{ old('username') }}"
                       placeholder="Pilih username unik" 
                       required autofocus>
                @error('username')
                    <p class="text-rose-600 text-xs font-medium mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <!-- Role Selector -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="role">
                    Peran (Role) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <select class="w-full px-4 py-3 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm appearance-none transition duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 @error('role') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror" 
                            id="role" 
                            name="role" 
                            required>
                        <option value="" disabled selected>Pilih Peran Anda</option>
                        <option value="siswa" {{ old('role') == 'siswa' ? 'selected' : '' }}>Siswa (Pelajar)</option>
                        <option value="guru" {{ old('role') == 'guru' ? 'selected' : '' }}>Guru / Tenaga Pendidik</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
                @error('role')
                    <p class="text-rose-600 text-xs font-medium mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <!-- Jurusan & Kelas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="jurusan">
                        Jurusan <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <input class="w-full px-4 py-3 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm placeholder-slate-400 transition duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 @error('jurusan') border-rose-400 @else border-slate-200 @enderror" 
                           id="jurusan" 
                           type="text" 
                           name="jurusan" 
                           value="{{ old('jurusan') }}"
                           placeholder="Contoh: TKJ, RPL">
                    @error('jurusan')
                        <p class="text-rose-600 text-xs font-medium mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="kelas">
                        Kelas <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <input class="w-full px-4 py-3 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm placeholder-slate-400 transition duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 @error('kelas') border-rose-400 @else border-slate-200 @enderror" 
                           id="kelas" 
                           type="text" 
                           name="kelas" 
                           value="{{ old('kelas') }}"
                           placeholder="Contoh: X, XI, XII">
                    @error('kelas')
                        <p class="text-rose-600 text-xs font-medium mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Password -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="password">
                    Password <span class="text-rose-500">*</span>
                </label>
                <input class="w-full px-4 py-3 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm placeholder-slate-400 transition duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 @error('password') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror" 
                       id="password" 
                       type="password" 
                       name="password" 
                       placeholder="Minimal 8 karakter" 
                       required>
                @error('password')
                    <p class="text-rose-600 text-xs font-medium mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <!-- Konfirmasi Password -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="password_confirmation">
                    Konfirmasi Password <span class="text-rose-500">*</span>
                </label>
                <input class="w-full px-4 py-3 rounded-2xl bg-slate-50/70 border border-slate-200 text-slate-800 text-sm placeholder-slate-400 transition duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600" 
                       id="password_confirmation" 
                       type="password" 
                       name="password_confirmation" 
                       placeholder="Ulangi password di atas" 
                       required>
            </div>

            <!-- Submit Button (Sea Blue) -->
            <div class="pt-3">
                <button type="submit" 
                        class="w-full flex justify-center items-center py-3.5 px-4 rounded-2xl bg-sky-600 hover:bg-sky-500 active:scale-[0.99] text-white font-semibold text-sm shadow-md shadow-sky-600/20 transition duration-150">
                    Daftar Sekarang
                </button>
            </div>
        </form>

        <div class="mt-8 pt-6 border-t border-slate-100 text-center">
            <p class="text-xs text-slate-500">
                Sudah memiliki akun?
                <a href="/login" class="font-bold text-slate-800 hover:underline ml-1">
                    Masuk di sini
                </a>
            </p>
        </div>
    </div>
</div>
@endsection
