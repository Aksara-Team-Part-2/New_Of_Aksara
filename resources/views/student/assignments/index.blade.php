<x-layouts::app :title="'Tugas'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Tugas</flux:heading>
                <flux:text>{{ $schoolClass->name }}</flux:text>
            </div>
            
        </div>

        <x-flash />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Judul</th><th class="py-2 pe-4">Deadline</th><th class="py-2 pe-4">Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4"><a href="{{ route('student.assignments.show', $assignment) }}" class="underline">{{ $assignment->title }}</a></td>
                            <td class="py-2 pe-4">{{ $assignment->deadline->format('d/m/Y H:i') }}</td>
                            <td class="py-2 pe-4">{{ $assignment->submissions->isEmpty() ? 'Belum dikumpulkan' : 'Sudah dikumpulkan' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-neutral-500">Belum ada tugas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
