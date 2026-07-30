{{-- Komponen Header: ditampilkan di setiap halaman lewat layout utama --}}
<header class="bg-blue-700 text-white shadow">
    <div class="max-w-5xl mx-auto px-4 py-4 flex items-center justify-between">
        <a href="{{ route('books.index') }}" class="text-xl font-bold tracking-wide">
            📚 Perpustakaan App
        </a>
        <nav>
            <a href="{{ route('books.index') }}" class="hover:underline">Daftar Buku</a>
        </nav>
    </div>
</header>
