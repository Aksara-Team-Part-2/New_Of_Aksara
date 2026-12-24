/*
 * Gerak Aksara. Nomor di komentar merujuk ke 12 prinsip animasi:
 *  1 squash & stretch    2 anticipation   3 staging        4 straight ahead & pose to pose
 *  5 follow through      6 slow in/out    7 arcs           8 secondary action
 *  9 timing             10 exaggeration  11 solid drawing 12 appeal
 *
 * Pengguna yang memilih "kurangi gerakan" di perangkatnya langsung melihat hasil akhirnya.
 */

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// 6 slow in & slow out: tidak ada gerak yang kecepatannya rata.
const EASE = {
    fall: 'cubic-bezier(.55, 0, .9, .45)',
    settle: 'cubic-bezier(.2, .7, .3, 1)',
    both: 'cubic-bezier(.6, 0, .3, 1)',
    over: 'cubic-bezier(.34, 1.56, .64, 1)',
};

/* ---------- Logo di hero ---------- */

function playLogo(stage) {
    const part = (name) => stage.querySelector(`[data-${name}]`);
    const [ribbon, leg, quill, star, sparks, ink, shadow] = ['ribbon', 'leg', 'quill', 'star', 'sparks', 'ink', 'shadow'].map(part);

    stage.getAnimations({ subtree: true }).forEach((animation) => animation.cancel());
    const run = (element, frames, options) => element.animate(frames, { fill: 'backwards', ...options });

    // 11 solid drawing: volume dijaga, jadi saat melebar badannya memendek, dan sebaliknya.
    // 1 squash & stretch + 9 timing: pita terasa berat, jatuhnya cepat dan mendaratnya pendek.
    ribbon.style.transformOrigin = '617px 790px';
    run(ribbon, [
        { transform: 'translateY(-760px) scale(.93, 1.08)', easing: EASE.fall },
        { transform: 'translateY(0) scale(.95, 1.06)', offset: 0.5, easing: 'ease-out' },
        { transform: 'translateY(0) scale(1.12, .84)', offset: 0.64, easing: EASE.settle },
        { transform: 'translateY(0) scale(.97, 1.04)', offset: 0.82, easing: 'ease-in-out' },
        { transform: 'none' },
    ], { duration: 820 });

    // 3 staging: kaki kanan baru masuk setelah pita diam, supaya mata mengikuti satu hal dulu.
    // 7 arcs: jatuhnya melengkung lewat rotasi, bukan garis lurus.
    leg.style.transformOrigin = '910px 790px';
    run(leg, [
        { transform: 'translate(420px, -300px) rotate(48deg)', opacity: 0, easing: EASE.fall },
        { transform: 'translate(40px, -10px) rotate(9deg)', opacity: 1, offset: 0.55, easing: 'ease-out' },
        { transform: 'rotate(-5deg)', offset: 0.75, easing: 'ease-in-out' },
        { transform: 'none', opacity: 1 },
    ], { duration: 620, delay: 560 });

    run(shadow, [{ opacity: 0, transform: 'scaleX(.4)' }, { opacity: 0.12, transform: 'none' }], { duration: 420, easing: 'ease-in' });
    shadow.style.transformOrigin = '617px 800px';

    // 4 straight ahead: goresan dihitung titik demi titik dan pena menempel di ujungnya.
    const WRITE_AT = 1650;
    const WRITE_FOR = 2300;
    const LAND_FOR = 760;
    const total = ink.getTotalLength();
    const REST = { x: 451, y: 767 };
    const at = (t) => {
        const p = ink.getPointAtLength(total * t).matrixTransform(ink.transform.baseVal.consolidate().matrix);
        return { x: p.x - REST.x, y: p.y - REST.y };
    };
    const pace = (t) => t + Math.sin(t * Math.PI * 2 - Math.PI) * 0.035;
    const pose = (p, angle) => `translate(${p.x}px, ${p.y}px) rotate(${angle}deg)`;

    const steps = 90;
    const quillFrames = [];
    const inkFrames = [];
    for (let i = 0; i <= steps; i++) {
        const t = pace(i / steps);
        // 5 follow through: bulu berayun menyusul arah tangan.
        quillFrames.push({ transform: pose(at(t), 6 + Math.sin(i * 0.55) * 5) });
        inkFrames.push({ strokeDashoffset: total * (1 - t) });
    }
    ink.style.strokeDasharray = `${total}`;

    const start = at(0);
    const end = at(1);
    quill.style.transformOrigin = `${REST.x}px ${REST.y}px`;

    // 4 pose to pose: masuk, ancang-ancang, sentuh kertas. 2 anticipation: pena mundur naik dulu sebelum menulis.
    run(quill, [
        { transform: pose({ x: start.x - 420, y: start.y - 620 }, -50), opacity: 0, easing: 'ease-out' },
        { transform: pose({ x: start.x - 60, y: start.y - 210 }, -14), opacity: 1, offset: 0.55, easing: 'ease-in-out' },
        { transform: pose({ x: start.x + 26, y: start.y - 96 }, 22), opacity: 1, offset: 0.8, easing: 'ease-in' },
        { transform: pose(start, 6), opacity: 1 },
    ], { duration: 620, delay: WRITE_AT - 620 });
    quill.animate(quillFrames, { duration: WRITE_FOR, delay: WRITE_AT });
    run(ink, inkFrames, { duration: WRITE_FOR, delay: WRITE_AT });

    // 7 arcs + 10 exaggeration: selesai menulis, pena melompat tinggi lalu masuk ke celahnya di huruf A.
    quill.animate([
        { transform: pose(end, 6), easing: 'ease-in-out' },
        { transform: pose({ x: end.x + 16, y: end.y + 10 }, 20), offset: 0.18, easing: 'ease-out' },
        { transform: pose({ x: end.x * 0.8, y: -170 }, -26), offset: 0.55, easing: 'ease-in-out' },
        { transform: pose({ x: 24, y: -52 }, -9), offset: 0.8, easing: 'ease-in' },
        { transform: 'none' },
    ], { duration: LAND_FOR, delay: WRITE_AT + WRITE_FOR });

    // 5 overlapping action: badan logo menerima pena dan sedikit tertekan.
    const landed = WRITE_AT + WRITE_FOR + LAND_FOR;
    [ribbon, leg].forEach((element) => element.animate([
        { transform: 'none' },
        { transform: 'scale(1.025, .965)', offset: 0.3 },
        { transform: 'scale(.99, 1.012)', offset: 0.65 },
        { transform: 'none' },
    ], { duration: 420, delay: landed - 40, easing: 'ease-out' }));

    // 10 exaggeration: bintang muncul melebihi ukurannya. 8 secondary action: percikan menemani, tidak mendahului.
    star.style.transformOrigin = '869px 420px';
    run(star, [
        { transform: 'scale(0) rotate(-120deg)', easing: EASE.settle },
        { transform: 'scale(1.75) rotate(20deg)', offset: 0.45, easing: 'ease-in-out' },
        { transform: 'scale(.85) rotate(-6deg)', offset: 0.72, easing: 'ease-in-out' },
        { transform: 'none' },
    ], { duration: 640, delay: landed });
    sparks.style.transformOrigin = '869px 420px';
    sparks.animate([
        { transform: 'scale(.4)', opacity: 0 },
        { transform: 'scale(1)', opacity: 1, offset: 0.4 },
        { transform: 'scale(1.35)', opacity: 0 },
    ], { duration: 520, delay: landed + 120, easing: 'ease-out' });
}

