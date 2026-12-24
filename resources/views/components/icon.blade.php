@props(['name'])

{{--
    Ikon Flaticon UIcons gaya Regular Rounded (awalan fi-rr). Cari nama ikon di https://www.flaticon.com/uicons,
    pilih Regular + Rounded, lalu pakai namanya tanpa "fi-rr-": <x-icon name="book-alt" />
--}}
<i {{ $attributes->class(["fi-rr-{$name} uicon"]) }} aria-hidden="true"></i>
