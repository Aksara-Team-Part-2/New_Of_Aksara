{{-- Tulisan "Aksara": huruf A-nya logo, sisanya teks. Pembaca layar tetap mendengar "Aksara". --}}
<span {{ $attributes->class('tulisan-aksara') }}>
    <img src="{{ asset('images/aksara/mark.webp') }}" alt="Aksara" width="256" height="256">
    <span class="ksara" aria-hidden="true">ksara</span>
</span>
