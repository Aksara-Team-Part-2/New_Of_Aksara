<x-layouts::app title="Ubah kuis">
    <div class="flex max-w-xl flex-col gap-4">
        <flux:heading size="xl">Ubah kuis</flux:heading>

        <form method="POST" action="{{ route('teacher.quizzes.update', $quiz) }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            @include('teacher.quizzes.form')

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('teacher.quizzes.show', $quiz)">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
