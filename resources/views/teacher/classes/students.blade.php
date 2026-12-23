<x-layouts::app :title="'Daftar siswa'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Daftar siswa</flux:heading>
                <flux:text>{{ $schoolClass->name }}</flux:text>
            </div>
            
        </div>

        <x-flash />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">ID</th><th class="py-2 pe-4">Nama</th><th class="py-2 pe-4">Email</th></tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $student->id }}</td>
                            <td class="py-2 pe-4">{{ $student->name }}</td>
                            <td class="py-2 pe-4">{{ $student->email }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-neutral-500">Belum ada siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
