<x-layouts::app :title="$schoolClass->name">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ $schoolClass->name }}</flux:heading>
                <flux:text>{{ $schoolClass->students_count }} siswa</flux:text>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('teacher.classes.recap', $schoolClass)">Rekap nilai</flux:button>
                <flux:button :href="route('teacher.classes.needs-attention', $schoolClass)">Perlu perhatian</flux:button>
                <flux:button :href="route('classes.leaderboard', $schoolClass)">Leaderboard</flux:button>
            </div>
        </div>

        <x-flash />

        <div class="grid items-start gap-4 lg:grid-cols-[1.3fr_1fr]">
            <div class="flex flex-col gap-4">
                <x-bagian-kelas title="Tugas" :total="$schoolClass->assignments_count" :href="route('teacher.classes.assignments.index', $schoolClass)">
                    <x-slot:action><flux:button size="sm" variant="primary" :href="route('teacher.classes.assignments.create', $schoolClass)">Buat tugas</flux:button></x-slot:action>
                    @forelse ($assignments as $assignment)
                        <li>
                            <div class="min-w-0">
                                <a href="{{ route('teacher.assignments.show', $assignment) }}" class="font-semibold underline-offset-4 hover:underline">{{ $assignment->title }}</a>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">Deadline {{ $assignment->deadline->format('d/m/Y H.i') }}. {{ $assignment->submissions_count }} dari {{ $schoolClass->students_count }} siswa mengumpulkan.</p>
                            </div>
                            <flux:button size="sm" :href="route('teacher.assignments.submissions.index', $assignment)" aria-label="Nilai kiriman {{ $assignment->title }}">
                                {{ $assignment->ungraded_count > 0 ? "Nilai ({$assignment->ungraded_count})" : 'Lihat kiriman' }}
                            </flux:button>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Belum ada tugas.</li>
                    @endforelse
                </x-bagian-kelas>

                <x-bagian-kelas title="Materi" :total="$schoolClass->materials_count" :href="route('teacher.classes.materials.index', $schoolClass)">
                    <x-slot:action><flux:button size="sm" variant="primary" :href="route('teacher.classes.materials.create', $schoolClass)">Unggah materi</flux:button></x-slot:action>
                    @forelse ($materials as $material)
                        <li>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $material->title }}</p>
                                @if ($material->description)
                                    <p class="line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $material->description }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-3 text-sm">
                                <a href="{{ route('teacher.materials.show', $material) }}" class="underline" aria-label="Unduh materi {{ $material->title }}">Unduh</a>
                                <a href="{{ route('teacher.materials.edit', $material) }}" class="underline" aria-label="Ubah materi {{ $material->title }}">Ubah</a>
                            </div>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Belum ada materi.</li>
                    @endforelse
                </x-bagian-kelas>
            </div>

            <div class="flex flex-col gap-4">
                <x-bagian-kelas class="petak-lembar" title="Kuis" :total="$schoolClass->quizzes_count" :href="route('teacher.classes.quizzes.index', $schoolClass)">
                    <x-slot:action><flux:button size="sm" variant="primary" :href="route('teacher.classes.quizzes.create', $schoolClass)">Buat kuis</flux:button></x-slot:action>
                    @forelse ($quizzes as $quiz)
                        <li>
                            <div class="min-w-0">
                                <a href="{{ route('teacher.quizzes.show', $quiz) }}" class="font-semibold underline-offset-4 hover:underline">{{ $quiz->title }}</a>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $quiz->questions_count }} soal, {{ $quiz->duration_minutes }} menit</p>
                            </div>
                            <a href="{{ route('teacher.quizzes.results', $quiz) }}" class="text-sm underline" aria-label="Hasil kuis {{ $quiz->title }}">Hasil</a>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Belum ada kuis.</li>
                    @endforelse
                </x-bagian-kelas>

                <x-schedule-list :schedules="$schoolClass->schedules" editable />

                <x-bagian-kelas title="Siswa" :total="$schoolClass->students_count" :href="route('teacher.classes.students', $schoolClass)">
                    @forelse ($students as $student)
                        <li>
                            <p class="font-semibold">{{ $student->name }}</p>
                            <p class="break-all text-sm text-zinc-600 dark:text-zinc-300">{{ $student->email }}</p>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Belum ada siswa. Admin sekolah yang mendaftarkan siswa ke kelas.</li>
                    @endforelse
                </x-bagian-kelas>
            </div>
        </div>
    </div>
</x-layouts::app>
