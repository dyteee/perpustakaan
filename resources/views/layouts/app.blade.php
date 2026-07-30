<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perpustakaan - @yield('title', 'Beranda')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 min-h-screen flex flex-col font-sans text-gray-900">

    <nav class="bg-blue-600 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center space-x-6">
                    <a href="/" class="text-2xl font-bold tracking-wider">Perpustakaan Kita</a>
                    @auth
                    <div class="hidden md:flex items-center space-x-4 text-sm">
                        <a href="{{ route('dashboard') }}" class="hover:text-blue-200 transition duration-150 ease-in-out {{ request()->routeIs('dashboard') ? 'text-white font-bold' : 'text-blue-100' }}">Dashboard</a>
                        <a href="{{ route('books.index') }}" class="hover:text-blue-200 transition duration-150 ease-in-out {{ request()->routeIs('books.*') ? 'text-white font-bold' : 'text-blue-100' }}">Buku</a>
                        <a href="{{ route('categories.index') }}" class="hover:text-blue-200 transition duration-150 ease-in-out {{ request()->routeIs('categories.*') ? 'text-white font-bold' : 'text-blue-100' }}">Kategori</a>
                        <a href="{{ route('loans.index') }}" class="hover:text-blue-200 transition duration-150 ease-in-out {{ request()->routeIs('loans.*') ? 'text-white font-bold' : 'text-blue-100' }}">Peminjaman</a>
                        <a href="{{ route('visits.index') }}" class="hover:text-blue-200 transition duration-150 ease-in-out {{ request()->routeIs('visits.*') ? 'text-white font-bold' : 'text-blue-100' }}">Kunjungan</a>
                        @if(Auth::user()->isAdmin())
                        <a href="{{ route('users.index') }}" class="hover:text-blue-200 transition duration-150 ease-in-out {{ request()->routeIs('users.*') ? 'text-white font-bold' : 'text-blue-100' }}">Users</a>
                        <a href="{{ route('reports.index') }}" class="hover:text-blue-200 transition duration-150 ease-in-out {{ request()->routeIs('reports.*') ? 'text-white font-bold' : 'text-blue-100' }}">Laporan</a>
                        @endif
                    </div>
                    @endauth
                </div>
                <div class="flex items-center space-x-4">
                    @auth
                        <span class="text-sm font-medium hidden sm:inline">Halo, {{ Auth::user()->username }}</span>
                        <form method="POST" action="/logout">
                            @csrf
                            <button type="submit" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out">Logout</button>
                        </form>
                    @else
                        <a href="/login" class="hover:text-blue-200 transition duration-150 ease-in-out">Login</a>
                        <a href="/register" class="bg-white text-blue-600 hover:bg-gray-100 px-4 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out">Register</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow flex items-center justify-center p-6">
        @yield('content')
    </main>

    <footer class="bg-gray-800 text-white text-center py-4">
        <p>&copy; {{ date('Y') }} Perpustakaan. All rights reserved.</p>
    </footer>

</body>
</html>
