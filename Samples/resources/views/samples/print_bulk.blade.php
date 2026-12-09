<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Toplu Barkod Yazdır</title>
    <style>
        @media print {
            @page { 
                size: 50mm 30mm; 
                margin: 0; 
            }
            body { 
                margin: 0; 
                padding: 0; 
            }
            .label-page { 
                width: 50mm; 
                height: 30mm; 
                page-break-after: always; /* Her etiketten sonra kes */
                overflow: hidden;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                /* Kenarlıklar yazıcıda çıkmasın diye transparent */
                border: 1px solid transparent; 
            }
            /* Son etiketten sonra boş sayfa atmasın */
            .label-page:last-child { 
                page-break-after: auto; 
            }
        }

        /* Ekranda Görünüm (Önizleme) */
        body { 
            font-family: 'Arial', sans-serif; 
            background: #eee; 
            margin: 0;
            padding: 20px;
        }
        .label-page {
            width: 50mm; 
            height: 30mm;
            background: white; 
            margin: 10px auto; 
            padding: 2px;
            text-align: center;
            border: 1px dashed #ccc; /* Ekranda sınırları görmek için kesikli çizgi */
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            justify-content: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        /* İçerik Stilleri (Tekli Basımla Aynı) */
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
    @php 
        $generator = new \Picqer\Barcode\BarcodeGeneratorPNG(); 
    @endphp

    @foreach($samples as $sample)
    <div class="label-page">
        {{-- Parametre Adı --}}
        <div class="param-name">
            {{ $sample->analysis_summary ?? 'NUMUNE' }}
        </div>

        {{-- Barkod Görseli --}}
        <div class="barcode-box">
            @php
                $barcodeData = base64_encode($generator->getBarcode($sample->barcode, $generator::TYPE_CODE_128));
            @endphp
            <img src="data:image/png;base64,{{ $barcodeData }}" style="width: 42mm; height: 11mm;">
        </div>

        {{-- Barkod Metni --}}
        <div class="code-text">{{ $sample->barcode }}</div>
        
        {{-- Tarih --}}
        <div class="date">{{ date('d.m.Y H:i', strtotime($sample->created_at)) }}</div>
    </div>
    @endforeach
</body>
</html>