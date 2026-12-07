// Validasi inline form (umpan pemilik 6 Des): error tampil per-field saat
// mengisi, dan submit dengan data tidak valid TIDAK me-refresh halaman —
// jadi password dll tidak perlu diketik ulang.
//
// Progressive enhancement: server-side tetap sumber kebenaran; JS hanya
// lapisan UX dengan aturan yang dicerminkan dari backend:
//   - password: min 10 + huruf + angka (AppServiceProvider Password::defaults)
//   - no_hp: regex 08xxx / 628xxx (RegisterRequest)
// Cara pakai: <form data-validate> + atribut per input:
//   data-validate-phone, data-validate-password, data-match="#id_lain".
// Sisanya (required/email/min/max/type=date) dibaca dari atribut bawaan.

const PHONE_RE = /^(?:\+?62|0)8[1-9][0-9]{6,11}$/;

const MESSAGES = {
    required: 'Wajib diisi.',
    email: 'Format email tidak valid.',
    phone: 'Format nomor HP harus 08xxx atau 628xxx.',
    password: 'Kata sandi minimal 10 karakter dan mengandung huruf serta angka.',
    match: 'Konfirmasi kata sandi tidak cocok.',
    min: (n) => `Minimal ${n} karakter.`,
    max: (n) => `Maksimal ${n} karakter.`,
    checked: 'Wajib dicentang.',
    datePast: 'Tanggal lahir tidak boleh di masa depan.',
};

function errorMessage(field) {
    const value = (field.value || '').trim();

    if (field.type === 'checkbox') {
        return field.required && !field.checked ? MESSAGES.checked : '';
    }

    if (field.disabled || field.offsetParent === null) return ''; // honeypot/tersembunyi

    if (field.required && value === '') return MESSAGES.required;

    if (value !== '') {
        if (field.hasAttribute('data-validate-phone') && !PHONE_RE.test(value)) return MESSAGES.phone;
        if (field.hasAttribute('data-validate-password')) {
            if (value.length < 10 || !/[a-zA-Z]/.test(value) || !/[0-9]/.test(value)) return MESSAGES.password;
        }
        const matchSel = field.getAttribute('data-match');
        if (matchSel) {
            const other = document.querySelector(matchSel);
            if (other && other.value !== field.value) return MESSAGES.match;
        }
        if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) return MESSAGES.email;
        const min = field.getAttribute('minlength');
        if (min && value.length < Number(min)) return MESSAGES.min(Number(min));
        const max = field.getAttribute('maxlength');
        if (max && value.length > Number(max)) return MESSAGES.max(Number(max));
        if (field.type === 'date' && field.getAttribute('max') && value > field.getAttribute('max')) {
            return MESSAGES.datePast;
        }
    }

    return '';
}

function errorTarget(field) {
    // Input dalam wrapper .au-pw (password + tombol mata): error nempel di wrapper.
    const wrapper = field.closest('.au-pw');
    return wrapper || field;
}

function errClassFor(field) {
    const form = field.closest('form[data-validate]');
    return (form && form.dataset.errClass) || 'au-err';
}

function show(field, message) {
    const target = errorTarget(field);
    const errClass = errClassFor(field);

    // Error disimpan di field (bukan dicari by id): nama input bisa sama di banyak
    // dialog (mis. modal sunting voucher per baris) — id dobel bikin pesan nyasar.
    let err = field._fvErr;
    if (!err || err.className !== errClass) {
        err = document.createElement('p');
        err.id = `${field.id || field.name}-err`;
        err.className = errClass;
        target.insertAdjacentElement('afterend', err);
        field._fvErr = err;
    }
    err.textContent = message;

    target.classList.add('is-invalid');
    if (!field.getAttribute('aria-describedby')) {
        field.setAttribute('aria-describedby', `${field.id || field.name}-err`);
    }
}

function clear(field) {
    const target = errorTarget(field);
    const err = field._fvErr;
    if (err) err.remove();
    field._fvErr = null;
    target.classList.remove('is-invalid');
}

function validateField(field, live) {
    const message = errorMessage(field);
    if (message === '') {
        clear(field);
        return true;
    }
    // Saat mengetik (live), pesan hanya tampil kalau field memang sudah ditandai
    // salah sebelumnya — biar user tidak kena sorot merah di tengah mengetik.
    if (!live || field.classList.contains('is-invalid') || errorTarget(field).classList.contains('is-invalid')) {
        show(field, message);
    }
    return false;
}

export function initFormValidate() {
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        // Ambil alih dari validasi native (novalidate) supaya pesan error konsisten
        // dalam Bahasa Indonesia + gaya form. Kalau JS gagal dimuat, tanpa novalidate
        // validasi native browser tetap jalan sebagai fallback.
        form.setAttribute('novalidate', '');

        const fields = () => [...form.querySelectorAll('input[name], select[name], textarea[name]')];

        fields().forEach((field) => {
            field.addEventListener('blur', () => validateField(field, false));
            field.addEventListener('input', () => validateField(field, true));
            field.addEventListener('change', () => validateField(field, true));
        });

        // Konfirmasi sandi ikut divalidasi ulang saat sandi utama berubah.
        form.querySelectorAll('[data-match]').forEach((field) => {
            const other = document.querySelector(field.getAttribute('data-match'));
            if (other) {
                other.addEventListener('input', () => {
                    if (field.value !== '') validateField(field, true);
                });
            }
        });

        form.addEventListener('submit', (event) => {
            let firstInvalid = null;
            fields().forEach((field) => {
                const ok = validateField(field, false);
                if (!ok && !firstInvalid && !field.disabled) firstInvalid = field;
            });

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
                errorTarget(firstInvalid).scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });
}
