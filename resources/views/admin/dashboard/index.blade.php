<x-layouts::app :title="'Dashboard admin'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Dashboard admin</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <flux:text>Guru</flux:text>
                <p class="text-3xl font-semibold">{{ $teacherCount }}</p>
            </div>
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <flux:text>Siswa</flux:text>
                <p class="text-3xl font-semibold">{{ $studentCount }}</p>
            </div>
            <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                <flux:text>Kelas</flux:text>
                <p class="text-3xl font-semibold">{{ $classCount }}</p>
            </div>
        </div>
    </div>
</x-layouts::app>
