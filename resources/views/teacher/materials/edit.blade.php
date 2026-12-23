<x-layouts::app :title="'Ubah materi'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Ubah materi</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <form method="POST" action="{{ route('teacher.materials.update', $material) }}" class="flex max-w-xl flex-col gap-4">
            @csrf
            @method('PUT')
            @include('teacher.materials.form')
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('teacher.classes.materials.index', $material->class_id)">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
