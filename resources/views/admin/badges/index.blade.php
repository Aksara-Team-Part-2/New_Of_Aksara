<x-layouts::app title="Master badge">
    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-4">
            <flux:heading size="xl">Master badge</flux:heading>
            <flux:button variant="primary" :href="route('admin.badges.create')">Buat badge</flux:button>
        </div>

        <x-flash />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr>
                        <th class="py-2 pe-4">Ikon</th>
                        <th class="py-2 pe-4">Nama</th>
                        <th class="py-2 pe-4">Pemicu</th>
                        <th class="py-2 pe-4">Nilai syarat</th>
                        <th class="py-2 pe-4">Dimiliki</th>
                        <th class="py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($badges as $badge)
                        <tr class="border-b border-neutral-100 dark:border-neutral-800">
                            <td class="py-2 pe-4"><x-badge-icon :badge="$badge" /></td>
                            <td class="py-2 pe-4">
                                <p class="font-medium">{{ $badge->name }}</p>
                                <p class="text-neutral-500">{{ $badge->description }}</p>
                            </td>
                            <td class="py-2 pe-4">{{ $badge->trigger_type }}</td>
                            <td class="py-2 pe-4">{{ $badge->requirement_value ?? '-' }}</td>
                            <td class="py-2 pe-4">{{ $badge->users_count }} siswa</td>
                            <td class="py-2 text-end">
                                <a href="{{ route('admin.badges.edit', $badge) }}" class="underline">Ubah</a>
                                <flux:modal.trigger :name="'hapus-badge-'.$badge->id">
                                    <button type="button" class="ms-2 text-red-600 underline">Hapus</button>
                                </flux:modal.trigger>

                                <flux:modal :name="'hapus-badge-'.$badge->id" class="max-w-md text-start">
                                    <form method="POST" action="{{ route('admin.badges.destroy', $badge) }}" class="flex flex-col gap-4">
                                        @csrf
                                        @method('DELETE')
                                        <flux:heading size="lg">Hapus badge "{{ $badge->name }}"?</flux:heading>
                                        <flux:text>Badge ini juga hilang dari {{ $badge->users_count }} siswa yang sudah memilikinya.</flux:text>
                                        <div class="flex justify-end gap-2">
                                            <flux:modal.close>
                                                <flux:button>Batal</flux:button>
                                            </flux:modal.close>
                                            <flux:button type="submit" variant="danger">Hapus</flux:button>
                                        </div>
                                    </form>
                                </flux:modal>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-neutral-500">Belum ada badge.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
