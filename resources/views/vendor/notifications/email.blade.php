<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject ?? 'Mercatoria' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F9FAFB;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F9FAFB;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="width:100%;max-width:620px;background-color:#FFFFFF;border:1px solid #DDDDDD;border-radius:12px;">
                    <tr>
                        <td align="center" style="padding:24px 28px 20px;">
                            <img src="{{ asset('logo.png') }}" alt="Mercatoria" width="150" style="display:block;height:auto;max-width:150px;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:4px 28px 28px;font-family:Arial,Helvetica,sans-serif;">
                            @if (! empty($greeting))
                                <p style="margin:0 0 16px;font-size:18px;font-weight:600;color:#26222f;">
                                    {{ $greeting }}
                                </p>
                            @endif

                            @foreach ($introLines as $line)
                                <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#26222f;">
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
                                <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#26222f;">
                                    {{ $line }}
                                </p>
                            @endforeach

                            @isset($actionText)
                                <p style="margin:16px 0 0;font-size:11px;line-height:1.5;color:#757575;">
                                    Jika tombol di atas tidak bisa diklik, salin dan tempel tautan berikut ke browser kamu:<br>
                                    <span style="word-break:break-all;">{{ $actionUrl }}</span>
                                </p>
                            @endisset
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px 20px;border-top:1px solid #F9FAFB;">
                            <p style="margin:0;font-size:12px;line-height:1.6;color:#555555;">
                                @if (! empty($salutation))
                                    {{ $salutation }}
                                @else
                                    Salam,<br><strong style="font-weight:600;color:#26222f;">Tim Mercatoria</strong>
                                @endif
                            </p>
                            <p style="margin:8px 0 0;font-size:11px;color:#757575;">Email ini dikirim otomatis oleh sistem Mercatoria.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
