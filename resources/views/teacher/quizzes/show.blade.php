<x-layouts::app :title="$quiz->title">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ $quiz->title }}</flux:heading>
                <flux:text>
                    {{ $quiz->schoolClass->name }} · {{ $quiz->duration_minutes }} menit · batas tuntas {{ $quiz->passing_score }}
                </flux:text>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('teacher.classes.quizzes.index', $quiz->schoolClass)">Kembali</flux:button>
                <flux:button :href="route('teacher.quizzes.results', $quiz)">Hasil</flux:button>
                <flux:button :href="route('teacher.quizzes.edit', $quiz)">Ubah kuis</flux:button>

                <flux:modal.trigger name="hapus-kuis">
                    <flux:button variant="danger">Hapus kuis</flux:button>
                </flux:modal.trigger>
            </div>
        </div>

        <x-flash />

        @if ($locked)
            <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200">
                Kuis ini sudah dikerjakan siswa, jadi soal dan durasinya tidak bisa diubah lagi.
            </div>
        @else
            <div>
                <flux:button variant="primary" :href="route('teacher.quizzes.questions.create', $quiz)">Tambah soal</flux:button>
            </div>
        @endif

        <ol class="flex flex-col gap-3">
            @forelse ($quiz->questions as $question)
                <li class="rounded-lg border border-neutral-200 p-4 dark:border-neutral-700">
                    <p class="font-medium">{{ $loop->iteration }}. {{ $question->question }}</p>
                    <ul class="mt-2 grid gap-1 text-sm sm:grid-cols-2">
                        @foreach (\App\Models\QuizQuestion::CHOICES as $choice)
                            <li @class(['font-semibold text-green-700 dark:text-green-400' => $question->answer === $choice])>
                                {{ $choice }}. {{ $question->{'option_'.strtolower($choice)} }}
                            </li>
                        @endforeach
                    </ul>

                    @unless ($locked)
                        <div class="mt-3 flex gap-3 text-sm">
                            <a href="{{ route('teacher.questions.edit', $question) }}" class="underline">Ubah</a>
                            <form method="POST" action="{{ route('teacher.questions.destroy', $question) }}"
                                onsubmit="return confirm('Hapus soal ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 underline">Hapus</button>
                            </form>
                        </div>
                    @endunless
                </li>
            @empty
                <li class="text-neutral-500">Belum ada soal. Siswa belum bisa memulai kuis tanpa soal.</li>
            @endforelse
        </ol>
    </div>

    <flux:modal name="hapus-kuis" class="max-w-md">
        <form method="POST" action="{{ route('teacher.quizzes.destroy', $quiz) }}" class="flex flex-col gap-4">
            @csrf
            @method('DELETE')
            <flux:heading size="lg">Hapus kuis ini?</flux:heading>
            <flux:text>Semua soal, pengerjaan siswa, dan XP dari kuis ini ikut terhapus.</flux:text>
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button>Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="danger">Hapus</flux:button>
            </div>
        </form>
    </flux:modal>
</x-layouts::app>
