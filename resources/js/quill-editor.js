// Editor halaman CMS (Quill 2, Snow) — self-hosted lewat Vite.
// Auto-init di setiap halaman admin yang punya #editor[data-pages-editor]:
// form create/edit halaman, sinkron ke hidden input #content-field.
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const container = document.getElementById('editor');

if (container) {
    const form = document.getElementById('page-form');
    const contentField = document.getElementById('content-field');
    const uploadUrl = container.dataset.uploadUrl || '';
    const csrf = container.dataset.csrf || '';

    // Toolbar ramping: halaman CMS isinya kebanyakan teks.
    const quill = new Quill(container, {
        theme: 'snow',
        placeholder: 'Tulis isi halaman di sini…',
        modules: {
            toolbar: {
                container: [
                    [{ header: [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['blockquote'],
                    ['link', 'image'],
                    ['clean'],
                ],
                handlers: { image: () => pickImage() },
            },
        },
    });

    if (contentField?.value) {
        quill.root.innerHTML = contentField.value;
    }

    form?.addEventListener('submit', () => {
        contentField.value = quill.root.innerHTML;
    });

    // ── Gambar: upload ke server, bukan base64. ──
    const picker = document.createElement('input');
    picker.type = 'file';
    picker.accept = 'image/jpeg,image/png,image/webp';
    picker.style.display = 'none';
    document.body.appendChild(picker);

    const MAX_BYTES = 6 * 1024 * 1024; // selaras ketentuan upload D6.

    function pickImage() {
        picker.value = '';
        picker.click();
    }

    picker.addEventListener('change', () => {
        const file = picker.files?.[0];
        if (! file) {
            return;
        }
        if (file.size > MAX_BYTES) {
            alert('Ukuran gambar maksimal 6 MB.');
            return;
        }
        openAltDialog(file);
    });

    // Dialog alt text — biar gambar SEO-friendly, bukan cuma tempelan.
    const dialog = document.createElement('dialog');
    dialog.innerHTML = `
        <form method="dialog" style="font-family:inherit; width:340px;">
            <p style="margin:0 0 14px; font-size:14px; font-weight:600; color:#26222f;">Sisipkan Gambar</p>
            <div id="qe-thumb" style="margin-bottom:12px; text-align:center;"></div>
            <label style="display:block; font-size:12px; font-weight:500; color:#555; margin-bottom:6px;">
                Teks alternatif (alt) — jelaskan isi gambar singkat:
            </label>
            <input id="qe-alt" type="text" maxlength="120" placeholder="mis. Konfirmasi pembayaran lewat VA"
                   style="width:100%; box-sizing:border-box; border:1px solid #ddd; border-radius:8px; padding:9px 12px; font-size:13px;">
            <p id="qe-error" style="display:none; margin:8px 0 0; font-size:12px; color:#DC2626;"></p>
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:16px;">
                <button type="button" id="qe-cancel" style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:8px 14px; font-size:13px; font-weight:500; cursor:pointer;">Batal</button>
                <button type="button" id="qe-ok" style="border:none; background:#26222f; color:#fff; border-radius:8px; padding:8px 14px; font-size:13px; font-weight:600; cursor:pointer;">Sisipkan</button>
            </div>
        </form>`;
    dialog.style.cssText = 'border:1px solid #ddd; border-radius:16px; padding:22px; box-shadow:0 25px 50px rgba(0,0,0,.15);';
    document.body.appendChild(dialog);

    let pendingFile = null;

    function openAltDialog(file) {
        pendingFile = file;

        const altInput = dialog.querySelector('#qe-alt');
        const error = dialog.querySelector('#qe-error');
        const thumb = dialog.querySelector('#qe-thumb');

        altInput.value = file.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ').trim();
        error.style.display = 'none';
        thumb.innerHTML = '';
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.style.cssText = 'max-width:100%; max-height:110px; border-radius:8px;';
        thumb.appendChild(img);

        dialog.showModal();
        altInput.focus();
        altInput.select();
    }

    dialog.querySelector('#qe-cancel').addEventListener('click', () => {
        pendingFile = null;
        dialog.close();
    });

    dialog.querySelector('#qe-ok').addEventListener('click', () => {
        const alt = dialog.querySelector('#qe-alt').value.trim();
        const error = dialog.querySelector('#qe-error');

        if (alt === '') {
            error.textContent = 'Alt text wajib diisi — gambar tanpa keterangan tidak terbaca mesin pencari.';
            error.style.display = 'block';
            return;
        }
        if (! pendingFile) {
            dialog.close();
            return;
        }

        upload(pendingFile, alt);
    });

    async function upload(file, alt) {
        const ok = dialog.querySelector('#qe-ok');
        const error = dialog.querySelector('#qe-error');
        const original = ok.textContent;
        ok.disabled = true;
        ok.textContent = 'Mengunggah…';

        try {
            const body = new FormData();
            body.append('file', file);
            const res = await fetch(uploadUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body,
            });

            if (! res.ok) {
                let message = 'Upload gagal. Coba lagi.';
                try {
                    const json = await res.json();
                    message = json.message ?? Object.values(json.errors ?? {}).flat()[0] ?? message;
                } catch {}
                throw new Error(message);
            }

            const { src } = (await res.json()).data;
            const range = quill.getSelection(true);
            const index = range ? range.index : quill.getLength();
            quill.insertEmbed(index, 'image', src, 'user');
            quill.setSelection(index + 1, 0);
            pendingFile = null;
            dialog.close();
        } catch (e) {
            error.textContent = e instanceof Error ? e.message : 'Upload gagal.';
            error.style.display = 'block';
            ok.disabled = false;
            ok.textContent = original;
            return;
        }

        ok.disabled = false;
        ok.textContent = original;
    }

    // Preview — konten + CSS editor, tanpa toolbar.
    window.previewContent = function () {
        const previewBody = document.getElementById('preview-body');
        if (! previewBody) {
            return;
        }
        previewBody.innerHTML = quill.root.innerHTML;
        document.getElementById('preview-dialog')?.showModal();
    };
}
