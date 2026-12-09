<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Barkod</title>
    <style>
        @media print {
            @page { size: 50mm 30mm; margin: 0; }
            body { margin: 0; padding: 2px; width: 50mm; height: 30mm; overflow: hidden; }
        }
        body {
            font-family: 'Arial', sans-serif;
            text-align: center;
            width: 50mm;
            margin: 0 auto;
            background-color: white;
        }
        .container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 29mm; /* Sayfa boyuna tam oturması için */
        }
        .param-name {
            font-size: 9px;
            font-weight: bold;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 48mm;
            margin-bottom: 3px;
            text-transform: uppercase;
        }
        .barcode-box {
            margin: 1px 0;
        }
        .code-text {
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
            font-family: monospace;
        }
        .date {
            font-size: 7px;
            margin-top: 2px;
        }
    </style>
</head>
<body onload="window.print()">
    <div class="container">
        
        {{-- Müşteri Adı KALDIRILDI. Yerine Parametre Adı Üste Alındı --}}
        <div class="param-name">
            {{ $sample->analysis_summary ?? 'NUMUNE' }}
        </div>

        {{-- BARKOD --}}
        <div class="barcode-box">
            @php
                $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
                $barcodeData = base64_encode($generator->getBarcode($sample->barcode, $generator::TYPE_CODE_128));
            @endphp
            <img src="data:image/png;base64,{{ $barcodeData }}" style="width: 42mm; height: 11mm;">
        </div>

        {{-- KOD --}}
        <div class="code-text">{{ $sample->barcode }}</div>
        
        <div class="date">{{ date('d.m.Y H:i') }}</div>
    </div>
</body>
</html>