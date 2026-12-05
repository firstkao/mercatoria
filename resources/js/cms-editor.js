/**
 * Editor Banner Preorder — satu entri = satu paket lengkap:
 * banner + periode mulai–selesai + ketentuan bonus + tahap minimum pembelian.
 * Tiap entri tersimpan sendiri (satu baris PreorderPage); di publik semua
 * entri aktif digabung jadi satu halaman /preorder-baru oleh controller.
 * Struktur konten (JSON v4, satu blok di kolom `content`):
 *   { v: 4, blocks: [{ banner, start, end, bonus: { nominal, items }, tiers: [...] }] }
 * Path gambar selalu relatif 'preorder/<file>' (disk local = storage privat).
 * Kalimat ketentuan bonus & SEO dibentuk sistem — bukan dari editor.
 */
(function () {
    const root = document.getElementById('preorder-editor');
    if (!root) return;

    const uploadUrl = root.dataset.uploadUrl;
    const csrf = root.dataset.csrf;
    const contentField = document.getElementById('content-field');
    const rowsHost = document.getElementById('pe-rows');

    let block = { banner: null, start: '', end: '', bonus: { nominal: '', items: '' }, tiers: [] };

    function newTier(cols) {
        const n = Math.min(5, Math.max(1, cols || 3));
        return { min: '', cols: n, items: Array.from({ length: n }, () => ({ img: null, note: '' })) };
    }

    function initialState() {
        block = { banner: null, start: '', end: '', bonus: { nominal: '', items: '' }, tiers: [newTier(3)] };
        try {
            const seed = JSON.parse(contentField.value || 'null');
            if (!seed) return;

            let raw = null;
            if (seed.v === 4 && Array.isArray(seed.blocks) && seed.blocks.length) {
                raw = seed.blocks[0];
            } else if (seed.v === 3 && Array.isArray(seed.tiers)) {
                // Konten v3 lama: periode & bonus ada di ketentuan bonus.
                raw = {
                    banner: seed.banner || null,
                    start: (seed.bonus && seed.bonus.start) || '',
                    end: (seed.bonus && seed.bonus.end) || '',
                    bonus: {
                        nominal: seed.bonus && seed.bonus.nominal != null ? String(seed.bonus.nominal) : '',
                        items: seed.bonus && seed.bonus.items != null ? String(seed.bonus.items) : '',
                    },
                    tiers: seed.tiers,
                };
            } else if (seed.v === 2 && Array.isArray(seed.rows)) {
                // Konten v2 lama: baris foto tanpa banner/periode/bonus.
                raw = { banner: null, start: '', end: '', bonus: { nominal: '', items: '' }, tiers: seed.rows.map((r) => ({ min: '', cols: r.cols, items: r.images })) };
            }

            if (raw) {
                block = {
                    banner: raw.banner || null,
                    start: raw.start || '',
                    end: raw.end || '',
                    bonus: {
                        nominal: raw.bonus && raw.bonus.nominal != null ? String(raw.bonus.nominal) : '',
                        items: raw.bonus && raw.bonus.items != null ? String(raw.bonus.items) : '',
                    },
                    tiers: (raw.tiers || []).slice(0, 80).map((t) => ({
                        min: t.min !== null && t.min !== undefined ? String(t.min) : '',
                        cols: Math.min(5, Math.max(1, parseInt(t.cols, 10) || 3)),
                        items: (t.items || []).slice(0, 5).map((i) => (
                            i && typeof i === 'object' ? { img: i.img || null, note: i.note || '' } : null
                        )),
                    })),
                };
                if (!block.tiers.length) block.tiers = [newTier(3)];
            }
        } catch (e) { /* konten legacy HTML — mulai dari kosong */ }
    }

    function syncField() {
        contentField.value = JSON.stringify({ v: 4, blocks: [block] });
    }

    function imageSrc(path) {
        return path ? root.dataset.storagePrefix + path : null;
    }

    function el(tag, attrs, children) {
        const node = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([k, v]) => {
            if (k === 'class') node.className = v;
            else if (k === 'style') node.setAttribute('style', v);
            else if (k === 'text') node.textContent = v;
            else if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
            else node.setAttribute(k, v);
        });
        (children || []).forEach((c) => c && node.appendChild(c));
        return node;
    }

    function uploadOne(file, cb) {
        const body = new FormData();
        body.append('files[]', file);
        fetch(uploadUrl, {
            method: 'POST',
            body,
            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        }).then((r) => r.json()).then((json) => {
            const asset = (json.data || [])[0];
            if (!asset || !asset.name) throw new Error('upload gagal');
            cb('preorder/' + asset.name);
        }).catch(() => alert('Upload gagal. Coba lagi.'));
    }

    function moveTier(from, to) {
        if (to < 0 || to >= block.tiers.length) return;
        const [tier] = block.tiers.splice(from, 1);
        block.tiers.splice(to, 0, tier);
        render();
    }

    function moveImage(tier, from, to) {
        if (to < 0 || to >= tier.items.length) return;
        const [img] = tier.items.splice(from, 1);
        tier.items.splice(to, 0, img);
        render();
    }

    function renderTier(tier, index) {
        const card = el('div', { class: 'pe-row-card' });

        const bar = el('div', { class: 'pe-row-bar' });
        const label = el('span', { class: 'pe-row-label', text: 'Tahap ' + (index + 1) });
        bar.appendChild(label);

        const minWrap = el('label', { class: 'pe-min-wrap', text: 'Min. ¥ ' });
        const minInput = el('input', {
            type: 'number', min: '0', max: '9999999', step: '1',
            class: 'pe-min-input', value: tier.min, placeholder: '0',
            oninput: () => { tier.min = minInput.value; syncField(); },
        });
        minWrap.appendChild(minInput);
        bar.appendChild(minWrap);

        const colsWrap = el('div', { class: 'pe-cols' });
        for (let n = 1; n <= 5; n++) {
            const b = el('button', {
                type: 'button',
                class: 'pe-col-btn' + (tier.cols === n ? ' is-on' : ''),
                text: String(n),
                title: n + ' foto sebaris',
                onclick: () => {
                    tier.cols = n;
                    while (tier.items.length < n) tier.items.push({ img: null, note: '' });
                    tier.items = tier.items.slice(0, n);
                    render();
                },
            });
            colsWrap.appendChild(b);
        }
        bar.appendChild(colsWrap);

        const nav = el('div', { class: 'pe-row-actions' });
        if (index > 0) {
            nav.appendChild(el('button', { type: 'button', class: 'pe-btn', text: '↑', title: 'Naikkan tahap', onclick: () => moveTier(index, index - 1) }));
        }
        if (index < block.tiers.length - 1) {
            nav.appendChild(el('button', { type: 'button', class: 'pe-btn', text: '↓', title: 'Turunkan tahap', onclick: () => moveTier(index, index + 1) }));
        }
        nav.appendChild(el('button', {
            type: 'button', class: 'pe-btn pe-btn-danger', text: 'Hapus Tahap',
            onclick: () => {
                block.tiers.splice(index, 1);
                if (!block.tiers.length) block.tiers.push(newTier(3));
                render();
            },
        }));
        bar.appendChild(nav);
        card.appendChild(bar);

        const grid = el('div', { class: 'pe-grid', style: 'grid-template-columns:repeat(' + tier.cols + ',1fr)' });
        tier.items.forEach((item, slot) => {
            const path = item ? item.img : null;
            const cell = el('div', { class: 'pe-cell' });
            const frame = el('div', { class: 'pe-frame' + (path ? ' has-img' : '') });
            if (path) frame.appendChild(el('img', { src: imageSrc(path), alt: '' }));
            else frame.appendChild(el('span', { text: '+ Foto' }));
            cell.appendChild(frame);

            const fileInput = el('input', { type: 'file', accept: '.jpg,.jpeg,.png,.webp', hidden: '' });
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (!file) return;
                fileInput.disabled = true;
                uploadOne(file, (p) => {
                    tier.items[slot] = { img: p, note: tier.items[slot] ? tier.items[slot].note : '' };
                    fileInput.disabled = false;
                    render();
                });
            });

            const pick = el('button', {
                type: 'button', class: 'pe-btn pe-btn-small', text: path ? 'Ganti' : 'Pilih',
                onclick: () => fileInput.click(),
            });
            cell.appendChild(pick);
            cell.appendChild(fileInput);

            const note = el('input', {
                type: 'text', maxlength: '120', class: 'pe-note',
                value: item ? item.note : '',
                placeholder: 'Catatan kecil (cth: random item)',
                oninput: () => {
                    tier.items[slot] = { img: tier.items[slot] ? tier.items[slot].img : null, note: note.value };
                    syncField();
                },
            });
            cell.appendChild(note);

            const cellActions = el('div', { class: 'pe-slot-actions' });
            if (slot > 0) {
                cellActions.appendChild(el('button', { type: 'button', class: 'pe-btn pe-btn-tiny', text: '←', title: 'Geser kiri', onclick: () => moveImage(tier, slot, slot - 1) }));
            }
            if (slot < tier.items.length - 1) {
                cellActions.appendChild(el('button', { type: 'button', class: 'pe-btn pe-btn-tiny', text: '→', title: 'Geser kanan', onclick: () => moveImage(tier, slot, slot + 1) }));
            }
            if (path) {
                cellActions.appendChild(el('button', {
                    type: 'button', class: 'pe-btn pe-btn-tiny pe-btn-danger', text: '×', title: 'Kosongkan slot',
                    onclick: () => { tier.items[slot] = { img: null, note: tier.items[slot] ? tier.items[slot].note : '' }; render(); },
                }));
            }
            if (cellActions.childNodes.length) cell.appendChild(cellActions);

            grid.appendChild(cell);
        });
        card.appendChild(grid);

        return card;
    }

    function renderBanner() {
        const host = document.getElementById('pe-banner');
        host.innerHTML = '';
        const frame = el('div', { class: 'pe-frame pe-banner-frame' + (block.banner ? ' has-img' : '') });
        if (block.banner) {
            frame.appendChild(el('img', { src: imageSrc(block.banner), alt: '' }));
        } else {
            frame.appendChild(el('span', { text: 'Banner besar (lebar penuh)' }));
        }
        const input = el('input', { type: 'file', accept: '.jpg,.jpeg,.png,.webp', hidden: '' });
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;
            input.disabled = true;
            uploadOne(file, (path) => {
                block.banner = path;
                input.disabled = false;
                render();
            });
        });
        const pick = el('button', { type: 'button', class: 'pe-btn pe-btn-dark', text: block.banner ? 'Ganti Banner' : 'Pilih Banner' });
        pick.addEventListener('click', () => input.click());
        host.appendChild(frame);
        const actions = el('div', { class: 'pe-row-actions', style: 'margin-top:8px;' });
        actions.appendChild(pick);
        if (block.banner) {
            actions.appendChild(el('button', { type: 'button', class: 'pe-btn pe-btn-danger', text: 'Hapus Banner', onclick: () => { block.banner = null; render(); } }));
        }
        host.appendChild(actions);
        host.appendChild(input);
    }

    function render() {
        renderBanner();
        rowsHost.innerHTML = '';
        block.tiers.forEach((tier, i) => rowsHost.appendChild(renderTier(tier, i)));
        document.getElementById('pe-start').value = block.start;
        document.getElementById('pe-end').value = block.end;
        document.getElementById('pe-bonus-nominal').value = block.bonus.nominal;
        document.getElementById('pe-bonus-items').value = block.bonus.items;
        syncField();
    }

    document.getElementById('pe-add-row').addEventListener('click', () => {
        block.tiers.push(newTier(3));
        render();
        rowsHost.scrollIntoView({ behavior: 'smooth', block: 'end' });
    });

    document.getElementById('pe-start').addEventListener('change', () => { block.start = document.getElementById('pe-start').value; syncField(); });
    document.getElementById('pe-end').addEventListener('change', () => { block.end = document.getElementById('pe-end').value; syncField(); });

    // Banner & periode wajib — form tidak boleh disimpan setengah isi.
    document.getElementById('preorder-form').addEventListener('submit', (e) => {
        const missing = [];
        if (!block.banner) missing.push('banner');
        if (!block.start) missing.push('tanggal mulai');
        if (!block.end) missing.push('tanggal selesai');
        if (missing.length) {
            e.preventDefault();
            window.adminAlert('Lengkapi dulu: ' + missing.join(', ') + '.');
            if (!block.banner) {
                const frame = document.querySelector('#pe-banner .pe-frame');
                if (frame) frame.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                (document.getElementById(block.start ? 'pe-end' : 'pe-start')).focus();
            }
            return;
        }
        if (block.end < block.start) {
            e.preventDefault();
            window.adminAlert('Tanggal selesai harus sama dengan atau setelah tanggal mulai.');
            document.getElementById('pe-end').focus();
        }
    });
    document.getElementById('pe-bonus-nominal').addEventListener('input', () => { block.bonus.nominal = document.getElementById('pe-bonus-nominal').value; syncField(); });
    document.getElementById('pe-bonus-items').addEventListener('input', () => { block.bonus.items = document.getElementById('pe-bonus-items').value; syncField(); });

    initialState();
    render();
})();
