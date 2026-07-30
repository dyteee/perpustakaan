<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>@yield('title', 'Admin Dashboard') | Perpustakaan Anak</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    
    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
                primary: "#002045",
                secondary: "#775a19",
                mint: "#E0F2F1",
                "soft-yellow": "#FFFDE7",
                "sky-blue": "#E3F2FD",
                "candy-pink": "#FCE4EC",
                surface: "#f9f9ff"
            },
            fontFamily: {
                kids: ["Quicksand", "sans-serif"]
            }
          }
        }
      }
    </script>
    <style>
        body { font-family: 'Quicksand', sans-serif; background-color: #f9f9ff; }
        .soft-shadow { box-shadow: 0 10px 30px -10px rgba(0, 32, 69, 0.1); }
        .material-symbols-outlined { font-variation-settings: 'FILL' 1; }
    </style>
</head>
<body class="flex h-screen bg-sky-blue/30 overflow-hidden font-kids">
    <!-- Sidebar -->
    <aside class="w-64 bg-white/80 backdrop-blur-md border-r border-white/50 flex flex-col soft-shadow z-20">
        <div class="h-20 flex items-center px-6 border-b border-gray-100 gap-3 group cursor-pointer">
            
            <span class="font-bold text-xl text-primary">Admin Perpustakaan Anak</span>
        </div>
        
        <nav class="flex-1 overflow-y-auto py-6 px-4 space-y-2">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-full text-primary hover:bg-sky-blue/50 transition-colors {{ request()->routeIs('dashboard') ? 'bg-sky-blue font-bold' : '' }}">
                
                Dashboard
            </a>
            
            <p class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 uppercase tracking-wider">Perpustakaan</p>
            
            <a href="{{ route('books.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-full text-primary hover:bg-sky-blue/50 transition-colors {{ request()->routeIs('books.*') ? 'bg-sky-blue font-bold' : '' }}">
                
                Koleksi Buku
            </a>
            
            <a href="{{ route('categories.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-full text-primary hover:bg-sky-blue/50 transition-colors {{ request()->routeIs('categories.*') ? 'bg-sky-blue font-bold' : '' }}">
                
                Kategori
            </a>
            
            <p class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 uppercase tracking-wider">Sirkulasi</p>
            
            <a href="{{ route('loans.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-full text-primary hover:bg-sky-blue/50 transition-colors {{ request()->routeIs('loans.*') ? 'bg-sky-blue font-bold' : '' }}">
                
                Peminjaman
            </a>
            
            <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-full text-primary hover:bg-sky-blue/50 transition-colors {{ request()->routeIs('reports.*') ? 'bg-sky-blue font-bold' : '' }}">
                
                Laporan
            </a>

            <p class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 uppercase tracking-wider">Pengaturan</p>
            
            <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-full text-primary hover:bg-sky-blue/50 transition-colors {{ request()->routeIs('users.*') ? 'bg-sky-blue font-bold' : '' }}">
                
                Kelola Anggota
            </a>
        </nav>
        
        <div class="p-4 border-t border-gray-100">
            <div class="bg-primary/5 rounded-2xl p-4 flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center font-bold">
                    {{ substr(Auth::user()->name ?? 'A', 0, 1) }}
                </div>
                <div class="flex-1 overflow-hidden">
                    <p class="font-bold text-sm text-primary truncate">{{ Auth::user()->name ?? 'Admin' }}</p>
                    <p class="text-xs text-gray-500 capitalize">{{ Auth::user()->role ?? 'Admin' }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-gray-400 hover:text-red-500 transition-colors" title="Logout">
                        <span class="material-symbols-outlined">logout</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col overflow-hidden relative">
        <!-- Top Decor -->
        <div class="absolute top-0 right-0 w-64 h-64 bg-candy-pink/40 rounded-full blur-3xl -z-10 -translate-y-1/2 translate-x-1/3"></div>
        <div class="absolute bottom-0 left-1/2 w-64 h-64 bg-soft-yellow/40 rounded-full blur-3xl -z-10 translate-y-1/3 -translate-x-1/2"></div>
        
        <!-- Header -->
        <header class="h-20 flex items-center justify-between px-8 z-10">
            <h2 class="text-2xl font-bold text-primary">@yield('title')</h2>
            
            <div class="flex items-center gap-4">
                <button class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-primary soft-shadow hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-xl">notifications</span>
                </button>
            </div>
        </header>

        <!-- Content Scrollable Area -->
        <div class="flex-1 overflow-y-auto p-8 pt-0 z-10">
            @if(session('success'))
            <div class="bg-mint/80 border border-green-200 text-green-800 px-4 py-3 rounded-xl mb-6 shadow-sm flex items-center gap-3">
                <span class="material-symbols-outlined">check_circle</span>
                {{ session('success') }}
            </div>
            @endif
            
            @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl mb-6 shadow-sm flex items-center gap-3">
                <span class="material-symbols-outlined">error</span>
                {{ session('error') }}
            </div>
            @endif

            @yield('content')
        </div>
    </main>
</body>
</html>
