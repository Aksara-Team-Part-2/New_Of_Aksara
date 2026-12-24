{{-- Tombol buka/tutup sidebar. <ui-sidebar-toggle> bawaan Flux yang mengubah dan menyimpan keadaannya. --}}
<ui-sidebar-toggle data-flux-sidebar-collapse {{ $attributes->class('sidebar-tombol') }}>
    <button type="button" aria-label="Buka atau tutup menu" title="Buka atau tutup menu">
        <x-icon name="sidebar" />
    </button>
</ui-sidebar-toggle>
