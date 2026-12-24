@props(['badge', 'locked' => false])

{{-- Ikon badge dari disk publik (D-48). Bila berkasnya belum ada, tampil ikon piala. --}}
@php($disk = \Illuminate\Support\Facades\Storage::disk(config('aksara.uploads.badge_icon.disk')))

@if ($disk->exists($badge->icon_path))
    <img src="{{ $disk->url($badge->icon_path) }}" alt="{{ $badge->name }}"
        @class(['size-12 shrink-0 rounded-full object-cover', 'opacity-40 grayscale' => $locked])>
@else
    <div @class(['flex size-12 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-900 dark:text-amber-300', 'opacity-40 grayscale' => $locked])>
        <x-icon name="trophy" class="size-6" />
    </div>
@endif
