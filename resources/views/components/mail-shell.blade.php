@props(['heading' => '', 'url' => null, 'urlLabel' => 'Abrir', 'preheader' => ''])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    @if ($preheader)
        <span style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</span>
    @endif
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0"
                       style="max-width:600px;width:100%;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                    {{-- Encabezado con marca --}}
                    <tr>
                        <td style="background:#1e3a8a;padding:18px 28px;">
                            <span style="font-size:18px;font-weight:bold;color:#ffffff;">Editor de Diagramas</span>
                            <span style="font-size:12px;color:#c7d2fe;">&nbsp;·&nbsp;NETJER Networks</span>
                        </td>
                    </tr>
                    {{-- Cuerpo --}}
                    <tr>
                        <td style="padding:28px;">
                            @if ($heading)
                                <h1 style="margin:0 0 14px;font-size:20px;line-height:1.3;color:#0f172a;">{{ $heading }}</h1>
                            @endif
                            <div style="font-size:15px;line-height:1.65;color:#334155;">
                                {{ $slot }}
                            </div>

                            @if ($url)
                                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 8px;">
                                    <tr>
                                        <td style="border-radius:8px;background:#1d4ed8;">
                                            <a href="{{ $url }}"
                                               style="display:inline-block;padding:12px 24px;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;border-radius:8px;">
                                                {{ $urlLabel }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                                <p style="font-size:12px;color:#94a3b8;margin:8px 0 0;word-break:break-all;">
                                    Si el botón no funciona, copia y pega esta liga en tu navegador:<br>{{ $url }}
                                </p>
                            @endif
                        </td>
                    </tr>
                    {{-- Pie --}}
                    <tr>
                        <td style="padding:16px 28px;background:#f8fafc;border-top:1px solid #e2e8f0;">
                            <p style="margin:0;font-size:12px;color:#94a3b8;line-height:1.5;">
                                © {{ date('Y') }} NETJER Networks — Editor de Diagramas.<br>
                                Este es un mensaje automático; por favor no respondas a este correo.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
