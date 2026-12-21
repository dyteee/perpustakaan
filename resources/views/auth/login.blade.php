@extends('layouts.app')

@section('title', 'Masuk Akun')

@section('content')
<div class="w-full max-w-md mx-auto py-6 sm:py-10">
    <div class="bg-white/95 backdrop-blur-md border border-slate-200/90 shadow-xl shadow-indigo-500/5 rounded-3xl p-6 sm:p-8 transition-all duration-200">
        <!-- Logo & Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-tr from-sky-600 via-sky-500 to-cyan-400 text-white mb-3 shadow-md shadow-sky-500/25 ring-2 ring-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Selamat Datang</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Masuk untuk mengakses layanan perpustakaan digital SMKN 1 Ketapang</p>
        </div>

        <form method="POST" action="/login" class="space-y-4">
            @csrf

            <!-- Field Username -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="username">
                    Username
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <input class="w-full pl-11 pr-4 py-2.5 sm:py-3 rounded-xl bg-slate-50/70 border text-slate-800 text-sm placeholder-slate-400 transition duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-600 @error('username') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror" 
                           id="username" 
                           type="text" 
                           name="username" 
                           value="{{ old('username') }}"
                           placeholder="Masukkan username Anda" 
                           required autofocus>
                </div>
                @error('username')
                    <p class="text-rose-600 text-xs font-medium mt-1.5 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- Field Password -->
            <div x-data="{ showPw: false }">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="password">
                    Password
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <input :type="showPw ? 'text' : 'password'"
                           class="w-full pl-11 pr-11 py-2.5 sm:py-3 rounded-xl bg-slate-50/70 border text-slate-800 text-sm placeholder-slate-400 transition duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-600 @error('password') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror" 
                           id="password" 
                           type="password" 
                           name="password" 
                           placeholder="••••••••" 
                           required>
                    <button type="button" 
                            @click="showPw = !showPw"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-brand-600 focus:outline-none"
                            tabindex="-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="!showPw">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="showPw" style="display: none;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="text-rose-600 text-xs font-medium mt-1.5 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- Submit Button (Brand Blue) -->
            <div class="pt-2">
                <button type="submit" 
                        class="w-full flex justify-center items-center py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 active:scale-[0.98] text-white font-semibold text-sm shadow-md shadow-brand-500/20 transition duration-150">
                    Masuk Sekarang
                </button>
            </div>
        </form>

        <!-- Admin Quick Hint Box -->
        <div class="mt-5 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 space-y-1">
            <div class="flex items-center justify-between font-bold text-slate-700">
                <span>🔑 Akun Admin:</span>
                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-sky-100 text-sky-800">Admin Ready</span>
            </div>
            <p class="text-[11px] text-slate-500">
                Username: <strong class="text-slate-700 font-mono">admin</strong> &nbsp;|&nbsp; Password: <strong class="text-slate-700 font-mono">14012010</strong> atau <strong class="text-slate-700 font-mono">admin</strong>
            </p>
            <div class="pt-1 border-t border-slate-200/60 mt-1 flex items-center justify-between text-[11px]">
                <span class="text-slate-400">Ingin cetak barcode buku?</span>
                <a href="{{ route('books.labels.print') }}" class="font-bold text-sky-600 hover:underline">
                    Cetak Barcode (Bebas Login) →
                </a>
            </div>
        </div>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center">
            <p class="text-xs text-slate-500">
                Belum memiliki akun?
                <a href="/register" class="font-bold text-sky-600 hover:text-sky-700 hover:underline ml-1">
                    Daftar di sini
                </a>
            </p>
        </div>
    </div>
    <div class="mt-4 text-center">
        <a href="/" class="text-xs text-slate-400 hover:text-slate-600 inline-flex items-center gap-1">
            ← Kembali ke beranda
        </a>
    </div>
</div>
@endsection