/* ---------- Navbar landing ---------- */

function bindNavbar(bar) {
    const button = bar.querySelector('[data-navbar-tombol]');
    const panel = bar.querySelector('[data-navbar-panel]');
    const nav = bar.querySelector('[data-navbar-tautan]');
    const ink = bar.querySelector('[data-navbar-tinta]');
    const links = [...nav.querySelectorAll('a')];
    const sections = links.map((link) => document.querySelector(link.hash));
    let current = null;

    const underline = (link) => {
        ink.style.opacity = link ? 1 : 0;
        if (link) {
            ink.style.transform = `translateX(${link.offsetLeft + 16}px)`;
            ink.style.width = `${link.offsetWidth - 32}px`;
        }
    };

    const setMenu = (open) => {
        panel.toggleAttribute('data-buka', open);
        bar.toggleAttribute('data-menu', open);
        button.setAttribute('aria-expanded', open);
        button.querySelector('span').textContent = open ? 'Tutup' : 'Menu';
        button.querySelector('.uicon').classList.toggle('fi-rr-cross', open);
        button.querySelector('.uicon').classList.toggle('fi-rr-menu-burger', !open);
    };

    const read = () => {
        bar.toggleAttribute('data-gulir', window.scrollY > 12);

        const line = window.innerHeight * 0.4;
        const index = sections.findIndex((section) => {
            const rect = section.getBoundingClientRect();
            return rect.top <= line && rect.bottom > line;
        });
        const active = links[index] ?? null;
        if (active === current) return;

        current = active;
        links.forEach((link) => (link === active ? link.setAttribute('aria-current', 'true') : link.removeAttribute('aria-current')));
        underline(active);
    };

    links.forEach((link) => {
        link.addEventListener('pointerenter', () => underline(link));
        link.addEventListener('focus', () => underline(link));
        link.addEventListener('click', () => setMenu(false));
    });
    nav.addEventListener('pointerleave', () => underline(current));
    nav.addEventListener('focusout', () => underline(current));

    button.addEventListener('click', () => setMenu(!panel.hasAttribute('data-buka')));
    bar.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel.hasAttribute('data-buka')) {
            setMenu(false);
            button.focus();
        }
    });
    bar.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !bar.contains(event.relatedTarget)) setMenu(false);
    });
    document.addEventListener('pointerdown', (event) => bar.contains(event.target) || setMenu(false));

    window.addEventListener('scroll', read, { passive: true });
    window.addEventListener('resize', () => underline(current));
    document.fonts?.ready.then(() => underline(current));
    read();
}

