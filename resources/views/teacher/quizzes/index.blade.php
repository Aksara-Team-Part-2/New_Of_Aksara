<x-layouts::app :title="'Kuis - '.$schoolClass->name">
    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Kuis</flux:heading>
                <flux:text>{{ $schoolClass->name }}</flux:text>
            </div>
            <flux:button variant="primary" :href="route('teacher.classes.quizzes.create', $schoolClass)">Buat kuis</flux:button>
        </div>

        <x-flash />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr>
                        <th class="py-2 pe-4">Judul</th>
                        <th class="py-2 pe-4">Durasi</th>
                        <th class="py-2 pe-4">Batas tuntas</th>
                        <th class="py-2 pe-4">Soal</th>
                        <th class="py-2 pe-4">Dikerjakan</th>
                        <th class="py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($quizzes as $quiz)
                        <tr class="border-b border-neutral-100 dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $quiz->title }}</td>
                            <td class="py-2 pe-4">{{ $quiz->duration_minutes }} menit</td>
                            <td class="py-2 pe-4">{{ $quiz->passing_score }}</td>
                            <td class="py-2 pe-4">{{ $quiz->questions_count }}</td>
                            <td class="py-2 pe-4">{{ $quiz->attempts_count }} siswa</td>
                            <td class="py-2 text-end">
                                <a href="{{ route('teacher.quizzes.show', $quiz) }}" class="underline">Kelola</a>
                                <span class="mx-1">·</span>
                                <a href="{{ route('teacher.quizzes.results', $quiz) }}" class="underline">Hasil</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-neutral-500">Belum ada kuis di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
