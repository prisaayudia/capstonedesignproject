@extends('layouts.auth')

@section('title', 'Masuk ke Sistem')

@section('content')
<div class="bg-white rounded-2xl shadow-xl border border-[#F2E4E4] overflow-hidden">
    <!-- Header banner -->
    <div class="bg-[#741C25] p-6 text-center text-white relative">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-white p-1 border border-white/20 mb-3 shadow-inner overflow-hidden">
            <img src="{{ asset('images/logo-pasta-nafisa.jpg') }}" alt="Pasta Nafisa" class="w-full h-full object-contain">
        </div>
        <h2 class="text-xl font-bold tracking-tight">Pasta Nafisa</h2>
        <p class="text-xs text-red-200 mt-1">Multi-Channel Ads Analytics & Intelligence</p>
    </div>

    <div class="p-6 sm:p-8">
        <div class="mb-6">
            <h3 class="text-lg font-bold text-gray-900">Masuk ke Akun Anda</h3>
            <p class="text-xs text-gray-500 mt-1">Masukkan kredensial terdaftar untuk mengakses dashboard analitik.</p>
        </div>

        @if(session('info'))
            <div class="mb-4 p-3 bg-blue-50 text-blue-800 text-xs rounded-xl border border-blue-200 flex items-center gap-2">
                <i class="fa-solid fa-circle-info"></i>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-3 bg-red-50 text-red-800 text-xs rounded-xl border border-red-200">
                @foreach ($errors->all() as $error)
                    <p class="flex items-center gap-2"><i class="fa-solid fa-circle-exclamation text-red-600"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">
                    Alamat Email
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-regular fa-envelope text-sm"></i>
                    </div>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           value="{{ old('email', 'admin@pastanafisa.id') }}" 
                           required 
                           autocomplete="email" 
                           placeholder="nama@pastanafisa.id"
                           class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#741C25] focus:bg-white transition-all">
                </div>
            </div>

            <!-- Password -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">
                        Kata Sandi
                    </label>
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-lock text-sm"></i>
                    </div>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           value="password123"
                           required 
                           placeholder="••••••••"
                           class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#741C25] focus:bg-white transition-all">
                </div>
            </div>

            <!-- Remember me -->
            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded text-[#741C25] focus:ring-[#741C25] border-gray-300">
                    <span class="text-xs text-gray-600">Ingat saya di perangkat ini</span>
                </label>
            </div>

            <!-- Submit Button -->
            <button type="submit" 
                    class="w-full py-3 px-4 bg-[#741C25] hover:bg-[#58141B] text-white text-sm font-bold rounded-xl shadow-md transition-colors flex items-center justify-center gap-2">
                <span>Masuk ke Dashboard</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </button>
        </form>

        <!-- Demo Account Helper Box -->
        <div class="mt-6 p-3.5 bg-amber-50 rounded-xl border border-amber-200 text-xs text-amber-900">
            <div class="font-bold flex items-center gap-1.5 mb-1 text-amber-950">
                <i class="fa-solid fa-key text-amber-700"></i> Akun Demo Siap Pakai:
            </div>
            <div class="grid grid-cols-2 gap-1 text-[11px] text-amber-800">
                <div>Email: <span class="font-mono font-bold">admin@pastanafisa.id</span></div>
                <div>Password: <span class="font-mono font-bold">password123</span></div>
            </div>
        </div>

        <!-- Register Link -->
        <div class="mt-6 text-center text-xs text-gray-500">
            Belum memiliki akses? 
            <a href="{{ route('register') }}" class="font-bold text-[#741C25] hover:underline">
                Daftar Akun Baru
            </a>
        </div>
    </div>
</div>
@endsection

