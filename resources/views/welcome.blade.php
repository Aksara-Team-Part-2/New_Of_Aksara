@php($xp = config('aksara.xp'))
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Aksara, kelas online untuk SMA</title>
        <meta name="description" content="Materi, tugas, kuis, dan rekap nilai SMA di satu tempat. Makin awal tugas dikumpulkan, makin besar XP yang didapat siswa.">
        <meta name="theme-color" content="#e6ebff">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white text-tinta antialiased">
        <a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-10 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Langsung ke isi</a>

        <header class="navbar" data-navbar>
            <div class="navbar-isi">
                <a href="{{ route('home') }}" class="merek"><x-tulisan-aksara /></a>

                <button type="button" class="navbar-tombol" data-navbar-tombol aria-expanded="false" aria-controls="menu-utama">
                    <x-icon name="menu-burger" /> <span>Menu</span>
                </button>

                <div class="navbar-panel" id="menu-utama" data-navbar-panel>
                    <nav class="navbar-tautan" aria-label="Bagian halaman" data-navbar-tautan>
                        <a href="#xp">Hitungan XP</a>
                        <a href="#alur">Cara kerja</a>
                        <a href="#akun">Jenis akun</a>
                        <svg class="navbar-tinta" data-navbar-tinta viewBox="0 0 100 8" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M2 5C22 1 40 7 58 4S88 3 98 4" />
                        </svg>
                    </nav>

                    <div class="navbar-akun">
                        <button type="button" class="navbar-jeda" data-jeda-tombol aria-label="Hentikan gerakan" title="Hentikan gerakan">
                            <x-icon name="pause" class="ikon-jeda" /><x-icon name="play" class="ikon-main" />
                        </button>
                        @auth
                            <a href="{{ route('dashboard') }}" class="tombol tombol-kecil">Buka dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="navbar-masuk">Masuk</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="tombol tombol-kecil">Daftar</a>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </header>

        <main id="isi">
            <div class="overflow-x-clip bg-lembar">
                <section class="mx-auto grid max-w-6xl items-center gap-6 px-5 pb-8 pt-6 sm:px-8 lg:min-h-[calc(100svh-9rem)] lg:grid-cols-[1.05fr_1fr]">
                    <div>
                        <h1 class="text-[clamp(2.5rem,6vw,4.5rem)] font-extrabold leading-[1.04] tracking-[-0.035em] text-balance">
                            <span class="apung">Kumpul tugas</span> <span class="apung">lebih awal,</span> <span class="apung">XP lebih besar.</span>
                        </h1>
                        <p class="mt-6 max-w-[46ch] text-lg leading-relaxed text-tinta/80">
                            Aksara adalah kelas online untuk SMA. Guru membagikan materi, tugas, dan kuis di satu tempat, dan siswa yang tidak menunda langsung merasakan hasilnya.
                        </p>
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="tombol">Buka dashboard</a>
                            @else
                                <a href="{{ route('login') }}" class="tombol">Masuk ke kelas</a>
                            @endauth
                            <a href="#xp" class="rounded-xl px-4 py-3 font-semibold underline decoration-biru/40 decoration-2 underline-offset-4 hover:decoration-biru">Lihat hitungan XP</a>
                        </div>
                    </div>

                    <x-logo-animasi class="mx-auto w-full max-w-md lg:max-w-none" />
                </section>
            </div>

            <x-peralihan dari="lembar" ke="tinta" />

            <section id="xp" class="bg-tinta text-white">
                <div class="mx-auto grid max-w-6xl gap-10 px-5 py-14 sm:px-8 lg:grid-cols-[1fr_1.3fr] lg:items-center lg:py-16">
                    <div>
                        <h2 class="judul"><span class="apung">Kapan kamu mengumpulkannya?</span></h2>
                        <p class="mt-4 max-w-[42ch] leading-relaxed text-white/80">
                            Geser penandanya. Contoh ini memakai tugas dengan waktu pengerjaan 7 hari. Yang terlambat tetap boleh mengumpulkan.
                        </p>
                    </div>

                    <div data-xp-demo class="xp-demo" data-base="{{ $xp['on_time'] }}" data-bonus="{{ $xp['early_bonus_max'] }}" data-late="{{ $xp['late'] }}">
                        <p class="flex items-baseline gap-3" aria-live="polite">
                            <span data-xp class="xp-angka">{{ $xp['on_time'] + $xp['early_bonus_max'] }}</span>
                            <span class="apung text-2xl font-bold">XP</span>
                        </p>
                        <p data-note class="mt-1 min-h-6 text-white/80">7 hari sebelum deadline.</p>

                        <input type="range" min="0" max="9" value="0" step="1" data-days="7" class="xp-geser mt-8" aria-label="Hari pengumpulan sejak tugas dibuat">
                        <div class="relative mt-3 h-6 text-sm text-white/80" aria-hidden="true">
                            <span class="absolute left-0">Tugas dibuat</span>
                            <span class="absolute -translate-x-1/2 font-semibold text-white" style="left: 77.8%">Deadline</span>
                        </div>
                    </div>
                </div>
            </section>

            <x-peralihan dari="tinta" ke="white" balik />

            <section id="alur" class="mx-auto max-w-6xl px-5 pb-16 pt-12 sm:px-8 lg:pb-20 lg:pt-16" data-adegan>
                <h2 class="judul max-w-[18ch]"><span class="apung">Dari materi dibagikan</span> <span class="apung">sampai badge terbuka</span></h2>

                <div class="jejak" data-trail>
                    <div class="jejak-garis" aria-hidden="true">
                        <svg viewBox="0 0 100 1000" preserveAspectRatio="none">
                            <path class="jejak-pucat" d="M50 0C50 60 92 70 92 125S50 190 50 250S8 315 8 375S50 440 50 500S92 565 92 625S50 690 50 750S8 815 8 875S50 940 50 1000" />
                        </svg>
                        <svg class="jejak-isi" viewBox="0 0 100 1000" preserveAspectRatio="none">
                            <path class="jejak-tinta" data-line d="M50 0C50 60 92 70 92 125S50 190 50 250S8 315 8 375S50 440 50 500S92 565 92 625S50 690 50 750S8 815 8 875S50 940 50 1000" />
                        </svg>
                        <svg class="jejak-pena" data-nib viewBox="440 360 390 415">
                            <path fill="#fff" stroke="#1f4bf2" stroke-width="12" stroke-linejoin="round" d="M451 767C462 690 488 598 553 508C592 466 620 454 652 440C700 405 760 382 819 370C815 400 812 420 806 441C795 495 755 533 680 543L740 550C715 590 670 615 596 626L648 636C600 650 555 672 516 699C490 715 470 735 451 767Z" />
                            <path fill="none" stroke="#1f4bf2" stroke-width="14" stroke-linecap="round" d="M451 767C520 640 610 520 753 432" />
                        </svg>
                    </div>

                    <article class="langkah">
                        <div>
                            <h3>Guru membagikan materi dan tugas</h3>
                            <p>Satu kelas punya satu halaman. Materi, jadwal, dan deadline tidak lagi tercecer di grup chat.</p>
                        </div>
                        <div class="adegan adegan-berkas" data-scene aria-hidden="true">
                            <div class="berkas berkas-1"><x-icon name="book-alt" /> Hukum Newton</div>
                            <div class="berkas berkas-2"><x-icon name="file-edit" /> Laporan praktikum</div>
                            <div class="baki"><x-icon name="chalkboard-user" /> X IPA 1, Fisika</div>
                        </div>
                    </article>

                    <article class="langkah">
                        <div>
                            <h3>Siswa mengerjakan kuis berbatas waktu</h3>
                            <p>Jawaban tersimpan setiap kali dipilih. Kalau waktunya habis, yang sudah dijawab tetap dinilai.</p>
                        </div>
                        <div class="adegan adegan-kuis" data-scene aria-hidden="true">
                            <p class="font-semibold">Satuan gaya dalam SI adalah</p>
                            <ul>
                                <li>Joule</li>
                                <li class="dipilih">Newton <x-icon name="check" /></li>
                                <li>Pascal</li>
                            </ul>
                            <span class="waktu"><i></i></span>
                        </div>
                    </article>

                    <article class="langkah">
                        <div>
                            <h3>Badge terbuka begitu syaratnya terpenuhi</h3>
                            <p>Ada badge untuk XP, ketepatan waktu, kuis tuntas, nilai sempurna, dan nilai yang membaik dari sebelumnya.</p>
                        </div>
                        <div class="adegan adegan-badge" data-scene aria-hidden="true">
                            <span class="lencana"><x-icon name="alarm-clock" /></span>
                            <span class="lencana lencana-baru"><x-icon name="trophy" /></span>
                            <span class="lencana lencana-kunci"><x-icon name="lock" /></span>
                        </div>
                    </article>

                    <article class="langkah">
                        <div>
                            <h3>Leaderboard bergerak di kelas sendiri</h3>
                            <p>Peringkat dihitung per kelas. Guru bisa mematikannya, dan siswa bisa menyembunyikan namanya.</p>
                        </div>
                        <div class="adegan adegan-peringkat" data-scene aria-hidden="true">
                            <div class="baris baris-turun"><b>Siswa A</b><span>40 XP</span></div>
                            <div class="baris baris-naik"><b>Kamu</b><span>57 XP</span></div>
                            <div class="baris"><b>Siswa B</b><span>33 XP</span></div>
                        </div>
                    </article>
                </div>
            </section>

            <section id="akun" class="larut">
                <div class="mx-auto max-w-6xl px-5 pb-28 pt-32 sm:px-8 lg:pb-36 lg:pt-44">
                    <h2 class="judul"><span class="apung">Yang bisa dilakukan tiap akun</span></h2>
                    <dl class="mt-10 divide-y divide-tinta/15 border-y border-tinta/15">
                        @foreach ([
                            ['graduation-cap', 'Siswa', 'Membuka materi, mengumpulkan tugas, mengerjakan kuis, lalu melihat XP, badge, dan peringkatnya.'],
                            ['chalkboard-user', 'Guru', 'Mengelola materi, tugas, dan kuis, menilai kiriman, serta melihat rekap nilai dan siswa yang perlu dibantu.'],
                            ['settings', 'Admin', 'Mengatur akun, kelas, dan daftar badge sekolah.'],
                        ] as [$icon, $role, $text])
                            <div class="grid gap-2 py-6 sm:grid-cols-[14rem_1fr] sm:items-center">
                                <dt class="flex items-center gap-3 text-xl font-bold"><x-icon :name="$icon" class="text-2xl text-biru" /> {{ $role }}</dt>
                                <dd class="max-w-[62ch] leading-relaxed text-tinta/80">{{ $text }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="mt-12 flex flex-wrap items-center gap-4">
                        @auth
                            <a href="{{ route('dashboard') }}" class="tombol">Buka dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="tombol">Masuk ke kelas</a>
                        @endauth
                    </div>
                </div>
            </section>

        </main>

        <footer class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-5 py-8 text-sm text-tinta/75 sm:px-8">
            <p class="flex items-center gap-2"><x-app-logo-icon class="size-6" /> Aksara, Akses Kelas Serba Ada</p>
            <p>Ikon: <a href="https://www.flaticon.com/uicons" class="underline underline-offset-2" rel="noopener">UIcons oleh Flaticon</a></p>
        </footer>
    </body>
</html>
