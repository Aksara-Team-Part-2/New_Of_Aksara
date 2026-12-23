@props(['schedules', 'editable' => false])

@php($days = ['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu'])

<div class="flex flex-col gap-2">
    <flux:heading>Jadwal</flux:heading>
    @forelse ($schedules as $schedule)
        <div class="flex flex-wrap items-center gap-3 rounded-lg border border-neutral-200 p-3 text-sm dark:border-neutral-700">
            <span class="font-medium">{{ $days[$schedule->day] }}</span>
            <span>{{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}</span>
            @if ($schedule->meeting_link)
                <a href="{{ $schedule->meeting_link }}" target="_blank" rel="noopener noreferrer" class="underline">Buka pertemuan</a>
            @endif
            @if ($editable)
                <a href="{{ route('teacher.schedules.edit', $schedule) }}" class="underline">Ubah tautan</a>
            @endif
        </div>
    @empty
        <p class="text-sm text-neutral-500">Belum ada jadwal.</p>
    @endforelse
</div>
