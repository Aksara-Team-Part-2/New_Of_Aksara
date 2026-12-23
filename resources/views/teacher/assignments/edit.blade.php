<x-layouts::app :title="'Ubah tugas'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Ubah tugas</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <form method="POST" action="{{ route('teacher.assignments.update', $assignment) }}" class="flex max-w-xl flex-col gap-4">
            @csrf
            @method('PUT')
            @include('teacher.assignments.form')
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('teacher.assignments.show', $assignment)">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
