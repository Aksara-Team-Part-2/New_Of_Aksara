<x-layouts::app :title="'Ubah akun'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Ubah akun</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex max-w-xl flex-col gap-4">
            @csrf
            @method('PUT')
            @include('admin.users.form')
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
                <flux:button :href="route('admin.users.index')">Batal</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
