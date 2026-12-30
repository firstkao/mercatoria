{{--
    Perilaku laci menu & sheet akun ponsel. Ditulis inline (bukan di app.js)
    karena beranda memuat app.css tanpa app.js — dengan inline, keempat layout
    (app, guest, home, bot) mendapat perilaku yang sama tanpa syarat build.

    Kontrak DOM yang dipakai:
    · [data-mnav-open="menu"] / [data-mnav-open="account"] membuka panel #mnav-menu / #mnav-account
    · [data-mnav-close] menutup panel aktif
    · .mnav-scrim menutup bila diketuk
    · Escape menutup, dan fokus dikembalikan ke tombol pembuka
--}}
<script>
    (function () {
        var roots = document.querySelectorAll('.mnav-sheet');
        if (!roots.length) return;

        var scrim = document.querySelector('[data-mnav-scrim]');
        var opener = null;
        var active = null;

        function open(panel, trigger) {
            if (!panel || active === panel) return;
            if (active) close();

            opener = trigger || null;
            active = panel;
            panel.hidden = false;
            if (scrim) scrim.hidden = false;
            // Paksa reflow supaya transisi transform berjalan dari posisi tertutup.
            void panel.offsetHeight;
            document.body.classList.add('mnav-open', 'mnav-lock');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');

            var focusTarget = panel.querySelector('[data-mnav-close]');
            if (focusTarget) focusTarget.focus({ preventScroll: true });
        }

        function close() {
            if (!active) return;
            var panel = active;
            active = null;
            document.body.classList.remove('mnav-open', 'mnav-lock');

            var trigger = opener;
            opener = null;
            if (trigger) trigger.setAttribute('aria-expanded', 'false');

            var done = function () {
                panel.hidden = true;
                if (scrim) scrim.hidden = true;
            };
            var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (reduced) { done(); } else { window.setTimeout(done, 220); }

            if (trigger) trigger.focus({ preventScroll: true });
        }

        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-mnav-open]');
            if (trigger) {
                event.preventDefault();
                var key = trigger.getAttribute('data-mnav-open');
                open(document.getElementById('mnav-' + key), trigger);
                return;
            }

            if (event.target.closest('[data-mnav-close]')) {
                event.preventDefault();
                close();
                return;
            }

            // Tautan di dalam panel = navigasi; tutup dulu agar panel tidak
            // tersisa terbuka kalau halaman di-restore dari bfcache.
            if (active && event.target.closest('a[href]')) {
                close();
            }
        });

        if (scrim) scrim.addEventListener('click', close);

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') close();
        });

        // Geser ke bawah pada kepala panel untuk menutup — gerakan yang
        // diharapkan dari bottom sheet, bukan hiasan.
        roots.forEach(function (panel) {
            var head = panel.querySelector('.mnav-sheet__head');
            if (!head) return;

            var startX = 0;
            var delta = 0;
            var dragging = false;

            head.addEventListener('pointerdown', function (event) {
                if (event.target.closest('[data-mnav-close]')) return;
                dragging = true;
                startX = event.clientX;
                delta = 0;
                panel.style.transition = 'none';
            });

            head.addEventListener('pointermove', function (event) {
                if (!dragging) return;
                delta = Math.min(0, event.clientX - startX);
                panel.style.transform = 'translateX(' + delta + 'px)';
            });

            function endDrag() {
                if (!dragging) return;
                dragging = false;
                panel.style.transition = '';
                panel.style.transform = '';
                if (delta < -90) close();
                delta = 0;
            }

            head.addEventListener('pointerup', endDrag);
            head.addEventListener('pointercancel', endDrag);
        });

        // Konfirmasi sebelum logout dari profil sheet (mobile)
        document.querySelectorAll('.mnav-signout').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (!window.confirm('Yakin ingin keluar dari akun ini?')) e.preventDefault();
            });
        });

        // Halaman di-restore dari bfcache bisa membawa kelas kunci gulir.
        window.addEventListener('pageshow', function () {
            if (!active) document.body.classList.remove('mnav-open', 'mnav-lock');
        });
    })();
</script>
