<x-layouts::app title="Buat kuis">
    <div class="flex max-w-xl flex-col gap-4">
        <div>
            <flux:heading size="xl">Buat kuis</flux:heading>
            <flux:text>{{ $schoolClass->name }}</flux:text>
        </div>

        <form method="POST" action="{{ route('teacher.classes.quizzes.store', $schoolClass) }}" class="flex flex-col gap-4">
            @csrf
            @include('teacher.quizzes.form', ['quiz' => null])

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('teacher.classes.quizzes.index', $schoolClass)">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
