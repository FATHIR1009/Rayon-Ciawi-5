<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rayon Ciawi 5 - Portal Informasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Custom Colors */
        :root {
            --color-navy: #243454;
            --color-orange: #f28b3c;
            --color-bg-light: #f4f6f9;
        }
        .text-navy { color: var(--color-navy); }
        .bg-navy { background-color: var(--color-navy); }
        .text-orange-custom { color: var(--color-orange); }
        .bg-orange-custom { background-color: var(--color-orange); }

        body {
            font-family: 'Inter', sans-serif; /* Fallback font */
        }
        
        /* Connector lines for tree */
        .tree-line-vertical {
            width: 1px;
            height: 30px;
            background-color: #a0aec0;
            margin: 0 auto;
        }
        .tree-line-horizontal {
            border-top: 1px solid #a0aec0;
            width: 70%;
            margin: 0 auto;
            position: relative;
            top: 15px;
            z-index: -1;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-white text-gray-800">

    <!-- Navbar -->
    <nav class="flex items-center justify-between px-8 py-4 bg-white border-b border-gray-100 sticky top-0 z-50 shadow-sm">
        <div class="text-xl font-bold text-navy">
            Rayon Ciawi 5
        </div>
        <div class="hidden md:flex space-x-8 text-sm font-semibold text-navy">
            <a href="#struktur" class="hover:text-orange-custom transition">Struktur</a>
            <a href="#jadwal" class="hover:text-orange-custom transition">Jadwal</a>
            <a href="#tempat" class="hover:text-orange-custom transition">Tempat</a>
            <a href="#galeri" class="hover:text-orange-custom transition">Galeri</a>
        </div>
        <div>
            <a href="{{ url('/login') }}" class="bg-orange-custom hover:bg-orange-600 text-white px-6 py-2 rounded text-sm font-bold shadow transition">
                LOGIN
            </a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="bg-navy pt-20 pb-24 px-8 md:px-16 flex flex-col md:flex-row items-center justify-between">
        <div class="w-full md:w-1/2 text-white pr-0 md:pr-12 mb-10 md:mb-0">
            <h1 class="text-4xl md:text-5xl font-bold mb-4 leading-tight">
                Portal Informasi Rayon Ciawi 5
            </h1>
            <p class="text-gray-300 text-base md:text-lg mb-8 leading-relaxed max-w-lg">
                Sistem informasi terpadu untuk pengelolaan data rayon, jadwal piket, koordinasi kepengurusan, dan transparansi keuangan secara digital.
            </p>
            <a href="#struktur" class="inline-block bg-orange-custom hover:bg-orange-600 text-white font-bold py-3 px-8 rounded shadow-lg transition">
                JELAJAHI PORTAL
            </a>
        </div>
        <div class="w-full md:w-1/2 flex justify-center md:justify-end">
            <!-- Hero Image -->
            <div class="w-full max-w-lg aspect-[4/3] rounded-xl shadow-lg overflow-hidden">
                <img src="{{ asset('images/tempat/gedung-utama.jpeg') }}" alt="Rayon Ciawi 5" class="w-full h-full object-cover">
            </div>
        </div>
    </section>

    <!-- Struktur Organisasi Section -->
    <section id="struktur" class="py-20" style="background-color: var(--color-bg-light);">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl font-bold text-navy mb-2">Struktur Organisasi</h2>
            <p class="text-gray-500 text-sm mb-4">Kepengurusan Rayon Ciawi 5 Periode 2026/2027</p>
            <div class="w-12 h-1 bg-orange-custom mx-auto mb-12 rounded"></div>

            <div class="mx-auto grid max-w-5xl grid-cols-1 gap-5 text-left sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($positions as $position)
                    <div class="rounded-xl border bg-white p-5 shadow {{ $loop->first ? 'border-orange-custom ring-2 ring-orange-custom/30' : 'border-gray-100' }}">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-sm font-bold text-navy">{{ $position->name }}</h3>
                            <span class="shrink-0 rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-bold text-orange-600">
                                {{ $position->students->count() }}
                            </span>
                        </div>
                        <ul class="mt-3 space-y-1.5">
                            @forelse ($position->students as $student)
                                <li class="flex items-start gap-2 text-xs text-gray-500">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-orange-custom"></span>
                                    <span>{{ $student->name }}</span>
                                </li>
                            @empty
                                <li class="text-xs italic text-gray-400">Belum ada anggota.</li>
                            @endforelse
                        </ul>
                    </div>
                @empty
                    <p class="col-span-full rounded-xl border border-dashed border-gray-200 bg-white px-6 py-10 text-center text-sm text-gray-400">
                        Data struktur organisasi belum tersedia.
                    </p>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Jadwal Section -->
    <section id="jadwal" class="py-20 bg-white">
        <div class="container mx-auto px-4 lg:px-20">
            
            <div class="mb-8 text-center">
                <h2 class="text-3xl font-bold text-navy mb-2">{{ $focusIsToday ? 'Piket Hari Ini' : 'Piket Berikutnya' }}</h2>
                <p class="text-gray-500 text-sm">Jadwal piket rayon dan kamar mandi</p>
                <div class="w-12 h-1 bg-orange-custom mx-auto mt-4 rounded"></div>
            </div>

            <div class="mb-4 flex flex-wrap items-center justify-center gap-2">
                <span class="rounded-full bg-navy px-4 py-1.5 text-sm font-bold text-white">
                    {{ $focusLabel }}
                </span>
                <span class="rounded-full bg-orange-100 px-4 py-1.5 text-xs font-bold text-orange-600">
                    Minggu ke-{{ $focusWeek }} dari {{ \App\Support\PicketWeek::WEEKS }}
                </span>
                <span class="rounded-full bg-gray-100 px-4 py-1.5 text-xs font-semibold text-gray-600">
                    {{ $focusWeekRange }}
                </span>
            </div>

            <p class="mx-auto mb-10 max-w-xl text-center text-xs leading-relaxed text-gray-500">
                Tugas rayon bergilir otomatis setiap Senin dalam siklus {{ \App\Support\PicketWeek::WEEKS }} minggu.
                Saat ini putaran ke-{{ $focusWeek }} dari {{ \App\Support\PicketWeek::WEEKS }}.
            </p>

            <div class="grid grid-cols-1 gap-8 md:grid-cols-2">
                <div class="overflow-hidden rounded-xl border border-gray-100 shadow">
                    <div class="bg-navy px-6 py-4 text-white">
                        <h3 class="text-lg font-bold">Piket Rayon</h3>
                        <p class="text-xs text-gray-300">{{ $focusLabel }}</p>
                    </div>
                    @if ($rayonFocus && $rayonFocus['students']->isNotEmpty())
                        <ul class="divide-y divide-gray-100">
                            @foreach ($rayonFocus['students'] as $petugas)
                                <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3">
                                    <span class="text-sm text-gray-700">{{ $petugas['name'] }}</span>
                                    @if ($petugas['task'])
                                        <span class="rounded bg-orange-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-orange-600">{{ $petugas['task'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="px-6 py-8 text-center text-xs text-gray-400">Belum ada jadwal rayon.</p>
                    @endif
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-100 shadow">
                    <div class="bg-navy px-6 py-4 text-white">
                        <h3 class="text-lg font-bold">Piket Kamar Mandi</h3>
                        <p class="text-xs text-gray-300">{{ $focusLabel }}</p>
                    </div>
                    @if ($bathroomFocus->isNotEmpty())
                        <div class="divide-y divide-gray-100">
                            @foreach ($bathroomFocus as $room)
                                <div class="px-6 py-3">
                                    <p class="text-xs font-semibold text-navy">{{ $room['room'] }}</p>
                                    <p class="mt-1 text-xs text-gray-500">{{ $room['students']->join(', ') }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="px-6 py-8 text-center text-xs text-gray-400">Belum ada jadwal kamar mandi.</p>
                    @endif
                </div>
            </div>

            <details class="group mt-10 overflow-hidden rounded-xl border border-gray-100 bg-gray-50">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4">
                    <div>
                        <p class="text-sm font-bold text-navy">Lihat jadwal lengkap</p>
                        <p class="text-xs text-gray-500">Seluruh hari dan seluruh kamar mandi</p>
                    </div>
                    <span class="text-xs font-bold text-orange-custom group-open:hidden">Buka</span>
                    <span class="hidden text-xs font-bold text-orange-custom group-open:inline">Tutup</span>
                </summary>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 border-t border-gray-100 p-6">
                <!-- Jadwal Mingguan -->
                <div class="rounded-xl overflow-hidden shadow border border-gray-100">
                    <div class="bg-navy text-white px-6 py-4">
                        <h3 class="font-bold text-lg">Jadwal Mingguan Rayon</h3>
                        <p class="text-xs text-gray-300">Pembagian tugas harian rayon, tugas berputar tiap minggu</p>
                    </div>
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-navy text-white">
                                <th class="py-3 px-6 font-semibold w-1/3">Hari</th>
                                <th class="py-3 px-6 font-semibold">Nama Siswa</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700">
                            @forelse ($rayonDays as $rayon)
                                <tr class="{{ $loop->even ? 'bg-gray-50' : '' }} border-b">
                                    <td class="px-6 py-3 align-top font-bold text-navy">{{ $rayon['day'] }}</td>
                                    <td class="px-6 py-3">
                                        <div class="flex flex-wrap gap-x-3 gap-y-1.5">
                                            @forelse ($rayon['students'] as $petugas)
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span>{{ $petugas['name'] }}</span>
                                                    @if ($petugas['task'])
                                                        <span class="rounded bg-orange-100 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-orange-600">{{ $petugas['task'] }}</span>
                                                    @endif
                                                </span>
                                            @empty
                                                <span class="text-xs italic text-gray-400">Belum ada petugas</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="px-6 py-8 text-center text-xs text-gray-400">Belum ada jadwal rayon.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Jadwal Bulanan Kamar Mandi -->
                <div class="rounded-xl overflow-hidden shadow border border-gray-100">
                    <div class="bg-navy text-white px-6 py-4">
                        <h3 class="font-bold text-lg">Jadwal Piket Kamar Mandi</h3>
                        <p class="text-xs text-gray-300">Pembagian petugas dan lokasi kamar mandi</p>
                    </div>
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-navy text-white">
                                <th class="w-2/5 py-3 px-6 font-semibold">Lokasi</th>
                                <th class="py-3 px-6 font-semibold">Hari &amp; Petugas</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700">
                            @forelse ($bathroomRooms as $room)
                                <tr class="{{ $loop->even ? 'bg-gray-50' : '' }} border-b">
                                    <td class="px-6 py-3 align-top text-xs font-semibold text-navy">{{ $room['room'] }}</td>
                                    <td class="px-6 py-3">
                                        <div class="space-y-1">
                                            @foreach ($room['days'] as $day)
                                                <p class="text-xs">
                                                    <span class="font-bold text-navy">{{ $day['day'] }}</span>:
                                                    {{ $day['students']->join(', ') }}
                                                </p>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="px-6 py-8 text-center text-xs text-gray-400">Belum ada jadwal kamar mandi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                </div>
            </details>

        </div>
    </section>

    <!-- Data Tempat Section -->
    <section id="tempat" class="py-20 bg-white border-t border-gray-100">
        <div class="container mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-navy mb-2">Data Tempat</h2>
                <p class="text-gray-500 text-sm mb-4">Titik lokasi dan area yang biasa digunakan Rayon Ciawi 5</p>
                <div class="w-12 h-1 bg-orange-custom mx-auto rounded"></div>
            </div>

            @php
                // Data dummy untuk tampilan (bukan data master)
                $places = [
                    [
                        'name' => 'Ruang 217 - Toeri Hotel 1',
                        'category' => 'Ruang Kelas',
                        'description' => 'Ruang kegiatan belajar dan koordinasi harian anggota Rayon Ciawi 5.',
                        'photo' => 'images/tempat/ruang-217.jpeg',
                    ],
                    [
                        'name' => 'Panggung Kegiatan Rayon',
                        'category' => 'Area Kreativitas',
                        'description' => 'Area untuk pentas seni, lomba, dan penampilan kreatif antar anggota rayon.',
                        'photo' => 'images/tempat/panggung-kegiatan.jpeg',
                    ],
                    [
                        'name' => 'Gedung Utama SMK Wikrama',
                        'category' => 'Area Depan',
                        'description' => 'Titik kumpul dan lokasi foto bersama setelah kegiatan rayon selesai.',
                        'photo' => 'images/tempat/gedung-utama.jpeg',
                    ],
                ];
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto">
                @foreach ($places as $place)
                    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden group">
                        <div class="aspect-[4/3] overflow-hidden">
                            <img src="{{ asset($place['photo']) }}" alt="{{ $place['name'] }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                        <div class="p-6 text-left">
                            <span class="inline-block bg-orange-100 text-orange-600 text-[11px] font-bold uppercase tracking-wide px-3 py-1 rounded mb-3">
                                {{ $place['category'] }}
                            </span>
                            <h3 class="text-navy font-bold text-lg mb-1">{{ $place['name'] }}</h3>
                            <p class="text-gray-500 text-sm leading-relaxed">{{ $place['description'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Galeri Section -->
    <section id="galeri" class="py-20" style="background-color: var(--color-bg-light);">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl font-bold text-navy mb-2">Galeri Kegiatan</h2>
            <p class="text-gray-500 text-sm mb-4">Dokumentasi aktivitas rutin dan kebersamaan di Rayon Ciawi 5</p>
            <div class="w-12 h-1 bg-orange-custom mx-auto mb-12 rounded"></div>

            @php
                // Foto dummy galeri (diulang untuk mengisi 6 slot)
                $galleryPhotos = [
                    'images/tempat/ruang-217.jpeg',
                    'images/tempat/panggung-kegiatan.jpeg',
                    'images/tempat/gedung-utama.jpeg',
                    'images/tempat/panggung-kegiatan.jpeg',
                    'images/tempat/gedung-utama.jpeg',
                    'images/tempat/ruang-217.jpeg',
                ];
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto">
                @foreach ($galleryPhotos as $photo)
                    <div class="aspect-[4/3] rounded-xl shadow-sm overflow-hidden">
                        <img src="{{ asset($photo) }}" alt="Galeri Kegiatan Rayon Ciawi 5" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-navy text-white py-6 border-t border-gray-700">
        <div class="container mx-auto px-8 flex flex-col md:flex-row justify-between items-center">
            <div class="font-bold text-lg mb-4 md:mb-0">Rayon Ciawi 5</div>
            <div class="text-sm text-gray-400">
                &copy; 2025 Rayon Ciawi 5. All rights reserved.
            </div>
        </div>
    </footer>

</body>
</html>
