<x-layouts::app :title="'Dashboard guru'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Dashboard guru</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <flux:text>Kelas diampu</flux:text>
                <p class="text-3xl font-semibold">{{ $classes->count() }}</p>
            </div>
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <flux:text>Siswa</flux:text>
                <p class="text-3xl font-semibold">{{ $classes->sum('students_count') }}</p>
            </div>
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <flux:text>Kiriman belum dinilai</flux:text>
                <p class="text-3xl font-semibold">{{ $ungradedCount }}</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Kelas</th><th class="py-2 pe-4">Siswa</th><th class="py-2 pe-4">Tugas</th></tr>
                </thead>
                <tbody>
                    @forelse ($classes as $class)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4"><a href="{{ route('teacher.classes.show', $class) }}" class="underline">{{ $class->name }}</a></td>
                            <td class="py-2 pe-4">{{ $class->students_count }}</td>
                            <td class="py-2 pe-4">{{ $class->assignments_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-neutral-500">Belum ada kelas yang diampu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
