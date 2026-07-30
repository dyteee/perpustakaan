@extends('layouts.admin')

@section('title', 'Edit Buku')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-[32px] p-8 soft-shadow relative overflow-hidden">
        <!-- Decor -->
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-soft-yellow/80 rounded-full blur-2xl"></div>

        <div class="relative z-10">
            <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-3xl font-bold font-kids text-primary mb-2">Edit Buku</h2>
                    <p class="text-gray-500 font-medium">Perbarui informasi buku "{{ $book->title }}".</p>
                </div>
                <a href="{{ route('books.index') }}" class="text-secondary font-bold hover:underline flex items-center gap-1">
                    <span class="material-symbols-outlined">arrow_back</span>
                    Kembali
                </a>
            </div>

            @if ($errors->any())
                <div class="mb-6 bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-2xl">
                    <ul class="list-disc list-inside font-medium">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-book-form
                :book="$book"
                :categories="$categories"
                :action="route('books.update', $book)"
                method="PUT"
                submit-label="Simpan Perubahan"
            />
        </div>
    </div>
</div>
@endsection
