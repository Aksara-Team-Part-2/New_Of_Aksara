<x-layouts::app title="Dashboard">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-10">
        <x-flash />

        <section class="papan grid gap-8 p-6 sm:p-8 lg:grid-cols-[1.3fr_1fr]">
            <div>
                <h1 class="text-xl font-bold">Halo, {{ $student->name }}</h1>
                <p class="mt-5 flex items-baseline gap-3">
                    <span class="papan-angka" data-count="{{ $totalPoints }}">{{ number_format($totalPoints, 0, ',', '.') }}</span>
                    <span class="text-2xl font-bold">XP</span>
                </p>

                @if ($nextBadge)
                    <div class="mt-6 max-w-md">
                        <div class="kemajuan" role="progressbar" aria-label="XP menuju badge {{ $nextBadge->name }}"
                            aria-valuemin="0" aria-valuemax="{{ $nextBadge->requirement_value }}" aria-valuenow="{{ $totalPoints }}">
                            <span style="width: {{ round($totalPoints / $nextBadge->requirement_value * 100) }}%"></span>
                        </div>
                        <p class="mt-3 text-white/85">{{ $nextBadge->requirement_value - $totalPoints }} XP lagi untuk badge {{ $nextBadge->name }}.</p>
                    </div>
                @endif
            </div>

            <div>
                @if ($latestBadges->isNotEmpty())
                    <h2 class="bagian-judul">Badge terbaru</h2>
                    <ul class="mt-4 flex flex-wrap gap-4">
                        @foreach ($latestBadges as $badge)
                            <li class="flex w-20 flex-col items-center gap-2 text-center text-sm"><x-badge-icon :badge="$badge" /> {{ $badge->name }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="max-w-[36ch] text-white/85">Belum ada badge. Kumpulkan satu tugas atau selesaikan satu kuis untuk mulai mengisi XP.</p>
                @endif
                <a href="{{ route('student.achievements.index') }}" class="mt-5 inline-block font-semibold underline underline-offset-4">Lihat semua pencapaian</a>
            </div>
        </section>

        <div class="grid gap-10 lg:grid-cols-[1.4fr_1fr]">
            <section>
                <h2 class="bagian-judul">Tugas yang belum dikumpulkan</h2>
                <ul class="daftar mt-3">
                    @forelse ($assignments as $assignment)
                        <li data-tugas>
                            <div class="min-w-0">
                                <a href="{{ route('student.assignments.show', $assignment) }}" class="font-semibold underline-offset-4 hover:underline">{{ $assignment->title }}</a>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $assignment->schoolClass->name }}. Dikumpulkan sekarang dapat {{ $pointsNow[$assignment->id] }} XP.</p>
                            </div>
                            <p class="sisa"><x-icon name="alarm-clock" />
                                <time datetime="{{ $assignment->deadline->toIso8601String() }}" data-deadline="{{ $assignment->deadline->getTimestamp() }}">{{ $assignment->deadline->format('d/m/Y H.i') }}</time>
                            </p>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Tidak ada tugas yang menunggu.</li>
                    @endforelse
                </ul>
                @if ($overdueCount > 0)
                    <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-300">{{ $overdueCount }} tugas sudah lewat deadline. Masih bisa dikumpulkan dan mendapat {{ config('aksara.xp.late') }} XP.</p>
                @endif
            </section>

            <section>
                <h2 class="bagian-judul">Kuis yang bisa dikerjakan</h2>
                <ul class="daftar mt-3">
                    @forelse ($quizzes as $quiz)
                        <li>
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $quiz->title }}</p>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $quiz->schoolClass->name }}. {{ $quiz->questions_count }} soal, {{ $quiz->duration_minutes }} menit.</p>
                            </div>
                            <flux:button size="sm" :href="route('student.classes.quizzes.index', $quiz->schoolClass)" aria-label="Buka kuis {{ $quiz->title }}">Buka</flux:button>
                        </li>
                    @empty
                        <li class="text-zinc-600 dark:text-zinc-300">Semua kuis sudah selesai.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <section>
            <h2 class="bagian-judul">Kelasmu</h2>
            <ul class="daftar mt-3">
                @forelse ($classes as $class)
                    <li>
                        <div>
                            <a href="{{ route('student.classes.show', $class) }}" class="font-semibold underline-offset-4 hover:underline">{{ $class->name }}</a>
                            <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $class->teacher->name }}</p>
                        </div>
                        <div class="flex gap-2">
                            <flux:button size="sm" variant="ghost" :href="route('student.classes.quizzes.index', $class)">Kuis</flux:button>
                            @if ($class->leaderboard_enabled)
                                <flux:button size="sm" variant="ghost" :href="route('classes.leaderboard', $class)">Leaderboard</flux:button>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="text-zinc-600 dark:text-zinc-300">Kamu belum terdaftar di kelas mana pun. Hubungi guru atau admin sekolah.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts::app>
