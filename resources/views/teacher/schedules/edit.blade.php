<x-layouts::app :title="'Tautan pertemuan'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Tautan pertemuan</flux:heading>
                <flux:text>{{ $schedule->schoolClass->name }}</flux:text>
            </div>
            
        </div>

        <x-flash />

        <form method="POST" action="{{ route('teacher.schedules.update', $schedule) }}" class="flex max-w-xl flex-col gap-4">
            @csrf
            @method('PATCH')
            <flux:input name="meeting_link" type="url" label="Tautan pertemuan" maxlength="150" :value="old('meeting_link', $schedule->meeting_link)" />
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('teacher.classes.show', $schedule->class_id)">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
