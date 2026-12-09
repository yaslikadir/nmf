<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Numune Formu</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; color: #000; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .header-table td { border: 1px solid #000; padding: 10px; }
        .title { font-size: 16px; font-weight: bold; text-align: center; }
        
        /* Yakışıklı Arka Plan Rengimiz */
        .bg-custom { background-color: #D0DEC3 !important; }

        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 10px; }
            /* Yazıcıda renklerin çıkması için zorunlu kod */
            .bg-custom, th, td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

    @php
        // AKILLI VERİ ALGILAYICI (Hangi dosyada çalışırsa ona uyum sağlar)
        $currentOffer = isset($plan) ? $plan->offer : ($offer ?? null);
        $currentSamples = isset($plan) ? $plan->offer->samples : ($samples ?? collect());
        
        $planCode = isset($plan) ? $plan->plan_code : '-';
        
        // Tarih kontrolü
        $startDate = '-';
        if (isset($plan) && $plan->start_date) {
            $startDate = \Carbon\Carbon::parse($plan->start_date)->format('d.m.Y');
        } elseif (isset($commonDates)) {
            $startDate = $commonDates;
        }

        $personnel = isset($plan) && $plan->users ? $plan->users->pluck('name')->implode(', ') : '-';
        $desc = isset($formData['not']) ? $formData['not'] : '-';
        
        // Teslim alan/eden
        $teslimEden = isset($formData['teslim_eden']) ? $formData['teslim_eden'] : (auth()->user()->name ?? '');
        $teslimAlan = isset($formData['teslim_alan']) ? $formData['teslim_alan'] : '';
    @endphp

    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #000; color: white; border: none; cursor: pointer; font-weight: bold;">YAZDIR</button>
    </div>

    <table class="header-table">
        <tr>
            <td width="20%" class="text-center" rowspan="4" style="vertical-align: middle;">
                @php 
                    $logo = \App\Models\Setting::get('site_logo'); 
                @endphp
                @if($logo)
                    <img src="{{ asset($logo) }}" alt="Logo" style="max-height: 70px; max-width: 100%;" onerror="this.onerror=null; this.src='{{ asset('storage/' . $logo) }}';">
                @else
                    <h2 style="margin:0;">LİMS<br>SİSTEMİ</h2>
                @endif
            </td>
            <td width="50%" class="text-center title" rowspan="4" style="vertical-align: middle;">
                NUMUNE İLETİM FORMU
            </td>
            <td width="15%" class="fw-bold bg-custom">Doküman No</td>
            <td width="15%">FR-10-01</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Yayın Tarihi</td>
            <td>04.02.2019</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Rev.No./Tarih</td>
            <td>03 / 23.03.2026</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Sayfa No</td>
            <td>1/1</td>
        </tr>
    </table>

    <table>
        <tr>
            <td width="35%" class="fw-bold bg-custom">Teklif No</td>
            <td>{{ $currentOffer->offer_no ?? '-' }}</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Ölçüm/Numune Alma Plan No</td>
            <td>{{ $planCode }}</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Numune Alma Ekibine Teslim Tarihi</td>
            <td>{{ $startDate }}</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Numune Alma Personeli</td>
            <td>{{ $personnel }}</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Açıklama</td>
            <td>{{ $desc }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr class="bg-custom">
                <th class="text-center" width="5%">S.No</th>
                <th width="12%">Barkot No</th>
                <th width="20%">Parametre Adı (İçerik)</th>
                
                {{-- SAHA PERSONELİNİN DOLDURACAĞI SÜTUNLAR --}}
                <th width="15%">Alındığı Yer</th>
                <th width="13%" class="text-center">Numune Taşıma Koşulları*</th>
                <th width="10%" class="text-center">Çevre Koş. / Sıcaklık</th>
                <th width="15%" class="text-center">Metot</th>
                <th width="10%" class="text-center">Numune Kabul Tarihi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($currentSamples as $index => $sample)
            @php
                // Dinamik Metot Bulma
                $matchedMethods = [];
                $allOfferMethods = []; 

                if ($sample->offer && $sample->offer->items) {
                    foreach ($sample->offer->items as $oItem) {
                        if ($oItem->parameter) {
                            $pName = $oItem->parameter->name ?? '';
                            $pMethod = $oItem->parameter->analysis_methods ?? '';
                            
                            if ($pMethod && !in_array($pMethod, $allOfferMethods)) {
                                $allOfferMethods[] = $pMethod;
                            }

                            if ($sample->analysis_summary && (mb_stripos($sample->analysis_summary, $pName) !== false || mb_stripos($pName, $sample->analysis_summary) !== false)) {
                                if ($pMethod && !in_array($pMethod, $matchedMethods)) $matchedMethods[] = $pMethod;
                            }
                        }
                    }
                }
                
                if (count($matchedMethods) == 0 && count($allOfferMethods) > 0) {
                    $matchedMethods = $allOfferMethods;
                }

                $methodText = count($matchedMethods) > 0 ? implode(', ', $matchedMethods) : '-';
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="fw-bold">{{ $sample->barcode }}</td>
                
                {{-- PARAMETRE VE AÇIKLAMA --}}
                <td>
                    <div class="fw-bold">{{ $sample->analysis_summary }}</div>
                    @if(!empty($sample->description))
                        <div style="font-size: 10px; color: #555; margin-top: 4px;"><i>Not: {{ $sample->description }}</i></div>
                    @endif
                </td>
                
                <td>{{ $sample->sampling_location ?? '' }}</td>
                <td class="text-center">{{ $sample->transport_method ?? '' }}</td>
                <td class="text-center">{{ $sample->temperature ?? $sample->environmental_conditions ?? ($commonTemps ?? '') }}</td>
                <td class="text-center" style="font-size: 10.5px;">{{ $methodText }}</td>

                <td class="text-center">
                    {{ !empty($sample->accepted_at) ? \Carbon\Carbon::parse($sample->accepted_at)->format('d.m.Y') : '' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center">Bu teklife ait barkodlu numune bulunamadı.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div style="font-size: 10px; margin-bottom: 30px;">
        * Numune Taşıma Koşulları LT-10-01 Numune Hazırlama Ve Muhafaza Koşulları Listesi ile kontrol edilmektedir.
    </div>

    <table style="border: none;">
        <tr>
            <td style="border: none; width: 50%;">
                <div class="fw-bold bg-custom" style="padding: 5px; border: 1px solid #000; display: inline-block;">TESLİM EDEN:</div>
                <div style="margin-top: 5px; font-weight: bold;">{{ $teslimEden }}</div>
                <div style="margin-top: 30px;">İmza:</div>
            </td>
            <td style="border: none; width: 50%;">
                <div class="fw-bold bg-custom" style="padding: 5px; border: 1px solid #000; display: inline-block;">TESLİM ALAN:</div>
                <div style="margin-top: 5px; font-weight: bold;">{{ $teslimAlan }}</div>
                <div style="margin-top: 30px;">İmza:</div>
            </td>
        </tr>
    </table>

    <br><br>

</body>
</html>