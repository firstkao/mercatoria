/**
 * Editor Halaman Preorder — daftar blok banner; tiap blok = satu paket lengkap:
 * banner + periode mulai–selesai + ketentuan bonus + tahap minimum pembelian.
 * Struktur konten (JSON v4, disimpan di kolom `content`):
 *   { v: 4,
 *     blocks: [{ banner: string|null, start: 'Y-m-d'|null, end: 'Y-m-d'|null,
 *                bonus: { nominal: int, items: int },
 *                tiers: [{ min: int, cols: 1..5, items: [{ img, note }] }] }] }
 * Path gambar selalu relatif 'preorder/<file>' (disk local = storage privat).
 * Kalimat ketentuan bonus & SEO dibentuk sistem — bukan dari editor.
 */
(function () {
    const root = document.getElementById('preorder-editor');
    if (!root) return;

    const uploadUrl = root.dataset.uploadUrl;
    const csrf = root.dataset.csrf;
    const contentField = document.getElementById('content-field');
    const blocksHost = document.getElementById('pe-blocks');

    let state = { v: 4, blocks: [newBlock()] };

    function newBlock() {
        return {
            banner: null,
            start: '',
            end: '',
            bonus: { nominal: '', items: '' },
            tiers: [newTier(3)],
        };
    }

    function newTier(cols) {
        const n = Math.min(5, Math.max(1, cols || 3));
        return { min: '', cols: n, items: Array.from({ length: n }, () => ({ img: null, note: '' })) };
    }

    function initialState() {
        try {
            const seed = JSON.parse(contentField.value || 'null');
            if (!seed || !Array.isArray(seed.blocks) && !Array.isArray(seed.tiers)) return;

            let rawBlocks;
            if (seed.v === 4 && Array.isArray(seed.blocks)) {
                rawBlocks = seed.blocks;
            } else if (seed.v === 3 && Array.isArray(seed.tiers)) {
                // Konten v3 lama: satu blok dengan periode di ketentuan bonus.
                rawBlocks = [{
                    banner: seed.banner || null,
                    start: (seed.bonus && seed.bonus.start) || '',
                    end: (seed.bonus && seed.bonus.end) || '',
                    bonus: {
                        nominal: seed.bonus && seed.bonus.nominal != null ? String(seed.bonus.nominal) : '',
                        items: seed.bonus && seed.bonus.items != null ? String(seed.bonus.items) : '',
                    },
                    tiers: seed.tiers,
                }];
            } else if (seed.v === 2 && Array.isArray(seed.rows)) {
                // Konten v2 lama: baris foto jadi blok tanpa banner/periode/bonus.
                rawBlocks = [{ banner: null, start: '', end: '', bonus: { nominal: '', items: '' }, tiers: seed.rows.map((r) => ({ min: '', cols: r.cols, items: r.images })) }];
            }

            if (Array.isArray(rawBlocks)) {
                state.blocks = rawBlocks.slice(0, 50).map((b) => ({
                    banner: b.banner || null,
                    start: b.start || '',
                    end: b.end || '',
                    bonus: {
                        nominal: b.bonus && b.bonus.nominal != null ? String(b.bonus.nominal) : '',
                        items: b.bonus && b.bonus.items != null ? String(b.bonus.items) : '',
                    },
                    tiers: (b.tiers || []).slice(0, 80).map((t) => ({
                        min: t.min !== null && t.min !== undefined ? String(t.min) : '',
                        cols: Math.min(5, Math.max(1, parseInt(t.cols, 10) || 3)),
                        items: (t.items || []).slice(0, 5).map((i) => (
                            i && typeof i === 'object' ? { img: i.img || null, note: i.note || '' } : null
                        )),
                    })),
                }));
                if (!state.blocks.length) state.blocks = [newBlock()];
                else state.blocks.forEach((b) => { if (!b.tiers.length) b.tiers = [newTier(3)]; });
            }
        } catch (e) { /* konten legacy HTML — mulai dari kosong */ }
    }

    function syncField() {
        contentField.value = JSON.stringify(state);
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

    // ── Satu blok banner ──
    function moveTier(block, from, to) {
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

    function renderTier(block, tier, index) {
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
            nav.appendChild(el('button', { type: 'button', class: 'pe-btn', text: '↑', title: 'Naikkan tahap', onclick: () => moveTier(block, index, index - 1) }));
        }
        if (index < block.tiers.length - 1) {
            nav.appendChild(el('button', { type: 'button', class: 'pe-btn', text: '↓', title: 'Turunkan tahap', onclick: () => moveTier(block, index, index + 1) }));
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

    function renderBlock(block, index) {
        const card = el('div', { class: 'pe-block' });

        // Kepala blok: judul + hapus blok
        const head = el('div', { class: 'pe-block-head' });
        head.appendChild(el('h2', { class: 'pe-block-title', text: 'Banner ' + (index + 1) }));
        const headActions = el('div', { class: 'pe-row-actions' });
        headActions.appendChild(el('button', {
            type: 'button', class: 'pe-btn pe-btn-danger', text: 'Hapus Banner Ini',
            onclick: () => {
                state.blocks.splice(index, 1);
                if (!state.blocks.length) state.blocks = [newBlock()];
                render();
            },
        }));
        head.appendChild(headActions);
        card.appendChild(head);

        // Bagian 1: banner + periode
        const secBanner = el('div', { class: 'pe-block-section' });
        secBanner.appendChild(el('p', { class: 'pe-block-hint', text: 'Foto lebar penuh di bagian atas blok + masa preorder banner ini.' }));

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
        secBanner.appendChild(frame);
        const bannerActions = el('div', { class: 'pe-row-actions', style: 'margin:8px 0 14px;' });
        bannerActions.appendChild(pick);
        if (block.banner) {
            bannerActions.appendChild(el('button', { type: 'button', class: 'pe-btn pe-btn-danger', text: 'Hapus Banner', onclick: () => { block.banner = null; render(); } }));
        }
        bannerActions.appendChild(input);
        secBanner.appendChild(bannerActions);

        const periodWrap = el('div', { style: 'display:flex; gap:16px; flex-wrap:wrap;' });
        const startWrap = el('label', { class: 'pe-date-wrap' });
        startWrap.appendChild(el('span', { text: 'Mulai' }));
        const startInput = el('input', {
            type: 'date', class: 'pe-date-input', value: block.start,
            onchange: () => { block.start = startInput.value; syncField(); },
        });
        startWrap.appendChild(startInput);
        periodWrap.appendChild(startWrap);

        const endWrap = el('label', { class: 'pe-date-wrap' });
        endWrap.appendChild(el('span', { text: 'Selesai' }));
        const endInput = el('input', {
            type: 'date', class: 'pe-date-input', value: block.end,
            onchange: () => { block.end = endInput.value; syncField(); },
        });
        endWrap.appendChild(endInput);
        periodWrap.appendChild(endWrap);
        secBanner.appendChild(periodWrap);
        card.appendChild(secBanner);

        // Bagian 2: ketentuan bonus (kalimat dibentuk sistem)
        const secBonus = el('div', { class: 'pe-block-section' });
        secBonus.appendChild(el('p', { class: 'pe-block-hint', text: 'Kalimat "Ketentuan Bonus" dibentuk otomatis dari 2 nilai ini + tanggal periode di atas.' }));
        const bonusWrap = el('div', { style: 'display:flex; gap:16px; flex-wrap:wrap;' });
        const nominalWrap = el('div');
        nominalWrap.appendChild(el('label', { class: 'pe-field-label', text: 'Bonus maksimal (¥)' }));
        nominalWrap.appendChild(el('input', {
            type: 'number', min: '0', max: '9999999', step: '1', placeholder: 'cth: 1340',
            class: 'pe-num-input', value: block.bonus.nominal,
            oninput: () => { block.bonus.nominal = nominalWrap.querySelector('input').value; syncField(); },
        }));
        bonusWrap.appendChild(nominalWrap);
        const itemsWrap = el('div');
        itemsWrap.appendChild(el('label', { class: 'pe-field-label', text: 'Maks item bonus' }));
        itemsWrap.appendChild(el('input', {
            type: 'number', min: '0', max: '99', step: '1', placeholder: 'cth: 5',
            class: 'pe-num-input', value: block.bonus.items,
            oninput: () => { block.bonus.items = itemsWrap.querySelector('input').value; syncField(); },
        }));
        bonusWrap.appendChild(itemsWrap);
        secBonus.appendChild(bonusWrap);
        card.appendChild(secBonus);

        // Bagian 3: tahap minimum pembelian
        const secTiers = el('div', { class: 'pe-block-section' });
        secTiers.appendChild(el('p', { class: 'pe-block-hint', text: 'Tiap tahap = nominal minimum ¥ + 1–5 foto bonus + catatan kecil per foto (opsional).' }));
        const tiersHost = el('div', { style: 'display:flex; flex-direction:column; gap:16px;' });
        block.tiers.forEach((tier, i) => tiersHost.appendChild(renderTier(block, tier, i)));
        secTiers.appendChild(tiersHost);
        secTiers.appendChild(el('button', {
            type: 'button', class: 'pe-btn pe-btn-dark', text: '+ Tambah Tahap', style: 'margin-top:12px;',
            onclick: () => { block.tiers.push(newTier(3)); render(); },
        }));
        card.appendChild(secTiers);

        return card;
    }

    function render() {
        blocksHost.innerHTML = '';
        state.blocks.forEach((block, i) => blocksHost.appendChild(renderBlock(block, i)));
        syncField();
    }

    document.getElementById('pe-add-block').addEventListener('click', () => {
        state.blocks.push(newBlock());
        render();
        blocksHost.scrollIntoView({ behavior: 'smooth', block: 'end' });
    });

    initialState();
    render();
})();
