@props([
    'book' => null,
    'categories',
    'action',
    'method' => 'POST',
    'submitLabel' => 'Simpan Buku',
])

<form action="{{ $action }}" method="POST" enctype="multipart/form-data"
      class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs space-y-5 max-w-2xl">
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <!-- Nomor Panggil & Kategori -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="call_number" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                Nomor Panggil
            </label>
            <input type="text" name="call_number" id="call_number" 
                   value="{{ old('call_number', $book->call_number ?? '') }}"
                   placeholder="Contoh: 004.6 AND k"
                   class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition
                          @error('call_number') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror">
            @error('call_number')
                <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category_id" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                Kategori <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
                <select name="category_id" id="category_id"
                        class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm appearance-none focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition
                               @error('category_id') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}"
                            @selected(old('category_id', $book->category_id ?? '') == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </div>
            @error('category_id')
                <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Judul Buku -->
    <div>
        <label for="title" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
            Judul Buku <span class="text-rose-500">*</span>
        </label>
        <input type="text" name="title" id="title" 
               value="{{ old('title', $book->title ?? '') }}"
               placeholder="Masukkan judul lengkap buku"
               class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition
                      @error('title') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror">
        @error('title')
            <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
        @enderror
    </div>

    <!-- Penulis -->
    <div>
        <label for="author" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
            Nama Penulis / Pengarang <span class="text-rose-500">*</span>
        </label>
        <input type="text" name="author" id="author" 
               value="{{ old('author', $book->author ?? '') }}"
               placeholder="Nama penulis buku"
               class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition
                      @error('author') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror">
        @error('author')
            <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
        @enderror
    </div>

    <!-- Tahun & ISBN -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="year_published" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                Tahun Terbit
            </label>
            <input type="number" name="year_published" id="year_published"
                   value="{{ old('year_published', $book->year_published ?? '') }}"
                   placeholder="Contoh: 2024"
                   class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition
                          @error('year_published') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror">
            @error('year_published')
                <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="isbn" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                Nomor ISBN
            </label>
            <input type="text" name="isbn" id="isbn" 
                   value="{{ old('isbn', $book->isbn ?? '') }}"
                   placeholder="Contoh: 978-602-000-000-0"
                   class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition
                          @error('isbn') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror">
            @error('isbn')
                <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Deskripsi -->
    <div>
        <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
            Deskripsi / Sinopsis Buku
        </label>
        <textarea name="description" id="description" rows="3"
                  placeholder="Tuliskan sinopsis singkat mengenai buku ini..."
                  class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/70 border text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400/30 focus:border-slate-600 transition
                         @error('description') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror">{{ old('description', $book->description ?? '') }}</textarea>
        @error('description')
            <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
        @enderror
    </div>

    <!-- Cover Image -->
    <div>
        <label for="cover_image" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
            Gambar Sampul (Cover)
        </label>

        @if (!empty($book?->cover_image))
            <div class="mb-3 p-3 rounded-2xl bg-slate-50 border border-slate-100 flex items-center gap-3">
                <img src="{{ $book->cover_image_url }}" alt="Cover saat ini"
                     class="h-16 w-12 rounded-xl object-cover border border-slate-200">
                <p class="text-xs text-slate-500">Cover saat ini telah terpasang. Unggah file baru untuk menggantinya.</p>
            </div>
        @endif

        <div class="p-4 rounded-2xl bg-slate-50/70 border border-dashed border-slate-300 hover:border-slate-400 transition">
            <input type="file" name="cover_image" id="cover_image" accept="image/png,image/jpeg,image/jpg,image/webp"
                   class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 transition">
            <p class="text-[11px] text-slate-400 mt-1.5">Format yang didukung: JPG, PNG, atau WEBP. Maksimal ukuran 2MB.</p>
        </div>

        @error('cover_image')
            <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
        @enderror

        <!-- Preview Image -->
        <div id="preview_container" class="hidden mt-3 p-3 rounded-2xl bg-slate-50 border border-slate-200/80 inline-flex items-center gap-3">
            <img id="cover_image_preview" src="" alt="Pratinjau" class="h-20 w-16 rounded-xl object-cover border border-slate-200 shadow-2xs">
            <span class="text-xs text-slate-600 font-medium">Pratinjau cover baru</span>
        </div>
    </div>

    <!-- Form Actions -->
    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
        <a href="{{ route('books.index') }}" 
           class="px-5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm transition">
            Batal
        </a>
        <button type="submit" 
                class="px-6 py-2.5 rounded-2xl bg-sky-600 hover:bg-sky-500 active:scale-[0.99] text-white font-semibold text-sm shadow-md shadow-sky-600/20 transition">
            {{ $submitLabel }}
        </button>
    </div>
</form>

<script>
    (function () {
        const input = document.getElementById('cover_image');
        const preview = document.getElementById('cover_image_preview');
        const container = document.getElementById('preview_container');

        if (!input || !preview || !container) return;

        input.addEventListener('change', function () {
            const file = this.files && this.files[0];

            if (!file) {
                container.classList.add('hidden');
                preview.src = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                container.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });
    })();
</script>
