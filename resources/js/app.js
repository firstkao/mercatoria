// Entry JS admin (dimuat via @vite di layouts/admin).
// Alpine.js untuk directive x-data/x-show di admin (modal gift, preview gambar produk).
import Alpine from 'alpinejs';
import { initFormValidate } from './form-validate';

window.Alpine = Alpine;
Alpine.start();

// Validasi inline form (auth dulu — umpan pemilik 6 Des): error per-field
// saat mengisi, submit tidak valid tidak me-refresh halaman.
initFormValidate();

// Editor Quill hanya di form halaman CMS (create/edit) — muat on-demand
// supaya halaman admin lain tidak membawa bundle editornya.
if (document.getElementById('editor')) {
    import('./quill-editor');
}

// Editor rich text email template (/office/email-templates) — on-demand juga.
if (document.getElementById('et-body-editor')) {
    import('./email-editor');
}
