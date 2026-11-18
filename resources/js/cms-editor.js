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

    // Blok final sesuai permintaan Klien: banner, teks, dan baris 3/4/5 foto.
    const blocks = [
        {
            id: 'banner-hero',
            label: 'Banner Atas',
            category: 'Layout',
            content: '<section class="preorder-hero">'
                + `<img class="preorder-hero__bg" src="${placeholder('Banner')}" alt="Banner pre-order">`
                + '<div class="preorder-hero__overlay">'
                + '<h2 class="preorder-hero__title">Judul Pre-Order</h2>'
                + '<p class="preorder-hero__sub">Tulis subjudul atau info singkat pre-order di sini.</p>'
                + '</div></section>',
        },
        {
            id: 'text',
            label: 'Teks',
            category: 'Layout',
            content: '<div class="preorder-text"><p>Tulis paragraf keterangan produk di sini.</p></div>',
        },
        { id: 'gallery-5', label: 'Baris 5 Foto', category: 'Galeri', content: galleryHtml(5) },
        { id: 'gallery-4', label: 'Baris 4 Foto', category: 'Galeri', content: galleryHtml(4) },
        { id: 'gallery-3', label: 'Baris 3 Foto', category: 'Galeri', content: galleryHtml(3) },
    ];

    const defaultStyles = `
        .preorder-hero {
            position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center;
            min-height: 380px; padding: 56px 24px; text-align: center; color: #fff; background-color: #111827;
        }
        .preorder-hero__bg {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            object-fit: cover; display: block;
        }
        .preorder-hero__overlay {
            position: relative; z-index: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: .75rem; max-width: 820px;
        }
        .preorder-hero__title { margin: 0; font-size: 2.25rem; line-height: 1.2; }
        .preorder-hero__sub { margin: 0; font-size: 1.05rem; opacity: .92; }

        .preorder-text { max-width: 820px; margin: 0 auto; padding: 8px 0; }
        .preorder-text p { margin: 0 0 .75rem; }

        .preorder-gallery { display: grid; gap: 1rem; }
        .preorder-gallery--3 { grid-template-columns: repeat(3, 1fr); }
        .preorder-gallery--4 { grid-template-columns: repeat(4, 1fr); }
        .preorder-gallery--5 { grid-template-columns: repeat(5, 1fr); }
        .preorder-gallery img { width: 100%; height: auto; border-radius: 12px; display: block; }

        @media (max-width: 900px) {
            .preorder-gallery--5 { grid-template-columns: repeat(3, 1fr); }
            .preorder-gallery--4 { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 640px) {
            .preorder-gallery--3, .preorder-gallery--4, .preorder-gallery--5 { grid-template-columns: repeat(2, 1fr); }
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
