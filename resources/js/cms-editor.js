/**
 * Editor Halaman Preorder — banner + ketentuan bonus + tahap minimum pembelian.
 * Struktur konten (JSON v3, disimpan di kolom `content`):
 *   { v: 3,
 *     bonus: { nominal: int, items: int, start: 'Y-m-d'|null, end: 'Y-m-d'|null },
 *     banner: string|null,
 *     tiers: [{ min: int, cols: 1..5, items: [{ img: string|null, note: string|null }] }] }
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

    let state = { v: 3, bonus: emptyBonus(), banner: null, tiers: [] };

    function emptyBonus() {
        return { nominal: null, items: null, start: '', end: '' };
    }

    function initialState() {
        try {
            const seed = JSON.parse(contentField.value || 'null');
            if (seed && seed.v === 3 && Array.isArray(seed.tiers)) {
                state = {
                    v: 3,
                    bonus: {
                        nominal: seed.bonus && seed.bonus.nominal !== null && seed.bonus.nominal !== undefined ? String(seed.bonus.nominal) : '',
                        items: seed.bonus && seed.bonus.items !== null && seed.bonus.items !== undefined ? String(seed.bonus.items) : '',
                        start: (seed.bonus && seed.bonus.start) || '',
                        end: (seed.bonus && seed.bonus.end) || '',
                    },
                    banner: seed.banner || null,
                    tiers: seed.tiers.slice(0, 80).map((t) => ({
                        min: t.min !== null && t.min !== undefined ? String(t.min) : '',
                        cols: Math.min(5, Math.max(1, parseInt(t.cols, 10) || 3)),
                        items: (t.items || []).slice(0, 5).map((i) => (
                            i && typeof i === 'object' ? { img: i.img || null, note: i.note || '' } : null
                        )),
                    })),
                };
            } else if (seed && seed.v === 2 && Array.isArray(seed.rows)) {
                // Konten v2 lama: baris foto jadi tahap tanpa nominal minimum.
                state.tiers = seed.rows.slice(0, 80).map((r) => ({
                    min: '',
                    cols: Math.min(5, Math.max(1, parseInt(r.cols, 10) || 3)),
                    items: (r.images || []).slice(0, 5).map((p) => ({ img: p || null, note: '' })),
                }));
            }
        } catch (e) { /* konten legacy HTML — mulai dari kosong */ }
        if (!state.tiers.length) state.tiers.push(newTier(3));
    }

    function newTier(cols) {
        const n = Math.min(5, Math.max(1, cols || 3));
        return { min: '', cols: n, items: Array.from({ length: n }, () => ({ img: null, note: '' })) };
    }

    function syncField() {
        contentField.value = JSON.stringify(state);
    }

    function syncBonus() {
        state.bonus = {
            nominal: document.getElementById('pe-bonus-nominal').value,
            items: document.getElementById('pe-bonus-items').value,
            start: document.getElementById('pe-bonus-start').value,
            end: document.getElementById('pe-bonus-end').value,
        };
        syncField();
    }

    function imageSrc(path) {
        return path ? root.dataset.storagePrefix + path : null;
    }

    function el(tag, attrs, children) {
        const node = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([k, v]) => {
            if (k === 'class') node.className = v;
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

    // ── Banner ──
    function renderBanner() {
        const host = document.getElementById('pe-banner');
        host.innerHTML = '';
        const frame = el('div', { class: 'pe-frame pe-banner-frame' + (state.banner ? ' has-img' : '') });
        if (state.banner) {
            frame.appendChild(el('img', { src: imageSrc(state.banner), alt: '' }));
        } else {
            frame.appendChild(el('span', { text: 'Banner besar (lebar penuh)' }));
        }
        const input = el('input', { type: 'file', accept: '.jpg,.jpeg,.png,.webp', hidden: '' });
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;
            input.disabled = true;
            uploadOne(file, (path) => {
                state.banner = path;
                input.disabled = false;
                render();
            });
        });
        const pick = el('button', { type: 'button', class: 'pe-btn pe-btn-dark', text: state.banner ? 'Ganti Banner' : 'Pilih Banner' });
        pick.addEventListener('click', () => input.click());
        host.appendChild(frame);
        const actions = el('div', { class: 'pe-row-actions' });
        actions.appendChild(pick);
        if (state.banner) {
            const clear = el('button', { type: 'button', class: 'pe-btn pe-btn-danger', text: 'Hapus Banner' });
            clear.addEventListener('click', () => { state.banner = null; render(); });
            actions.appendChild(clear);
        }
        host.appendChild(actions);
        host.appendChild(input);
    }

    // ── Tahap minimum pembelian ──
    function moveTier(from, to) {
        if (to < 0 || to >= state.tiers.length) return;
        const [tier] = state.tiers.splice(from, 1);
        state.tiers.splice(to, 0, tier);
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

        // Bar atas: label + nominal minimum + jumlah kolom + kontrol urutan/hapus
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
        if (index < state.tiers.length - 1) {
            nav.appendChild(el('button', { type: 'button', class: 'pe-btn', text: '↓', title: 'Turunkan tahap', onclick: () => moveTier(index, index + 1) }));
        }
        nav.appendChild(el('button', {
            type: 'button', class: 'pe-btn pe-btn-danger', text: 'Hapus Tahap',
            onclick: () => {
                state.tiers.splice(index, 1);
                if (!state.tiers.length) state.tiers.push(newTier(3));
                render();
            },
        }));
        bar.appendChild(nav);
        card.appendChild(bar);

        // Grid slot foto — tampilan sama dengan hasil akhir, plus catatan per foto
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

    function render() {
        rowsHost.innerHTML = '';
        state.tiers.forEach((tier, i) => rowsHost.appendChild(renderTier(tier, i)));
        renderBanner();
        syncField();
    }

    document.getElementById('pe-add-row').addEventListener('click', () => {
        state.tiers.push(newTier(3));
        render();
        rowsHost.scrollIntoView({ behavior: 'smooth', block: 'end' });
    });

    ['pe-bonus-nominal', 'pe-bonus-items', 'pe-bonus-start', 'pe-bonus-end'].forEach((id) => {
        document.getElementById(id).addEventListener('input', syncBonus);
    });

    initialState();
    render();
})();
