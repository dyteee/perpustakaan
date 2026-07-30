<!DOCTYPE html>

<html class="light" lang="id"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Perpustakaan Anak | Petualangan Seru Dimulai!</title>
<!-- Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700;800&amp;family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700&amp;family=Quicksand:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<!-- Tailwind -->
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "on-surface": "#121c2c",
                    "surface-variant": "#d9e3f9",
                    "on-tertiary-fixed": "#1b1c1a",
                    "on-secondary-container": "#785a1a",
                    "secondary-fixed": "#ffdea5",
                    "inverse-primary": "#adc7f7",
                    "surface-dim": "#d0daf0",
                    "on-primary": "#ffffff",
                    "surface-tint": "#455f88",
                    "on-tertiary-container": "#9f9f9b",
                    "inverse-on-surface": "#ebf1ff",
                    "tertiary-fixed-dim": "#c8c6c3",
                    "secondary": "#775a19",
                    "surface-container": "#e7eeff",
                    "tertiary": "#20211f",
                    "tertiary-container": "#353634",
                    "on-tertiary-fixed-variant": "#474744",
                    "background": "#f9f9ff",
                    "on-primary-fixed": "#001b3c",
                    "on-error": "#ffffff",
                    "error": "#ba1a1a",
                    "outline": "#74777f",
                    "on-tertiary": "#ffffff",
                    "outline-variant": "#c4c6cf",
                    "secondary-fixed-dim": "#e9c176",
                    "error-container": "#ffdad6",
                    "primary-container": "#1a365d",
                    "surface-container-highest": "#d9e3f9",
                    "on-surface-variant": "#43474e",
                    "on-error-container": "#93000a",
                    "on-secondary-fixed": "#261900",
                    "primary": "#002045",
                    "primary-fixed-dim": "#adc7f7",
                    "surface-container-lowest": "#ffffff",
                    "surface-container-low": "#f0f3ff",
                    "on-secondary": "#ffffff",
                    "primary-fixed": "#d6e3ff",
                    "on-secondary-fixed-variant": "#5d4201",
                    "surface": "#f9f9ff",
                    "on-primary-container": "#86a0cd",
                    "tertiary-fixed": "#e4e2de",
                    "on-background": "#121c2c",
                    "surface-container-high": "#dee8ff",
                    "inverse-surface": "#273141",
                    "surface-bright": "#f9f9ff",
                    "secondary-container": "#fed488",
                    "on-primary-fixed-variant": "#2d476f",
                    "mint": "#E0F2F1",
                    "soft-yellow": "#FFFDE7",
                    "sky-blue": "#E3F2FD",
                    "candy-pink": "#FCE4EC"
            },
            "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem",
                    "kids": "32px"
            },
            "spacing": {
                    "base": "8px",
                    "xs": "4px",
                    "sm": "12px",
                    "gutter": "24px",
                    "md": "24px",
                    "xl": "80px",
                    "container-max": "1280px",
                    "lg": "48px"
            },
            "fontFamily": {
                    "label-sm": ["Hanken Grotesk"],
                    "display-lg-mobile": ["\"Source Serif 4\""],
                    "label-md": ["Hanken Grotesk"],
                    "headline-md": ["\"Source Serif 4\""],
                    "display-lg": ["\"Source Serif 4\""],
                    "body-lg": ["Hanken Grotesk"],
                    "headline-sm": ["\"Source Serif 4\""],
                    "body-md": ["Hanken Grotesk"],
                    "kids": ["Quicksand", "sans-serif"]
            }
          }
        }
      }
    </script>
<style>
        body { font-family: 'Quicksand', sans-serif; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .bento-grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 24px;
        }
        .floating-anim {
            animation: floating 3s ease-in-out infinite;
        }
        @keyframes floating {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
            100% { transform: translateY(0px); }
        }
        .text-stroke {
            -webkit-text-stroke: 1px currentColor;
        }
        .soft-shadow {
            box-shadow: 0 10px 30px -10px rgba(0, 32, 69, 0.1);
        }
    </style>
