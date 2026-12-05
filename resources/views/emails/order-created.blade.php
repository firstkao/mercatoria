<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan {{ $order->no_order }} — Mercatoria</title>
</head>
<body style="margin:0;padding:0;background-color:#F9FAFB;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F9FAFB;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="width:100%;max-width:620px;background-color:#FFFFFF;border:1px solid #DDDDDD;border-radius:12px;">
                    <tr>
                        <td align="center" style="padding:24px 28px 16px;">
                            <img src="{{ asset('logo.png') }}" alt="Mercatoria" width="150" style="display:block;height:auto;max-width:150px;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0;line-height:4px;font-size:0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed;">
                                <tr>
                                    <td style="height:4px;background-color:#202585;">&nbsp;</td>
                                    <td style="height:4px;background-color:#635EE2;">&nbsp;</td>
                                    <td style="height:4px;background-color:#67CCF7;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:4px 28px 28px;font-family:Arial,Helvetica,sans-serif;">
                            <p style="margin:0 0 6px;font-size:11px;letter-spacing:1.2px;text-transform:uppercase;color:#757575;">
                                Pesanan
                            </p>
                            <h1 style="margin:0 0 16px;font-size:20px;font-weight:700;color:#26222f;">
                                Pesanan Dibuat
                            </h1>
                            <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#26222f;">
                                Halo <strong style="font-weight:600;">{{ $order->user->name }}</strong>,
                            </p>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#26222f;">
                                Pesanan <strong style="font-weight:600;">{{ $order->no_order }}</strong> berhasil dibuat.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F9FAFB;border-radius:8px;">
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;color:#555555;border-bottom:2px solid #FFFFFF;">Total Harga Barang</td>
                                    <td align="right" style="padding:12px 16px;font-size:13px;font-weight:600;color:#26222f;border-bottom:2px solid #FFFFFF;">{{ format_rp($order->total) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;color:#555555;border-bottom:2px solid #FFFFFF;">Tagihan Web</td>
                                    <td align="right" style="padding:12px 16px;font-size:13px;font-weight:600;color:#26222f;border-bottom:2px solid #FFFFFF;">{{ format_rp($order->tagihan_web) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;color:#555555;">Skema &amp; Metode</td>
                                    <td align="right" style="padding:12px 16px;font-size:13px;font-weight:600;color:#26222f;">{{ strtoupper($order->scheme) }} · {{ strtoupper($order->payment_method) }}</td>
                                </tr>
                            </table>

                            <p style="margin:18px 0 0;font-size:14px;line-height:1.6;color:#26222f;">
                                Silakan unggah bukti pembayaran dalam <strong style="font-weight:600;">1×24 jam</strong>.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px 20px;border-top:1px solid #F9FAFB;">
                            <p style="margin:0;font-size:12px;line-height:1.6;color:#555555;">
                                Salam,<br><strong style="font-weight:600;color:#26222f;">Tim Mercatoria</strong>
                            </p>
                            <p style="margin:8px 0 0;font-size:11px;line-height:1.7;color:#757575;">Email ini dikirim otomatis oleh sistem Mercatoria. Butuh bantuan? Hubungi <a href="mailto:{{ setting('doc_email_cs', 'info@mercatoria.id') }}" style="color:#635EE2;text-decoration:underline;">{{ setting('doc_email_cs', 'info@mercatoria.id') }}</a> &nbsp;&middot;&nbsp; mercatoria.id</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
