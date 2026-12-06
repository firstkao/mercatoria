<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $subject ?? 'Mercatoria' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F5F7;">
@php($accentColor = (string) setting('doc_accent_color', '#202585'))
@php($contactEmail = (string) setting('doc_email_cs', 'info@mercatoria.id'))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F4F5F7;">
        <tr>
            <td align="center" style="padding:28px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;">
                    <tr>
                        <td style="background-color:#FFFFFF;border:1px solid #E6E8EC;border-radius:14px;overflow:hidden;">

                            {{-- Header: logo --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding:24px 28px 16px;">
                                        <img src="{{ asset('logo.png') }}" alt="Mercatoria" width="150" style="display:block;height:auto;max-width:150px;border:0;">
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

                            {{-- Isi --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding:26px 28px 10px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:14px;line-height:1.65;color:#26222f;">
                                        @if (! empty($greeting))
                                            <p style="margin:0 0 16px;font-size:18px;font-weight:600;color:#26222f;">
                                                {{ $greeting }}
                                            </p>
                                        @endif

                                        @foreach ($introLines as $line)
                                            <p style="margin:0 0 12px;font-size:14px;line-height:1.65;color:#26222f;">
                                                {{ $line }}
                                            </p>
                                        @endforeach

                                        @isset($actionText)
                                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0;">
                                                <tr>
                                                    <td style="background-color:#26222f;border-radius:9999px;">
                                                        <a href="{{ $actionUrl }}"
                                                           style="display:inline-block;padding:11px 24px;font-size:13px;font-weight:600;color:#FFFFFF;text-decoration:none;">
                                                            {{ $actionText }}
                                                        </a>
                                                    </td>
                                                </tr>
                                            </table>
                                        @endisset

                                        @foreach ($outroLines as $line)
                                            <p style="margin:0 0 12px;font-size:14px;line-height:1.65;color:#26222f;">
                                                {{ $line }}
                                            </p>
                                        @endforeach

                                        @isset($actionText)
                                            <p style="margin:16px 0 0;font-size:11px;line-height:1.5;color:#757575;">
                                                Jika tombol di atas tidak bisa diklik, salin dan tempel tautan berikut ke browser kamu:<br>
                                                <span style="word-break:break-all;color:#635EE2;">{{ $actionUrl }}</span>
                                            </p>
                                        @endisset
                                    </td>
                                </tr>
                            </table>

                            {{-- Salam penutup --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding:0 28px 18px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
                                        @if (! empty($salutation))
                                            <p style="margin:0;font-size:12px;line-height:1.6;color:#555555;">{{ $salutation }}</p>
                                        @else
                                            <p style="margin:0;font-size:12px;line-height:1.6;color:#555555;">
                                                Salam,<br><strong style="font-weight:600;color:#26222f;">Tim Mercatoria</strong>
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            {{-- Footer dalam kartu: kontak --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding:12px 28px 20px;border-top:1px solid #F0F1F3;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;line-height:1.7;color:#9CA3AF;">
                                        Email ini dikirim otomatis oleh sistem Mercatoria.<br>
                                        Butuh bantuan? Balas email ini
                                        @if (trim($contactEmail) !== '')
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
                            {{-- Tahun berdiri toko (2022), bukan tahun berjalan — umpan pemilik 6 Des. --}}
                            &copy; 2022 Mercatoria &middot; Merch For Better Future
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
