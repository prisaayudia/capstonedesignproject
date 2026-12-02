@extends('layouts.app')

@section('title', 'Pengaturan & Profil')
@section('header-title', 'Pengaturan Akun & Status Sistem')

@section('breadcrumbs')
    <span class="text-gray-400">/</span>
    <span class="text-gray-700">Pengaturan</span>
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- System Status & ML Engine Connectivity Card -->
    <div class="bg-white rounded-2xl p-6 border border-[#F2E4E4] shadow-xs">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#741C25]/10 text-[#741C25] flex items-center justify-center font-bold text-lg">
                    <i class="fa-solid fa-server"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900 tracking-tight">Status Layanan & Konektivitas Sistem</h3>
                    <p class="text-xs text-gray-500">Informasi lingkungan runtime aplikasi Pasta Nafisa Ads Analytics</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $isFastApiOnline ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                {{ $isFastApiOnline ? 'FastAPI Service Online' : 'Python CLI Fallback Siap' }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs mb-4">
            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                <div class="text-[10px] text-gray-400 uppercase font-semibold">Backend Framework</div>
                <div class="font-bold text-gray-900 mt-0.5">Laravel 13 (PHP 8.4)</div>
                <div class="text-[10px] text-emerald-600 mt-1">&bull; Database Connection: {{ config('database.default') }}</div>
            </div>

            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                <div class="text-[10px] text-gray-400 uppercase font-semibold">Machine Learning Engine</div>
                <div class="font-bold text-gray-900 mt-0.5">Scikit-Learn 1.7 & Pandas</div>
                <div class="text-[10px] text-purple-700 mt-1">&bull; K-Means with StandardScaler</div>
            </div>

            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                <div class="text-[10px] text-gray-400 uppercase font-semibold">FastAPI Endpoint</div>
                <div class="font-bold text-gray-900 mt-0.5">{{ config('services.fastapi.url') }}</div>
                <div class="text-[10px] {{ $isFastApiOnline ? 'text-emerald-600' : 'text-blue-600' }} mt-1">
                    &bull; {{ $isFastApiOnline ? 'Endpoint Aktif Responding' : 'Gunakan: python ml_service/main.py' }}
                </div>
            </div>
        </div>

        <div class="p-3.5 bg-gray-50/70 rounded-xl border border-gray-200 text-xs text-gray-600">
            <div class="font-bold text-gray-800 mb-1 flex items-center gap-1.5">
                <i class="fa-solid fa-terminal text-[#741C25]"></i> Panduan Menjalankan Layanan FastAPI Lokal (MacBook):
            </div>
            <div class="font-mono text-[11px] bg-gray-900 text-gray-100 p-2.5 rounded-lg overflow-x-auto">
                ./ml_service/venv/bin/uvicorn main:app --app-dir ml_service --host 127.0.0.1 --port 8001
            </div>
            <p class="text-[10px] text-gray-500 mt-1.5">
                *Catatan: Sistem secara cerdas memiliki <em>dual-engine execution</em>. Jika server daemon FastAPI belum dinyalakan, modul Machine Learning akan langsung mengeksekusi script Scikit-learn via virtual environment secara otomatis tanpa downtime!
            </p>
        </div>
    </div>

    <!-- Update Profile Form -->
    <div class="bg-white rounded-2xl p-6 border border-[#F2E4E4] shadow-xs">
        <h3 class="text-base font-bold text-gray-900 tracking-tight mb-1">Informasi Profil Pengguna</h3>
        <p class="text-xs text-gray-500 mb-5">Perbarui nama tampilan dan jabatan Anda di sistem Pasta Nafisa</p>

        <form method="POST" action="{{ route('settings.profile') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-1 focus:ring-[#741C25]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Alamat Email</label>
                    <input type="email" value="{{ $user->email }}" disabled class="w-full px-3.5 py-2.5 bg-gray-100 border border-gray-200 rounded-xl text-xs text-gray-500 cursor-not-allowed">
                    <span class="text-[10px] text-gray-400">Email akun dikunci untuk integritas keamanan log.</span>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Peran / Jabatan Operasional</label>
                    <input type="text" name="role" value="{{ old('role', $user->role) }}" required class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-1 focus:ring-[#741C25]">
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="submit" class="px-5 py-2.5 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold transition-colors">
                    Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>

    <!-- Update Password Form -->
    <div class="bg-white rounded-2xl p-6 border border-[#F2E4E4] shadow-xs">
        <h3 class="text-base font-bold text-gray-900 tracking-tight mb-1">Ubah Kata Sandi</h3>
        <p class="text-xs text-gray-500 mb-5">Pastikan menggunakan kombinasi kata sandi yang aman dan tidak mudah ditebak</p>

        <form method="POST" action="{{ route('settings.password') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Kata Sandi Baru</label>
                    <input type="password" name="password" required placeholder="Minimal 6 karakter" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Konfirmasi Sandi Baru</label>
                    <input type="password" name="password_confirmation" required placeholder="Ulangi kata sandi baru" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="submit" class="px-5 py-2.5 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold transition-colors">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

