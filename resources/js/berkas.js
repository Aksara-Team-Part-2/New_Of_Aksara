/*
 * Progress bar untuk unggah dan unduh berkas.
 *
 * Unggah: semua form multipart yang berkasnya sudah dipilih.
 * Unduh : semua tautan dan form GET yang diberi atribut data-unduh.
 * Tanpa JavaScript, form dan tautannya tetap bekerja seperti biasa.
 */

const reload = 'Sesi masukmu habis. Muat ulang halaman, lalu coba lagi.';
const offline = 'Koneksi terputus. Periksa internetmu, lalu coba lagi.';

const megabytes = (bytes) => (bytes / 1048576).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const amount = (done, total) => (total < 1048576
    ? `${Math.ceil(done / 1024)} dari ${Math.ceil(total / 1024)} KB`
    : `${megabytes(done)} dari ${megabytes(total)} MB`);

/* ---------- Kartu kemajuan ---------- */

const active = new Set();

function createCard(host, name, onCancel) {
    const card = document.createElement('div');
    card.className = 'transfer';
    card.innerHTML = `
        <div class="transfer-atas"><p class="transfer-nama"></p><span class="transfer-persen" aria-hidden="true"></span></div>
        <div class="transfer-bilah" role="progressbar" aria-valuemin="0" aria-valuemax="100"><span></span></div>
        <div class="transfer-bawah"><p><span role="status"></span> <span data-jumlah></span></p><button type="button">Batalkan</button></div>`;

    const find = (selector) => card.querySelector(selector);
    const [bar, percent, status, count, button] = ['.transfer-bilah', '.transfer-persen', '[role=status]', '[data-jumlah]', 'button'].map(find);

    // Nama berkas berasal dari pengguna, jadi selalu dipasang sebagai teks, bukan HTML.
    find('.transfer-nama').textContent = name;
    bar.setAttribute('aria-label', name);
    host.append(card);

    const view = {
        card,
        remove() {
            card.remove();
            active.delete(view);
        },
        // Pembaca layar hanya diberi tahu saat tahapnya berganti, bukan setiap persen.
        say(text) {
            if (status.textContent !== text) status.textContent = text;
        },
        progress(done, total) {
            const value = Math.min(100, Math.floor((done / total) * 100));
            card.removeAttribute('data-menunggu');
            bar.setAttribute('aria-valuenow', value);
            bar.firstElementChild.style.width = `${value}%`;
            percent.textContent = `${value}%`;
            count.textContent = amount(done, total);
        },
        wait(text) {
            card.setAttribute('data-menunggu', '');
            bar.removeAttribute('aria-valuenow');
            percent.textContent = '';
            count.textContent = '';
            view.say(text);
        },
        lock() {
            button.hidden = true;
        },
        finish(text, failed = false) {
            card.removeAttribute('data-menunggu');
            card.toggleAttribute('data-gagal', failed);
            bar.hidden = failed;
            percent.textContent = '';
            count.textContent = '';
            view.say(text);
            button.hidden = false;
            button.textContent = 'Tutup';
            button.onclick = view.remove;
        },
    };

    button.onclick = onCancel;
    active.add(view);

    return view;
}

/* ---------- Unggah ---------- */

function go(url) {
    const target = new URL(url, location.href);
    const samePage = target.pathname === location.pathname && target.search === location.search;

    // Alamat yang hanya beda #bagian tidak memuat ulang halaman, padahal pesannya ada di halaman baru.
    if (samePage) {
        history.replaceState(history.state, '', target);
        location.reload();
    } else {
        location.assign(target);
    }
}

