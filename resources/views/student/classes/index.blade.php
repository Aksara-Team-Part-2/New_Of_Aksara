<x-layouts::app :title="'Kelas saya'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Kelas saya</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Kelas</th><th class="py-2 pe-4">Guru</th></tr>
                </thead>
                <tbody>
                    @forelse ($classes as $class)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4"><a href="{{ route('student.classes.show', $class) }}" class="underline">{{ $class->name }}</a></td>
                            <td class="py-2 pe-4">{{ $class->teacher->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-6 text-center text-neutral-500">Kamu belum terdaftar di kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
