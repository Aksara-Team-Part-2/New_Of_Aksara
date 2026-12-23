<x-layouts::app :title="'Tambah jadwal'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Tambah jadwal</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <form method="POST" action="{{ route('admin.schedules.store') }}" class="flex max-w-xl flex-col gap-4">
            @csrf
            @include('admin.schedules.form', ['schedule' => null])
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('admin.schedules.index')">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
