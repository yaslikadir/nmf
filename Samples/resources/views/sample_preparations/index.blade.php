@extends('layouts.admin')
@section('title', 'Numune Ön İşlem ve Hazırlık')

@push('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    <style>
        .highlight-row { background-color: #fff3cd !important; transition: background-color 0.3s; }
        .table-responsive { max-height: 500px; overflow-y: auto; }
        thead th { position: sticky; top: 0; z-index: 1; background: #fff; }
        .nav-tabs .nav-link { border: none; border-bottom: 3px solid transparent; color: #555; }
        .nav-tabs .nav-link.active { border-bottom: 3px solid #ffc107 !important; color: #000; background-color: transparent; }
        
        .custom-prep-scroll { flex: 1 1 auto; overflow-y: auto; min-height: 200px; }
        .custom-prep-scroll thead th { position: sticky; top: 0; z-index: 2; background-color: #f8f9fa !important; box-shadow: 0 1px 2px rgba(0,0,0,0.1); }
        
        .chemical-row { transition: all 0.2s ease-in-out; }
        .chemical-row:hover { box-shadow: 0 4px 8px rgba(0,0,0,0.1) !important; border-color: #80bdff !important; }
        .preview-box { border-left: 3px solid #17a2b8; background-color: #f8f9fa; }
    </style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center gap-2">
            <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-flask me-2 text-warning"></i>Numune Ön İşlem & Hazırlık</h1>
        </div>
    </div>

    {{-- LABORATUVAR TESLİM ALMA PANELİ --}}
    <div class="card shadow mb-4 border-left-warning">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-hand-holding-medical me-1 text-warning"></i> Laboratuvara Teslim Al</h6>
        </div>
        <div class="card-body bg-light py-3">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <label class="form-label fw-bold text-primary mb-1">Teslim Alınacak Teklifi Seçin</label>
                    <select id="offerSelect" class="form-select">
                        <option value="">-- Teklif Arayın veya Seçin --</option>
                        @foreach($activeOffers as $offer)
                            <option value="{{ $offer->id }}">Teklif No: {{ $offer->offer_no }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 text-end mt-4">
                    <button type="button" class="btn btn-danger fw-bold shadow-sm" id="btnFetchToReceive">
                        <i class="fas fa-search me-1"></i> TESLİM ALINACAKLARI GETİR
                    </button>
                </div>
            </div>
        </div>

        <div id="assignmentArea" style="display: none;">
            <div class="table-responsive border-top border-bottom">
                <table class="table table-hover table-sm mb-0 align-middle" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr>
                            <th width="40" class="text-center"><input type="checkbox" id="selectAllCheckbox" class="form-check-input" style="cursor:pointer;"></th>
                            <th width="150">Barkod</th>
                            <th>Açıklama / Parametre</th>
                            <th width="150">Mevcut Durum</th>
                            <th width="150" class="dynamic-col">Depo / Teslim Eden</th>
                        </tr>
                    </thead>
                    <tbody id="samplesTbody"></tbody>
                </table>
            </div>
            <div class="card-footer bg-white py-3 text-end" id="actionFooter"></div>
        </div>
    </div>

    {{-- TABLOLAR --}}
    <div class="card shadow mb-4">
        <div class="card-header bg-white p-0 border-bottom">
            <ul class="nav nav-tabs" id="prepTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active fw-bold px-4 py-3" data-bs-toggle="tab" href="#active" role="tab">
                        <i class="fas fa-hourglass-half text-warning me-1"></i> Bekleyen & Süren İşler
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold px-4 py-3" data-bs-toggle="tab" href="#history" role="tab">
                        <i class="fas fa-check-circle text-success me-1"></i> Tamamlanan Ön İşlemler
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold px-4 py-3" data-bs-toggle="tab" href="#footprint" role="tab">
                        <i class="fas fa-fingerprint text-info me-1"></i> Dijital Ayak İzi (Teslim Logları)
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content">
                
                {{-- AKTİF ÖN İŞLEMLER (TEKLİF BAZLI) --}}
                <div class="tab-pane fade show active p-3" id="active" role="tabpanel">
                    <div class="alert alert-info border-info shadow-sm mb-3">
                        <i class="fas fa-info-circle me-2"></i> Numunelere toplu ön işlem (öğütme, süzme, yakma vb.) uygulamak ve stoktan kimyasal düşmek için ilgili teklifin yanındaki <strong>İşlem Yap</strong> butonuna tıklayın.
                    </div>
                    <table class="table table-bordered table-hover align-middle dt-table" id="prepActiveTable" width="100%">
                        <thead class="table-dark">
                            <tr>
                                <th>Teklif No</th>
                                <th>Müşteri Bilgisi</th>
                                <th class="text-center">Ön İşlem Bekleyen</th>
                                <th class="text-center" width="150">Aksiyon</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($offersForPrep as $offer)
                            <tr>
                                <td class="fw-bold text-primary fs-5">{{ $offer->offer_no }}</td>
                                <td class="fw-bold text-danger"><i class="fas fa-user-secret me-1"></i> Müşteri Gizlidir</td>
                                <td class="text-center">
                                    <span class="badge bg-warning text-dark fs-6">{{ $offer->pending_prep_count ?? 0 }} Numune</span>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-primary w-100 fw-bold shadow-sm btn-open-bulk-modal" data-id="{{ $offer->id }}" data-no="{{ $offer->offer_no }}">
                                        <i class="fas fa-bolt me-1"></i> İŞLEM YAP
                                    </button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- TAMAMLANAN ÖN İŞLEMLER (TEKLİF BAZLI) --}}
                <div class="tab-pane fade p-3" id="history" role="tabpanel">
                    <table class="table table-bordered table-hover align-middle dt-table" id="prepHistoryTable" width="100%">
                        <thead class="table-dark">
                            <tr>
                                <th>Teklif No</th>
                                <th>Müşteri Bilgisi</th>
                                <th class="text-center">Tamamlanan İşlem Sayısı</th>
                                <th class="text-center" width="150">Aksiyon</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($completedOffersForPrep as $offer)
                            <tr>
                                <td class="fw-bold text-primary fs-5">{{ $offer->offer_no }}</td>
                                <td class="fw-bold text-danger"><i class="fas fa-user-secret me-1"></i> Müşteri Gizlidir</td>
                                <td class="text-center">
                                    <span class="badge bg-success fs-6">{{ $offer->completed_preps_count ?? 0 }} İşlem</span>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-dark w-100 fw-bold shadow-sm btn-view-completed" data-id="{{ $offer->id }}" data-no="{{ $offer->offer_no }}">
                                        <i class="fas fa-list me-1"></i> DETAY GÖR
                                    </button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- DİJİTAL AYAK İZİ --}}
                <div class="tab-pane fade p-3" id="footprint" role="tabpanel">
                    <table class="table table-bordered table-striped dt-table" id="prepFootprintTable" width="100%">
                        <thead class="table-info">
                            <tr>
                                <th width="120">Teklif No</th>
                                <th>İçerik</th>
                                <th>Teslim Eden (Kabul Personeli)</th>
                                <th>Teslim Alan (Analist)</th>
                                <th>Teslim Alma Notu</th>
                                <th class="text-center" width="100">Çıktı Al</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($labReceivedSamples as $offerId => $samplesGroup)
                                @php
                                    $first = $samplesGroup->first();
                                    $barcodeCount = $samplesGroup->count();
                                    $offerNo = $first->offer?->offer_no;
                                @endphp
                            <tr>
                                <td class="fw-bold text-secondary align-middle">{{ $offerNo ?? 'Teklifsiz (#'.($offerId ?: '-').')' }}</td>
                                <td class="align-middle">
                                    <span class="badge bg-primary fs-6">{{ $barcodeCount }} Adet Numune</span>
                                    <button class="btn btn-sm btn-link text-decoration-none ms-2 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#collapseBarcodes{{ $offerId }}">
                                        Barkodları Gör <i class="fas fa-chevron-down small"></i>
                                    </button>
                                    <div class="collapse mt-2" id="collapseBarcodes{{ $offerId }}">
                                        <div class="p-2 border rounded bg-light font-monospace small text-muted" style="max-height: 80px; overflow-y: auto;">
                                            {{ $samplesGroup->pluck('barcode')->implode(', ') }}
                                        </div>
                                    </div>
                                </td>
                                <td class="align-middle">
                                    <div class="fw-bold">{{ $first->acceptor->name ?? 'Bilinmiyor' }}</div>
                                    <small class="text-muted"><i class="fas fa-calendar-alt"></i> {{ $first->accepted_at ? $first->accepted_at->format('d.m.Y H:i') : '-' }}</small>
                                </td>
                                <td class="align-middle">
                                    <div class="fw-bold text-success">{{ $first->labAcceptor->name ?? 'Bilinmiyor' }}</div>
                                    <small class="text-muted"><i class="fas fa-check-double"></i> {{ $first->lab_accepted_at ? $first->lab_accepted_at->format('d.m.Y H:i') : '-' }}</small>
                                </td>
                                <td class="small align-middle">{{ $first->lab_acceptance_note ?: '-' }}</td>
                                <td class="text-center align-middle">
                                    @if($offerNo)
                                        <a href="{{ route('admin.sample-management.print-delivery', $offerNo) }}" target="_blank" class="btn btn-sm btn-dark w-100 fw-bold" title="Tamamlanmış Teslim Tutanak Formu">
                                            <i class="fas fa-print"></i> Form
                                        </a>
                                    @else
                                        <span class="badge bg-secondary">Form Yok</span>
                                    @endif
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

{{-- TESLİM ALMA MODALI --}}
<div class="modal fade" id="receiveModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold"><i class="fas fa-handshake me-1"></i> Laboratuvara Teslim Al</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="mb-3">
                    <label class="form-label fw-bold small">Teslim Alan Analist</label>
                    <input type="text" class="form-control fw-bold text-primary" value="{{ auth()->user()->name }}" readonly>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-bold small">Teslim Alma Notu (Opsiyonel)</label>
                    <textarea id="receiveNote" class="form-control" rows="2" placeholder="Hasar, gecikme vb. varsa belirtiniz..."></textarea>
                </div>
            </div>
            <div class="modal-footer p-2">
                <button type="button" class="btn btn-danger w-100 fw-bold" id="btnConfirmReceive">TESLİM ALIYORUM</button>
            </div>
        </div>
    </div>
</div>

{{-- TOPLU ÖN İŞLEM VE STOK DÜŞME MODALI --}}
<div class="modal fade" id="bulkPrepModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content border-0 bg-light">
            <form id="bulkPrepForm" class="d-flex flex-column h-100 w-100">
                @csrf
                <div class="modal-header bg-primary text-white py-3 shadow-sm" style="z-index: 10;">
                    <h5 class="modal-title fw-bold"><i class="fas fa-flask me-2"></i> Toplu Ön İşlem Uygulama - Teklif: <span id="modalOfferNo" class="text-warning"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body bg-light p-0 d-flex flex-column">
                    <div class="p-4 bg-white border-bottom shadow-sm">
                        <h6 class="fw-bold text-dark mb-3"><i class="fas fa-cogs me-1 text-primary"></i> Gelişmiş Ön İşlem Parametreleri</h6>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Uygulanacak İşlem <span class="text-danger">*</span></label>
                                <select name="process_name" class="form-select border-primary" required>
                                    <option value="">Seçiniz...</option>
                                    <option value="Ekstraksiyon">Ekstraksiyon</option>
                                    <option value="Süzme / Filtrasyon">Süzme / Filtrasyon</option>
                                    <option value="Öğütme / Parçalama">Öğütme / Parçalama</option>
                                    <option value="Titrasyon">Titrasyon</option>
                                    <option value="Mikrodalga Yakma (Digestion)">Mikrodalga Yakma (Digestion)</option>
                                    <option value="Kurutma / Nem Alma">Kurutma / Nem Alma</option>
                                    <option value="Seyreltme">Seyreltme</option>
                                    <option value="Kimyasal İşlemler">Kimyasal İşlemler</option>
                                    <option value="Ön İşlem Yok">Ön İşlem Yok</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Kullanılan Cihaz (Opsiyonel)</label>
                                <select name="device_id" class="form-select select2-modal">
                                    <option value="">Manuel / Yok</option>
                                    @foreach($devices as $d)
                                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Sorumlu Personel</label>
                                <select name="technician_id" class="form-select select2-modal">
                                    <option value="{{ auth()->id() }}">Kendim ({{ auth()->user()->name }})</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">İşlem Metodu (Opsiyonel)</label>
                                <select name="method_used" class="form-select select2-modal">
                                    <option value="">Seçiniz / Manuel</option>
                                    @foreach($methods as $m)
                                        <option value="{{ $m->code }} - {{ $m->name }}">{{ $m->code }} - {{ $m->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 mt-4">
                                <div class="p-3 border rounded bg-warning-subtle border-warning">
                                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom border-warning pb-2">
                                        <h6 class="fw-bold text-dark m-0"><i class="fas fa-vials me-1 text-primary"></i> Kimyasal / Sarf Malzeme Kullanımı (Stoktan Düşülecek)</h6>
                                        <button type="button" class="btn btn-sm btn-success fw-bold shadow-sm" id="btnAddChemicalRow"><i class="fas fa-plus me-1"></i> Yeni Kimyasal Ekle</button>
                                    </div>
                                    
                                    <div id="chemicalRowsContainer">
                                        <div class="row align-items-center g-2 chemical-row mb-3 p-3 bg-white border rounded shadow-sm">
                                            
                                            <div class="col-md-4">
                                                <label class="form-label small fw-bold mb-1 text-muted">Kullanılan Kimyasal</label>
                                                <select name="materials[]" class="form-select material-select" style="width: 100%;">
                                                    <option value="" data-unit="" data-stock="0">-- Kullanılmadıysa Boş Bırakın --</option>
                                                    @foreach($chemicals as $chem)
                                                        @php
                                                            $skt = $chem->expiry_date ? \Carbon\Carbon::parse($chem->expiry_date)->format('d.m.Y') : '';
                                                        @endphp
                                                        <option value="{{ $chem->id }}" data-unit="{{ strtolower($chem->unit) }}" data-skt="{{ $skt }}" data-stock="{{ $chem->total_stock ?? 0 }}">
                                                            {{ $chem->name }} ({{ $chem->sku }}) - Stok: {{ number_format($chem->total_stock ?? 0, 2) }} {{ $chem->unit }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-3">
                                                <label class="form-label small fw-bold mb-1 text-muted">Numune Başı Miktar</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="0.000001" min="0" name="material_quantities[]" class="form-control material-quantity" placeholder="Örn: 5">
                                                    <select name="material_usage_units[]" class="form-select bg-light text-primary fw-bold usage-unit-select" style="min-width: 120px; width: auto; flex-shrink: 0;">
                                                        <option value="">Birim</option>
                                                    </select>
                                                </div>
                                                <small class="text-danger unit-warning mt-1" style="font-size: 0.65rem; display:none; line-height: 1.1; display:block;"></small>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="stock-preview-box p-2 rounded preview-box" style="display:none; font-size: 0.8rem;">
                                                    <div class="d-flex justify-content-between border-bottom pb-1 mb-1">
                                                        <span class="text-muted"><i class="fas fa-box-open me-1"></i>Mevcut Stok:</span>
                                                        <span class="fw-bold preview-current text-dark">0</span>
                                                    </div>
                                                    <div class="d-flex justify-content-between border-bottom pb-1 mb-1">
                                                        <span class="text-muted" title="Seçili Numune x Birim Miktar"><i class="fas fa-minus-circle text-danger me-1"></i>Toplam Çıkış:</span>
                                                        <span class="fw-bold preview-usage text-danger">0</span>
                                                    </div>
                                                    <div class="d-flex justify-content-between">
                                                        <span class="text-muted fw-bold"><i class="fas fa-equals text-success me-1"></i>Kalan Stok:</span>
                                                        <span class="fw-bold preview-remaining text-success" style="font-size: 0.9rem;">0</span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-1 text-end">
                                                <button type="button" class="btn btn-outline-danger btn-sm btn-remove-chemical" style="display: none;" title="Bu kimyasalı listeden çıkar"><i class="fas fa-trash"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label small fw-bold">Açık Gözlemler / Notlar</label>
                                <textarea name="observations" class="form-control" rows="2" placeholder="Tüm denetçilerin görebileceği işlem notları..."></textarea>
                            </div>
                            
                            <div class="col-12 secret-note-area mt-3" style="display: none;">
                                <div class="p-3 border rounded border-danger bg-dark text-white shadow-inner">
                                    <h6 class="fw-bold text-danger mb-2"><i class="fas fa-user-secret me-1"></i> GİZLİ NOT ALANI (Sadece Analistler Görebilir)</h6>
                                    <textarea name="secret_note" class="form-control bg-secondary text-white border-0" rows="3" placeholder="size özel notlarınızı buraya yazabilirsiniz..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 d-flex flex-column flex-grow-1" style="min-height: 0;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold text-dark m-0"><i class="fas fa-barcode me-1 text-primary"></i> İşlem Uygulanacak Numuneler</h6>
                            
                            <div class="d-flex align-items-center gap-3">
                                <div class="d-flex align-items-center">
                                    <select id="prepPageSize" class="form-select form-select-sm" style="width: 80px; border-radius: 20px;">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                        <option value="-1">Tümü</option>
                                    </select>
                                    <span class="small text-muted ms-2">kayıt göster</span>
                                </div>
                                <div class="input-group input-group-sm w-auto shadow-sm">
                                    <span class="input-group-text bg-light text-muted border-primary" style="border-radius: 20px 0 0 20px;"><i class="fas fa-search"></i></span>
                                    <input type="text" id="prepSampleSearch" class="form-control border-primary" placeholder="Barkod veya İçerik Ara..." style="min-width: 200px; border-radius: 0 20px 20px 0;">
                                </div>
                            </div>
                        </div>

                        <div class="border rounded bg-white custom-prep-scroll shadow-sm">
                            <table class="table table-hover table-sm align-middle mb-0" id="modalBulkTable">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40" class="text-center">
                                            <input type="checkbox" id="modalCheckAll" class="form-check-input" style="transform: scale(1.2); cursor:pointer;" checked>
                                        </th>
                                        <th width="240">Barkod</th>
                                        <th width="200">Ölçüm Parametresi</th>
                                        <th width="400">İstenen Ölçümler</th>
                                        <th width="200">Açıklama / İçerik</th>
                                        <th width="130">Mevcut Durum</th>
                                    </tr>
                                </thead>
                                <tbody id="modalBulkBody"></tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="small text-muted fw-bold" id="prepPageInfo">0 kayıttan 0 - 0 arası gösteriliyor</div>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary fw-bold" id="prepBtnPrev"><i class="fas fa-chevron-left me-1"></i> Önceki</button>
                                <button type="button" class="btn btn-outline-secondary fw-bold" id="prepBtnNext">Sonraki <i class="fas fa-chevron-right ms-1"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white py-3 shadow-lg border-top" style="z-index: 10;">
                    <button type="button" class="btn btn-secondary fw-bold px-4" data-bs-dismiss="modal">İPTAL</button>
                    <button type="submit" class="btn btn-success fw-bold px-5 shadow" id="btnSubmitBulkPrep">
                        <i class="fas fa-check-double me-2"></i> İŞLEMİ TAMAMLA VE STOKTAN DÜŞ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- TAMAMLANAN İŞLEMLER DETAY MODALI --}}
<div class="modal fade" id="completedPrepModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold m-0"><i class="fas fa-check-circle me-2"></i> Tamamlanan Ön İşlemler - Teklif: <span id="modalCompletedOfferNo" class="text-warning"></span></h5>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-danger fw-bold shadow-sm" id="btnRevertAllPreps" data-offer-id="">
                        <i class="fas fa-trash-restore-alt me-1"></i> TÜMÜNÜ GERİ AL
                    </button>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body bg-light p-4">
                <div class="table-responsive border rounded bg-white">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Barkod</th>
                                <th>İşlem Adı</th>
                                <th>Sorumlu</th>
                                <th>Bitiş Tarihi</th>
                                <th>Açık Notlar</th>
                            </tr>
                        </thead>
                        <tbody id="modalCompletedBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">KAPAT</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>window.jQuery || document.write('<script src="https://code.jquery.com/jquery-3.6.0.min.js"><\/script>')</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    if (typeof toastr !== 'undefined') {
        toastr.options = { "closeButton": true, "progressBar": true };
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

    function initPrepDataTable(selector) {
        let $tbl = $(selector);
        if ($tbl.length && !$.fn.DataTable.isDataTable($tbl)) {
            $tbl.DataTable({
                language: dtTurkish,
                deferRender: true,
                order: false
            });
        }
    }

    initPrepDataTable('#prepActiveTable');

    $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        let target = $(e.target).attr('href');
        if (target === '#history') initPrepDataTable('#prepHistoryTable');
        else if (target === '#footprint') initPrepDataTable('#prepFootprintTable');
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    });

    $('#offerSelect').select2({ theme: 'bootstrap-5', placeholder: "Teklif Ara veya Seçin..." });

    $(document).keydown(function(e) {
        if (e.ctrlKey && e.shiftKey && e.key.toLowerCase() === 'x') {
            e.preventDefault();
            $('.secret-note-area').slideToggle('fast', function() {
                if ($(this).is(':visible')) {
                    toastr.error('Ajan Modu Aktif: Gizli not alanı açıldı.', 'UYARI', {timeOut: 2000, "positionClass": "toast-bottom-right"});
                } else {
                    toastr.info('Gizli mod kapatıldı.', 'Ajan Modu');
                }
            });
        }
    });

    $('.select2-modal').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('#bulkPrepModal'),
        width: '100%'
    });

    function initMaterialSelect() {
        $('.material-select').select2({
            theme: 'bootstrap-5',
            dropdownParent: $('#bulkPrepModal'),
            width: '100%',
            templateResult: function(data) {
                if (!data.id) return data.text;
                let skt = $(data.element).data('skt');
                if (skt) return $('<span>' + data.text + ' <span class="text-danger fw-bold ms-2">[SKT: ' + skt + ']</span></span>');
                return data.text;
            },
            templateSelection: function(data) {
                if (!data.id) return data.text;
                let skt = $(data.element).data('skt');
                if (skt) return $('<span>' + data.text + ' <span class="text-danger fw-bold ms-2">[SKT: ' + skt + ']</span></span>');
                return data.text;
            }
        });
    }

    initMaterialSelect();

    function updateChemicalPreviews() {
        let checkedSamplesCount = $('.modal-sample-cb:checked').length;

        $('.chemical-row').each(function() {
            let row = $(this);
            let select = row.find('.material-select');
            let selectedOption = select.find(':selected');
            
            let matId = select.val();
            let previewBox = row.find('.stock-preview-box');
            let warningText = row.find('.unit-warning');
            
            if (!matId) {
                previewBox.hide();
                warningText.hide();
                return;
            }

            let baseUnit = selectedOption.data('unit');
            let currentStock = parseFloat(selectedOption.data('stock')) || 0;
            let rawInputQty = row.find('.material-quantity').val().replace(',', '.');
            let inputQty = parseFloat(rawInputQty) || 0;
            let usageUnit = row.find('.usage-unit-select').val() || baseUnit;
            
            let convertedQtyPerSample = inputQty;
            if ((baseUnit === 'litre' || baseUnit === 'l') && usageUnit === 'ml') {
                convertedQtyPerSample = inputQty / 1000;
            } else if ((baseUnit === 'kg' || baseUnit === 'kilogram') && usageUnit === 'gr') {
                convertedQtyPerSample = inputQty / 1000;
            } else if ((baseUnit === 'kg' || baseUnit === 'kilogram') && usageUnit === 'mg') {
                convertedQtyPerSample = inputQty / 1000000;
            } else if ((baseUnit === 'gr' || baseUnit === 'gram') && usageUnit === 'mg') {
                convertedQtyPerSample = inputQty / 1000;
            }

            let totalUsage = convertedQtyPerSample * checkedSamplesCount;
            let remainingStock = currentStock - totalUsage;

            let bUnitUpper = baseUnit ? baseUnit.toUpperCase() : '';
            row.find('.preview-current').text(currentStock.toFixed(3) + ' ' + bUnitUpper);
            row.find('.preview-usage').text(totalUsage.toFixed(3) + ' ' + bUnitUpper + ' (' + checkedSamplesCount + ' Numune)');
            
            let remainingEl = row.find('.preview-remaining');
            remainingEl.text(remainingStock.toFixed(3) + ' ' + bUnitUpper);
            
            if (remainingStock < 0) {
                remainingEl.removeClass('text-success').addClass('text-danger fw-bold');
                warningText.html('<i class="fas fa-exclamation-triangle"></i> DİKKAT: Yetersiz stok!').show();
            } else {
                remainingEl.removeClass('text-danger fw-bold').addClass('text-success');
                if (baseUnit !== usageUnit && usageUnit !== '') {
                    warningText.text(`Sistem toplamda ${totalUsage.toFixed(3)} ${bUnitUpper} olarak düşecektir.`).show();
                } else {
                    warningText.hide();
                }
            }

            previewBox.fadeIn('fast');
        });
    }

    $(document).on('change', '.material-select', function() {
        let baseUnit = $(this).find(':selected').data('unit');
        let row = $(this).closest('.chemical-row');
        let unitSelect = row.find('.usage-unit-select');
        
        unitSelect.empty();

        if (!baseUnit) {
            unitSelect.append('<option value="">Birim</option>');
            updateChemicalPreviews();
            return;
        }

        if (baseUnit === 'litre' || baseUnit === 'l') {
            unitSelect.append('<option value="litre">Litre</option>');
            unitSelect.append('<option value="ml" selected>ml</option>');
        } else if (baseUnit === 'kg' || baseUnit === 'kilogram') {
            unitSelect.append('<option value="kg">kg</option>');
            unitSelect.append('<option value="gr">gr</option>');
            unitSelect.append('<option value="mg">mg</option>');
        } else if (baseUnit === 'gr' || baseUnit === 'gram') {
            unitSelect.append('<option value="gr">gr</option>');
            unitSelect.append('<option value="mg">mg</option>');
        } else {
            unitSelect.append(`<option value="${baseUnit}">${baseUnit.toUpperCase()}</option>`);
        }
        
        updateChemicalPreviews();
    });

    $(document).on('input', '.material-quantity', updateChemicalPreviews);$(document).on('change', '.usage-unit-select', updateChemicalPreviews);
    $(document).on('change', '.modal-sample-cb', updateChemicalPreviews);$(document).on('change', '#modalCheckAll', function() {
        $('.modal-sample-cb').prop('checked',$(this).is(':checked'));
        updateChemicalPreviews();
    });

    $('#btnAddChemicalRow').click(function() {
        let firstRow = $('.chemical-row').first();
        firstRow.find('select.material-select').select2('destroy');
        
        let newRow = firstRow.clone();
        newRow.find('select.material-select').val(''); 
        newRow.find('input[type="number"]').val(''); 
        newRow.find('.usage-unit-select').empty().append('<option value="">Birim</option>'); 
        newRow.find('.stock-preview-box').hide();
        newRow.find('.unit-warning').hide();
        newRow.find('.btn-remove-chemical').show(); 
        
        $('#chemicalRowsContainer').append(newRow);
        initMaterialSelect();
    });

    $(document).on('click', '.btn-remove-chemical', function() {$(this).closest('.chemical-row').remove();
        updateChemicalPreviews();
    });

    $('#bulkPrepModal').on('hidden.bs.modal', function () {
        $('.chemical-row:not(:first)').remove(); 
        $('.chemical-row:first').find('select.material-select').val('').trigger('change');$('.chemical-row:first').find('input[type="number"]').val('');
        $('.stock-preview-box').hide();
    });

    function loadTable(url, mode) {
        let offerId = $('#offerSelect').val();
        if(!offerId) return toastr.warning('Lütfen bir teklif seçin.');

        let tbody = $('#samplesTbody');
        tbody.html('<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></td></tr>');
        
        $.ajax({
            url: url, type: "GET", data: { offer_id: offerId },
            success: function(res) {
                if(res.status === 'success') {
                    let html = '';
                    res.data.forEach(function(item) {
                        let dynamicCol = (item.acceptor ? item.acceptor.name : '-') + '<br><small>'+(item.storage_location ? item.storage_location.name : '')+'</small>';
                        html += `
                        <tr class="sample-row">
                            <td class="text-center"><input type="checkbox" class="form-check-input sample-checkbox" value="${item.id}" style="width:1.3em; height:1.3em;"></td>
                            <td class="font-monospace fw-bold text-primary">${item.barcode}</td>
                            <td>${item.analysis_summary || '-'}</td>
                            <td><span class="badge bg-warning text-dark">${item.global_status || 'Kabul Edildi'}</span></td>
                            <td class="small">${dynamicCol}</td>
                        </tr>`;
                    });
                    tbody.html(html);
                    $('#actionFooter').html(`
                        <button class="btn btn-danger fw-bold px-4 shadow-sm" type="button" data-bs-toggle="modal" data-bs-target="#receiveModal">
                            <i class="fas fa-check-double me-1"></i> SEÇİLİ NUMUNELERİ TESLİM AL
                        </button>`);
                    $('#assignmentArea').slideDown();
                } else {
                    $('#assignmentArea').hide();
                    toastr.info(res.message);
                }
            }
        });
    }

    $('#btnFetchToReceive').click(() => loadTable("{{ route('admin.sample-preparations.get-pending-receipt') }}", 'receive'));
    $('#selectAllCheckbox').change(function() { $('.sample-checkbox').prop('checked',$(this).is(':checked')); });

    $('#btnConfirmReceive').click(function() {
        let selected = [];
        $('.sample-checkbox:checked').each(function() { selected.push($(this).val()); });
        if(selected.length === 0) return toastr.warning('Lütfen numune seçin.');

        let btn = $(this); btn.prop('disabled', true).text('KAYDEDİLİYOR...');
        $.post("{{ route('admin.sample-preparations.receive-samples') }}", {
            _token: "{{ csrf_token() }}", sample_ids: selected, note: $('#receiveNote').val()
        }, function(res) {
            toastr.success(res.message); setTimeout(()=> location.reload(), 1500);
        }).fail(function() { toastr.error('Hata oluştu.'); btn.prop('disabled', false).text('TESLİM ALIYORUM'); });
    });

    let prepCurrentPage = 1;
    let prepPageSize = 10;
    let prepFilteredRows = [];

    $(document).on('click', '.btn-open-bulk-modal', function() {
        let offerId = $(this).data('id');
        let offerNo = $(this).data('no');$('#modalOfferNo').text(offerNo);
        $('#modalBulkBody').html('<tr><td colspan="6" class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><br>Numuneler yükleniyor...</td></tr>');
        
        $('#prepSampleSearch').val(''); 
        prepCurrentPage = 1; 
        $('#prepPageSize').val('10'); 
        prepPageSize = 10;
        
        let modal = new bootstrap.Modal(document.getElementById('bulkPrepModal'));
        modal.show();

        $.ajax({
            url: "/admin/sample-preparations/get-offer-samples-for-prep/" + offerId,
            type: "GET",
            success: function(res) {
                if (res.status === 'success') {
                    let html = '';
                    res.data.forEach(function(s) {
                        let paramName = s.analysis_summary || '-';
                        let desc = s.description || '-';
                        
                        let subParamsHtml = '-';
                        if (s.sub_parameter_names && s.sub_parameter_names.length > 0) {
                            subParamsHtml = s.sub_parameter_names;
                        } else if (s.selected_sub_parameters && s.selected_sub_parameters.length > 0) {
                            subParamsHtml = `<span class="badge bg-info">${s.selected_sub_parameters.length} Alt Parametre</span>`;
                        }
                        
                        html += `
                        <tr class="prep-modal-row">
                            <td class="text-center">
                                <input type="checkbox" name="sample_ids[]" value="${s.id}" class="form-check-input modal-sample-cb" checked style="transform: scale(1.2); cursor:pointer;">
                            </td>
                            <td class="fw-bold font-monospace text-primary">${s.barcode}</td>
                            <td class="small fw-bold text-dark lh-sm">${paramName}</td>
                            <td class="small text-danger fw-bold lh-sm" title="${subParamsHtml}">
                                <div style="max-height:40px; overflow:hidden; text-overflow:ellipsis;">${subParamsHtml}</div>
                            </td>
                            <td class="small text-muted lh-sm" title="${desc}">
                                <div style="max-height:40px; overflow:hidden; text-overflow:ellipsis;">${desc}</div>
                            </td>
                            <td><span class="badge bg-warning text-dark">${s.global_status || 'İşlem Bekliyor'}</span></td>
                        </tr>`;
                    });
                    $('#modalBulkBody').html(html);
                    $('#modalCheckAll').prop('checked', true);
                    
                    renderPrepTable();
                    updateChemicalPreviews();
                } else {
                    $('#modalBulkBody').html(`<tr><td colspan="6" class="text-center py-5 text-danger fw-bold">${res.message}</td></tr>`);
                }
            },
            error: function() {
                $('#modalBulkBody').html('<tr><td colspan="6" class="text-center py-5 text-danger fw-bold">Hata oluştu!</td></tr>');
            }
        });
    });

    function renderPrepTable() {
        let rows = $('#modalBulkBody tr.prep-modal-row');
        let search = $('#prepSampleSearch').val().toLowerCase();
        
        prepFilteredRows = [];
        
        rows.each(function() {
            if ($(this).text().toLowerCase().indexOf(search) > -1) { prepFilteredRows.push(this); } else {$(this).hide();
            }
        });

        let total = prepFilteredRows.length;
        let totalPages = prepPageSize === -1 ? 1 : Math.ceil(total / prepPageSize);
        
        if (prepCurrentPage > totalPages) prepCurrentPage = totalPages || 1;

        let start = prepPageSize === -1 ? 0 : (prepCurrentPage - 1) * prepPageSize;
        let end = prepPageSize === -1 ? total : start + prepPageSize;

        for (let i = 0; i < total; i++) {
            if (i >= start && i < end) {
                $(prepFilteredRows[i]).show();
            } else {
                $(prepFilteredRows[i]).hide();
            }
        }

        let infoStart = total === 0 ? 0 : start + 1;
        let infoEnd = end > total ? total : end;
        $('#prepPageInfo').text(`${total} kayıttan ${infoStart} - ${infoEnd} arası gösteriliyor`);

        $('#prepBtnPrev').prop('disabled', prepCurrentPage === 1);
        $('#prepBtnNext').prop('disabled', prepCurrentPage === totalPages || totalPages === 0);
    }

    $('#prepSampleSearch').on('keyup', function() {
        prepCurrentPage = 1; 
        renderPrepTable();
    });

    $('#prepPageSize').on('change', function() {
        prepPageSize = parseInt($(this).val());
        prepCurrentPage = 1; 
        renderPrepTable();
    });

    $('#prepBtnPrev').click(function() {
        if (prepCurrentPage > 1) { 
            prepCurrentPage--; 
            renderPrepTable(); 
        }
    });

    $('#prepBtnNext').click(function() {
        prepCurrentPage++; 
        renderPrepTable();
    });

    $('#bulkPrepForm').on('submit', function(e) {
        e.preventDefault();
        
        if ($('.modal-sample-cb:checked').length === 0) {
            toastr.warning('Lütfen işlem uygulanacak en az bir numune seçin!');
            return;
        }

        let btn = $('#btnSubmitBulkPrep');
        let origText = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> İŞLENİYOR...');

        $.ajax({
            url: "{{ route('admin.sample-preparations.bulk-complete') }}",
            type: "POST",
            data: $(this).serialize(),
            success: function(res) {
                if (res.status === 'success') {
                    toastr.success(res.message);
                    $('#bulkPrepModal').modal('hide');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    toastr.error(res.message);
                    btn.prop('disabled', false).html(origText);
                }
            },
            error: function(xhr) {
                let err = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Kayıt sırasında hata oluştu!';
                toastr.error(err);
                btn.prop('disabled', false).html(origText);
            }
        });
    });

    $(document).on('click', '.btn-view-completed', function() {
        let offerId = $(this).data('id');
        let offerNo = $(this).data('no');$('#btnRevertAllPreps').data('offer-id', offerId);
        $('#modalCompletedOfferNo').text(offerNo);
        $('#modalCompletedBody').html('<tr><td colspan="5" class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-success"></i><br>Detaylar yükleniyor...</td></tr>');
        
        let modal = new bootstrap.Modal(document.getElementById('completedPrepModal'));
        modal.show();

        $.ajax({
            url: "/admin/sample-preparations/get-completed-offer-preps/" + offerId,
            type: "GET",
            success: function(res) {
                if (res.status === 'success') {
                    let html = '';
                    res.data.forEach(function(p) {
                        let barcode = p.sample ? p.sample.barcode : '-';
                        let tech = p.technician ? p.technician.name : '-';
                        let date = p.completed_at ? new Date(p.completed_at).toLocaleString('tr-TR', {day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit'}) : '-';
                        let obs = p.observations || '-';
                        
                        let secretHtml = '';
                        if(p.secret_note) {
                            secretHtml = `<div class="secret-note-area mt-2 text-danger small fw-bold p-2 bg-dark rounded border border-danger shadow-inner" style="display:none;">
                                <i class="fas fa-user-secret"></i> Gizli Not: ${p.secret_note}
                            </div>`;
                        }

                        html += `
                        <tr>
                            <td class="fw-bold font-monospace text-primary">${barcode}</td>
                            <td><span class="badge bg-info text-dark">${p.process_name}</span></td>
                            <td>${tech}</td>
                            <td><small class="text-muted"><i class="fas fa-clock"></i> ${date}</small></td>
                            <td>
                                ${obs}
                                ${secretHtml}
                                <div class="mt-2 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold btn-revert-prep" data-id="${p.id}" data-name="${p.process_name}">
                                        <i class="fas fa-undo me-1"></i> İşlemi Geri Al (Stoğu İade Et)
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                    });
                    $('#modalCompletedBody').html(html);
                } else {
                    $('#modalCompletedBody').html(`<tr><td colspan="5" class="text-center py-5 text-danger fw-bold">${res.message}</td></tr>`);
                }
            },
            error: function() {
                $('#modalCompletedBody').html('<tr><td colspan="5" class="text-center py-5 text-danger fw-bold">Hata oluştu!</td></tr>');
            }
        });
    });

    $(document).on('click', '.btn-revert-prep', function() {
        let prepId = $(this).data('id');
        let processName = $(this).data('name');
        let btn = $(this);

        if(confirm(`DİKKAT: ${processName} işlemini iptal edeceksiniz. Düşülen kimyasallar stoka geri eklenecektir. Emin misiniz?`)) {
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> İade Ediliyor...');
            
            $.ajax({
                url: "/admin/sample-preparations/revert/" + prepId,
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    _method: "DELETE"
                },
                success: function(res) {
                    if(res.status === 'success') {
                        toastr.success(res.message);
                        btn.closest('tr').fadeOut(400, function() { $(this).remove(); });
                    } else {
                        toastr.error(res.message);
                        btn.prop('disabled', false).html('<i class="fas fa-undo me-1"></i> İşlemi Geri Al (Stoğu İade Et)');
                    }
                },
                error: function(xhr) {
                    toastr.error('Sistem hatası oluştu!');
                    btn.prop('disabled', false).html('<i class="fas fa-undo me-1"></i> İşlemi Geri Al (Stoğu İade Et)');
                }
            });
        }
    });

    $('#btnRevertAllPreps').on('click', function() {
        let offerId = $(this).data('offer-id');
        let btn = $(this);

        if(confirm(`DİKKAT: Bu teklife ait TÜM tamamlanmış ön işlemleri geri alacaksınız. Düşülen bütün stoklar iade edilecek. Emin misiniz?`)) {
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> İADE EDİLİYOR...');
            
            $.ajax({
                url: "/admin/sample-preparations/revert-all/" + offerId,
                type: "POST",
                data: { _token: "{{ csrf_token() }}" },
                success: function(res) {
                    if(res.status === 'success') {
                        toastr.success(res.message);
                        $('#completedPrepModal').modal('hide');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        toastr.error(res.message);
                        btn.prop('disabled', false).html('<i class="fas fa-trash-restore-alt me-1"></i> TÜMÜNÜ GERİ AL');
                    }
                },
                error: function(xhr) {
                    toastr.error('Sistem hatası oluştu! Rota bulunamadı.');
                    btn.prop('disabled', false).html('<i class="fas fa-trash-restore-alt me-1"></i> TÜMÜNÜ GERİ AL');
                }
            });
        }
    });

});
</script>
@endpush