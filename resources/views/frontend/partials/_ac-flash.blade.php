{{-- Flash error area akun — satu pola untuk semua halaman akun.
     (session('status') dirender oleh layouts/app sebagai kartu .flash-note;
     error di sini disamakan kartunya — dulu pita .ac-note, gak konsisten dan
     gak kebaca sebagai error. Senada dgn gaya error di product/show.) --}}
@if (session('error'))
    <div style="margin:0 0 16px;padding:12px 16px;border:1px solid rgba(158,43,37,.4);border-radius:8px;background:#fff;font-size:14px;line-height:22px;color:#9E2B25;">{{ session('error') }}</div>
@endif
