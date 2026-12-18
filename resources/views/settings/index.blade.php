@extends('layouts.app')

@section('title', 'Pengaturan & Profil')
@section('header-title', 'Pengaturan Akun & Status Sistem')

@section('breadcrumbs')
    <span class="text-gray-700">/</span>
    <span class="text-gray-700">Pengaturan</span>
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Update Profile Form -->
    <div class="bg-white rounded-2xl p-6 border border-[#F2E4E4] shadow-xs">
        <h3 class="text-base font-bold text-gray-900 tracking-tight mb-1">Informasi Profil Pengguna</h3>
        <p class="text-xs text-gray-700 mb-5">Perbarui nama tampilan dan jabatan Anda di sistem Pasta Nafisa</p>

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
                    <input type="email" value="{{ $user->email }}" disabled class="w-full px-3.5 py-2.5 bg-gray-100 border border-gray-200 rounded-xl text-xs text-gray-700 cursor-not-allowed">
                    <span class="text-[10px] text-gray-700">Email akun dikunci untuk integritas keamanan log.</span>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Role / Hak Akses</label>
                    <input type="text" value="{{ $user->roleLabel() }}" disabled class="w-full px-3.5 py-2.5 bg-gray-100 border border-gray-200 rounded-xl text-xs font-semibold text-gray-600 cursor-not-allowed">
                    <span class="text-[10px] text-gray-700">Role akun hanya dapat diubah oleh Admin Keuangan melalui menu Kelola Pengguna.</span>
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
        <p class="text-xs text-gray-700 mb-5">Pastikan menggunakan kombinasi kata sandi yang aman dan tidak mudah ditebak</p>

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

