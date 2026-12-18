<!DOCTYPE html>
<html lang="id" class="h-full bg-[#FFF6F6]">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Pasta Nafisa Ads Analytics</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS with CDN Configuration -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            maroon: '#741C25',
                            dark: '#56141B',
                            red: '#B4232F',
                            pink: '#FFF6F6',
                            border: '#F2E4E4',
                            surface: '#FFFFFF'
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Poppins', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        if (window.Chart) {
            Chart.defaults.color = '#374151';
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.5/dist/cdn.min.js"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #FFF6F6;
            color: #1F2937;
        }

        /* Custom scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #FDF2F2;
        }

        ::-webkit-scrollbar-thumb {
            background: #E5D0D0;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #C4A5A5;
        }

        /* Hide native number input spinners */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type="number"] {
            -moz-appearance: textfield;
        }

        input::placeholder,
        textarea::placeholder {
            color: #6B7280;
            opacity: 1;
        }
    </style>
    <script>
        window.parseFlexibleNum = function (val) {
            if (val === null || val === undefined || val === '') return 0;
            if (typeof val === 'number') return Number.isFinite(val) ? val : 0;
            let str = String(val).replace(/rp|idr|\s+/gi, '').trim();
            if (!str || !/^-?[0-9.,]+$/.test(str) || !/\d/.test(str)) return 0;
            const hasDot = str.includes('.');
            const hasComma = str.includes(',');
            if (hasDot && hasComma) {
                str = str.lastIndexOf(',') > str.lastIndexOf('.')
                    ? str.replace(/\./g, '').replace(',', '.')
                    : str.replace(/,/g, '');
            } else if (hasComma) {
                const parts = str.split(',');
                const intDigits = parts[0].replace(/^-/, '');
                if (parts.length > 2 || (intDigits.length <= 3 && parts[1].length === 3 && Number(intDigits) >= 1)) {
                    str = str.replace(/,/g, '');
                } else {
                    str = str.replace(',', '.');
                }
            } else if (hasDot) {
                const parts = str.split('.');
                const intDigits = parts[0].replace(/^-/, '');
                if (parts.length > 2 || (intDigits.length <= 3 && parts[1].length === 3 && Number(intDigits) >= 1)) {
                    str = str.replace(/\./g, '');
                }
            }
            const n = Number(str);
            return Number.isFinite(n) ? n : 0;
        };
    </script>
    @stack('styles')
</head>

