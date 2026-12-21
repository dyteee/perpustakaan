@extends('layouts.app')

@section('title', 'Edit Buku: ' . $book->title)

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Data Buku</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Perbarui informasi bibliografi untuk buku ini</p>
        </div>
        <a href="{{ route('books.index') }}" 
           class="text-xs font-semibold text-slate-500 hover:text-indigo-600 transition">
            ← Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 text-xs sm:text-sm">
            <p class="font-bold mb-1">Periksa kembali isian formulir:</p>
            <ul class="list-disc list-inside space-y-0.5">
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
        submit-label="Perbarui Buku"
    />
</div>
@endsection
