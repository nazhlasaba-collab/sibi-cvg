<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: DejaVu Serif, serif;
            font-size: 11pt;
            line-height: 1.45;
            text-align: justify;
            color: #000;
        }
        .signatures {
            width: 100%;
            margin-top: 36px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signatures td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            padding: 0 12px;
        }
        .sign-title {
            font-weight: bold;
            margin-bottom: 16px;
        }
        .sign-name {
            font-weight: bold;
            margin-top: 14px;
        }
        .sign-role,
        .sign-id {
            font-weight: bold;
        }
        .sign-resolution {
            font-size: 8pt;
            line-height: 1.3;
            margin-top: 8px;
        }
        .sign-footer {
            margin-top: 22px;
            font-size: 9pt;
            text-align: left;
            line-height: 1.35;
        }
    </style>
</head>
<body>
{!! $body !!}
<table class="signatures">
    <tr>
        <td>
            <div class="sign-title">POR "LA CORPORACIÓN"</div>
            @if ($signature['president_name'] !== '')
                <div class="sign-name">{{ $signature['president_name'] }}</div>
                <div class="sign-role">{{ $signature['president_title'] }}</div>
            @endif
            @if ($signature['president_resolution'] !== '')
                <div class="sign-resolution">{!! nl2br(e($signature['president_resolution'])) !!}</div>
            @endif
        </td>
        <td>
            <div class="sign-title">{{ $signature['adjudicators_title'] }}</div>
            @foreach ($signature['adjudicators'] as $person)
                <div class="sign-name">{{ $person['name'] }}</div>
                @if ($person['cedula'] !== '')
                    <div class="sign-id">C.I. {{ $person['cedula'] }}</div>
                @endif
            @endforeach
        </td>
    </tr>
</table>
<div class="sign-footer">
    N° de Exp. P.R.E./{{ $signature['expedient'] }}<br>
    @if ($signature['generated_by'] !== '')
        {{ $signature['generated_by'] }}:{{ $signature['generated_at'] }}
    @else
        {{ $signature['generated_at'] }}
    @endif
</div>
</body>
</html>
