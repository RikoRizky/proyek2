<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $pageTitle ?? 'SILADATA - Sistem Layanan Dokumen Akreditasi' }}</title>
    <style>
        @media only screen and (max-width: 620px) {
            .siladata-outer-pad {
                padding: 20px 12px !important;
            }
            .siladata-card {
                width: 100% !important;
                border-radius: 14px !important;
            }
            .siladata-header-pad {
                padding: 24px 22px !important;
            }
            .siladata-body-pad {
                padding: 26px 22px 28px 22px !important;
            }
            .siladata-footer-pad {
                padding: 20px 22px !important;
            }
            .siladata-title {
                font-size: 18px !important;
            }
        }
    </style>
</head>
<body style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #F7F4EC; color: #141E28; line-height: 1.65; margin: 0; padding: 0; -webkit-font-smoothing: antialiased;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="background-color: #F7F4EC; width: 100%; margin: 0; padding: 0;">
        <tr>
            <td align="center" class="siladata-outer-pad" style="padding: 36px 16px;">
                <table width="600" cellpadding="0" cellspacing="0" border="0" role="presentation" class="siladata-card" style="width: 600px; max-width: 600px; background-color: #FFFFFF; border: 1px solid #DDD5C7; border-radius: 16px; box-shadow: 0 12px 32px -8px rgba(20, 30, 40, 0.10); overflow: hidden; margin: 0 auto; text-align: left;">

                    <!-- Signature Terracotta-to-Amber Top Accent Strip -->
                    <tr>
                        <td style="height: 4px; line-height: 4px; font-size: 4px; background-color: #B34728; background-image: linear-gradient(90deg, #B34728 0%, #A35139 55%, #FFB162 100%);">&nbsp;</td>
                    </tr>

                    <!-- Dark Navy Hero Header (matching SILADATA Sidebar & Welcome Banner) -->
                    <tr>
                        <td class="siladata-header-pad" style="background-color: #1B2632; background-image: radial-gradient(circle at 90% 18%, rgba(255, 177, 98, 0.12) 0%, rgba(255, 177, 98, 0.12) 58px, transparent 59px), radial-gradient(circle at 76% 96%, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.05) 42px, transparent 43px), linear-gradient(135deg, #1B2632 0%, #243343 55%, #2C3B4D 100%); padding: 30px 36px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation">
                                <tr>
                                    <td width="58" valign="middle" style="width: 58px; vertical-align: middle;">
                                        <img src="https://siladata.my.id/public/images/logoname.png?v=3" alt="SILADATA" width="54" height="54" style="height: 54px; width: 54px; border-radius: 12px; box-shadow: 0 6px 14px rgba(0, 0, 0, 0.25); display: block; border: 1px solid rgba(255, 255, 255, 0.12);">
                                    </td>
                                    <td valign="middle" style="padding-left: 18px; vertical-align: middle; text-align: left;">
                                        <p style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #FFB162; font-size: 11px; font-weight: 800; letter-spacing: 0.16em; text-transform: uppercase; margin: 0 0 4px 0;">
                                            {{ $kickerText ?? 'NOTIFIKASI · SILADATA' }}
                                        </p>
                                        <h1 class="siladata-title" style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #FFFFFF; font-size: 21px; line-height: 1.3; margin: 0 0 4px 0; font-weight: 800; letter-spacing: -0.01em;">
                                            {{ $headingText ?? 'Pemberitahuan SILADATA' }}
                                        </h1>
                                        <p style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #C9C1B1; font-size: 13px; margin: 0; font-weight: 500;">
                                            Sistem Layanan Dokumen Akreditasi
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td class="siladata-body-pad" style="padding: 34px 38px 36px 38px; background-color: #FFFFFF;">
                            @yield('content')

                            <!-- Sign-off -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-top: 32px; border-top: 1px solid #E8E1D5;">
                                <tr>
                                    <td style="padding-top: 22px;">
                                        <p style="font-size: 14px; margin: 0 0 4px 0; color: #223142;">
                                            Terima kasih telah menggunakan <strong style="color: #141E28;">SILADATA</strong>.
                                        </p>
                                        <p style="font-size: 14px; color: #5B6878; margin: 0;">
                                            Salam hangat,<br>
                                            <strong style="color: #A35139;">Tim SILADATA</strong>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Warm Palladian Footer -->
                    <tr>
                        <td class="siladata-footer-pad" style="background-color: #FAF7F2; padding: 22px 38px; text-align: center; border-top: 1px solid #E5DFD3;">
                            <p style="margin: 0; font-size: 13px; color: #5B6878; line-height: 1.55;">
                                Butuh bantuan atau memiliki pertanyaan? Hubungi kami melalui email
                                <br>
                                <a href="mailto:siladata.official@gmail.com" style="color: #B34728; text-decoration: none; font-weight: 700;">siladata.official@gmail.com</a>
                            </p>
                            <p style="margin: 12px 0 0 0; font-size: 12px; color: #8A8275;">
                                &copy; {{ date('Y') }} SILADATA &middot; Sistem Layanan Dokumen Akreditasi. Hak Cipta Dilindungi.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
