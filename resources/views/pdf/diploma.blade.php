<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Diploma de reconocimiento</title>
    {{-- Carta horizontal: 792 × 612 pt. dompdf maneja mejor medidas fijas y tablas que posiciones absolutas. --}}
    <style>
        @page { margin: 0; }
        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            color: #244334;
            background: #F2F7F4;
        }
        .frame {
            margin: 22pt;
            height: 558pt;
            border: 5pt solid #187744;
            background: #ffffff;
        }
        .inner {
            margin: 7pt;
            height: 542pt;
            border: 1pt solid #c8dccf;
        }
        .layout { width: 100%; height: 542pt; border-collapse: collapse; }
        .layout td { padding: 0; text-align: center; }
        .band { height: 92pt; background: #187744; vertical-align: middle; }
        /* Con membrete la franja queda blanca; el membrete ocupa hasta 722 × 92 pt (DiplomaPdf). */
        .band-letterhead { background: #ffffff; }
        .logo { height: 64pt; }
        /* 542 − 92 (franja) − 70 (pie). */
        .body { height: 380pt; vertical-align: middle; }
        .kicker {
            font-size: 10pt;
            letter-spacing: 4pt;
            text-transform: uppercase;
            color: #718477;
        }
        .title {
            margin-top: 6pt;
            font-size: 28pt;
            font-weight: bold;
            color: #187744;
        }
        .granted { margin-top: 22pt; font-size: 11pt; color: #718477; }
        .name {
            margin: 8pt auto 0;
            width: 440pt;
            padding-bottom: 6pt;
            border-bottom: 1pt solid #c8dccf;
            font-size: 24pt;
            font-weight: bold;
        }
        .reason {
            margin: 14pt auto 0;
            width: 480pt;
            font-size: 12pt;
            line-height: 1.5;
        }
        .footer { height: 70pt; vertical-align: bottom; }
        .footer table { width: 100%; border-collapse: collapse; }
        .footer td { width: 50%; padding: 0 40pt 26pt; vertical-align: bottom; font-size: 10pt; color: #718477; }
        .signature {
            display: inline-block;
            min-width: 180pt;
            padding-top: 5pt;
            border-top: 1pt solid #244334;
            text-align: center;
            color: #244334;
        }
    </style>
</head>
<body>
    <div class="frame">
        <div class="inner">
            <table class="layout">
                <tr>
                    <td class="band{{ $letterhead ? ' band-letterhead' : '' }}">
                        @if ($letterhead)
                            <img src="{{ $letterhead['src'] }}" alt="" style="width: {{ $letterhead['width'] }}pt; height: {{ $letterhead['height'] }}pt;">
                        @elseif ($logo)
                            <img class="logo" src="{{ $logo }}" alt="">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="body">
                        <div class="kicker">Diploma de reconocimiento</div>
                        <div class="title">¡Gracias por cuidar la vida silvestre!</div>

                        <div class="granted">El zoológico otorga el presente reconocimiento a</div>
                        <div class="name">{{ $name }}</div>

                        <div class="reason">{{ ucfirst($reason) }}.</div>
                    </td>
                </tr>
                <tr>
                    <td class="footer">
                        <table>
                            <tr>
                                <td style="text-align: left;">{{ $date }}</td>
                                <td style="text-align: right;">
                                    @if ($signerName || $signerTitle)
                                        <span class="signature">
                                            @if ($signerName)<strong>{{ $signerName }}</strong>@endif
                                            @if ($signerName && $signerTitle)<br>@endif
                                            {{ $signerTitle }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
