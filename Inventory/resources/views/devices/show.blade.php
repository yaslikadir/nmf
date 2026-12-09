@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">

    {{-- ÜST BAŞLIK VE BUTONLAR --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-0 text-gray-800">{{ $device->name }}</h1>
            <p class="text-muted small mb-0">Envanter No: <span class="fw-bold text-dark">{{ $device->inventory_no }}</span></p>
        </div>
        <div>
            <a href="{{ route('admin.devices.index') }}" class="btn btn-secondary shadow-sm me-1">
                <i class="fas fa-arrow-left fa-sm text-white-50 me-1"></i> Listeye Dön
            </a>
            <a href="{{ route('admin.devices.edit', $device->id) }}" class="btn btn-warning shadow-sm me-1">
                <i class="fas fa-edit fa-sm text-white-50 me-1"></i> Düzenle
            </a>
            <a href="#" class="btn btn-dark shadow-sm" onclick="printLabel()">
                <i class="fas fa-qrcode fa-sm text-white-50 me-1"></i> Etiket Yazdır
            </a>
            <a href="{{ route('admin.devices.qc_report', $device->id) }}" target="_blank" class="btn btn-info shadow-sm me-1">
    <i class="fas fa-chart-line fa-sm text-white-50 me-1"></i> KK Raporu
</a>
        </div>
    </div>

    {{-- BAŞARI MESAJI --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- KALİTE BİLGİ BANDI --}}
    <div class="alert alert-success border-left-success shadow-sm rounded-0 mb-4" role="alert">
        <div class="d-flex align-items-center">
            <div class="me-3"><i class="fas fa-certificate fa-2x text-success"></i></div>
            <div>
                <h6 class="alert-heading fw-bold mb-1">ISO 17025 ve GLP Uyumluluğu</h6>
                <p class="mb-0 small text-muted">Süreçler dijital ortamda izlenmektedir.</p>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- SOL KOLON: CİHAZ ÖZETİ --}}
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4 text-center p-4">
                @if($device->image)
                    <img src="{{ Storage::url($device->image) }}" class="img-fluid rounded shadow-sm mb-3" style="max-height: 200px; object-fit: cover;">
                @else
                    <div class="bg-light rounded d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 150px; height: 150px;">
                        <i class="fas fa-microscope fa-4x text-gray-300"></i>
                    </div>
                @endif
                <h5 class="fw-bold text-dark">{{ $device->brand }}</h5>
                <div class="text-muted mb-3">{{ $device->model }}</div>
                
                @php
                    $badgeClass = match($device->status) {
                        'Aktif' => 'success',
                        'Bakımda' => 'warning',
                        'Arızalı' => 'danger',
                        'Kalibrasyonda' => 'info',
                        'Pasif' => 'secondary',
                        default => 'light'
                    };
                @endphp
                <span class="badge bg-{{ $badgeClass }} fs-6 px-3 py-2 rounded-pill">{{ $device->status }}</span>
            </div>

            {{-- CİHAZ KÜNYESİ --}}
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Cihaz Künyesi</h6></div>
                <div class="card-body p-0">
                    <table class="table table-borderless table-sm mb-0 table-striped">
                        <tbody>
                            <tr><td class="ps-3 py-2 text-muted small fw-bold">Seri No:</td><td class="pe-3 py-2 text-end">{{ $device->serial_no ?? '-' }}</td></tr>
                            <tr><td class="ps-3 py-2 text-muted small fw-bold">Lokasyon:</td><td class="pe-3 py-2 text-end">{{ $device->location->label ?? $device->location->name ?? '-' }}</td></tr>
                            <tr><td class="ps-3 py-2 text-muted small fw-bold">Sorumlu:</td><td class="pe-3 py-2 text-end">
                                @forelse($device->responsibles as $resp) <span class="badge bg-light text-dark border">{{ $resp->name }}</span> @empty <span class="text-muted small">Atanmamış</span> @endforelse
                            </td></tr>
                            <tr><td class="ps-3 py-2 text-muted small fw-bold">Giriş Tarihi:</td><td class="pe-3 py-2 text-end">{{ $device->entry_date ? $device->entry_date->format('d.m.Y') : '-' }}</td></tr>
                            <tr class="table-danger"><td class="ps-3 py-2 text-danger small fw-bold">Sıradaki Doğrulama:</td><td class="pe-3 py-2 text-end text-danger fw-bold">{{ $device->next_verification_date ? $device->next_verification_date->format('d.m.Y') : '-' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            {{-- KRİTİK TARİHLER --}}
            <div class="card shadow mb-4">
                <div class="card-footer bg-light small">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-muted">Gelecek Bakım:</span>
                        <span class="fw-bold text-dark">{{ $device->next_maintenance_date ? $device->next_maintenance_date->format('d.m.Y') : '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-muted">Kalibrasyon Bitiş:</span>
                        <span class="fw-bold text-dark">{{ $device->next_calibration_date ? $device->next_calibration_date->format('d.m.Y') : '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- SAĞ KOLON --}}
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header border-bottom-0">
                    <ul class="nav nav-tabs card-header-tabs" id="deviceTabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active fw-bold text-dark" data-bs-toggle="tab" href="#maintenance"><i class="fas fa-tools me-1 text-warning"></i> Bakım & Doğrulama</a></li>
                        <li class="nav-item"><a class="nav-link fw-bold text-dark" data-bs-toggle="tab" href="#calibration"><i class="fas fa-balance-scale me-1 text-danger"></i> Kalibrasyon</a></li>
                        <li class="nav-item"><a class="nav-link fw-bold text-dark" data-bs-toggle="tab" href="#specs"><i class="fas fa-info-circle me-1 text-info"></i> Teknik Detaylar</a></li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        
                        {{-- TAB 1: BAKIM LİSTESİ --}}
                        <div class="tab-pane fade show active" id="maintenance">
                            <div class="d-flex justify-content-between mb-3">
                                <h6 class="text-primary fw-bold">İşlem Kayıtları</h6>
                                <button class="btn btn-sm btn-primary" onclick="openMaintenanceModal()"><i class="fas fa-plus me-1"></i> Yeni İşlem</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tarih</th>
                                            <th>Tip</th>
                                            <th>Değer</th> {{-- YENİ SÜTUN --}}
                                            <th>Açıklama</th>
                                            <th>Sonuç</th>
                                            <th class="text-center" width="100">İşlemler</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($device->maintenances as $maint)
                                        <tr>
                                            <td class="small fw-bold">{{ $maint->maintenance_date->format('d.m.Y') }}</td>
                                            <td><span class="badge bg-secondary">{{ $maint->type }}</span></td>
                                            
                                            {{-- DEĞER GÖSTERİMİ --}}
                                            <td class="text-center fw-bold text-info small">
                                                {{ $maint->value ?? '-' }}
                                            </td>

                                            <td class="small">{{ Str::limit($maint->description, 30) }}</td>
                                            <td><span class="badge bg-{{ $maint->result == 'Başarılı' ? 'success' : 'danger' }}">{{ $maint->result }}</span></td>
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm">
                                                    @if($maint->document)
                                                        <a href="{{ Storage::url($maint->document) }}" target="_blank" class="btn btn-outline-info"><i class="fas fa-file-alt"></i></a>
                                                    @endif
                                                    <button class="btn btn-outline-warning" onclick='editMaintenance(@json($maint))'><i class="fas fa-pencil-alt"></i></button>
                                                    <form action="{{ route('admin.devices.delete_maintenance', $maint->id) }}" method="POST" onsubmit="return confirm('Silmek istediğinize emin misiniz?')" class="d-inline">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- TAB 2: KALİBRASYON LİSTESİ --}}
                        <div class="tab-pane fade" id="calibration">
                            <div class="d-flex justify-content-between mb-3">
                                <h6 class="text-danger fw-bold">Sertifikalar</h6>
                                <button class="btn btn-sm btn-danger" onclick="openCalibrationModal()"><i class="fas fa-plus me-1"></i> Yeni Sertifika</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tarih</th>
                                            <th>Geçerlilik</th>
                                            <th>Sonuç</th>
                                            <th class="text-center" width="100">İşlemler</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($device->calibrations as $calib)
                                        <tr>
                                            <td class="small fw-bold">{{ $calib->calibration_date->format('d.m.Y') }}</td>
                                            <td class="text-danger fw-bold">{{ $calib->valid_until->format('d.m.Y') }}</td>
                                            <td><span class="badge bg-success">{{ $calib->result }}</span></td>
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm">
                                                    @if($calib->document)
                                                        <a href="{{ Storage::url($calib->document) }}" target="_blank" class="btn btn-outline-danger"><i class="fas fa-file-pdf"></i></a>
                                                    @endif
                                                    <button class="btn btn-outline-warning" onclick='editCalibration(@json($calib))'><i class="fas fa-pencil-alt"></i></button>
                                                    <form action="{{ route('admin.devices.delete_calibration', $calib->id) }}" method="POST" onsubmit="return confirm('Silinsin mi?')" class="d-inline">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- TAB 3: TEKNİK DETAYLAR --}}
                        <div class="tab-pane fade" id="specs">
                            <div class="bg-light p-3 rounded border">
                                <p><strong>Kapasite:</strong> {{ $device->measurement_scope ?? 'Belirtilmemiş' }}</p>
                                <p><strong>Notlar:</strong> {{ $device->technical_specs ?? 'Yok' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL: BAKIM EKLEME/DÜZENLEME (DEĞER ALANI EKLENDİ) --}}
<div class="modal fade" id="maintenanceModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="maintenanceForm" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="maintenanceMethod" value="POST">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="maintenanceModalTitle">Yeni İşlem Kaydı</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">İşlem Tarihi</label>
                        <input type="date" name="maintenance_date" id="m_date" class="form-control" required>
                    </div>
                    
                    {{-- İŞLEM TİPİ (ONCHANGE EKLENDİ) --}}
                    <div class="mb-3">
                        <label class="form-label">İşlem Tipi</label>
                        <select name="type" id="m_type" class="form-select" onchange="toggleValueField()">
                            <option value="Periyodik Bakım">Periyodik Bakım</option>
                            <option value="Doğrulama">Doğrulama (Ara Kontrol)</option>
                            <option value="Arıza Onarım">Arıza Onarım</option>
                            <option value="Temizlik">Temizlik</option>
                        </select>
                    </div>

                    {{-- GİZLİ DEĞER ALANI --}}
                    <div class="mb-3" id="valueFieldWrapper" style="display: none;">
                        <label class="form-label fw-bold text-info">Okunan Değer</label>
                        <input type="text" name="value" id="m_value" class="form-control border-info" placeholder="Örn: 100.05 g">
                        <div class="form-text small text-muted">Doğrulama sonucunu buraya giriniz.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="description" id="m_desc" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Sonuç</label>
                            <select name="result" id="m_result" class="form-select">
                                <option value="Başarılı">Başarılı</option>
                                <option value="Sorunlu">Sorunlu</option>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Maliyet</label>
                            <input type="number" name="cost" id="m_cost" class="form-control" step="0.01">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Belge</label>
                        <input type="file" name="document" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary">Kaydet</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: KALİBRASYON (AYNI KALIYOR) --}}
<div class="modal fade" id="calibrationModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="calibrationForm" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="calibrationMethod" value="POST">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="calibrationModalTitle">Yeni Sertifika</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Tarih</label>
                            <input type="date" name="calibration_date" id="c_date" class="form-control" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Geçerlilik</label>
                            <input type="date" name="valid_until" id="c_valid" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kurum</label>
                        <input type="text" name="lab_name" id="c_lab" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sonuç</label>
                        <select name="result" id="c_result" class="form-select">
                            <option value="Geçti">Geçti</option>
                            <option value="Kaldı">Kaldı</option>
                            <option value="Şartlı">Şartlı</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sertifika (PDF)</label>
                        <input type="file" name="document" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-danger">Kaydet</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- JAVASCRIPT KODLARI (REVİZE EDİLDİ) --}}
<script>
// Değer Alanını Aç/Kapa
function toggleValueField() {
    var type = document.getElementById('m_type').value;
    var wrapper = document.getElementById('valueFieldWrapper');
    if (type === 'Doğrulama') {
        wrapper.style.display = 'block';
    } else {
        wrapper.style.display = 'none';
        document.getElementById('m_value').value = ''; 
    }
}

function openMaintenanceModal() {
    document.getElementById('maintenanceForm').reset();
    document.getElementById('maintenanceForm').action = "{{ route('admin.devices.add_maintenance', $device->id) }}";
    document.getElementById('maintenanceMethod').value = "POST";
    document.getElementById('maintenanceModalTitle').innerText = "Yeni İşlem Kaydı";
    
    // Açılışta alanı kontrol et
    toggleValueField();
    
    new bootstrap.Modal(document.getElementById('maintenanceModal')).show();
}

function editMaintenance(data) {
    document.getElementById('maintenanceForm').action = "/admin/devices/maintenance/" + data.id;
    document.getElementById('maintenanceMethod').value = "PUT";
    document.getElementById('maintenanceModalTitle').innerText = "İşlem Düzenle";
    
    document.getElementById('m_date').value = data.maintenance_date.split('T')[0];
    document.getElementById('m_type').value = data.type;
    document.getElementById('m_desc').value = data.description;
    document.getElementById('m_result').value = data.result;
    document.getElementById('m_cost').value = data.cost;
    
    // Değeri doldur
    document.getElementById('m_value').value = data.value;
    
    // Görünürlüğü ayarla
    toggleValueField();
    
    new bootstrap.Modal(document.getElementById('maintenanceModal')).show();
}

// Kalibrasyon JS (Değişmedi)
function openCalibrationModal() {
    document.getElementById('calibrationForm').reset();
    document.getElementById('calibrationForm').action = "{{ route('admin.devices.add_calibration', $device->id) }}";
    document.getElementById('calibrationMethod').value = "POST";
    document.getElementById('calibrationModalTitle').innerText = "Yeni Sertifika";
    new bootstrap.Modal(document.getElementById('calibrationModal')).show();
}

function editCalibration(data) {
    document.getElementById('calibrationForm').action = "/admin/devices/calibration/" + data.id;
    document.getElementById('calibrationMethod').value = "PUT";
    document.getElementById('calibrationModalTitle').innerText = "Sertifika Düzenle";
    document.getElementById('c_date').value = data.calibration_date.split('T')[0];
    document.getElementById('c_valid').value = data.valid_until.split('T')[0];
    document.getElementById('c_lab').value = data.lab_name;
    document.getElementById('c_result').value = data.result;
    new bootstrap.Modal(document.getElementById('calibrationModal')).show();
}

function printLabel() {
    var content = document.getElementById('printableLabel').innerHTML;
    var w = window.open('', '', 'height=400,width=600');
    w.document.write('<html><head><title>Etiket</title><style>body{margin:0; padding:10px; font-family:Arial;}</style></head><body>' + content + '<script>window.onload=function(){window.print();window.close();}<\/script></body></html>');
    w.document.close();
}
</script>

{{-- GİZLİ ETİKET ŞABLONU --}}
<div id="printableLabel" style="display:none;">
    <div style="width:300px;height:180px;border:2px solid #000;padding:10px;font-family:Arial;display:flex;">
        <div style="width:100px;border-right:1px dashed #000;display:flex;flex-direction:column;align-items:center;justify-content:center;">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=90x90&data={{ route('public.device.show', $device->inventory_no) }}" style="width:90px;">
            <span style="font-size:8px;text-align:center;">TARA</span>
        </div>
        <div style="width:170px;padding-left:10px;display:flex;flex-direction:column;justify-content:center;">
            <h3 style="margin:0 0 5px;font-size:14px;font-weight:bold;">{{ Str::limit($device->name, 18) }}</h3>
            <div style="font-size:10px;"><strong>ENV:</strong> {{ $device->inventory_no }}</div>
            <div style="font-size:10px;"><strong>MARKA:</strong> {{ $device->brand }}</div>
            <div style="font-size:10px;"><strong>SERİ:</strong> {{ $device->serial_no }}</div>
            <div style="border-top:1px solid #000;margin-top:5px;padding-top:3px;">
                <div style="font-size:9px;"><strong>KALİB. GEÇERLİLİK:</strong></div>
                <div style="font-size:12px;font-weight:bold;">{{ $device->next_calibration_date ? $device->next_calibration_date->format('d.m.Y') : '-' }}</div>
            </div>
        </div>
    </div>
</div>
@endsection