<body class="h-full flex text-gray-800 antialiased" x-data="{ sidebarOpen: false }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen" x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" class="fixed inset-0 z-40 bg-gray-900 bg-opacity-50 lg:hidden"
        @click="sidebarOpen = false" style="display: none;"></div>

    <!-- SIDEBAR -->
    <aside
        class="fixed inset-y-0 left-0 z-50 w-64 bg-[#741C25] text-white flex flex-col justify-between transition-transform duration-300 ease-in-out lg:static lg:translate-x-0"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">

        <!-- Sidebar Top / Brand Header -->
        <div class="px-5 pt-6 pb-4">
            <div class="flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-xl bg-white p-0.5 flex items-center justify-center border border-white/30 shadow-inner overflow-hidden">
                        <img src="{{ asset('images/logo-pasta-nafisa.jpg') }}" alt="Pasta Nafisa"
                            class="w-full h-full object-contain">
                    </div>
                    <div>
                        <span class="block text-lg font-bold tracking-tight text-white leading-tight">Pasta
                            Nafisa</span>
                        <!-- <span class="block text-[10px] font-medium tracking-wider text-red-100 uppercase">Pusat Intelijen Iklan</span> -->
                        <!-- <span class="block text-[8px] text-red-100 lowercase font-normal">(ads intelligencehub)</span> -->
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden text-white/90 hover:text-white p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
        </div>

        <!-- Sidebar Navigation Menu -->
        <div class="flex-1 px-3 py-2 overflow-y-auto space-y-1">
            <div class="text-[10px] font-bold uppercase tracking-wider text-red-100 px-3 py-1">Menu Utama</div>

            <!-- 1. Dashboard -->
            <a href="{{ route('dashboard') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-chart-line w-5 text-center text-sm {{ request()->routeIs('dashboard') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Dashboard</span>
                </div>
            </a>

            <!-- 2. Analisis Iklan -->
            <a href="{{ route('analytics.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('analytics.*') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-bullhorn w-5 text-center text-sm {{ request()->routeIs('analytics.*') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Analisis Iklan</span>
                </div>
            </a>

            <!-- 3. Perbandingan Platform -->
            <a href="{{ route('platform-comparison.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('platform-comparison.*') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-scale-balanced w-5 text-center text-sm {{ request()->routeIs('platform-comparison.*') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Perbandingan Platform</span>
                </div>
            </a>

            <!-- 5. Data Iklan -->
            <a href="{{ route('ad-data.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ad-data.index') || request()->routeIs('ad-data.edit') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-table-list w-5 text-center text-sm {{ request()->routeIs('ad-data.index') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Data Iklan</span>
                </div>
            </a>

            <!-- 6. Machine Learning / Klasterisasi -->
            <a href="{{ route('clustering.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('clustering.*') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-diagram-project w-5 text-center text-sm {{ request()->routeIs('clustering.*') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Rekomendasi</span>
                </div>
            </a>

            <!-- 6b. Forecasting Biaya Iklan -->
            <a href="{{ route('forecasting.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('forecasting.*') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-chart-area w-5 text-center text-sm {{ request()->routeIs('forecasting.*') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Forecasting</span>
                </div>
            </a>

            <!-- 7. Input Data Iklan -->
            <!-- <a href="{{ route('ad-data.create') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ad-data.create') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-circle-plus w-5 text-center text-sm {{ request()->routeIs('ad-data.create') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Tambah Data Iklan</span>
                </div>
            </a> -->

            <!-- 8. Laporan -->
            <a href="{{ route('reports.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('reports.*') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-file-invoice w-5 text-center text-sm {{ request()->routeIs('reports.*') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Laporan</span>
                </div>
            </a>

            <!-- <div class="pt-4 pb-1">
                <div class="text-[10px] font-bold uppercase tracking-wider text-red-100 px-3 py-1">Sistem & Akun
                </div>
            </div> -->

            <!-- Pengaturan -->
            <a href="{{ route('settings.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('settings.*') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-gear w-5 text-center text-sm {{ request()->routeIs('settings.*') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Pengaturan</span>
                </div>
            </a>

            @if(auth()->user()?->isAdmin())
            <!-- Kelola Akun Pengguna (Khusus Admin Keuangan) -->
            <a href="{{ route('users.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('users.*') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-users-gear w-5 text-center text-sm {{ request()->routeIs('users.*') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Kelola Pengguna</span>
                </div>
            </a>
            @endif

            <!-- Panduan & Edukasi Sistem -->
            <a href="{{ route('guide.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('guide.*') ? 'bg-white/20 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-white/10 hover:text-white' }}">
                <i
                    class="fa-solid fa-book-open-reader w-5 text-center text-sm {{ request()->routeIs('guide.*') ? 'text-amber-300' : 'text-white/90' }}"></i>
                <div>
                    <span class="block leading-tight">Panduan</span>
                </div>
            </a>
        </div>

        <!-- Sidebar Bottom / User Profile & Logout -->
        <div class="p-4 border-t border-white/10 bg-[#58141B]">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3 overflow-hidden">
                    <div
                        class="w-9 h-9 rounded-full bg-white p-0.5 border border-white/30 flex items-center justify-center shrink-0 overflow-hidden">
                        <img src="{{ asset('images/logo-pasta-nafisa.jpg') }}" alt="Pasta Nafisa"
                            class="w-full h-full object-contain">
                    </div>
                    <div class="truncate">
                        <div class="text-xs font-semibold text-white truncate">
                            {{ auth()->user()->name ?? 'Nafisa Admin' }}
                        </div>
                        <div class="text-[10px] text-red-100 truncate">
                            {{ auth()->user()?->roleLabel() ?? 'Admin Keuangan' }}
                        </div>
                    </div>
                </div>

                <!-- Logout Button -->
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" title="Keluar dari sistem"
                        class="p-2 text-white/90 hover:text-white hover:bg-white/10 rounded-lg transition-colors">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- MAIN WRAPPER -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">

        <!-- TOP BAR (Sticky) -->
        <header
            class="bg-white border-b border-[#F2E4E4] sticky top-0 z-30 px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between shadow-xs">
            <!-- Left Header -->
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 text-gray-600 hover:text-gray-900 rounded-lg">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <div>
                    <h1 class="text-lg sm:text-xl font-bold text-gray-900 tracking-tight leading-tight">
                        @yield('header-title', 'Dashboard')
                    </h1>
                </div>
            </div>

            <!-- Right Header Controls -->
            <div class="flex items-center gap-2 sm:gap-3">
                @yield('header-actions')
            </div>
        </header>

        <!-- FLASH NOTIFICATIONS -->
        <div class="px-4 sm:px-6 lg:px-8 pt-4">
            @if(session('success'))
                <div
                    class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl flex items-center gap-3 text-sm shadow-xs mb-4">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div
                    class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl flex items-center gap-3 text-sm shadow-xs mb-4">
                    <i class="fa-solid fa-triangle-exclamation text-red-600 text-base"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(session('info'))
                <div
                    class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-xl flex items-center gap-3 text-sm shadow-xs mb-4">
                    <i class="fa-solid fa-circle-info text-blue-600 text-base"></i>
                    <span>{{ session('info') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-sm shadow-xs mb-4">
                    <div class="font-semibold flex items-center gap-2 mb-1">
                        <i class="fa-solid fa-circle-exclamation text-red-600"></i>
                        <span>Mohon perbaiki kesalahan berikut:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs text-red-700 ml-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- MAIN BODY CONTENT -->
        <main class="flex-1 px-4 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-6">
            @yield('content')
        </main>

    </div>

    @stack('scripts')
</body>

</html>