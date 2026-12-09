@extends('layouts.admin')

@push('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
    .bg-success-soft { background-color: #e3f9ed; }
    .bg-light-soft { background-color: #f8f9fa; }
    .bg-warning-soft { background-color: #fff9e6; }
    .bg-yellow-soft { background-color: #fffdec !important; }
    .btn-orange { background-color: #fd7e14; border-color: #fd7e14; color: white !important; }
    .fw-900 { font-weight: 900; }
    #lineItemsTable input { border-radius: 0; font-weight: bold; }
    #lineItemsTable input:focus { background-color: #fff9e6 !important; outline: none; box-shadow: none; border: 1px solid #fd7e14; }
    .form-control-sm, .form-select-sm { font-size: 0.75rem; }
    label.small { margin-bottom: 2px; }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    <form id="offerForm">
        @csrf
        @method('PUT')
        <input type="hidden" name="offer_id" value="{{ $offer->id }}">
        
        {{-- ÜST AKSİYON ÇUBUĞU --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="text-primary fw-bold mb-0 text-uppercase">
                <i class="fas fa-file-invoice-dollar me-2"></i>TEKLİF DÜZENLEME
            </h5>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-success px-4 fw-bold shadow-sm" id="mainSaveBtn">
                    <i class="fas fa-save me-1"></i> KAYDET
                </button>
                <button type="button" class="btn btn-sm btn-primary px-4 fw-bold shadow-sm" onclick="window.location.href='{{ route('admin.offers.create') }}';">
                    <i class="fas fa-plus me-1"></i> YENİ KAYIT
                </button>
                <button type="button" class="btn btn-sm btn-orange px-4 fw-bold shadow-sm" id="deleteBtn">
                    <i class="fas fa-trash me-1"></i> KAYIT SİL
                </button>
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
                                <input type="text" name="request_no" class="form-control form-control-sm bg-light" value="{{ $offer->request_no ?? '' }}" placeholder="TP03822">
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4 text-muted">Teklif No:</label>
                            <div class="col-sm-8">
                                <input type="text" id="offer_no" class="form-control form-control-sm bg-light fw-bold text-primary border-primary" value="{{ $offer->offer_no }}" readonly>
                                <input type="hidden" name="offer_no" value="{{ $offer->offer_no }}">
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4 text-danger fw-bold">Müşteri Adı:*</label>
                            <div class="col-sm-8">
                                <select name="customer_id" id="customer_id" class="form-select form-select-sm border-primary shadow-none">
                                    <option value="">-- Müşteri Seçiniz --</option>
                                   @foreach($customers as $c) 
                                        <option value="{{ $c->id }}" 
                                                data-address="{{ $c->address1 ?? $c->address ?? '' }}" 
                                                {{ $offer->customer_id == $c->id ? 'selected' : '' }}>
                                            {{ $c->name }}
                                        </option> 
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4">Kontak Adı:</label>
                            <div class="col-sm-8">
                                <select name="contact_id" id="contact_id" class="form-select form-select-sm">
                                    <option value="">Önce Müşteri Seçin</option>
                                    @if($offer->contact_id)
                                        <option value="{{ $offer->contact_id }}" selected>{{ $offer->contact->full_name ?? '' }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4">Teklif Kapsamı:</label>
                            <div class="col-sm-8">
                                <select name="scope_type_id" id="scope_type_id" class="form-select form-select-sm border-primary">
                                    <option value="">-- Kapsam --</option>
                                    @foreach($scopeTypes as $st) 
                                        <option value="{{ $st->id }}" {{ $offer->scope_type_id == $st->id ? 'selected' : '' }}>{{ $st->name }}</option> 
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4 text-danger fw-bold">Teklif Tarihi:*</label>
                            <div class="col-sm-8">
                                <input type="date" name="offer_date" id="offer_date" class="form-control form-control-sm" value="{{ $offer->offer_date ? date('Y-m-d', strtotime($offer->offer_date)) : '' }}">
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4">Geçerlilik Tarihi:</label>
                            <div class="col-sm-8">
                                <input type="date" name="valid_until" id="valid_until" class="form-control form-control-sm" value="{{ $offer->valid_until ? date('Y-m-d', strtotime($offer->valid_until)) : '' }}">
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4">Hatırlatma Tarihi:</label>
                            <div class="col-sm-8">
                                <input type="date" name="reminder_date" id="reminder_date" class="form-control form-control-sm" value="{{ $offer->reminder_date ? date('Y-m-d', strtotime($offer->reminder_date)) : '' }}">
                            </div>
                        </div>
                        <div class="mb-0 row align-items-center">
                            <label class="col-sm-4 text-nowrap">Ödeme Şekli:</label>
                            <div class="col-sm-8">
                                <input type="text" name="payment_method" class="form-control form-control-sm" placeholder="30 Gün Vadeli vb." value="{{ $offer->payment_method ?? '' }}">
                            </div>
                        </div>
                        <div class="mb-0 row align-items-center">
                            <label class="col-sm-4">Teklif Onayı:</label>
                            <div class="col-sm-8">
                                <select name="status" id="status" class="form-select form-select-sm text-primary fw-bold bg-light">
                                    <option value="Açık" {{ $offer->status == 'Açık' ? 'selected' : '' }}>Açık</option>
                                    <option value="Onaylandı" {{ $offer->status == 'Onaylandı' ? 'selected' : '' }}>Onaylandı</option>
                                    <option value="İptal" {{ $offer->status == 'İptal' ? 'selected' : '' }}>İptal</option>
                                </select>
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
                            <select name="address_type" id="address_type" class="form-select form-select-sm shadow-none">
                                <option value="Merkez" {{ $offer->address_type == 'Merkez' ? 'selected' : '' }}>Merkez</option>
                                <option value="Şube" {{ $offer->address_type == 'Şube' ? 'selected' : '' }}>Şube</option>
                                <option value="Depo" {{ $offer->address_type == 'Depo' ? 'selected' : '' }}>Depo</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="small text-muted fw-bold">Müşteri Adresi:</label>
                            {{-- Akıllı Yedek: Teklifte adres boş kalmışsa (eski hata), Müşteri kartından otomatik doldurur --}}
                            <textarea name="address" id="address" class="form-control form-control-sm" rows="2" placeholder="Adres detayları...">{{ !empty($offer->address) ? $offer->address : ($offer->customer->address1 ?? $offer->customer->address ?? '') }}</textarea>
                        </div>
                        <div class="mb-2">
                            <label class="small text-muted fw-bold">Açıklama / Notlar:</label>
                            <textarea name="description" id="description" class="form-control form-control-sm" rows="3" placeholder="Teklif genel notları...">{{ $offer->description ?? '' }}</textarea>
                        </div>
                        <div class="mb-2">
                            <label class="small text-danger fw-bold"><i class="fas fa-history me-1"></i>Revizyon Nedeni (17025):</label>
                            <textarea name="revision_note" id="revision_note" class="form-control form-control-sm border-danger" rows="2" placeholder="Örn: Müşteri talebi üzerine parametre eklendi."></textarea>
                            <small class="text-muted" style="font-size: 0.65rem;">*Kaydettiğinizde teklif numarası <b>-R{{ $offer->revision_number + 1 }}</b> ekini alacaktır.</small>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="small fw-bold">Gerçekleşme İhtimali (%):</label>
                                <input type="number" name="probability" id="probability" class="form-control form-control-sm" value="{{ $offer->probability ?? 50 }}">
                            </div>
                            <div class="col-6">
                                <label class="small fw-bold text-nowrap">Gerçekleşme Tarihi:</label>
                                <input type="date" name="probability_date" id="probability_date" class="form-control form-control-sm" value="{{ $offer->probability_date ? date('Y-m-d', strtotime($offer->probability_date)) : '' }}">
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
                        <div class="mb-1"><label class="small fw-bold text-danger">Danışman Müşteri 1:</label><input type="text" name="consultant_1" class="form-control form-control-sm" placeholder="Danışman Firma Adı" value="{{ $offer->consultant_1 ?? '' }}"></div>
                        <div class="mb-1"><label class="small fw-bold">Danışman 1 Kontak:</label><input type="text" name="consultant_1_contact" class="form-control form-control-sm" value="{{ $offer->consultant_1_contact ?? '' }}"></div>
                        <div class="mb-1"><label class="small fw-bold text-danger">Danışman Müşteri 2:</label><input type="text" name="consultant_2" class="form-control form-control-sm" value="{{ $offer->consultant_2 ?? '' }}"></div>
                        <div class="mb-1"><label class="small fw-bold">Danışman 2 Kontak:</label><input type="text" name="consultant_2_contact" class="form-control form-control-sm" value="{{ $offer->consultant_2_contact ?? '' }}"></div>
                        <div class="mb-1"><label class="small fw-bold">Danışman Notları:</label><textarea name="consultant_notes" class="form-control form-control-sm text-danger" rows="2" placeholder="Özel notlar...">{{ $offer->consultant_notes ?? '' }}</textarea></div>
                        <div class="row g-2 mt-auto">
                            <div class="col-12"><label class="small fw-bold">Kayıp Nedeni (Eğer İptalse):</label><input type="text" name="loss_reason" class="form-control form-control-sm" value="{{ $offer->loss_reason ?? '' }}"></div>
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
                </ul>
            </div>
            <div class="card-body p-0">
                <div class="tab-content">
                    {{-- TAB 1: PARAMETRELER --}}
                    <div class="tab-pane fade show active" id="tabParams">
                        <div class="p-2 border-bottom d-flex align-items-center bg-light justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-xs btn-success fw-bold px-3 shadow-sm" id="openParamModal">
                                    <i class="fas fa-plus me-1"></i> Parametre Ekle
                                </button>
                                <span class="small fw-bold text-muted">Belge Para Birimi:</span>
                                <select name="currency" id="currency" class="form-select form-select-sm w-auto py-0 shadow-none" style="height: 24px;">
                                    <option value="TL" {{ $offer->currency == 'TL' ? 'selected' : '' }}>TL</option>
                                    <option value="USD" {{ $offer->currency == 'USD' ? 'selected' : '' }}>USD</option>
                                    <option value="EUR" {{ $offer->currency == 'EUR' ? 'selected' : '' }}>EUR</option>
                                </select>
                            </div>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-xs btn-orange text-white fw-bold px-3 shadow-sm" id="removeSelectedRows">
                                    <i class="fas fa-minus-circle me-1"></i> Seçili Satırları Sil
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0 small text-center align-middle" id="lineItemsTable">
                                <thead class="bg-success-soft text-dark text-nowrap" style="font-size: 0.75rem;">
                                    <tr>
                                        <th width="30"><input type="checkbox" id="checkAllRows" class="form-check-input"></th>
                                        <th width="40">Sıra</th>
                                        <th>Kapsam Tipi</th>
                                        <th style="min-width: 250px;">Parametre Adı</th>
                                        <th width="120">Kaynak Adı</th> {{-- YENİ EKLENEN --}}
                                        <th width="80">Miktar</th>
                                        <th width="120">Birim Fiyat</th>
                                        <th width="40">PB</th>
                                        <th width="80">İsk(%)</th>
                                        <th width="100">İsk. Tutar</th>
                                        <th width="120">Ara Toplam</th>
                                        <th width="80">KDV(%)</th>
                                        <th width="130">KDV'li Toplam</th>
                                    </tr>
                                </thead>
                                <tbody id="offerLines" class="bg-white">
                                    @foreach($offer->items as $index => $item)
                                    <tr class="line-row" data-id="{{ $item->scope_parameter_id }}" data-item-id="{{ $item->id }}">
                                        <td><input type="checkbox" class="row-select form-check-input"></td>
                                        <td class="row-index text-muted small">{{ $index + 1 }}</td>
                                        <td class="text-muted small">{{ $item->parameter->scopeType->name ?? 'Analiz' }}</td>
                                        <td class="text-start ps-2 fw-bold text-dark small">{{ $item->parameter->name ?? '' }}</td>
                                        
                                        {{-- YENİ EKLENEN: Kaynak Adı Input'u --}}
                                        <td class="p-0"><input type="text" class="form-control form-control-sm border-0 text-center source_name" placeholder="Kaynak adı..." value="{{ $item->source_name ?? '' }}"></td>
                                        
                                        <td class="p-0"><input type="number" class="form-control form-control-sm border-0 text-center qty fw-bold" value="{{ $item->quantity }}" step="1"></td>
                                        <td class="p-0"><input type="number" class="form-control form-control-sm border-0 text-end price bg-yellow-soft fw-bold text-dark" value="{{ $item->unit_price }}" step="0.01"></td>
                                        <td class="small fw-bold text-muted pb-text">{{ $offer->currency ?? 'TL' }}</td>
                                        
                                        <td class="p-0"><input type="number" class="form-control form-control-sm border-0 text-center disc_rate" value="{{ $item->discount_rate ?? 0 }}" step="0.1"></td>
                                        <td class="text-end pe-2 disc-amount text-danger small">0,00</td>
                                        
                                        <td class="text-end pe-2 row-subtotal fw-bold small text-primary">0,00</td>
                                        <td class="p-0"><input type="number" class="form-control form-control-sm border-0 text-center tax_rate" value="{{ $item->tax_rate ?? 20 }}" step="1"></td>
                                        <td class="text-end pe-2 fw-bold row-total text-dark small">0,00</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-light fw-bold border-top-2">
                                    <tr>
                                        <td colspan="5" class="text-end pe-3 text-uppercase small">Genel Toplam</td>
                                        <td id="footerQty" class="text-center">0</td>
                                        <td colspan="4"></td>
                                        <td id="footerSubTotal" class="text-end pe-2">0,00</td>
                                        <td></td>
                                        <td id="footerGrandTotal" class="text-end pe-2 fs-6">0,00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- TAB 2: TEKLİF METNİ --}}
                    <div class="tab-pane fade" id="tabText">
                        <div class="p-4">
                            <label class="fw-bold mb-2">Teklif Metni:</label>
                            <textarea name="offer_text" class="form-control" rows="10" placeholder="Teklif açıklama metni...">{{ $offer->offer_text ?? '' }}</textarea>
                        </div>
                    </div>

                    {{-- TAB 3: AKTİVİTELER --}}
                    <div class="tab-pane fade" id="tabActivities">
                        <div class="p-4">
                            <p class="text-muted">Aktiviteler burada görüntülenecek...</p>
                        </div>
                    </div>

                    {{-- TAB 4: DOKÜMANLAR --}}
                    <div class="tab-pane fade" id="tabDocs">
                        <div class="p-4">
                            <p class="text-muted">Dokümanlar burada görüntülenecek...</p>
                        </div>
                    </div>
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
                            <td class="text-end pe-3 fs-6" id="txtNetTotal">0,00</td>
                        </tr>
                        <tr>
                            <td class="bg-light-soft text-muted py-2 text-danger">İskonto Tutar</td>
                            <td class="text-end pe-3 fs-6 text-danger" id="txtDiscount">0,00</td>
                        </tr>
                        <tr>
                            <td class="bg-light-soft text-muted py-2 text-primary border-top-2">Ara Toplam</td>
                            <td class="text-end pe-3 fs-6 text-primary" id="txtSubTotal">0,00</td>
                        </tr>
                        <tr>
                            <td class="bg-light-soft text-muted py-2 text-danger">Belge İndirimi</td>
                            <td class="text-end pe-3 py-0">
                                <input type="number" step="any" name="document_discount" class="form-control form-control-sm text-end border-0 bg-white fw-bold text-danger" value="{{ $offer->document_discount ?? 0 }}" id="doc_discount">
                            </td>
                        </tr>
                        <tr>
                            <td class="bg-light-soft text-muted py-2">İndirimli Toplam</td>
                            <td class="text-end pe-3 fs-6" id="txtDiscountedTotal">0,00</td>
                        </tr>
                        <tr>
                            <td class="bg-light-soft text-muted py-2">KDV Tutar</td>
                            <td class="text-end pe-3 fs-6" id="txtTaxTotal">0,00</td>
                        </tr>
                        <tr class="bg-warning-soft">
                            <td class="py-2 fs-6 text-primary text-uppercase">Teklif Toplamı</td>
                            <td class="text-end pe-3 fs-5 text-primary fw-900" id="txtGrandTotal">0,00</td>
                        </tr>
                    </table>
                </div>
                <div class="mt-3 text-center d-grid gap-2">
                    <button type="button" class="btn btn-success fw-bold py-2 shadow-sm" id="btnFinalSave">
                        <i class="fas fa-check-double me-2"></i>DEĞİŞİKLİKLERİ KAYDET
                    </button>
                    <button type="button" class="btn btn-primary fw-bold py-2 shadow-sm" onclick="window.location.href='{{ route('admin.offers.create') }}';">
                        <i class="fas fa-plus me-2"></i>YENİ KAYIT
                    </button>
                    <button type="button" class="btn btn-orange fw-bold py-2 shadow-sm" id="btnFinalDelete">
                        <i class="fas fa-trash me-2"></i>KAYIT SİL
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- MODALLAR --}}
@include('sales::offers.partials.param_modal')

<div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content border-0 shadow-lg text-center p-4" style="border-radius: 1.5rem;">
            <div id="modalIcon" class="mb-3"></div>
            <h6 id="modalMessage" class="fw-bold mb-0"></h6>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
$(document).ready(function() {
    
    toastr.options = { "closeButton": true, "progressBar": true, "positionClass": "toast-bottom-right" };

    // Sayfa Yüklendiğinde İlk Hesaplamayı Yap (Varolan kalemler için)
    calculateTotals();

    function updateCustomerAddress() {
        let selectedOption = $('#customer_id option:selected');
        let addressType = $('#address_type').val();
        let address = '';
        
        if (selectedOption.val()) {
            if (addressType === 'Merkez') {
                address = selectedOption.data('address-merkez') || '';
            } else if (addressType === 'Şube') {
                address = selectedOption.data('address-sube') || '';
            } else if (addressType === 'Depo') {
                address = selectedOption.data('address-depo') || '';
            }
        }
        $('#address').val(address);
    }

    $('#customer_id').on('change', function() {
        let cid = $(this).val();
        
        // Seçilen option'dan data-address'i al ve direkt kutuya yapıştır!
        let addr = $(this).find('option:selected').data('address') || '';
        $('#address').val(addr);
        
        if(!cid) {
            $('#contact_id').html('<option value="">Önce Müşteri Seçin</option>');
            return;
        }
        
        axios.get('{{ url("admin/get-contacts") }}/' + cid).then(res => {
            let opts = '<option value="">-- Kontak Seçiniz --</option>';
            if(res.data && res.data.contacts) {
                res.data.contacts.forEach(c => opts += `<option value="${c.id}">${c.full_name}</option>`);
            }
            $('#contact_id').html(opts);
        }).catch(err => {
            toastr.error("Kontaklar yüklenirken hata oluştu.");
        });
    });

    $('#address_type').on('change', function() { updateCustomerAddress(); });
    $('#currency').on('change', function() { $('.pb-text').text($(this).val()); });
    $('#openParamModal').on('click', function() { $('#paramModal').modal('show'); });

    $(document).on('change', '#modalScopeType', function() {
        let typeId = $(this).val();
        if(!typeId) return;
        $('#modalScopeTable').html('<option>Yükleniyor...</option>');
        
        axios.get('{{ url("admin/get-params-for-offer") }}', { params: { scope_type_id: typeId } })
            .then(res => {
                let tableOpts = '<option value="">-- Tüm Tablolar --</option>';
                if(res.data.tables) {
                    res.data.tables.forEach(t => tableOpts += `<option value="${t.id}">${t.name}</option>`);
                }
                $('#modalScopeTable').html(tableOpts);
                renderModalRows(res.data.params);
            });
    });

    $(document).on('change', '#modalScopeTable', function() {
        axios.get('{{ url("admin/get-params-for-offer") }}', { 
            params: { scope_type_id: $('#modalScopeType').val(), scope_table_id: $(this).val() } 
        }).then(res => renderModalRows(res.data.params));
    });

    function renderModalRows(params) {
        let html = params && params.length ? '' : '<tr><td colspan="4" class="py-5 text-muted small">Uygun analiz bulunamadı.</td></tr>';
        if(params) {
            params.forEach(p => {
                html += `<tr>
                    <td class="text-center"><input type="checkbox" class="modal-p-check form-check-input" value="${p.id}" data-name="${p.name}" data-price="${p.gov_price}" data-scope="${$('#modalScopeType option:selected').text()}"></td>
                    <td class="fw-bold text-dark text-start ps-3 small">${p.name}</td>
                    <td class="text-muted small">${p.analysis_methods || '-'}</td>
                    <td class="text-end fw-bold pe-3 small">${parseFloat(p.gov_price).toLocaleString('tr-TR', {minimumFractionDigits: 2})}</td>
                </tr>`;
            });
        }
        $('#modalParamsTable tbody').html(html);
    }

    // Modal'dan Yeni Satır Ekleme
    $('#btnAddSelectedParams').on('click', function() {
        let currentCurrency = $('#currency').val();
        $('.modal-p-check:checked').each(function() {
            let p = $(this).data();
            let rowCount = $('#offerLines tr').length + 1;
            let row = `
            <tr class="line-row" data-id="${$(this).val()}">
                <td><input type="checkbox" class="row-select form-check-input"></td>
                <td class="row-index text-muted small">${rowCount}</td>
                <td class="text-muted small">${p.scope}</td>
                <td class="text-start ps-2 fw-bold text-dark small">${p.name}</td>
                
                {{-- YENİ EKLENEN: Kaynak Adı Input'u --}}
                <td class="p-0"><input type="text" class="form-control form-control-sm border-0 text-center source_name" placeholder="Kaynak adı..." value="${p.source_name || ''}"></td>
                
                <td class="p-0"><input type="number" class="form-control form-control-sm border-0 text-center qty fw-bold" value="1" step="1"></td>
                <td class="p-0"><input type="number" class="form-control form-control-sm border-0 text-end price bg-yellow-soft fw-bold text-dark" value="${p.price}" step="0.01"></td>
                <td class="small fw-bold text-muted pb-text">${currentCurrency}</td>
                <td class="p-0"><input type="number" class="form-control form-control-sm border-0 text-center disc_rate" value="0" step="0.1"></td>
                <td class="text-end pe-2 disc-amount text-danger small">0,00</td>
                <td class="text-end pe-2 row-subtotal fw-bold small text-primary">${parseFloat(p.price).toFixed(2)}</td>
                <td class="p-0"><input type="number" class="form-control form-control-sm border-0 text-center tax_rate" value="20" step="1"></td>
                <td class="text-end pe-2 fw-bold row-total text-dark small">${(p.price * 1.20).toFixed(2)}</td>
            </tr>`;
            $('#offerLines').append(row);
        });
        $('#paramModal').modal('hide');
        $('.modal-p-check').prop('checked', false);
        calculateTotals();
    });

    // --- HESAPLAMA MANTIĞI ---
    $(document).on('input', '.qty, .price, .disc_rate, .tax_rate, #doc_discount', function() { calculateTotals(); });

    function calculateTotals() {
        let net = 0, discTotal = 0, subTotal = 0, taxTotal = 0, grandTotal = 0, totalQty = 0;
        let docDisc = parseFloat($('#doc_discount').val()) || 0;

        $('.line-row').each(function() {
            let q = parseFloat($(this).find('.qty').val()) || 0;
            let p = parseFloat($(this).find('.price').val()) || 0;
            let dr = parseFloat($(this).find('.disc_rate').val()) || 0;
            let tr = parseFloat($(this).find('.tax_rate').val()) || 0;

            let rowNet = q * p;
            let rowDisc = rowNet * (dr / 100);
            let rowSub = rowNet - rowDisc; // İskonto Düşülmüş, KDV'siz (Ara Toplam)
            let rowTax = rowSub * (tr / 100);
            let rowTotal = rowSub + rowTax; // KDV'li (Genel Toplam)

            $(this).find('.disc-amount').text(rowDisc.toLocaleString('tr-TR', {minimumFractionDigits:2}));
            $(this).find('.row-subtotal').text(rowSub.toLocaleString('tr-TR', {minimumFractionDigits:2}));
            $(this).find('.row-total').text(rowTotal.toLocaleString('tr-TR', {minimumFractionDigits:2}));

            net += rowNet; 
            discTotal += rowDisc; 
            subTotal += rowSub; 
            taxTotal += rowTax; 
            grandTotal += rowTotal; 
            totalQty += q;
        });

        // Belge İndirimi Hesapları
        let discountedTotal = subTotal - docDisc;
        let finalGrandTotal = grandTotal - docDisc;

        const format = (v) => v.toLocaleString('tr-TR', {minimumFractionDigits:2});
        
        $('#txtNetTotal').text(format(net));
        $('#txtDiscount').text(format(discTotal));
        $('#txtSubTotal, #footerSubTotal').text(format(subTotal));
        $('#txtDiscountedTotal').text(format(discountedTotal));
        $('#txtTaxTotal').text(format(taxTotal));
        $('#txtGrandTotal, #footerGrandTotal').text(format(finalGrandTotal));
        $('#footerQty').text(totalQty);
    }

    // --- KAYDETME ---
    $('#mainSaveBtn, #btnFinalSave').on('click', function() {
        const btn = $(this);
        
        if (!$('#customer_id').val()) { toastr.error("Lütfen müşteri seçiniz!"); return; }
        if (!$('#offer_date').val()) { toastr.error("Lütfen teklif tarihi giriniz!"); return; }
        if ($('.line-row').length === 0) { toastr.error("Teklifte kalem bulunamadı!"); return; }

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> BEKLEYİN...');
        
        let formData = new FormData(document.getElementById('offerForm'));
        
        // ZORLA EKLENEN GÜVENLİK ALANLARI
        formData.set('offer_no', $('#offer_no').val() || '{{ $offer->offer_no }}');
        
        let safeDocDisc = parseFloat($('#doc_discount').val()) || 0;
        formData.set('document_discount', safeDocDisc);

        $('.line-row').each(function(i) {
            formData.append(`items[${i}][id]`, $(this).data('item-id') || '');
            formData.append(`items[${i}][scope_parameter_id]`, $(this).data('id'));
            
            // YENİ EKLENEN: Kaynak Adını form datasına ekle
            formData.append(`items[${i}][source_name]`, $(this).find('.source_name').val());

            formData.append(`items[${i}][quantity]`, $(this).find('.qty').val());
            formData.append(`items[${i}][unit_price]`, $(this).find('.price').val());
            formData.append(`items[${i}][discount_rate]`, $(this).find('.disc_rate').val());
            formData.append(`items[${i}][tax_rate]`, $(this).find('.tax_rate').val());
            let rTotal = $(this).find('.row-total').text().replace(/\./g, '').replace(',', '.');
            formData.append(`items[${i}][row_total]`, rTotal);
        });

        const clean = (id) => $(id).text().replace(/\./g, '').replace(',', '.');
        formData.append('subtotal', clean('#txtSubTotal'));
        formData.append('discount_total', clean('#txtDiscount')); 
        formData.append('tax_total', clean('#txtTaxTotal'));
        formData.append('grand_total', clean('#txtGrandTotal'));
        
        axios.post('{{ route("admin.offers.update", $offer->id) }}', formData)
            .then(res => {
                showNotification('Teklif Başarıyla Güncellendi!', true);
                setTimeout(() => { 
                    btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> KAYDET');
                    // Yenilemek yerine doğrudan o teklifin SHOW sayfasına yönlendiriyoruz:
                    window.location.href = "{{ route('admin.offers.show', $offer->id) }}"; 
                }, 1500);
            })
            .catch(err => {
                btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> KAYDET');
                let errors = err.response?.data?.errors;
                if(errors) {
                    Object.values(errors).flat().forEach(v => toastr.error(v));
                } else {
                    toastr.error(err.response?.data?.message || 'Sistem hatası!');
                }
            });
    });

    // --- SİLME ---
    $('#deleteBtn, #btnFinalDelete').on('click', function() {
        if (!confirm('Bu teklifi silmek istediğinizden emin misiniz?')) {
            return;
        }
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> SİLİNİYOR...');
        
        axios.delete('{{ route("admin.offers.destroy", $offer->id) }}', {
            data: { _token: '{{ csrf_token() }}' }
        }).then(res => {
            showNotification('Teklif Başarıyla Silindi!', true);
            setTimeout(() => { window.location.href = "{{ route('admin.offers.index') }}"; }, 1500);
        }).catch(err => {
            btn.prop('disabled', false).html('<i class="fas fa-trash me-1"></i> KAYIT SİL');
            toastr.error(err.response?.data?.message || 'Silme işlemi başarısız!');
        });
    });

    function showNotification(msg, success = true) {
        $('#modalMessage').text(msg);
        $('#modalIcon').html(success ? '<i class="fas fa-check-circle fa-3x text-success"></i>' : '<i class="fas fa-times-circle fa-3x text-danger"></i>');
        $('#statusModal').modal('show');
        setTimeout(() => { $('#statusModal').modal('hide'); }, 1500);
    }

    $('#removeSelectedRows').on('click', function() {
        $('.row-select:checked').closest('tr').remove();
        calculateTotals();
        $('.row-index').each((i, el) => $(el).text(i + 1));
    });

    $(document).on('change', '#checkAllRows', function() { $('.row-select').prop('checked', $(this).prop('checked')); });
});
</script>
@endpush