/* ---------- Tombol jeda untuk teks yang mengapung ---------- */

function bindPause(button) {
    const root = document.documentElement;

    const set = (paused) => {
        root.toggleAttribute('data-jeda', paused);
        const label = paused ? 'Jalankan gerakan' : 'Hentikan gerakan';
        button.setAttribute('aria-label', label);
        button.title = label;
    };

    let paused = false;
    try {
        paused = localStorage.getItem('aksara-jeda') === '1';
    } catch { /* penyimpanan browser diblokir: pilihan hanya berlaku di halaman ini */ }
    set(paused);

    button.addEventListener('click', () => {
        paused = !paused;
        set(paused);
        try {
            localStorage.setItem('aksara-jeda', paused ? '1' : '0');
        } catch { /* sama seperti di atas */ }
    });
}

/* ---------- Lipatan warna antar-bagian naik mengikuti gulir ---------- */

function bindFold(fold) {
    if (reduced()) {
        fold.style.setProperty('--naik', 1);
        return;
    }

    const read = () => {
        const rect = fold.getBoundingClientRect();
        const seen = (window.innerHeight - rect.top) / (window.innerHeight * 0.7);
        fold.style.setProperty('--naik', Math.max(0, Math.min(1, seen)).toFixed(3));
    };

    window.addEventListener('scroll', read, { passive: true });
    window.addEventListener('resize', read);
    read();
}

/* ---------- Sidebar: animasi hanya saat dibuka atau ditutup pengguna ---------- */

function bindSidebar(sidebar) {
    let timer = null;

    // Fase capture, supaya penanda sudah terpasang sebelum Flux mengubah lebarnya.
    document.addEventListener('click', (event) => {
        if (reduced() || !event.target.closest('[data-flux-sidebar]')) return;
        if (event.target.closest('a')) return;

        sidebar.setAttribute('data-gerak', '');
        clearTimeout(timer);
        timer = setTimeout(() => sidebar.removeAttribute('data-gerak'), 450);
    }, true);
}

/* ---------- Geser waktu kumpul, lihat XP-nya (rumus sama dengan GamificationService) ---------- */

function bindXpDemo(root) {
    const input = root.querySelector('input');
    const out = root.querySelector('[data-xp]');
    const note = root.querySelector('[data-note]');
    const days = Number(input.dataset.days);
    let last = null;

    const update = () => {
        const left = days - Number(input.value);
        const xp = left < 0 ? Number(root.dataset.late) : Number(root.dataset.base) + Math.round((Number(root.dataset.bonus) * left) / days);
        const text = left < 0 ? 'Lewat deadline. Tetap diterima, XP kecil.'
            : left === 0 ? 'Tepat di deadline. Masih dihitung tepat waktu.'
                : `${left} hari sebelum deadline.`;

        input.style.setProperty('--at', `${(Number(input.value) / Number(input.max)) * 100}%`);
        input.setAttribute('aria-valuetext', `${text} ${xp} XP`);
        out.textContent = xp;
        note.textContent = text;
        root.toggleAttribute('data-telat', left < 0);

        // 1 squash & stretch: angka membal ke arah perubahannya.
        if (last !== null && last !== xp && !reduced()) {
            const up = xp > last;
            out.animate([
                { transform: up ? 'scale(.9, 1.18) translateY(-6%)' : 'scale(1.14, .82) translateY(6%)' },
                { transform: 'none' },
            ], { duration: 320, easing: EASE.over });
        }
        last = xp;
    };

    input.addEventListener('input', update);
    update();
}