</head>
<body class="bg-background text-on-surface overflow-x-hidden">
<!-- TopNavBar -->
<header class="w-full top-0 sticky z-50 bg-surface/80 backdrop-blur-md border-b border-outline-variant/15 h-20">
<nav class="flex justify-between items-center px-gutter max-w-container-max mx-auto h-full">
<div class="flex items-center gap-2 group cursor-pointer">
<span class="font-kids font-bold text-headline-sm text-primary">Perpustakaan Anak</span>
</div>
<div class="hidden md:flex items-center gap-xl">
<a class="text-primary border-b-2 border-primary pb-1 font-bold font-kids transition-all duration-200" href="#">Rumah</a>
<a class="text-on-surface-variant hover:text-primary transition-colors font-kids" href="#">Buku</a>
<a class="text-on-surface-variant hover:text-primary transition-colors font-kids" href="#">Jadi Member</a>
<a class="text-on-surface-variant hover:text-primary transition-colors font-kids" href="#">Tanya Kami</a>
</div>
<div class="flex items-center gap-md">
<button class="hidden md:flex items-center gap-2 px-md py-2 text-primary font-bold hover:scale-105 transition-transform">
<span class="material-symbols-outlined">search</span>
                    Cari
                </button>
@auth
    @if(Auth::user()->isAdmin())
        <a href="{{ route('dashboard') }}" class="bg-primary text-on-primary px-md py-2.5 rounded-full font-kids font-bold hover:shadow-lg hover:shadow-primary/20 transition-all active:scale-95 inline-block">
            Dashboard Admin
        </a>
    @else
        <a href="#profil-saya" class="bg-primary text-on-primary px-md py-2.5 rounded-full font-kids font-bold hover:shadow-lg hover:shadow-primary/20 transition-all active:scale-95 inline-block">
            Profil Saya
        </a>
        <form action="{{ route('logout') }}" method="POST" class="inline-block ml-2">
            @csrf
            <button type="submit" class="bg-red-100 text-red-600 px-md py-2.5 rounded-full font-kids font-bold hover:bg-red-200 transition-all active:scale-95">
                Logout
            </button>
        </form>
    @endif
@else
    <a href="{{ route('login') }}" class="bg-primary text-on-primary px-md py-2.5 rounded-full font-kids font-bold hover:shadow-lg hover:shadow-primary/20 transition-all active:scale-95 inline-block">
        Sign In
    </a>
@endauth
</div>
</nav>
</header>
<main>
@if (session('success'))
    <div class="bg-mint text-green-700 py-3 px-4 text-center font-kids font-bold">
        {{ session('success') }}
    </div>
@endif
@if (session('error'))
    <div class="bg-candy-pink text-red-600 py-3 px-4 text-center font-kids font-bold">
        {{ session('error') }}
    </div>
@endif
<!-- Hero Section -->
<section class="relative min-h-[85vh] flex items-center pt-md pb-xl overflow-hidden bg-sky-blue/30">
<div class="absolute inset-0 z-0">
<div class="absolute top-20 left-10 w-32 h-32 bg-candy-pink/40 rounded-full blur-3xl"></div>
<div class="absolute bottom-20 right-10 w-64 h-64 bg-soft-yellow/50 rounded-full blur-3xl"></div>
<div class="absolute top-1/2 left-1/4 w-48 h-48 bg-mint/40 rounded-full blur-3xl"></div>
</div>
<div class="container max-w-container-max mx-auto px-gutter relative z-10 flex flex-col md:flex-row items-center gap-lg">
<div class="w-full md:w-1/2 text-center md:text-left space-y-md">

<h1 class="font-kids text-display-lg-mobile md:text-display-lg text-primary leading-tight font-extrabold">
                        Petualangan Seru <br/>
