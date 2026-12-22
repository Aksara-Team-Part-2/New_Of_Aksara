<x-layouts::app :title="'Leaderboard - '.$schoolClass->name">
    <div class="flex max-w-3xl flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">Leaderboard</flux:heading>
                <flux:text>{{ $schoolClass->name }} · XP yang didapat di kelas ini</flux:text>
            </div>

            @if ($canToggle)
                <form method="POST" action="{{ route('teacher.classes.leaderboard.update', $schoolClass) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="leaderboard_enabled" value="{{ $schoolClass->leaderboard_enabled ? 0 : 1 }}">
                    <flux:button type="submit">
                        {{ $schoolClass->leaderboard_enabled ? 'Matikan untuk siswa' : 'Nyalakan untuk siswa' }}
                    </flux:button>
                </form>
            @endif
        </div>

        <x-flash />

        @unless ($schoolClass->leaderboard_enabled)
            <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200">
                Leaderboard sedang dimatikan, jadi siswa tidak bisa melihatnya. XP tetap tercatat.
            </div>
        @endunless

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 dark:border-neutral-700">
                    <tr>
                        <th class="py-2 pe-4">Peringkat</th>
                        <th class="py-2 pe-4">Nama</th>
                        <th class="py-2">XP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr @class(['border-b border-neutral-100 dark:border-neutral-800', 'bg-amber-50 font-semibold dark:bg-amber-950' => $row['is_me']])>
                            <td class="py-2 pe-4">{{ $row['rank'] }}</td>
                            <td class="py-2 pe-4">{{ $row['name'] }}{{ $row['is_me'] ? ' (kamu)' : '' }}</td>
                            <td class="py-2">{{ $row['points'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-neutral-500">Belum ada siswa di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
