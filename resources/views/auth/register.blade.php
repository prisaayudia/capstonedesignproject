@extends('layouts.auth')

@section('title', 'Daftar Akun Baru')

@section('content')
<div class="bg-white rounded-2xl shadow-xl border border-[#F2E4E4] overflow-hidden">
    <!-- Header banner -->
    <div class="bg-[#741C25] p-6 text-center text-white relative">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-white/10 border border-white/20 mb-2 shadow-inner">
            <i class="fa-solid fa-user-plus text-xl text-amber-300"></i>
        </div>
        <h2 class="text-xl font-bold tracking-tight">Daftar Akun Pengguna</h2>
        <p class="text-xs text-red-200 mt-0.5">Pasta Nafisa Ads Analytics</p>
    </div>

    <div class="p-6 sm:p-8">
        @if ($errors->any())
            <div class="mb-4 p-3 bg-red-50 text-red-800 text-xs rounded-xl border border-red-200">
                @foreach ($errors->all() as $error)
                    <p class="flex items-center gap-2"><i class="fa-solid fa-circle-exclamation text-red-600"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <!-- Name -->
            <div>
                <label for="name" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                    Nama Lengkap
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-regular fa-user text-sm"></i>
                    </div>
                    <input type="text" 
                           id="name" 
                           name="name" 
                           value="{{ old('name') }}" 
                           required 
                           placeholder="Contoh: Budi Santoso"
                           class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#741C25] focus:bg-white transition-all">
                </div>
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                    Alamat Email
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-regular fa-envelope text-sm"></i>
                    </div>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           value="{{ old('email') }}" 
                           required 
                           placeholder="nama@pastanafisa.id"
                           class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#741C25] focus:bg-white transition-all">
                </div>
            </div>

            <!-- Role -->
            <div>
                <label for="role" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                    Jabatan / Peran
                </label>
                <input type="text" 
                       id="role" 
                       name="role" 
                       value="{{ old('role', 'Digital Marketing Specialist') }}" 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#741C25] focus:bg-white transition-all">
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                    Kata Sandi
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-lock text-sm"></i>
                    </div>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required 
                           placeholder="Minimal 6 karakter"
                           class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#741C25] focus:bg-white transition-all">
                </div>
            </div>

            <!-- Confirm Password -->
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                    Konfirmasi Kata Sandi
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-shield text-sm"></i>
                    </div>
                    <input type="password" 
                           id="password_confirmation" 
                           name="password_confirmation" 
                           required 
                           placeholder="Ulangi kata sandi"
                           class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#741C25] focus:bg-white transition-all">
                </div>
            </div>

            <!-- Submit -->
            <button type="submit" 
                    class="w-full py-3 px-4 bg-[#741C25] hover:bg-[#58141B] text-white text-sm font-bold rounded-xl shadow-md transition-colors flex items-center justify-center gap-2 mt-4">
                <span>Daftarkan Akun</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </button>
        </form>

        <div class="mt-6 text-center text-xs text-gray-500">
            Sudah memiliki akun? 
            <a href="{{ route('login') }}" class="font-bold text-[#741C25] hover:underline">
                Masuk di Sini
            </a>
        </div>
    </div>
</div>
@endsection

