{{--
    Aksi mengapung untuk SEMUA halaman user: WhatsApp admin + kembali ke atas.

    Dulu keduanya elemen terpisah (WA di component sendiri, back-to-top di
    layouts/app) sehingga di beranda tombol "ke atas" tertutup WhatsApp dan
    halaman mandiri (beranda, bot, auth) sama sekali tidak punya tombol ke atas.

    Keputusan pemilik 19 Des 2026: satu tumpukan vertikal, jarak tetap, urutan
    WhatsApp di bawah (paling dekat jempol) dan panah ke atas di atasnya.
--}}
@php($wa = preg_replace('/\D/', '', (string) setting('wa_admin', '')))
@if ($wa !== '')
    @php($wa = str_starts_with($wa, '0') ? '62'.substr($wa, 1) : $wa)
@endif

<div class="floatstack">
    {{-- Kembali ke atas: muncul setelah 400px scroll, siapa pun boleh lihat. --}}
    <button id="back-to-top" type="button" class="floatstack__top" aria-label="Kembali ke atas" hidden>
        <x-icons.chevron-up width="16" height="16" />
    </button>

    @if ($wa !== '')
        <a href="https://wa.me/{{ $wa }}"
           target="_blank"
           rel="noopener noreferrer"
           aria-label="Chat admin via WhatsApp"
           class="wa-float">
            <span class="wa-float__label">Chat Admin</span>
            <span class="wa-float__btn">
                <x-icons.whatsapp width="26" height="26" />
            </span>
        </a>
    @endif
</div>

<style>
    .floatstack {
        position: fixed; right: 20px; bottom: 22px; z-index: 50;
        display: flex; flex-direction: column; align-items: flex-end; gap: 10px;
        pointer-events: none;
    }
    .floatstack > * { pointer-events: auto; }

    .floatstack__top {
        width: 44px; height: 44px; border-radius: 9999px;
        display: flex; align-items: center; justify-content: center;
        border: 1px solid #e3e3e6; background: #fff; color: #26222f;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12); cursor: pointer;
        transition: border-color .15s, transform .15s, opacity .15s;
    }
    .floatstack__top[hidden] { display: none; }
    .floatstack__top:hover { border-color: #26222f; transform: translateY(-2px); }
    @media (prefers-reduced-motion: reduce) {
        .floatstack__top { transition: none; }
        .floatstack__top:hover { transform: none; }
    }
    /* Mobile: jangan menghalangi konten. */
    @media (max-width: 480px) {
        .floatstack { right: 14px; bottom: 16px; gap: 8px; }
        .floatstack__top { width: 40px; height: 40px; }
    }

    @if ($wa !== '')
    /* WA dipertahankan memakai class .wa-float karena tes beranda & e2e
       mencarinya sebagai penanda tombol chat aktif. */
    .wa-float {
        display: flex; align-items: center; gap: 10px; text-decoration: none;
    }
    .wa-float__label {
        background: #26222f; color: #fff; font-size: 12.5px; font-weight: 600;
        padding: 8px 14px; border-radius: 9999px; white-space: nowrap;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18);
        opacity: 0; transform: translateX(6px); pointer-events: none;
        transition: opacity .2s ease, transform .2s ease;
    }
    .wa-float__btn {
        width: 54px; height: 54px; border-radius: 9999px; flex: none;
        background: #25D366; color: #fff;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 8px 22px rgba(37, 211, 102, 0.45);
        transition: transform .2s ease, box-shadow .2s ease;
    }
    .wa-float:hover .wa-float__btn,
    .wa-float:focus-visible .wa-float__btn {
        transform: translateY(-3px) scale(1.05);
        box-shadow: 0 12px 26px rgba(37, 211, 102, 0.55);
    }
    .wa-float:hover .wa-float__label,
    .wa-float:focus-visible .wa-float__label { opacity: 1; transform: translateX(0); }
    @media (prefers-reduced-motion: reduce) {
        .wa-float__btn { transition: none; }
        .wa-float:hover .wa-float__btn { transform: none; }
    }
    @media (max-width: 480px) {
        .wa-float__btn { width: 50px; height: 50px; }
    }
    @endif
</style>

<script>
    (function () {
        var btn = document.getElementById('back-to-top');
        if (!btn) return;
        var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function onScroll() {
            btn.hidden = window.scrollY <= 400;
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        btn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
        });
        onScroll();
    })();
</script>
