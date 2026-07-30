@extends('layouts.app')

@section('title', 'Dashboard Pembaca')

@section('content')
<div class="max-w-6xl mx-auto py-8 px-4">
    <div class="flex flex-col md:flex-row gap-8">
        
        <!-- Sidebar Profil -->
        <div class="w-full md:w-1/3">
            <div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden text-center">
                <div class="absolute -top-10 -right-10 w-32 h-32 bg-sky-blue/50 rounded-full blur-2xl"></div>
                
                <h2 class="text-2xl font-bold font-kids text-primary mb-6 relative z-10">Profil Saya</h2>
                
                <div class="relative w-32 h-32 mx-auto mb-4 z-10">
                    @if($user->profile_photo)
                            <img src="{{ Storage::url($user->profile_photo) }}" alt="Profile Photo" class="w-32 h-32 rounded-full object-cover border-4 border-white shadow-lg">
                        @endif
                </div>
                
                <h3 class="text-xl font-bold text-primary relative z-10">{{ $user->username }}</h3>
                <p class="text-gray-500 mb-6 relative z-10 capitalize">{{ $user->role }}</p>
                
                <form action="{{ route('profile.photo') }}" method="POST" enctype="multipart/form-data" class="relative z-10 text-left bg-gray-50 p-4 rounded-2xl border border-gray-100">
                    @csrf
                    <label class="block text-sm font-bold text-gray-700 mb-2">Ganti Foto Profil</label>
                    <input type="file" name="profile_photo" accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-sky-blue file:text-primary hover:file:bg-blue-100 mb-3" required>
                    <button type="submit" class="w-full bg-primary text-white py-2 rounded-full font-bold shadow-md hover:shadow-lg transition-all text-sm">
                        Upload Foto
                    </button>
                </form>
                
                @if(session('success'))
                    <div class="mt-4 bg-mint/50 border border-mint text-green-700 px-4 py-2 rounded-xl text-sm font-bold relative z-10">
                        {{ session('success') }}
                    </div>
                @endif
                @if($errors->has('profile_photo'))
                    <div class="mt-4 bg-red-100 border border-red-200 text-red-700 px-4 py-2 rounded-xl text-sm font-bold relative z-10">
                        {{ $errors->first('profile_photo') }}
                    </div>
                @endif
            </div>
        </div>

        <!-- Area Konten Utama -->
        <div class="w-full md:w-2/3">
            <div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
                <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-soft-yellow/50 rounded-full blur-2xl"></div>
                
                <h2 class="text-2xl font-bold font-kids text-primary mb-6 relative z-10 flex items-center gap-2">
                    <span class="material-symbols-outlined">menu_book</span>
                    Buku yang Sedang Dipinjam
                </h2>

                @if(session('loan_success'))
                    <div class="mb-6 bg-mint/50 border border-mint text-green-700 px-4 py-3 rounded-2xl text-sm font-bold flex items-center gap-2 relative z-10">
                        <span class="material-symbols-outlined">check_circle</span>
                        {{ session('loan_success') }}
                    </div>
                @endif
                
                <div class="space-y-4 relative z-10">
                    @forelse($myLoans as $loan)
                        <div class="bg-gray-50 border border-gray-100 rounded-2xl p-4 sm:p-6 flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
                            <div class="flex gap-4 items-start">
                                @if($loan->book->cover_image)
                                    <img src="{{ $loan->book->cover_image_url }}" alt="Cover" class="w-16 h-24 object-cover rounded-lg shadow-sm">
                                @else
                                    <div class="w-16 h-24 bg-gray-200 rounded-lg flex items-center justify-center text-gray-400">
                                        <span class="material-symbols-outlined">image</span>
                                    </div>
                                @endif
                                
                                <div>
                                    <h4 class="font-bold text-primary text-lg leading-tight mb-1">{{ $loan->book->title }}</h4>
                                    <p class="text-sm text-gray-500 mb-2">Penulis: {{ $loan->book->author }}</p>
                                    
                                    <div class="flex flex-wrap gap-2 text-xs font-bold">
                                        @if($loan->status === 'pending')
                                            <span class="bg-gray-200 text-gray-600 px-3 py-1 rounded-full">Menunggu Persetujuan Admin</span>
                                        @elseif($loan->status === 'borrowed')
                                            <span class="bg-soft-yellow text-secondary px-3 py-1 rounded-full">Sedang Dipinjam</span>
                                            <span class="bg-gray-100 text-gray-600 px-3 py-1 rounded-full flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]">event</span>
                                                Jatuh Tempo: {{ $loan->due_date?->format('d/m/Y') }}
                                            </span>
                                        @elseif($loan->status === 'pending_return')
                                            <span class="bg-mint text-green-700 px-3 py-1 rounded-full">Menunggu Konfirmasi Kembali</span>
                                        @elseif($loan->status === 'pending_extend')
                                            <span class="bg-sky-blue text-primary px-3 py-1 rounded-full">Menunggu Konfirmasi Perpanjangan</span>
                                        @elseif($loan->status === 'returned')
                                            <span class="bg-mint text-green-700 px-3 py-1 rounded-full">Telah Dikembalikan</span>
                                        @elseif($loan->status === 'rejected')
                                            <span class="bg-candy-pink text-red-600 px-3 py-1 rounded-full">Ditolak</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if($loan->status === 'borrowed')
                                <div class="flex flex-row sm:flex-col gap-2 w-full sm:w-auto">
                                    <form action="{{ route('user.loans.extend', $loan) }}" method="POST" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="w-full bg-primary text-white px-4 py-2 rounded-xl text-sm font-bold shadow hover:shadow-md transition-all whitespace-nowrap" onclick="return confirm('Ajukan perpanjangan waktu peminjaman?')">
                                            Perpanjang
                                        </button>
                                    </form>
                                    <form action="{{ route('user.loans.return', $loan) }}" method="POST" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="w-full bg-candy-pink text-red-600 border border-red-200 px-4 py-2 rounded-xl text-sm font-bold shadow-sm hover:bg-red-50 transition-all whitespace-nowrap" onclick="return confirm('Konfirmasi pengembalian buku ini?')">
                                            Kembalikan
                                        </button>
                                    </form>
                                </div>
                            @elseif($loan->status === 'borrowed' || $loan->status === 'pending_extend' || $loan->status === 'pending_return')
                                {{-- Show read button if PDF exists --}}
                                @if($loan->book->pdf_file)
                                <div class="w-full sm:w-auto mt-2 sm:mt-0">
                                    <a href="{{ route('books.read', $loan->book) }}" class="w-full bg-mint text-green-700 px-4 py-2 rounded-xl text-sm font-bold shadow hover:shadow-md transition-all flex items-center justify-center gap-1">
                                        <span class="material-symbols-outlined text-[16px]">menu_book</span> Baca
                                    </a>
                                </div>
                                @endif
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-8">
                            <span class="material-symbols-outlined text-6xl text-gray-300 mb-4 block">book</span>
                            <p class="text-gray-500 font-medium">Kamu belum memiliki riwayat peminjaman.</p>
                            <a href="{{ url('/') }}" class="inline-block mt-4 bg-secondary text-white px-6 py-2 rounded-full font-bold shadow hover:shadow-md transition-all">
                                Cari Buku
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
