@extends('layouts.app')

@section('title', 'Kelola Akun Pengguna')
@section('header-title', 'Kelola Akun Pengguna (Admin & Owner)')

@section('breadcrumbs')
    <span class="text-gray-700">/</span>
    <span class="text-gray-700">Kelola Pengguna</span>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Banner Hak Akses -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="max-w-3xl">
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#741C25] text-white uppercase tracking-wider">
                    Kontrol Akses
                </span>
                <span class="text-xs text-gray-700">&bull;</span>
                <span class="text-xs text-gray-700">Pembagian Hak Akses Admin Keuangan &amp; Owner</span>
            </div>
            <h2 class="text-base font-bold text-gray-900">Manajemen Akun Pengguna</h2>
            <p class="text-xs text-gray-700 mt-0.5 leading-relaxed">
                <strong>Admin Keuangan</strong> dapat mengelola akun pengguna serta menambah, mengubah, atau menghapus Data Iklan.
                <strong>Owner</strong> memiliki akses lihat seluruh analitik, rekomendasi, laporan, profil, dan data iklan (hanya lihat).
            </p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <div class="px-4 py-2 rounded-xl bg-[#FFF1ED] border border-red-200 text-center">
                <div class="text-[10px] font-bold text-[#741C25] uppercase">Total Akun</div>
                <div class="text-lg font-black text-[#741C25]">{{ $users->count() }}</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Form Tambah Pengguna (Span 4) -->
        <div class="lg:col-span-4 bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
            <div class="flex items-center gap-2.5 pb-3 border-b border-gray-100 mb-4">
                <div class="w-8 h-8 rounded-xl bg-[#741C25]/10 text-[#741C25] flex items-center justify-center text-sm">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 leading-tight">Tambah Akun Baru</h3>
                    <p class="text-[11px] text-gray-700">Daftarkan Admin Keuangan atau Owner</p>
                </div>
            </div>

            <form method="POST" action="{{ route('users.store') }}" autocomplete="off" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name') }}" required autocomplete="off" placeholder="Contoh: Ibu Maria"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:bg-white focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25] transition-colors">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required readonly onfocus="this.removeAttribute('readonly')" autocomplete="off" placeholder="nama@pastanafisa.id"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:bg-white focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25] transition-colors">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Role / Hak Akses</label>
                    <select name="role" required class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-semibold focus:bg-white focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25] transition-colors">
                        <option value="Owner" {{ old('role') === 'Owner' ? 'selected' : '' }}>Owner (Lihat Analitik, Laporan &amp; Data Iklan)</option>
                        <option value="Admin" {{ old('role') === 'Admin' ? 'selected' : '' }}>Admin Keuangan (Akses Penuh)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Kata Sandi</label>
                    <input type="password" name="password" required minlength="6" readonly onfocus="this.removeAttribute('readonly')" autocomplete="new-password" placeholder="Minimal 6 karakter"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:bg-white focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25] transition-colors">
                </div>
                <button type="submit" class="w-full py-2.5 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-xs transition-colors cursor-pointer flex items-center justify-center gap-2 mt-1">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Tambah Akun</span>
                </button>
            </form>
        </div>

        <!-- Tabel Daftar Akun (Span 8) -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-gray-900">Daftar Akun Terdaftar</h3>
                    <p class="text-xs text-gray-700">Kelola informasi profil, role akses, atau hapus akun pengguna</p>
                </div>
                <span class="text-[11px] text-gray-700 font-medium">{{ $users->count() }} pengguna</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#FFF9F9] border-b border-[#F2E4E4] text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            <th class="py-3.5 px-5">Pengguna</th>
                            <th class="py-3.5 px-4">Role / Hak Akses</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($users as $u)
                            @php
                                $initial = strtoupper(substr($u->name ?? 'U', 0, 1));
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition-colors">
                                <td class="py-3.5 px-5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-xs shrink-0 {{ $u->isAdmin() ? 'bg-[#741C25] text-white' : 'bg-blue-100 text-blue-700' }}">
                                            {{ $initial }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900 text-xs">{{ $u->name }}</div>
                                            <div class="text-[11px] text-gray-700">{{ $u->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold whitespace-nowrap {{ $u->isAdmin() ? 'bg-[#FFF1ED] text-[#741C25] border border-red-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                                        <i class="fa-solid {{ $u->isAdmin() ? 'fa-user-shield' : 'fa-user-tie' }} text-[10px]"></i>
                                        {{ $u->roleLabel() }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($u->id === auth()->id())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Sedang Login
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-600 whitespace-nowrap">
                                            Aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button type="button"
                                                onclick="openEditUserModal({{ $u->id }}, @js($u->name), @js($u->email), @js($u->isAdmin() ? 'Admin' : 'Owner'))"
                                                class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-lg text-[11px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                                            <span>Edit</span>
                                        </button>

                                        @if($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ $u->name }}?')" class="inline m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-[11px] font-bold transition-colors cursor-pointer" title="Hapus Akun">
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT AKUN PENGGUNA -->
<div id="editUserModal" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#F2E4E4]">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Edit Akun Pengguna</h3>
                <p class="text-xs text-gray-700">Perbarui nama, email, role, atau kata sandi</p>
            </div>
            <button type="button" onclick="closeEditUserModal()" class="text-gray-700 hover:text-gray-700 text-lg cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="editUserForm" method="POST" action="" autocomplete="off" class="space-y-3.5">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Nama Lengkap</label>
                <input type="text" id="editUserName" name="name" required
                       class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-1 focus:ring-[#741C25]">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Alamat Email</label>
                <input type="email" id="editUserEmail" name="email" required
                       class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-1 focus:ring-[#741C25]">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Role / Hak Akses</label>
                <select id="editUserRole" name="role" required
                        class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold focus:bg-white focus:ring-1 focus:ring-[#741C25]">
                    <option value="Admin">Admin Keuangan (Akses Penuh)</option>
                    <option value="Owner">Owner (Lihat Analitik, Laporan &amp; Data Iklan)</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Kata Sandi Baru <span class="text-gray-700 font-normal lowercase">(opsional)</span></label>
                <input type="password" name="password" minlength="6" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengubah sandi"
                       class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-1 focus:ring-[#741C25]">
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="closeEditUserModal()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openEditUserModal(id, name, email, role) {
        document.getElementById('editUserForm').action = "{{ url('/users') }}/" + id;
        document.getElementById('editUserName').value = name;
        document.getElementById('editUserEmail').value = email;
        document.getElementById('editUserRole').value = role;
        document.getElementById('editUserModal').classList.remove('hidden');
    }

    function closeEditUserModal() {
        document.getElementById('editUserModal').classList.add('hidden');
    }
</script>
@endpush
