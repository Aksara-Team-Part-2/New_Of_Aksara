<x-layouts::app :title="'Materi'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Materi</flux:heading>
                <flux:text>{{ $schoolClass->name }}</flux:text>
            </div>
            <flux:button variant="primary" :href="route('teacher.classes.materials.create', $schoolClass)">Unggah materi</flux:button>
        </div>

        <x-flash />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Judul</th><th class="py-2 pe-4">Deskripsi</th><th class="py-2 pe-4"></th></tr>
                </thead>
                <tbody>
                    @forelse ($materials as $material)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $material->title }}</td>
                            <td class="py-2 pe-4">{{ $material->description }}</td>
                            <td class="py-2 pe-4"><a href="{{ route('teacher.materials.show', $material) }}" data-unduh class="underline">Unduh</a> · <a href="{{ route('teacher.materials.edit', $material) }}" class="underline">Ubah</a> · <x-confirm-delete :name="'hapus-materi-'.$material->id" :action="route('teacher.materials.destroy', $material)" message="Materi dan berkasnya akan dihapus." /></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-neutral-500">Belum ada materi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
