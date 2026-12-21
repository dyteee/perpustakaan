<!DOCTYPE html>
<html class="h-full bg-slate-50" lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=5.0" name="viewport"/>
    <meta name="theme-color" content="#0284c7"/>
    <title>@yield('title', 'Dashboard') - Perpustakaan Digital SMKN 1 Ketapang</title>

    <!-- Google Fonts: Inter & Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Scanner & Barcode Libraries -->
    <script src="/assets/html5-qrcode.min.js"></script>
    <script>
        if (typeof Html5Qrcode === 'undefined') {
            document.write('<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"><\/script>');
        }
    </script>
    <script src="/assets/JsBarcode.all.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <!-- Tailwind Play CDN for immediate runtime styles & fallback plugins -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7', // Laut biru segar
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                            950: '#082f49',
                        },
                        surface: {
                            navy: '#0369a1',
                            darkblue: '#0284c7',
                        }
                    },
                    fontFamily: {
                        sans: ['"Inter"', '"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style data-purpose="custom-scrollbars">
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        [x-cloak] {
            display: none !important;
        }
        .bg-grid-pattern {
            background-image: radial-gradient(rgba(255, 255, 255, 0.12) 1px, transparent 1px);
            background-size: 20px 20px;
        }
        .pb-safe {
            padding-bottom: max(env(safe-area-inset-bottom, 0.75rem), 0.75rem);
        }
    </style>
</head>
<body class="h-full font-sans text-slate-800 antialiased flex flex-col md:flex-row overflow-hidden bg-slate-50" x-data="{ sidebarOpen: false }">

@auth
    <!-- BEGIN: Mobile Backdrop Overlay -->
    <div x-show="sidebarOpen" 
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false" 
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 md:hidden"
         style="display: none;"></div>
    <!-- END: Mobile Backdrop Overlay -->

    <!-- BEGIN: Mobile Slide-Over Sidebar Drawer -->
    <aside x-show="sidebarOpen"
           x-transition:enter="transition ease-out duration-300 transform"
           x-transition:enter-start="-translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-200 transform"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="-translate-x-full"
           class="fixed inset-y-0 left-0 w-72 bg-white border-r border-slate-200 flex flex-col z-50 shadow-2xl md:hidden overflow-hidden select-none"
           style="display: none;">
        
        <!-- School & System Identity Brand Header -->
        <div class="h-20 flex items-center justify-between px-6 border-b border-slate-100">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-sky-600 via-sky-500 to-cyan-400 flex items-center justify-center text-white shadow-md shadow-sky-500/20 ring-2 ring-white shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                    </svg>
                </div>
                <div class="flex flex-col">
                    <span class="font-bold text-slate-900 text-base leading-tight tracking-tight">Perpustakaan Digital</span>
                    <span class="text-xs font-semibold text-brand-600 tracking-wide">SMKN 1 Ketapang</span>
                </div>
            </div>
            <button @click="sidebarOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors" aria-label="Tutup Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <!-- User Profile Micro-Card -->
        <div class="px-5 py-4 mx-3 my-3 rounded-xl bg-slate-50/80 border border-slate-200/70 flex items-center gap-3">
            <div class="relative">
                <div class="w-10 h-10 rounded-full ring-2 ring-brand-500/30 overflow-hidden bg-brand-600 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                    {{ strtoupper(substr(Auth::user()->username ?? 'A', 0, 1)) }}
                </div>
                <span class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></span>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold text-slate-900 truncate">{{ Auth::user()->username }}</p>
                <span class="inline-block text-[10px] font-semibold uppercase tracking-wider text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded border border-brand-200/50">
                    {{ Auth::user()->role }}
                </span>
            </div>
        </div>

        <!-- Navigation Links Container -->
        <div class="flex-1 overflow-y-auto px-4 py-2 space-y-6 text-xs">
            <!-- Group: Menu Utama -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Menu Utama</p>
                <nav class="space-y-1">
                    <a href="{{ route('dashboard') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-colors group {{ request()->routeIs('dashboard') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                        <span class="text-sm">Dashboard</span>
                        @if(request()->routeIs('dashboard'))
                        <span class="ml-auto w-2 h-2 rounded-full bg-brand-600"></span>
                        @endif
                    </a>
                    <a href="{{ route('books.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition-colors group {{ request()->routeIs('books.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('books.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span class="text-sm">Koleksi Buku</span>
                    </a>
                </nav>
            </div>

            <!-- Group: Kelola Data -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Kelola Data</p>
                <nav class="space-y-1">
                    <a href="{{ route('books.create') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/70 transition-colors group">
                        <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span class="text-sm">Tambah Buku</span>
                    </a>
                    @if(Auth::user()->isAdmin())
                    <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('users.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('users.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <span class="text-sm">Kelola Anggota</span>
                    </a>
                    <a href="{{ route('categories.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('categories.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('categories.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                        <span class="text-sm">Kategori &amp; Rak</span>
                    </a>
                    @endif
                </nav>
            </div>

            <!-- Group: Peminjaman & Sirkulasi -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Sirkulasi &amp; Peminjaman</p>
                <nav class="space-y-1">
                    @if(Auth::user()->isAdmin())
                    <button type="button" @click="if (window.location.pathname === '/dashboard' || window.location.pathname.endsWith('/dashboard')) { $dispatch('open-scanner', { mode: 'loan' }); } else { window.location.href = '{{ route('dashboard') }}'; } sidebarOpen = false;"
                            class="w-full flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('dashboard') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                        </svg>
                        <span class="text-sm font-bold text-sky-700">⚡ Scanner Sirkulasi</span>
                    </button>
                    @endif
                    <a href="{{ route('loans.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('loans.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('loans.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                        </svg>
                        <span class="text-sm">Data Peminjaman</span>
                    </a>
                </nav>
            </div>

            <!-- Group: Laporan -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Laporan &amp; Riwayat</p>
                <nav class="space-y-1">
                    <a href="{{ route('visits.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('visits.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('visits.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <span class="text-sm">Log Kunjungan</span>
                    </a>
                    @if(Auth::user()->isAdmin())
                    <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('reports.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('reports.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span class="text-sm">Laporan Bulanan</span>
                    </a>
                    @endif
                </nav>
            </div>

            <!-- Group: Sistem -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Sistem</p>
                <nav class="space-y-1">
                    <a href="{{ url('/') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/70 transition-colors group">
                        <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"></path>
                        </svg>
                        <span class="text-sm">Beranda Publik</span>
                    </a>
                </nav>
            </div>
        </div>

        <!-- Bottom Sidebar Logout Section -->
        <div class="p-4 border-t border-slate-100">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 border border-rose-100 transition-colors" type="submit">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                    <span>Keluar Sistem</span>
                </button>
            </form>
        </div>
    </aside>
    <!-- END: Mobile Slide-Over Sidebar Drawer -->

    <!-- BEGIN: Desktop Sidebar -->
    <aside class="w-72 bg-white border-r border-slate-200 hidden md:flex flex-col flex-shrink-0 z-30 select-none shadow-xs" data-purpose="sidebar-navigation">
        <!-- School & System Identity Brand Header -->
        <div class="h-20 flex items-center px-6 gap-3.5 border-b border-slate-100">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-sky-600 via-sky-500 to-cyan-400 flex items-center justify-center text-white shadow-md shadow-sky-500/20 ring-2 ring-white shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
            </div>
            <div class="flex flex-col">
                <span class="font-bold text-slate-900 text-base leading-tight tracking-tight">Perpustakaan Digital</span>
                <span class="text-xs font-semibold text-brand-600 tracking-wide">SMKN 1 Ketapang</span>
            </div>
        </div>

        <!-- User Profile Micro-Card in Sidebar -->
        <div class="px-5 py-4 mx-3 my-3 rounded-xl bg-slate-50/80 border border-slate-200/70 flex items-center gap-3">
            <div class="relative">
                <div class="w-10 h-10 rounded-full ring-2 ring-brand-500/30 overflow-hidden bg-brand-600 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                    {{ strtoupper(substr(Auth::user()->username ?? 'A', 0, 1)) }}
                </div>
                <span class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></span>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold text-slate-900 truncate">{{ Auth::user()->username }}</p>
                <span class="inline-block text-[10px] font-semibold uppercase tracking-wider text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded border border-brand-200/50">
                    {{ Auth::user()->role }}
                </span>
            </div>
        </div>

        <!-- Navigation Links Container -->
        <div class="flex-1 overflow-y-auto px-4 py-2 space-y-6 text-xs">
            <!-- Group: Menu Utama -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Menu Utama</p>
                <nav class="space-y-1">
                    <a href="{{ route('dashboard') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-colors group {{ request()->routeIs('dashboard') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                        <span class="text-sm">Dashboard</span>
                        @if(request()->routeIs('dashboard'))
                        <span class="ml-auto w-2 h-2 rounded-full bg-brand-600"></span>
                        @endif
                    </a>
                    <a href="{{ route('books.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition-colors group {{ request()->routeIs('books.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('books.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span class="text-sm">Koleksi Buku</span>
                    </a>
                </nav>
            </div>

            <!-- Group: Kelola Data -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Kelola Data</p>
                <nav class="space-y-1">
                    <a href="{{ route('books.create') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/70 transition-colors group">
                        <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span class="text-sm">Tambah Buku</span>
                    </a>
                    @if(Auth::user()->isAdmin())
                    <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('users.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('users.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <span class="text-sm">Kelola Anggota</span>
                    </a>
                    <a href="{{ route('categories.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('categories.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('categories.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                        <span class="text-sm">Kategori &amp; Rak</span>
                    </a>
                    @endif
                </nav>
            </div>

            <!-- Group: Peminjaman & Sirkulasi -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Sirkulasi &amp; Peminjaman</p>
                <nav class="space-y-1">
                    @if(Auth::user()->isAdmin())
                    <button type="button" @click="if (window.location.pathname === '/dashboard' || window.location.pathname.endsWith('/dashboard')) { $dispatch('open-scanner', { mode: 'loan' }); } else { window.location.href = '{{ route('dashboard') }}'; }"
                            class="w-full flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('dashboard') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                        </svg>
                        <span class="text-sm font-bold text-sky-700">⚡ Scanner Sirkulasi</span>
                    </button>
                    @endif
                    <a href="{{ route('loans.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('loans.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('loans.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                        </svg>
                        <span class="text-sm">Data Peminjaman</span>
                    </a>
                </nav>
            </div>

            <!-- Group: Laporan -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Laporan &amp; Riwayat</p>
                <nav class="space-y-1">
                    <a href="{{ route('visits.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('visits.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('visits.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <span class="text-sm">Log Kunjungan</span>
                    </a>
                    @if(Auth::user()->isAdmin())
                    <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium transition-colors group {{ request()->routeIs('reports.*') ? 'text-brand-600 bg-brand-50/80 border border-brand-200/60 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('reports.*') ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span class="text-sm">Laporan Bulanan</span>
                    </a>
                    @endif
                </nav>
            </div>

            <!-- Group: Sistem -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Sistem</p>
                <nav class="space-y-1">
                    <a href="{{ url('/') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/70 transition-colors group">
                        <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"></path>
                        </svg>
                        <span class="text-sm">Beranda Publik</span>
                    </a>
                </nav>
            </div>
        </div>

        <!-- Bottom Sidebar Logout Section -->
        <div class="p-4 border-t border-slate-100">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 border border-rose-100 transition-colors" type="submit">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                    <span>Keluar Sistem</span>
                </button>
            </form>
        </div>
    </aside>
    <!-- END: Desktop Sidebar -->
@endauth

    <!-- BEGIN: Main Dashboard Content Area -->
    <div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-50">
        <!-- Top Bar / Header -->
        <header class="h-16 sm:h-20 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between z-20 flex-shrink-0" data-purpose="top-navigation-bar">
            <div class="flex items-center gap-3 sm:gap-4">
                @auth
                <!-- Mobile Hamburger Toggle -->
                <button @click="sidebarOpen = !sidebarOpen" 
                        class="md:hidden p-2 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-600 hover:text-slate-900 transition-colors focus:outline-none"
                        aria-label="Toggle Sidebar">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                @endauth
                <div>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight leading-none">@yield('title', 'Dashboard')</h1>
                    <p class="text-[11px] sm:text-xs text-slate-500 font-medium hidden sm:block mt-1">Perpustakaan Digital SMKN 1 Ketapang · Sistem Informasi Terpadu</p>
                </div>
            </div>

            <!-- Quick Search & Actions & Admin Status -->
            <div class="flex items-center gap-2 sm:gap-4">
                <!-- Live System Date Indicator -->
                <div class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs font-medium text-slate-600">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span>{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
                </div>

                @auth
                @if(Auth::user()->isAdmin())
                <!-- Quick Scanner Button in Top Header -->
                <button type="button" @click="if (window.location.pathname === '/dashboard' || window.location.pathname.endsWith('/dashboard')) { $dispatch('open-scanner', { mode: 'loan' }); } else { window.location.href = '{{ route('dashboard') }}'; }"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-tr from-sky-600 via-sky-500 to-cyan-500 hover:from-sky-700 hover:to-cyan-600 text-white font-bold text-xs shadow-md shadow-sky-500/20 active:scale-95 transition"
                   title="Buka Scanner Sirkulasi">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                    </svg>
                    <span>⚡ Scanner</span>
                </button>
                @endif

                <!-- Notification Bell Icon Button -->
                <button aria-label="Notifikasi" class="relative p-2 sm:p-2.5 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-600 hover:text-slate-900 transition-colors" type="button">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-brand-600 ring-2 ring-white"></span>
                </button>

                <!-- Role Badge -->
                <div class="flex items-center gap-2 pl-1 sm:pl-2">
                    <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-[10px] sm:text-xs font-bold tracking-wider uppercase text-brand-700 bg-brand-50 border border-brand-200/80 shadow-2xs">
                        {{ Auth::user()->role }}
                    </span>
                </div>
                @else
                <a href="{{ route('login') }}" class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-brand-600 text-white hover:bg-brand-700 transition">
                    Login
                </a>
                @endauth
            </div>
        </header>

        <!-- Global Alert Feedback Messages -->
        @if (session('success') || session('error'))
        <div class="px-4 sm:px-6 lg:px-8 pt-4">
            @if (session('success'))
                <div class="flex items-center gap-3 p-3.5 sm:p-4 text-sm text-emerald-900 bg-emerald-50/90 border border-emerald-200 rounded-2xl shadow-xs" role="alert">
                    <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div class="font-medium text-xs sm:text-sm flex-1">{{ session('success') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="flex items-center gap-3 p-3.5 sm:p-4 text-sm text-rose-900 bg-rose-50/90 border border-rose-200 rounded-2xl shadow-xs" role="alert">
                    <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </div>
                    <div class="font-medium text-xs sm:text-sm flex-1">{{ session('error') }}</div>
                </div>
            @endif
        </div>
        @endif

        <!-- Scrollable Workspace -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 space-y-6 pb-24 md:pb-8" data-purpose="dashboard-workspace">
            @yield('content')
            {{ $slot ?? '' }}
        </main>

        <!-- BEGIN: System Footer -->
        <footer class="h-12 sm:h-14 bg-white border-t border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-center sm:justify-between text-xs text-slate-500 flex-shrink-0" data-purpose="dashboard-footer">
            <p class="text-center sm:text-left text-[11px] sm:text-xs">
                © {{ date('Y') }} <strong class="text-slate-700 font-semibold">Perpustakaan Digital SMKN 1 Ketapang</strong> · Sistem Informasi Terpadu.
            </p>
            <div class="hidden sm:flex items-center gap-4 text-slate-400 text-[11px]">
                <span>Kalimantan Barat</span>
                <span>•</span>
                <span class="font-mono">v2.4.0</span>
            </div>
        </footer>
        <!-- END: System Footer -->
    </div>
    <!-- END: Main Dashboard Content Area -->

    @auth
    <!-- BEGIN: Mobile Bottom Navigation Bar (Thumb Friendly & Fast) -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200 px-2 py-1 shadow-md pb-safe" aria-label="Navigasi Mobile">
        <div class="grid grid-cols-5 items-center text-center">
            <!-- 1. Dashboard -->
            <a href="{{ route('dashboard') }}" 
               class="flex flex-col items-center justify-center py-1 transition group {{ request()->routeIs('dashboard') ? 'text-brand-600 font-bold' : 'text-slate-400 hover:text-slate-600' }}">
                <div class="p-1 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-600' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                </div>
                <span class="text-[10px] tracking-tight mt-0.5">Beranda</span>
            </a>

            <!-- 2. Koleksi Buku -->
            <a href="{{ route('books.index') }}" 
               class="flex flex-col items-center justify-center py-1 transition group {{ request()->routeIs('books.*') ? 'text-brand-600 font-bold' : 'text-slate-400 hover:text-slate-600' }}">
                <div class="p-1 rounded-xl transition {{ request()->routeIs('books.*') ? 'bg-brand-50 text-brand-600' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <span class="text-[10px] tracking-tight mt-0.5">Buku</span>
            </a>

            <!-- 3. Peminjaman -->
            <a href="{{ route('loans.index') }}" 
               class="flex flex-col items-center justify-center py-1 transition group {{ request()->routeIs('loans.*') ? 'text-brand-600 font-bold' : 'text-slate-400 hover:text-slate-600' }}">
                <div class="p-1 rounded-xl transition {{ request()->routeIs('loans.*') ? 'bg-brand-50 text-brand-600' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                </div>
                <span class="text-[10px] tracking-tight mt-0.5">Pinjam</span>
            </a>

            <!-- 4. Kunjungan -->
            <a href="{{ route('visits.index') }}" 
               class="flex flex-col items-center justify-center py-1 transition group {{ request()->routeIs('visits.*') ? 'text-brand-600 font-bold' : 'text-slate-400 hover:text-slate-600' }}">
                <div class="p-1 rounded-xl transition {{ request()->routeIs('visits.*') ? 'bg-brand-50 text-brand-600' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </div>
                <span class="text-[10px] tracking-tight mt-0.5">Kunjungan</span>
            </a>

            <!-- 5. Menu Drawer Trigger -->
            <button type="button" 
                    @click="sidebarOpen = true"
                    class="flex flex-col items-center justify-center py-1 transition text-slate-400 hover:text-slate-700">
                <div class="p-1 rounded-xl transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </div>
                <span class="text-[10px] tracking-tight mt-0.5">Menu</span>
            </button>
        </div>
    </nav>
    <!-- END: Mobile Bottom Navigation Bar -->
    @endauth

</body>
</html>
