<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" 
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<title>{{ config('app.name') }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<style>
@media only screen and (max-width: 600px) {
.inner-body {
width: 100% !important;
}
.footer {
width: 100% !important;
}
}

@media only screen and (max-width: 500px) {
.button {
width: 100% !important;
}
}

.button {
background-color: #3869D4;
border-radius: 3px;
color: #ffffff;
display: inline-block;
text-decoration: none;
padding: 10px 18px;
font-weight: bold;
}
</style>
{!! $head ?? '' !!}
</head>
<body>

<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="center">
<table class="content" width="100%" cellpadding="0" cellspacing="0" role="presentation">

    {{-- Header with Logo --}}
    <tr>
        <td align="center" style="padding: 20px 0;">
            <img src="https://tyka.premierwebtechservices.com/static/media/TYKA%20LOGO.b8bcb754229c5be6c7eb.png" 
                 alt="{{ config('app.name') }}" 
                 style="max-width: 200px; height: auto;">
        </td>
    </tr>

    <!-- Email Body -->
    <tr>
        <td class="body" width="100%" cellpadding="0" cellspacing="0" style="border: hidden !important;">
            <table class="inner-body" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
                <!-- Body content -->
                <tr>
                    <td class="content-cell">
                        {!! Illuminate\Mail\Markdown::parse($slot) !!}

                        {{-- Action Button --}}
                        @isset($actionUrl)
                        <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin: 20px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ $actionUrl }}" class="button" target="_blank">
                                        {{ $actionText ?? 'Click Here' }}
                                    </a>
                                </td>
                            </tr>
                        </table>
                        @endisset

                        {{-- Subcopy --}}
                        {!! $subcopy ?? '' !!}
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- Footer --}}
    {!! $footer ?? '' !!}

</table>
</td>
</tr>
</table>
</body>
</html>
