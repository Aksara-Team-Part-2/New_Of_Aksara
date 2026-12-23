<x-layouts::app :title="'Rapor nilai'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Rapor nilai</flux:heading>
            </div>
            
        </div>

        <x-flash />

        @forelse ($classes as $class)
            <flux:heading size="lg">{{ $class->name }}</flux:heading>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-neutral-200 dark:border-neutral-700">
                        <tr><th class="py-2 pe-4">Penilaian</th><th class="py-2 pe-4">Nilai</th><th class="py-2 pe-4">Feedback</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($class->assignments as $assignment)
                            <tr><td class="py-2 pe-4">Tugas: {{ $assignment->title }}</td><td class="py-2 pe-4">{{ $assignment->submissions->first()?->grade ?? '-' }}</td><td class="py-2 pe-4">{{ $assignment->submissions->first()?->feedback }}</td></tr>
                        @endforeach
                        @foreach ($class->quizzes as $quiz)
                            <tr><td class="py-2 pe-4">Kuis: {{ $quiz->title }}</td><td class="py-2 pe-4">{{ $quiz->attempts->first()?->score ?? '-' }}</td><td class="py-2 pe-4"></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <p class="text-neutral-500">Kamu belum terdaftar di kelas.</p>
        @endforelse
    </div>
</x-layouts::app>
