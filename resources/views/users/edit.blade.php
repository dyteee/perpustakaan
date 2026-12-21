@extends('layouts.app')

@section('title', 'Edit Pengguna: ' . $user->username)

@section('content')
<div class="max-w-xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Pengguna</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Perbarui profil dan wewenang akun pengguna</p>
        </div>
        <a href="{{ route('users.index') }}" 
           class="text-xs font-semibold text-slate-500 hover:text-slate-900 transition">
            ← Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 text-xs sm:text-sm">
            <p class="font-bold mb-1">Periksa kembali isian formulir:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <!-- Username (read only) -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                    Username
                </label>
                <input type="text" value="{{ $user->username }}" disabled
                       class="w-full px-4 py-2.5 rounded-2xl bg-slate-100 border border-slate-200 text-slate-500 text-sm cursor-not-allowed">
                <p class="text-[11px] text-slate-400 mt-1">Username bersifat permanen dan tidak dapat diubah.</p>
            </div>

            <!-- Role Selector -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="role">
                    Peran (Role) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <select name="role" id="role"
                            class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border border-slate-200 text-slate-800 text-sm appearance-none focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition"
                            required>
                        <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Administrator</option>
                        <option value="guru" {{ old('role', $user->role) === 'guru' ? 'selected' : '' }}>Guru / Staff</option>
                        <option value="siswa" {{ old('role', $user->role) === 'siswa' ? 'selected' : '' }}>Siswa</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Jurusan & Kelas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="jurusan">
                        Jurusan
                    </label>
                    <input type="text" name="jurusan" id="jurusan"
                           value="{{ old('jurusan', $user->jurusan) }}"
                           placeholder="Contoh: TKJ, RPL, AKL"
                           class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border border-slate-200 text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="kelas">
                        Kelas
                    </label>
                    <input type="text" name="kelas" id="kelas"
                           value="{{ old('kelas', $user->kelas) }}"
                           placeholder="Contoh: X, XI, XII"
                           class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border border-slate-200 text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition">
                </div>
            </div>

            <!-- Form Actions -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('users.index') }}" 
                   class="px-5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm transition">
                    Batal
                </a>
                <button type="submit" 
                        class="px-6 py-2.5 rounded-2xl bg-sky-600 hover:bg-sky-500 active:scale-[0.99] text-white font-semibold text-sm shadow-md shadow-sky-600/20 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
