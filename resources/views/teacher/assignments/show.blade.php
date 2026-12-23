<x-layouts::app :title="$assignment->title">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ $assignment->title }}</flux:heading>
                <flux:text>Deadline: {{ $assignment->deadline->format('d/m/Y H:i') }}</flux:text>
            </div>
            
        </div>

        <x-flash />

        <p class="whitespace-pre-line text-sm">{{ $assignment->description }}</p>
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <flux:button variant="primary" :href="route('teacher.assignments.submissions.index', $assignment)">Lihat kiriman</flux:button>
            <flux:button :href="route('teacher.assignments.edit', $assignment)">Ubah</flux:button>
            <x-confirm-delete name="hapus-tugas" :action="route('teacher.assignments.destroy', $assignment)" message="Semua kiriman dan XP dari tugas ini ikut terhapus." />
        </div>
    </div>
</x-layouts::app>
