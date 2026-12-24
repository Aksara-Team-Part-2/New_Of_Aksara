<x-layouts::app :title="'Kuis - '.$schoolClass->name">
    <div class="flex flex-col gap-4">
        <div>
            <flux:heading size="xl">Kuis</flux:heading>
            <flux:text>{{ $schoolClass->name }}</flux:text>
        </div>

        <x-flash />

        <div class="flex flex-col gap-3">
            @forelse ($quizzes as $quiz)
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-neutral-200 p-4 dark:border-neutral-700">
                    <div>
                        <p class="font-medium">{{ $quiz->title }}</p>
                        <p class="text-sm text-neutral-500">
                            {{ $quiz->questions_count }} soal · {{ $quiz->duration_minutes }} menit · batas tuntas {{ $quiz->passing_score }}
                        </p>
                    </div>

                    <x-quiz-action :quiz="$quiz" :attempt="$attempts->get($quiz->id)" />
                </div>
            @empty
                <p class="text-neutral-500">Belum ada kuis di kelas ini.</p>
            @endforelse
        </div>
    </div>
</x-layouts::app>
