<x-layouts::app :title="'Jadwal kelas'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Jadwal kelas</flux:heading>
            </div>
            <flux:button variant="primary" :href="route('admin.schedules.create')">Tambah jadwal</flux:button>
        </div>

        <x-flash />

        @php($days = ['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu'])
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Kelas</th><th class="py-2 pe-4">Hari</th><th class="py-2 pe-4">Jam</th><th class="py-2 pe-4"></th></tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $schedule)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $schedule->schoolClass->name }}</td>
                            <td class="py-2 pe-4">{{ $days[$schedule->day] }}</td>
                            <td class="py-2 pe-4">{{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}</td>
                            <td class="py-2 pe-4"><a href="{{ route('admin.schedules.edit', $schedule) }}" class="underline">Ubah</a> · <x-confirm-delete :name="'hapus-jadwal-'.$schedule->id" :action="route('admin.schedules.destroy', $schedule)" message="Jadwal ini akan dihapus." /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-neutral-500">Belum ada jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
