<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $device->name }} - Kalibrasyon & Doğrulama</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .verification-card { max-width: 500px; margin: 2rem auto; border-top: 5px solid #198754; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card shadow-lg verification-card border-0 rounded-3 mt-5">
            <div class="card-body p-4 text-center">
                <div class="mb-3">
                    @if($device->status == 'Aktif' && (!\Carbon\Carbon::parse($device->next_calibration_date)->isPast() || !$device->next_calibration_date))
                        <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
                        <h4 class="fw-bold mt-3 text-success">DOĞRULANDI</h4>
                    @else
                        <i class="fas fa-exclamation-triangle text-danger" style="font-size: 5rem;"></i>
                        <h4 class="fw-bold mt-3 text-danger">DİKKAT</h4>
                    @endif
                </div>
                
                <h5 class="fw-bold text-dark mt-4">{{ $device->name }}</h5>
                <p class="text-muted mb-4">{{ $device->brand }} / {{ $device->model }}</p>

                <ul class="list-group list-group-flush text-start mb-4 shadow-sm border rounded">
                    <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                        <span class="text-muted small"><i class="fas fa-barcode me-2"></i>Envanter No:</span>
                        <span class="fw-bold text-primary">{{ $device->inventory_no }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                        <span class="text-muted small"><i class="fas fa-hashtag me-2"></i>Seri No:</span>
                        <span class="fw-bold">{{ $device->serial_no ?? '-' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                        <span class="text-muted small"><i class="fas fa-map-marker-alt me-2"></i>Lokasyon:</span>
                        <span class="fw-bold">{{ $device->location->label ?? $device->location->name ?? '-' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                        <span class="text-muted small"><i class="fas fa-calendar-check me-2"></i>Kalibrasyon Bitiş:</span>
                        @if($device->next_calibration_date)
                            @if(\Carbon\Carbon::parse($device->next_calibration_date)->isPast())
                                <span class="badge bg-danger fs-6 shadow-sm">Süresi Dolmuş ({{ \Carbon\Carbon::parse($device->next_calibration_date)->format('d.m.Y') }})</span>
                            @else
                                <span class="badge bg-success fs-6 shadow-sm">{{ \Carbon\Carbon::parse($device->next_calibration_date)->format('d.m.Y') }}</span>
                            @endif
                        @else
                            <span class="badge bg-secondary">Gerektirmez</span>
                        @endif
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                        <span class="text-muted small"><i class="fas fa-info-circle me-2"></i>Cihaz Durumu:</span>
                        <span class="fw-bold {{ $device->status == 'Aktif' ? 'text-success' : 'text-danger' }}">{{ $device->status }}</span>
                    </li>
                </ul>

                <div class="text-center mt-5">
                    <div class="small text-muted fw-bold">KYS &copy; {{ date('Y') }}</div>
                    <div class="x-small text-muted mt-1">Bu sayfa denetim ve doğrulama amacıyla otomatik oluşturulmuştur.</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>