<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>GoDEX 4'lü Barkod Önizleme ve Yazdırma (Revize)</title>
    <style>
        /* =========================================
           1. YAZDIRMA (PRINT) ESNASINDAKİ KURALLAR
           ========================================= */
        @media print {
            @page { 
                size: 100.1mm 11.8mm landscape; 
                margin: 0 !important; 
            }
            body, html { 
                margin: 0 !important; 
                padding: 0 !important; 
                width: 100.1mm !important; 
                height: 11.8mm !important; 
                background: white !important;
            }
            .no-print { 
                display: none !important; 
            }
            .page-row { 
                width: 100.1mm !important; 
                height: 11.8mm !important; 
                page-break-after: always; 
                display: flex;
                align-items: center;
                justify-content: flex-start;
                box-sizing: border-box;
                /* 
                   HİZALAMA RÖTUŞU: 
                   Sol boşluk (padding-left) 3.5mm'den 6.0mm'ye çıkarıldı (Soldaki kesilmeyi önlemek için).
                   Alt boşluk (padding-bottom) 1.5mm'den 1.0mm'ye çekildi (Dikey ortalamayı iyileştirmek için).
                */
                padding: 0 1mm 1.0mm 6.0mm !important; 
                /* 
                   BOŞLUK RÖTUŞU: 
                   Etiketler arası boşluk (gap) 6.3mm'den 5.5mm'ye çekildi (4 etiketin sığması için).
                */
                gap: 5.5mm !important; 
            }
            .page-row:last-child { page-break-after: auto; }
        }

        /* =========================================
           2. EKRANDA ÖNİZLEME (SCREEN) KURALLARI
           ========================================= */
        @media screen {
            body { 
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                background: #2b3035; 
                margin: 0; 
                padding: 30px; 
                display: flex;
                flex-direction: column;
                align-items: center;
            }
            .no-print {
                background: white;
                padding: 15px 30px;
                border-radius: 8px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.3);
                margin-bottom: 30px;
                text-align: center;
                width: 100%;
                max-width: 600px;
            }
            .btn-print {
                background-color: #0d6efd;
                color: white;
                border: none;
                padding: 12px 24px;
                font-size: 18px;
                font-weight: bold;
                border-radius: 6px;
                cursor: pointer;
                transition: background 0.3s;
                width: 100%;
            }
            .btn-print:hover { background-color: #0b5ed7; }
            
            .page-row {
                width: 100.1mm; 
                height: 11.8mm;
                background: white; 
                margin-bottom: 15px; 
                display: flex; 
                align-items: center; 
                justify-content: flex-start;
                box-sizing: border-box;
                padding: 0 1mm 1.0mm 6.0mm;
                gap: 5.5mm;
                border-radius: 2px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.5);
                position: relative;
            }
        }

        /* =========================================
           3. ORTAK BARKOD İÇERİK TASARIMI
           ========================================= */
        .mini-label {
            width: 18.5mm; /* Sola kaymayı kompanse etmek için genişlik biraz daraltıldı */
            height: 10.5mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            overflow: hidden;
        }

        .param-name { 
            font-size: 5.8px; /* Metinlerin sığması için çok hafif küçültüldü */
            font-weight: bold; 
            line-height: 1.1; 
            width: 100%; 
            display: -webkit-box;
            -webkit-line-clamp: 2; 
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 1px;
            color: #000;
        }
        
        .divider { 
            border-top: 1px solid #000; 
            width: 95%; 
            margin: 1px 0; 
        }
        
        .barcode-num { 
            font-size: 5.9px; 
            font-weight: bold; 
            letter-spacing: 0.1px;
            color: #000; 
            font-family: monospace;
            white-space: nowrap;
        }
    </style>
</head>
<body>

    <div class="no-print">
        <h3 style="margin-top: 0; color: #333;">Barkod Önizleme Ekranı (Revize)</h3>
        <p style="color: #666; font-size: 14px; margin-bottom: 15px;">Soldaki kesilmeler ve hizalama sorunları için ölçüler güncellendi.</p>
        <button class="btn-print" onclick="window.print()">🖨️ ŞİMDİ YAZDIR</button>
    </div>

    @foreach($chunks as $chunk)
    <div class="page-row">
        @foreach($chunk as $sample)
        <div class="mini-label">
            <div class="param-name">{{ $sample->analysis_summary ?? 'NUMUNE' }}</div>
            <div class="divider"></div>
            <div class="barcode-num">{{ $sample->barcode }}</div>
        </div>
        @endforeach
    </div>
    @endforeach

</body>
</html>