function upload(form, submitter) {
    if (form.dataset.mengunggah) return;
    form.dataset.mengunggah = '1';
    submitter?.setAttribute('aria-disabled', 'true');
    form.querySelector(':scope > .transfer')?.remove();

    const files = [...form.querySelectorAll('input[type=file]')].flatMap((input) => [...input.files]);
    const request = new XMLHttpRequest();
    const view = createCard(form, `Mengunggah ${files.map((file) => file.name).join(', ')}`, () => request.abort());

    const release = () => {
        delete form.dataset.mengunggah;
        submitter?.removeAttribute('aria-disabled');
    };
    const fail = (text) => {
        release();
        view.finish(text, true);
    };

    view.say('Terkirim');
    view.progress(0, files.reduce((sum, file) => sum + file.size, 0) || 1);

    request.upload.addEventListener('progress', (event) => event.lengthComputable && view.progress(event.loaded, event.total));
    // Setelah semua terkirim, server sudah mengerjakannya, jadi tidak bisa dibatalkan lagi.
    request.upload.addEventListener('load', () => {
        view.lock();
        view.wait('Terkirim. Sedang diproses...');
    });
    request.addEventListener('abort', () => fail('Unggahan dibatalkan. Tidak ada yang disimpan.'));
    request.addEventListener('error', () => fail(offline));
    request.addEventListener('load', () => {
        // Pengguna sudah pindah halaman: jangan ditarik kembali ke sini.
        if (!form.isConnected) return view.remove();

        let target = null;
        try {
            target = JSON.parse(request.responseText).redirect;
        } catch { /* bukan JSON: halaman kesalahan */ }

        if (request.status === 200 && target) return go(target);
        fail({ 413: 'Berkasnya terlalu besar untuk server. Pilih berkas yang lebih kecil.', 419: reload, 401: reload }[request.status]
            ?? 'Server gagal memproses berkas ini. Coba lagi sebentar lagi.');
    });

    request.open('POST', form.action);
    request.setRequestHeader('Accept', 'text/html');
    request.setRequestHeader('X-Unggah', '1');
    request.send(new FormData(form));
}

/* ---------- Unduh ---------- */

let shelf = null;

function shelfElement() {
    if (!shelf) {
        shelf = document.createElement('div');
        shelf.className = 'transfer-rak';
    }
    if (!shelf.isConnected) document.body.append(shelf);

    return shelf;
}

function filename(disposition) {
    const encoded = disposition.match(/filename\*=utf-8''([^;]+)/i);

    return encoded ? decodeURIComponent(encoded[1]) : (disposition.match(/filename="?([^";]+)"?/i)?.[1] ?? 'unduhan');
}

function save(blob, name) {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = name;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 60000);
}

const downloading = new Set();

async function download(url) {
    if (downloading.has(url)) return;
    downloading.add(url);

    const controller = new AbortController();
    const view = createCard(shelfElement(), 'Mengunduh berkas', () => controller.abort());
    view.wait('Menyiapkan berkas...');

    try {
        const response = await fetch(url, { signal: controller.signal });
        const disposition = response.headers.get('Content-Disposition') ?? '';

        // Bukan berkas (sesi habis, tidak punya akses, berkas hilang): biarkan halaman aslinya yang menjelaskan.
        if (!response.ok || !disposition.startsWith('attachment')) {
            view.remove();
            location.assign(url);
            return;
        }

        const name = filename(disposition);
        const total = response.headers.has('Content-Encoding') ? 0 : Number(response.headers.get('Content-Length'));
        const reader = response.body.getReader();
        const parts = [];
        let done = 0;

        view.card.querySelector('.transfer-nama').textContent = `Mengunduh ${name}`;
        view.say(total ? 'Terunduh' : 'Sedang diunduh...');
        for (let chunk = await reader.read(); !chunk.done; chunk = await reader.read()) {
            parts.push(chunk.value);
            done += chunk.value.length;
            if (total) view.progress(done, total);
        }

        save(new Blob(parts, { type: response.headers.get('Content-Type') ?? '' }), name);
        view.progress(1, 1);
        view.finish('Selesai diunduh.');
        setTimeout(view.remove, 5000);
    } catch (error) {
        view.finish(error.name === 'AbortError' ? 'Unduhan dibatalkan.' : offline, true);
    } finally {
        downloading.delete(url);
    }
}

/* ---------- Pemasangan: satu pendengar untuk semua halaman ---------- */

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented) return;

    if (form.matches('[data-unduh]')) {
        event.preventDefault();
        download(`${form.action}?${new URLSearchParams(new FormData(form))}`);
    } else if (form.enctype === 'multipart/form-data' && [...form.querySelectorAll('input[type=file]')].some((input) => input.files.length)) {
        event.preventDefault();
        upload(form, event.submitter);
    }
});

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-unduh]');
    // Ctrl, Shift, atau klik tengah berarti pengguna ingin tab baru: jangan diambil alih.
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    download(link.href);
});

// Pindah halaman lewat sidebar mengganti isi body, jadi kartu unduhan dipasang lagi.
document.addEventListener('livewire:navigated', () => shelf?.childElementCount && shelfElement());

// Tombol Kembali bisa menampilkan halaman lama lengkap dengan kartunya.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    [...active].forEach((view) => view.remove());
    document.querySelectorAll('form[data-mengunggah]').forEach((form) => {
        delete form.dataset.mengunggah;
        form.querySelector('[aria-disabled]')?.removeAttribute('aria-disabled');
    });
});
