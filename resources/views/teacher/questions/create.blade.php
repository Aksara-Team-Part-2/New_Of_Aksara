<x-layouts::app title="Tambah soal">
    <div class="flex max-w-2xl flex-col gap-4">
        <div>
            <flux:heading size="xl">Tambah soal</flux:heading>
            <flux:text>{{ $quiz->title }}</flux:text>
        </div>

        <form method="POST" action="{{ route('teacher.quizzes.questions.store', $quiz) }}" class="flex flex-col gap-4">
            @csrf
            @include('teacher.questions.form', ['question' => null])

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('teacher.quizzes.show', $quiz)">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
