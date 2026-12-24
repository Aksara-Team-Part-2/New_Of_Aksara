<x-layouts::app title="Dashboard">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-10">
        <x-flash />

        <section class="papan p-6 sm:p-8">
            <h1 class="text-xl font-bold">Halo, {{ $teacher->name }}</h1>
            <p class="mt-5 flex flex-wrap items-baseline gap-x-4 gap-y-1">
                <span class="papan-angka" data-count="{{ $ungradedCount }}">{{ $ungradedCount }}</span>
                <span class="text-2xl font-bold">kiriman menunggu nilai</span>
            </p>
            @if ($ungradedCount === 0)
                <p class="mt-3 text-white/85">Semua kiriman tugas sudah dinilai.</p>
            @endif
        </section>

        @if ($attention->isNotEmpty())
            <section>
                <h2 class="bagian-judul flex items-center gap-2"><x-icon name="bell" class="text-biru dark:text-accent-content" /> Siswa yang perlu perhatian</h2>
                <ul class="daftar mt-3">
                    @foreach ($attention as $row)
                        <li>
                            <a href="{{ route('teacher.classes.needs-attention', $row['class']) }}" class="font-semibold underline-offset-4 hover:underline">{{ $row['class']->name }}</a>
                            <p>{{ $row['students']->take(5)->pluck('name')->join(', ') }}{{ $row['students']->count() > 5 ? ', dan '.($row['students']->count() - 5).' lainnya' : '' }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="grid gap-10 lg:grid-cols-2">
            <section>
                <h2 class="bagian-judul">Menunggu nilai paling lama</h2>
                <ul class="daftar mt-3">
                    @forelse ($ungraded as $submission)
                        <li>
                            <div class="min-w-0">
                                <a href="{{ route('teacher.assignments.submissions.index', $submission->assignment) }}" class="font-semibold underline-offset-4 hover:underline">{{ $submission->student->name }}</a>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $submission->assignment->title }}, {{ $submission->assignment->schoolClass->name }}</p>
                            </div>
                            <p class="text-sm">{{ $submission->submitted_at->format('d/m/Y H.i') }}{{ $submission->isLate() ? ', terlambat' : '' }}</p>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Tidak ada kiriman yang menunggu.</li>
                    @endforelse
                </ul>
            </section>

            <section>
                <h2 class="bagian-judul">Tugas yang sedang berjalan</h2>
                <ul class="daftar mt-3">
                    @forelse ($assignments as $assignment)
                        <li data-tugas>
                            <div class="min-w-0">
                                <a href="{{ route('teacher.assignments.submissions.index', $assignment) }}" class="font-semibold underline-offset-4 hover:underline">{{ $assignment->title }}</a>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $assignment->schoolClass->name }}. {{ $assignment->submissions_count }} dari {{ $assignment->schoolClass->students_count }} siswa sudah mengumpulkan.</p>
                            </div>
                            <p class="sisa"><x-icon name="alarm-clock" />
                                <time datetime="{{ $assignment->deadline->toIso8601String() }}" data-deadline="{{ $assignment->deadline->getTimestamp() }}">{{ $assignment->deadline->format('d/m/Y H.i') }}</time>
                            </p>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Tidak ada tugas dengan deadline mendatang.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <x-impor-csv id="impor-nilai" title="Nilai tugas lewat CSV" route="teacher.grades.import" :columns="[
            'assignment_id' => 'Sudah terisi. Jangan diubah, ini penanda tugasnya.',
            'student_id' => 'Sudah terisi. Jangan diubah, ini penanda siswanya.',
            'grade' => 'Angka bulat 0 sampai 100. Kosongkan kalau belum mau dinilai.',
            'feedback' => 'Boleh kosong, maksimal 1000 karakter.',
        ]">
            <x-slot:unduh>
                <form method="GET" action="{{ route('teacher.grades.import.template') }}" class="flex w-full flex-wrap items-end gap-3">
                    <div class="min-w-0 flex-1 basis-64">
                        <flux:select name="assignment" label="Tugas yang akan dinilai">
                            <option value="">Semua yang belum dinilai ({{ $ungradedCount }} kiriman)</option>
                            @foreach ($gradable as $assignment)
                                <option value="{{ $assignment->id }}">{{ $assignment->title }}, {{ $assignment->schoolClass->name }} ({{ $assignment->ungraded_count }} dari {{ $assignment->submissions_count }} belum dinilai)</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:button type="submit">Unduh template</flux:button>
                </form>
            </x-slot:unduh>
            <p class="mt-3 max-w-[75ch] text-zinc-600 dark:text-zinc-300">Template hanya memuat siswa yang sudah mengumpulkan. Kolom assignment dan name cuma untuk memudahkan membaca. Nilai yang sudah ada akan diganti dengan isi berkas.</p>
        </x-impor-csv>

        <section>
            <h2 class="bagian-judul">Kelas yang diampu</h2>
            <ul class="daftar mt-3">
                @forelse ($classes as $class)
                    <li>
                        <div>
                            <a href="{{ route('teacher.classes.show', $class) }}" class="font-semibold underline-offset-4 hover:underline">{{ $class->name }}</a>
                            <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $class->students_count }} siswa, {{ $class->quizzes_count }} kuis</p>
                        </div>
                        <div class="flex gap-2">
                            <flux:button size="sm" variant="ghost" :href="route('teacher.classes.quizzes.index', $class)">Kuis</flux:button>
                            <flux:button size="sm" variant="ghost" :href="route('classes.leaderboard', $class)">Leaderboard</flux:button>
                        </div>
                    </li>
                @empty
                    <li class="text-zinc-600 dark:text-zinc-300">Belum ada kelas. Admin sekolah yang membuat kelas dan menunjuk gurunya.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts::app>
