@extends('layouts.admin')

@section('title', 'Edit Anggota')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
        <!-- Decor -->
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-soft-yellow/80 rounded-full blur-2xl"></div>

        <div class="relative z-10">
            <div class="mb-8">
                <h2 class="text-3xl font-bold font-kids text-primary mb-2">Edit Anggota: {{ $user->username }}</h2>
                <p class="text-gray-500 font-medium">Perbarui informasi role, jurusan, atau kelas anggota.</p>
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

            <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label class="block text-primary font-bold mb-2">Username</label>
                    <input type="text" value="{{ $user->username }}" disabled
                           class="w-full border-none rounded-xl px-4 py-3 bg-gray-200 text-gray-500 cursor-not-allowed shadow-inner outline-none">
                    <p class="text-gray-400 text-sm mt-2 flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">info</span>
                        Username tidak dapat diubah.
                    </p>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label class="block text-primary font-bold mb-2" for="role">Role</label>
                    <select name="role" id="role"
                            class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-soft-yellow bg-white shadow-sm outline-none cursor-pointer"
                            required>
                        <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="guru" {{ old('role', $user->role) === 'guru' ? 'selected' : '' }}>Guru</option>
                        <option value="siswa" {{ old('role', $user->role) === 'siswa' ? 'selected' : '' }}>Siswa</option>
                    </select>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label class="block text-primary font-bold mb-2" for="jurusan">Jurusan</label>
                    <input type="text" name="jurusan" id="jurusan"
                           value="{{ old('jurusan', $user->jurusan) }}"
                           class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-soft-yellow bg-white shadow-sm outline-none"
                           placeholder="Contoh: TKJ, RPL, AKL">
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <label class="block text-primary font-bold mb-2" for="kelas">Kelas</label>
                    <input type="text" name="kelas" id="kelas"
                           value="{{ old('kelas', $user->kelas) }}"
                           class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-soft-yellow bg-white shadow-sm outline-none"
                           placeholder="Contoh: X, XI, XII">
                </div>

                <div class="flex items-center justify-end gap-4 mt-8 pt-6 border-t border-gray-100">
                    <a href="{{ route('users.index') }}" class="px-6 py-3 rounded-full font-bold text-gray-500 hover:bg-gray-100 transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="bg-secondary text-white px-8 py-3 rounded-full font-bold shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all flex items-center gap-2">
                        <span class="material-symbols-outlined">save</span>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
