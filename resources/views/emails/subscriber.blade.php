<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Welcome to {{ config('app.name') }}</title>
    <style type="text/css">
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; outline: none; text-decoration: none; }
        table { border-collapse: collapse !important; }
        body { margin: 0 !important; padding: 0 !important; background-color: #f4f4f4; width: 100% !important; }

        a[x-apple-data-detectors] {
            color: inherit !important;
            text-decoration: none !important;
            font-size: inherit !important;
            font-family: inherit !important;
            font-weight: inherit !important;
            line-height: inherit !important;
        }

        @media screen and (max-width: 600px) {
            .email-container { width: 100% !important; }
            .mobile-padding { padding-left: 20px !important; padding-right: 20px !important; }
            .mobile-button a { width: 100% !important; display: block !important; padding: 15px 0 !important; }
            .mobile-hide { display: none !important; }
            .mobile-center { text-align: center !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f4;">
<center style="width: 100%; background-color: #f4f4f4;">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="max-width: 600px;">
        <tr>
            <td align="center" valign="top" style="padding: 20px 0;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="max-width: 600px;" class="email-container">
                    
                    <!-- Logo -->
                    <tr>
                        <td style="padding: 20px; text-align: center; background-color: #ffffff;">
                            <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name') }} Logo" width="150" style="max-width:150px; height:auto;">
                        </td>
                    </tr>

                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px; background-color: #ffffff;" class="mobile-padding">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                
                                <!-- Headline -->
                                <tr>
                                    <td style="padding-bottom: 20px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 26px; line-height: 32px; color: #333333; text-align: center;">
                                        <strong>Welcome, {{ $subscriber->name ?? 'Friend' }}!</strong>
                                    </td>
                                </tr>

                                <!-- Intro -->
                                <tr>
                                    <td style="padding-bottom: 20px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 24px; color: #555555;">
                                        We’re excited to have you join the {{ config('app.name') }} community! You’ll now receive updates, tips, and exclusive offers — straight to your inbox.
                                    </td>
                                </tr>

                                <!-- Body -->
                                <tr>
                                    <td style="padding-bottom: 20px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 24px; color: #555555;">
                                        Here’s how you can get started:
                                        <ul style="margin: 10px 0 0 20px; padding: 0; color: #555555; font-size: 16px;">
                                            <li>Explore our most popular articles</li>
                                            <li>Check out our latest services</li>
                                            <li>Engage with our community forum</li>
                                        </ul>
                                    </td>
                                </tr>

                                <!-- CTA Button -->
                                <tr>
                                    <td align="center" style="padding: 20px 0;">
                                        <table role="presentation" border="0" cellspacing="0" cellpadding="0">
                                            <tr>
                                                <td align="center" style="border-radius: 5px; background-color: #007BFF;">
                                                    <a href="{{ url('/dashboard') }}" target="_blank"
                                                       style="font-size: 18px; font-weight: bold; font-family: Arial, sans-serif; color: #ffffff; text-decoration: none; padding: 15px 30px; display: inline-block; border-radius: 5px;">
                                                        Visit Your Dashboard →
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>

                                <!-- Outro -->
                                <tr>
                                    <td style="padding-top: 20px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 14px; line-height: 20px; color: #777777; text-align: center;">
                                        Have questions? Just reply to this email and we’ll be happy to help.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Social Links -->
                    <tr>
                        <td style="padding: 15px; text-align: center; background-color: #ffffff;">
                            <a href="https://facebook.com/yourpage"><img src="{{ asset('images/facebook.png') }}" alt="Facebook" width="24" style="margin: 0 5px;"></a>
                            <a href="https://twitter.com/yourpage"><img src="{{ asset('images/twitter.png') }}" alt="Twitter" width="24" style="margin: 0 5px;"></a>
                            <a href="https://instagram.com/yourpage"><img src="{{ asset('images/instagram.png') }}" alt="Instagram" width="24" style="margin: 0 5px;"></a>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding: 20px; text-align: center; font-family: Arial, sans-serif; font-size: 12px; line-height: 18px; color: #999999; background-color: #e0e0e0;">
                            <em>"Inspiring your journey, one email at a time."</em><br><br>
                            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.<br>
                            <a href="{{ url('/unsubscribe') }}" target="_blank" style="color: #999999; text-decoration: underline;">Unsubscribe</a>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</center>
</body>
</html>
