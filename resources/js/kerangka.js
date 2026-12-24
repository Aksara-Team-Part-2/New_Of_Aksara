/*
 * Skeleton loader: kerangka halaman tujuan, tampil selama halaman itu dimuat.
 *
 * Isi lama hanya disembunyikan, tidak dihapus. Kalau perpindahannya batal,
 * halaman kembali utuh dan posisi gulirnya tidak berubah.
 */

const DELAY = 150; // Halaman yang lebih cepat dari ini tidak perlu kerangka, supaya tidak berkedip.
const GIVE_UP = 30000;

/* ---------- Bentuk kerangka per jenis halaman ---------- */

const bar = (width, height = '1rem') => `<i style="width:${width};height:${height}"></i>`;
const row = `<div class="kerangka-baris"><div>${bar('55%')}${bar('35%', '.75rem')}</div>${bar('4.5rem', '1.5rem')}</div>`;
const list = (rows) => `${bar('9rem', '1.25rem')}${row.repeat(rows)}`;
const number = `${bar('5rem')}${bar('6rem', '3.25rem')}`;
const tile = (span, content) => `<div class="petak" style="--kolom:${span}">${content}</div>`;
const heading = `<div class="kerangka-judul">${bar('14rem', '1.75rem')}${bar('9rem', '.875rem')}</div>`;
const field = `<div class="kerangka-isian">${bar('7rem', '.875rem')}${bar('100%', '2.5rem')}</div>`;

// Lebar petak sama dengan dashboard aslinya, supaya isinya tidak melompat saat datang.
const dashboards = {
    student: [[7, number + bar('60%', '.75rem')], [5, list(1)], [7, list(2)], [5, list(1)], [12, list(1)]],
    teacher: [[5, number], [7, field + bar('6rem', '2.5rem')], [12, list(1)], [7, list(2)], [5, list(2)], [12, list(1)]],
    admin: [[4, number], [4, number], [4, number], [6, field], [6, field], [7, list(3)], [5, list(3)]],
};

const shapes = {
    dashboard: (role) => `${role === 'admin' ? heading : ''}<div class="bento">${dashboards[role].map(([span, content]) => tile(span, content)).join('')}</div>`,
    kelas: () => `${heading}<div class="bento">${tile(7, list(3))}${tile(5, list(2))}${tile(7, list(3))}${tile(5, list(3))}</div>`,
    form: () => `${heading}<div class="kerangka-form">${field.repeat(3)}${bar('6rem', '2.5rem')}</div>`,
    daftar: () => `${heading}${row.repeat(6)}`,
};

function shapeFor(path, role) {
    if (path.endsWith('/dashboard')) return shapes.dashboard(role);
    if (/\/classes\/\d+$/.test(path)) return shapes.kelas();
    if (/\/(create|edit)$|\/settings\/|\/(assignments|attempts)\/\d+$/.test(path)) return shapes.form();

    return shapes.daftar();
}

/* ---------- Tampil dan hilang ---------- */

let timer = null;

function show(url) {
    const main = document.querySelector('[data-flux-main]');
    if (!main || main.hasAttribute('data-memuat')) return;

    const skeleton = document.createElement('div');
    skeleton.className = 'kerangka';
    // Mulai dari bagian yang sedang terlihat, bukan dari atas halaman yang sudah digulir.
    const top = Math.max(0, -main.getBoundingClientRect().top);
    skeleton.style.top = `${top}px`;
    skeleton.style.height = `${window.innerHeight - main.getBoundingClientRect().top - top}px`;
    skeleton.innerHTML = `<p class="sr-only" role="status"></p><div class="kerangka-isi" aria-hidden="true">${shapeFor(url.pathname, document.body.dataset.peran)}</div>`;

    main.append(skeleton);
    main.setAttribute('data-memuat', '');
    main.setAttribute('aria-busy', 'true');
    skeleton.firstElementChild.textContent = 'Memuat halaman...';
    timer = setTimeout(hide, GIVE_UP);
}

function hide() {
    clearTimeout(timer);
    document.querySelectorAll('[data-memuat]').forEach((main) => {
        main.removeAttribute('data-memuat');
        main.removeAttribute('aria-busy');
        main.querySelector(':scope > .kerangka')?.remove();
    });
}

function schedule(url) {
    hide();
    timer = setTimeout(show, DELAY, url);
}

/* ---------- Kapan halaman berpindah ---------- */

const leaves = (url) => url.origin === location.origin
    && !(url.hash && url.pathname === location.pathname && url.search === location.search);

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.hasAttribute('data-unduh')) return;

    const url = new URL(link.href);
    if (leaves(url)) schedule(url);
});

// Form pencarian juga membuka halaman baru. Form POST tidak, karena bisa saja kembali membawa pesan kesalahan.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!event.defaultPrevented && form.method === 'get' && !form.target) schedule(new URL(form.action));
});

// Tautan wire:navigate dicegah oleh Livewire, jadi tidak terlihat oleh pendengar klik di atas.
document.addEventListener('livewire:navigate', (event) => event.detail.cached || schedule(new URL(event.detail.url)));

// Sebelum Livewire menyimpan salinan halaman untuk tombol Kembali, kerangkanya harus sudah bersih.
document.addEventListener('livewire:navigating', hide);
document.addEventListener('livewire:navigated', hide);
window.addEventListener('pagehide', hide);

// Esc menghentikan pemuatan halaman di browser.
document.addEventListener('keydown', (event) => event.key === 'Escape' && hide());
