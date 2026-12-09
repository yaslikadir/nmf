@extends('layouts.admin')

@push('css')
{{-- Select2 & DataTables CSS --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<style>
    .select2-container .select2-selection--single, .select2-container .select2-selection--multiple { min-height: 38px !important; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px !important; }
    
    /* ANA SEKME STİLLERİ */
    .main-nav-tabs { border-bottom: 2px solid #dee2e6; margin-bottom: 20px; }
    .main-nav-tabs .nav-link { border: none; color: #6c757d; font-weight: 600; padding: 12px 25px; border-bottom: 3px solid transparent; font-size: 1.05rem; transition: all 0.2s; }
    .main-nav-tabs .nav-link.active { color: #0d6efd; border-bottom: 3px solid #0d6efd; background: transparent; }
    .main-nav-tabs .nav-link:hover:not(.active) { color: #0d6efd; border-bottom: 3px solid #e9ecef; }
    
    .select2-container--bootstrap-5 .select2-results > .select2-results__options {
        max-height: 400px !important;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-3">
    <h5 class="mb-3 text-primary fw-bold"><i class="fas fa-vial me-2"></i>NUMUNE BARKOD VE TESLİM İŞLEMLERİ</h5>

    {{-- ANA SEKMELER (TABS) --}}
    <ul class="nav nav-tabs main-nav-tabs" id="mainTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="barcode-tab" data-bs-toggle="tab" data-bs-target="#barcodePane" type="button" role="tab">
                <i class="fas fa-qrcode me-2"></i> 1. Barkod Oluşturma
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="delivery-tab" data-bs-toggle="tab" data-bs-target="#deliveryPane" type="button" role="tab">
                <i class="fas fa-file-signature me-2"></i> 2. Yeni Teslim Tutanağı
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#historyPane" type="button" role="tab">
                <i class="fas fa-history me-2"></i> 3. Geçmiş Tutanaklar & Planlar
            </button>
        </li>
    </ul>

    <div class="tab-content" id="mainTabsContent">
        
        {{-- ========================================================================= --}}
        {{-- TAB 1: BARKOD OLUŞTURMA SAYFASI                                          --}}
        {{-- ========================================================================= --}}
        <div class="tab-pane fade show active" id="barcodePane" role="tabpanel">
            
            {{-- TEKLİF SEÇİMİ --}}
            <div class="card mb-3 shadow-sm border-top-primary">
                <div class="card-body py-4">
                    <div class="row align-items-center justify-content-center">
                        <label class="col-md-2 fw-bold text-end">Teklif Seç:</label>
                        <div class="col-md-8">
                            <div class="d-flex align-items-center gap-3">
                                <div class="form-check form-switch p-0" title="Tüm teklifleri listele" style="min-width: 50px;">
                                    <input class="form-check-input ms-0" type="checkbox" id="allowAllOffers" style="transform: scale(1.3); cursor: pointer;">
                                </div>
                                
                                <select id="offer_select" class="form-select select2-offer flex-grow-1">
                                    <option value="">-- Teklif Seçiniz --</option>
                                    @foreach($offers as $offer)
                                        <option value="{{ $offer->id }}" data-has-samples="{{ $offer->has_samples ? '1' : '0' }}">
                                            {{ $offer->offer_no }} - {{ $offer->customer->name ?? '' }} {{ $offer->has_samples ? '(Barkodlu)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <small class="text-muted ms-1 d-block mt-2">
                                <i class="fas fa-info-circle me-1"></i> "Tüm teklifleri listele" ile barkodu olan tekliflere ilave parametre ekleyebilirsiniz.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- SOL: PARAMETRELER --}}
                <div class="col-md-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-light fw-bold d-flex flex-column gap-2">
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-list me-1"></i> Analiz Parametreleri</span>
                                
                                <div class="d-flex gap-2">
                                    <input type="datetime-local" id="customDateInput" class="form-control form-control-sm border-success text-success fw-bold" title="Opsiyonel: Geriye dönük barkod oluşturmak için tarih/saat seçiniz. Boş bırakılırsa şu anın tarihi alınır." style="width: 190px;">
                                    <button class="btn btn-sm btn-success shadow-sm text-nowrap" id="btnCreateBarcode">
                                        <i class="fas fa-qrcode me-1"></i> Seçilenlerden Barkod Oluştur
                                    </button>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center bg-white p-2 border rounded shadow-sm mt-1 gap-2">
                                <div class="flex-grow-1 d-flex gap-1">
                                    <select id="extra_parameter_select" class="form-select form-select-sm select2-parameters"></select>
                                    <button class="btn btn-sm btn-primary text-nowrap" id="btnAddExtraParam" type="button">
                                        <i class="fas fa-plus"></i> Ekle
                                    </button>
                                </div>

                                <div class="input-group input-group-sm" style="width: 150px;" title="Kaçıncı numune alımına gidiliyor?">
                                    <span class="input-group-text bg-light fw-bold text-success" style="font-size:0.75rem;">Alım Turu</span>
                                    <input type="number" id="samplingRoundInput" class="form-control text-center fw-bold text-success" value="1" min="1">
                                </div>

                                <div class="input-group input-group-sm" style="width: 150px;" title="Seçilen her parametre için kaç adet şişe (kopya barkod) oluşturulacağını belirler.">
                                    <span class="input-group-text bg-light fw-bold" style="font-size:0.75rem;">Şişe/Adet</span>
                                    <input type="number" id="copyCountInput" class="form-control text-center fw-bold text-primary" value="1" min="1">
                                </div>
                            </div>

                        </div>
                        <div class="card-body p-0 table-responsive" style="max-height: 600px;">
                            <table class="table table-hover mb-0 align-middle" id="itemsTable">
                                <thead class="bg-light sticky-top">
                                    <tr>
                                        <th width="40" class="text-center"><input type="checkbox" id="checkAllItems" class="form-check-input" style="cursor: pointer;"></th>
                                        <th>Parametre Adı</th>
                                        <th width="80" class="text-center">Adet</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="3" class="text-center py-5 text-muted">Verileri görüntülemek için yukarıdan teklif seçiniz veya ilave parametre ekleyiniz.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- SAĞ: YENİ OLUŞTURULAN NUMUNELER --}}
                <div class="col-md-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-light fw-bold d-flex justify-content-between align-items-center" style="height: 104px;">
                            <span class="text-success"><i class="fas fa-barcode me-1"></i> Oluşturulan Numuneler</span>
                            
                            <div class="d-flex flex-column align-items-end gap-2">
                                <div class="d-flex bg-white p-1 border rounded shadow-sm">
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="radio" name="printer_type" id="printerV1" value="v1" checked style="cursor:pointer;">
                                        <label class="form-check-label small fw-bold" for="printerV1" style="cursor:pointer;">Standart</label>
                                    </div>
                                    <div class="form-check form-check-inline mb-0 me-0">
                                        <input class="form-check-input" type="radio" name="printer_type" id="printerV2" value="v2" style="cursor:pointer;">
                                        <label class="form-check-label small fw-bold text-primary" for="printerV2" style="cursor:pointer;">GoDEX 4'lü</label>
                                    </div>
                                </div>
                                <button class="btn btn-sm btn-dark shadow-sm w-100" id="btnPrintSelected">
                                    <i class="fas fa-print me-1"></i> Seçilileri Yazdır
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0 table-responsive" style="max-height: 600px;">
                            <table class="table table-hover mb-0 align-middle" id="samplesTable">
                                <thead class="bg-light sticky-top">
                                    <tr>
                                        <th width="40" class="text-center">
                                            <input type="checkbox" id="checkAllSamples" class="form-check-input" style="cursor: pointer;">
                                        </th>
                                        <th>Barkod</th>
                                        <th>İçerik</th>
                                        <th class="text-center">İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="4" class="text-center py-5 text-muted">Henüz kayıt yok.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ========================================================================= --}}
            {{-- ALT BÖLÜM: YENİ NESİL TEKLİF BAZLI TAB SİSTEMİ (DATATABLES ENTEGRELİ)     --}}
            {{-- ========================================================================= --}}
            <div class="row mt-5">
                <div class="col-12">
                    <div class="card shadow-sm border-top-warning">
                        <div class="card-header bg-light fw-bold py-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-warning-emphasis fs-5">
                                    <i class="fas fa-folder-open me-1"></i> Barkodu Basılmış Teklifler Arşivi
                                </span>
                            </div>
                            
                            {{-- 5'Lİ YENİ SEKMELER --}}
                            <ul class="nav nav-tabs" role="tablist" id="offerArchiveTabs">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-bold text-dark" id="tab-all-offers-btn" data-bs-toggle="tab" data-bs-target="#tab-all-offers" type="button" role="tab">
                                        <i class="fas fa-layer-group me-1"></i> Tümü
                                        <span class="badge bg-secondary ms-2">{{ isset($allSampledOffers) ? $allSampledOffers->count() : 0 }}</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-bold text-warning-emphasis" id="tab-pending-offers-btn" data-bs-toggle="tab" data-bs-target="#tab-pending-offers" type="button" role="tab">
                                        <i class="fas fa-clock me-1"></i> Beklemede
                                        <span class="badge bg-warning text-dark ms-2">{{ isset($pendingOffers) ? $pendingOffers->count() : 0 }}</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-bold text-success" id="tab-accepted-offers-btn" data-bs-toggle="tab" data-bs-target="#tab-accepted-offers" type="button" role="tab">
                                        <i class="fas fa-check-circle me-1"></i> Kabul Edildi
                                        <span class="badge bg-success ms-2">{{ isset($acceptedOffers) ? $acceptedOffers->count() : 0 }}</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-bold text-primary" id="tab-lab-accepted-offers-btn" data-bs-toggle="tab" data-bs-target="#tab-lab-accepted-offers" type="button" role="tab">
                                        <i class="fas fa-flask me-1"></i> Analize Kabul (Lab)
                                        <span class="badge bg-primary ms-2">{{ isset($labAcceptedOffers) ? $labAcceptedOffers->count() : 0 }}</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-bold text-info" id="tab-completed-offers-btn" data-bs-toggle="tab" data-bs-target="#tab-completed-offers" type="button" role="tab">
                                        <i class="fas fa-microscope me-1"></i> Analizi Biten
                                        <span class="badge bg-info ms-2">{{ isset($completedOffers) ? $completedOffers->count() : 0 }}</span>
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="tab-content card-body p-0">
                            @php
                                $tabDefinitions = [
                                    ['id' => 'tab-all-offers', 'data' => $allSampledOffers ?? collect(), 'active' => 'show active'],
                                    ['id' => 'tab-pending-offers', 'data' => $pendingOffers ?? collect(), 'active' => ''],
                                    ['id' => 'tab-accepted-offers', 'data' => $acceptedOffers ?? collect(), 'active' => ''],
                                    ['id' => 'tab-lab-accepted-offers', 'data' => $labAcceptedOffers ?? collect(), 'active' => ''],
                                    ['id' => 'tab-completed-offers', 'data' => $completedOffers ?? collect(), 'active' => '']
                                ];
                            @endphp

                            @foreach($tabDefinitions as $tab)
                            <div class="tab-pane fade {{ $tab['active'] }}" id="{{ $tab['id'] }}" role="tabpanel">
                                <div class="table-responsive p-3">
                                    <table class="table table-hover table-striped mb-0 align-middle offer-dt-table" id="table-{{ $tab['id'] }}" width="100%">
                                        <thead class="bg-white shadow-sm">
                                            <tr>
                                                <th>Teklif No</th>
                                                <th>Müşteri Bilgisi</th>
                                                <th class="text-center">Toplam</th>
                                                <th class="text-center">Bekleyen</th>
                                                <th class="text-center">Kabul Edilen</th>
                                                <th class="text-center">Lab Teslim</th>
                                                <th class="text-center">Analizi Biten</th>
                                                <th class="text-center" width="150">İşlem</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($tab['data'] as $offer)
                                                @php
                                                    $totalCnt = $offer->samples->count();
                                                    $pendingCnt = $offer->samples->where('status', 'Pending')->count();
                                                    $acceptedCnt = $offer->samples->where('status', 'Kabul Edildi')->count();
                                                    $labCnt = $offer->samples->whereNotNull('lab_accepted_at')->count();
                                                    $compCnt = $offer->samples->where('status', 'Tamamlandı')->count();
                                                @endphp
                                                <tr>
                                                    <td class="fw-bold text-primary fs-6">{{ $offer->offer_no }}</td>
                                                    <td class="small fw-bold">{{ $offer->customer->name ?? $offer->customer->company_name ?? '-' }}</td>
                                                    <td class="text-center"><span class="badge bg-secondary rounded-pill px-3 py-2 fs-6">{{ $totalCnt }}</span></td>
                                                    <td class="text-center"><span class="badge bg-warning text-dark">{{ $pendingCnt }}</span></td>
                                                    <td class="text-center"><span class="badge bg-success">{{ $acceptedCnt }}</span></td>
                                                    <td class="text-center"><span class="badge bg-primary">{{ $labCnt }}</span></td>
                                                    <td class="text-center"><span class="badge bg-info text-dark">{{ $compCnt }}</span></td>
                                                    <td class="text-center">
                                                        <div class="btn-group w-100 shadow-sm">
                                                            <button onclick="openOfferModal({{ $offer->id }}, '{{ $offer->offer_no }}')" class="btn btn-sm btn-dark fw-bold" title="Barkodları Gör">
                                                                <i class="fas fa-list"></i>
                                                            </button>
                                                            @if($tab['id'] == 'tab-lab-accepted-offers')
                                                            <a href="{{ route('admin.sample-management.print-delivery', $offer->offer_no) }}" target="_blank" class="btn btn-sm btn-primary fw-bold" title="Laboratuvar Kabul Tutanağını Yazdır">
                                                                <i class="fas fa-print"></i> Form
                                                            </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div> {{-- TAB 1 SONU --}}

        {{-- ========================================================================= --}}
        {{-- TAB 2: YENİ TESLİM TUTANAĞI VE ÖLÇÜM PLANI                                --}}
        {{-- ========================================================================= --}}
        <div class="tab-pane fade" id="deliveryPane" role="tabpanel">
            <div class="card shadow border-left-success">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-success"><i class="fas fa-file-signature me-1"></i> Yeni Numune Teslim Tutanağı</h6>
                </div>
                <div class="card-body bg-light">
                    <form id="deliveryForm">
                        @csrf
                        <div class="row bg-white p-3 border rounded shadow-sm mb-4">
                            <div class="col-12 mb-3">
                                <label class="fw-bold small text-primary mb-1">Barkodu Basılmış Teklifi Seçin <span class="text-danger">*</span></label>
                                <select name="offer_id" class="form-select select2-general" required>
                                    <option value="">Seçiniz...</option>
                                    @php
                                        // 149 GİZLİ SORGUYU (N+1) BİTİREN DÜZELTME:
                                        // Veritabanına tekrar gitmek yerine hazır yüklenmiş $allSampledOffers koleksiyonunu filtreliyoruz
                                        $offerWithSamples = isset($allSampledOffers) ? $allSampledOffers->filter(function($off) {
                                            return $off->status === 'Onaylandı' && $off->samples->contains(function($s) {
                                                return $s->status !== 'Kabul Edildi' || is_null($s->status);
                                            });
                                        }) : collect();
                                    @endphp
                                    @foreach($offerWithSamples as $off)
                                        <option value="{{ $off->id }}">{{ $off->offer_no }} - {{ $off->customer->name ?? '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            {{-- DIŞ LAB / MÜŞTERİ SWITCH'İ --}}
                            <div class="col-12 mt-2">
                                <div class="form-check form-switch fs-6 p-3 border rounded bg-light shadow-sm">
                                    <input class="form-check-input ms-0 me-3" type="checkbox" id="isExternalLab" name="is_external_lab" value="1" style="transform: scale(1.3); cursor:pointer;">
                                    <label class="form-check-label fw-bold text-danger" for="isExternalLab" style="cursor:pointer; margin-top:2px;">
                                        <i class="fas fa-truck-loading me-1"></i> Dış Laboratuvar / Müşteri Numunesi (Saha Planlamasını Devre Dışı Bırak)
                                    </label>
                                    <div class="small text-muted ms-5 mt-1">Bu seçenek aktif edildiğinde saha planlaması zorunluluğu kalkar ve tutanak direkt oluşturulur.</div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="card h-100 shadow-none border" id="planDetailsCard">
                                    <div class="card-header bg-light fw-bold small text-secondary">Planlama Detayları</div>
                                    <div class="card-body row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">Plan Başlangıç <span class="text-danger">*</span></label>
                                            <input type="date" name="start_date" id="start_date_input" class="form-control" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">Plan Bitiş <span class="text-danger">*</span></label>
                                            <input type="date" name="end_date" id="end_date_input" class="form-control" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold">Numune Alma Personeli (Ekip) <span class="text-danger">*</span></label>
                                            <select name="user_ids[]" id="user_ids_select" class="form-select select2-general" multiple required>
                                                @foreach($users ?? [] as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="form-label small fw-bold mb-0">Kullanılacak Cihazlar (Opsiyonel)</label>
                                                <button type="button" class="btn btn-sm btn-success py-0 px-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#deviceModal">
                                                    <i class="fas fa-plus"></i> Ekle
                                                </button>
                                            </div>
                                            <div class="border rounded bg-white p-0">
                                                <table class="table table-sm table-hover mb-0" style="font-size: 0.85rem;">
                                                    <thead class="bg-light">
                                                        <tr>
                                                            <th>Cihaz</th>
                                                            <th>Env No</th>
                                                            <th width="40" class="text-center">Sil</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="selectedDevicesTable">
                                                    </tbody>
                                                </table>
                                                <div class="text-center p-2 text-muted small" id="noDeviceMsg">Henüz cihaz seçilmedi.</div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card h-100 shadow-none border">
                                    <div class="card-header bg-light fw-bold small text-secondary">Tutanak (Form) Bilgileri</div>
                                    <div class="card-body row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">Teslim Eden (Siz) <span class="text-danger">*</span></label>
                                            <input type="text" name="teslim_eden" id="teslim_eden_input" class="form-control bg-light fw-bold text-primary" value="{{ auth()->user()->name ?? '' }}" readonly required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">Teslim Alan (Saha Personeli) <span class="text-danger">*</span></label>
                                            <select name="teslim_alan" id="teslim_alan_select" class="form-select select2-general" required>
                                                <option value="">-- Personel Seçiniz --</option>
                                                @foreach($users ?? [] as $user)
                                                    <option value="{{ $user->name }}">{{ $user->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold">Numune Taşıma Koşulları Uygun Mu?</label>
                                            <select name="tasima_kosulu" class="form-select">
                                                <option value="Uygun">Uygun</option>
                                                <option value="Uygun Değil">Uygun Değil</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold">Açıklama / Not</label>
                                            <textarea name="description" class="form-control" rows="2" placeholder="Formda görünecek ek notlar..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-success btn-lg fw-bold shadow px-5" id="btnSaveDelivery">
                                <i class="fas fa-save me-2"></i> KAYDET VE TUTANAĞI YAZDIR
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ========================================================================= --}}
        {{-- TAB 3: GEÇMİŞ TUTANAKLAR                                                  --}}
        {{-- ========================================================================= --}}
        <div class="tab-pane fade" id="historyPane" role="tabpanel">
            <div class="card shadow border-left-info">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-info"><i class="fas fa-history me-1"></i> Geçmiş Teslim Tutanakları & Planlar</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive p-3">
                        <table class="table table-hover table-striped align-middle dt-table mb-0" id="historyDtTable" width="100%">
                            <thead class="table-dark">
                                <tr>
                                    <th>Plan Kodu</th>
                                    <th>Teklif No</th>
                                    <th>Müşteri Adı</th>
                                    <th>Başlangıç - Bitiş</th>
                                    <th class="text-center" width="120">İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($deliveryPlans ?? [] as $dPlan)
                                    <tr>
                                        <td class="fw-bold text-primary">{{ $dPlan->plan_code }}</td>
                                        <td>{{ $dPlan->offer->offer_no ?? '-' }}</td>
                                        <td class="small fw-bold">{{ $dPlan->offer->customer->name ?? $dPlan->offer->customer->company_name ?? '-' }}</td>
                                        <td class="small text-muted">
                                            {{ \Carbon\Carbon::parse($dPlan->start_date)->format('d.m.Y') }} - {{ \Carbon\Carbon::parse($dPlan->end_date)->format('d.m.Y') }}
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('admin.samples.print-delivery', $dPlan->id) }}" target="_blank" class="btn btn-sm btn-dark w-100 fw-bold">
                                                <i class="fas fa-print me-1"></i> GÖRÜNTÜLE
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div> {{-- TAB CONTENT SONU --}}
</div>

{{-- MODAL 1: BARKOD GÖRÜNTÜLEME --}}
<div class="modal fade" id="barcodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-light py-2">
                <h6 class="modal-title fw-bold" id="modalBarcodeTitle">Barkod Detayı</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center py-4">
                <iframe id="barcodeFrame" style="width: 100%; height: 150px; border: none;"></iframe>
                <h5 class="mt-2 fw-bold text-primary" id="modalBarcodeText"></h5>
                <p class="small text-muted mb-0" id="modalParamText"></p>
            </div>
            <div class="modal-footer justify-content-center py-1">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 2: TEKLİF BARKODLARI YÖNETİMİ (DATATABLES ENTEGRELİ) --}}
<div class="modal fade" id="offerBarcodesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold" id="offerModalTitle">Teklif Barkodları</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 bg-light">
                
                <div class="p-3 bg-white d-flex justify-content-between align-items-center border-bottom shadow-sm sticky-top">
                    <div class="d-flex align-items-center gap-3 bg-light p-2 border rounded">
                        <span class="fw-bold text-muted"><i class="fas fa-print me-1"></i> Yazıcı Tipi:</span>
                        <div class="form-check form-check-inline mb-0">
                            <input class="form-check-input modal-printer-type" type="radio" name="modal_printer_type" id="mPrintV1" value="v1" checked style="cursor:pointer;">
                            <label class="form-check-label fw-bold" for="mPrintV1" style="cursor:pointer;">Standart (50x30)</label>
                        </div>
                        <div class="form-check form-check-inline mb-0">
                            <input class="form-check-input modal-printer-type" type="radio" name="modal_printer_type" id="mPrintV2" value="v2" style="cursor:pointer;">
                            <label class="form-check-label fw-bold text-primary" for="mPrintV2" style="cursor:pointer;">GoDEX 4'lü</label>
                        </div>
                    </div>
                    <div>
                        <button class="btn btn-primary fw-bold shadow-sm" id="btnModalPrintSelected">
                            <i class="fas fa-print me-2"></i> Seçilen Barkodları Yazdır
                        </button>
                    </div>
                </div>
                
                <div class="table-responsive p-3">
                    <table class="table table-hover table-striped align-middle mb-0 bg-white" id="modalBarcodesTable" width="100%">
                        <thead class="table-light">
                            <tr>
                                <th width="50" class="text-center">
                                    <input type="checkbox" id="modalCheckAll" class="form-check-input" style="transform: scale(1.2); cursor: pointer;">
                                </th>
                                <th>Barkod No</th>
                                <th>İçerik (Parametre)</th>
                                <th>Oluşturulma Tarihi</th>
                                <th class="text-center">Durum</th>
                                <th class="text-center">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 3: CİHAZ SEÇİM MODALI --}}
