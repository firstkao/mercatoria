{{--
    PRD 30 (modal-only): pengganti confirm()/alert() bawaan browser untuk
    panel admin. Form berbahaya cukup diberi atribut data-confirm="...":
    submit dicegat, modal muncul, dan submit lanjut hanya setelah dikonfirmasi.

    3 Des 2026: modal ini jadi <dialog> native (showModal) — sebelumnya div
    fixed z-index:9999 yang selalu KALAH dari <dialog> lain yang juga pakai
    showModal (detail pembayaran, hapus massal, voucher) karena dialog native
    hidup di top layer di atas semua z-index. Sekarang dua dialog bisa
    bertumpuk rapi: dialog halaman di bawah, konfirmasi di atas.
--}}
<style>#admin-confirm-dialog::backdrop { background: rgba(15,23,42,0.45); }</style>
<dialog id="admin-confirm-dialog"
        style="margin:auto; width:calc(100% - 2rem); max-width:380px; border:none; border-radius:16px; background:#fff; box-shadow:0 20px 45px rgba(15,23,42,0.25); padding:20px 22px;">
    <h2 id="admin-confirm-title" style="margin:0; font-size:15px; font-weight:600; color:#111827;">Konfirmasi</h2>
    <p id="admin-confirm-text" style="margin:8px 0 0; font-size:13px; line-height:1.55; color:#4B5563;"></p>
    <div style="display:flex; gap:8px; margin-top:18px; justify-content:flex-end;">
        <button type="button" id="admin-confirm-cancel"
                style="padding:8px 14px; font-size:13px; font-weight:500; border-radius:9999px; border:1px solid #ddd; background:#fff; color:#555; cursor:pointer;">
            Batal
        </button>
        <button type="button" id="admin-confirm-ok"
                style="padding:8px 14px; font-size:13px; font-weight:500; border-radius:9999px; border:1px solid #26222f; background:#26222f; color:#fff; cursor:pointer;">
            Ya, lanjutkan
        </button>
    </div>
</dialog>

<script>
    // Intersepsi global: form[data-confirm] -> modal (PRD 30, tanpa confirm() browser).
    document.addEventListener('submit', function (e) {
        var form = e.target;

        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
            return;
        }

        // Form dengan pesan dinamis (mis. bulk) mengatur modal-nya sendiri
        // lewat handler onsubmit + dispatch event 'admin-confirm'.
        if (form.hasAttribute('data-confirm-dynamic')) {
            return;
        }

        if (form.dataset.confirmed === '1') {
            delete form.dataset.confirmed;

            return; // konfirmasi sudah didapat — lanjut submit asli
        }

        e.preventDefault();
        // Satu penjaga per form: hentikan interseptor lain (app-modal.js juga
        // memasang listener submit global) — tanpa ini dua modal konfirmasi
        // muncul bertumpuk dan form bisa ter-submit dua kali.
        e.stopImmediatePropagation();

        var danger = /hapus|tolak|permanen|hangus|batalkan/i.test(form.getAttribute('data-confirm') || '');

        window.dispatchEvent(new CustomEvent('admin-confirm', {
            detail: {
                text: form.getAttribute('data-confirm'),
                danger: danger,
                form: form,
            },
        }));
    }, true);

    // Modal konfirmasi = <dialog> native di top layer (bisa menumpuk di atas
    // dialog halaman lain, mis. modal detail pembayaran).
    (function () {
        var dlg = document.getElementById('admin-confirm-dialog');
        if (!dlg) return;

        var title = document.getElementById('admin-confirm-title');
        var text = document.getElementById('admin-confirm-text');
        var btnCancel = document.getElementById('admin-confirm-cancel');
        var btnOk = document.getElementById('admin-confirm-ok');
        var pendingForm = null;

        function open(detail) {
            var d = detail || {};
            pendingForm = d.form || null;
            var danger = !!d.danger;

            title.textContent = pendingForm ? 'Konfirmasi' : 'Info';
            text.textContent = d.text || '';
            btnCancel.style.display = pendingForm ? '' : 'none';
            btnOk.style.display = pendingForm ? '' : 'none';
            btnOk.style.background = danger ? '#9E2B25' : '#26222f';
            btnOk.style.borderColor = danger ? '#9E2B25' : '#26222f';

            dlg.showModal();
        }

        // Klik area gelap di luar kotak = batal (paritas dengan div lama).
        dlg.addEventListener('click', function (e) {
            if (e.target === dlg) dlg.close();
        });

        btnCancel.addEventListener('click', function () {
            pendingForm = null;
            dlg.close();
        });

        btnOk.addEventListener('click', function () {
            var form = pendingForm;
            pendingForm = null;
            dlg.close();
            if (form) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });

        window.addEventListener('admin-confirm', function (e) {
            open(e.detail);
        });

        // Pengganti alert() browser (PRD 30).
        window.adminAlert = function (text) {
            open({ text: text, danger: false, form: null });
        };
    })();
</script>
