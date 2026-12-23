<x-layouts::app :title="'Buat kelas'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Buat kelas</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <form method="POST" action="{{ route('admin.classes.store') }}" class="flex max-w-xl flex-col gap-4">
            @csrf
            @include('admin.classes.form', ['schoolClass' => null])
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('admin.classes.index')">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
