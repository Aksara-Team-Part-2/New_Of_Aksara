<x-layouts::app :title="'Siswa perlu perhatian'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Siswa perlu perhatian</flux:heading>
                <flux:text>{{ $schoolClass->name }} · minimal {{ config('aksara.attention.min_problem_assignments') }} tugas bermasalah dalam {{ config('aksara.attention.window_days') }} hari terakhir</flux:text>
            </div>
            
        </div>

        <x-flash />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Nama</th><th class="py-2 pe-4">Terlambat</th><th class="py-2 pe-4">Tidak mengumpulkan</th></tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $student->name }}</td>
                            <td class="py-2 pe-4">{{ $student->late_count }}</td>
                            <td class="py-2 pe-4">{{ $student->missing_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-neutral-500">Tidak ada siswa yang perlu perhatian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
