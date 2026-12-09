<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Numune Teslim Formu</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; color: #000; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .header-table td { border: 1px solid #000; padding: 10px; }
        .title { font-size: 16px; font-weight: bold; text-align: center; }
        
        .bg-custom { background-color: #D0DEC3 !important; }

        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 10px; }
            .bg-custom, th, td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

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
                NUMUNE TESLİM FORMU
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
            <td>{{ $plan->offer->offer_no ?? $offer->offer_no ?? '-' }}</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Ölçüm/Numune Alma Plan No</td>
            <td>{{ $plan->plan_code ?? '-' }}</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Numune Alma Ekibine Teslim Tarihi</td>
            <td>{{ isset($plan->start_date) ? \Carbon\Carbon::parse($plan->start_date)->format('d.m.Y') : now()->format('d.m.Y') }}</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Numune Alma Personeli</td>
            <td>{{ isset($plan) && $plan->users ? $plan->users->pluck('name')->implode(', ') : ($formData['teslim_alan'] ?? '-') }}</td>
        </tr>
        <tr>
            <td class="fw-bold bg-custom">Açıklama</td>
            <td>{{ $formData['not'] ?? '-' }}</td>
        </tr>
    </table>

    @php
        $sampleList = isset($plan) && $plan->offer && $plan->offer->samples 
            ? $plan->offer->samples 
            : ($samples ?? collect());
    @endphp

    <table>
        <thead>
            <tr class="bg-custom">
                <th class="text-center" width="5%">S.No</th>
                <th width="15%">Barkod No</th>
                <th width="30%">Parametre Adı (İçerik)</th>
                <th width="20%">Alındığı Yer</th>
                <th width="15%" class="text-center">Numune Taşıma Koşulları*</th>
                <th width="15%" class="text-center">Numune Kabul Tarihi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sampleList as $index => $sample)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="fw-bold">{{ $sample->barcode }}</td>
                <td>
                    <div class="fw-bold">{{ $sample->analysis_summary }}</div>
                    @if(!empty($sample->description))
                        <div style="font-size: 10px; color: #555; margin-top: 4px;"><i>Not: {{ $sample->description }}</i></div>
                    @endif
                </td>
                <td>{{ $sample->sampling_location ?? '' }}</td>
                <td class="text-center">{{ $sample->transport_method ?? ($formData['tasima_kosulu'] ?? '') }}</td>
                <td class="text-center">
                    {{ !empty($sample->accepted_at) ? \Carbon\Carbon::parse($sample->accepted_at)->format('d.m.Y') : '' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">Bu teklife ait barkodlu numune bulunamadı.</td>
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
                <div style="margin-top: 5px; font-weight: bold;">{{ $formData['teslim_eden'] ?? '' }}</div>
                <div style="margin-top: 30px;">İmza:</div>
            </td>
            <td style="border: none; width: 50%;">
                <div class="fw-bold bg-custom" style="padding: 5px; border: 1px solid #000; display: inline-block;">TESLİM ALAN:</div>
                <div style="margin-top: 5px; font-weight: bold;">{{ $formData['teslim_alan'] ?? '' }}</div>
                <div style="margin-top: 30px;">İmza:</div>
            </td>
        </tr>
    </table>

</body>
</html>