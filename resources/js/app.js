// Entry JS admin (dimuat via @vite di layouts/admin).
// Editor Quill hanya di form halaman CMS (create/edit) — muat on-demand
// supaya halaman admin lain tidak membawa bundle editornya.
if (document.getElementById('editor')) {
    import('./quill-editor');
}
