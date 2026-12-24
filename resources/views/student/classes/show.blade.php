<x-layouts::app :title="$schoolClass->name">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ $schoolClass->name }}</flux:heading>
                <flux:text>Guru: {{ $schoolClass->teacher->name }}</flux:text>
            </div>
            @can('viewLeaderboard', $schoolClass)
                <flux:button :href="route('classes.leaderboard', $schoolClass)">Leaderboard</flux:button>
            @endcan
        </div>

        <x-flash />

        <div class="grid items-start gap-4 lg:grid-cols-[1.3fr_1fr]">
            <div class="flex flex-col gap-4">
                <x-bagian-kelas title="Tugas" :total="$schoolClass->assignments_count" :href="route('student.classes.assignments.index', $schoolClass)">
                    @forelse ($assignments as $assignment)
                        @php($submission = $assignment->submissions->first())
                        <li>
                            <div class="min-w-0">
                                <a href="{{ route('student.assignments.show', $assignment) }}" class="font-semibold underline-offset-4 hover:underline">{{ $assignment->title }}</a>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">Deadline {{ $assignment->deadline->format('d/m/Y H.i') }}</p>
                            </div>
                            @if ($submission === null)
                                <flux:button size="sm" variant="primary" :href="route('student.assignments.show', $assignment)" aria-label="Kumpulkan {{ $assignment->title }}, dapat {{ $pointsNow[$assignment->id] }} XP">
                                    Kumpulkan, +{{ $pointsNow[$assignment->id] }} XP
                                </flux:button>
                            @else
                                <p class="text-sm font-semibold">{{ $submission->isGraded() ? 'Nilai '.$submission->grade : 'Menunggu nilai' }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Belum ada tugas.</li>
                    @endforelse
                </x-bagian-kelas>

                <x-bagian-kelas title="Materi" :total="$schoolClass->materials_count" :href="route('student.classes.materials.index', $schoolClass)">
                    @forelse ($materials as $material)
                        <li>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $material->title }}</p>
                                @if ($material->description)
                                    <p class="line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $material->description }}</p>
                                @endif
                            </div>
                            <flux:button size="sm" :href="route('student.materials.download', $material)" aria-label="Unduh materi {{ $material->title }}">Unduh</flux:button>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Belum ada materi.</li>
                    @endforelse
                </x-bagian-kelas>
            </div>

            <div class="flex flex-col gap-4">
                <x-bagian-kelas class="petak-lembar" title="Kuis" :total="$schoolClass->quizzes_count" :href="route('student.classes.quizzes.index', $schoolClass)">
                    @forelse ($quizzes as $quiz)
                        <li>
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $quiz->title }}</p>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $quiz->questions_count }} soal, {{ $quiz->duration_minutes }} menit, batas tuntas {{ $quiz->passing_score }}</p>
                            </div>
                            <x-quiz-action :quiz="$quiz" :attempt="$attempts->get($quiz->id)" />
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Belum ada kuis.</li>
                    @endforelse
                </x-bagian-kelas>

                <x-schedule-list :schedules="$schoolClass->schedules" />
            </div>
        </div>
    </div>
</x-layouts::app>
