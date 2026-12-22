<x-layouts::app title="Pencapaian">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl">Pencapaian</flux:heading>
            <flux:text>Total XP dan koleksi badge kamu.</flux:text>
        </div>

        <div class="rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
            <p class="text-sm text-neutral-500">Total XP</p>
            <p class="text-4xl font-semibold">{{ $student->total_points }}</p>
        </div>

        <section>
            <flux:heading size="lg">Badge</flux:heading>
            <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($badges as $badge)
                    @php($owned = $ownedAt->has($badge->id))
                    <div class="flex items-center gap-3 rounded-lg border border-neutral-200 p-3 dark:border-neutral-700">
                        <x-badge-icon :badge="$badge" :locked="! $owned" />
                        <div>
                            <p class="font-medium">{{ $badge->name }}</p>
                            <p class="text-sm text-neutral-500">{{ $badge->description }}</p>
                            <p class="text-xs text-neutral-500">
                                {{ $owned ? 'Diperoleh '.\Illuminate\Support\Carbon::parse($ownedAt->get($badge->id))->format('d/m/Y') : 'Terkunci' }}
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="text-neutral-500">Belum ada badge yang dibuat admin.</p>
                @endforelse
            </div>
        </section>

        <section>
            <flux:heading size="lg">Riwayat XP terbaru</flux:heading>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-neutral-200 dark:border-neutral-700">
                        <tr>
                            <th class="py-2 pe-4">Waktu</th>
                            <th class="py-2 pe-4">Kelas</th>
                            <th class="py-2 pe-4">Sumber</th>
                            <th class="py-2">XP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pointLogs as $log)
                            <tr class="border-b border-neutral-100 dark:border-neutral-800">
                                <td class="py-2 pe-4">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="py-2 pe-4">{{ $log->schoolClass->name }}</td>
                                <td class="py-2 pe-4">
                                    {{ $log->submission ? 'Tugas: '.$log->submission->assignment->title : 'Kuis: '.$log->quizAttempt?->quiz->title }}
                                </td>
                                <td class="py-2">+{{ $log->points }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-neutral-500">Belum ada XP.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts::app>
