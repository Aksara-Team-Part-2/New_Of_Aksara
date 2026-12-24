<x-layouts::app title="Rekap nilai">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Rekap nilai</flux:heading>
                <flux:text>{{ $schoolClass->name }}</flux:text>
            </div>
            <flux:button variant="primary" :href="route('teacher.classes.recap.export', $schoolClass)" data-unduh>Unduh Excel</flux:button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr>
                        <th class="py-2 pe-4">Nama</th>
                        @foreach ($assignments as $assignment)
                            <th class="py-2 pe-4">Tugas: {{ $assignment->title }}</th>
                        @endforeach
                        @foreach ($quizzes as $quiz)
                            <th class="py-2 pe-4">Kuis: {{ $quiz->title }}</th>
                        @endforeach
                        <th class="py-2 pe-4">Rata-rata tugas</th>
                        <th class="py-2 pe-4">Rata-rata kuis</th>
                        <th class="py-2 pe-4">Tepat / Terlambat / Kosong</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-b border-neutral-100 dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $row['student']->name }}</td>
                            @foreach ($assignments as $assignment)
                                <td class="py-2 pe-4">{{ $row['grades'][$assignment->id] ?? '-' }}</td>
                            @endforeach
                            @foreach ($quizzes as $quiz)
                                <td class="py-2 pe-4">{{ $row['scores'][$quiz->id] ?? '-' }}</td>
                            @endforeach
                            <td class="py-2 pe-4">{{ $row['assignment_average'] ?? '-' }}</td>
                            <td class="py-2 pe-4">{{ $row['quiz_average'] ?? '-' }}</td>
                            <td class="py-2 pe-4">{{ $row['on_time'] }} / {{ $row['late'] }} / {{ $row['missing'] }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-6 text-neutral-500">Belum ada siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
