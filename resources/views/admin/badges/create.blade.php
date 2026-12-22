<x-layouts::app title="Buat badge">
    <div class="flex max-w-xl flex-col gap-4">
        <flux:heading size="xl">Buat badge</flux:heading>

        <form method="POST" action="{{ route('admin.badges.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf
            @include('admin.badges.form', ['badge' => null])

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('admin.badges.index')">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
