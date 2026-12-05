{{--
    Layout email bermerek Mercatoria — dipakai EmailTemplateService membungkus
    body template aktif. Email-safe: tabel + inline style (tanpa Tailwind).

    Satu keluarga dengan dokumen gudang (Packing List/Label Pengiriman):
    bar 3 warna aksen → iris → sky, kartu putih radius 14, footer kontak.

    Variabel:
    - $contentHtml  string  isi email (sudah HTML aman) — WAJIB
    - $storeName    string  nama toko
    - $logoUrl      string  URL logo
    - $accentColor  string  warna aksen (setting dokumen)
    - $contactEmail string  email CS (setting dokumen, boleh kosong)
    - $year         string  tahun berjalan (footer)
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
                        <td style="background-color:#FFFFFF;border:1px solid #E6E8EC;border-radius:14px;overflow:hidden;">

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
                                    <td style="padding:26px 28px 10px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:14px;line-height:1.65;color:#26222F;">
                                        {!! $contentHtml !!}
                                    </td>
                                </tr>
                            </table>

                            {{-- Footer dalam kartu: kontak --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding:12px 28px 20px;border-top:1px solid #F0F1F3;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;line-height:1.7;color:#9CA3AF;">
                                        Email ini dikirim otomatis oleh sistem {{ $storeName }}.<br>
                                        Butuh bantuan? Balas email ini
                                        @if (trim((string) $contactEmail) !== '')
                                            atau hubungi <a href="mailto:{{ $contactEmail }}" style="color:#635EE2;text-decoration:underline;">{{ $contactEmail }}</a>
                                        @endif
                                        &nbsp;&middot;&nbsp; mercatoria.id
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer luar --}}
                    <tr>
                        <td align="center" style="padding:16px 12px 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;line-height:1.6;color:#8A8FA3;">
                            &copy; {{ $year }} {{ $storeName }} &middot; Merch For Better Future
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
