@extends('layouts.admin')
@section('title', 'Numune Kabul & Yönetim')

@push('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    <style>
        .highlight-row { background-color: #d1e7dd !important; transition: background-color 0.5s; }
        .table-responsive { max-height: 600px; overflow-y: auto; overflow-x: auto; }
        thead th { position: sticky; top: 0; z-index: 1; background: #fff; white-space: nowrap; }
        .table-input { border: 1px solid #ced4da; border-radius: 0.25rem; padding: 0.25rem 0.5rem; width: 100%; font-size: 0.85rem; }
        .table-input:focus { border-color: #86b7fe; outline: 0; box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25); }
        .nav-tabs .nav-link { font-weight: 600; color: #6c757d; border: none; border-bottom: 3px solid transparent; padding: 12px 20px; }
        .nav-tabs .nav-link.active { color: #0d6efd; border-bottom-color: #0d6efd; background-color: transparent; }
        .nav-tabs .nav-link:hover:not(.active) { border-bottom-color: #dee2e6; color: #495057; }
        #advancedOptionsPanel { border-top: 2px dashed #ffc107; background-color: #fffdf5; }
        .adv-label { font-size: 0.75rem; font-weight: 600; color: #555; margin-bottom: 2px; }
        .modal-barcode-search:focus { box-shadow: none; border-color: #ced4da; }
        .dynamic-col { transition: all 0.3s; background-color: #f8f9fa !important; border-left: 1px dashed #dee2e6; }
        
        /* Select2 Tablo içi taşıma engeli */
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered { max-height: 60px; overflow-y: auto; }
    </style>
@endpush

@section('content')
@php
    $isBlind = $hideCustomer ?? false;
@endphp
<div class="container-fluid px-4 mt-4">

    {{-- BAŞLIK VE ALT PARAMETRE YÖNETİM BUTONU --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-boxes me-2 text-primary"></i>Numune Kabul & Yönetim</h1>
        <button class="btn btn-warning shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#subParameterModal">
            <i class="fas fa-sitemap me-1"></i> Alt Parametre Yönetimi
        </button>
    </div>
    
    {{-- ÜST PANEL: TEKLİF VE BARKOD SEÇİMİ --}}
    <div class="card shadow-sm mb-4 border-start-lg border-primary">
        <div class="card-body py-3">
            <div class="row align-items-end">
                <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-end mb-1">
                        <label class="form-label fw-bold text-primary mb-0"><i class="fas fa-file-invoice me-1"></i>Bekleyen Teklif Seçimi</label>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="toggleAllOffersSwitch" style="cursor: pointer;">
                            <label class="form-check-label small fw-bold text-danger" for="toggleAllOffersSwitch" style="cursor: pointer;" title="Planı henüz tamamlanmayan ('Planlandı' statüsündeki) teklifleri de listeler">
                                Planlama Aşamasındakileri de Göster
                            </label>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <div class="flex-grow-1">
                            <select id="offerSelect" class="form-select form-select-lg">
                                <option value="">-- Tüm Numunelerini Getirmek İçin Bir Teklif Seçin --</option>
                            </select>
                        </div>
                        <button type="button" class="btn btn-primary fw-bold px-4 shadow-sm" id="btnFetchOfferSamples">
                            <i class="fas fa-download me-1"></i> GETİR
                        </button>
                    </div>
                </div>
                <div class="col-md-6 border-start">
                    <label class="form-label fw-bold text-success mb-1"><i class="fas fa-barcode me-1"></i>Akıllı Barkod Okutma</label>
                    <div class="input-group">
                        <span class="input-group-text bg-success text-white"><i class="fas fa-qrcode"></i></span>
                        <input type="text" id="barcodeInput" class="form-control form-control-lg" placeholder="Bir barkod okutun veya yazın..." autofocus>
                        <button type="button" class="btn btn-success fw-bold px-4 shadow-sm" id="btnFetchBarcode">
                            <i class="fas fa-search me-1"></i> BUL
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- SEKME (TAB) MENÜSÜ --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white p-0 border-bottom">
            <ul class="nav nav-tabs" id="sampleTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pendingPane" type="button" role="tab">
                        <i class="fas fa-list-check me-1"></i> Aktif Numune Kabul İşlemi
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#historyPane" type="button" role="tab">
                        <i class="fas fa-history me-1"></i> Geçmiş Kabuller (Log)
                    </button>
                </li>
            </ul>
        </div>
        
        <div class="card-body p-0">
            <div class="tab-content" id="sampleTabsContent">
                
                {{-- 1. SEKME: BEKLEYEN/YENİ KABUL --}}
                <div class="tab-pane fade show active" id="pendingPane" role="tabpanel">
                    
                    <div class="p-3 bg-light d-flex justify-content-between align-items-center border-bottom">
                        <h6 class="m-0 font-weight-bold text-dark">Kabul Edilecek Numuneler Listesi</h6>
                        <span class="badge bg-primary px-3 py-2" id="selectedCountBadge">Seçili: 0</span>
                    </div>

                    {{-- MASTER CONTROLS --}}
                    <div class="bg-white p-3 border-bottom d-flex flex-wrap align-items-center gap-3" id="masterControlsArea" style="display: none;">
                        <span class="badge bg-warning text-dark px-3 py-2 fs-6 shadow-sm"><i class="fas fa-bolt me-1"></i> Hızlı Toplu Uygula:</span>
                        
                        <div class="input-group input-group-sm" style="width: 200px;">
                            <span class="input-group-text bg-light fw-bold">Numuneyi Alan</span>
                            <select class="form-select border-warning shadow-none" id="masterSampler">
                                <option value="">-- Seçiniz --</option>
                                @foreach($personnels as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="input-group input-group-sm" style="width: 220px;">
                            <span class="input-group-text bg-light fw-bold">Kabul Tarihi</span>
                            <input type="datetime-local" class="form-control border-warning shadow-none" id="masterDate">
                        </div>

                        {{-- DİNAMİK SÜTUN EKLEME ALANI --}}
                        <div class="input-group input-group-sm" style="width: 260px;">
                            <span class="input-group-text bg-white fw-bold border-success text-success"><i class="fas fa-columns"></i> Özel Sütun</span>
                            <select class="form-select border-success shadow-none" id="dynamicColumnSelect">
                                <option value="">-- Tabloya Ekle --</option>
                                <option value="sampling_location">Alındığı Yer</option>
                                <option value="environment_temp">Ortam Sıcaklığı (°C)</option>
                                <option value="seal_number">Mühür Numarası</option>
                                <option value="report_number">Tutanak Numarası</option>
                                <option value="coordinate_x">Koordinat (X)</option>
                                <option value="coordinate_y">Koordinat (Y)</option>
                                <option value="sampling_start_date">Alış Başlangıç</option>
                                <option value="sampling_end_date">Alış Bitiş</option>
                                <option value="transport_method">Nasıl Taşındı</option>
                                <option value="is_protected">Korumalı Mı?</option>
                                <option value="total_volume">Toplam Hacim</option>
                                <option value="pre_treatments">Ön İşlemler</option>
                            </select>
                            <button class="btn btn-success fw-bold" type="button" id="btnAddColumn"><i class="fas fa-plus"></i></button>
                        </div>

                        <button class="btn btn-sm btn-outline-dark fw-bold shadow-sm ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#advancedOptionsPanel" aria-expanded="false">
                            <i class="fas fa-cogs me-1"></i> Gelişmiş Seçenekler  <i class="fas fa-chevron-down ms-1"></i>
                        </button>
                    </div>

                    {{-- GELİŞMİŞ SEÇENEKLER AÇILIR PANELİ --}}
                    <div class="collapse p-4 shadow-inner" id="advancedOptionsPanel">
                        <div class="alert alert-info py-2 px-3 small border-info shadow-sm mb-3">
                            <i class="fas fa-info-circle me-1"></i> <strong>Bilgi:</strong> Buraya girdiğiniz veriler seçili <strong>tüm barkodlara</strong> ortak olarak uygulanır. Eğer tablodan "Özel Sütun" ekleyip satıra özel değer girerseniz, satırdaki değer buradaki genel şablonu ezer.
                        </div>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="adv-label text-primary">Alındığı Yer</label>
                                <input type="text" id="adv_location" class="form-control form-control-sm border-primary" placeholder="Örn: X Tesis Çıkışı">
                            </div>
                            <div class="col-md-2">
                                <label class="adv-label text-primary">Taşıma Koşulu</label>
                                <select id="adv_transport" class="form-select form-select-sm border-primary">
                                    <option value="Uygun">Uygun</option>
                                    <option value="Uygun Değil">Uygun Değil</option>
                                </select>
                            </div>
                            
                            <div class="col-md-2"><label class="adv-label">Koordinat (X)</label><input type="text" id="adv_coord_x" class="form-control form-control-sm"></div>
                            <div class="col-md-2"><label class="adv-label">Koordinat (Y)</label><input type="text" id="adv_coord_y" class="form-control form-control-sm"></div>
                            <div class="col-md-3"><label class="adv-label">Alış Başlangıç</label><input type="datetime-local" id="adv_start_date" class="form-control form-control-sm"></div>
                            
                            <div class="col-md-3"><label class="adv-label">Ambalaj Tipi</label><input type="text" id="adv_packaging" class="form-control form-control-sm" placeholder="Örn: 1 Lt Polietilen (Varsayılan)"></div>
                            <div class="col-md-2"><label class="adv-label">Ortam Sıcaklığı (°C)</label><input type="text" id="adv_temp" class="form-control form-control-sm" placeholder="Örn: 24"></div>
                            <div class="col-md-2"><label class="adv-label">Mühür Numarası</label><input type="text" id="adv_seal" class="form-control form-control-sm"></div>
                            <div class="col-md-2">
                                <label class="adv-label">Korumalı Mı?</label>
                                <select id="adv_protected" class="form-select form-select-sm">
                                    <option value="">Seçiniz</option>
                                    <option value="Evet">Evet</option>
                                    <option value="Hayır">Hayır</option>
                                </select>
                            </div>
                            <div class="col-md-3"><label class="adv-label">Tutanak Numarası</label><input type="text" id="adv_report_no" class="form-control form-control-sm"></div>
                        </div>
                    </div>
                    
                    <div class="table-responsive" style="min-height: 400px;">
                        <table class="table table-hover table-sm mb-0 align-middle" id="multiSampleTable" style="font-size: 0.85rem;">
                            <thead class="table-light" id="tableThead">
                                <tr>
                                    <th width="30" class="text-center">
                                        <input type="checkbox" id="selectAllCheckbox" class="form-check-input" disabled>
                                    </th>
                                    <th width="40" class="text-center">#</th> 
                                    <th width="140">Barkod</th>
                                    <th width="200">Analiz Tipi / Metot</th>
                                    <th width="250">Alt Parametre Seçimi</th>
                                    <th width="200">Açıklama / İçerik</th>
                                    <th width="120">Ambalaj Tipi</th>
                                    <th width="120">Geliş Şekli</th>
                                    <th width="150">Numuneyi Alan</th>
                                    <th width="150">Kabul Tarihi</th> 
                                </tr>
                            </thead>
                            <tbody id="multiSampleTbody">
                                <tr>
                                    <td colspan="10" class="text-center py-5 text-muted">
                                        <i class="fas fa-arrow-up fa-2x mb-3 d-block opacity-50"></i>
                                        Lütfen önce yukarıdan bir <strong>Teklif Seçin</strong>.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- TOPLU İŞLEM (KAYDET) ALANI --}}
                    <div id="massActionArea" class="bg-light p-3 border-top" style="display: none;">
                        <div class="row align-items-end g-2">
                            <div class="col-md-8">
                                <label class="fw-bold small mb-1">Seçili Numuneler İçin Depo Ataması <span class="text-danger">*</span></label>
                                <select class="form-select border-primary" id="massStorageSelect">
                                    <option value="">-- Depo Lokasyonu Seçiniz --</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="button" class="btn btn-primary w-100 fw-bold shadow-sm" id="btnAcceptMultiple">
                                    <i class="fas fa-check-double me-1"></i> SEÇİLİ OLANLARI TOPLU KABUL ET
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. SEKME: GEÇMİŞ LİSTE (TEKLİF BAZLI) --}}
                <div class="tab-pane fade" id="historyPane" role="tabpanel">
                    <div class="p-3 d-flex justify-content-between align-items-center bg-light border-bottom flex-wrap gap-2">
                        <h6 class="m-0 font-weight-bold text-success"><i class="fas fa-check-circle me-1"></i> Son Kabul Edilen Numuneler (Teklif Bazlı)</h6>
                        
                        <div class="d-flex align-items-center gap-2">
                            <div class="input-group input-group-sm" style="width: 280px;">
                                <span class="input-group-text bg-white"><i class="fas fa-filter text-muted"></i></span>
                                <select id="historyFilter" class="form-select shadow-none">
                                    <option value="">-- Tüm Teklifleri Göster --</option>
                                    @php
                                        $uniqueOffers = $recentSamples->map(function($s) {
                                            return $s->offer->offer_no ?? null;
                                        })->filter()->unique();
                                    @endphp
                                    @foreach($uniqueOffers as $uo)
                                        <option value="{{ $uo }}">{{ $uo }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button id="btnPrintHistory" class="btn btn-sm btn-dark fw-bold shadow-sm" style="display:none;" title="Numune İletim Formu Yazdır">
                                <i class="fas fa-print me-1"></i> Formu Yazdır
                            </button>
                            <button onclick="location.reload()" class="btn btn-sm btn-outline-success fw-bold shadow-sm"><i class="fas fa-sync"></i> Yenile</button>
                        </div>
                    </div>
                    <div class="p-3">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-striped" id="acceptedSamplesTable" style="font-size: 0.85rem; width: 100%;">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Teklif No</th>
                                        <th>Müşteri Bilgisi</th>
                                        <th class="text-center">Kabul Edilen Numune</th>
                                        <th class="text-center">Son Kabul Tarihi</th>
                                        <th width="150" class="text-center">İşlem</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $groupedRecent = $recentSamples->groupBy('offer_id');
                                    @endphp
                                    @foreach($groupedRecent as $offerId => $samples)
                                        @php
                                            $firstSample = $samples->first();
                                            $offer = $firstSample->offer;
                                            $lastAccepted = $samples->max('accepted_at');
                                        @endphp
                                    <tr data-date="{{ $lastAccepted ? \Carbon\Carbon::parse($lastAccepted)->format('Y-m-d') : '' }}">
                                        <td class="fw-bold text-primary fs-5 align-middle">{{ $offer->offer_no ?? 'Teklifsiz (#'.($offerId ?: '-').')' }}</td>
                                        <td class="fw-bold text-danger align-middle">
                                            @if($isBlind)
                                                <i class="fas fa-user-secret me-1"></i> Müşteri Gizlidir
                                            @else
                                                <i class="fas fa-building me-1"></i> {{ $offer->customer->name ?? $offer->customer->company_name ?? 'Bilinmeyen Müşteri' }}
                                            @endif
                                        </td>
                                        <td class="text-center align-middle"><span class="badge bg-dark fs-6">{{ $samples->count() }} Numune</span></td>
                                        <td class="text-center text-muted align-middle">{{ $lastAccepted ? \Carbon\Carbon::parse($lastAccepted)->format('d.m.Y H:i') : '-' }}</td>
                                        <td class="text-center align-middle">
                                            <button type="button" class="btn btn-sm btn-dark w-100 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#offerHistoryModal{{ $offerId }}">
                                                <i class="fas fa-list me-1"></i> DETAY GÖR
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- GEÇMİŞ KABULLER: TEKLİF BAZLI NUMUNELER MODALLARI --}}
@foreach($groupedRecent as $offerId => $samples)
<div class="modal fade" id="offerHistoryModal{{ $offerId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold"><i class="fas fa-history me-2"></i> Kabul Detayları - Teklif: <span class="text-warning">{{ $samples->first()->offer->offer_no ?? '-' }}</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="m-0 fw-bold text-muted"><i class="fas fa-vials me-1"></i> Numune Listesi</h6>
                    <div class="input-group input-group-sm shadow-sm" style="width: 250px;">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0 modal-barcode-search shadow-none" data-target="historyTable{{ $offerId }}" placeholder="Barkod Ara...">
                    </div>
                </div>
                <div class="table-responsive border rounded bg-white">
                    <table class="table table-hover table-sm align-middle mb-0" id="historyTable{{ $offerId }}">
                        <thead class="table-light">
                            <tr>
                                <th width="150">Barkod</th>
                                <th width="280">Parametre / Metot</th>
                                <th>Açıklama / İçerik</th>
                                <th width="120">Depo Yeri</th>
                                <th width="130">Kabul Tarihi</th>
                                <th width="100" class="text-center">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($samples as $s)
                                <tr>
                                    <td class="font-monospace fw-bold text-primary">{{ $s->barcode }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ \Illuminate\Support\Str::limit($s->analysis_summary ?: 'Parametre Yok', 40) }}</div>
                                    </td>
                                    <td class="text-muted">{{ \Illuminate\Support\Str::limit($s->description, 60) ?: '-' }}</td>
                                    <td>
                                        <span class="badge bg-secondary px-2 py-1">{{ $s->storageLocation->code ?? '' }}</span>
                                        <div class="small ms-1 text-muted">{{ $s->storageLocation->name ?? '-' }}</div>
                                    </td>
                                    <td class="text-muted small">{{ $s->accepted_at ? \Carbon\Carbon::parse($s->accepted_at)->format('d.m.Y H:i') : '-' }}</td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm shadow-sm">
                                            <button type="button" class="btn btn-info text-white btn-view-details" data-id="{{ $s->id }}" title="Görüntüle"><i class="fas fa-eye"></i></button>
                                            <button type="button" class="btn btn-warning btn-edit-details" data-id="{{ $s->id }}" title="Detayları Düzenle"><i class="fas fa-edit"></i></button>
                                            <button type="button" class="btn btn-danger btn-revert-acceptance" data-id="{{ $s->id }}" title="Kabulü Geri Al (İptal)"><i class="fas fa-undo-alt"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary fw-bold px-4" data-bs-dismiss="modal">KAPAT</button>
            </div>
        </div>
    </div>
</div>
@endforeach

{{-- GEÇMİŞ KABULLER DETAY MODALI (GÖZ İKONU) --}}
<div class="modal fade" id="sampleDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title fw-bold"><i class="fas fa-microscope me-1"></i> Numune Gelişmiş Detayları - <span id="modalBarcode" class="text-warning"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light" id="modalBodyContent"></div>
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

{{-- NUMUNE DÜZENLEME MODALI (KALEM İKONU) --}}
<div class="modal fade" id="sampleEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <form id="editSampleForm">
                @csrf
                <input type="hidden" id="edit_sample_id" name="sample_id">
                <div class="modal-header bg-warning text-dark py-3">
                    <h6 class="modal-title fw-bold"><i class="fas fa-edit me-1"></i> Numune Detaylarını Düzenle - <span id="editModalBarcode" class="text-primary font-monospace"></span></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold">Depolama Alanı</label>
                            <select class="form-select form-select-sm" name="storage_location_id" id="edit_storage_location_id">
                                @foreach($locations as $loc)<option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }})</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Alındığı Yer</label><input type="text" class="form-control form-control-sm" name="sampling_location" id="edit_sampling_location"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Ambalaj Tipi</label><input type="text" class="form-control form-control-sm" name="packaging_type" id="edit_packaging_type"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Mühür No</label><input type="text" class="form-control form-control-sm" name="seal_number" id="edit_seal_number"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Ortam Sıcaklığı (°C)</label><input type="text" class="form-control form-control-sm" name="environment_temp" id="edit_environment_temp"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Nasıl Taşındı</label>
                            <select class="form-select form-select-sm" name="transport_method" id="edit_transport_method"><option value="Uygun">Uygun</option><option value="Uygun Değil">Uygun Değil</option></select>
                        </div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Korumalı Mı?</label>
                            <select class="form-select form-select-sm" name="is_protected" id="edit_is_protected"><option value="">Seçiniz</option><option value="Evet">Evet</option><option value="Hayır">Hayır</option></select>
                        </div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Tutanak No</label><input type="text" class="form-control form-control-sm" name="report_number" id="edit_report_number"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Açıklama / İçerik</label><textarea class="form-control form-control-sm" name="description" id="edit_description" rows="2"></textarea></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Kabul Tarihi</label><input type="datetime-local" class="form-control form-control-sm" name="accepted_at" id="edit_accepted_at"></div>
                    </div>
                </div>
                <div class="modal-footer bg-white py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold"><i class="fas fa-save me-1"></i> Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ALT PARAMETRE YÖNETİM MODALI --}}
@include('analysis::test_management.modals._sub_parameters')

@endsection

@push('scripts')
<script>window.jQuery || document.write('<script src="https://code.jquery.com/jquery-3.6.0.min.js"><\/script>')</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    const personnels = @json($personnels);
    {{-- ISO 17025 GİZLİLİK: Analist ise sadece Teklif No (TK...) gösterilir, müşteri adı gizlenir! --}}
    const completedOffers = @json($activeOffers->map(function($o) use ($isBlind) {
        return [
            'id'   => $o->id,
            'text' => $isBlind ? ('Teklif No: ' . $o->offer_no) : ($o->offer_no . ' - ' . ($o->customer->name ?? $o->customer->company_name ?? 'Bilinmeyen Müşteri'))
        ];
    }));
    const allOffers = @json($allPendingOffers->map(function($o) use ($isBlind) {
        return [
            'id'   => $o->id,
            'text' => $isBlind ? ('Teklif No: ' . $o->offer_no) : ($o->offer_no . ' - ' . ($o->customer->name ?? $o->customer->company_name ?? 'Bilinmeyen Müşteri'))
        ];
    }));
</script>

<script>
$(document).ready(function() {
    if (typeof toastr !== 'undefined') {
        toastr.options = { "closeButton": true, "progressBar": true, "positionClass": "toast-top-right" };
    }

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

    $('#offerSelect').select2({ theme: 'bootstrap-5', placeholder: "Teklif Ara veya Seçin..." });

    function populateOfferDropdown(data) {
        let select = $('#offerSelect');
        select.empty(); 
        select.append('<option value="">-- Tüm Numunelerini Getirmek İçin Bir Teklif Seçin --</option>');
        data.forEach(function(item) { select.append(new Option(item.text, item.id, false, false)); });
        select.trigger('change');
    }

    populateOfferDropdown(completedOffers);

    $('#toggleAllOffersSwitch').on('change', function() {
        if($(this).is(':checked')) {
            populateOfferDropdown(allOffers); toastr.info('Henüz "Planlandı" aşamasında olan teklifler de listeye eklendi.', 'Genişletilmiş Liste');
        } else {
            populateOfferDropdown(completedOffers); toastr.success('Sadece planı "Tamamlandı" olanlar listeleniyor.', 'Filtre Uygulandı');
        }
    });

    let threeMonthsAgo = new Date();
    threeMonthsAgo.setMonth(threeMonthsAgo.getMonth() - 3);

    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        if (settings.nTable.id !== 'acceptedSamplesTable') return true;

        let searchInput = settings.oPreviousSearch.sSearch;
        let filterVal = $('#historyFilter').val();

        if (searchInput || filterVal) {
            return true; 
        }

        let row = $(settings.aoData[dataIndex].nTr);
        let rowDateStr = row.attr('data-date');
        
        if (rowDateStr) {
            let rowDate = new Date(rowDateStr);
            if (rowDate >= threeMonthsAgo) {
                return true;
            }
            return false;
        }
        
        return true;
    });

    let historyTable = null;
    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        let target = $(e.target).attr('data-bs-target');
        if (target === '#historyPane' && !historyTable) {
            historyTable = $('#acceptedSamplesTable').DataTable({
                language: dtTurkish,
                deferRender: true,
                order: false,
                pageLength: 15
            });
            $('#historyFilter').select2({ theme: 'bootstrap-5', dropdownParent: $('#historyPane') }).on('change', function() {
                let val = $(this).val();
                historyTable.column(0).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
                val ? $('#btnPrintHistory').fadeIn() : $('#btnPrintHistory').fadeOut();
            });
        }
    });

    $(document).on('keyup', '.modal-barcode-search', function() {
        let val = $(this).val().toLowerCase();
        let targetId = $(this).data('target');
        $('#' + targetId + ' tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(val) > -1);
        });
    });

    $('#btnPrintHistory').on('click', function() {
        let offerNo = $('#historyFilter').val();
        if (offerNo) window.open("/admin/sample-management/print-delivery/" + offerNo, "İletimFormuYazdir", "width=1000,height=800,scrollbars=yes");
    });

    function getCurrentDateTimeLocal() {
        let now = new Date(); now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        return now.toISOString().slice(0,16);
    }
    $('#masterDate').val(getCurrentDateTimeLocal());

    $('#masterSampler').on('change', function() {
        let val = $(this).val();
        if(val) { $('.sampler-select').val(val); toastr.info('Personel tüm satırlara uygulandı.'); }
    });

    $('#masterDate').on('change', function() {
        let val = $(this).val();
        if(val) { $('.accepted-date-input').val(val); toastr.info('Kabul tarihi tüm satırlara uygulandı.'); }
    });

    const advancedFieldsConfig = {
        'sampling_location': { type: 'text', placeholder: 'Örn: Çıkış Suyu' },
        'environment_temp': { type: 'text', placeholder: 'Örn: 24' },
        'seal_number': { type: 'text', placeholder: 'Mühür No' },
        'report_number': { type: 'text', placeholder: 'Tutanak No' },
        'coordinate_x': { type: 'text', placeholder: 'Koordinat X' },
        'coordinate_y': { type: 'text', placeholder: 'Koordinat Y' },
        'total_volume': { type: 'text', placeholder: 'Hacim' },
        'pre_treatments': { type: 'text', placeholder: 'Ön İşlem' },
        'sampling_start_date': { type: 'datetime-local' },
        'sampling_end_date': { type: 'datetime-local' },
        'transport_method': { type: 'select', options: ['Uygun', 'Uygun Değil'] },
        'is_protected': { type: 'select', options: ['Evet', 'Hayır'] },
    };

    let activeDynamicColumns = [];

    $('#btnAddColumn').click(function() {
        let fieldName = $('#dynamicColumnSelect').val();
        let fieldLabel = $('#dynamicColumnSelect option:selected').text();
        
        if(!fieldName) return;
        if(activeDynamicColumns.includes(fieldName)) { toastr.info('Bu sütun zaten ekli.'); return; }

        activeDynamicColumns.push(fieldName);
        
        $('#tableThead tr').append(`
            <th class="dynamic-col dynamic-${fieldName}" style="min-width:140px;">
                <div class="d-flex justify-content-between align-items-center">
                    <span>${fieldLabel}</span>
                    <div>
                        <i class="fas fa-level-down-alt text-primary apply-down me-2" data-field="${fieldName}" title="İlk satırdaki değeri tümüne uygula" style="cursor:pointer;"></i>
                        <i class="fas fa-times text-danger remove-col" data-field="${fieldName}" title="Sütunu Kaldır" style="cursor:pointer;"></i>
                    </div>
                </div>
            </th>
        `);

        $('#multiSampleTbody tr.sample-row').each(function() {
            $(this).append(`<td class="align-middle dynamic-col dynamic-${fieldName}">${generateDynamicInputHtml(fieldName)}</td>`);
        });
        
        $('#dynamicColumnSelect').val('');
    });

    $(document).on('click', '.remove-col', function() {
        let field = $(this).data('field');
        activeDynamicColumns = activeDynamicColumns.filter(f => f !== field);
        $(`.dynamic-${field}`).remove();
    });

    $(document).on('click', '.apply-down', function() {
        let field = $(this).data('field');
        let firstInput = $(`#multiSampleTbody tr.sample-row:first`).find(`.adv-input[data-field="${field}"]`);
        if(firstInput.length === 0 || !firstInput.val()) {
            toastr.warning('Lütfen önce en üstteki satıra bir değer giriniz.'); return;
        }
        let val = firstInput.val();
        $(`.adv-input[data-field="${field}"]`).val(val);
        toastr.success('Değer tüm satırlara uygulandı.');
    });

    function generateDynamicInputHtml(field, value = '') {
        let conf = advancedFieldsConfig[field];
        if(!conf) return '';
        
        if(conf.type === 'select') {
            let opts = `<option value="">Seçiniz</option>`;
            conf.options.forEach(opt => { opts += `<option value="${opt}" ${value === opt ? 'selected' : ''}>${opt}</option>`; });
            return `<select class="table-input form-select form-select-sm shadow-none adv-input" data-field="${field}">${opts}</select>`;
        } else {
            return `<input type="${conf.type}" class="table-input form-control form-control-sm shadow-none adv-input" data-field="${field}" placeholder="${conf.placeholder || ''}" value="${value}">`;
        }
    }

    let pendingBarcodeToCheck = null;
    window.loadedOfferParams = [];

    $('#btnFetchOfferSamples').on('click', function() {
        let offerId = $('#offerSelect').val();
        let tbody = $('#multiSampleTbody');
        if(!offerId) return toastr.warning('Lütfen bir teklif seçin.');

        try { document.getElementById('pending-tab').click(); } catch(e) {}
        tbody.html('<tr><td colspan="15" class="text-center py-5"><i class="fas fa-spinner fa-spin fa-3x text-primary mb-3"></i></td></tr>');

        $.ajax({
            url: "{{ route('admin.sample-management.get-by-offer') }}",
            type: "GET",
            data: { offer_id: offerId },
            success: function(response) {
                if(response.status === 'success') {
                    let html = '';
                    let defaultDateTime = getCurrentDateTimeLocal();
                    let indexCounter = 1;
                    
                    window.loadedOfferParams = [];
                    
                    let packagingOptions = `
                        <option value="">Seçiniz</option><option value="1 Lt PP">1 Lt PP</option><option value="2 Lt PP">2 Lt PP</option>
                        <option value="5 Lt PP">5 Lt PP</option><option value="100 ml Cam">100 ml Cam</option><option value="250 ml Cam">250 ml Cam</option>
                        <option value="500 ml Cam">500 ml Cam</option><option value="Steril Kap">Steril Kap</option><option value="Diğer">Diğer</option>
                    `;

                    let samplerOptions = '<option value="">Seçiniz</option>';
                    if(typeof personnels !== 'undefined') { personnels.forEach(p => { samplerOptions += `<option value="${p.id}">${p.name}</option>`; }); }

                    response.data.forEach(function(item) {
                        let paramName = item.analysis_summary || 'Belirtilmedi';
                        let subParamsHtml = '';
                        let hasSubParams = false;
                        
                        if(item.offer && item.offer.items) {
                            item.offer.items.forEach(function(oItem) {
                                if(oItem.parameter) {
                                    if(!window.loadedOfferParams.some(p => p.id === oItem.parameter.id)) {
                                        window.loadedOfferParams.push({id: oItem.parameter.id, name: oItem.parameter.name});
                                    }
                                    
                                    if(oItem.parameter.sub_parameters && oItem.parameter.sub_parameters.length > 0) {
                                        hasSubParams = true;
                                        subParamsHtml += `<optgroup label="${oItem.parameter.name}">`;
                                        oItem.parameter.sub_parameters.forEach(function(sub) {
                                            subParamsHtml += `<option value="${sub.id}">${sub.name}</option>`;
                                        });
                                        subParamsHtml += `</optgroup>`;
                                    }
                                }
                            });
                        }

                        let subParamSelect = hasSubParams 
                            ? `<select class="table-input sub-param-select form-select form-select-sm" multiple="multiple" data-placeholder="Alt Parametre Seçin...">${subParamsHtml}</select>` 
                            : `<span class="badge bg-light text-muted border w-100 py-2">Alt Parametre Yok</span>`;

                        let dynamicCells = '';
                        activeDynamicColumns.forEach(field => { dynamicCells += `<td class="align-middle dynamic-col dynamic-${field}">${generateDynamicInputHtml(field)}</td>`; });

                        html += `
                        <tr class="sample-row" id="row_${item.barcode}">
                            <td class="text-center align-middle"><input type="checkbox" class="form-check-input sample-checkbox" value="${item.id}" style="width:1.3em; height:1.3em;"></td>
                            <td class="text-center align-middle fw-bold text-muted">${indexCounter++}</td>
                            <td class="font-monospace fw-bold text-primary align-middle">${item.barcode}</td>
                            <td class="align-middle lh-sm"><span class="fw-bold text-dark">${paramName}</span></td>
                            <td class="align-middle">${subParamSelect}</td>
                            <td class="align-middle"><textarea class="table-input content-input form-control shadow-none" rows="2" placeholder="Notlar..."></textarea></td>
                            <td class="align-middle"><select class="table-input packaging-select form-select form-select-sm shadow-none">${packagingOptions}</select></td>
                            <td class="align-middle"><input type="text" class="table-input arrival-input form-control form-control-sm shadow-none" value="${item.arrival_type || ''}" placeholder="Kargo vb."></td>
                            <td class="align-middle"><select class="table-input sampler-select form-select form-select-sm shadow-none">${samplerOptions}</select></td>
                            <td class="align-middle"><input type="datetime-local" class="table-input accepted-date-input form-control form-control-sm shadow-none" value="${defaultDateTime}"></td>
                            ${dynamicCells}
                        </tr>`;
                    });
                    
                    tbody.html(html);
                    $('#selectAllCheckbox').prop('disabled', false).prop('checked', false);
                    $('#massActionArea').slideDown(); $('#masterControlsArea').slideDown();
                    
                    setTimeout(() => {
                        $('.sub-param-select').select2({
                            theme: 'bootstrap-5',
                            width: '100%',
                            closeOnSelect: false 
                        });
                    }, 50);
                    
                    if (pendingBarcodeToCheck) {
                        setTimeout(() => { checkAndScrollToRow(pendingBarcodeToCheck); pendingBarcodeToCheck = null; }, 150);
                    }
                } else {
                    $('#selectAllCheckbox').prop('disabled', true).prop('checked', false);
                    tbody.html(`<tr><td colspan="15" class="text-center py-5 text-success">${response.message}</td></tr>`);
                }
                updateBadge();
            }
        });
    });

    $('#subParameterModal').on('show.bs.modal', function () {
        let paramSelect = $('#scope_parameter_id');
        if (paramSelect.length > 0) {
            if (window.loadedOfferParams && window.loadedOfferParams.length > 0) {
                paramSelect.empty().append('<option value="">-- Tablodaki Parametrelerden Seçin --</option>');
                window.loadedOfferParams.forEach(p => {
                    paramSelect.append(new Option(p.name, p.id));
                });
            } else {
                paramSelect.empty().append('<option value="">-- Önce Teklif Seçip GETİR Yapın --</option>');
            }

            if(paramSelect.hasClass('select2-hidden-accessible')) {
                paramSelect.select2('destroy');
            }
            paramSelect.select2({ theme: 'bootstrap-5', dropdownParent: $('#subParameterModal') });
        }
    });

    function checkAndScrollToRow(barcode) {
        let row = $('#row_' + barcode);
        if(row.length > 0) {
            let checkbox = row.find('.sample-checkbox');
            if(!checkbox.is(':checked')) { checkbox.prop('checked', true).trigger('change'); }
            $('.table-responsive').animate({ scrollTop: row.prop("offsetTop") - 50 }, 500);
        }
    }

    function updateBadge() { $('#selectedCountBadge').text('Seçili: ' + $('.sample-checkbox:checked').length); }

    $(document).on('change', '.sample-checkbox', function() {
        let row = $(this).closest('tr');$(this).is(':checked') ? row.addClass('highlight-row') : row.removeClass('highlight-row');
        updateBadge();
    });

    $('#selectAllCheckbox').on('change', function() { $('.sample-checkbox').prop('checked',$(this).is(':checked')).trigger('change'); });

    $('#btnFetchBarcode').on('click', function() {
        let barcode = $('#barcodeInput').val().trim();
        if(!barcode) return;
        let row = $('#row_' + barcode);
        
        if(row.length > 0) {
            checkAndScrollToRow(barcode); $('#barcodeInput').val('').focus();
        } else {
            $.ajax({
                url: "{{ route('admin.sample-management.find-offer-by-barcode') }}", type: "POST", data: { barcode: barcode, _token: "{{ csrf_token() }}" },
                success: function(res) {
                    if(res.status === 'success') {
                        pendingBarcodeToCheck = barcode; 
                        if(!completedOffers.some(o => o.id == res.offer_id)) $('#toggleAllOffersSwitch').prop('checked', true).trigger('change');
                        $('#offerSelect').val(res.offer_id).trigger('change'); $('#btnFetchOfferSamples').click();
                    } else { toastr.error(res.message); }
                }
            });
        }
    });

    $('#barcodeInput').on('keypress', function(e) {
        if(e.which === 13) { e.preventDefault(); $('#btnFetchBarcode').click(); }
    });

    $('#btnAcceptMultiple').on('click', function(e) {
        e.preventDefault();

        let masterAdvData = {
            sampling_location: $('#adv_location').val(),
            coordinate_x: $('#adv_coord_x').val(),
            coordinate_y: $('#adv_coord_y').val(),
            sampling_start_date: $('#adv_start_date').val(),
            packaging_type: $('#adv_packaging').val(), 
            environment_temp: $('#adv_temp').val(),
            transport_method: $('#adv_transport').val(),
            seal_number: $('#adv_seal').val(),
            is_protected: $('#adv_protected').val(),
            report_number: $('#adv_report_no').val()
        };

        let samplesToProcess = [];
        
        $('.sample-checkbox:checked').each(function() {
            let row = $(this).closest('tr');
            
            let rowAdvData = Object.assign({}, masterAdvData);
            row.find('.adv-input').each(function() {
                let field = $(this).data('field');
                let val = $(this).val();
                if(val !== "") {
                    rowAdvData[field] = val;
                }
            });

            let rowPackaging = row.find('.packaging-select').val();
            let selectedSubs = row.find('.sub-param-select').val() || [];

            samplesToProcess.push({
                id: $(this).val(),
                content_note: row.find('.content-input').val(),
                packaging_type: rowPackaging ? rowPackaging : rowAdvData.packaging_type, 
                arrival_type: row.find('.arrival-input').val(),
                sampler_id: row.find('.sampler-select').val(),
                accepted_at: row.find('.accepted-date-input').val(),
                advanced_options: rowAdvData,
                selected_sub_parameters: selectedSubs
            });
        });

        let storageId = $('#massStorageSelect').val();
        if(samplesToProcess.length === 0) return toastr.warning('Kabul edilecek numune seçin.');
        if(!storageId) return toastr.error('DEPO ALANINI seçin.');

        let btn = $(this); let originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> KAYDEDİLİYOR...');

        $.ajax({
            url: "{{ route('admin.sample-management.accept-multiple') }}",
            type: "POST", headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
            data: { samples: samplesToProcess, storage_location_id: storageId, advanced_options: masterAdvData },
            success: function(response) {
                if(response.status === 'success') { toastr.success(response.message); setTimeout(() => location.reload(), 1500); }
                else { toastr.error(response.message); btn.prop('disabled', false).html(originalText); }
            },
            error: function() { btn.prop('disabled', false).html(originalText); toastr.error('Hata oluştu.'); }
        });
    });

    $(document).on('click', '.btn-view-details', function() {
        let id = $(this).data('id');
        let modal = new bootstrap.Modal(document.getElementById('sampleDetailsModal'));
        $('#modalBodyContent').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><br>Detaylar Çekiliyor...</div>');
        modal.show();

        $.ajax({
            url: "/admin/sample-management/get-details/" + id, type: "GET",
            success: function(res) {
                if(res.status === 'success') {
                    let d = res.data; $('#modalBarcode').text(d.barcode);
                    let html = `
                        <div class="row g-3">
                            <div class="col-md-6 border-bottom pb-2"><strong><i class="fas fa-map-marker-alt text-muted me-1"></i> Alındığı Yer:</strong> ${d.sampling_location || '-'}</div>
                            <div class="col-md-6 border-bottom pb-2"><strong><i class="fas fa-box text-muted me-1"></i> Ambalaj Tipi:</strong> ${d.packaging_type || '-'}</div>
                            <div class="col-md-6 border-bottom pb-2"><strong><i class="fas fa-lock text-muted me-1"></i> Mühür No:</strong> ${d.seal_number || '-'}</div>
                            <div class="col-md-6 border-bottom pb-2"><strong><i class="fas fa-temperature-low text-muted me-1"></i> Ortam Sıcaklığı:</strong> ${d.environment_temp ? d.environment_temp + ' °C' : '-'}</div>
                            <div class="col-md-6 border-bottom pb-2"><strong><i class="fas fa-truck text-muted me-1"></i> Nasıl Taşındı:</strong> ${d.transport_method || '-'}</div>
                            <div class="col-md-6 border-bottom pb-2"><strong><i class="fas fa-shield-alt text-muted me-1"></i> Korumalı Mı:</strong> <span class="badge ${d.is_protected === 'Evet' ? 'bg-success' : 'bg-secondary'}">${d.is_protected || '-'}</span></div>
                            <div class="col-md-12 pt-2"><strong><i class="fas fa-file-alt text-muted me-1"></i> Tutanak No:</strong> ${d.report_number || '-'}</div>
                        </div>`;
                    $('#modalBodyContent').html(html);
                } else { $('#modalBodyContent').html(`<div class="alert alert-danger fw-bold"><i class="fas fa-times-circle me-2"></i>${res.message}</div>`); }
            }
        });
    });

    $(document).on('click', '.btn-edit-details', function() {
        let id = $(this).data('id');$.ajax({
            url: "/admin/sample-management/get-details/" + id, type: "GET",
            success: function(res) {
                if(res.status === 'success') {
                    let d = res.data; $('#edit_sample_id').val(d.id); $('#editModalBarcode').text(d.barcode);
                    $('#edit_storage_location_id').val(d.storage_location_id); $('#edit_sampling_location').val(d.sampling_location);
                    $('#edit_packaging_type').val(d.packaging_type); $('#edit_seal_number').val(d.seal_number);
                    $('#edit_environment_temp').val(d.environment_temp); $('#edit_transport_method').val(d.transport_method || 'Uygun');
                    $('#edit_is_protected').val(d.is_protected); $('#edit_report_number').val(d.report_number);
                    $('#edit_description').val(d.description); $('#edit_accepted_at').val(d.accepted_at_formatted);
                    new bootstrap.Modal(document.getElementById('sampleEditModal')).show();
                } else { toastr.error(res.message); }
            }
        });
    });

    $('#editSampleForm').on('submit', function(e) {
        e.preventDefault(); let btn = $(this).find('button[type="submit"]'); let origText = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        $.ajax({
            url: "/admin/sample-management/update-accepted-details/" + $('#edit_sample_id').val(), type: "POST", data: $(this).serialize(),
            success: function(res) {
                if(res.status === 'success') { toastr.success(res.message); $('#sampleEditModal').modal('hide'); setTimeout(() => location.reload(), 1000); }
                else { toastr.error(res.message); }
            },
            complete: function() { btn.prop('disabled', false).html(origText); }
        });
    });

    $(document).on('click', '.btn-revert-acceptance', function() {
        let btn = $(this); let row = btn.closest('tr'); let origHtml = btn.html();
        if(confirm('Kabul işlemini iptal etmek istediğinize emin misiniz?')) {
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            $.ajax({
                url: "/admin/sample-management/revert-acceptance/" + btn.data('id'), type: "POST", data: { _token: "{{ csrf_token() }}" },
                success: function(res) {
                    if(res.status === 'success') { toastr.success(res.message); row.fadeOut(400, function() { $('.modal').modal('hide'); setTimeout(() => location.reload(), 300); }); }
                    else { toastr.error(res.message); btn.prop('disabled', false).html(origHtml); }
                }
            });
        }
    });

    function formatChem(text) {
        if (!text) return '';
        return text.replace(/_([0-9₀-₉]+|[a-zA-Z]+)/g, function(match, p1) {
            let normalNum = p1.replace(/[₀-₉]/g, c => "₀₁₂₃₄₅₆₇₈₉".indexOf(c));
            return '<sub>' + normalNum + '</sub>';
        });
    }

    $('.select2-subparam').select2({
        dropdownParent: $('#subParameterModal'), 
        theme: 'bootstrap-5', 
        placeholder: "Parametre Arayın (Örn: Ağır Metal)", 
        allowClear: true, 
        minimumInputLength: 0,
        ajax: {
            url: "{{ route('admin.samples.search-parameters') }}",
            dataType: 'json',
            delay: 250,
            data: function (params) { return { q: params.term }; },
            processResults: function (data) { return { results: data.results }; },
            cache: true
        }
    });

    $('#mainParamSelect').on('change', function() {
        let id = $(this).val();
        if(!id) { 
            $('#btnToggleAddForm').prop('disabled', true);
            $('#subParamAddSection').slideUp(); 
            $('#subParamsTbody').html('<tr><td colspan="4" class="text-center py-4 text-muted">Lütfen bir parametre seçin.</td></tr>'); 
            return; 
        }
        $('#btnToggleAddForm').prop('disabled', false);
        loadSubParameters(id);
    });

    $('#btnToggleAddForm').on('click', function() { $('#subParamAddSection').slideToggle(); });

    function loadSubParameters(id) {
        $('#subParamsTbody').html('<tr><td colspan="4" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Yükleniyor...</td></tr>');
        let url = "{{ route('admin.test-management.sub-parameters.get', ':id') }}".replace(':id', id);
        
        $.get(url, function(res) {
            if(res.status === 'success') {
                let html = '';
                if(res.data.length === 0) { 
                    html = '<tr><td colspan="4" class="text-center py-4 text-muted fst-italic">Bu ana parametreye ait alt parametre bulunamadı.</td></tr>'; 
                } else {
                    res.data.forEach(sub => {
                        html += `
                        <tr>
                            <td class="fw-bold ps-3">${sub.name}</td>
                            <td class="text-danger fw-bold">${formatChem(sub.code) || '-'}</td>
                            <td class="text-center text-muted">${sub.unit || '-'}</td>
                            <td class="text-center pe-3">
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-edit-sub me-1" data-id="${sub.id}" data-code="${sub.code || ''}" data-name="${sub.name}" data-unit="${sub.unit || ''}" title="Düzenle"><i class="fas fa-edit"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-delete-sub" data-id="${sub.id}" title="Sil"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>`;
                    });
                }
                $('#subParamsTbody').html(html);
            }
        });
    }

    $(document).on('click', '.btn-edit-sub', function() {$('#edit_sub_param_id').val($(this).data('id'));$('#sub_code').val($(this).data('code'));$('#sub_name').val($(this).data('name'));$('#sub_unit').val($(this).data('unit'));$('#btnSubmitSubParam').removeClass('btn-success').addClass('btn-warning text-dark').html('<i class="fas fa-edit"></i> GÜNCELLE');
        $('#btnCancelEdit').show();
        $('#subParamAddSection').slideDown(); 
    });

    $('#btnCancelEdit').on('click', function() {
        $('#edit_sub_param_id').val('');
        $('#sub_code, #sub_name, #sub_unit').val('');
        $('#btnSubmitSubParam').removeClass('btn-warning text-dark').addClass('btn-success').html('<i class="fas fa-save"></i> KAYDET');
        $(this).hide();
    });

    $('#addSubParamForm').on('submit', function(e) {
        e.preventDefault(); 
        let mainId = $('#mainParamSelect').val();
        let editId = $('#edit_sub_param_id').val(); 
        if(!mainId) return;

        let btn = $('#btnSubmitSubParam'); 
        let origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        let isEdit = (editId !== "");
        let url = isEdit ? "/admin/test-management/sub-parameters/" + editId : "{{ route('admin.test-management.sub-parameters.store') }}";

        $.ajax({
            url: url, 
            type: "POST", 
            data: { 
                _token: $('meta[name="csrf-token"]').attr('content') || "{{ csrf_token() }}", 
                _method: isEdit ? "PUT" : "POST", 
                scope_parameter_id: mainId, 
                code: $('#sub_code').val(), 
                name: $('#sub_name').val(), 
                unit: $('#sub_unit').val() 
            },
            success: function(res) {
                if(res.status === 'success') { 
                    toastr.success(res.message); 
                    $('#btnCancelEdit').click(); 
                    if(!isEdit) $('#subParamAddSection').slideUp(); 
                    loadSubParameters(mainId); 
                } else { toastr.error(res.message); }
            },
            error: function(xhr) { 
                let errMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Kayıt başarısız! Form verilerini kontrol edin.';
                toastr.error(errMsg); 
            },
            complete: function() { btn.prop('disabled', false).html(origHtml); }
        });
    });

    $(document).on('click', '.btn-delete-sub', function() {
        if(confirm('Bu alt parametreyi silmek istediğinize emin misiniz?')) {
            let id = $(this).data('id');
            let mainId = $('#mainParamSelect').val();
            let url = "{{ route('admin.test-management.sub-parameters.destroy', ':id') }}".replace(':id', id);
            
            $.ajax({ 
                url: url, type: 'DELETE', data: { _token: $('meta[name="csrf-token"]').attr('content') || "{{ csrf_token() }}" }, 
                success: function(res) { 
                    if(res.status === 'success') { toastr.success(res.message); loadSubParameters(mainId); }
                } 
            });
        }
    });

    $('#sub_code').on('input', function() {
        let val = $(this).val();
        const subMap = { '0': '₀', '1': '₁', '2': '₂', '3': '₃', '4': '₄', '5': '₅', '6': '₆', '7': '₇', '8': '₈', '9': '₉' };
        let newVal = val.replace(/[0-9]/g, function(match) { return subMap[match]; });
        if (val !== newVal) $(this).val(newVal);
    });

});
</script>
@endpush