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

        /* Landing page baru — layout lama disembunyikan agar route dan data tetap utuh */
        body > nav,
        body > section,
        body > footer {
            display: none !important;
        }

        .landing-page {
            --navy: #243454;
            --orange: #f28b3c;
            --cream: #fff7ef;
            background: #f7f8fc;
        }

        .landing-page .hero-grid {
            background:
                radial-gradient(circle at 82% 22%, rgba(242, 139, 60, .22), transparent 18rem),
                linear-gradient(135deg, #243454 0%, #304665 100%);
        }

        .stack-card {
            position: absolute;
            inset: 0;
            transition: transform .75s cubic-bezier(.2,.8,.2,1), opacity .75s, z-index .75s;
            transform-origin: bottom center;
        }

        .stack-card[data-position="0"] { transform: translate(-8%, 2%) rotate(-7deg) scale(.88); opacity: .72; z-index: 1; }
        .stack-card[data-position="1"] { transform: translate(0, 0) rotate(0) scale(1); opacity: 1; z-index: 3; }
        .stack-card[data-position="2"] { transform: translate(8%, 2%) rotate(7deg) scale(.88); opacity: .72; z-index: 2; }

        .ticker-track { animation: ticker 24s linear infinite; }
        .float-soft { animation: floatSoft 5s ease-in-out infinite; }
        .float-soft-delay { animation: floatSoft 5.5s ease-in-out infinite .8s; }

        @keyframes ticker { to { transform: translateX(-50%); } }
        @keyframes floatSoft {
            0%, 100% { transform: translateY(0) rotate(-2deg); }
            50% { transform: translateY(-12px) rotate(2deg); }
        }

        @media (prefers-reduced-motion: reduce) {
            .ticker-track, .float-soft, .float-soft-delay { animation: none; }
            .stack-card { transition: none; }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-white text-gray-800">

    <div class="landing-page min-h-screen overflow-hidden text-[var(--navy)]">
        <header class="fixed inset-x-0 top-0 z-50 px-4 pt-4 md:px-8">
            <nav class="mx-auto flex max-w-7xl items-center justify-between rounded-full border border-white/60 bg-white/90 px-5 py-3 shadow-[0_12px_40px_rgba(36,52,84,.12)] backdrop-blur-xl md:px-7">
                <a href="#beranda" class="flex items-center gap-3" aria-label="Beranda Rayon Ciawi 5">
                    <span class="grid h-10 w-10 place-items-center rounded-full bg-[var(--navy)] text-lg font-black text-white">C5</span>
                    <span>
                        <span class="block text-sm font-black leading-none">Rayon Ciawi 5</span>
                        <span class="mt-1 block text-[9px] font-bold uppercase tracking-[.22em] text-[var(--orange)]">Portal Siswa</span>
                    </span>
                </a>

                <div class="hidden items-center gap-1 rounded-full bg-[#f3f5f8] p-1 md:flex">
                    <a href="#beranda" class="rounded-full bg-[var(--navy)] px-5 py-2 text-xs font-bold text-white">Beranda</a>
                    <a href="#struktur" class="rounded-full px-5 py-2 text-xs font-bold text-[var(--navy)] transition hover:bg-white">Struktur</a>
                    <a href="#jadwal" class="rounded-full px-5 py-2 text-xs font-bold text-[var(--navy)] transition hover:bg-white">Jadwal</a>
                    <a href="#galeri" class="rounded-full px-5 py-2 text-xs font-bold text-[var(--navy)] transition hover:bg-white">Galeri</a>
                </div>

                <a href="{{ url('/login') }}" class="rounded-full bg-[var(--orange)] px-5 py-2.5 text-xs font-black text-white shadow-[0_8px_20px_rgba(242,139,60,.28)] transition hover:-translate-y-0.5 hover:bg-[#df7830]">
                    LOGIN
                </a>
            </nav>
        </header>

        <main>
            <section id="beranda" class="hero-grid relative min-h-[720px] overflow-hidden px-5 pt-32 md:min-h-[760px] md:px-10 md:pt-36">
                <div class="absolute left-[-4rem] top-36 h-32 w-32 rounded-full border border-white/10"></div>
                <div class="absolute left-14 top-52 h-3 w-3 rounded-full bg-[var(--orange)] shadow-[0_0_30px_rgba(242,139,60,.8)]"></div>
                <div class="absolute right-8 top-28 h-20 w-20 rounded-full border border-dashed border-white/20"></div>

                <div class="mx-auto grid max-w-7xl items-center gap-10 lg:grid-cols-[.92fr_1.08fr]">
                    <div class="relative z-10 text-white">
                        <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-[11px] font-bold uppercase tracking-[.18em] backdrop-blur">
                            <span class="h-2 w-2 rounded-full bg-[var(--orange)]"></span>
                            Portal informasi rayon
                        </div>
                        <h1 class="max-w-xl text-5xl font-black leading-[.96] tracking-[-.05em] md:text-7xl">
                            Semangat<br>
                            <span class="text-[var(--orange)]">Ciawi 5</span><br>
                            Bersama
                        </h1>
                        <p class="mt-7 max-w-lg text-sm leading-7 text-white/70 md:text-base">
                            Sistem informasi terpadu untuk pengelolaan data rayon, jadwal piket, koordinasi kepengurusan, dan transparansi kegiatan secara digital.
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="#jadwal" class="group flex items-center gap-3 rounded-full bg-[var(--orange)] px-6 py-3.5 text-sm font-black shadow-[0_14px_30px_rgba(242,139,60,.28)] transition hover:-translate-y-1">
                                Lihat Jadwal
                                <span class="grid h-7 w-7 place-items-center rounded-full bg-white text-[var(--orange)] transition group-hover:rotate-45">↗</span>
                            </a>
                            <a href="#struktur" class="rounded-full border border-white/30 bg-white/10 px-6 py-3.5 text-sm font-bold backdrop-blur transition hover:bg-white hover:text-[var(--navy)]">
                                Struktur Organisasi
                            </a>
                        </div>

                        <div class="mt-10 flex items-center gap-4">
                            <div class="flex -space-x-3">
                                <span class="grid h-10 w-10 place-items-center rounded-full border-2 border-[#304665] bg-[var(--orange)] text-xs font-black">K5</span>
                                <span class="grid h-10 w-10 place-items-center rounded-full border-2 border-[#304665] bg-[#f6bb78] text-xs font-black">R5</span>
                                <span class="grid h-10 w-10 place-items-center rounded-full border-2 border-[#304665] bg-white text-xs font-black text-[var(--navy)]">C5</span>
                            </div>
                            <div>
                                <p class="text-sm font-black">Aktif & Terkoordinasi</p>
                                <p class="mt-0.5 text-xs text-white/55">Rayon Ciawi 5 • 2026/2027</p>
                            </div>
                        </div>
                    </div>

                    <div class="relative mx-auto h-[440px] w-full max-w-[620px] md:h-[520px]">
                        @php
                            $heroCards = [
                                ['image' => asset('images/tempat/gedung-utama.jpeg'), 'label' => 'Gedung Utama', 'number' => '01'],
                                ['image' => asset('images/tempat/ruang-217.jpeg'), 'label' => 'Ruang Aktivitas', 'number' => '02'],
                                ['image' => asset('images/tempat/panggung-kegiatan.jpeg'), 'label' => 'Kegiatan Rayon', 'number' => '03'],
                            ];
                        @endphp
                        <div id="hero-stack" class="absolute inset-x-[8%] bottom-0 top-0">
                            @foreach ($heroCards as $cardIndex => $card)
                                <article class="stack-card overflow-hidden rounded-[2rem] border-[7px] border-white/90 bg-white shadow-[0_30px_70px_rgba(12,26,48,.32)]" data-card="{{ $cardIndex }}" data-position="{{ $cardIndex }}">
                                    <img src="{{ $card['image'] }}" alt="{{ $card['label'] }}" class="h-full w-full object-cover">
                                    <div class="absolute inset-x-0 bottom-0 flex items-end justify-between bg-gradient-to-t from-[var(--navy)]/90 via-[var(--navy)]/25 to-transparent px-6 pb-5 pt-20 text-white">
                                        <div>
                                            <p class="text-[10px] font-bold uppercase tracking-[.2em] text-white/65">Dokumentasi</p>
                                            <p class="mt-1 text-lg font-black">{{ $card['label'] }}</p>
                                        </div>
                                        <span class="grid h-11 w-11 place-items-center rounded-full bg-[var(--orange)] text-sm font-black">{{ $card['number'] }}</span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <div class="absolute bottom-3 right-0 z-20 flex gap-2">
                            <button type="button" id="stack-prev" class="grid h-12 w-12 place-items-center rounded-full border border-white/20 bg-white/10 text-xl text-white backdrop-blur transition hover:bg-white hover:text-[var(--navy)]" aria-label="Kartu sebelumnya">←</button>
                            <button type="button" id="stack-next" class="grid h-12 w-12 place-items-center rounded-full bg-white text-xl text-[var(--navy)] shadow-lg transition hover:bg-[var(--orange)] hover:text-white" aria-label="Kartu berikutnya">→</button>
                        </div>
                    </div>
                </div>

                <div class="absolute inset-x-0 bottom-0 h-16 overflow-hidden border-t border-white/10 bg-white/5 backdrop-blur">
                    <div class="ticker-track flex w-max items-center gap-10 whitespace-nowrap py-5 text-xs font-black uppercase tracking-[.18em] text-white/65">
                        @for ($i = 0; $i < 2; $i++)
                            <span>Disiplin</span><span class="text-[var(--orange)]">✦</span>
                            <span>Gotong Royong</span><span class="text-[var(--orange)]">✦</span>
                            <span>Kepedulian</span><span class="text-[var(--orange)]">✦</span>
                            <span>Kerja Sama</span><span class="text-[var(--orange)]">✦</span>
                        @endfor
                    </div>
                </div>
            </section>

            <section id="jadwal" class="relative bg-[#fff9f3] px-5 py-24 md:px-10">
                <div class="mx-auto max-w-7xl">
                    <div class="mb-12 flex flex-col justify-between gap-6 md:flex-row md:items-end">
                        <div>
                            <p class="text-xs font-black uppercase tracking-[.22em] text-[var(--orange)]">Agenda Hari Ini</p>
                            <h2 class="mt-3 text-4xl font-black tracking-tight md:text-5xl">{{ $focusIsToday ? 'Piket Hari Ini' : 'Piket Berikutnya' }}</h2>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="rounded-full bg-[var(--navy)] px-4 py-2 text-xs font-bold text-white">{{ $focusLabel }}</span>
                            <span class="rounded-full border border-[#eadfd4] bg-white px-4 py-2 text-xs font-bold">Minggu ke-{{ $focusWeek }} dari {{ \App\Support\PicketWeek::WEEKS }}</span>
                            <span class="rounded-full border border-[#eadfd4] bg-white px-4 py-2 text-xs font-bold">{{ $focusWeekRange }}</span>
                        </div>
                    </div>

                    <div class="grid gap-5 lg:grid-cols-[1.35fr_.65fr]">
                        <article class="overflow-hidden rounded-[2rem] bg-[var(--navy)] p-6 text-white shadow-[0_24px_60px_rgba(36,52,84,.16)] md:p-8">
                            <div class="flex items-start justify-between">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-[.18em] text-white/50">Piket Utama</p>
                                    <h3 class="mt-2 text-2xl font-black">Piket Rayon</h3>
                                </div>
                                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-[var(--orange)] text-xl">⚡</span>
                            </div>
                            @if ($rayonFocus && $rayonFocus['students']->isNotEmpty())
                                <div class="mt-8 grid gap-3 sm:grid-cols-2">
                                    @foreach ($rayonFocus['students'] as $petugas)
                                        <div class="flex items-center justify-between rounded-2xl border border-white/10 bg-white/[.07] px-4 py-4">
                                            <span class="text-sm font-bold">{{ $petugas['name'] }}</span>
                                            @if ($petugas['task'])
                                                <span class="ml-3 rounded-full bg-[var(--orange)] px-2.5 py-1 text-[9px] font-black uppercase">{{ $petugas['task'] }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-8 rounded-2xl border border-dashed border-white/20 py-10 text-center text-sm text-white/50">Belum ada jadwal rayon.</p>
                            @endif
                        </article>

                        <article class="rounded-[2rem] border border-[#eadfd4] bg-white p-6 shadow-[0_20px_50px_rgba(36,52,84,.08)] md:p-8">
                            <p class="text-xs font-black uppercase tracking-[.18em] text-[var(--orange)]">Area Kebersihan</p>
                            <h3 class="mt-2 text-2xl font-black">Piket Kamar Mandi</h3>
                            @if ($bathroomFocus->isNotEmpty())
                                <div class="mt-7 space-y-3">
                                    @foreach ($bathroomFocus as $room)
                                        <div class="rounded-2xl bg-[#fff7ef] p-4">
                                            <p class="text-xs font-black text-[var(--navy)]">{{ $room['room'] }}</p>
                                            <p class="mt-2 text-xs leading-5 text-gray-500">{{ $room['students']->join(', ') }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-8 rounded-2xl border border-dashed border-gray-200 py-10 text-center text-sm text-gray-400">Belum ada jadwal kamar mandi.</p>
                            @endif
                        </article>
                    </div>

                    <details class="group mt-5 overflow-hidden rounded-[1.5rem] border border-[#eadfd4] bg-white">
                        <summary class="flex cursor-pointer list-none items-center justify-between px-6 py-5">
                            <div>
                                <p class="font-black">Lihat jadwal lengkap</p>
                                <p class="mt-1 text-xs text-gray-400">Seluruh hari dan seluruh kamar mandi</p>
                            </div>
                            <span class="grid h-10 w-10 place-items-center rounded-full bg-[#fff1e5] text-[var(--orange)] transition group-open:rotate-45">+</span>
                        </summary>
                        <div class="grid border-t border-[#eadfd4] md:grid-cols-2">
                            <div class="p-6">
                                <p class="mb-4 text-sm font-black">Jadwal Mingguan Rayon</p>
                                @forelse ($rayonDays as $rayon)
                                    <div class="flex gap-4 border-b border-gray-100 py-3 text-xs">
                                        <span class="w-16 shrink-0 font-black">{{ $rayon['day'] }}</span>
                                        <span class="text-gray-500">
                                            @forelse ($rayon['students'] as $petugas)
                                                {{ $petugas['name'] }}@if (!$loop->last), @endif
                                            @empty Belum ada petugas @endforelse
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-sm text-gray-400">Belum ada jadwal rayon.</p>
                                @endforelse
                            </div>
                            <div class="border-t border-[#eadfd4] p-6 md:border-l md:border-t-0">
                                <p class="mb-4 text-sm font-black">Jadwal Piket Kamar Mandi</p>
                                @forelse ($bathroomRooms as $room)
                                    <div class="border-b border-gray-100 py-3 text-xs">
                                        <p class="font-black text-[var(--navy)]">{{ $room['room'] }}</p>
                                        @foreach ($room['days'] as $day)
                                            <p class="mt-1 text-gray-500"><b>{{ $day['day'] }}</b>: {{ $day['students']->join(', ') }}</p>
                                        @endforeach
                                    </div>
                                @empty
                                    <p class="text-sm text-gray-400">Belum ada jadwal kamar mandi.</p>
                                @endforelse
                            </div>
                        </div>
                    </details>
                </div>
            </section>

            <section id="struktur" class="bg-white px-5 py-24 md:px-10">
                <div class="mx-auto max-w-7xl">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-xs font-black uppercase tracking-[.22em] text-[var(--orange)]">Kepengurusan</p>
                        <h2 class="mt-3 text-4xl font-black tracking-tight md:text-5xl">Struktur Organisasi</h2>
                        <p class="mt-4 text-sm text-gray-400">Kepengurusan Rayon Ciawi 5 Periode 2026/2027</p>
                    </div>

                    <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @forelse ($positions as $position)
                            <article class="group rounded-[1.75rem] border border-gray-100 bg-[#fafbfc] p-6 transition hover:-translate-y-2 hover:border-[#f4c79f] hover:bg-white hover:shadow-[0_20px_50px_rgba(36,52,84,.10)] {{ $loop->first ? 'lg:col-span-1' : '' }}">
                                <div class="flex items-start justify-between">
                                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-[var(--navy)] text-sm font-black text-white">{{ str($position->name)->substr(0, 1) }}</span>
                                    <span class="rounded-full bg-[#fff1e5] px-3 py-1 text-[10px] font-black text-[var(--orange)]">{{ $position->students->count() }} Orang</span>
                                </div>
                                <h3 class="mt-5 font-black">{{ $position->name }}</h3>
                                <ul class="mt-4 space-y-2">
                                    @forelse ($position->students as $student)
                                        <li class="flex items-center gap-2 text-xs text-gray-500"><span class="h-1.5 w-1.5 rounded-full bg-[var(--orange)]"></span>{{ $student->name }}</li>
                                    @empty
                                        <li class="text-xs italic text-gray-400">Belum ada anggota.</li>
                                    @endforelse
                                </ul>
                            </article>
                        @empty
                            <p class="col-span-full rounded-[1.75rem] border border-dashed border-gray-200 py-12 text-center text-sm text-gray-400">Data struktur organisasi belum tersedia.</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <section id="galeri" class="bg-[var(--navy)] px-5 py-24 text-white md:px-10">
                <div class="mx-auto max-w-7xl">
                    <div class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
                        <div>
                            <p class="text-xs font-black uppercase tracking-[.22em] text-[var(--orange)]">Moments</p>
                            <h2 class="mt-3 text-4xl font-black md:text-5xl">Galeri Kegiatan</h2>
                        </div>
                        <p class="max-w-md text-sm leading-6 text-white/55">Dokumentasi aktivitas rutin dan kebersamaan di Rayon Ciawi 5.</p>
                    </div>

                    @if ($galleryItems->isEmpty())
                        <p class="mt-10 rounded-[1.75rem] border border-dashed border-white/20 py-12 text-center text-sm text-white/50">Belum ada foto kegiatan.</p>
                    @else
                        <div class="mt-10 grid gap-5 md:grid-cols-3">
                            @foreach ($galleryItems as $item)
                                <article class="group overflow-hidden rounded-[1.75rem] bg-white text-[var(--navy)]">
                                    <div class="aspect-[4/3] overflow-hidden">
                                        <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
                                    </div>
                                    <div class="p-5">
                                        <p class="text-[10px] font-black uppercase tracking-[.16em] text-[var(--orange)]">{{ $item->activity_date->locale('id')->translatedFormat('d F Y') }}</p>
                                        <h3 class="mt-2 text-lg font-black">{{ $item->title }}</h3>
                                        <p class="mt-2 text-xs leading-5 text-gray-500">{{ $item->description }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </main>

        <footer class="bg-[#1b2943] px-5 py-8 text-white md:px-10">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 md:flex-row">
                <a href="#beranda" class="text-lg font-black">Rayon Ciawi 5</a>
                <p class="text-xs text-white/45">&copy; 2025 Rayon Ciawi 5. All rights reserved.</p>
            </div>
        </footer>
    </div>

    <script>
        (() => {
            const cards = [...document.querySelectorAll('.stack-card')];
            if (!cards.length) return;

            let active = 1;
            const rotate = (direction) => {
                active = (active + direction + cards.length) % cards.length;
                cards.forEach((card, index) => {
                    const relative = (index - active + cards.length) % cards.length;
                    card.dataset.position = String(relative);
                });
            };

            document.getElementById('stack-next')?.addEventListener('click', () => rotate(1));
            document.getElementById('stack-prev')?.addEventListener('click', () => rotate(-1));

            let timer = window.setInterval(() => rotate(1), 3800);
            document.getElementById('hero-stack')?.addEventListener('mouseenter', () => window.clearInterval(timer));
            document.getElementById('hero-stack')?.addEventListener('mouseleave', () => {
                timer = window.setInterval(() => rotate(1), 3800);
            });
        })();
    </script>
