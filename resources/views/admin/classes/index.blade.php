<x-layouts::app :title="'Kelas'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Kelas</flux:heading>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('admin.dashboard').'#impor-kelas'">Unggah CSV</flux:button>
                <flux:button variant="primary" :href="route('admin.classes.create')">Buat kelas</flux:button>
            </div>
        </div>

        <x-flash />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Nama</th><th class="py-2 pe-4">Guru</th><th class="py-2 pe-4">Siswa</th><th class="py-2 pe-4"></th></tr>
                </thead>
                <tbody>
                    @forelse ($classes as $class)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $class->name }}</td>
                            <td class="py-2 pe-4">{{ $class->teacher->name }}</td>
                            <td class="py-2 pe-4">{{ $class->students_count }}</td>
                            <td class="py-2 pe-4"><a href="{{ route('admin.classes.show', $class) }}" class="underline">Kelola</a> · <a href="{{ route('admin.classes.edit', $class) }}" class="underline">Ubah</a> · <x-confirm-delete :name="'hapus-kelas-'.$class->id" :action="route('admin.classes.destroy', $class)" message="Materi, tugas, kuis, kiriman, dan XP kelas ini ikut terhapus." /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-neutral-500">Belum ada kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
