{{-- Tombol WhatsApp mengapung (beranda) — langsung chat admin.
     Nomor dari setting `wa_admin` (format 62xxx). Kosong = tombol tak tampil. --}}
@php($wa = preg_replace('/\D/', '', (string) setting('wa_admin', '')))
@if ($wa !== '')
    @php($wa = str_starts_with($wa, '0') ? '62'.substr($wa, 1) : $wa)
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
    <style>
        .wa-float {
            position: fixed; bottom: 22px; right: 20px; z-index: 50;
            display: flex; align-items: center; gap: 10px; text-decoration: none;
        }
        .wa-float__label {
            background: #26222f; color: #fff; font-size: 12.5px; font-weight: 600;
            padding: 8px 14px; border-radius: 9999px; white-space: nowrap;
            box-shadow: 0 6px 18px rgba(0,0,0,0.18);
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
    </style>
@endif
