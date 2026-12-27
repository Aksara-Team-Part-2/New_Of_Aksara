@props(['schedules', 'editable' => false])

@php($days = ['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu'])

<section {{ $attributes->class('petak') }}>
    <h2 class="bagian-judul">Jadwal</h2>
    <ul class="daftar mt-3">
        @forelse ($schedules as $schedule)
            <li>
                <p><span class="font-semibold">{{ $days[$schedule->day] }}</span>, {{ substr($schedule->start_time, 0, 5) }} sampai {{ substr($schedule->end_time, 0, 5) }}</p>
                <div class="flex flex-wrap gap-2">
                    @if ($schedule->meeting_link)
                        <flux:button size="sm" :href="$schedule->meeting_link" target="_blank" rel="noopener noreferrer">Buka pertemuan</flux:button>
                    @endif
                    @if ($editable)
                        <flux:button size="sm" :href="route('teacher.schedules.edit', $schedule)">Ubah tautan</flux:button>
                    @endif
                </div>
            </li>
        @empty
            <li class="text-zinc-600 dark:text-zinc-300">Belum ada jadwal.</li>
        @endforelse
    </ul>
</section>
