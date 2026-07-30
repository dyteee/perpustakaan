@extends('layouts.app')

@section('title', 'Kunjungan')

@section('content')
<div class="w-full max-w-6xl mx-auto">
    <div class="bg-white shadow-xl rounded-2xl p-8 mb-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Kunjungan Perpustakaan</h2>
            @if(!$todayCheckedIn)
            <form method="POST" action="{{ route('visits.store') }}">
                @csrf
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition duration-200">
                    ✓ Check-in Hari Ini
                </button>
            </form>
            @else
            <span class="bg-green-100 text-green-800 font-medium py-2 px-4 rounded text-sm">
                ✓ Sudah Check-in Hari Ini
            </span>
            @endif
        </div>

        @if (session('success'))
            <div class="bg-green-100 text-green-800 border border-green-200 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-100 text-red-800 border border-red-200 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        {{-- Filter Tanggal --}}
        @if(Auth::user()->isAdmin())
        <div class="mb-4">
            <form method="GET" action="{{ route('visits.index') }}" class="flex gap-2">
                <input type="date" name="date" value="{{ request('date', date('Y-m-d')) }}"
                       class="border-gray-300 rounded focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm">
                <button type="submit" class="bg-gray-800 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded text-sm transition duration-200">
                    Filter
                </button>
                @if(request('date'))
                <a href="{{ route('visits.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2 px-4 rounded text-sm transition duration-200">
                    Reset
                </a>
                @endif
            </form>
        </div>
        @endif

        <div class="overflow-x-auto bg-white rounded border border-gray-200">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b bg-gray-50">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        @if(Auth::user()->isAdmin())
                        <th class="px-4 py-3">Pengunjung</th>
                        <th class="px-4 py-3">Role</th>
                        @endif
                        <th class="px-4 py-3">Tanggal Kunjungan</th>
                        <th class="px-4 py-3">Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($visits as $visit)
                    <tr class="border-b last:border-0 hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $loop->iteration + ($visits->currentPage() - 1) * $visits->perPage() }}</td>
                        @if(Auth::user()->isAdmin())
                        <td class="px-4 py-3 font-medium">{{ $visit->user->username ?? '-' }}</td>
                        <td class="px-4 py-3">
                            @if($visit->user->role === 'admin')
                                <span class="px-2 py-1 text-xs font-medium rounded bg-purple-100 text-purple-800">Admin</span>
                            @elseif($visit->user->role === 'guru')
                                <span class="px-2 py-1 text-xs font-medium rounded bg-blue-100 text-blue-800">Guru</span>
                            @else
                                <span class="px-2 py-1 text-xs font-medium rounded bg-gray-100 text-gray-800">Siswa</span>
                            @endif
                        </td>
                        @endif
                        <td class="px-4 py-3">{{ $visit->visit_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $visit->created_at?->format('H:i') ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ Auth::user()->isAdmin() ? 5 : 3 }}" class="px-4 py-6 text-center text-gray-500">Belum ada data kunjungan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $visits->links() }}
        </div>
    </div>
</div>
@endsection
