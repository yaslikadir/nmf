<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Numune İmha Formu - {{ $disposal->sample->barcode }}</title>
    <style>
        /* Genel Sayfa Ayarları */
        body { 
            font-family: 'DejaVu Sans', sans-serif; 
            font-size: 12px; 
            color: #333; 
            background-color: #525659; /* Tarayıcıda koyu arka plan (Önizleme için) */
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
        }

        /* Form Konteyneri (Kağıt Görünümü) */
        .container { 
            width: 100%; 
            max-width: 800px; 
            background-color: #fff;
            margin: 0 auto; /* Ortala */
            border: 1px solid #000; 
            padding: 40px; 
            box-shadow: 0 0 10px rgba(0,0,0,0.5); /* Ekranda kağıt efekti */
        }

        /* Başlık Alanı */
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 18px; text-transform: uppercase; color: #000; }
        .header p { margin: 4px 0; font-size: 10px; color: #555; }

        /* Bölüm Başlıkları (Pastel Yeşil) */
        .section-title { 
            background-color: #d1e7dd; /* <--- YENİ PASTEL YEŞİL RENK */
            color: #0f5132; /* Koyu yeşil yazı rengi (Okunabilirlik için) */
            padding: 6px 10px; 
            font-weight: bold; 
            border: 1px solid #badbcc; 
            margin-bottom: 10px; 
            font-size: 11px; 
            text-transform: uppercase;
        }

        /* Tablolar */
        table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        table th, table td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: top; }
        table th { background-color: #f8f9fa; width: 30%; font-weight: bold; color: #444; }

        /* İmzalar */
        .signatures { margin-top: 40px; }
        
        /* Alt Bilgi */
        .footer { margin-top: 40px; font-size: 9px; text-align: center; color: #666; border-top: 1px solid #ccc; padding-top: 10px; }

        /* --- YAZDIRMA AYARLARI (PRINT CSS) --- */
        @media print {
            body { 
                background-color: #fff; 
                padding: 0; 
                margin: 0; 
                display: block; 
            }
            .container { 
                width: 100%; 
                max-width: 100%; 
                box-shadow: none; 
                border: none; /* Kağıda sınır çizgisini kaldırır (Opsiyonel: İstersen '1px solid #000' bırakabilirsin) */
                padding: 20px 0; 
                margin: 0; 
            }
            .section-title {
                background-color: #d1e7dd !important; /* Yazıcıda rengi zorla */
                -webkit-print-color-adjust: exact; /* Renklerin çıkmasını sağlar */
                print-color-adjust: exact;
            }
            @page { margin: 1.5cm; } /* Yazıcı kenar boşlukları */
        }
    </style>
</head>
<body>
    <div class="container">
        {{-- BAŞLIK --}}
        <div class="header">
            <h1>NUMUNE İMHA VE ATIK BERTARAF TUTANAĞI</h1>
            <p>ISO/IEC 17025 Laboratuvar Akreditasyon Standartlarına Uygundur</p>
            <p>Form No: FR-IMHA-001 | Revizyon: 00 | Tarih: {{ date('d.m.Y') }}</p>
        </div>

        {{-- BÖLÜM 1: NUMUNE BİLGİLERİ --}}
        <div class="section-title">1. NUMUNE KİMLİK BİLGİLERİ</div>
        <table>
            <tr>
                <th>Numune Barkodu</th>
                <td><strong style="font-size: 14px;">{{ $disposal->sample->barcode }}</strong></td>
            </tr>
            <tr>
                <th>Müşteri Adı</th>
                <td>{{ $disposal->sample->offer->customer->name ?? 'Belirtilmemiş' }}</td>
            </tr>
            <tr>
                <th>Numune Tipi</th>
                <td>{{ $disposal->sample->analysis_summary ?? '-' }}</td>
            </tr>
            <tr>
                <th>Kabul Tarihi</th>
                {{-- Tarih formatı hatasını önlemek için kontrol eklendi --}}
                <td>{{ $disposal->sample->accepted_at ? \Carbon\Carbon::parse($disposal->sample->accepted_at)->format('d.m.Y') : '-' }}</td>
            </tr>
        </table>

        {{-- BÖLÜM 2: İMHA DETAYLARI --}}
        <div class="section-title">2. İMHA VE BERTARAF DETAYLARI</div>
        <table>
            <tr>
                <th>İmha Nedeni</th>
                <td>{{ $disposal->disposal_reason }}</td>
            </tr>
            <tr>
                <th>Uygulanan Yöntem</th>
                <td>{{ $disposal->disposal_method }}</td>
            </tr>
            <tr>
                <th>Atık Kodu (Yönetmelik)</th>
                <td>{{ $disposal->waste_code ?? 'Belirtilmemiş' }}</td>
            </tr>
            <tr>
                <th>İmha Tarihi / Saati</th>
                <td>{{ $disposal->disposal_date ? $disposal->disposal_date->format('d.m.Y H:i') : '-' }}</td>
            </tr>
            <tr>
                <th>Açıklama / Notlar</th>
                <td>{{ $disposal->notes ?? '-' }}</td>
            </tr>
        </table>

        {{-- BÖLÜM 3: ONAY VE İMZALAR --}}
        <div class="section-title">3. ONAY VE TESLİM ZİNCİRİ</div>
        <p style="font-size: 10px; margin-bottom: 30px; font-style: italic;">
            Bu tutanak ile yukarıda özellikleri belirtilen numunenin, çevre mevzuatına ve laboratuvar güvenliği prosedürlerine uygun olarak imha edildiği kayıt altına alınmıştır.
        </p>

        <table style="border: none; margin-top: 20px;">
            <tr style="border: none;">
                <td style="border: none; text-align: center; width: 33%; padding-top: 20px;">
                    <strong>Talep Eden</strong><br>
                    <span style="font-size: 11px;">{{ $disposal->requester->name }}</span><br>
                    <small style="color:#666;">{{ $disposal->created_at->format('d.m.Y') }}</small><br><br><br>
                    _______________________<br><span style="font-size: 10px;">İmza</span>
                </td>
                <td style="border: none; text-align: center; width: 33%; padding-top: 20px;">
                    <strong>Onaylayan (Yönetici)</strong><br>
                    <span style="font-size: 11px;">{{ $disposal->approver->name ?? 'Bekleniyor' }}</span><br>
                    <small style="color:#666;">{{ $disposal->approval_date ? $disposal->approval_date->format('d.m.Y') : '-' }}</small><br><br><br>
                    _______________________<br><span style="font-size: 10px;">İmza</span>
                </td>
                <td style="border: none; text-align: center; width: 33%; padding-top: 20px;">
                    <strong>İmhayı Gerçekleştiren</strong><br>
                    <span style="font-size: 11px;">{{ $disposal->executor->name ?? 'Bekleniyor' }}</span><br>
                    <small style="color:#666;">{{ $disposal->disposal_date ? $disposal->disposal_date->format('d.m.Y') : '-' }}</small><br><br><br>
                    _______________________<br><span style="font-size: 10px;">İmza</span>
                </td>
            </tr>
        </table>

        <div class="footer">
            Bu belge elektronik ortamda üretilmiştir. Islak imza gerektirmeyen hallerde sistem kaydı esas alınır.<br>
            {{ config('app.name') }} - Laboratuvar Bilgi Yönetim Sistemi (LIMS)
        </div>
    </div>
    
    <script>
        // Sayfa yüklendiğinde otomatik yazdır
        window.onload = function() { window.print(); }
    </script>
</body>
</html>