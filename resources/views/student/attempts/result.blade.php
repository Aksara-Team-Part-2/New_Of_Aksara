<x-layouts::app :title="'Hasil - '.$attempt->quiz->title">
    <div class="flex max-w-xl flex-col gap-4">
        <flux:heading size="xl">Hasil kuis</flux:heading>

        <x-flash />

        <div class="rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
            <p class="text-sm text-neutral-500">{{ $attempt->quiz->title }}</p>
            <p class="mt-2 text-5xl font-semibold">{{ $attempt->score }}</p>
            <p @class(['mt-2 font-medium', 'text-green-700 dark:text-green-400' => $attempt->isPassed(), 'text-red-700 dark:text-red-400' => ! $attempt->isPassed()])>
                {{ $attempt->isPassed() ? 'Tuntas' : 'Belum tuntas' }} (batas tuntas {{ $attempt->quiz->passing_score }})
            </p>
            <p class="mt-1 text-sm text-neutral-500">Selesai {{ $attempt->submitted_at?->format('d/m/Y H:i') }}</p>
        </div>

        <div>
            <flux:button :href="route('student.classes.quizzes.index', $attempt->quiz->schoolClass)">Kembali ke daftar kuis</flux:button>
        </div>
    </div>
</x-layouts::app>
