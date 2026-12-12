{{--
    Layout email bermerek Mercatoria — dipakai EmailTemplateService membungkus
    body template aktif. Email-safe: tabel + inline style (tanpa Tailwind).

    Terinspirasi struktur email order profesional (logo tengah, judul tebal,
    isi terstruktur, CTA, footer) namun tetap bawa identitas Mercatoria:
    bar 3 warna aksen → iris → sky, kartu putih radius 14, tombol pill ink.

    Variabel:
    - $contentHtml  string  isi email (sudah HTML aman) — WAJIB
    - $storeName    string  nama toko
    - $logoUrl      string  URL logo
    - $accentColor  string  warna aksen (setting dokumen)
    - $contactEmail string  email CS (setting dokumen, boleh kosong)
    - $waContact    string  nomor WA terformat (mis. +62 812-1968-3709) — dari setting wa_admin, boleh kosong
    - $waLink       string  link wa.me — kosong bila nomor tak tersedia
    - $year         string  tahun berjalan (footer)
    - $eyebrow      string  label kecil uppercase di atas judul (boleh kosong)
    - $headline     string  judul besar di bawah logo (boleh kosong)
    - $items        array[] daftar {name, variant?, qty, price, image?} — tabel produk (boleh kosong)
    - $totals       array[] daftar {label, value, strong?} — baris ringkasan (boleh kosong)
    - $ctaUrl       string  URL tombol aksi (kosong = tanpa tombol)
    - $ctaLabel     string  teks tombol aksi
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $storeName }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F5F7;">
    <div style="display:none;font-size:1px;color:#F4F5F7;max-height:0;overflow:hidden;">&nbsp;</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F4F5F7;">
        <tr>
            <td align="center" style="padding:28px 12px;">

                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;">

                    {{-- Kartu utama --}}
                    <tr>
                        <td style="background-color:#FFFFFF;border:1px solid #E6E8EC;border-radius:12px;overflow:hidden;">

                            {{-- Header: logo --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding:24px 28px 16px;">
                                        <img src="{{ $logoUrl }}" alt="{{ $storeName }}" width="150" style="display:block;height:auto;max-width:150px;border:0;">
                                    </td>
                                </tr>
                                {{-- Bar 3 warna: tanda tangan brand dokumen Mercatoria --}}
                                <tr>
                                    <td style="padding:0;line-height:4px;font-size:0;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed;">
                                            <tr>
                                                <td style="height:4px;background-color:{{ $accentColor }};">&nbsp;</td>
                                                <td style="height:4px;background-color:#635EE2;">&nbsp;</td>
                                                <td style="height:4px;background-color:#67CCF7;">&nbsp;</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- Isi email --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding:26px 28px 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:14px;line-height:1.65;color:#26222F;">
                                        @if (trim((string) $eyebrow) !== '')
                                            <div style="margin:0 0 6px;font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#757575;">{{ $eyebrow }}</div>
                                        @endif
                                        @if (trim((string) $headline) !== '')
                                            <div style="margin:0 0 14px;font-size:20px;font-weight:700;line-height:1.35;color:#26222F;">{{ $headline }}</div>
                                        @endif
                                        <div style="font-size:14px;line-height:1.65;">{!! $contentHtml !!}</div>
                                    </td>
                                </tr>

                                {{-- Tabel produk (kalau ada data item) --}}
                                @if (! empty($items))
                                    @php $showPrices = collect($items)->contains(fn ($i) => ($i['price'] ?? '') !== ''); @endphp
                                    <tr>
                                        <td style="padding:18px 28px 0;">
                                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #EDEFF2;border-radius:10px;overflow:hidden;">
                                                <tr style="background-color:#F9FAFB;">
                                                    <th align="left" style="padding:10px 14px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#555555;border-bottom:1px solid #EDEFF2;">Produk</th>
                                                    <th align="center" style="padding:10px 8px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#555555;border-bottom:1px solid #EDEFF2;width:64px;">Qty</th>
                                                    @if ($showPrices)
                                                    <th align="right" style="padding:10px 14px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#555555;border-bottom:1px solid #EDEFF2;width:110px;">Harga</th>
                                                    @endif
                                                </tr>
                                                @foreach ($items as $item)
                                                    <tr>
                                                        <td style="padding:10px 14px;border-bottom:1px solid #F0F1F3;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;line-height:1.5;color:#26222F;">
                                                            <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                                                                @if (! empty($item['image']))
                                                                    <td style="padding-right:10px;vertical-align:top;"><img src="{{ $item['image'] }}" alt="" width="40" height="40" style="display:block;width:40px;height:40px;object-fit:cover;border-radius:8px;border:1px solid #EDEFF2;"></td>
                                                                @endif
                                                                <td style="vertical-align:top;">
                                                                    {{ $item['name'] }}@if (! empty($item['variant']))<br><span style="font-size:11px;color:#757575;">{{ $item['variant'] }}</span>@endif
                                                                </td>
                                                            </tr></table>
                                                        </td>
                                                        <td align="center" style="padding:10px 8px;border-bottom:1px solid #F0F1F3;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#555555;">&times;{{ $item['qty'] }}</td>
                                                        @if ($showPrices)
                                                        <td align="right" style="padding:10px 14px;border-bottom:1px solid #F0F1F3;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#26222F;">{{ $item['price'] }}</td>
                                                        @endif
                                                    </tr>
                                                @endforeach
                                            </table>
                                        </td>
                                    </tr>
                                @endif

                                {{-- Baris ringkasan / total --}}
                                @if (! empty($totals))
                                    <tr>
                                        <td style="padding:14px 28px 0;">
                                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F9FAFB;border:1px solid #EDEFF2;border-radius:10px;">
                                                @foreach ($totals as $row)
                                                    <tr>
                                                        <td style="padding:11px 16px;@if (! $loop->last) border-bottom:1px solid #EDEFF2;@endif font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;color:#757575;">{{ $row['label'] }}</td>
                                                        <td align="right" style="padding:11px 16px;@if (! $loop->last) border-bottom:1px solid #EDEFF2;@endif font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:{{ $loop->last ? '15' : '13' }}px;font-weight:700;color:{{ $row['color'] ?? '#26222F' }};">{{ $row['value'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </table>
                                        </td>
                                    </tr>
                                @endif

                                {{-- Tombol aksi --}}
                                @if (trim((string) $ctaUrl) !== '')
                                    <tr>
                                        <td align="center" style="padding:22px 28px 4px;">
                                            <a href="{{ $ctaUrl }}" style="display:inline-block;background-color:#26222F;color:#FFFFFF;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:14px;font-weight:600;text-decoration:none;padding:12px 30px;border-radius:9999px;">{{ $ctaLabel }}</a>
                                        </td>
                                    </tr>
                                @endif

                                {{-- Salam penutup --}}
                                <tr>
                                    <td style="padding:16px 28px 8px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;line-height:1.6;color:#555555;">
                                        Salam,<br><b style="color:#26222F;">{{ mb_strtoupper($storeName) }}</b>
                                    </td>
                                </tr>
                            </table>

                            {{-- Footer dalam kartu: kontak --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding:12px 28px 20px;border-top:1px solid #F0F1F3;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.7;color:#6B7280;">
                                        Email ini dikirim otomatis oleh sistem {{ $storeName }}.<br>
                                        Butuh bantuan?
                                        @if (trim((string) $contactEmail) !== '' || (string) $waContact !== '')
                                            Email
                                            @if (trim((string) $contactEmail) !== '')
                                                <a href="mailto:{{ $contactEmail }}" style="color:#635EE2;text-decoration:underline;">{{ $contactEmail }}</a>
                                            @endif
                                            @if (trim((string) $contactEmail) !== '' && $waContact !== '')
                                                atau
                                            @endif
                                            @if ($waContact !== '')
                                                chat <a href="{{ $waLink }}" style="color:#635EE2;text-decoration:underline;">{{ $waContact }}</a>
                                            @endif
                                        @endif
                                                                            </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer luar --}}
                    <tr>
                        <td align="center" style="padding:16px 12px 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#5B5F6B;">
                            &copy; {{ $year }} {{ mb_strtoupper($storeName) }} &middot; Merch For Better Future
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
