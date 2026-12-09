@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-plus-circle me-2 text-primary"></i>Yeni Cihaz Ekle</h1>
        <a href="{{ route('admin.devices.index') }}" class="btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50 me-1"></i> Listeye Dön
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.devices.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="row">
            {{-- SOL KOLON --}}
            <div class="col-lg-8">
                {{-- KART 1: KİMLİK --}}
                <div class="card shadow mb-4">
                    <div class="card-header py-3 bg-light border-bottom-primary">
                        <h6 class="m-0 font-weight-bold text-primary">Cihaz Kimlik Bilgileri</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Cihaz Adı <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" placeholder="Örn: Hassas Terazi" required value="{{ old('name') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Marka</label>
                                <input type="text" name="brand" class="form-control" value="{{ old('brand') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Model</label>
                                <input type="text" name="model" class="form-control" value="{{ old('model') }}">
                            </div>
                            
                            {{-- ENVANTER NO ALANI --}}
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-bold mb-0">Envanter / Demirbaş No <span class="text-danger">*</span></label>
                                    <div class="form-check form-switch ms-3">
                                        <input class="form-check-input" type="checkbox" id="manualInventorySwitch" style="cursor: pointer;">
                                        <label class="form-check-label small text-primary fw-bold" for="manualInventorySwitch" style="cursor: pointer;">Manuel Düzenle</label>
                                    </div>
                                </div>
                                
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-primary"><i class="fas fa-barcode"></i></span>
                                    <input type="text" name="inventory_no" id="inventory_no" class="form-control bg-light fw-bold shadow-none" value="{{ $suggestedInventoryNo }}" readonly required>
                                </div>
                                <div id="inventoryHelpText" class="form-text text-success">
                                    <i class="fas fa-magic me-1"></i>Sistem tarafından otomatik sırayla atanmıştır.
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Seri Numarası (S/N)</label>
                                <input type="text" name="serial_no" class="form-control" value="{{ old('serial_no') }}">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">Ölçüm Kapsamı / Kapasite</label>
                                <input type="text" name="measurement_scope" class="form-control" placeholder="Örn: 0-200g, pH 0-14..." value="{{ old('measurement_scope') }}">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">Teknik Özellikler / Notlar</label>
                                <textarea name="technical_specs" class="form-control" rows="2">{{ old('technical_specs') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KART 2: BAKIM, KALİBRASYON, DOĞRULAMA --}}
                <div class="card shadow mb-4">
                    <div class="card-header py-3 bg-light border-bottom-warning">
                        <h6 class="m-0 font-weight-bold text-warning"><i class="fas fa-history me-1"></i> Periyodik İşlemler</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4 border-end">
                                <h6 class="text-uppercase text-muted small fw-bold mb-3 text-center">Bakım</h6>
                                <div class="mb-2">
                                    <label class="small text-muted">Periyot (Gün)</label>
                                    <input type="number" name="maintenance_period_days" class="form-control form-control-sm" placeholder="180">
                                </div>
                                <div class="mb-2">
                                    <label class="small text-muted">Son Tarih</label>
                                    <input type="date" name="last_maintenance_date" class="form-control form-control-sm">
                                </div>
                            </div>

                            <div class="col-md-4 border-end">
                                <h6 class="text-uppercase text-muted small fw-bold mb-3 text-center">Kalibrasyon</h6>
                                <div class="mb-2">
                                    <label class="small text-muted">Periyot (Gün)</label>
                                    <input type="number" name="calibration_period_days" class="form-control form-control-sm" placeholder="365">
                                </div>
                                <div class="mb-2">
                                    <label class="small text-muted">Son Tarih</label>
                                    <input type="date" name="last_calibration_date" class="form-control form-control-sm">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <h6 class="text-uppercase text-muted small fw-bold mb-3 text-center">Doğrulama</h6>
                                <div class="mb-2">
                                    <label class="small text-muted">Periyot (Gün)</label>
                                    <input type="number" name="verification_period_days" class="form-control form-control-sm" placeholder="90">
                                </div>
                                <div class="mb-2">
                                    <label class="small text-muted">Son Tarih</label>
                                    <input type="date" name="last_verification_date" class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SAĞ KOLON --}}
            <div class="col-lg-4">
                {{-- KART 3: LOKASYON, SORUMLU VE GİRİŞ TARİHİ --}}
                <div class="card shadow mb-4 border-left-info">
                    <div class="card-header py-3 bg-light text-secondary">
                        <h6 class="m-0 font-weight-bold">Konum, Sorumlu ve Kayıt</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-primary">Bulunduğu Yer <span class="text-danger">*</span></label>
                            <select name="device_location_id" class="form-select select2" required>
                                <option value="">Seçiniz...</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}" {{ old('device_location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- ÇOKLU SORUMLU PERSONEL SEÇİMİ --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-primary">Sorumlu Personeller (Ortak Kullanım)</label>
                            <select name="responsible_ids[]" class="form-select select2" multiple data-placeholder="Personel(leri) Seçiniz...">
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" {{ (is_array(old('responsible_ids')) && in_array($user->id, old('responsible_ids'))) ? 'selected' : '' }}>{{ $user->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text small">Ortak cihazlar için birden fazla seçim yapabilirsiniz.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-primary">Durum</label>
                            <select name="status" class="form-select bg-light">
                                <option value="Aktif" selected>Aktif</option>
                                <option value="Bakımda">Bakımda</option>
                                <option value="Arızalı">Arızalı</option>
                                <option value="Pasif">Pasif</option>
                            </select>
                        </div>

                        {{-- LABORATUVARA GİRİŞ TARİHİ (SAĞ ALT LOG GÖRÜNÜMÜ) --}}
                        <div class="mb-0 pt-3 border-top">
                            <label class="form-label fw-bold small text-danger"><i class="fas fa-sign-in-alt me-1"></i>Laboratuvara Giriş Tarihi</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-danger-soft text-danger border-danger"><i class="fas fa-calendar-alt"></i></span>
                                <input type="date" name="entry_date" class="form-control border-danger" value="{{ old('entry_date', date('Y-m-d')) }}">
                            </div>
                            <div class="form-text text-muted small" style="font-size: 0.7rem;">
                                <i class="fas fa-info-circle me-1"></i>Bu tarih cihazın envanter kayıt tarihidir.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- GÖRSEL KARTI --}}
                <div class="card shadow mb-4">
                    <div class="card-body text-center">
                        <img id="preview-image" src="https://via.placeholder.com/150?text=Cihaz+Gorseli" class="img-fluid border rounded p-1 mb-2" style="max-height: 150px; width: 100%; object-fit: contain;">
                        <input type="file" name="image" id="image-input" class="form-control form-control-sm" accept="image/*">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                    <i class="fas fa-save me-2"></i> KAYDET
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // 1. Select2 Başlatma
        $('.select2').select2({ width: '100%' });

        // 2. Görsel Önizleme
        $('#image-input').change(function(e) {
            if (e.target.files && e.target.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) { $('#preview-image').attr('src', e.target.result); }
                reader.readAsDataURL(e.target.files[0]);
            }
        });

        // 3. Manuel Envanter No Switch
        $('#manualInventorySwitch').on('change', function() {
            var isManual = $(this).is(':checked');
            var input = $('#inventory_no');
            var helpText = $('#inventoryHelpText');

            if (isManual) {
                input.removeAttr('readonly').removeClass('bg-light').addClass('border-primary border-2 shadow-sm').focus();
                helpText.html('<i class="fas fa-keyboard me-1 text-warning"></i>Manuel giriş modu aktif.').removeClass('text-success').addClass('text-warning');
            } else {
                input.attr('readonly', true).addClass('bg-light').removeClass('border-primary border-2 shadow-sm').val("{{ $suggestedInventoryNo }}");
                helpText.html('<i class="fas fa-magic me-1"></i>Sistem tarafından otomatik sırayla atanmıştır.').removeClass('text-warning').addClass('text-success');
            }
        });
    });
</script>
@endpush