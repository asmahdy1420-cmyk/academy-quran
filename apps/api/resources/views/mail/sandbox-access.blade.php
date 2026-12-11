{{--
    The sandbox's one email (App\Mail\SandboxAccessMail), in Rattil's own look (the landing page's and App\Filament\Brand's
    tokens): deep teal framed in a thin gold double rule like a mushaf's opening page, then the button, the fixed expiry,
    and each role's account. Built for mail clients: tables, inline styles, 600px, Outlook's button in VML, light only.
--}}
@php
    $rtl = $dir === 'rtl';
    $start = $rtl ? 'right' : 'left';
    $end = $rtl ? 'left' : 'right';
    $font = $rtl
        ? "'Cairo', 'Segoe UI', Tahoma, 'Geeza Pro', Arial, sans-serif"
        : "'Plus Jakarta Sans', 'Segoe UI', 'Helvetica Neue', Arial, sans-serif";
    $mono = "'SFMono-Regular', Menlo, Consolas, 'Courier New', monospace";
    $teal900 = '#0F4C5C'; $teal700 = '#176E73'; $mint = '#4CCB9C'; $paper = '#FBFAF6'; $paper2 = '#F3F1E8';
    $ink = '#12262C'; $dim = '#4E6268'; $gold = '#C8902B'; $line = '#E4E1D6';
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $dir }}" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ __('sandbox.mail.subject') }}</title>
    <!--[if mso]><noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><![endif]-->
    <!--[if !mso]><!-->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <!--<![endif]-->
    <style>
        :root { color-scheme: light; supported-color-schemes: light; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        a { text-decoration: none; }
        .cred a { color: {{ $ink }} !important; text-decoration: none !important; }
        @media only screen and (max-width: 620px) {
            .wrap { width: 100% !important; }
            .px { padding-left: 20px !important; padding-right: 20px !important; }
            .hero-px { padding: 24px 20px !important; }
            .academy { font-size: 24px !important; line-height: 34px !important; }
            .btn-main a { display: block !important; }
            .cred-label { display: block !important; width: auto !important; padding-bottom: 0 !important; }
            .cred-value { display: block !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:{{ $paper2 }};" bgcolor="{{ $paper2 }}">
{{-- The inbox preview line, then filler so no body text trails after it. --}}
<div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:{{ $paper2 }};">{{ __('sandbox.mail.preheader', ['until' => $until]) }}&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="{{ $paper2 }}" style="background-color:{{ $paper2 }};">
<tr><td align="center" style="padding:28px 12px 36px;">
<!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
<table role="presentation" class="wrap" width="600" cellpadding="0" cellspacing="0" border="0" dir="{{ $dir }}" style="width:600px; max-width:600px; font-family:{!! $font !!};">

    {{-- The header: the academy's name, framed like a mushaf's opening page. --}}
    <tr><td bgcolor="{{ $teal900 }}" style="background-color:{{ $teal900 }}; border-radius:20px 20px 0 0; padding:12px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="border:1px solid {{ $gold }}; border-radius:12px; padding:3px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="hero-px" align="{{ $start }}" style="border:1px solid #8C7A4A; border-radius:9px; padding:30px 34px 32px; text-align:{{ $start }};">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="{{ $start }}"><tr>
                    <td style="padding-{{ $end }}:12px; vertical-align:middle;"><img src="{{ isset($message) ? $message->embed($logoPath) : 'cid:rattil-logo' }}" width="44" height="44" alt="" style="display:block; width:44px; height:44px; border:0; border-radius:10px;"></td>
                    <td style="vertical-align:middle; font-family:{!! $font !!}; font-size:22px; line-height:28px; font-weight:800; color:#FFFFFF;">{{ __('sandbox.mail.brand') }}</td>
                </tr></table>
                <div style="clear:both; height:26px; line-height:26px; font-size:1px;">&nbsp;</div>
                <p style="margin:0 0 6px; font-family:{!! $font !!}; font-size:14px; line-height:22px; font-weight:600; color:{{ $mint }};">{{ __('sandbox.mail.academy') }}</p>
                <h1 class="academy" style="margin:0; font-family:{!! $font !!}; font-size:30px; line-height:40px; font-weight:800; color:#FFFFFF;">{{ $academy }}</h1>
            </td></tr></table>
        </td></tr></table>
    </td></tr>

    {{-- The greeting and the one main action. --}}
    <tr><td class="px" bgcolor="{{ $paper }}" style="background-color:{{ $paper }}; padding:32px 40px 8px; text-align:{{ $start }};">
        <p style="margin:0 0 10px; font-family:{!! $font !!}; font-size:18px; line-height:28px; font-weight:700; color:{{ $ink }};">{{ $name ? __('sandbox.mail.hello', ['name' => $name]) : __('sandbox.mail.hello_anon') }}</p>
        <p style="margin:0 0 26px; font-family:{!! $font !!}; font-size:15px; line-height:26px; color:{{ $dim }};">{{ __('sandbox.mail.intro') }}</p>

        <table role="presentation" cellpadding="0" cellspacing="0" border="0" class="btn-main" width="100%"><tr><td align="{{ $start }}">
            <!--[if mso]>
            <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $openUrl }}" style="height:54px; v-text-anchor:middle; width:330px;" arcsize="22%" stroke="f" fillcolor="{{ $teal700 }}">
                <w:anchorlock/><center style="color:#FFFFFF; font-family:Tahoma, Arial, sans-serif; font-size:17px; font-weight:bold;">{{ __('sandbox.mail.open') }}</center>
            </v:roundrect>
            <![endif]-->
            <!--[if !mso]><!-->
            <a href="{{ $openUrl }}" target="_blank" style="display:inline-block; background-color:{{ $teal700 }}; color:#FFFFFF; font-family:{!! $font !!}; font-size:17px; line-height:24px; font-weight:700; text-align:center; text-decoration:none; padding:15px 32px; border-radius:12px; border-bottom:3px solid {{ $teal900 }};">{{ __('sandbox.mail.open') }}</a>
            <!--<![endif]-->
        </td></tr></table>
        <p style="margin:12px 0 0; font-family:{!! $font !!}; font-size:13px; line-height:20px; color:{{ $dim }};">{{ __('sandbox.mail.open_note') }}</p>
    </td></tr>

    {{-- The fixed expiry: the one gold thing in the letter. --}}
    <tr><td class="px" bgcolor="{{ $paper }}" style="background-color:{{ $paper }}; padding:26px 40px 6px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
            <td bgcolor="#FBF1DC" style="background-color:#FBF1DC; border-{{ $start }}:4px solid {{ $gold }}; border-radius:10px; padding:14px 18px; text-align:{{ $start }};">
                <p style="margin:0; font-family:{!! $font !!}; font-size:13px; line-height:20px; font-weight:600; color:#8A5A12;">{{ __('sandbox.mail.until') }}</p>
                <p style="margin:2px 0 4px; font-family:{!! $font !!}; font-size:17px; line-height:26px; font-weight:800; color:{{ $ink }};">{{ $until }}</p>
                <p style="margin:0; font-family:{!! $font !!}; font-size:13px; line-height:20px; color:#6B5320;">{{ __('sandbox.mail.until_note', ['hours' => $lang === 'ar' ? strtr((string) $hours, ['0'=>'٠','1'=>'١','2'=>'٢','3'=>'٣','4'=>'٤','5'=>'٥','6'=>'٦','7'=>'٧','8'=>'٨','9'=>'٩']) : $hours]) }}</p>
            </td>
        </tr></table>
    </td></tr>

    {{-- Each role: who you are there, its account, and a one-click way in. --}}
    <tr><td class="px" bgcolor="{{ $paper }}" style="background-color:{{ $paper }}; padding:30px 40px 4px; text-align:{{ $start }};">
        <h2 style="margin:0 0 4px; font-family:{!! $font !!}; font-size:20px; line-height:30px; font-weight:800; color:{{ $teal900 }};">{{ __('sandbox.mail.roles_title') }}</h2>
        <p style="margin:0; font-family:{!! $font !!}; font-size:14px; line-height:23px; color:{{ $dim }};">{{ __('sandbox.mail.roles_lead') }}</p>
    </td></tr>
    @foreach ($roles as $i => $role)
    <tr><td class="px" bgcolor="{{ $paper }}" style="background-color:{{ $paper }}; padding:0 40px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
            <td style="padding:22px 0; border-bottom:1px solid {{ $line }}; text-align:{{ $start }};">
                <p style="margin:0; font-family:{!! $font !!}; font-size:17px; line-height:26px; font-weight:800; color:{{ $ink }};">{{ __('sandbox.roles.'.$role['role']) }}</p>
                <p style="margin:2px 0 12px; font-family:{!! $font !!}; font-size:13px; line-height:21px; color:{{ $dim }};">{{ __('sandbox.mail.role_desc.'.$role['role']) }}</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="{{ $paper2 }}" style="background-color:{{ $paper2 }}; border-radius:10px;">
                    <tr><td style="padding:12px 14px 2px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="cred-label" width="110" style="width:110px; padding:0 0 8px; font-family:{!! $font !!}; font-size:12px; line-height:18px; color:{{ $dim }}; vertical-align:top; text-align:{{ $start }};">{{ __('sandbox.mail.as') }}</td>
                                <td class="cred-value" style="padding:0 0 8px; font-family:{!! $font !!}; font-size:14px; line-height:20px; font-weight:700; color:{{ $ink }}; text-align:{{ $start }};">{{ $role['name'] }}</td>
                            </tr>
                            <tr>
                                <td class="cred-label" width="110" style="width:110px; padding:0 0 8px; font-family:{!! $font !!}; font-size:12px; line-height:18px; color:{{ $dim }}; vertical-align:top; text-align:{{ $start }};">{{ __('sandbox.mail.email') }}</td>
                                <td class="cred-value cred" dir="ltr" style="padding:0 0 8px; font-family:{!! $mono !!}; font-size:13px; line-height:20px; color:{{ $ink }}; text-align:{{ $start }}; word-break:break-all;">{{ $role['email'] }}</td>
                            </tr>
                            <tr>
                                <td class="cred-label" width="110" style="width:110px; padding:0 0 10px; font-family:{!! $font !!}; font-size:12px; line-height:18px; color:{{ $dim }}; vertical-align:top; text-align:{{ $start }};">{{ __('sandbox.mail.password') }}</td>
                                <td class="cred-value" dir="ltr" style="padding:0 0 10px; font-family:{!! $mono !!}; font-size:15px; line-height:20px; font-weight:700; letter-spacing:1px; color:{{ $teal900 }}; text-align:{{ $start }};">{{ $role['password'] }}</td>
                            </tr>
                        </table>
                    </td></tr>
                </table>
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="{{ $start }}" style="margin-top:12px;"><tr>
                    <td style="border:1.5px solid {{ $teal700 }}; border-radius:10px;">
                        <a href="{{ $role['enter'] }}" target="_blank" style="display:inline-block; padding:9px 18px; font-family:{!! $font !!}; font-size:14px; line-height:20px; font-weight:700; color:{{ $teal700 }}; text-decoration:none;">{{ __('sandbox.mail.enter.'.$role['role']) }}</a>
                    </td>
                </tr></table>
            </td>
        </tr></table>
    </td></tr>
    @endforeach

    {{-- What to know, and the way to a real demo. --}}
    <tr><td class="px" bgcolor="{{ $paper }}" style="background-color:{{ $paper }}; padding:26px 40px 34px; border-radius:0 0 20px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
            <td bgcolor="#E8F3EF" style="background-color:#E8F3EF; border-radius:10px; padding:14px 18px; text-align:{{ $start }};">
                <p style="margin:0 0 2px; font-family:{!! $font !!}; font-size:14px; line-height:22px; font-weight:700; color:#0E5E48;">{{ __('sandbox.mail.note_title') }}</p>
                <p style="margin:0; font-family:{!! $font !!}; font-size:13px; line-height:21px; color:#24453B;">{{ __('sandbox.mail.note') }}</p>
            </td>
        </tr></table>
        <p style="margin:22px 0 0; font-family:{!! $font !!}; font-size:14px; line-height:23px; color:{{ $ink }}; text-align:{{ $start }};">
            {!! str_replace(':email', '<a href="mailto:'.e($contact).'" dir="ltr" style="color:'.$teal700.'; font-weight:700; text-decoration:underline;">'.e($contact).'</a>', e(__('sandbox.mail.demo'))) !!}
        </p>
        <p style="margin:8px 0 0; text-align:{{ $start }};"><a href="{{ $demoUrl }}" target="_blank" style="font-family:{!! $font !!}; font-size:14px; line-height:22px; font-weight:700; color:{{ $teal700 }}; text-decoration:underline;">{{ __('sandbox.mail.demo_cta') }}</a></p>
    </td></tr>

    <tr><td class="px" style="padding:22px 40px 0; text-align:center;">
        <p style="margin:0 0 6px; font-family:{!! $font !!}; font-size:12px; line-height:19px; color:{{ $dim }};">{{ __('sandbox.mail.footer') }} <a href="{{ $landing }}" style="color:{{ $dim }}; text-decoration:underline;">{{ preg_replace('#^https?://#', '', $landing) }}</a></p>
        <p style="margin:0; font-family:{!! $font !!}; font-size:11px; line-height:18px; color:#7A8A8E;">{{ __('sandbox.mail.why') }}</p>
    </td></tr>

</table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr>
</table>
</body>
</html>