<div class="modal fade" id="deviceModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fw-bold"><i class="fas fa-microscope me-2"></i>Cihaz Ekle</h5>
                <div class="form-check form-switch ms-auto me-3 mt-1">
                    <input class="form-check-input" type="checkbox" id="allowInUseDevices" style="cursor: pointer;">
                    <label class="form-check-label text-white small" for="allowInUseDevices" style="cursor: pointer;">Plandaki Cihazları Seçilebilir Yap</label>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                
                <div class="mb-3 p-2 bg-white border rounded shadow-sm">
                    <label class="form-label small fw-bold text-secondary mb-1"><i class="fas fa-filter me-1"></i> Ölçüm Kapsamı / Kapasite Filtresi (Opsiyonel)</label>
                    <select id="scopeFilter" class="form-select select2-modal-filter">
                        <option value="">Tümü (Filtresiz)</option>
                        @php
                            $scopes = \Illuminate\Support\Facades\Cache::remember('device_measurement_scopes', 300, function() {
                                return \App\Models\Device::whereNotNull('measurement_scope')
                                            ->where('measurement_scope', '!=', '')
                                            ->distinct()
                                            ->pluck('measurement_scope');
                            });
                        @endphp
                        @foreach($scopes as $scope)
                            <option value="{{ $scope }}">{{ $scope }}</option>
                        @endforeach
                    </select>
                </div>

                <select id="deviceSelect" class="form-select" multiple="multiple" data-placeholder="Cihaz adı, marka, model, seri no veya envanter no arayın..." style="width:100%">
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-success" id="btnAddDevice">Seçilenleri Ekle</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>window.jQuery || document.write('<script src="https://code.jquery.com/jquery-3.6.0.min.js"><\/script>')</script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    if (typeof toastr !== 'undefined') {
        toastr.options = { "closeButton": true, "progressBar": true, "positionClass": "toast-top-right" };
    }

    // YEREL TÜRKÇE DİL PAKETİ (Dış tr.json isteklerini ve gecikmesini sıfırlar)
    const dtTurkish = {
        "emptyTable": "Tabloda herhangi bir veri mevcut değil",
        "info": "_TOTAL_ kayıttan _START_ - _END_ arasındaki kayıtlar gösteriliyor",
        "infoEmpty": "Kayıt yok",
        "infoFiltered": "(_MAX_ kayıt içerisinden bulunan)",
        "lengthMenu": "Sayfada _MENU_ kayıt göster",
        "loadingRecords": "Yükleniyor...",
        "processing": "İşleniyor...",
        "search": "Ara:",
        "zeroRecords": "Eşleşen kayıt bulunamadı",
        "paginate": { "first": "İlk", "last": "Son", "next": "Sonraki", "previous": "Önceki" }
    };

    $('.select2-offer').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: "Teklif Arayın...",
        matcher: function(params, data) {
            if ($.trim(params.term) === '' && !$('#allowAllOffers').is(':checked')) {
                if ($(data.element).data('has-samples') == '1') {
                    return null; 
                }
            }
            if ($.trim(params.term) === '') return data;
            if (typeof data.text === 'undefined') return null;
            if (data.text.toLowerCase().indexOf(params.term.toLowerCase()) > -1) return data;
            
            return null;
        },
        templateResult: function(data) {
            if (!data.id) return data.text;
            return data.text; 
        }
    });

    $('#allowAllOffers').on('change', function() {
        $('.select2-offer').select2('close');
        $('.select2-offer').trigger('change.select2');
    });

    $('.select2-general').select2({ theme: 'bootstrap-5', width: '100%' });
    
    $('.select2-parameters').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: "İlave Parametre Ara...",
        allowClear: true,
        minimumInputLength: 2, 
        language: {
            inputTooShort: function() { return "Aramak için en az 2 harf girin..."; },
            noResults: function() { return "Parametre bulunamadı."; },
            searching: function() { return "Aranıyor..."; }
        },
        ajax: {
            url: "{{ route('admin.samples.search-parameters') }}",
            dataType: 'json',
            delay: 250, 
            data: function (params) { return { q: params.term }; },
            processResults: function (data) { return { results: data.results }; },
            cache: true
        }
    });

    function formatDevice(data) {
        if (!data.id) return data.text;
        
        let calBadge = (data.cal === 'Geçerli') 
            ? '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Geçerli</span>' 
            : '<span class="badge bg-danger"><i class="fas fa-exclamation-triangle me-1"></i>Süresi Dolmuş</span>';

        let allowInUse = $('#allowInUseDevices').is(':checked');
        let isBusy = data.in_use_count > 0;
        
        let opacity = (isBusy && !allowInUse) ? '0.5' : '1'; 
        let titleColor = (isBusy && !allowInUse) ? 'text-danger fw-bold' : 'text-dark'; 
        
        let busyBadge = isBusy 
            ? `<span class="badge bg-danger ms-2"><i class="fas fa-lock me-1"></i>${data.in_use_count} Planda Kullanımda</span>`
            : '';

        return `
            <div class="d-flex flex-column py-1 border-bottom" style="opacity: ${opacity}; transition: opacity 0.2s;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div>
                        <strong class="${titleColor}" style="font-size: 0.95rem;">${data.name}</strong> 
                        ${busyBadge}
                    </div>
                    ${calBadge}
                </div>
                <div class="d-flex justify-content-between text-muted mb-1" style="font-size: 0.85rem;">
                    <span><i class="fas fa-tag me-1"></i>Marka: <span class="fw-bold text-secondary">${data.brand}</span></span>
                    <span><i class="fas fa-barcode me-1"></i>Seri: <span class="fw-bold text-secondary">${data.serial || '-'}</span></span>
                </div>
                <div class="text-muted" style="font-size: 0.80rem;">
                    <span><i class="fas fa-box me-1"></i>Env No: <span class="fw-bold text-primary">${data.inventory || '-'}</span></span>
                </div>
            </div>
        `;
    }

    function formatDeviceSelection(data) {
        if (!data.id) return data.text;
        return data.name;
    }

    $('#deviceSelect').select2({
        theme: 'bootstrap-5',
        width: '100%',
        dropdownParent: $('#deviceModal'),
        closeOnSelect: false,
        ajax: {
            url: '{{ route('admin.devices.search') }}',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    term: params.term,
                    page: params.page || 1,
                    start_date: $('#start_date_input').val(),
                    end_date: $('#end_date_input').val(),
                    scope: $('#scopeFilter').val()
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;
                return {
                    results: data.results,
                    pagination: { more: data.pagination.more }
                };
            },
            cache: true
        },
        templateResult: formatDevice, 
        templateSelection: formatDeviceSelection, 
        escapeMarkup: function(m) { return m; } 
    });

    $('.select2-modal-filter').select2({
        dropdownParent: $('#deviceModal'),
        theme: 'bootstrap-5',
        width: '100%'
    });

    $('#scopeFilter').on('change', function() {
        if ($('#deviceSelect').data('select2') && $('#deviceSelect').data('select2').isOpen()) {
            $('#deviceSelect').select2('close').select2('open');
        }
    });

    $('#deviceSelect').on('select2:selecting', function(e) {
        var data = e.params.args.data;
        var allowInUse = $('#allowInUseDevices').is(':checked');
        
        if (data.in_use_count > 0 && !allowInUse) {
            e.preventDefault(); 
        }
    });

    $('#allowInUseDevices').on('change', function() {
        if ($('#deviceSelect').data('select2') && $('#deviceSelect').data('select2').isOpen()) {
            $('#deviceSelect').select2('close').select2('open');
        }
    });

    $('#btnAddDevice').on('click', function() {
        var selectedData = $('#deviceSelect').select2('data');
        if(!selectedData.length) { alert('Cihaz seçin!'); return; }

        selectedData.forEach(function(item) {
            if(!item.id || $('#device-row-' + item.id).length) return;
            $('#selectedDevicesTable').append(`
                <tr id="device-row-${item.id}">
                    <input type="hidden" name="devices[]" value="${item.id}">
                    <td class="small fw-bold">${item.name}</td>
                    <td><span class="badge bg-info text-dark">${item.inventory || '-'}</span></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-danger py-0 px-2" onclick="removeDevice(${item.id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `);
        });

        $('#noDeviceMsg').hide();
        bootstrap.Modal.getInstance(document.getElementById('deviceModal')).hide();
        $('#deviceSelect').val(null).trigger('change');
    });

    window.removeDevice = function(id) {
        $('#device-row-' + id).remove();
        if(!$('#selectedDevicesTable tr').length) $('#noDeviceMsg').show();
    }

    // ==============================================================================
    // AKILLI (LAZY) DATATABLES YÜKLEMESİ - SADECE AKTİF SEKMEYİ ÇİZER
    // ==============================================================================
    function initOfferDataTable(tableSelector) {
        let $tbl =$(tableSelector);
        if ($tbl.length && !$.fn.DataTable.isDataTable($tbl)) {$tbl.DataTable({
                language: dtTurkish,
                deferRender: true,
                lengthMenu: [ [10, 25, 50, 100, -1], [10, 25, 50, 100, "Tümü"] ],
                pageLength: 10,
                order: [[ 0, "desc" ]],
                stateSave: false
            });
        }
    }

    // İlk açılışta SADECE aktif olan ilk tabloyu çiz
    initOfferDataTable('#table-tab-all-offers');

    // Diğer sekmelere tıklandığında kendi tablosunu çiz
    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        let targetPane = $(e.target).attr('data-bs-target');
        
        if (targetPane === '#historyPane') {
            if (!$.fn.DataTable.isDataTable('#historyDtTable')) {
                $('#historyDtTable').DataTable({
                    language: dtTurkish,
                    deferRender: true,
                    order: [[ 0, "desc" ]]
                });
            }
        } else {
            let $innerTable =$(targetPane).find('.offer-dt-table');
            if ($innerTable.length) {
                initOfferDataTable($innerTable);
            }
        }

        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    });

    let modalTableInstance = null;

    $('#btnAddExtraParam').click(function() {
        let select = $('#extra_parameter_select');
        let paramId = select.val();
        let paramName = select.find('option:selected').text();

        if (!paramId) {
            if(typeof toastr !== 'undefined') toastr.warning('Lütfen eklenecek bir parametre seçin.');
            return;
        }

        let tbody = $('#itemsTable tbody');
        if (tbody.find('td.text-muted').length > 0 || tbody.text().includes('Verileri görüntülemek için')) {
            tbody.empty();
        }
        if (tbody.find(`input[value="ext_${paramId}"]`).length > 0) {
            if(typeof toastr !== 'undefined') toastr.info('Bu parametre zaten listeye eklenmiş.');
            return;
        }

        let newRow = `
        <tr>
            <td class="text-center">
                <input type="checkbox" class="item-check form-check-input" value="ext_${paramId}" data-name="${paramName}" checked style="transform: scale(1.2); cursor: pointer;">
            </td>
            <td><span class="badge bg-info text-dark me-2"><i class="fas fa-plus-circle"></i> İlave</span> ${paramName}</td>
            <td class="text-center"><span class="badge bg-secondary rounded-pill">1</span></td>
        </tr>`;

        tbody.append(newRow);
        select.val(null).trigger('change'); 
    });

    window.acceptSample = function(sampleId) {
        if(!confirm('Bu numuneyi kabul etmek istediğinize emin misiniz?')) return;
        $.ajax({
            url: '/admin/samples/' + sampleId + '/accept',
            type: 'POST',
            data: { _token: "{{ csrf_token() }}" },
            success: function(res) {
                if(typeof toastr !== 'undefined') toastr.success(res.message || 'Numune kabul edildi');
                location.reload();
            },
            error: function(err) { alert('Hata: ' + (err.responseJSON?.message || 'İşlem başarısız')); }
        });
    }

    window.loadData = function(offerId) {
        if(!offerId) return;
        $('#samplesTable tbody').html('<tr><td colspan="4" class="text-center py-5"><div class="spinner-border text-success" role="status"></div><br>Güncelleniyor...</td></tr>');
        
        $.ajax({
            url: '/admin/samples/get-items/' + offerId,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                let itemsHtml = '';
                if(!res.items || res.items.length === 0) {
                    itemsHtml = '<tr><td colspan="3" class="text-center text-danger py-4">Parametre bulunamadı!</td></tr>';
                } else {
                    res.items.forEach(item => {
                        itemsHtml += `
                        <tr>
                            <td class="text-center"><input type="checkbox" class="item-check form-check-input" value="${item.id}" data-name="${item.name}" style="transform: scale(1.2); cursor: pointer;"></td>
                            <td>${item.name}</td>
                            <td class="text-center"><span class="badge bg-secondary rounded-pill">${item.quantity}</span></td>
                        </tr>`;
                    });
                }
                $('#itemsTable tbody').html(itemsHtml);

                let rows = '';
                if(!res.samples || res.samples.length === 0) {
                    rows = '<tr><td colspan="4" class="text-center text-muted py-4">Numune yok.</td></tr>';
                } else {
                    res.samples.forEach(s => {
                        rows += `
                        <tr>
                            <td class="text-center">
                                <input type="checkbox" class="sample-check form-check-input" value="${s.id}" style="transform: scale(1.2); cursor: pointer;">
                            </td>
                            <td class="fw-bold text-primary" style="font-family: monospace;">${s.barcode}</td>
                            <td class="small text-muted" style="max-width: 150px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${s.analysis_summary}</td>
                            <td class="text-center" style="width: 140px;">
                                <div class="btn-group btn-group-sm">
                                    <button onclick="viewBarcode(${s.id}, '${s.barcode}', '${s.analysis_summary}')" class="btn btn-outline-info" title="Görüntüle"><i class="fas fa-eye"></i></button>
                                    <button onclick="printLabel(${s.id})" class="btn btn-outline-dark" title="Tek Yazdır"><i class="fas fa-print"></i></button>
                                    @if(isset($sample) && $sample->status == 'Pending')
                                    <button onclick="acceptSample(${s.id})" class="btn btn-outline-success" title="Kabul Et"><i class="fas fa-check"></i></button>
                                    @endif
                                    <button onclick="deleteBarcode(${s.id})" class="btn btn-outline-danger" title="Sil"><i class="fas fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>`;
                    });
                }
                $('#samplesTable tbody').html(rows);
            },
            error: function(err) { alert("Veriler alınamadı."); }
        });
    }

    window.resetTables = function() {
        $('#itemsTable tbody').html('<tr><td colspan="3" class="text-center py-5 text-muted">Teklif seçiniz veya ilave parametre ekleyiniz.</td></tr>');
        $('#samplesTable tbody').html('<tr><td colspan="4" class="text-center py-5 text-muted">Kayıt yok.</td></tr>');
    }

    window.viewBarcode = function(id, code, text) {
        $('#barcodeFrame').attr('src', '/admin/samples/print/' + id);
        $('#modalBarcodeTitle').text(code);
        $('#modalBarcodeText').text(code);
        $('#modalParamText').text(text);
        var myModal = new bootstrap.Modal(document.getElementById('barcodeModal'));
        myModal.show();
    }

    window.printLabel = function(id) {
        window.open("/admin/samples/print/" + id, 'BarkodYazdir', 'width=600,height=400');
    }

    window.deleteBarcode = function(id) {
        if(!confirm('Bu barkodu silmek istediğinize emin misiniz?')) return;
        $.ajax({
            url: '/admin/samples/' + id,
            type: 'DELETE',
            data: { _token: "{{ csrf_token() }}" },
            success: function(res) {
                if(typeof toastr !== 'undefined') toastr.success('Barkod silindi.');
                
                if ($('#offerBarcodesModal').hasClass('show')) {
                    setTimeout(() => location.reload(), 500);
                } else {
                    let offerId = $('#offer_select').val();
                    if(offerId) loadData(offerId);
                    else setTimeout(() => location.reload(), 500);
                }
            },
            error: function() { alert('Silme işlemi başarısız.'); }
        });
    }

    $('#offer_select').on('select2:select', function(e) {
        let selectedId = e.params.data.id;
        if(selectedId) loadData(selectedId);
    });

    $('#offer_select').on('select2:clear', function(e) { resetTables(); });

    $('#btnCreateBarcode').click(function() {
        let selectedItems = [];
        $('.item-check:checked').each(function() {
            selectedItems.push({ id: $(this).val(), name:$(this).data('name') });
        });

        if(selectedItems.length === 0) {
            alert('Lütfen parametre seçiniz.');
            return;
        }

        let offerId = $('#offer_select').val();
        let copyCount = $('#copyCountInput').val();
        
        let samplingRound = $('#samplingRoundInput').val() || 1;
        let customDate = $('#customDateInput').val();

        let btn = $(this);
        let originalText = btn.html();
        btn.prop('disabled', true).text('Oluşturuluyor...');

        $.post("{{ route('admin.samples.store') }}", {
            _token: "{{ csrf_token() }}",
            offer_id: offerId,
            items: selectedItems,
            copy_count: copyCount,
            sampling_round: samplingRound, 
            custom_date: customDate 
        }, function(res) {
            if(typeof toastr !== 'undefined') toastr.success(res.message);
            
            if(offerId) { 
                loadData(offerId); 
            } else { 
                setTimeout(() => location.reload(), 1000); 
            }
            
            $('.item-check').prop('checked', false);$('#checkAllItems').prop('checked', false);
            $('#customDateInput').val(''); 
            
        }).fail(function(xhr) {
            let errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Bilinmeyen Hata';
            alert('Hata oluştu: ' + errorMsg);
        }).always(function() {
            btn.prop('disabled', false).html(originalText);
        });
    });

    $('#checkAllItems').change(function() { $('.item-check').prop('checked', $(this).prop('checked')); });$(document).on('change', '#checkAllSamples', function() { $('.sample-check').prop('checked',$(this).prop('checked')); });

    $('#btnPrintSelected').click(function() {
        let selectedSamples = [];
        $('.sample-check:checked').each(function() { selectedSamples.push($(this).val()); });

        if(selectedSamples.length === 0) {
            if(typeof toastr !== 'undefined') toastr.warning('Lütfen yazdırmak için en az bir barkod seçiniz.');
            else alert('Seçim yapınız.');
            return;
        }

        let ids = selectedSamples.join(',');
        let printerType = $('input[name="printer_type"]:checked').val();
        let url = printerType === 'v2' ? "/admin/samples/print-bulk-v2?ids=" + ids : "/admin/samples/print-bulk?ids=" + ids;
        
        window.open(url, 'TopluYazdir', 'width=1000,height=600,scrollbars=yes');
    });

    window.openOfferModal = function(offerId, offerNo) {
        $('#offerModalTitle').html(`<i class="fas fa-qrcode me-2 text-warning"></i> Teklif No: <span class="text-warning">${offerNo}</span>`);
        $('#modalCheckAll').prop('checked', false);
        
        if ($.fn.DataTable.isDataTable('#modalBarcodesTable')) {
            $('#modalBarcodesTable').DataTable().destroy();
        }
        $('#modalBarcodesTable tbody').html('<tr><td colspan="6" class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary mb-2"></i><br>Barkodlar Yükleniyor...</td></tr>');
        
        let modal = new bootstrap.Modal(document.getElementById('offerBarcodesModal'));
        modal.show();

        $.ajax({
            url: '/admin/samples/get-items/' + offerId,
            type: 'GET',
            success: function(res) {
                let rows = '';
                if(res.samples && res.samples.length > 0) {
                    res.samples.forEach(s => {
                        let statusBadge = '';
                        if(s.status == 'Pending') statusBadge = '<span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Bekliyor</span>';
                        else if(s.status == 'Kabul Edildi') statusBadge = '<span class="badge bg-success"><i class="fas fa-check"></i> Kabul Edildi</span>';
                        else if(s.status == 'Tamamlandı') statusBadge = '<span class="badge bg-info"><i class="fas fa-microscope"></i> Tamamlandı</span>';
                        else statusBadge = `<span class="badge bg-secondary">${s.status || 'Belirsiz'}</span>`;

                        let date = new Date(s.created_at).toLocaleString('tr-TR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute:'2-digit' });

                        rows += `
                        <tr>
                            <td class="text-center">
                                <input type="checkbox" class="modal-sample-check form-check-input" value="${s.id}" style="transform: scale(1.2); cursor: pointer;">
                            </td>
                            <td class="fw-bold font-monospace text-primary fs-6">${s.barcode}</td>
                            <td class="small fw-bold text-secondary">${s.analysis_summary || '-'}</td>
                            <td class="small text-muted">${date}</td>
                            <td class="text-center">${statusBadge}</td>
                            <td class="text-center">
                                <button onclick="printLabel(${s.id})" class="btn btn-sm btn-outline-dark" title="Tek Yazdır"><i class="fas fa-print"></i></button>
                                <button onclick="deleteBarcode(${s.id})" class="btn btn-sm btn-outline-danger" title="Sil"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>`;
                    });
                } else {
                    rows = '<tr><td colspan="6" class="text-center py-5 text-danger fw-bold"><i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br>Bu teklife ait barkod bulunamadı!</td></tr>';
                }
                
                $('#modalBarcodesTable tbody').html(rows);

                if(res.samples && res.samples.length > 0) {
                    modalTableInstance = $('#modalBarcodesTable').DataTable({
                        language: dtTurkish,
                        deferRender: true,
                        lengthMenu: [ [10, 25, 50, 100, -1], [10, 25, 50, 100, "Tümü"] ],
                        pageLength: 10,
                        order: [], 
                        destroy: true 
                    });
                }
            },
            error: function() {
                $('#modalBarcodesTable tbody').html('<tr><td colspan="6" class="text-center py-5 text-danger fw-bold">Bağlantı hatası oluştu!</td></tr>');
            }
        });
    }

    $('#modalCheckAll').on('change', function() {
        let isChecked = $(this).prop('checked');
        if (modalTableInstance) {
            $('input.modal-sample-check', modalTableInstance.cells().nodes()).prop('checked', isChecked);
        } else {
            $('.modal-sample-check').prop('checked', isChecked);
        }
    });

    $('#btnModalPrintSelected').click(function() {
        let selectedIds = [];
        
        if (modalTableInstance) {
            $('input.modal-sample-check:checked', modalTableInstance.cells().nodes()).each(function() { 
                selectedIds.push($(this).val()); 
            });
        } else {
            $('.modal-sample-check:checked').each(function() { 
                selectedIds.push($(this).val()); 
            });
        }

        if(selectedIds.length === 0) {
            if(typeof toastr !== 'undefined') toastr.warning('Yazdırmak için en az bir barkod seçiniz.');
            else alert('Lütfen seçim yapınız.');
            return;
        }

        let printerType = $('input[name="modal_printer_type"]:checked').val();
        let ids = selectedIds.join(',');
        
        let url = printerType === 'v2' ? "/admin/samples/print-bulk-v2?ids=" + ids : "/admin/samples/print-bulk?ids=" + ids;
        window.open(url, 'TopluYazdir', 'width=1000,height=600,scrollbars=yes');
    });

    $('#deliveryForm').on('submit', function(e) {
        e.preventDefault();
        let btn = $('#btnSaveDelivery');
        let origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> KAYDEDİLİYOR...');

        $.ajax({
            url: "{{ route('admin.samples.store-delivery-plan') }}",
            type: "POST",
            data: $(this).serialize(),
            success: function(res) {
                if(res.success) {
                    if(typeof toastr !== 'undefined') toastr.success(res.message);
                    window.open(`/admin/samples/print-delivery/${res.plan_id}`, 'TutanakYazdir', 'width=900,height=800,scrollbars=yes');
                    $('#deliveryForm')[0].reset();
                    $('.select2-general').val(null).trigger('change');$('#selectedDevicesTable').empty();
                    $('#noDeviceMsg').show();

                    if(res.is_planless) {
                        setTimeout(() => { window.location.href = "{{ route('admin.sample-management.index') }}"; }, 1500);
                    } else {
                        setTimeout(() => location.reload(), 1500); 
                    }
                }
            },
            error: function(xhr) {
                let errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Kayıt sırasında bilinmeyen bir hata oluştu.';
                if(typeof toastr !== 'undefined') toastr.error(errorMsg, 'Kayıt Hatası', {timeOut: 10000});
                else alert(errorMsg);
            },
            complete: function() { btn.prop('disabled', false).html(origHtml); }
        });
    });

    $('#isExternalLab').change(function() {
        let isExternal = $(this).is(':checked');
        let planCard = $('#planDetailsCard');
        
        if(isExternal) {
            planCard.css({'opacity': '0.4', 'pointer-events': 'none'});
            $('#start_date_input, #end_date_input, #user_ids_select, #teslim_alan_select').removeAttr('required');
            
            let today = new Date().toISOString().split('T')[0];
            $('#start_date_input').val(today);
            $('#end_date_input').val(today);
            
            $('#teslim_eden_input').val('Dış Laboratuvar / Müşteri').prop('readonly', false);
            $('#user_ids_select, #teslim_alan_select').trigger('change');
        } else {
            planCard.css({'opacity': '1', 'pointer-events': 'auto'});
            $('#start_date_input, #end_date_input, #user_ids_select, #teslim_alan_select').prop('required', true);
            $('#start_date_input, #end_date_input').val('');
            
            $('#teslim_eden_input').val('{{ auth()->user()->name ?? '' }}').prop('readonly', true);
        }
    });
});
</script>
@endpush