{{--
    PRD 30 (modal-only): pengganti confirm()/alert() bawaan browser untuk
    panel admin. Form berbahaya cukup diberi atribut data-confirm="...":
    submit dicegat, modal muncul, dan submit lanjut hanya setelah dikonfirmasi.
    Ikut bahasa visual admin (Poppins-ish sans, accent #26222f, danger #9E2B25).
--}}
<div x-data="{ open: false, text: '', danger: false, form: null }"
     x-cloak
     @admin-confirm.window="open = true; text = $event.detail.text; danger = !!$event.detail.danger; form = $event.detail.form"
     @admin-alert.window="open = true; text = $event.detail.text; danger = false; form = null"
     style="display:none;">
    <div x-show="open" x-transition.opacity style="position:fixed; inset:0; z-index:9998; background:rgba(15,23,42,0.45);">
        <div x-show="open"
             x-transition
             @keydown.escape.window="open = false"
             style="position:fixed; inset:0; z-index:9999; display:flex; align-items:center; justify-content:center; padding:16px;"
             @click.self="open = false">
            <div role="dialog" aria-modal="true" aria-labelledby="admin-confirm-title"
                 style="width:100%; max-width:380px; background:#fff; border-radius:16px; box-shadow:0 20px 45px rgba(15,23,42,0.25); padding:20px 22px;">
                <h2 id="admin-confirm-title" style="margin:0; font-size:15px; font-weight:600; color:#111827;" x-text="form ? 'Konfirmasi' : 'Info'"></h2>
                <p style="margin:8px 0 0; font-size:13px; line-height:1.55; color:#4B5563;" x-text="text"></p>
                <div style="display:flex; gap:8px; margin-top:18px; justify-content:flex-end;">
                    @if (false){{-- tombol batal hanya untuk konfirmasi --}}@endif
                    <button type="button" x-show="form" @click="open = false"
                            style="padding:8px 14px; font-size:13px; font-weight:500; border-radius:9999px; border:1px solid #ddd; background:#fff; color:#555; cursor:pointer;">
                        Batal
                    </button>
                    <button type="button" x-show="form" @click="open = false; if (form) { form.dataset.confirmed = '1'; form.submit(); }"
                            :style="danger ? 'background:#9E2B25; border-color:#9E2B25;' : 'background:#26222f; border-color:#26222f;'"
                            style="padding:8px 14px; font-size:13px; font-weight:500; border-radius:9999px; border:1px solid transparent; color:#fff; cursor:pointer;">
                        Ya, lanjutkan
                    </button>
                    <button type="button" x-show="!form" @click="open = false"
                            style="padding:8px 14px; font-size:13px; font-weight:500; border-radius:9999px; border:1px solid transparent; background:#26222f; color:#fff; cursor:pointer;">
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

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

        var danger = /hapus|tolak|permanen|hangus|batalkan/i.test(form.getAttribute('data-confirm') || '');

        window.dispatchEvent(new CustomEvent('admin-confirm', {
            detail: {
                text: form.getAttribute('data-confirm'),
                danger: danger,
                form: form,
            },
        }));
    }, true);

    // Pengganti alert() browser (PRD 30).
    window.adminAlert = function (text) {
        window.dispatchEvent(new CustomEvent('admin-alert', { detail: { text: text } }));
    };
</script>
