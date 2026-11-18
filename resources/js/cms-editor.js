import grapesjs from 'grapesjs';
import presetWebpage from 'grapesjs-preset-webpage';
import 'grapesjs/dist/css/grapes.min.css';

const container = document.getElementById('gjs');

if (container) {
    const form = document.getElementById('preorder-form');
    const contentField = document.getElementById('content-field');
    const previewDialog = document.getElementById('preview-dialog');
    const previewBody = document.getElementById('preview-body');
    const uploadUrl = container.dataset.uploadUrl || '';
    const csrf = container.dataset.csrf || '';
    const template = document.createElement('template');
    template.innerHTML = contentField.value;

    const savedStyles = template.content.querySelector('style[data-cms-editor-style]');
    const initialStyles = savedStyles?.textContent ?? '';
    savedStyles?.remove();

    // Placeholder 1:1 untuk sel galeri (data-URI, tidak butuh jaringan).
    const placeholder = (label) => 'data:image/svg+xml;utf8,'
        + encodeURIComponent(
            `<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600"><rect width="100%" height="100%" fill="#E5E7EB"/>`
            + `<text x="50%" y="50%" font-family="sans-serif" font-size="26" fill="#9CA3AF" text-anchor="middle" dominant-baseline="middle">${label}</text></svg>`
        );

    const galleryHtml = (count) => {
        const cells = Array.from({ length: count }, (_, i) =>
            `<img src="${placeholder('Foto ' + (i + 1))}" alt="Foto hadiah ${i + 1}">`
        ).join('');

        return `<div class="preorder-gallery preorder-gallery--${count}">${cells}</div>`;
    };

    const blocks = [
        {
            id: 'banner',
            label: 'Banner PO',
            category: 'Banner',
            content: '<section class="preorder-banner"><h2 class="preorder-banner__title">Judul Pre-Order</h2>'
                + '<p class="preorder-banner__sub">Teks pendukung banner. Ganti gambar lewat Style → Background.</p></section>',
        },
        {
            id: 'gallery-3',
            label: 'Galeri 3 Foto',
            category: 'Galeri',
            content: galleryHtml(3),
        },
        {
            id: 'gallery-4',
            label: 'Galeri 4 Foto',
            category: 'Galeri',
            content: galleryHtml(4),
        },
        { id: 'heading', label: 'Heading', category: 'Text', content: '<h2>Judul</h2>' },
        { id: 'paragraph', label: 'Paragraph', category: 'Text', content: '<p>Tulis paragraf di sini.</p>' },
        {
            id: 'text',
            label: 'Teks Bebas',
            category: 'Text',
            content: '<div class="preorder-text"><h3>Judul bagian</h3><p>Tulis keterangan di sini.</p></div>',
        },
        { id: 'image', label: 'Image', category: 'Media', content: { type: 'image' } },
        { id: 'divider', label: 'Divider', category: 'Layout', content: '<hr>' },
        { id: 'columns-1', label: '1 Kolom', category: 'Kolom', content: '<div class="preorder-columns preorder-columns--1"><div>Kolom</div></div>' },
        { id: 'columns-2', label: '2 Kolom', category: 'Kolom', content: '<div class="preorder-columns preorder-columns--2"><div>Kolom 1</div><div>Kolom 2</div></div>' },
        { id: 'columns-3', label: '3 Kolom', category: 'Kolom', content: '<div class="preorder-columns preorder-columns--3"><div>Kolom 1</div><div>Kolom 2</div><div>Kolom 3</div></div>' },
        { id: 'columns-4', label: '4 Kolom', category: 'Kolom', content: '<div class="preorder-columns preorder-columns--4"><div>Kolom 1</div><div>Kolom 2</div><div>Kolom 3</div><div>Kolom 4</div></div>' },
        { id: 'spacer', label: 'Spacer', category: 'Layout', content: '<div style="height: 40px;"></div>' },
        { id: 'custom-html', label: 'HTML custom', category: 'Advanced', content: '<div data-gjs-type="text">HTML custom</div>' },
    ];

    const defaultStyles = `
        .preorder-columns { display: grid; gap: 1rem; }
        .preorder-columns--1 { grid-template-columns: 1fr; }
        .preorder-columns--2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .preorder-columns--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .preorder-columns--4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }

        .preorder-banner {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: .75rem; min-height: 320px; padding: 48px 24px; text-align: center;
            color: #fff; background-color: #111827; background-size: cover; background-position: center;
        }
        .preorder-banner__title { margin: 0; font-size: 2rem; line-height: 1.2; }
        .preorder-banner__sub { margin: 0; font-size: 1rem; opacity: .9; }

        .preorder-gallery { display: grid; gap: 1rem; }
        .preorder-gallery--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .preorder-gallery--4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .preorder-gallery img { width: 100%; height: auto; border-radius: 12px; display: block; }

        .preorder-text h3 { margin: 0 0 .5rem; }
        .preorder-text p { margin: 0; }

        @media (max-width: 640px) {
            .preorder-columns--2, .preorder-columns--3, .preorder-columns--4,
            .preorder-gallery--3, .preorder-gallery--4 { grid-template-columns: 1fr; }
        }
    `;

    const editor = grapesjs.init({
        container,
        height: '650px',
        storageManager: false,
        noticeOnUnload: false,
        plugins: [presetWebpage],
        pluginsOpts: {
            [presetWebpage]: { blocks: [] },
        },
        assetManager: {
            uploadName: 'files[]',
            multiUpload: true,
            autoAdd: true,
            // Upload langsung ke storage privat lewat endpoint admin (bukan CDN).
            uploadFile: async (e) => {
                const files = e.dataTransfer ? e.dataTransfer.files : e.target.files;

                if (!files || !files.length || !uploadUrl) {
                    return;
                }

                const body = new FormData();
                Array.from(files).forEach((file) => body.append('files[]', file));

                try {
                    const response = await fetch(uploadUrl, {
                        method: 'POST',
                        body,
                        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                    });

                    const json = await response.json();
                    (json.data || []).forEach((asset) => editor.AssetManager.add(asset));
                } catch (error) {
                    console.error('Upload gambar gagal', error);
                }
            },
        },
        blockManager: {
            appendTo: '#gjs-blocks',
            blocks,
        },
    });

    editor.setComponents(template.innerHTML);
    editor.setStyle(initialStyles || defaultStyles);

    form.addEventListener('submit', () => {
        contentField.value = `${editor.getHtml()}<style data-cms-editor-style>${editor.getCss()}</style>`;
    });

    window.previewContent = () => {
        previewBody.innerHTML = `${editor.getHtml()}<style>${editor.getCss()}</style>`;
        previewDialog.showModal();
    };

    window.openPreorderAssets = () => editor.runCommand('open-assets');
}
