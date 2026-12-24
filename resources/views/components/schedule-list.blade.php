@props(['schedules', 'editable' => false])

@php($days = ['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu'])

<section {{ $attributes->class('petak') }}>
    <h2 class="bagian-judul">Jadwal</h2>
    <ul class="daftar mt-3">
        @forelse ($schedules as $schedule)
            <li>
                <p><span class="font-semibold">{{ $days[$schedule->day] }}</span>, {{ substr($schedule->start_time, 0, 5) }} sampai {{ substr($schedule->end_time, 0, 5) }}</p>
                <div class="flex flex-wrap gap-3 text-sm">
                    @if ($schedule->meeting_link)
                        <a href="{{ $schedule->meeting_link }}" target="_blank" rel="noopener noreferrer" class="underline">Buka pertemuan</a>
                    @endif
                    @if ($editable)
                        <a href="{{ route('teacher.schedules.edit', $schedule) }}" class="underline">Ubah tautan</a>
                    @endif
                </div>
            </li>
        @empty
            <li class="text-zinc-600 dark:text-zinc-300">Belum ada jadwal.</li>
        @endforelse
    </ul>
</section>
