<x-layouts::app :title="'Buat tugas'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Buat tugas</flux:heading>
                <flux:text>{{ $schoolClass->name }}</flux:text>
            </div>
            
        </div>

        <x-flash />

        <form method="POST" action="{{ route('teacher.classes.assignments.store', $schoolClass) }}" class="flex max-w-xl flex-col gap-4">
            @csrf
            @include('teacher.assignments.form', ['assignment' => null])
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('teacher.classes.assignments.index', $schoolClass)">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
