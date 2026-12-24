@props([
    'sidebar' => false,
])

{{-- Di sidebar yang ditutup, hanya logonya yang tampil (lihat .ksara di aksara.css). --}}
<a {{ $attributes->class(['merek', 'merek-sidebar' => $sidebar]) }}>
    <x-tulisan-aksara />
</a>
