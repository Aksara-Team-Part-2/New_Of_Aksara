<x-layouts::app title="Dashboard">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-10">
        <x-flash />

        <section class="papan p-6 sm:p-8">
            <h1 class="text-xl font-bold">Sekolah saat ini</h1>
            <dl class="mt-5 flex flex-wrap items-end gap-x-14 gap-y-6">
                @foreach ([['Siswa', $studentCount], ['Guru', $teacherCount], ['Kelas', $classCount]] as [$label, $total])
                    <div class="flex flex-col-reverse">
                        <dt class="mt-1 text-lg font-semibold">{{ $label }}</dt>
                        <dd class="papan-angka" data-count="{{ $total }}">{{ number_format($total, 0, ',', '.') }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($studentsWithoutClass > 0)
                <p class="mt-6 text-white/85">{{ $studentsWithoutClass }} siswa belum masuk kelas mana pun.</p>
            @endif
        </section>

        <div class="grid items-start gap-10 lg:grid-cols-2">
            <x-impor-csv id="impor-akun" title="Unggah akun dari CSV" route="admin.users.import" :columns="[
                'name' => 'Nama lengkap, maksimal 70 karakter.',
                'email' => 'Dipakai untuk masuk dan mengenali akun. Tidak boleh sama antar-akun.',
                'role' => 'Isi guru atau siswa.',
                'password' => 'Minimal 8 karakter, berisi huruf dan angka. Boleh kosong untuk akun yang sudah ada.',
                'class' => 'Boleh kosong. Nama kelas siswa, persis seperti di menu Kelas. Lebih dari satu dipisah tanda |.',
            ]">
                <p class="mt-3 max-w-[75ch] text-zinc-600 dark:text-zinc-300">Tidak ada kolom id karena id dibuat otomatis. Kalau emailnya sudah terdaftar, akun itu diperbarui, bukan dibuat dua kali. Maksimal {{ \App\Services\AccountImporter::MAX_ROWS }} akun sekali unggah.</p>
            </x-impor-csv>

            <x-impor-csv id="impor-kelas" title="Unggah kelas dari CSV" route="admin.classes.import" :columns="[
                'name' => 'Nama kelas beserta mata pelajarannya, maksimal 50 karakter.',
                'teacher_email' => 'Email guru pengampu. Akun gurunya harus sudah ada.',
            ]">
                <p class="mt-3 text-zinc-600 dark:text-zinc-300">Id kelas dibuat otomatis. Kalau nama kelasnya sudah ada, gurunya yang diperbarui.</p>
            </x-impor-csv>
        </div>
        <p class="-mt-4 text-sm text-zinc-600 dark:text-zinc-300">Urutan mulai dari nol: akun guru, lalu kelas, lalu akun siswa.</p>

        <div class="grid gap-10 lg:grid-cols-[1.4fr_1fr]">
            <section>
                <h2 class="bagian-judul">Kelas terbaru</h2>
                <ul class="daftar mt-3">
                    @forelse ($classes as $class)
                        <li>
                            <div>
                                <a href="{{ route('admin.classes.show', $class) }}" class="font-semibold underline-offset-4 hover:underline">{{ $class->name }}</a>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $class->teacher->name }}, {{ $class->students_count }} siswa</p>
                            </div>
                            <flux:button size="sm" variant="ghost" :href="route('classes.leaderboard', $class)">Leaderboard</flux:button>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Belum ada kelas.</li>
                    @endforelse
                </ul>
            </section>

            <section>
                <div class="flex items-center justify-between gap-4">
                    <h2 class="bagian-judul">Badge paling banyak diraih</h2>
                    <a href="{{ route('admin.badges.index') }}" class="text-sm font-semibold underline underline-offset-4">Kelola badge</a>
                </div>
                <ul class="daftar mt-3">
                    @forelse ($badges as $badge)
                        <li>
                            <div class="flex items-center gap-3"><x-badge-icon :badge="$badge" /> <p class="font-semibold">{{ $badge->name }}</p></div>
                            <p class="text-sm">{{ $badge->users_count }} siswa</p>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Belum ada badge. Tambahkan lewat Kelola badge.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-layouts::app>
