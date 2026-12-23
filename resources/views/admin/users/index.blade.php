<x-layouts::app :title="'Akun guru dan siswa'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Akun guru dan siswa</flux:heading>
            </div>
            <flux:button variant="primary" :href="route('admin.users.create')">Tambah akun</flux:button>
        </div>

        <x-flash />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr><th class="py-2 pe-4">Nama</th><th class="py-2 pe-4">Email</th><th class="py-2 pe-4">Peran</th><th class="py-2 pe-4"></th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr class="border-b border-neutral-100 align-top dark:border-neutral-800">
                            <td class="py-2 pe-4">{{ $user->name }}</td>
                            <td class="py-2 pe-4">{{ $user->email }}</td>
                            <td class="py-2 pe-4">{{ $user->isTeacher() ? 'Guru' : 'Siswa' }}</td>
                            <td class="py-2 pe-4"><a href="{{ route('admin.users.edit', $user) }}" class="underline">Ubah</a> · <x-confirm-delete :name="'hapus-akun-'.$user->id" :action="route('admin.users.destroy', $user)" message="Akun dan seluruh datanya akan dihapus." /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-neutral-500">Belum ada akun.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
</x-layouts::app>
