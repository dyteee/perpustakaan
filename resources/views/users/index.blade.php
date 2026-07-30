@extends('layouts.admin')

@section('title', 'Manajemen Anggota')

@section('content')
<div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
    <!-- Decor -->
    <div class="absolute -top-10 -right-10 w-40 h-40 bg-sky-blue/50 rounded-full blur-2xl"></div>
    <div class="absolute bottom-10 -left-10 w-32 h-32 bg-mint/50 rounded-full blur-2xl"></div>

    <div class="relative z-10">
        <!-- Flash Message -->
        @if (session('success'))
            <div class="mb-6 bg-mint/50 border border-mint text-primary px-4 py-3 rounded-2xl flex items-center gap-3">
                <span class="material-symbols-outlined text-green-600">check_circle</span>
                <span class="font-bold">{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-2xl flex items-center gap-3">
                <span class="material-symbols-outlined">error</span>
                <span class="font-bold">{{ session('error') }}</span>
            </div>
        @endif

        <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
            <div>
                <h2 class="text-3xl font-bold font-kids text-primary mb-2">Manajemen Anggota</h2>
                <p class="text-gray-500 font-medium">Kelola data anggota, guru, dan admin perpustakaan.</p>
            </div>
            <!-- If there is a create user button in the future, it goes here -->
        </div>

        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap gap-4 mb-8 bg-gray-50 p-4 rounded-2xl border border-gray-100">
            <div class="flex-1 min-w-[200px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari username / jurusan..."
                       class="w-full border-none rounded-full px-6 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">
            </div>
            <div class="w-full md:w-48">
                <select name="role" class="w-full border-none rounded-full px-6 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none cursor-pointer">
                    <option value="">Semua Role</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="guru" {{ request('role') === 'guru' ? 'selected' : '' }}>Guru</option>
                    <option value="siswa" {{ request('role') === 'siswa' ? 'selected' : '' }}>Siswa</option>
                </select>
            </div>
            <button type="submit" class="bg-secondary text-white px-8 py-3 rounded-full font-bold hover:bg-secondary/90 transition-colors shadow-sm">
                Cari
            </button>
            @if(request('search') || request('role'))
                <a href="{{ route('users.index') }}" class="px-6 py-3 rounded-full font-bold text-gray-500 hover:bg-gray-200 transition-colors">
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
                            <th class="p-4 whitespace-nowrap">Username</th>
                            <th class="p-4 whitespace-nowrap">Role</th>
                            <th class="p-4 whitespace-nowrap">Jurusan</th>
                            <th class="p-4 whitespace-nowrap">Kelas</th>
                            <th class="p-4 whitespace-nowrap text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($users as $user)
                            <tr class="hover:bg-gray-50/50 transition-colors group">
                                <td class="p-4 text-gray-500">
                                    {{ $loop->iteration + ($users->currentPage() - 1) * $users->perPage() }}
                                </td>
                                <td class="p-4 font-bold text-primary">
                                    {{ $user->username }}
                                </td>
                                <td class="p-4">
                                    @if($user->role === 'admin')
                                        <span class="px-3 py-1 text-sm font-bold rounded-full bg-candy-pink text-primary">Admin</span>
                                    @elseif($user->role === 'guru')
                                        <span class="px-3 py-1 text-sm font-bold rounded-full bg-mint text-primary">Guru</span>
                                    @else
                                        <span class="px-3 py-1 text-sm font-bold rounded-full bg-sky-blue text-primary">Siswa</span>
                                    @endif
                                </td>
                                <td class="p-4 text-gray-500">{{ $user->jurusan ?? '-' }}</td>
                                <td class="p-4 text-gray-500">{{ $user->kelas ?? '-' }}</td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('users.edit', $user) }}" class="w-10 h-10 rounded-xl bg-soft-yellow text-secondary flex items-center justify-center hover:scale-110 transition-transform tooltip-trigger" title="Edit">
                                            <span class="material-symbols-outlined text-sm">edit</span>
                                        </a>
                                        @if($user->id !== Auth::id())
                                        <form action="{{ route('users.destroy', $user) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus user ini?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-10 h-10 rounded-xl bg-candy-pink text-red-500 flex items-center justify-center hover:scale-110 transition-transform tooltip-trigger" title="Hapus">
                                                <span class="material-symbols-outlined text-sm">delete</span>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-gray-400 font-medium">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-4xl mb-2">group_off</span>
                                        Tidak ada data anggota yang ditemukan.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($users->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
