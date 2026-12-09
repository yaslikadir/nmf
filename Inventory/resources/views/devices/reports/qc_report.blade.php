<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>{{ $device->name }} - Kalite Kontrol Formu</title>
<style>
  @page { 
      size: A4 landscape; 
      margin: 5mm; /* Kenar boşlukları azaltıldı */
  }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  
  body {
    font-family: 'Arial', sans-serif;
    font-size: 9px; 
    color: #000; 
    background: #fff;
    width: 100%; 
    height: 100%;
    padding: 2mm;
  }

  /* HEADER */
  .header-table { width: 100%; border-collapse: collapse; border: 1.5px solid #000; margin-bottom: 0; }
  .header-table td { border: 1px solid #000; padding: 3px 6px; vertical-align: middle; }
  
  .header-logo { width: 150px; text-align: center; } /* Logo alanı genişliği */
  .header-logo img { max-height: 45px; max-width: 140px; }
  
  .header-title { text-align: center; font-size: 14px; font-weight: bold; text-transform: uppercase; }
  .header-info { font-size: 8.5px; line-height: 1.4; width: 200px; }
  
  /* CONTENT STRUCTURE */
  .content-wrapper { display: flex; border: 1.5px solid #000; border-top: none; height: auto; }
  
  /* LEFT SECTION (DATA & STATS) */
  .left-section { width: 35%; border-right: 1.5px solid #000; display: flex; flex-direction: column; }
  
  .kk-table { width: 100%; border-collapse: collapse; }
  .kk-table th, .kk-table td { border: 1px solid #000; padding: 2px 4px; text-align: center; font-size: 8.5px; }
  .kk-table th { background-color: #d9e2f3; font-weight: bold; }
  .kk-table td { height: 16px; } /* Satır yüksekliği biraz kısıldı */
  
  /* STATS TABLE */
  .stats-table { width: 100%; border-collapse: collapse; margin-top: auto; border-top: 1.5px solid #000; }
  .stats-table td { border: 1px solid #000; padding: 2px 6px; font-size: 8.5px; height: 16px; }
  .stats-label { background-color: #d9e2f3; font-weight: bold; width: 50%; text-align: left; }
  .stats-value { text-align: center; width: 50%; }

  /* RIGHT SECTION (MATRIX & CHART) */
  .right-section { width: 65%; display: flex; flex-direction: column; }
  
  .measurement-table { width: 100%; border-collapse: collapse; }
  .measurement-table th, .measurement-table td { border: 1px solid #000; padding: 1.5px 1px; text-align: center; font-size: 7px; }
  .measurement-table th { background-color: #d9e2f3; font-weight: bold; white-space: nowrap; }
  .measurement-table .row-header { background-color: #d9e2f3; font-weight: bold; text-align: left; padding-left: 3px; width: 80px; }
  
  /* CHART AREA */
  .chart-area { flex: 1; padding: 5px; position: relative; display: flex; flex-direction: column; justify-content: center; align-items: center; }
  .chart-legend { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; font-size: 8px; margin-top: 5px; }
  .legend-item { display: flex; align-items: center; gap: 4px; }
  .legend-line { width: 15px; height: 2px; display: inline-block; }
  .legend-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; }

  /* FOOTER (SIGNATURES) */
  .footer-table { width: 100%; border-collapse: collapse; border: 1.5px solid #000; border-top: none; }
  .footer-table td { border: 1px solid #000; padding: 3px 6px; font-size: 8.5px; height: 25px; width: 25%; vertical-align: top; }
  .footer-table .label { font-weight: bold; background-color: #f9f9f9; }

  /* SYSTEM INFO FOOTER */
  .system-footer {
      width: 100%;
      margin-top: 5px;
      font-size: 8px;
      color: #555;
      display: flex;
      justify-content: space-between;
      border-top: 1px solid #ccc;
      padding-top: 2px;
  }

  @media print { 
      body { width: 100%; height: 100%; margin: 0; padding: 0; -webkit-print-color-adjust: exact; } 
      .chart-area { page-break-inside: avoid; }
  }
</style>
</head>
<body>

@php
    // Logo Yolunu Çek
    $logoPath = \App\Models\Setting::where('key', 'site_logo')->value('value');
@endphp

<table class="header-table">
  <tr>
    <td class="header-logo" rowspan="3">
        @if($logoPath)
            <img src="{{ asset($logoPath) }}" alt="Logo">
        @else
            <span style="font-weight:bold; font-size:12px;">FİRMA LOGOSU</span>
        @endif
    </td>
    
    <td class="header-title" rowspan="3">KALİTE KONTROL FORMU - {{ $device->name }}</td>
    
    <td class="header-info">Doküman No: FR-13-01</td>
  </tr>
  <tr>
    <td class="header-info">Cihaz: <b>{{ $device->brand }} {{ $device->model }}</b></td>
  </tr>
  <tr>
    <td class="header-info">Env. No: <b>{{ $device->inventory_no }}</b></td>
  </tr>
</table>

<div class="content-wrapper">

  <div class="left-section">
    <table class="kk-table">
      <thead>
        <tr>
          <th>KK Tarihi</th>
          <th>KK Değeri</th>
          <th>Sonuç</th>
          <th>Personel</th>
        </tr>
      </thead>
      <tbody>
        @foreach($maintenances as $maint)
        <tr>
          <td>{{ \Carbon\Carbon::parse($maint->maintenance_date)->format('d.m.Y') }}</td>
          <td>{{ $maint->value }}</td>
          <td>{{ $maint->result == 'Başarılı' ? 'U' : 'UD' }}</td>
          <td style="font-size: 7.5px;">{{ Str::limit($maint->performed_by, 18) }}</td>
        </tr>
        @endforeach
        
        {{-- Tablo boyunu sabitlemek için boş satırlar --}}
        @for($i = 0; $i < (20 - count($maintenances)); $i++)
        <tr><td>&nbsp;</td><td></td><td></td><td></td></tr>
        @endfor
      </tbody>
    </table>

    <table class="stats-table">
      <tr><td class="stats-label">Ortalama</td><td class="stats-value">{{ number_format($stats['mean'], 4, ',', '.') }}</td></tr>
      <tr><td class="stats-label">STD</td><td class="stats-value">{{ number_format($stats['std'], 4, ',', '.') }}</td></tr>
      <tr><td class="stats-label">AUL (-2σ)</td><td class="stats-value">{{ number_format($stats['aul'], 4, ',', '.') }}</td></tr>
      <tr><td class="stats-label">AHL (-3σ)</td><td class="stats-value">{{ number_format($stats['ahl'], 4, ',', '.') }}</td></tr>
      <tr><td class="stats-label">ÜUL (+2σ)</td><td class="stats-value">{{ number_format($stats['uul'], 4, ',', '.') }}</td></tr>
      <tr><td class="stats-label">ÜHL (+3σ)</td><td class="stats-value">{{ number_format($stats['uhl'], 4, ',', '.') }}</td></tr>
    </table>
  </div>

  <div class="right-section">
    <table class="measurement-table">
      <thead>
        <tr>
          <th class="row-header">Ölçüm</th>
          @for($i=1; $i<=21; $i++) <th>{{ $i }}</th> @endfor
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="row-header">Ölçülen Değer</td>
          @foreach($values as $val) <td>{{ number_format($val, 2, ',', '.') }}</td> @endforeach
          @for($i=0; $i<(21-count($values)); $i++) <td></td> @endfor
        </tr>
        {{-- Limit Satırları --}}
        @php 
            $limits = [
                'AUL' => $stats['aul'], 
                'AHL' => $stats['ahl'], 
                'ÜHL' => $stats['uhl'], 
                'ÜUL' => $stats['uul'],
                'Ortalama' => $stats['mean']
            ]; 
        @endphp
        @foreach($limits as $label => $limitVal)
        <tr>
          <td class="row-header">{{ $label }}</td>
          @for($i=0; $i<21; $i++) <td>{{ number_format($limitVal, 2, ',', '.') }}</td> @endfor
        </tr>
        @endforeach
      </tbody>
    </table>

    <div class="chart-area">
      {{-- Canvas genişliği dinamik hale getirildi --}}
      <canvas id="chart" style="width: 100%; height: 280px;"></canvas>
      <div class="chart-legend">
        <div class="legend-item"><span class="legend-line" style="background:#4472c4;"></span><span class="legend-dot" style="background:#4472c4;"></span><span>Ölçülen</span></div>
        <div class="legend-item"><span class="legend-line" style="background:#ed7d31;"></span><span>AUL</span></div>
        <div class="legend-item"><span class="legend-line" style="background:#a5a5a5;"></span><span>AHL</span></div>
        <div class="legend-item"><span class="legend-line" style="background:#ffc000;"></span><span>ÜHL</span></div>
        <div class="legend-item"><span class="legend-line" style="background:#5b9bd5;"></span><span>ÜUL</span></div>
        <div class="legend-item"><span class="legend-line" style="background:#70ad47;"></span><span>Ortalama</span></div>
      </div>
    </div>
  </div>

</div>

<table class="footer-table">
  <tr>
    <td class="label">Kontrol Eden:</td><td></td>
    <td class="label">Onaylayan:</td><td></td>
  </tr>
  <tr>
    <td class="label">Tarih:</td><td></td>
    <td class="label">Tarih:</td><td></td>
  </tr>
  <tr>
    <td class="label">İmza:</td><td></td>
    <td class="label">İmza:</td><td></td>
  </tr>
</table>

<div class="system-footer">
    <div>Raporu Alan: <strong>{{ auth()->user()->name }}</strong></div>
    <div>Oluşturulma Tarihi: <strong>{{ now()->format('d.m.Y H:i:s') }}</strong></div>
</div>

<script>
(function() {
  const canvas = document.getElementById('chart');
  
  // Retina ekranlar ve netlik için canvas boyutunu ölçekle
  const scale = 2;
  const displayWidth = canvas.clientWidth;
  const displayHeight = canvas.clientHeight;
  
  canvas.width = displayWidth * scale;
  canvas.height = displayHeight * scale;
  
  const ctx = canvas.getContext('2d');
  ctx.scale(scale, scale);

  // PHP'den Gelen Veriler
  const olculen = @json($values);
  const labels = Array.from({length: 21}, (_, i) => i + 1);
  
  // İstatistiksel Limitler
  const aul = {{ $stats['aul'] }};
  const ahl = {{ $stats['ahl'] }};
  const uhl = {{ $stats['uhl'] }};
  const uul = {{ $stats['uul'] }};
  const ort = {{ $stats['mean'] }};

  // Dinamik Y Ekseni
  const yMin = {{ $yMin }};
  const yMax = {{ $yMax }};
  const yRange = yMax - yMin;

  const W = displayWidth;
  const H = displayHeight;
  const padLeft = 40;
  const padRight = 10;
  const padTop = 30;
  const padBottom = 20;
  const chartW = W - padLeft - padRight;
  const chartH = H - padTop - padBottom;

  function xPos(i) { return padLeft + (i / (labels.length - 1)) * chartW; }
  function yPos(val) { return padTop + chartH - ((val - yMin) / yRange) * chartH; }

  // Temizle
  ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, W, H);

  // Başlık
  ctx.fillStyle = '#000'; ctx.font = 'bold 12px Arial'; ctx.textAlign = 'center';
  ctx.fillText('Ölçüm Grafiği', W / 2, 15);

  // Y Ekseni (Grid ve Etiketler)
  ctx.strokeStyle = '#e0e0e0'; ctx.lineWidth = 0.5; ctx.font = '9px Arial'; ctx.textAlign = 'right'; ctx.fillStyle = '#444';
  
  for(let i=0; i<=4; i++) {
      let val = yMin + (yRange * (i/4));
      let y = yPos(val);
      ctx.beginPath(); ctx.moveTo(padLeft, y); ctx.lineTo(W - padRight, y); ctx.stroke();
      ctx.fillText(val.toFixed(2), padLeft - 5, y + 3);
  }

  // X Ekseni
  ctx.textAlign = 'center';
  labels.forEach((label, i) => {
    const x = xPos(i);
    // Sadece her 2 etikette bir göster (sıkışıklığı önlemek için)
    if(i % 2 === 0 || i === labels.length -1) {
        ctx.fillText(label, x, H - 2);
    }
    // Küçük tick işaretleri
    ctx.beginPath(); ctx.moveTo(x, H - padBottom); ctx.lineTo(x, H - padBottom + 3); ctx.stroke();
  });

  // Limit Çizgileri Fonksiyonu
  function drawHLine(val, color, dashed) {
    ctx.strokeStyle = color; ctx.lineWidth = 1.5;
    if (dashed) ctx.setLineDash([5, 3]); else ctx.setLineDash([]);
    ctx.beginPath(); ctx.moveTo(padLeft, yPos(val)); ctx.lineTo(W - padRight, yPos(val)); ctx.stroke();
    ctx.setLineDash([]);
  }

  // Çizgileri Çiz
  if(olculen.length > 0) {
      drawHLine(ahl, '#a5a5a5', false);
      drawHLine(aul, '#ed7d31', false);
      drawHLine(uul, '#5b9bd5', false);
      drawHLine(uhl, '#ffc000', false);
      drawHLine(ort, '#70ad47', false);

      // Ölçülen Değerler Çizgisi
      ctx.strokeStyle = '#4472c4'; ctx.lineWidth = 2; ctx.setLineDash([]);
      ctx.beginPath();
      olculen.forEach((val, i) => {
        const x = xPos(i); const y = yPos(val);
        if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
      });
      ctx.stroke();

      // Noktalar
      olculen.forEach((val, i) => {
        const x = xPos(i); const y = yPos(val);
        ctx.beginPath(); ctx.arc(x, y, 3, 0, Math.PI * 2);
        ctx.fillStyle = '#4472c4'; ctx.fill();
        // Beyaz çerçeve ekle noktaya
        ctx.strokeStyle = '#fff'; ctx.lineWidth = 1; ctx.stroke();
      });
  }

  // Eksen Çerçevesi
  ctx.strokeStyle = '#333'; ctx.lineWidth = 1;
  ctx.beginPath();
  ctx.moveTo(padLeft, padTop); ctx.lineTo(padLeft, padTop + chartH); ctx.lineTo(W - padRight, padTop + chartH);
  ctx.stroke();
})();
</script>
</body>
</html>