/* ---------- Garis tinta yang memanjang mengikuti gulir ---------- */

function bindInkTrail(trail) {
    const line = trail.querySelector('[data-line]');
    if (reduced()) {
        return;
    }
    const nib = trail.querySelector('[data-nib]');
    const length = line.getTotalLength();
    const box = line.ownerSVGElement.viewBox.baseVal;
    let shown = 0;
    let target = 0;
    let frame = null;

    // Titik di garis dicari menurut tinggi, supaya ujung pena sejajar dengan posisi baca.
    const pointAt = (y) => {
        let [low, high] = [0, length];
        for (let i = 0; i < 14; i++) {
            const mid = (low + high) / 2;
            if (line.getPointAtLength(mid).y < y) low = mid; else high = mid;
        }
        return line.getPointAtLength(low);
    };

    const paint = () => {
        const gap = target - shown;
        // 5 follow through + 6 slow out: pena menyusul gulir, tidak menempel kaku.
        shown += gap * 0.14;
        if (Math.abs(gap) < 0.0005) shown = target;

        const p = pointAt(shown * box.height);
        trail.style.setProperty('--ink', `${shown * 100}%`);
        nib.style.left = `${(p.x / box.width) * 100}%`;
        nib.style.top = `${shown * 100}%`;
        nib.style.setProperty('--lean', `${Math.max(-26, Math.min(26, gap * 260))}deg`);

        frame = shown === target ? null : requestAnimationFrame(paint);
    };

    const read = () => {
        const rect = trail.getBoundingClientRect();
        target = Math.max(0, Math.min(1, (window.innerHeight * 0.62 - rect.top) / rect.height));
        frame ??= requestAnimationFrame(paint);
    };

    window.addEventListener('scroll', read, { passive: true });
    window.addEventListener('resize', read);
    read();
}

/* ---------- Adegan yang dimainkan sekali saat terlihat ---------- */

function bindScenes(scope) {
    const scenes = scope.querySelectorAll('[data-scene]');
    if (reduced()) {
        return;
    }

    const watcher = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.dataset.scene = 'play';
            watcher.unobserve(entry.target);
        }
    }), { threshold: 0.45 });

    scenes.forEach((scene) => {
        scene.dataset.scene = 'wait';
        watcher.observe(scene);
    });
}

/* ---------- Dashboard ---------- */

function countUp(element) {
    const end = Number(element.dataset.count);
    if (reduced() || end === 0) {
        return;
    }

    const duration = 900;
    const begin = performance.now();
    const tick = (now) => {
        const t = Math.min(1, (now - begin) / duration);
        element.textContent = Math.round(end * (1 - (1 - t) ** 4)).toLocaleString('id-ID');
        if (t < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
}

function bindCountdown(element) {
    const deadline = Number(element.dataset.deadline) * 1000;

    const update = () => {
        const seconds = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
        const [days, hours, minutes] = [Math.floor(seconds / 86400), Math.floor((seconds % 86400) / 3600), Math.floor((seconds % 3600) / 60)];

        element.textContent = seconds === 0 ? 'Deadline lewat'
            : days > 0 ? `${days} hari ${hours} jam lagi`
                : hours > 0 ? `${hours} jam ${minutes} menit lagi`
                    : `${minutes} menit ${seconds % 60} detik lagi`;
        element.closest('[data-tugas]')?.toggleAttribute('data-mepet', seconds > 0 && seconds < 86400);

        if (!element.isConnected) clearInterval(timer);
    };

    const timer = setInterval(update, 1000);
    update();
}

function start() {
    const once = (selector, bind) => document.querySelectorAll(selector).forEach((element) => {
        if (element.dataset.siap) return;
        element.dataset.siap = '1';
        bind(element);
    });

    once('[data-logo]', (stage) => {
        if (!reduced()) {
            playLogo(stage);
        }
        stage.addEventListener('click', () => reduced() || playLogo(stage));
    });
    once('[data-navbar]', bindNavbar);
    once('[data-jeda-tombol]', bindPause);
    once('[data-peralihan]', bindFold);
    once('ui-sidebar', bindSidebar);
    once('[data-xp-demo]', bindXpDemo);
    once('[data-trail]', bindInkTrail);
    once('[data-adegan]', bindScenes);
    once('[data-count]', countUp);
    once('[data-deadline]', bindCountdown);
}

document.addEventListener('DOMContentLoaded', start);
document.addEventListener('livewire:navigated', start);
