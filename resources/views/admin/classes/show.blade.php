<x-layouts::app :title="$schoolClass->name">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ $schoolClass->name }}</flux:heading>
                <flux:text>Guru: {{ $schoolClass->teacher->name }}</flux:text>
            </div>
            
        </div>

        <x-flash />

        <x-schedule-list :schedules="$schoolClass->schedules" />

        <flux:heading>Siswa</flux:heading>
        @if ($candidates->isEmpty())
            <p class="text-sm text-neutral-500">Semua siswa sudah terdaftar di kelas ini.</p>
        @else
        <form method="POST" action="{{ route('admin.classes.students.store', $schoolClass) }}" class="flex max-w-xl items-end gap-2">
            @csrf
            <div class="w-full">
            <flux:select name="student_id" label="Tambah siswa">
                @foreach ($candidates as $candidate)
                    <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->id }})</option>
                @endforeach
            </flux:select>
            </div>
            <flux:button type="submit" variant="primary">Tambah</flux:button>
        </form>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Nama</th><th class="py-2 pe-4">Email</th><th class="py-2 pe-4"></th></tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $student->name }}</td>
                            <td class="py-2 pe-4">{{ $student->email }}</td>
                            <td class="py-2 pe-4"><x-confirm-delete label="Keluarkan" :name="'keluarkan-'.$student->id" :action="route('admin.classes.students.destroy', [$schoolClass, $student])" message="Siswa dikeluarkan dari kelas ini." /></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-neutral-500">Belum ada siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
