<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Rayon Ciawi 5</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-dt@2/css/dataTables.dataTables.min.css">
    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; }

        /* Selaraskan DataTables dengan palet dan ritme dashboard. */
        table.dataTable {
            width: 100% !important;
            border-collapse: collapse;
            font-size: 12px;
        }

        div.dt-container {
            width: 100%;
            color: #1E2B49;
        }

        div.dt-container div.dt-layout-row {
            align-items: center;
            margin: 0;
            padding: 12px 20px;
        }

        div.dt-container div.dt-layout-row:first-child {
            border-bottom: 1px solid #E2E8F0;
            background: #F8FAFC;
        }

        div.dt-container div.dt-layout-row:last-child {
            border-top: 1px solid #E2E8F0;
            background: #FFFFFF;
        }

        div.dt-container div.dt-layout-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        table.dataTable thead th {
            background-color: #F1F4F8;
            border-bottom: 1px solid #E2E8F0;
            color: #6B7C96;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.05em;
            padding: 12px 18px;
            text-transform: uppercase;
        }

        table.dataTable tbody td {
            border-top: 1px solid #E2E8F0;
            color: #1E2B49;
            padding: 10px 18px;
            vertical-align: middle;
        }

        table.dataTable tbody tr:hover > * {
            background-color: #F8FAFC;
        }

        table.dataTable tbody tr:last-child td {
            border-bottom: 0;
        }

        div.dt-container .dt-info,
        div.dt-container .dt-length,
        div.dt-container .dt-search {
            color: #6B7C96;
            font-size: 11px;
        }

        div.dt-container .dt-length label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        div.dt-container .dt-length select {
            min-width: 58px;
            height: 32px;
            border: 1px solid #D8E0EA;
            border-radius: 7px;
            background-color: #FFFFFF;
            padding: 0 24px 0 9px;
            color: #304970;
            font-size: 11px;
        }

        div.dt-container .dt-paging .dt-paging-button {
            min-width: 32px;
            height: 32px;
            border: 1px solid transparent;
            border-radius: 7px;
            color: #304970;
            font-size: 11px;
            font-weight: 600;
            margin: 0 1px;
            padding: 0 9px;
        }

        /* Shorthand `background` dipakai agar gradient gelap bawaan DataTables terhapus. */
        div.dt-container .dt-paging .dt-paging-button.current,
        div.dt-container .dt-paging .dt-paging-button.current:hover {
            background: #304970 !important;
            border-color: #304970 !important;
            color: #FFFFFF !important;
        }

        div.dt-container .dt-paging .dt-paging-button:hover,
        div.dt-container .dt-paging .dt-paging-button:active {
            background: #F1F4F8 !important;
            border-color: #304970 !important;
            color: #1E2B49 !important;
            box-shadow: none !important;
        }

        table.students-data-table {
            table-layout: fixed;
        }

        table.students-data-table thead th:nth-child(1) { width: 40%; }
        table.students-data-table thead th:nth-child(2) { width: 12%; }
        table.students-data-table thead th:nth-child(3) { width: 13%; }
        table.students-data-table thead th:nth-child(4) { width: 17%; }
        table.students-data-table thead th:nth-child(5) { width: 18%; }

        table.students-data-table tbody td:first-child > div {
            min-width: 0;
        }

        table.students-data-table tbody td:last-child {
            white-space: nowrap;
        }

        @media (max-width: 640px) {
            div.dt-container div.dt-layout-row {
                padding: 12px 14px;
            }

            div.dt-container div.dt-layout-row:last-child {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }

            div.dt-container div.dt-layout-row:last-child .dt-layout-cell {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-[#F1F4F8] text-[#1E2B49]">

@php
    $user = auth()->user();
    $isDashboard = request()->routeIs('*.dashboard');

    $roleLabel = match ($user?->role) {
        \App\Models\User::ROLE_ADMIN => 'Pembimbing Siswa',
        \App\Models\User::ROLE_TREASURER => 'Bendahara',
        \App\Models\User::ROLE_SECRETARY => 'Sekretaris',
        \App\Models\User::ROLE_DUTA_KEBERSIHAN => 'Duta Kebersihan',
        default => 'Siswa',
    };

    $roleBadge = match ($user?->role) {
        \App\Models\User::ROLE_ADMIN => 'bg-[#E8863A]/10 text-[#E8863A]',
        \App\Models\User::ROLE_TREASURER => 'bg-[#10B981]/10 text-[#10B981]',
        \App\Models\User::ROLE_SECRETARY => 'bg-[#6366F1]/10 text-[#6366F1]',
        \App\Models\User::ROLE_DUTA_KEBERSIHAN => 'bg-[#0EA5E9]/10 text-[#0EA5E9]',
        default => 'bg-[#304970]/10 text-[#304970]',
    };

    $navItems = match ($user?->role) {
        \App\Models\User::ROLE_ADMIN => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'grid'],
            ['label' => 'Data Siswa', 'route' => 'admin.students.index', 'active' => 'admin.students.*', 'icon' => 'users'],
            ['label' => 'Galeri Kegiatan', 'route' => 'admin.galleries.index', 'active' => 'admin.galleries.*', 'icon' => 'image'],
            ['label' => 'Struktur Organisasi', 'route' => 'admin.positions.index', 'active' => 'admin.positions.*', 'icon' => 'sitemap'],
            ['label' => 'Jadwal Piket', 'route' => 'admin.schedules.index', 'active' => 'admin.schedules.*', 'icon' => 'calendar'],
            ['label' => 'Laporan Piket', 'route' => 'admin.picket-reports.index', 'active' => 'admin.picket-reports.*', 'icon' => 'report'],
            ['label' => 'Keuangan', 'route' => 'admin.finance.index', 'active' => 'admin.finance.*', 'icon' => 'wallet'],
        ],
        \App\Models\User::ROLE_SECRETARY => [
            ['label' => 'Dashboard', 'route' => 'secretary.dashboard', 'active' => 'secretary.dashboard', 'icon' => 'grid'],
            ['label' => 'Struktur Anggota', 'route' => 'secretary.structure.index', 'active' => 'secretary.structure.*', 'icon' => 'sitemap'],
            ['label' => 'Kelola Jadwal', 'route' => 'secretary.schedules.index', 'active' => 'secretary.schedules.*', 'icon' => 'calendar'],
            ['label' => 'Jadwal Saya', 'route' => 'student.schedule.index', 'active' => 'student.schedule.*', 'icon' => 'calendar'],
            ['label' => 'Laporan Piket', 'route' => 'secretary.picket-reports.index', 'active' => 'secretary.picket-reports.*', 'icon' => 'report'],
            ['label' => 'Keuangan Saya', 'route' => 'student.finance.index', 'active' => 'student.finance.*', 'icon' => 'wallet'],
            ['label' => 'Profil & Pengaturan', 'route' => 'student.profile.edit', 'active' => 'student.profile.*', 'icon' => 'user'],
        ],
        \App\Models\User::ROLE_DUTA_KEBERSIHAN => [
            ['label' => 'Dashboard', 'route' => 'duta.dashboard', 'active' => 'duta.dashboard', 'icon' => 'grid'],
            ['label' => 'Laporan Piket', 'route' => 'duta.reports.index', 'active' => 'duta.reports.*', 'icon' => 'check'],
            ['label' => 'Jadwal Saya', 'route' => 'student.schedule.index', 'active' => 'student.schedule.*', 'icon' => 'calendar'],
            ['label' => 'Keuangan Saya', 'route' => 'student.finance.index', 'active' => 'student.finance.*', 'icon' => 'wallet'],
            ['label' => 'Profil & Pengaturan', 'route' => 'student.profile.edit', 'active' => 'student.profile.*', 'icon' => 'user'],
        ],
        \App\Models\User::ROLE_TREASURER => [
            ['label' => 'Dashboard', 'route' => 'treasurer.dashboard', 'active' => 'treasurer.dashboard', 'icon' => 'grid'],
            ['label' => 'Kas Mingguan', 'route' => 'treasurer.cash.index', 'active' => 'treasurer.cash.*', 'icon' => 'plus'],
            ['label' => 'Infaq', 'route' => 'treasurer.infaq.index', 'active' => 'treasurer.infaq.*', 'icon' => 'wallet'],
            ['label' => 'Rekap & Laporan', 'route' => 'treasurer.reports.index', 'active' => 'treasurer.reports.*', 'icon' => 'report'],
            ['label' => 'Jadwal Saya', 'route' => 'student.schedule.index', 'active' => 'student.schedule.*', 'icon' => 'calendar'],
            ['label' => 'Keuangan Saya', 'route' => 'student.finance.index', 'active' => 'student.finance.*', 'icon' => 'wallet'],
            ['label' => 'Profil & Pengaturan', 'route' => 'student.profile.edit', 'active' => 'student.profile.*', 'icon' => 'user'],
        ],
        default => [
            ['label' => 'Dashboard', 'route' => 'student.dashboard', 'active' => 'student.dashboard', 'icon' => 'grid'],
            ['label' => 'Jadwal Saya', 'route' => 'student.schedule.index', 'active' => 'student.schedule.*', 'icon' => 'calendar'],
            ['label' => 'Keuangan Saya', 'route' => 'student.finance.index', 'active' => 'student.finance.*', 'icon' => 'wallet'],
            ['label' => 'Profil & Pengaturan', 'route' => 'student.profile.edit', 'active' => 'student.profile.*', 'icon' => 'user'],
        ],
    };
@endphp

{{-- Sidebar --}}
<aside class="fixed inset-y-0 left-0 z-30 hidden w-[260px] flex-col bg-[#304970] lg:flex">
    <div class="flex items-center gap-3 px-6 pb-8 pt-7">
        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#E8863A] text-sm font-extrabold text-white">R5</span>
        <div>
            <p class="text-sm font-bold leading-tight text-white">Rayon Ciawi 5</p>
            <p class="text-[11px] text-white/60">Sistem Informasi</p>
        </div>
    </div>

    <nav class="flex-1 space-y-1.5 px-5">
        @foreach ($navItems as $item)
            @if ($item['route'] && \Illuminate\Support\Facades\Route::has($item['route']))
                <a href="{{ route($item['route']) }}"
                   class="flex h-[42px] items-center gap-3 rounded-lg px-4 text-[13px] font-semibold transition {{ request()->routeIs($item['active'] ?? $item['route']) ? 'bg-[#E8863A] text-white shadow-sm' : 'text-white/75 hover:bg-white/5 hover:text-white' }}">
                    @include('layouts.partials.nav-icon', ['name' => $item['icon']])
                    {{ $item['label'] }}
                </a>
            @else
                <span class="flex h-[42px] cursor-default items-center gap-3 rounded-lg px-4 text-[13px] font-medium text-white/35" title="Segera hadir">
                    @include('layouts.partials.nav-icon', ['name' => $item['icon']])
                    {{ $item['label'] }}
                    <span class="ml-auto rounded bg-white/10 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide">Soon</span>
                </span>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-5">
        <div class="mb-4 flex items-center gap-3">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-xs font-bold uppercase text-white">
                {{ \Illuminate\Support\Str::substr($user?->username ?? '?', 0, 2) }}
            </span>
            <div class="min-w-0">
                <p class="truncate text-[13px] font-semibold text-white">{{ $user?->username }}</p>
                <p class="text-[11px] text-white/55">{{ $roleLabel }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}" data-confirm-logout>
            @csrf
            <button type="submit" class="flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-white/15 text-[12px] font-semibold text-white/80 transition hover:border-[#E8863A] hover:bg-[#E8863A] hover:text-white">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Keluar
            </button>
        </form>
    </div>
</aside>

{{-- Mobile top bar --}}
<header class="flex items-center justify-between bg-[#304970] px-5 py-4 lg:hidden">
    <div class="flex items-center gap-2.5">
        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#E8863A] text-xs font-extrabold text-white">R5</span>
        <div>
            <p class="text-[13px] font-bold text-white">Rayon Ciawi 5</p>
            <p class="text-[10px] text-white/60">{{ $roleLabel }}</p>
        </div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="rounded-lg border border-white/20 px-3 py-1.5 text-[11px] font-semibold text-white">Keluar</button>
    </form>
</header>

{{-- Main content --}}
<main class="lg:ml-[260px]">
    <div class="mx-auto max-w-[1180px] px-5 py-8 lg:px-9 lg:py-10">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-[22px] font-extrabold tracking-tight text-[#1E2B49]">
                    @if ($isDashboard)
                        Halo, {{ $user?->student?->name ?? $user?->username }}
                    @else
                        @yield('heading', 'Dashboard')
                    @endif
                </h1>
                <p class="mt-1 text-[12px] text-[#6B7C96]">@yield('subheading', 'Selamat datang di Sistem Informasi Rayon Ciawi 5')</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($isDashboard)
                    <span class="rounded-full bg-white px-3.5 py-1.5 text-[11px] font-bold text-[#304970] shadow-sm">
                        {{ \App\Support\PicketDay::today()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                @endif
                <span class="rounded-full px-3.5 py-1.5 text-[11px] font-bold {{ $roleBadge }}">{{ $roleLabel }}</span>
            </div>
        </div>

        @include('layouts.partials.flash')

        @yield('content')
    </div>
</main>

    @include('layouts.partials.confirm-modal')

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net@2/js/dataTables.min.js"></script>
    <script>
        document.querySelectorAll('form[data-confirm-logout]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const confirmed = await window.confirmAction({
                    title: 'Keluar dari akun?',
                    message: 'Anda akan mengakhiri sesi ini dan kembali ke halaman login.',
                    confirmLabel: 'Ya, Keluar',
                    tone: 'red',
                });

                if (confirmed) {
                    form.submit();
                }
            });
        });

        // Delegated agar form konfirmasi hasil render ulang DataTables tetap berfungsi.
        document.addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-confirm-form]');

            if (! form) {
                return;
            }

            event.preventDefault();

            let details = [];

            try {
                details = JSON.parse(form.dataset.confirmDetails || '[]');
            } catch (error) {
                details = [];
            }

            const confirmed = await window.confirmAction({
                title: form.dataset.confirmTitle || 'Konfirmasi',
                message: form.dataset.confirmMessage || '',
                details: details,
                confirmLabel: form.dataset.confirmLabel || 'Ya, Lanjutkan',
                tone: form.dataset.confirmTone || 'orange',
            });

            if (confirmed) {
                form.submit();
            }
        });

        const copyToClipboard = async (text) => {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);

                return true;
            }

            const helper = document.createElement('textarea');
            helper.value = text;
            helper.setAttribute('readonly', '');
            helper.style.position = 'fixed';
            helper.style.opacity = '0';
            document.body.appendChild(helper);
            helper.select();

            const copied = document.execCommand('copy');
            helper.remove();

            return copied;
        };

        document.querySelectorAll('[data-copy-report]').forEach((button) => {
            button.addEventListener('click', async () => {
                const selector = button.dataset.copySource;

                if (! selector) {
                    return;
                }

                const source = document.querySelector(selector);

                if (! source) {
                    return;
                }

                const text = (source.value ?? source.textContent ?? '').trim();

                if (text === '') {
                    return;
                }

                const originalLabel = button.textContent.trim();

                try {
                    await copyToClipboard(text);
                    button.textContent = 'Tersalin!';
                } catch (error) {
                    button.textContent = 'Gagal menyalin';

                    return;
                }

                window.setTimeout(() => {
                    button.textContent = originalLabel;
                }, 2000);
            });
        });

        // Inisialisasi seluruh tabel server-side yang memakai komponen x-data-table.
        document.querySelectorAll('table[data-datatable]').forEach((table) => {
            let config = {};

            try {
                config = JSON.parse(table.dataset.config || '{}');
            } catch (error) {
                return;
            }

            new window.DataTable(table, {
                processing: true,
                serverSide: true,
                searching: false,
                pageLength: config.pageLength || 10,
                order: config.order || [],
                ajax: {
                    url: config.url,
                    data: (payload) => {
                        Object.entries(config.filters || {}).forEach(([key, value]) => {
                            if (value !== null && value !== undefined && value !== '') {
                                payload[key] = value;
                            }
                        });
                    },
                },
                columns: config.columns || [],
                language: {
                    processing: 'Memuat...',
                    emptyTable: 'Belum ada data.',
                    zeroRecords: 'Tidak ada data yang cocok.',
                    info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(disaring dari _MAX_ total data)',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    paginate: {
                        first: 'Awal',
                        previous: 'Sebelumnya',
                        next: 'Berikutnya',
                        last: 'Akhir',
                    },
                },
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
