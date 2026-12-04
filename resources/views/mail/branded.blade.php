{{--
    Layout email bermerek Mercatoria — dipakai EmailTemplateService membungkus
    body template aktif. Email-safe: tabel + inline style (tanpa Tailwind).

    Variabel:
    - $contentHtml  string  isi email (sudah HTML aman) — WAJIB
    - $storeName    string  nama toko
    - $logoUrl      string  URL logo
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

                            {{-- Header: logo + nama toko --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding:20px 28px 16px;">
                                        <img src="{{ $logoUrl }}" alt="{{ $storeName }}" width="150" style="display:block;height:auto;max-width:150px;border:0;">
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:0 28px;"><div style="height:3px;background-color:#4FC3F7;border-radius:2px;line-height:3px;font-size:0;">&nbsp;</div></td>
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

                            {{-- Footer dalam kartu --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding:10px 28px 20px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;line-height:1.6;color:#9CA3AF;border-top:1px solid #F0F1F3;">
                                        Email ini dikirim otomatis oleh sistem {{ $storeName }}.
                                        Balas email ini jika kamu membutuhkan bantuan.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer luar: navy --}}
                    <tr>
                        <td align="center" style="padding:16px 12px 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;line-height:1.6;color:#8A8FA3;">
                            &copy; {{ $year }} {{ $storeName }} &middot; Semua hak dilindungi.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
