<x-layouts::app title="Ubah badge">
    <div class="flex max-w-xl flex-col gap-4">
        <flux:heading size="xl">Ubah badge</flux:heading>

        <form method="POST" action="{{ route('admin.badges.update', $badge) }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            @include('admin.badges.form')

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('admin.badges.index')">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
