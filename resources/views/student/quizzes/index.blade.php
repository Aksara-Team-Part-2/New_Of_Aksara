<x-layouts::app :title="'Kuis - '.$schoolClass->name">
    <div class="flex flex-col gap-4">
        <div>
            <flux:heading size="xl">Kuis</flux:heading>
            <flux:text>{{ $schoolClass->name }}</flux:text>
        </div>

        <x-flash />

        <div class="flex flex-col gap-3">
            @forelse ($quizzes as $quiz)
                @php($attempt = $attempts->get($quiz->id))
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-neutral-200 p-4 dark:border-neutral-700">
                    <div>
                        <p class="font-medium">{{ $quiz->title }}</p>
                        <p class="text-sm text-neutral-500">
                            {{ $quiz->questions_count }} soal · {{ $quiz->duration_minutes }} menit · batas tuntas {{ $quiz->passing_score }}
                        </p>
                    </div>

                    @if ($attempt === null)
                        <form method="POST" action="{{ route('student.quizzes.attempts.start', $quiz) }}"
                            onsubmit="return confirm('Waktu mulai dihitung setelah kamu menekan Mulai. Lanjutkan?')">
                            @csrf
                            <flux:button type="submit" variant="primary">Mulai</flux:button>
                        </form>
                    @elseif ($attempt->isFinished())
                        <a href="{{ route('student.attempts.show', $attempt) }}" class="text-sm underline">
                            Selesai · skor {{ $attempt->score }}
                        </a>
                    @else
                        <flux:button :href="route('student.attempts.show', $attempt)">Lanjutkan</flux:button>
                    @endif
                </div>
            @empty
                <p class="text-neutral-500">Belum ada kuis di kelas ini.</p>
            @endforelse
        </div>
    </div>
</x-layouts::app>
