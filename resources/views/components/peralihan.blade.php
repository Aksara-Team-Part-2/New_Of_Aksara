@props(['dari', 'ke', 'balik' => false])

{{--
    Peralihan warna antar-bagian halaman: tiga lipatan seperti pita di logo, dari warna atas ke warna bawah.
    Lipatannya bergeser sedikit mengikuti gulir (resources/js/motion.js).
--}}
<div data-peralihan aria-hidden="true" {{ $attributes->class(['peralihan', 'peralihan-balik' => $balik]) }} style="--dari: var(--color-{{ $dari }}); --ke: var(--color-{{ $ke }})">
    <svg viewBox="0 0 1440 220" preserveAspectRatio="none">
        <path d="M0 62C220 6 430 10 690 66S1190 128 1440 40V420H0Z" />
        <path d="M0 108C260 44 470 60 730 108S1210 158 1440 82V420H0Z" />
        <path d="M0 150C250 104 520 108 770 146S1230 176 1440 126V420H0Z" />
    </svg>
</div>
