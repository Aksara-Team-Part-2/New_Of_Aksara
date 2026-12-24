@props(['title', 'total', 'href', 'shown' => 5])

{{-- Satu bagian di halaman kelas: judul, tombol di slot "action", lalu daftar terbaru. --}}
<section {{ $attributes->class('petak') }}>
    <div class="flex min-h-9 flex-wrap items-center justify-between gap-3">
        <h2 class="bagian-judul">{{ $title }}</h2>
        {{ $action ?? '' }}
    </div>
    <ul class="daftar mt-3">{{ $slot }}</ul>
    @if ($total > $shown)
        <a href="{{ $href }}" class="mt-2 inline-block text-sm font-semibold underline underline-offset-4">Lihat semua ({{ $total }})</a>
    @endif
</section>
