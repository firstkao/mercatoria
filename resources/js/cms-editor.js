/**
 * Editor Halaman Preorder — galeri foto sederhana, pengganti GrapesJS.
 * Struktur konten (JSON v2, disimpan di kolom `content`):
 *   { v: 2, title: string, banner: string|null, rows: [{ cols: 1..5, images: (string|null)[] }] }
 * Path gambar selalu relatif 'preorder/<file>' (disk local = storage privat).
 */
(function () {
    const root = document.getElementById('preorder-editor');
    if (!root) return;

    const uploadUrl = root.dataset.uploadUrl;
    const csrf = root.dataset.csrf;
    const contentField = document.getElementById('content-field');
    const rowsHost = document.getElementById('pe-rows');

    let state = { v: 2, title: '', banner: null, rows: [] };

    function initialState() {
        try {
            const seed = JSON.parse(contentField.value || 'null');
            if (seed && seed.v === 2 && Array.isArray(seed.rows)) {
                state = {
                    v: 2,
                    title: String(seed.title || ''),
                    banner: seed.banner || null,
                    rows: seed.rows.slice(0, 80).map((r) => ({
                        cols: Math.min(5, Math.max(1, parseInt(r.cols, 10) || 3)),
                        images: (r.images || []).slice(0, 5).map((p) => (p || null)),
                    })),
                };
            }
        } catch (e) { /* konten legacy HTML — mulai dari kosong */ }
        if (!state.rows.length) state.rows.push(newRow(3));
    }

    function newRow(cols) {
        const n = Math.min(5, Math.max(1, cols || 3));
        return { cols: n, images: Array.from({ length: n }, () => null) };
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

    // ── Baris ──
    function moveRow(from, to) {
        if (to < 0 || to >= state.rows.length) return;
        const [row] = state.rows.splice(from, 1);
        state.rows.splice(to, 0, row);
        render();
    }

    function moveImage(row, from, to) {
        if (to < 0 || to >= row.images.length) return;
        const [img] = row.images.splice(from, 1);
        row.images.splice(to, 0, img);
        render();
    }

    function renderRow(row, index) {
        const card = el('div', { class: 'pe-row-card' });

        // Bar atas: label + jumlah kolom + kontrol urutan/hapus
        const bar = el('div', { class: 'pe-row-bar' });
        const label = el('span', { class: 'pe-row-label', text: 'Baris ' + (index + 1) });
        bar.appendChild(label);

        const colsWrap = el('div', { class: 'pe-cols' });
        for (let n = 1; n <= 5; n++) {
            const b = el('button', {
                type: 'button',
                class: 'pe-col-btn' + (row.cols === n ? ' is-on' : ''),
                text: String(n),
                title: n + ' foto sebaris',
                onclick: () => {
                    row.cols = n;
                    while (row.images.length < n) row.images.push(null);
                    row.images = row.images.slice(0, n);
                    render();
                },
            });
            colsWrap.appendChild(b);
        }
        bar.appendChild(colsWrap);

        const nav = el('div', { class: 'pe-row-actions' });
        if (index > 0) {
            nav.appendChild(el('button', { type: 'button', class: 'pe-btn', text: '↑', title: 'Naikkan baris', onclick: () => moveRow(index, index - 1) }));
        }
        if (index < state.rows.length - 1) {
            nav.appendChild(el('button', { type: 'button', class: 'pe-btn', text: '↓', title: 'Turunkan baris', onclick: () => moveRow(index, index + 1) }));
        }
        nav.appendChild(el('button', {
            type: 'button', class: 'pe-btn pe-btn-danger', text: 'Hapus Baris',
            onclick: () => {
                state.rows.splice(index, 1);
                if (!state.rows.length) state.rows.push(newRow(3));
                render();
            },
        }));
        bar.appendChild(nav);
        card.appendChild(bar);

        // Grid slot foto — tampilan sama dengan hasil akhir
        const grid = el('div', { class: 'pe-grid', style: 'grid-template-columns:repeat(' + row.cols + ',1fr)' });
        row.images.forEach((path, slot) => {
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
                    row.images[slot] = p;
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

            const cellActions = el('div', { class: 'pe-slot-actions' });
            if (slot > 0) {
                cellActions.appendChild(el('button', { type: 'button', class: 'pe-btn pe-btn-tiny', text: '←', title: 'Geser kiri', onclick: () => moveImage(row, slot, slot - 1) }));
            }
            if (slot < row.images.length - 1) {
                cellActions.appendChild(el('button', { type: 'button', class: 'pe-btn pe-btn-tiny', text: '→', title: 'Geser kanan', onclick: () => moveImage(row, slot, slot + 1) }));
            }
            if (path) {
                cellActions.appendChild(el('button', {
                    type: 'button', class: 'pe-btn pe-btn-tiny pe-btn-danger', text: '×', title: 'Kosongkan slot',
                    onclick: () => { row.images[slot] = null; render(); },
                }));
            }
            if (cellActions.childNodes.length) cell.appendChild(cellActions);

            grid.appendChild(cell);
        });
        card.appendChild(grid);

        return card;
    }

    function render() {
        const titleInput = document.getElementById('pe-title');
        state.title = titleInput ? titleInput.value : state.title;
        rowsHost.innerHTML = '';
        state.rows.forEach((row, i) => rowsHost.appendChild(renderRow(row, i)));
        renderBanner();
        syncField();
    }

    document.getElementById('pe-add-row').addEventListener('click', () => {
        state.rows.push(newRow(3));
        render();
        rowsHost.scrollIntoView({ behavior: 'smooth', block: 'end' });
    });

    document.getElementById('pe-title').addEventListener('input', syncField);

    initialState();
    render();
})();
