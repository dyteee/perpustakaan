@extends('layouts.app')

@section('title', 'Register')

@section('content')
<div class="w-full max-w-lg">
    <div class="bg-white shadow-xl rounded-2xl px-8 pt-6 pb-8 mb-4">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-8">Daftar Akun Baru</h2>
        
        <form method="POST" action="/register">
            @csrf
            
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="username">
                    Username
                </label>
                <input class="shadow appearance-none border rounded w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 @error('username') border-red-500 @enderror" 
                       id="username" 
                       type="text" 
                       name="username" 
                       value="{{ old('username') }}"
                       placeholder="Pilih Username" 
                       required autofocus>
                @error('username')
                    <p class="text-red-500 text-xs italic mt-2">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="role">
                    Role (Peran)
                </label>
                <select class="shadow appearance-none border rounded w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 @error('role') border-red-500 @enderror" 
                        id="role" 
                        name="role" 
                        required>
                    <option value="" disabled selected>Pilih Role</option>
                    <option value="siswa" {{ old('role') == 'siswa' ? 'selected' : '' }}>Siswa</option>
                    <option value="guru" {{ old('role') == 'guru' ? 'selected' : '' }}>Guru / Staff</option>
                </select>
                @error('role')
                    <p class="text-red-500 text-xs italic mt-2">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4 flex space-x-4">
                <div class="w-1/2">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="jurusan">
                        Jurusan
                    </label>
                    <input class="shadow appearance-none border rounded w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 @error('jurusan') border-red-500 @enderror" 
                           id="jurusan" 
                           type="text" 
                           name="jurusan" 
                           value="{{ old('jurusan') }}"
                           placeholder="Contoh: TKJ, RPL">
                </div>
                <div class="w-1/2">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="kelas">
                        Kelas
                    </label>
                    <input class="shadow appearance-none border rounded w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 @error('kelas') border-red-500 @enderror" 
                           id="kelas" 
                           type="text" 
                           name="kelas" 
                           value="{{ old('kelas') }}"
                           placeholder="Contoh: XI, XII">
                </div>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
                    Password
                </label>
                <input class="shadow appearance-none border rounded w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 @error('password') border-red-500 @enderror" 
                       id="password" 
                       type="password" 
                       name="password" 
                       placeholder="********" 
                       required>
                @error('password')
                    <p class="text-red-500 text-xs italic mt-2">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="password_confirmation">
                    Konfirmasi Password
                </label>
                <input class="shadow appearance-none border rounded w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500" 
                       id="password_confirmation" 
                       type="password" 
                       name="password_confirmation" 
                       placeholder="********" 
                       required>
            </div>
            
            <div class="flex items-center justify-between mt-8">
                <button class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded focus:outline-none focus:shadow-outline transition duration-150 ease-in-out" type="submit">
                    Daftar
                </button>
            </div>
        </form>
        
        <p class="text-center text-gray-600 text-sm mt-6">
            Sudah punya akun? 
            <a class="font-bold text-blue-500 hover:text-blue-800" href="/login">
                Login di sini
            </a>
        </p>
    </div>
</div>
@endsection
