@props(['user'])

{{-- Ringkasan XP dan badge di dashboard siswa. Dipasang Nadhwa: <x-gamification-summary :user="$user" /> --}}
@php($latestBadges = $user->badges()->orderByPivot('created_at', 'desc')->take(3)->get())

<div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
    <flux:heading>Pencapaian</flux:heading>

    <div class="mt-2 flex items-baseline gap-2">
        <span class="text-3xl font-semibold">{{ $user->total_points }}</span>
        <span class="text-sm text-neutral-500">XP</span>
    </div>

    <p class="mt-1 text-sm text-neutral-500">{{ $user->badges()->count() }} badge diperoleh</p>

    @if ($latestBadges->isNotEmpty())
        <div class="mt-3 flex gap-2">
            @foreach ($latestBadges as $badge)
                <x-badge-icon :badge="$badge" />
            @endforeach
        </div>
    @endif

    <a href="{{ route('student.achievements.index') }}" class="mt-3 inline-block text-sm font-medium underline">
        Lihat semua pencapaian
    </a>
</div>
