@props(['title', 'total', 'href', 'shown' => 5])

{{-- Satu bagian di halaman kelas: judul, tombol di slot "action", lalu daftar terbaru. --}}
<section {{ $attributes->class('petak') }}>
    <div class="flex min-h-9 flex-wrap items-center justify-between gap-3">
        <h2 class="bagian-judul">{{ $title }}</h2>
        {{ $action ?? '' }}
    </div>
    <ul class="daftar mt-3">{{ $slot }}</ul>
    @if ($total > $shown)
        <flux:button size="sm" :href="$href" class="mt-4" aria-label="Lihat semua ({{ $total }}) {{ strtolower($title) }}">Lihat semua ({{ $total }})</flux:button>
    @endif
</section>