<span class="text-secondary">Dimulai dari Sini!</span>
</h1>
<p class="font-kids text-body-lg text-on-surface-variant max-w-lg">
                        Temukan ribuan buku cerita, petualangan luar angkasa, dan teman-teman baru di perpustakaan digital kesayanganmu.
                    </p>
<div class="flex flex-wrap justify-center md:justify-start gap-md pt-4">
<button class="bg-primary text-on-primary px-lg py-4 rounded-kids font-kids font-bold text-lg shadow-xl shadow-primary/20 hover:-translate-y-1 transition-all">
                            Mulai Jelajah!
                        </button>
<button class="bg-white text-primary border-2 border-primary/20 px-lg py-4 rounded-kids font-kids font-bold text-lg hover:bg-surface transition-all">
                            Lihat Katalog
                        </button>
</div>
</div>
</div>
</section>

@auth
@if(!Auth::user()->isAdmin())
<!-- User Dashboard Section on Homepage -->
<section id="profil-saya" class="py-xl bg-surface-container relative overflow-hidden">
    <div class="container max-w-container-max mx-auto px-gutter">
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
                    
                    <h3 class="text-xl font-bold font-kids text-primary relative z-10">{{ $user->username }}</h3>
                    <p class="text-gray-500 mb-6 font-kids relative z-10 capitalize">{{ $user->role }}</p>
                    
                    <form action="{{ route('profile.photo') }}" method="POST" enctype="multipart/form-data" class="relative z-10 text-left bg-gray-50 p-4 rounded-2xl border border-gray-100">
                        @csrf
                        <label class="block text-sm font-bold text-gray-700 mb-2 font-kids">Ganti Foto Profil</label>
                        <input type="file" name="profile_photo" accept="image/*" class="w-full font-kids text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-sky-blue file:text-primary hover:file:bg-blue-100 mb-3" required>
                        <button type="submit" class="w-full bg-primary text-white py-2 rounded-full font-bold font-kids shadow-md hover:shadow-lg transition-all text-sm">
                            Upload Foto
                        </button>
                    </form>
                    
                    @if($errors->has('profile_photo'))
                        <div class="mt-4 bg-red-100 border border-red-200 text-red-700 px-4 py-2 rounded-xl text-sm font-bold font-kids relative z-10">
                            {{ $errors->first('profile_photo') }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Area Konten Utama -->
            <div class="w-full md:w-2/3">
                <div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden h-full">
                    <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-soft-yellow/50 rounded-full blur-2xl"></div>
                    
                    <h2 class="text-2xl font-bold font-kids text-primary mb-6 relative z-10 flex items-center gap-2">
                        <span class="material-symbols-outlined">menu_book</span>
                        Buku yang Sedang Dipinjam
                    </h2>

                    @if(session('loan_success'))
                        <div class="mb-6 bg-mint/50 border border-mint text-green-700 px-4 py-3 rounded-2xl text-sm font-bold flex items-center gap-2 relative z-10 font-kids">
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
                                        <h4 class="font-bold font-kids text-primary text-lg leading-tight mb-1">{{ $loan->book->title }}</h4>
                                        <p class="text-sm font-kids text-gray-500 mb-2">Penulis: {{ $loan->book->author }}</p>
                                        
                                        <div class="flex flex-wrap gap-2 text-xs font-bold font-kids">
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
                                            <button type="submit" class="w-full bg-primary text-white px-4 py-2 rounded-xl text-sm font-bold font-kids shadow hover:shadow-md transition-all whitespace-nowrap" onclick="return confirm('Ajukan perpanjangan waktu peminjaman?')">
                                                Perpanjang
                                            </button>
                                        </form>
                                        <form action="{{ route('user.loans.return', $loan) }}" method="POST" class="flex-1">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="w-full bg-candy-pink text-red-600 border border-red-200 px-4 py-2 rounded-xl text-sm font-bold font-kids shadow-sm hover:bg-red-50 transition-all whitespace-nowrap" onclick="return confirm('Konfirmasi pengembalian buku ini?')">
                                                Kembalikan
                                            </button>
                                        </form>
                                    </div>
                                @elseif($loan->status === 'borrowed' || $loan->status === 'pending_extend' || $loan->status === 'pending_return')
                                    @if($loan->book->pdf_file)
                                    <div class="w-full sm:w-auto mt-2 sm:mt-0">
                                        <a href="{{ route('books.read', $loan->book) }}" class="w-full bg-mint text-green-700 px-4 py-2 rounded-xl text-sm font-bold font-kids shadow hover:shadow-md transition-all flex items-center justify-center gap-1">
                                            <span class="material-symbols-outlined text-[16px]">menu_book</span> Baca
                                        </a>
                                    </div>
                                    @endif
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-8">
                                <span class="material-symbols-outlined text-6xl text-gray-300 mb-4 block">book</span>
                                <p class="text-gray-500 font-medium font-kids">Kamu belum memiliki riwayat peminjaman.</p>
                                <a href="#pilih-petualangan" class="inline-block mt-4 bg-secondary text-white px-6 py-2 rounded-full font-bold font-kids shadow hover:shadow-md transition-all">
                                    Cari Buku Sekarang
                                </a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endif
@endauth


<!-- Featured Books Stack -->
<section class="py-xl bg-surface-container-low">
<div class="container max-w-container-max mx-auto px-gutter">
<div class="text-center mb-xl">
<h2 class="font-kids text-display-lg-mobile md:text-headline-md text-primary font-extrabold mb-4">Buku Terpopuler Pekan Ini</h2>
<p class="text-on-surface-variant font-kids max-w-2xl mx-auto">Jangan lewatkan cerita-cerita pilihan pustakawan kami yang sangat disukai teman-teman kecil lainnya.</p>
</div>
<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-md">
@forelse($latestBooks as $index => $book)
<div class="space-y-4 group {{ $index == 4 ? 'hidden lg:block' : '' }} flex flex-col h-full">
<div class="relative aspect-[3/4] bg-white rounded-kids overflow-hidden soft-shadow transition-transform duration-300 group-hover:-translate-y-2 border-b-[8px] border-primary/10">
<img class="w-full h-full object-cover" alt="{{ $book->title }}" src="{{ $book->cover_image ? asset('storage/' . $book->cover_image) : 'https://placehold.co/400x600/e7eeff/002045?text=No+Cover' }}"/>
<div class="absolute top-4 right-4 {{ $book->stock > 0 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }} px-3 py-1 rounded-full text-xs font-bold font-kids">{{ $book->stock > 0 ? 'Tersedia' : 'Habis' }}</div>
</div>
<div class="text-center md:text-left flex-1 flex flex-col justify-between">
    <div>
        <h4 class="font-kids font-bold text-primary group-hover:text-secondary transition-colors">{{ $book->title }}</h4>
        <p class="font-kids text-sm text-on-surface-variant mb-3">{{ $book->author }}</p>
    </div>
    
    <div class="flex flex-col gap-2 mt-2">
        @auth
            @if(!Auth::user()->isAdmin())
                <form action="{{ route('user.loans.request', $book) }}" method="POST" class="w-full">
                    @csrf
                    <button type="submit" class="w-full bg-primary text-white py-2 rounded-full font-kids font-bold text-sm shadow hover:shadow-md transition-all active:scale-95" {{ $book->stock <= 0 ? 'disabled' : '' }} style="{{ $book->stock <= 0 ? 'opacity: 0.5; cursor: not-allowed;' : '' }}">
                        Pinjam Buku
                    </button>
                </form>
            @endif
        @else
            <a href="{{ route('login') }}" class="w-full block text-center bg-primary text-white py-2 rounded-full font-kids font-bold text-sm shadow hover:shadow-md transition-all active:scale-95">
                Login untuk Pinjam
            </a>
        @endauth

        @if($book->pdf_file)
            <a href="{{ route('books.read', $book) }}" class="w-full block text-center bg-mint text-green-700 py-2 rounded-full font-kids font-bold text-sm shadow hover:shadow-md transition-all active:scale-95 flex items-center justify-center gap-1">
                <span class="material-symbols-outlined text-[16px]">menu_book</span> Baca
            </a>
        @endif
    </div>
</div>
</div>
@empty
<div class="col-span-full text-center py-8">
    <p class="text-on-surface-variant font-kids">Belum ada buku saat ini.</p>
</div>
@endforelse
</div>
</div>
</section>

</main>
<!-- Footer -->
<footer class="w-full mt-auto bg-surface-container dark:bg-tertiary-container pt-xl pb-md">
<div class="grid grid-cols-1 md:grid-cols-2 gap-md px-gutter py-lg max-w-container-max mx-auto">
<div class="space-y-md">
<div class="flex items-center gap-2">
<span class="font-kids font-bold text-headline-sm text-primary">Perpustakaan Anak</span>
</div>
<p class="font-kids text-on-surface-variant max-w-sm">
                    Tempat ajaib di mana imajinasi tumbuh dan mimpi menjadi nyata melalui lembaran buku.
                </p>
<div class="flex gap-md">
<a class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-primary hover:bg-primary hover:text-white transition-all shadow-sm" href="#">
<span class="material-symbols-outlined text-sm">qr_code_2</span>
</a>
<a class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-primary hover:bg-primary hover:text-white transition-all shadow-sm" href="#">
<span class="material-symbols-outlined text-sm">chat</span>
</a>
<a class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-primary hover:bg-primary hover:text-white transition-all shadow-sm" href="#">
<span class="material-symbols-outlined text-sm">mail</span>
</a>
</div>
</div>
<div class="grid grid-cols-2 gap-md">
<div class="space-y-sm">
<h5 class="font-kids font-bold text-primary">Navigasi</h5>
<ul class="space-y-2">
<li><a class="font-kids text-on-surface-variant hover:text-primary transition-colors" href="#">Tentang Kami</a></li>
<li><a class="font-kids text-on-surface-variant hover:text-primary transition-colors" href="#">Koleksi Digital</a></li>
<li><a class="font-kids text-on-surface-variant hover:text-primary transition-colors" href="#">Library Map</a></li>
<li><a class="font-kids text-on-surface-variant hover:text-primary transition-colors" href="#">Donasi Buku</a></li>
</ul>
</div>
<div class="space-y-sm">
<h5 class="font-kids font-bold text-primary">Bantuan</h5>
<ul class="space-y-2">
<li><a class="font-kids text-on-surface-variant hover:text-primary transition-colors" href="#">Privacy Policy</a></li>
<li><a class="font-kids text-on-surface-variant hover:text-primary transition-colors" href="#">Terms of Service</a></li>
<li><a class="font-kids text-on-surface-variant hover:text-primary transition-colors" href="#">Accessibility</a></li>
<li><a class="font-kids text-on-surface-variant hover:text-primary transition-colors" href="#">Tanya Kami</a></li>
</ul>
</div>
</div>
</div>
<div class="max-w-container-max mx-auto px-gutter border-t border-outline-variant/10 pt-md text-center">
<p class="font-kids text-sm text-on-surface-variant/70">
                © 2024 Perpustakaan Anak. All rights reserved. Preserving knowledge for future generations.
            </p>
</div>
</footer>

<script>
        // Micro-interactions
        document.querySelectorAll('.group').forEach(el => {
            el.addEventListener('mouseenter', () => {
                // Potential for sound effects or cursor changes
            });
        });

        // Add a subtle parallax effect to floating elements
        window.addEventListener('mousemove', (e) => {
            const moveX = (e.clientX - window.innerWidth / 2) * 0.01;
            const moveY = (e.clientY - window.innerHeight / 2) * 0.01;
            document.querySelectorAll('.floating-anim').forEach(el => {
                el.style.transform = `translate(${moveX}px, ${moveY}px)`;
            });
        });
    </script>
</body></html>