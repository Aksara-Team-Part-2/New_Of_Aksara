<x-layouts::app :title="'Ubah jadwal'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Ubah jadwal</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" class="flex max-w-xl flex-col gap-4">
            @csrf
            @method('PUT')
            @include('admin.schedules.form')
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('admin.schedules.index')">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
