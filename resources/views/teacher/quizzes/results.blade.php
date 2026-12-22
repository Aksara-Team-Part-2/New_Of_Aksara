<x-layouts::app :title="'Hasil - '.$quiz->title">
    <div class="flex flex-col gap-4">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">Hasil kuis: {{ $quiz->title }}</flux:heading>
                <flux:text>{{ $quiz->schoolClass->name }} · batas tuntas {{ $quiz->passing_score }}</flux:text>
            </div>
            <flux:button :href="route('teacher.quizzes.show', $quiz)">Kembali</flux:button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr>
                        <th class="py-2 pe-4">Siswa</th>
                        <th class="py-2 pe-4">Status</th>
                        <th class="py-2 pe-4">Skor</th>
                        <th class="py-2">Waktu selesai</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        @php($attempt = $attempts->get($student->id))
                        <tr class="border-b border-neutral-100 dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $student->name }}</td>
                            <td class="py-2 pe-4">
                                @if ($attempt === null)
                                    Belum mengerjakan
                                @elseif (! $attempt->isFinished())
                                    Sedang mengerjakan
                                @else
                                    {{ $attempt->isPassed() ? 'Tuntas' : 'Belum tuntas' }}
                                @endif
                            </td>
                            <td class="py-2 pe-4">{{ $attempt?->score ?? '-' }}</td>
                            <td class="py-2">{{ $attempt?->submitted_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-neutral-500">Belum ada siswa di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
