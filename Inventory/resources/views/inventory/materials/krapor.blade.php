<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kimyasal Malzeme Stok Formu</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #f5f5f5; padding: 20px; }
        .container { max-width: 1100px; margin: 0 auto; background-color: white; border: 1px solid #000; }
        
        /* Header Section */
        .header { display: flex; border-bottom: 1px solid #000; }
        .logo-section { width: 150px; padding: 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; border-right: 1px solid #000; }
        
        .logo-section img { max-width: 120px; max-height: 70px; object-fit: contain; }
        
        .title-section { flex: 1; display: flex; align-items: center; justify-content: center; padding: 10px; border-right: 1px solid #000; }
        .title-section h1 { font-size: 18px; font-weight: bold; text-align: center; }
        .info-section { width: 200px; font-size: 11px; }
        .info-row { display: flex; border-bottom: 1px solid #000; }
        .info-row:last-child { border-bottom: none; }
        .info-label { width: 100px; padding: 5px 8px; border-right: 1px solid #000; font-weight: normal; }
        .info-value { flex: 1; padding: 5px 8px; text-align: right; }
        
        /* Table Section */
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #000; padding: 8px 6px; text-align: center; vertical-align: middle; }
        thead th { background-color: #c5e0b4; font-weight: bold; color: #000; }
        .header-row-main th { background-color: #c5e0b4; }
        .sub-header th { background-color: #c5e0b4; font-size: 11px; }
        
        /* Column widths */
        .col-sira { width: 50px; }
        .col-tam-adi { width: 130px; text-align: left !important; }
        .col-uretici { width: 100px; }
        .col-katalog { width: 90px; }
        .col-saklama { width: 90px; }
        .col-raf { width: 80px; }
        .col-tarih { width: 90px; }
        .col-stok { width: 70px; }
        .col-kritik { width: 70px; }
        .col-kalan { width: 80px; }
        
        /* Colors & Dynamics */
        .chemical-name { color: #000 !important; font-weight: bold; text-align: left !important; }
        .raf-no { background-color: #ffff00; font-weight: bold; } /* Raf no arkaplan sarı */
        .stokta-kalan { background-color: #92d050; font-weight: bold; color: #000 !important; } /* Kalan stok arkaplan yeşil, yazısı her zaman siyah */
        
        /* Kritik Satır Rengi (Kimyasal Adı ve Stokta Kalan Hariç Tüm Sütunlar Kırmızı Olur) */
        .critical-row td { color: red; font-weight: bold; }
        .critical-row td.chemical-name { color: #000 !important; }
        .critical-row td.stokta-kalan { color: #000 !important; }
        
        tbody tr:nth-child(even) { background-color: #fafafa; }
        
        /* Print Ayarları */
        @media print {
            body { background-color: white; padding: 0; }
            .container { border: none; }
            .no-print { display: none !important; }
            @page { size: landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
    
    <div style="text-align: center; margin-bottom: 20px;" class="no-print">
        <button onclick="window.print()" style="background: #28a745; color: white; border: none; padding: 10px 20px; font-size: 16px; font-weight: bold; border-radius: 5px; cursor: pointer; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            🖨️ Formu Yazdır / PDF Olarak Kaydet
        </button>
        <button onclick="window.close()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; font-size: 16px; font-weight: bold; border-radius: 5px; cursor: pointer; margin-left: 10px;">
            Kapat
        </button>
    </div>

    <div class="container">
        <div class="header">
            <div class="logo-section">
                <!-- Belirtilen Statik Logo -->
                <img src="http://193.111.78.218/set/logo_1775125150.png" alt="Akademi Çevre Logo">
            </div>
            <div class="title-section">
                <h1>KİMYASAL MALZEME STOK FORMU</h1>
            </div>
            <div class="info-section">
                <div class="info-row">
                    <div class="info-label">Doküman No</div>
                    <div class="info-value">FR-06-07</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Yayın Tarihi</div>
                    <div class="info-value">{{ date('d.m.Y') }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Rev. No/Tarihi</div>
                    <div class="info-value">03 / {{ date('d.m.Y') }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Sayfa No</div>
                    <div class="info-value">1/1</div>
                </div>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr class="header-row-main">
                        <th rowspan="2" class="col-sira">Sıra No</th>
                        <th colspan="9">Kimyasal Malzemenin</th>
                    </tr>
                    <tr class="sub-header">
                        <th class="col-tam-adi">Tam Adı</th>
                        <th class="col-uretici">Üretici Firma Adı</th>
                        <th class="col-katalog">Katalog/ Lot No</th>
                        <th class="col-saklama">Saklama Koşulu</th>
                        <th class="col-raf">Bulunduğu Raf No</th>
                        <th class="col-tarih">Son Kullanma Tarihi</th>
                        <th class="col-stok">Birim</th>
                        <th class="col-kritik">Kritik Miktar</th>
                        <th class="col-kalan">Stokta Kalan Miktar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($materials as $index => $item)
                        @php
                            // 1. Kritik Stok Kontrolü
                            $isStockCritical = $item->total_stock <= $item->min_stock;
                            
                            // 2. Yaklaşan veya Geçmiş SKT Kontrolü (30 gün ve altı)
                            $isDateCritical = false;
                            if ($item->expiry_date) {
                                $isDateCritical = \Carbon\Carbon::parse($item->expiry_date)->startOfDay() <= now()->addDays(30)->startOfDay();
                            }

                            // Eğer stok kritikse VEYA tarih yaklaşmış/geçmişse satırı kırmızı yap
                            $rowClass = ($isStockCritical || $isDateCritical) ? 'critical-row' : '';
                        @endphp

                        <tr class="{{ $rowClass }}">
                            <td>{{ $index + 1 }}</td>
                            <td class="chemical-name">{{ $item->name }}</td>
                            <td>{{ $item->manufacturer ?? '-' }}</td>
                            <td>{{ $item->lot_no ?? '-' }}</td>
                            <td>{{ $item->storage_condition ?? 'ODA SICAKLIĞI' }}</td>
                            <td class="raf-no">{{ $item->shelf_no ?? '-' }}</td>
                            
                            <td>
                                {{ $item->expiry_date ? \Carbon\Carbon::parse($item->expiry_date)->format('d.m.Y') : '-' }}
                            </td>
                            
                            <td>{{ $item->unit }}</td>
                            <td>{{ number_format($item->min_stock, 2) }}</td>
                            <td class="stokta-kalan">{{ number_format($item->total_stock, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="padding: 20px; color: #666;">Veritabanında kayıtlı kimyasal malzeme bulunamadı.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>