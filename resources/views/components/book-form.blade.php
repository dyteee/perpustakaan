{{--
    Komponen Blade: Formulir Tambah/Edit Buku
    Dipakai bersama oleh books/create.blade.php dan books/edit.blade.php.
--}}
@props([
    'book' => null,
    'categories',
    'action',
    'method' => 'POST',
    'submitLabel' => 'Submit',
])

<form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="space-y-6 w-full">
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
            <label for="call_number" class="block text-primary font-bold mb-2">Nomor Panggil</label>
            <input type="text" name="call_number" id="call_number" value="{{ old('call_number', $book->call_number ?? '') }}"
                   class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">
            @error('call_number')
                <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
            @enderror
        </div>

        <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
            <label for="title" class="block text-primary font-bold mb-2">Judul Buku</label>
            <input type="text" name="title" id="title" value="{{ old('title', $book->title ?? '') }}"
                   class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">
            @error('title')
                <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
            @enderror
        </div>

        <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
            <label for="author" class="block text-primary font-bold mb-2">Penulis</label>
            <input type="text" name="author" id="author" value="{{ old('author', $book->author ?? '') }}"
                   class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">
            @error('author')
                <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
            @enderror
        </div>

        <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
            <label for="year_published" class="block text-primary font-bold mb-2">Tahun Terbit</label>
            <input type="number" name="year_published" id="year_published"
                   value="{{ old('year_published', $book->year_published ?? '') }}"
                   class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">
            @error('year_published')
                <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
            @enderror
        </div>

        <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
            <label for="isbn" class="block text-primary font-bold mb-2">ISBN</label>
            <input type="text" name="isbn" id="isbn" value="{{ old('isbn', $book->isbn ?? '') }}"
                   class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">
            @error('isbn')
                <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
            @enderror
        </div>

        <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
            <label for="category_id" class="block text-primary font-bold mb-2">Kategori</label>
            <select name="category_id" id="category_id"
                    class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none cursor-pointer">
                <option value="">-- Pilih Kategori --</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}"
                        @selected(old('category_id', $book->category_id ?? '') == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
        <label for="description" class="block text-primary font-bold mb-2">Deskripsi</label>
        <textarea name="description" id="description" rows="3"
                  class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">{{ old('description', $book->description ?? '') }}</textarea>
        @error('description')
            <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
            <label for="cover_image" class="block text-primary font-bold mb-2">Cover Buku</label>
            @if (!empty($book?->cover_image))
                <div class="mt-2 mb-4">
                    <img src="{{ $book->cover_image_url }}" alt="Cover saat ini"
                         class="h-32 w-auto rounded-xl border border-gray-200 object-cover shadow-sm">
                    <p class="text-xs text-gray-500 mt-2 font-medium">Gambar saat ini. Unggah file baru untuk menggantinya.</p>
                </div>
            @endif
            <input type="file" name="cover_image" id="cover_image" accept="image/png,image/jpeg,image/jpg,image/webp"
                   class="w-full border-none rounded-xl px-4 py-3 bg-white shadow-sm outline-none file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-bold file:bg-sky-blue file:text-primary hover:file:bg-blue-100 transition-colors">
            <p class="text-xs text-gray-500 mt-2 font-medium">Format: JPG, PNG, WEBP. Maks 2MB.</p>
            @error('cover_image')
                <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
            @enderror
            <img id="cover_image_preview" src="" alt="Preview" class="hidden mt-4 h-32 w-auto rounded-xl border border-gray-200 object-cover shadow-sm">
        </div>

        <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100 flex flex-col justify-between">
            <div>
                <label for="pdf_file" class="block text-primary font-bold mb-2">File E-Book (PDF)</label>
                @if (!empty($book?->pdf_file))
                    <div class="mt-2 mb-4">
                        <a href="{{ $book->pdf_file_url }}" target="_blank" class="text-red-500 hover:text-red-700 hover:underline flex items-center gap-2 font-bold bg-red-50 p-3 rounded-xl border border-red-100 w-fit">
                            <span class="material-symbols-outlined">picture_as_pdf</span> Lihat PDF saat ini
                        </a>
                        <p class="text-xs text-gray-500 mt-2 font-medium">Unggah file baru untuk mengganti PDF yang ada.</p>
                    </div>
                @endif
                <input type="file" name="pdf_file" id="pdf_file" accept="application/pdf"
                       class="w-full border-none rounded-xl px-4 py-3 bg-white shadow-sm outline-none file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-bold file:bg-candy-pink file:text-red-600 hover:file:bg-red-100 transition-colors">
                <p class="text-xs text-gray-500 mt-2 font-medium">Format: PDF. Maks 10MB.</p>
                @error('pdf_file')
                    <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
                @enderror
            </div>
            
            <div class="mt-6">
                <label for="stock" class="block text-primary font-bold mb-2">Stok (Jumlah Buku)</label>
                <input type="number" name="stock" id="stock" min="0" value="{{ old('stock', $book->stock ?? 0) }}"
                       class="w-full border-none rounded-xl px-4 py-3 focus:ring-4 focus:ring-sky-blue bg-white shadow-sm outline-none">
                @error('stock')
                    <p class="mt-2 text-sm text-red-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end pt-6 border-t border-gray-100 mt-8">
        <button type="submit" class="bg-primary text-white px-8 py-3 rounded-full font-bold shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all flex items-center gap-2">
            <span class="material-symbols-outlined">save</span>
            {{ $submitLabel }}
        </button>
    </div>
</form>

<script>
    (function () {
        const input = document.getElementById('cover_image');
        const preview = document.getElementById('cover_image_preview');

        if (!input || !preview) return;

        input.addEventListener('change', function () {
            const file = this.files && this.files[0];

            if (!file) {
                preview.classList.add('hidden');
                preview.src = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });
    })();
</script>
