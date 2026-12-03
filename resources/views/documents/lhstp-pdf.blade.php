@php
    $line = fn (string $key) => nl2br(e($text[$key]));
    $runs = fn (string $key) => implode('', array_map(
        fn (array $run) => !empty($run['bold']) ? '<strong>'.nl2br(e($run['text'])).'</strong>' : nl2br(e($run['text'])),
        $segments[$key],
    ));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>LHSTP {{ $number }}</title>
    <style>
        @page {
            size: 595.3pt 841.9pt;
            margin: 0;
        }

        * { box-sizing: border-box; }

        body {
            font-family: Calibri, "dejavu sans", sans-serif;
            font-size: 11pt;
            color: #000;
            margin: 0;
        }

        .page {
            position: relative;
            width: 595.3pt;
            height: 841.9pt;
        }

        .page + .page { page-break-before: always; }

        .letterhead {
            position: absolute;
            left: 54pt;
            top: 28.95pt;
            width: 502.5pt;
            height: 45.4pt;
        }

        .title {
            position: absolute;
            left: 0;
            top: 83pt;
            width: 595.3pt;
            text-align: center;
            font-size: 14pt;
            font-weight: bold;
        }

        .nomor {
            position: absolute;
            left: 0;
            top: 100.8pt;
            width: 595.3pt;
            text-align: center;
            font-size: 12pt;
        }

        .rule-fields {
            position: absolute;
            left: 70.5pt;
            top: 254.82pt;
            width: 475.67pt;
            height: 0.5pt;
            background: #000;
        }

        .underline-title {
            text-decoration: underline;
        }

        .underline-signature {
            text-decoration: underline;
        }

        .content {
            position: absolute;
            left: 72pt;
            top: 132.6pt;
            width: 475.3pt;
        }

        p {
            margin: 0;
            line-height: 10.01pt;
            text-align: justify;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table td {
            padding: 0;
            vertical-align: top;
            line-height: 10.01pt;
        }

        .fields { margin-top: 13.5pt; }
        .fields td.label { width: 127.6pt; }
        .fields td.colon { width: 14.2pt; }

        .ref { margin-top: 28.4pt; }
        .opname { margin-top: 2.8pt; }

        table.items { margin-top: 0; }
        table.items td.no { width: 21.3pt; }
        table.items td.txt { text-align: justify; }

        .conclusion-title { margin-top: 13.5pt; }
        .conclusions { margin-top: 0; }

        .payment { margin-top: 12.4pt; font-size: 10pt; }
        .payment table td { line-height: 10.42pt; }
        .payment td.label { width: 300pt; }
        .payment td.equals { width: 12pt; white-space: nowrap; }
        .payment td.amount { text-align: right; white-space: nowrap; }
        .payment .sub { padding-left: 18.2pt; }

        .terbilang { margin-top: 11pt; font-size: 10pt; line-height: 10.42pt; }
        .ppn-note { padding-left: 42.6pt; }

        .cost-center { margin-top: 53.8pt; }

        .page-2 { position: absolute; left: 72pt; top: 112.9pt; width: 475.3pt; }

        .parties { margin-top: 14.1pt; }
        .parties td.no { width: 13.5pt; }
        .parties td.label { width: 46.7pt; }
        .parties td.colon { width: 13pt; }

        .parties-gap { margin-top: 7.1pt; }

        .closing { margin-top: 26.9pt; }

        .signature-date {
            margin-top: 26.9pt;
            text-align: left;
            padding-left: 293.8pt;
        }

        table.signatures { margin-top: 13.4pt; }
        table.signatures td {
            width: 50%;
            text-align: center;
            line-height: 10.01pt;
        }

        .signature-space { height: 53.8pt; }
        @if ($customized)
            @page { margin: 29pt 48pt 40pt 54pt; }
            .page { position: static; width: auto; height: auto; }
            .letterhead { position: static; display: block; }
            .title, .nomor { position: static; width: auto; }
            .title { margin-top: 9pt; }
            .content, .page-2 {
                position: static;
                width: auto;
                margin: 16pt 0 0 18pt;
            }
            .page-2 { margin-top: 38pt; }
            .rule-fields { display: none; }
            .fields { border-bottom: 0.5pt solid #000; }
            table td { overflow-wrap: break-word; }
            .payment td.amount { white-space: normal; }
        @endif
    </style>
</head>
<body>
<div class="page">
    <img class="letterhead" src="data:image/png;base64,{{ base64_encode(file_get_contents(resource_path('assets/lhstp-logo.png'))) }}" alt="Logo">

    <div class="title"><span class="underline-title">{!! $line('title') !!}</span></div>
    <div class="nomor"><strong>{!! $line('numberLine') !!}</strong></div>

    <div class="content">
        <p><strong>{!! $line('recipient') !!}</strong></p>

        <table class="fields">
            <tr>
                <td class="label"><strong>{!! $line('workLabel') !!}</strong></td>
                <td class="colon"><strong>:</strong></td>
                <td><strong>{!! $line('work') !!}</strong></td>
            </tr>
            <tr>
                <td class="label"><strong>{!! $line('poLabel') !!}</strong></td>
                <td class="colon"><strong>:</strong></td>
                <td><strong>{!! $line('po') !!}</strong></td>
            </tr>
            <tr>
                <td class="label"><strong>{!! $line('contractDateLabel') !!}</strong></td>
                <td class="colon"><strong>:</strong></td>
                <td><strong>{!! $line('contractDateText') !!}</strong></td>
            </tr>
            <tr>
                <td class="label"><strong>{!! $line('vendorLabel') !!}</strong></td>
                <td class="colon"><strong>:</strong></td>
                <td><strong>{!! $line('vendor') !!}</strong></td>
            </tr>
        </table>

        <p class="ref">{!! $runs('reference') !!}</p>
        <p class="opname">{!! $line('opname') !!}</p>

        <table class="items">
            @foreach (['acceptance', 'duration', 'realization'] as $key)
                <tr>
                    <td class="no">{{ $loop->iteration }}.</td>
                    <td class="txt">{!! $runs($key) !!}</td>
                </tr>
            @endforeach
        </table>

        <p class="conclusion-title">{!! $line('conclusionHeading') !!}</p>

        <table class="items conclusions">
            <tr>
                <td class="no">1.</td>
                <td class="txt">{!! nl2br(e($workConclusion)) !!}</td>
            </tr>
            <tr>
                <td class="no">2.</td>
                <td class="txt">{!! nl2br(e($paymentTerms)) !!}</td>
            </tr>
        </table>

        <div class="payment">
            <p>{!! $runs('paymentIntro') !!}</p>

            <table>
                <tr>
                    <td class="label"><strong>{!! $line('contractValueLabel') !!}</strong></td>
                    <td class="equals"><strong>=</strong></td>
                    <td class="amount"><strong>{!! $line('contractValueText') !!}</strong></td>
                </tr>
                <tr>
                    <td class="label"><strong>{!! $line('paymentLabel') !!}</strong><br><span class="sub">{!! $line('paymentWork') !!}</span></td>
                    <td class="equals">=</td>
                    <td class="amount">{!! $line('paymentValue') !!}</td>
                </tr>
                <tr>
                    <td class="label">{!! $line('dppLabel') !!}</td>
                    <td class="equals">=</td>
                    <td class="amount">{!! $line('dppValue') !!}</td>
                </tr>
                <tr>
                    <td class="label">{!! $line('ppnLabel') !!}</td>
                    <td class="equals">=</td>
                    <td class="amount">{!! $line('ppnValue') !!}</td>
                </tr>
                <tr>
                    <td class="label"><strong>{!! $line('totalLabel') !!}</strong></td>
                    <td class="equals">=</td>
                    <td class="amount"><strong>{!! $line('totalValue') !!}</strong></td>
                </tr>
            </table>

            <p class="terbilang">
                <em>{!! $line('amountInWords') !!}</em><br>
                <span class="ppn-note"><em>{!! $line('taxNote') !!}</em></span>
            </p>
        </div>

        <p class="cost-center">{!! $line('cost') !!}</p>
    </div>
    <div class="rule-fields"></div>
</div>

<div class="page">
    <img class="letterhead" src="data:image/png;base64,{{ base64_encode(file_get_contents(resource_path('assets/lhstp-logo.png'))) }}" alt="Logo">

    <div class="page-2">
        <p>{!! $line('partiesIntro') !!}</p>

        @foreach (['first', 'second'] as $party)
            <table class="parties {{ $loop->last ? 'parties-gap' : '' }}">
                <tr>
                    <td class="no">{{ $loop->iteration }}</td>
                    <td class="label">{!! $line('nameLabel') !!}</td>
                    <td class="colon">:</td>
                    <td><strong>{!! $line($party.'Name') !!}</strong></td>
                </tr>
                <tr>
                    <td class="no"></td>
                    <td class="label">{!! $line('positionLabel') !!}</td>
                    <td class="colon">:</td>
                    <td>{!! $runs($party.'Description') !!}</td>
                </tr>
            </table>
        @endforeach

        <p class="closing">{!! $line('closing') !!}</p>

        <p class="signature-date">{!! $line('signatureLine') !!}</p>

        <table class="signatures">
            <tr>
                <td>{!! $line('secondRole') !!}</td>
                <td>{!! $line('firstRole') !!}</td>
            </tr>
            <tr>
                <td>{!! $line('secondCompany') !!}</td>
                <td>{!! $line('firstCompany') !!}</td>
            </tr>
            <tr>
                <td class="signature-space"></td>
                <td class="signature-space"></td>
            </tr>
            <tr>
                <td><span class="underline-signature">{!! $line('secondName') !!}</span></td>
                <td><span class="underline-signature">{!! $line('firstName') !!}</span></td>
            </tr>
            <tr>
                <td>{!! $line('secondPosition') !!}</td>
                <td>{!! $line('firstPosition') !!}</td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
