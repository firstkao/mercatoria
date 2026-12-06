// Editor email template (Quill 2, Snow) — /office/email-templates.
// Toolbar hanya memakai format yang lolos sanitasi clean_html (config/purifier.php
// 'default'): p/span[style], b/strong/i/em/u, a[href], h1-h6 — tanpa list (output
// data-list Quill 2 dibuang purifier) dan tanpa gambar (email-safe + upload khusus
// email belum ada). Sinkron ke hidden textarea #et-body untuk submit + pratinjau.
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const container = document.getElementById('et-body-editor');

if (container) {
    const textarea = document.getElementById('et-body');
    const quill = new Quill(container, {
        theme: 'snow',
        placeholder: 'Tulis isi email di sini — variabel bisa disisipkan lewat chip di atas…',
        modules: {
            toolbar: [
                [{ header: [2, 3, false] }],
                ['bold', 'italic', 'underline'],
                [{ color: [] }, { background: [] }],
                ['link'],
                ['clean'],
            ],
        },
    });

    // Isi awal: body DB bisa teks polos (tiap baris = paragraf) atau HTML.
    const initial = textarea?.value ?? '';
    if (initial.trim() !== '') {
        if (initial.includes('<')) {
            quill.clipboard.dangerouslyPasteHTML(initial);
        } else {
            const paragraphs = initial.split(/\r?\n/).filter((line) => line.trim() !== '');
            paragraphs.forEach((line) => {
                quill.clipboard.dangerouslyPasteHTML(
                    quill.getLength(),
                    '<p>'.concat(String(line).replace(/&/g, '&amp;').replace(/</g, '&lt;'), '</p>'),
                );
            });
        }
    }

    const sync = () => {
        if (textarea) {
            textarea.value = quill.root.innerHTML;
            // Beri tahu halaman (pratinjau live di blade ikut segar setiap ketikan).
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
        }
    };
    sync();
    quill.on('text-change', sync);

    // Chip variabel: sisip di posisi kursor (ganti handler textarea lama).
    document.querySelectorAll('#et-chips [data-insert]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const range = quill.getSelection(true);
            const index = range ? range.index : quill.getLength();
            quill.insertText(index, chip.dataset.insert, 'user');
            quill.setSelection(index + chip.dataset.insert.length, 0);
            quill.focus();
        });
    });

    window.emailQuill = quill;
}
