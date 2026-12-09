@extends('layouts.admin')

@push('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
    .bg-success-soft { background-color: #e3f9ed; }
    .bg-light-soft { background-color: #f8f9fa; }
    .bg-warning-soft { background-color: #fff9e6; }
    .bg-yellow-soft { background-color: #fffdec !important; }
    .fw-900 { font-weight: 900; }
    .form-control-sm, .form-select-sm { font-size: 0.75rem; }
    label.small { margin-bottom: 2px; }
    .readonly-field { background-color: #f8f9fa !important; cursor: not-allowed; }

    /* Şablon Seçim Modalı Stilleri */
    .template-item {
        padding: 15px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        background: white;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
    }
    .template-item:hover {
        border-color: #0d6efd;
        background: #f0f7ff;
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(13, 110, 253, 0.15);
    }
    .template-item i {
        font-size: 2rem;
        margin-bottom: 10px;
        color: #6c757d;
    }
    .template-item:hover i {
        color: #0d6efd;
    }
    .template-name {
        font-weight: 600;
        color: #343a40;
        font-size: 0.9rem;
    }
    .template-type {
        font-size: 0.75rem;
        color: #adb5bd;
        margin-top: 4px;
        text-transform: uppercase;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    {{-- ÜST AKSİYON ÇUBUĞU --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="text-primary fw-bold mb-0 text-uppercase">
            <i class="fas fa-file-invoice-dollar me-2"></i>TEKLİF DETAYI
        </h5>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-primary px-3 fw-bold shadow-sm" onclick="openPrintTemplateModal({{ $offer->id }}, 'odt');">
                <i class="fas fa-file-word me-1"></i> WORD İNDİR
            </button>
            <button type="button" class="btn btn-sm btn-danger px-3 fw-bold shadow-sm" onclick="openPrintTemplateModal({{ $offer->id }}, 'pdf');">
                <i class="fas fa-file-pdf me-1"></i> PDF İNDİR
            </button>
            <a href="{{ route('admin.offers.edit', $offer->id) }}" class="btn btn-sm btn-warning px-4 fw-bold shadow-sm">
                <i class="fas fa-edit me-1"></i> DÜZENLE
            </a>
            <a href="{{ route('admin.offers.index') }}" class="btn btn-sm btn-secondary px-4 fw-bold shadow-sm">
                <i class="fas fa-arrow-left me-1"></i> GERİ DÖN
            </a>
        </div>
    </div>

    {{-- ÜST 3'LÜ BİLGİ PANELİ --}}
    <div class="row g-3 small">
        {{-- 1. BÖLÜM: TEKLİF BİLGİLERİ --}}
        <div class="col-xl-4">
            <div class="card shadow-none border h-100">
                <div class="card-header bg-light py-1 text-danger fw-bold border-bottom text-uppercase">Teklif Bilgileri</div>
                <div class="card-body p-3">
                    <div class="mb-1 row align-items-center">
                        <label class="col-sm-4 text-muted">Talep No:</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->request_no ?? '-' }}" readonly>
                        </div>
                    </div>
                    <div class="mb-1 row align-items-center">
    <label class="col-sm-4 text-muted">Teklif No / Rev:</label>
    <div class="col-sm-8 d-flex gap-1">
        <input type="text" class="form-control form-control-sm readonly-field fw-bold text-primary" value="{{ $offer->offer_no }}" readonly>
        @if($offer->revision_number > 0)
            <span class="badge bg-danger d-flex align-items-center" title="Revizyon Nedeni: {{ $offer->revision_note }}">Rev. {{ $offer->revision_number }}</span>
        @endif
    </div>
</div>
                    <div class="mb-1 row align-items-center">
                        <label class="col-sm-4 text-danger fw-bold">Müşteri Adı:</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->customer->name ?? '-' }}" readonly>
                        </div>
                    </div>
                    <div class="mb-1 row align-items-center">
                        <label class="col-sm-4">Kontak Adı:</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->contact->full_name ?? '-' }}" readonly>
                        </div>
                    </div>
                    <div class="mb-1 row align-items-center">
                        <label class="col-sm-4 text-dark fw-bold">Teklif Kapsamı:</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control form-control-sm readonly-field fw-bold" value="{{ $offer->scopeType->name ?? '-' }}" readonly>
                        </div>
                    </div>
                    <div class="mb-1 row align-items-center">
                        <label class="col-sm-4 text-danger fw-bold">Teklif Tarihi:</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->offer_date ? \Carbon\Carbon::parse($offer->offer_date)->format('d.m.Y') : '-' }}" readonly>
                        </div>
                    </div>
                    <div class="mb-1 row align-items-center">
                        <label class="col-sm-4">Geçerlilik Tarihi:</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->valid_until ? \Carbon\Carbon::parse($offer->valid_until)->format('d.m.Y') : '-' }}" readonly>
                        </div>
                    </div>
                    <div class="mb-1 row align-items-center">
                        <label class="col-sm-4">Hatırlatma Tarihi:</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->reminder_date ? \Carbon\Carbon::parse($offer->reminder_date)->format('d.m.Y') : '-' }}" readonly>
                        </div>
                    </div>
                    <div class="mb-0 row align-items-center">
                        <label class="col-sm-4 text-nowrap">Ödeme Şekli:</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->payment_method ?? '-' }}" readonly>
                        </div>
                    </div>
                    <div class="mb-0 row align-items-center">
                        <label class="col-sm-4">Teklif Onayı:</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control form-control-sm readonly-field bg-light fw-bold text-primary" value="{{ $offer->status ?? 'Açık' }}" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. BÖLÜM: DİĞER BİLGİLER --}}
        <div class="col-xl-4">
            <div class="card shadow-none border h-100">
                <div class="card-header bg-light py-1 text-danger fw-bold border-bottom text-uppercase">Diğer Bilgiler</div>
                <div class="card-body p-3">
                    <div class="mb-2">
                        <label class="small text-muted fw-bold">Müşteri Adres Tipi:</label>
                        <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->address_type ?? '-' }}" readonly>
                    </div>
                    <div class="mb-2">
                        <label class="small text-muted fw-bold">Müşteri Adresi:</label>
                        {{-- Akıllı Yedek: Teklifte adres boşsa, otomatik olarak Müşteri kartındaki address1 veya address bilgisini çeker --}}
                        <textarea class="form-control form-control-sm readonly-field" rows="3" readonly>{{ !empty($offer->address) ? $offer->address : ($offer->customer->address1 ?? $offer->customer->address ?? 'Adres belirtilmemiş') }}</textarea>
                    </div>
                    <div class="mb-2">
                        <label class="small text-muted fw-bold">Açıklama / Notlar:</label>
                        <textarea class="form-control form-control-sm readonly-field" rows="3" readonly>{{ $offer->description ?? '-' }}</textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="small fw-bold">Gerçekleşme İhtimali (%):</label>
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->probability ?? '0' }}" readonly>
                        </div>
                        <div class="col-6">
                            <label class="small fw-bold text-nowrap">Gerçekleşme Tarihi:</label>
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->probability_date ? \Carbon\Carbon::parse($offer->probability_date)->format('d.m.Y') : '-' }}" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. BÖLÜM: DANIŞMAN BİLGİLER --}}
        <div class="col-xl-4">
            <div class="card shadow-none border h-100">
                <div class="card-header bg-light py-1 text-danger fw-bold border-bottom text-uppercase">Danışman Bilgileri</div>
                <div class="card-body p-3">
                    <div class="mb-1">
                        <label class="small fw-bold text-danger">Danışman Müşteri 1:</label>
                        <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->consultant_1 ?? '-' }}" readonly>
                    </div>
                    <div class="mb-1">
                        <label class="small fw-bold">Danışman 1 Kontak:</label>
                        <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->consultant_1_contact ?? '-' }}" readonly>
                    </div>
                    <div class="mb-1">
                        <label class="small fw-bold text-danger">Danışman Müşteri 2:</label>
                        <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->consultant_2 ?? '-' }}" readonly>
                    </div>
                    <div class="mb-1">
                        <label class="small fw-bold">Danışman 2 Kontak:</label>
                        <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->consultant_2_contact ?? '-' }}" readonly>
                    </div>
                    <div class="mb-1">
                        <label class="small fw-bold">Danışman Notları:</label>
                        <textarea class="form-control form-control-sm readonly-field text-danger" rows="2" readonly>{{ $offer->consultant_notes ?? '-' }}</textarea>
                    </div>
                    <div class="row g-2 mt-auto">
                        <div class="col-6">
                            <label class="small fw-bold">Kapsam Tipi:</label>
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->scopeType->name ?? '-' }}" readonly>
                        </div>
                        <div class="col-6">
                            <label class="small fw-bold">Kayıp Nedeni:</label>
                            <input type="text" class="form-control form-control-sm readonly-field" value="{{ $offer->loss_reason ?? '-' }}" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- PARAMETRE GRID TABLOSU --}}
    <div class="card shadow-none border mt-3">
        <div class="card-header bg-dark p-0 border-bottom-0">
            <ul class="nav nav-pills small" id="offerTabs">
    <li class="nav-item"><a class="nav-link active text-white py-1 rounded-0 fw-bold px-4" data-bs-toggle="tab" href="#tabParams">PARAMETRELER</a></li>
    <li class="nav-item"><a class="nav-link text-white py-1 rounded-0 fw-bold px-4" data-bs-toggle="tab" href="#tabText">TEKLİF METNİ</a></li>
    <li class="nav-item"><a class="nav-link text-white py-1 rounded-0 fw-bold px-4" data-bs-toggle="tab" href="#tabActivities">AKTİVİTELER</a></li>
    <li class="nav-item"><a class="nav-link text-white py-1 rounded-0 fw-bold px-4" data-bs-toggle="tab" href="#tabDocs">DOKÜMANLAR</a></li>
    <li class="nav-item"><a class="nav-link text-white py-1 rounded-0 fw-bold px-4 bg-danger" data-bs-toggle="tab" href="#tabRevisions"><i class="fas fa-history me-1"></i>TEKLİF REVİZE TARİHÇESİ</a></li>
</ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content">
                {{-- PARAMETRE TABLOSU --}}
                <div class="tab-pane fade show active" id="tabParams">
                    <div class="p-2 border-bottom bg-light">
                        <span class="small fw-bold text-muted">Belge Para Birimi: <span class="text-dark">{{ $offer->currency ?? 'TL' }}</span></span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0 small text-center align-middle">
                            <thead class="bg-success-soft text-dark text-nowrap" style="font-size: 0.75rem;">
                                <tr>
                                    <th width="40">Sıra</th>
                                    <th>Kapsam Tipi</th>
                                    <th>Kaynak Adı</th>
                                    <th style="min-width: 250px;">Parametre Adı</th>
                                    <th>Min</th>
                                    <th width="70">Miktar</th>
                                    <th width="100">Birim Fiyat</th>
                                    <th width="40">PB</th>
                                    <th width="60">İsk(%)</th>
                                    <th width="90">İsk. Tutar</th>
                                    <th width="110">Ara Toplam</th>
                                    <th width="60">KDV(%)</th>
                                    <th width="120">KDV'li Toplam</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white">
                                @php
                                    $totalQty = 0;
                                    $totalSubTotal = 0;
                                    $totalGrandTotal = 0;
                                @endphp
                                @forelse($offer->items as $index => $item)
                                    @php
                                        // Satır Hesaplamaları
                                        $rowNet = $item->quantity * $item->unit_price;
                                        $rowDisc = $rowNet * (($item->discount_rate ?? 0) / 100);
                                        $rowSub = $rowNet - $rowDisc;
                                        $rowTax = $rowSub * (($item->tax_rate ?? 20) / 100);
                                        $rowTotal = $rowSub + $rowTax;
                                        
                                        $totalQty += $item->quantity;
                                        $totalSubTotal += $rowSub;
                                        $totalGrandTotal += $rowTotal;
                                    @endphp
                                    <tr>
                                        <td class="text-muted small">{{ $index + 1 }}</td>
                                        <td class="text-muted small">{{ $item->parameter->scopeType->name ?? '-' }}</td>
                                        <td class="text-muted small text-uppercase">{{ $item->parameter->scopeTable->name ?? 'Analiz' }}</td>
                                        <td class="text-start ps-2 fw-bold text-dark small">{{ $item->parameter->name ?? '-' }}</td>
                                        <td class="small">{{ number_format($item->parameter->min_value ?? 0, 2, ',', '.') }}</td>
                                        
                                        <td class="text-center fw-bold small">{{ number_format($item->quantity, 0) }}</td>
                                        <td class="text-end pe-2 fw-bold small">{{ number_format($item->unit_price, 2, ',', '.') }}</td>
                                        <td class="small fw-bold text-muted">{{ $offer->currency ?? 'TL' }}</td>
                                        
                                        <td class="text-center small">%{{ number_format($item->discount_rate ?? 0, 0) }}</td>
                                        <td class="text-end pe-2 text-danger small">{{ number_format($rowDisc, 2, ',', '.') }}</td>
                                        
                                        <td class="text-end pe-2 fw-bold small">{{ number_format($rowSub, 2, ',', '.') }}</td>
                                        <td class="text-center small">%{{ number_format($item->tax_rate ?? 20, 0) }}</td>
                                        <td class="text-end pe-2 fw-bold text-primary small">{{ number_format($rowTotal, 2, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="13" class="py-5 text-muted">Henüz parametre eklenmemiş.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if($offer->items->count() > 0)
                            <tfoot class="bg-light fw-bold border-top-2">
                                <tr>
                                    <td colspan="5" class="text-end pe-3 text-uppercase small">Genel Toplam</td>
                                    <td class="text-center">{{ number_format($totalQty, 0) }}</td>
                                    <td colspan="4"></td>
                                    <td class="text-end pe-2">{{ number_format($totalSubTotal, 2, ',', '.') }}</td>
                                    <td></td>
                                    <td class="text-end pe-2 text-primary fs-6">{{ number_format($totalGrandTotal, 2, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>

                {{-- TEKLİF METNİ TAB --}}
                <div class="tab-pane fade" id="tabText">
                    <div class="p-4">
                        <h6 class="text-muted">Teklif Metni</h6>
                        <p class="text-secondary">{{ $offer->offer_text ?? 'Henüz teklif metni eklenmemiş.' }}</p>
                    </div>
                </div>

                {{-- AKTİVİTELER TAB --}}
                <div class="tab-pane fade" id="tabActivities">
                    <div class="p-4">
                        <h6 class="text-muted">Aktiviteler</h6>
                        <ul class="list-group">
                            <li class="list-group-item small">
                                <strong>Oluşturulma:</strong> {{ $offer->created_at ? $offer->created_at->format('d.m.Y H:i') : '-' }}
                                @if($offer->creator)
                                    <span class="text-muted">- {{ $offer->creator->name }}</span>
                                @endif
                            </li>
                            @if($offer->updated_at && $offer->updated_at != $offer->created_at)
                            <li class="list-group-item small">
                                <strong>Son Güncelleme:</strong> {{ $offer->updated_at->format('d.m.Y H:i') }}
                            </li>
                            @endif
                        </ul>
                    </div>
                </div>

                {{-- DOKÜMANLAR TAB --}}
                <div class="tab-pane fade" id="tabDocs">
                    <div class="p-4">
                        <h6 class="text-muted">Dokümanlar</h6>
                        <p class="text-secondary small">Henüz doküman eklenmemiş.</p>
                    </div>
                </div>

                {{-- TEKLİF REVİZE TARİHÇESİ TABI --}}
<div class="tab-pane fade" id="tabRevisions">
    <div class="p-3">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0 small text-center align-middle">
                <thead class="bg-light-soft text-dark text-nowrap">
                    <tr>
                        <th width="100">Revizyon</th>
                        <th width="160">İşlem Tarihi</th>
                        <th width="180">İşlemi Yapan</th>
                        <th class="text-start ps-3">Revizyon Gerekçesi / Açıklama (ISO 17025)</th>
                        <th width="140">Eski Sürüm PDF</th> {{-- YENİ BAŞLIK --}}
                    </tr>
                </thead>
                <tbody class="bg-white">
                    @forelse($offer->revisions as $rev)
                        <tr>
                            <td><span class="badge bg-danger px-2 py-1">R{{ $rev->revision_number }}</span></td>
                            <td class="text-muted">{{ $rev->created_at->format('d.m.Y H:i') }}</td>
                            <td class="fw-bold text-secondary"><i class="fas fa-user me-1 small"></i>{{ $rev->user->name ?? '-' }}</td>
                            <td class="text-start ps-3 text-dark fw-bold">{{ $rev->revision_note ?? 'Açıklama belirtilmedi.' }}</td>
                            
                            {{-- YENİ SÜTUN: ESKİ PDF İNDİRME BUTONU --}}
                            <td>
                                @if($rev->pdf_path)
                                    <a href="{{ asset('storage/' . $rev->pdf_path) }}" target="_blank" class="btn btn-xs btn-outline-danger shadow-sm fw-bold">
                                        <i class="fas fa-file-pdf me-1"></i> İNDİR
                                    </a>
                                @else
                                    <span class="text-muted" style="font-size: 0.70rem;">Arşiv Bulunamadı</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-5 text-muted">
                                <i class="fas fa-info-circle fa-2x mb-2 d-block opacity-50"></i>
                                Bu teklife ait henüz bir revizyon geçmişi bulunmamaktadır (İlk sürüm).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

    {{-- SAĞ ALT FİNANSAL ÖZET --}}
    <div class="row mt-3 justify-content-end pb-5">
        <div class="col-md-3">
            <div class="table-responsive shadow-sm border rounded overflow-hidden">
                <table class="table table-sm table-bordered bg-light mb-0 small fw-bold">
                    <tr>
                        <td class="bg-light-soft text-muted py-2 w-50">Net Tutar</td>
                        {{-- Net Tutar: Ara Toplam (İskonto Düşülmüş) + İskonto --}}
                        <td class="text-end pe-3 fs-6">{{ number_format(($offer->subtotal ?? 0) + ($offer->discount_total ?? 0), 2, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="bg-light-soft text-muted py-2 text-danger">İskonto Tutar</td>
                        <td class="text-end pe-3 fs-6 text-danger">{{ number_format($offer->discount_total ?? 0, 2, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="bg-light-soft text-muted py-2 text-primary border-top-2">Ara Toplam</td>
                        <td class="text-end pe-3 fs-6 text-primary">{{ number_format($offer->subtotal ?? 0, 2, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="bg-light-soft text-muted py-2 text-danger">Belge İndirimi</td>
                        <td class="text-end pe-3 fs-6 text-danger">{{ number_format($offer->document_discount ?? 0, 2, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="bg-light-soft text-muted py-2">İndirimli Toplam</td>
                        <td class="text-end pe-3 fs-6">{{ number_format(($offer->subtotal ?? 0) - ($offer->document_discount ?? 0), 2, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="bg-light-soft text-muted py-2">KDV Tutar</td>
                        <td class="text-end pe-3 fs-6">{{ number_format($offer->tax_total ?? 0, 2, ',', '.') }}</td>
                    </tr>
                    <tr class="bg-warning-soft">
                        <td class="py-2 fs-6 text-primary text-uppercase">Teklif Toplamı</td>
                        <td class="text-end pe-3 fs-5 text-primary fw-900">{{ number_format($offer->grand_total ?? 0, 2, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ŞABLON SEÇİM MODAL (YAZDIRMA İÇİN) --}}
<div class="modal fade" id="printTemplateModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fas fa-file-word me-2"></i>Teklif Çıktısı Al (Şablon Seçimi)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted mb-4 text-center">Lütfen yazdırmak için bir şablon seçin:</p>
                <div class="row g-3" id="templateList">
                    @php
                        // Tüm şablonları çekiyoruz.
                        $templates = \Modules\Sales\Models\OfferTemplate::all();
                    @endphp

                    @if($templates->count() > 0)
                        @foreach($templates as $template)
                        <div class="col-md-4 col-sm-6">
                            <div class="template-item" onclick="selectPrintTemplate({{ $template->id }})">
                                @if($template->type == 'odt')
                                    <i class="fas fa-file-word text-primary"></i>
                                @else
                                    <i class="fas fa-file-pdf text-danger"></i>
                                @endif
                                <div class="template-name">{{ $template->name }}</div>
                                <div class="template-type">{{ $template->type == 'odt' ? 'Word / ODT Şablonu' : 'HTML Şablonu' }}</div>
                            </div>
                        </div>
                        @endforeach
                    @else
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3 opacity-25"></i>
                            <p class="text-muted">Henüz sisteme kayıtlı bir şablon bulunmuyor.</p>
                        </div>
                    @endif
                </div>
            </div>
            <div class="modal-footer border-0 justify-content-center">
                <button type="button" class="btn btn-sm btn-secondary px-5 rounded-pill" data-bs-dismiss="modal">İptal</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
// Değişkenleri window nesnesine bağlayarak global kapsama alıyoruz
window.selectedOfferId = null;
window.selectedDownloadType = 'odt';

$(document).ready(function() {
    toastr.options = {
        "closeButton": true,
        "progressBar": true,
        "positionClass": "toast-bottom-right",
        "timeOut": "3000"
    };
});

// Modalı Açma Fonksiyonu (Bootstrap 5 Native - jQuery Çakışmalarından Etkilenmez)
window.openPrintTemplateModal = function(offerId, type) {
    window.selectedOfferId = offerId;
    window.selectedDownloadType = type; // 'odt' veya 'pdf'
    
    // Modal başlığını dinamik olarak seçime göre değiştiriyoruz
    let titleElement = document.querySelector('#printTemplateModal .modal-title');
    if (titleElement) {
        if (type === 'pdf') {
            titleElement.innerHTML = '<i class="fas fa-file-pdf me-2"></i>Teklif Çıktısı Al (PDF)';
        } else {
            titleElement.innerHTML = '<i class="fas fa-file-word me-2"></i>Teklif Çıktısı Al (ODT)';
        }
    }
    
    // Bootstrap 5 yerel seçicisi ile modalı tetikliyoruz
    let modalEl = document.getElementById('printTemplateModal');
    if (modalEl) {
        let modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    }
};

// Şablon Seç ve İndir Fonksiyonu
window.selectPrintTemplate = function(templateId) {
    if (!window.selectedOfferId) {
        toastr.error('Teklif seçilmedi');
        return;
    }
    
    let downloadUrl = '';
    
    // Basılan butona göre doğru rotayı hazırla
    if (window.selectedDownloadType === 'pdf') {
        downloadUrl = `/admin/offers/${window.selectedOfferId}/print/${templateId}`;
        toastr.info('PDF dosyası LibreOffice ile hazırlanıyor, lütfen 3-5 saniye bekleyin...');
    } else {
        downloadUrl = `/admin/offers/${window.selectedOfferId}/download-odt/${templateId}`;
        toastr.success('Teklif dosyası hazırlanıyor, indirme başlayacak...');
    }
    
    // İndirme işlemini başlat
    window.location.href = downloadUrl;
    
    // İşlem bitince modalı yerel JS ile kapatıyoruz
    let modalEl = document.getElementById('printTemplateModal');
    if (modalEl) {
        let modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.hide();
    }
};
</script>
@endpush