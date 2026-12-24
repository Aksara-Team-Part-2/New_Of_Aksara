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
            <form method="POST" action="{{ route('admin.classes.students.store', $schoolClass) }}" class="flex max-w-2xl flex-col gap-3"
                x-data="{ cari: '', dipilih: [], daftar: @js($candidates->map(fn ($c) => mb_strtolower($c->name.' '.$c->id))->all()), cocok(teks) { return teks.includes(this.cari.trim().toLowerCase()) } }">
                @csrf
                <flux:input x-model="cari" type="search" icon="magnifying-glass" label="Tambah siswa" placeholder="Cari nama atau ID" x-on:keydown.enter.prevent />
                <fieldset class="max-h-72 overflow-y-auto rounded-lg border border-neutral-300 dark:border-neutral-600">
                    <legend class="sr-only">Pilih siswa yang akan ditambahkan</legend>
                    @foreach ($candidates as $candidate)
                        <label for="siswa-{{ $candidate->id }}" x-show="cocok(@js(mb_strtolower($candidate->name.' '.$candidate->id)))"
                            class="flex min-h-11 items-center gap-3 border-b border-neutral-100 px-3 last:border-0 hover:bg-neutral-50 dark:border-neutral-700 dark:hover:bg-neutral-700/50">
                            <input type="checkbox" id="siswa-{{ $candidate->id }}" name="student_ids[]" value="{{ $candidate->id }}" x-model="dipilih" class="size-4 accent-biru">
                            <span class="font-medium">{{ $candidate->name }}</span>
                            <span class="ms-auto text-sm text-neutral-500">{{ $candidate->id }}</span>
                        </label>
                    @endforeach
                    <p x-cloak x-show="! daftar.some((teks) => cocok(teks))" class="p-3 text-sm text-neutral-500">Tidak ada siswa yang cocok.</p>
                </fieldset>
                @if ($errors->any())
                    <p class="text-sm text-red-600" role="alert">{{ $errors->first() }}</p>
                @endif
                <div>
                    <flux:button type="submit" variant="primary" x-bind:disabled="dipilih.length === 0">
                        <span x-text="dipilih.length ? `Tambahkan ${dipilih.length} siswa` : 'Pilih siswa dulu'">Tambahkan siswa</span>
                    </flux:button>
                </div>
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
