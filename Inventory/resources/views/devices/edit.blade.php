@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">
    
    {{-- BAŞLIK --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-edit me-2 text-warning"></i>Cihaz Düzenle
            </h1>
            <p class="text-muted small mb-0">{{ $device->name }} ({{ $device->inventory_no }})</p>
        </div>
        <a href="{{ route('admin.devices.show', $device->id) }}" class="btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50 me-1"></i> Detaya Dön
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.devices.update', $device->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row">
            {{-- SOL KOLON --}}
            <div class="col-lg-8">
                {{-- KART 1: KİMLİK --}}
                <div class="card shadow mb-4">
                    <div class="card-header py-3 bg-light border-bottom-warning">
                        <h6 class="m-0 font-weight-bold text-primary">Cihaz Kimlik Bilgileri</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Cihaz Adı <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required value="{{ old('name', $device->name) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Marka</label>
                                <input type="text" name="brand" class="form-control" value="{{ old('brand', $device->brand) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Model</label>
                                <input type="text" name="model" class="form-control" value="{{ old('model', $device->model) }}">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Envanter / Demirbaş No</label>
                                <input type="text" name="inventory_no" class="form-control bg-light" required value="{{ old('inventory_no', $device->inventory_no) }}">
                                <div class="form-text small text-muted">Zorunlu olmadıkça değiştirmeyiniz.</div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Seri Numarası (S/N)</label>
                                <input type="text" name="serial_no" class="form-control" value="{{ old('serial_no', $device->serial_no) }}">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">Ölçüm Kapsamı / Kapasite</label>
                                <input type="text" name="measurement_scope" class="form-control" value="{{ old('measurement_scope', $device->measurement_scope) }}">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">Teknik Özellikler / Notlar</label>
                                <textarea name="technical_specs" class="form-control" rows="3">{{ old('technical_specs', $device->technical_specs) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KART 2: PERİYOT VE TARİH AYARLARI --}}
                <div class="card shadow mb-4">
                    <div class="card-header py-3 bg-light">
                        <h6 class="m-0 font-weight-bold text-secondary"><i class="fas fa-calendar-check me-1"></i> Periyot ve Tarih Yönetimi</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            {{-- BAKIM --}}
                            <div class="col-md-4 border-end">
                                <h6 class="small fw-bold text-uppercase text-primary mb-3">Bakım Bilgileri</h6>
                                <div class="mb-3">
                                    <label class="small fw-bold text-muted">Periyot (Gün)</label>
                                    <input type="number" name="maintenance_period_days" class="form-control form-control-sm" value="{{ old('maintenance_period_days', $device->maintenance_period_days) }}">
                                </div>
                                <div class="mb-0">
                                    <label class="small fw-bold text-muted">Son Bakım Tarihi</label>
                                    <input type="date" name="last_maintenance_date" class="form-control form-control-sm" value="{{ old('last_maintenance_date', $device->last_maintenance_date?->format('Y-m-d')) }}">
                                </div>
                            </div>

                            {{-- KALİBRASYON --}}
                            <div class="col-md-4 border-end">
                                <h6 class="small fw-bold text-uppercase text-warning mb-3">Kalibrasyon Bilgileri</h6>
                                <div class="mb-3">
                                    <label class="small fw-bold text-muted">Periyot (Gün)</label>
                                    <input type="number" name="calibration_period_days" class="form-control form-control-sm" value="{{ old('calibration_period_days', $device->calibration_period_days) }}">
                                </div>
                                <div class="mb-0">
                                    <label class="small fw-bold text-muted">Son Kalibrasyon Tarihi</label>
                                    <input type="date" name="last_calibration_date" class="form-control form-control-sm" value="{{ old('last_calibration_date', $device->last_calibration_date?->format('Y-m-d')) }}">
                                </div>
                            </div>

                            {{-- DOĞRULAMA --}}
                            <div class="col-md-4">
                                <h6 class="small fw-bold text-uppercase text-info mb-3">Doğrulama Bilgileri</h6>
                                <div class="mb-3">
                                    <label class="small fw-bold text-muted">Periyot (Gün)</label>
                                    <input type="number" name="verification_period_days" class="form-control form-control-sm" value="{{ old('verification_period_days', $device->verification_period_days) }}">
                                </div>
                                <div class="mb-0">
                                    <label class="small fw-bold text-muted">Son Doğrulama Tarihi</label>
                                    <input type="date" name="last_verification_date" class="form-control form-control-sm" value="{{ old('last_verification_date', $device->last_verification_date?->format('Y-m-d')) }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SAĞ KOLON --}}
            <div class="col-lg-4">
                {{-- KART 3: KONUM VE ÇOKLU SORUMLU --}}
                <div class="card shadow mb-4 border-left-warning">
                    <div class="card-header py-3 bg-light">
                        <h6 class="m-0 font-weight-bold text-secondary">Konum, Sorumlu ve Kayıt</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-primary">Bulunduğu Yer <span class="text-danger">*</span></label>
                            <select name="device_location_id" class="form-select select2" required>
                                <option value="">Seçiniz...</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}" {{ old('device_location_id', $device->device_location_id) == $loc->id ? 'selected' : '' }}>
                                        {{ $loc->label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- ÇOKLU SORUMLU PERSONEL --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-primary">Sorumlu Personeller</label>
                            <select name="responsible_ids[]" class="form-select select2" multiple data-placeholder="Personel(leri) Seçiniz...">
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" 
                                        {{ (collect(old('responsible_ids', $device->responsibles->pluck('id')))->contains($user->id)) ? 'selected' : '' }}>
                                        {{ $user->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-primary">Durum</label>
                            <select name="status" class="form-select">
                                @foreach(['Aktif', 'Bakımda', 'Arızalı', 'Kalibrasyonda', 'Pasif'] as $st)
                                    <option value="{{ $st }}" {{ old('status', $device->status) == $st ? 'selected' : '' }}>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- LABORATUVARA GİRİŞ TARİHİ --}}
<div class="mb-0 pt-3 border-top">
    <label class="form-label fw-bold small text-danger"><i class="fas fa-sign-in-alt me-1"></i>Laboratuvara Giriş Tarihi</label>
    <div class="input-group input-group-sm">
        <span class="input-group-text bg-danger-soft text-danger border-danger"><i class="fas fa-calendar-alt"></i></span>
        <input type="date" name="entry_date" class="form-control border-danger" 
               value="{{ old('entry_date', $device->entry_date ? $device->entry_date->format('Y-m-d') : '') }}">
    </div>
</div>
                    </div>
                </div>

                {{-- GÖRSEL GÜNCELLEME --}}
                <div class="card shadow mb-4">
                    <div class="card-header py-3 bg-light">
                        <h6 class="m-0 font-weight-bold text-secondary text-center small">Cihaz Görseli</h6>
                    </div>
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <img id="preview-image" src="{{ $device->image ? Storage::url($device->image) : 'https://via.placeholder.com/150?text=Gorsel+Yok' }}" class="img-fluid border rounded p-1 mb-2" style="max-height: 150px; object-fit: contain; width: 100%;">
                        </div>
                        <input type="file" name="image" id="image-input" class="form-control form-control-sm" accept="image/*">
                        <div class="form-text small">Değiştirmek isterseniz yeni dosya seçin.</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-warning w-100 py-3 fw-bold shadow-sm text-dark">
                    <i class="fas fa-save me-2"></i> DEĞİŞİKLİKLERİ KAYDET
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Select2 Başlatma
        $('.select2').select2({ 
            width: '100%',
            placeholder: "Seçiniz..."
        });

        // Görsel Önizleme
        $('#image-input').change(function(e) {
            if (e.target.files && e.target.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) { $('#preview-image').attr('src', e.target.result); }
                reader.readAsDataURL(e.target.files[0]);
            }
        });
    });
</script>
@endpush