{{--
    Logo Aksara yang menyusun dirinya, lalu pena bulunya menulis "aksara".
    Geraknya diatur resources/js/motion.js. Tanpa JavaScript, logo tampil utuh.
--}}
<button type="button" data-logo {{ $attributes->class('logo-stage') }} aria-label="Logo Aksara, putar ulang animasi">
    <svg viewBox="196 120 860 960" fill="none" aria-hidden="true">
        <ellipse data-shadow cx="617" cy="800" rx="290" ry="13" fill="#03155C" opacity=".12" />

        <path data-ink transform="translate(230 1040) scale(.9)" stroke="#1F3BE0" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"
            d="M 0 0 c 12 -2 20 -14 24 -28 c 4 -30 40 -62 78 -50 c -42 -22 -82 14 -78 54 c 4 40 58 34 78 -46 c -6 38 -8 58 12 58 c 12 0 22 -8 30 -18 c 34 -44 66 -130 44 -160 c -22 -22 -36 60 -38 182 c 4 -58 30 -92 54 -86 c 28 8 6 46 -34 46 c 28 2 26 46 52 44 c 12 0 22 -8 30 -20 c 22 -22 40 -46 48 -76 c 2 34 30 44 24 72 c -6 26 -44 26 -54 8 c 24 18 56 14 84 -10 c 12 -2 20 -14 24 -28 c 4 -30 40 -62 78 -50 c -42 -22 -82 14 -78 54 c 4 40 58 34 78 -46 c -6 38 -8 58 12 58 c 12 0 22 -8 30 -18 c 20 -20 32 -48 38 -74 c 6 14 20 18 42 10 c -14 38 -14 70 6 70 c 12 0 22 -8 30 -18 c 12 -2 20 -14 24 -28 c 4 -30 40 -62 78 -50 c -42 -22 -82 14 -78 54 c 4 40 58 34 78 -46 c -6 38 -8 58 12 58 c 12 0 22 -8 30 -18 c 26 -10 60 -14 96 -8" />

        <g data-quill>
            <path fill="#fff" d="M451 767C462 690 488 598 553 508C592 466 620 454 652 440C700 405 760 382 819 370C815 400 812 420 806 441C795 495 755 533 680 543L740 550C715 590 670 615 596 626L648 636C600 650 555 672 516 699C490 715 470 735 451 767Z" />
            <image href="{{ asset('images/aksara/mark-spine.webp') }}" x="296" y="150" width="648" height="648" />
        </g>

        <image data-ribbon href="{{ asset('images/aksara/mark-ribbon.webp') }}" x="296" y="150" width="648" height="648" />
        <image data-leg href="{{ asset('images/aksara/mark-leg.webp') }}" x="296" y="150" width="648" height="648" />

        <g data-sparks stroke="#1F4BF2" stroke-width="7" stroke-linecap="round" opacity="0">
            <path d="M869 350v-34M919 420h34M905 384l24-24M905 456l24 24M833 384l-20-20" />
        </g>
        <image data-star href="{{ asset('images/aksara/mark-star.webp') }}" x="296" y="150" width="648" height="648" />
    </svg>
</button>
