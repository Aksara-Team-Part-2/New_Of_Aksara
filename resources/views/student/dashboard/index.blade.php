<x-layouts::app :title="'Dashboard siswa'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Dashboard siswa</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <x-gamification-summary :user="$user" />

        <flux:heading>Tugas belum dikumpulkan</flux:heading>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Tugas</th><th class="py-2 pe-4">Kelas</th><th class="py-2 pe-4">Deadline</th></tr>
                </thead>
                <tbody>
                    @forelse ($pending as $assignment)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4"><a href="{{ route('student.assignments.show', $assignment) }}" class="underline">{{ $assignment->title }}</a></td>
                            <td class="py-2 pe-4">{{ $assignment->schoolClass->name }}</td>
                            <td class="py-2 pe-4">{{ $assignment->deadline->format('d/m/Y H:i') }}{{ $assignment->isPastDeadline() ? ' (lewat)' : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-neutral-500">Semua tugas sudah dikumpulkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
