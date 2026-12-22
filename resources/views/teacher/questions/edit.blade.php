<x-layouts::app title="Ubah soal">
    <div class="flex max-w-2xl flex-col gap-4">
        <div>
            <flux:heading size="xl">Ubah soal</flux:heading>
            <flux:text>{{ $question->quiz->title }}</flux:text>
        </div>

        <form method="POST" action="{{ route('teacher.questions.update', $question) }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            @include('teacher.questions.form')

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('teacher.quizzes.show', $question->quiz)">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
