@extends('layouts.admin')

@section('title', 'Peminjaman')

@section('content')
<div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
    <!-- Decor -->
    <div class="absolute -top-10 -right-10 w-40 h-40 bg-soft-yellow/50 rounded-full blur-2xl"></div>
    <div class="absolute bottom-10 -left-10 w-32 h-32 bg-sky-blue/50 rounded-full blur-2xl"></div>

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
                <h2 class="text-3xl font-bold font-kids text-primary mb-2">Daftar Peminjaman & Konfirmasi</h2>
                <p class="text-gray-500 font-medium">Kelola peminjaman buku dan konfirmasi permintaan dari anggota.</p>
            </div>
            @if(Auth::user()->isAdmin())
            <a href="{{ route('loans.create') }}" class="bg-primary text-white px-6 py-3 rounded-full font-bold shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all flex items-center gap-2">
                <span class="material-symbols-outlined">add_circle</span>
                Catat Peminjaman
            </a>
            @endif
        </div>

        <form method="GET" action="{{ route('loans.index') }}" class="flex flex-wrap gap-4 mb-8 bg-gray-50 p-4 rounded-2xl border border-gray-100">
            <div class="w-full md:w-64">
                <select name="status" class="w-full border-none rounded-full px-6 py-3 focus:ring-4 focus:ring-soft-yellow bg-white shadow-sm outline-none cursor-pointer">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu Konfirmasi Pinjam</option>
                    <option value="borrowed" {{ request('status') === 'borrowed' ? 'selected' : '' }}>Dipinjam</option>
                    <option value="pending_extend" {{ request('status') === 'pending_extend' ? 'selected' : '' }}>Menunggu Konfirmasi Perpanjang</option>
                    <option value="pending_return" {{ request('status') === 'pending_return' ? 'selected' : '' }}>Menunggu Konfirmasi Kembali</option>
                    <option value="returned" {{ request('status') === 'returned' ? 'selected' : '' }}>Selesai / Dikembalikan</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <button type="submit" class="bg-secondary text-white px-8 py-3 rounded-full font-bold hover:bg-secondary/90 transition-colors shadow-sm">
                Filter
            </button>
            @if(request('status'))
                <a href="{{ route('loans.index') }}" class="px-6 py-3 rounded-full font-bold text-gray-500 hover:bg-gray-200 transition-colors">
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
                            <th class="p-4 whitespace-nowrap">Peminjam</th>
                            <th class="p-4 whitespace-nowrap">Buku</th>
                            <th class="p-4 whitespace-nowrap">Tgl Ajukan/Pinjam</th>
                            <th class="p-4 whitespace-nowrap">Jatuh Tempo</th>
                            <th class="p-4 whitespace-nowrap text-center">Status</th>
                            @if(Auth::user()->isAdmin())
                            <th class="p-4 whitespace-nowrap text-center">Aksi (Konfirmasi)</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($loans as $loan)
                            <tr class="hover:bg-gray-50/50 transition-colors group">
                                <td class="p-4 text-gray-500">
                                    {{ $loop->iteration + ($loans->currentPage() - 1) * $loans->perPage() }}
                                </td>
                                <td class="p-4 font-bold text-primary">{{ $loan->user->username ?? '-' }}</td>
                                <td class="p-4 text-gray-600 font-medium">{{ $loan->book->title ?? '-' }}</td>
                                <td class="p-4 text-gray-500">{{ $loan->loan_date?->format('d/m/Y') }}</td>
                                <td class="p-4 text-gray-500">{{ $loan->due_date?->format('d/m/Y') ?? '-' }}</td>
                                <td class="p-4 text-center">
                                    @if($loan->status === 'pending')
                                        <span class="px-3 py-1 text-xs font-bold rounded-full bg-gray-200 text-gray-600">Pending Pinjam</span>
                                    @elseif($loan->status === 'pending_extend')
                                        <span class="px-3 py-1 text-xs font-bold rounded-full bg-sky-blue text-primary">Pending Perpanjang</span>
                                    @elseif($loan->status === 'pending_return')
                                        <span class="px-3 py-1 text-xs font-bold rounded-full bg-mint text-green-700">Pending Kembali</span>
                                    @elseif($loan->status === 'borrowed')
                                        @if($loan->isOverdue())
                                            <span class="px-3 py-1 text-xs font-bold rounded-full bg-candy-pink text-red-600">Terlambat</span>
                                        @else
                                            <span class="px-3 py-1 text-xs font-bold rounded-full bg-soft-yellow text-secondary">Dipinjam</span>
                                        @endif
                                    @elseif($loan->status === 'returned')
                                        <span class="px-3 py-1 text-xs font-bold rounded-full bg-mint text-green-700">Dikembalikan</span>
                                    @elseif($loan->status === 'rejected')
                                        <span class="px-3 py-1 text-xs font-bold rounded-full bg-candy-pink text-red-600">Ditolak</span>
                                    @endif
                                </td>
                                @if(Auth::user()->isAdmin())
                                <td class="p-4 text-center">
                                    <div class="flex flex-wrap justify-center gap-2">
                                        @if($loan->status === 'pending')
                                            <form action="{{ route('admin.loans.approve_borrow', $loan) }}" method="POST" onsubmit="return confirm('Setujui peminjaman ini?');">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="bg-mint text-green-700 font-bold px-3 py-1.5 rounded-lg hover:bg-green-200 transition-colors shadow-sm text-xs">Setujui</button>
                                            </form>
                                            <form action="{{ route('admin.loans.reject_borrow', $loan) }}" method="POST" onsubmit="return confirm('Tolak peminjaman ini?');">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="bg-candy-pink text-red-600 font-bold px-3 py-1.5 rounded-lg hover:bg-red-100 transition-colors shadow-sm text-xs">Tolak</button>
                                            </form>
                                        @elseif($loan->status === 'pending_extend')
                                            <form action="{{ route('admin.loans.approve_extend', $loan) }}" method="POST" onsubmit="return confirm('Setujui perpanjangan (+7 hari)?');">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="bg-sky-blue text-primary font-bold px-3 py-1.5 rounded-lg hover:bg-blue-200 transition-colors shadow-sm text-xs">ACC Perpanjang</button>
                                            </form>
                                        @elseif($loan->status === 'pending_return')
                                            <form action="{{ route('admin.loans.approve_return', $loan) }}" method="POST" onsubmit="return confirm('Konfirmasi buku telah dikembalikan?');">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="bg-mint text-green-700 font-bold px-3 py-1.5 rounded-lg hover:bg-green-200 transition-colors shadow-sm text-xs">Konfirmasi Kembali</button>
                                            </form>
                                        @elseif($loan->status === 'borrowed')
                                            <form action="{{ route('admin.loans.approve_return', $loan) }}" method="POST" onsubmit="return confirm('Paksa pengembalian buku ini?');">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="bg-gray-200 text-gray-700 font-bold px-3 py-1.5 rounded-lg hover:bg-gray-300 transition-colors shadow-sm text-xs">Kembalikan Paksa</button>
                                            </form>
                                        @else
                                            <span class="text-gray-400 text-xs font-bold px-3 py-1 bg-gray-50 rounded-full">Selesai</span>
                                        @endif
                                    </div>
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ Auth::user()->isAdmin() ? '7' : '6' }}" class="p-8 text-center text-gray-400 font-medium">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-4xl mb-2">library_add_check</span>
                                        Belum ada data peminjaman.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($loans->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $loans->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
