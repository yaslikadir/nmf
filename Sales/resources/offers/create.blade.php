@extends('layouts.admin')

@push('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
{{-- SELECT2 CSS KÜTÜPHANELERİ --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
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
    
    /* DROPDOWN TAŞMA ENGELLEYİCİ */
    .select2-container { width: 100% !important; }
    .select2-selection__rendered {
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        padding-right: 20px !important;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    <form id="offerForm">
        @csrf
        {{-- ÜST AKSİYON ÇUBUĞU --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="text-primary fw-bold mb-0 text-uppercase">
                <i class="fas fa-file-invoice-dollar me-2"></i>YENİ TEKLİF OLUŞTURMA
            </h5>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-success px-4 fw-bold shadow-sm" id="mainSaveBtn">
                    <i class="fas fa-save me-1"></i> KAYDET
                </button>
                <button type="button" class="btn btn-sm btn-primary px-4 fw-bold shadow-sm" onclick="location.reload();">
                    <i class="fas fa-plus me-1"></i> YENİ KAYIT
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
                        
                        {{-- TALEP SEÇİMİ --}}
                        <div class="mb-2 row align-items-center bg-warning-soft py-1 border rounded">
                            <label class="col-sm-4 text-dark fw-bold"><i class="fas fa-link me-1"></i>Bağlı Talep:</label>
                            <div class="col-sm-8">
                                <select name="request_no" id="request_select" class="form-select form-select-sm border-warning fw-bold text-dark">
                                    <option value="">-- Talep Yok (Manuel) --</option>
                                    @if(isset($pendingRequests))
                                        @foreach($pendingRequests as $req)
                                            <option value="{{ $req->request_no }}" 
                                                    data-customer="{{ $req->customer_id }}" 
                                                    data-contact="{{ $req->contact_id }}"
                                                    data-desc="{{ $req->description }}"
                                                    data-customer-name="{{ $req->customer->name ?? '' }}"> {{-- AJAX için isim datası eklendi --}}
                                                {{ $req->request_no }} - {{ Str::limit($req->customer->name ?? '', 20) }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4 text-muted">Teklif No:</label>
                            <div class="col-sm-8">
                                <input type="text" id="offer_no" class="form-control form-control-sm bg-light fw-bold text-primary border-primary" value="{{ $offerNo }}" readonly>
                                <input type="hidden" name="offer_no" value="{{ $offerNo }}">
                            </div>
                        </div>
                        
                        {{-- MÜŞTERİ SEÇİMİ (AJAX UYUMLU BOŞALTILDI) --}}
                        <div class="mb-1 row align-items-center">
    <label class="col-sm-4 text-danger fw-bold">Müşteri Adı:*</label>
    <div class="col-sm-8">
        <select name="customer_id" id="customer_id" class="form-select form-select-sm border-primary shadow-none select2">
            <option value="">Müşteri Seçiniz</option>
            
            {{-- URL'den (request) veya Form Hatası Sonrası (old) Gelen ID Varsa Kontrol Ediyoruz --}}
            @if($selectedId = old('customer_id', request('customer_id')))
                @php
                    // Controller'dan gelen tüm aktif müşteriler arasından ilgili ID'li müşteriyi buluyoruz
                    $selectedCustomer = $customers->firstWhere('id', $selectedId);
                @endphp
                
                {{-- Müşteri sistemde varsa, Select2'nin algılaması için tek bir option basıyoruz --}}
                @if($selectedCustomer)
                    <option value="{{ $selectedCustomer->id }}" selected>{{ $selectedCustomer->name }}</option>
                @endif
            @endif
        </select>
    </div>
</div>
                        
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4">Kontak Adı:</label>
                            <div class="col-sm-8">
                                <select name="contact_id" id="contact_id" class="form-select form-select-sm">
                                    <option value="">Önce Müşteri Seçin</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4">Teklif Kapsamı:</label>
                            <div class="col-sm-8">
                                <select name="scope_type_id" id="scope_type_id" class="form-select form-select-sm border-primary">
                                    <option value="">-- Kapsam --</option>
                                    @foreach($scopeTypes as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4 text-danger fw-bold">Teklif Tarihi:*</label>
                            <div class="col-sm-8">
                                <input type="date" name="offer_date" id="offer_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4">Geçerlilik Tarihi:</label>
                            <div class="col-sm-8"><input type="date" name="valid_until" id="valid_until" class="form-control form-control-sm"></div>
                        </div>
                        <div class="mb-1 row align-items-center">
                            <label class="col-sm-4">Hatırlatma Tarihi:</label>
                            <div class="col-sm-8"><input type="date" name="reminder_date" id="reminder_date" class="form-control form-control-sm"></div>
                        </div>
                        <div class="mb-0 row align-items-center">
                            <label class="col-sm-4 text-nowrap">Ödeme Şekli:</label>
                            <div class="col-sm-8"><input type="text" name="payment_method" class="form-control form-control-sm" placeholder="30 Gün Vadeli vb."></div>
                        </div>
                        <div class="mb-0 row align-items-center">
                            <label class="col-sm-4">Teklif Onayı:</label>
                            <div class="col-sm-8"><input type="text" class="form-control form-control-sm bg-light" value="Açık" readonly></div>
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
                                <option value="Merkez">Merkez</option>
                                <option value="Şube">Şube</option>
                                <option value="Depo">Depo</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="small text-muted fw-bold">Müşteri Adresi:</label>
                            <textarea name="address" id="address" class="form-control form-control-sm" rows="2" placeholder="Adres detayları..."></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="small text-muted fw-bold">Açıklama / Notlar:</label>
                            <textarea name="description" id="description" class="form-control form-control-sm" rows="3" placeholder="Teklif genel notları..."></textarea>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="small fw-bold">Gerçekleşme İhtimali (%):</label>
                                <input type="number" name="probability" id="probability" class="form-control form-control-sm" value="50">
                            </div>
                            <div class="col-6">
                                <label class="small fw-bold text-nowrap">Gerçekleşme Tarihi:</label>
                                <input type="date" name="probability_date" id="probability_date" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="mt-2">
                            <label class="small fw-bold text-primary">Teklif Durumu:</label>
                            <select name="status" id="status" class="form-select form-select-sm text-primary fw-bold">
                                <option value="Açık">Açık</option>
                                <option value="Onaylandı">Onaylandı</option>
                                <option value="İptal">İptal</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. BÖLÜM: DANIŞMAN BİLGİLER --}}
            <div class="col-xl-4">
                <div class="card shadow-none border h-100">
                    <div class="card-header bg-light py-1 text-danger fw-bold border-bottom text-uppercase">Danışman Bilgileri</div>
                    <div class="card-body p-3">
                        <div class="mb-1"><label class="small fw-bold text-danger">Danışman Müşteri 1:</label><input type="text" name="consultant_1" class="form-control form-control-sm" placeholder="Danışman Firma Adı"></div>
                        <div class="mb-1"><label class="small fw-bold">Danışman 1 Kontak:</label><input type="text" name="consultant_1_contact" class="form-control form-control-sm"></div>
                        <div class="mb-1"><label class="small fw-bold text-danger">Danışman Müşteri 2:</label><input type="text" name="consultant_2" class="form-control form-control-sm"></div>
                        <div class="mb-1"><label class="small fw-bold">Danışman 2 Kontak:</label><input type="text" name="consultant_2_contact" class="form-control form-control-sm"></div>
                        <div class="mb-1"><label class="small fw-bold">Danışman Notları:</label><textarea name="consultant_notes" class="form-control form-control-sm text-danger" rows="2" placeholder="Özel notlar..."></textarea></div>
                        <div class="row g-2 mt-auto">
                            <div class="col-12"><label class="small fw-bold">Kayıp Nedeni:</label><input type="text" name="loss_reason" class="form-control form-control-sm"></div>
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
                <div class="p-2 border-bottom d-flex align-items-center bg-light justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-xs btn-success fw-bold px-3 shadow-sm" id="openParamModal">
                            <i class="fas fa-plus me-1"></i> Parametre Ekle
                        </button>
                        <span class="small fw-bold text-muted">Belge Para Birimi:</span>
                        <select name="currency" id="currency" class="form-select form-select-sm w-auto py-0 shadow-none" style="height: 24px;">
                            <option value="TL">TL</option>
                            <option value="USD">USD</option>
                            <option value="EUR">EUR</option>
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
                        <tbody id="offerLines" class="bg-white"></tbody>
                        <tfoot class="bg-light fw-bold border-top-2">
                            <tr>
                                <td colspan="4" class="text-end pe-3 text-uppercase small">Genel Toplam</td>
                                <td id="footerQty" class="text-center">0</td>
                                <td colspan="4"></td>
                                <td id="footerSubTotal" class="text-end pe-2">0,00</td>
                                <td></td>
                                <td id="footerGrandTotal" class="text-end pe-2 text-primary fs-6">0,00</td>
                            </tr>
                        </tfoot>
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
                                <input type="number" step="0.01" name="document_discount" class="form-control form-control-sm text-end border-0 bg-white fw-bold text-danger" value="0.00" id="doc_discount">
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
                <div class="mt-3 text-center d-grid">
                    <button type="button" class="btn btn-success fw-bold py-2 shadow-sm" id="btnFinalSave">
                        <i class="fas fa-check-double me-2"></i>TEKLİFİ TAMAMLA VE KAYDET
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
{{-- SELECT2 JAVASCRIPT KÜTÜPHANESİ --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    
    toastr.options = { "closeButton": true, "progressBar": true, "positionClass": "toast-bottom-right" };

    // 1. SELECT2 AJAX ENTEGRASYONU
    $('#customer_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'Müşteri Adı veya Kodu Yazın...',
        allowClear: true,
        minimumInputLength: 2, 
        ajax: {
            url: "{{ route('admin.customers.search') }}", 
            dataType: 'json',
            delay: 250, 
            data: function (params) {
                return { q: params.term };
            },
            processResults: function (data) {
                return { results: data };
            },
            cache: true
        },
        language: {
            inputTooShort: function() { return "Aramak için en az 2 harf yazın..."; },
            searching: function() { return "Aranıyor..."; },
            noResults: function() { return "Müşteri bulunamadı."; }
        }
    });

    // 2. MÜŞTERİ DEĞİŞİNCE ADRES VE KONTAK GETİRME İŞLEMİ (Sizin Orijinal Kodunuz)
    $('#customer_id').on('change', function() {
        let cid = $(this).val();
        
        if(cid) {
            // Müşteri id'sine göre güncel adresini AJAX ile çekelim
            axios.get('{{ url("admin/get-customer-details") }}/' + cid).then(res => {
                window.currentCustomerAddresses = res.data;
                updateCustomerAddress();
            }).catch(err => console.log("Adres getirilirken hata:", err));

            // Kontakları çekme
            axios.get('{{ url("admin/get-contacts") }}/' + cid).then(res => {
                let opts = '<option value="">-- Kontak Seçiniz --</option>';
                res.data.forEach(c => opts += `<option value="${c.id}">${c.full_name}</option>`);
                $('#contact_id').html(opts);
            }).catch(err => console.log("Kontaklar getirilirken hata:", err));
        } else {
            $('#address').val('');
            $('#contact_id').html('<option value="">Önce Müşteri Seçin</option>');
            window.currentCustomerAddresses = null;
        }
    });

    // Adres tipine göre adres alanını güncelleme fonksiyonu
    function updateCustomerAddress() {
        let addressType = $('#address_type').val();
        let address = '';
        
        if (window.currentCustomerAddresses) {
            if (addressType === 'Merkez') {
                address = window.currentCustomerAddresses.address1 || '';
            } else if (addressType === 'Şube') {
                address = window.currentCustomerAddresses.branch_address || '';
            } else if (addressType === 'Depo') {
                address = window.currentCustomerAddresses.warehouse_address || '';
            }
        }
        
        $('#address').val(address);
    }

    $('#address_type').on('change', function() { updateCustomerAddress(); });

    // --- YENİ ÖZELLİK: TALEP SEÇİMİ VE OTO DOLDURMA ---
    $('#request_select').on('change', function() {
        let selectedOption = $(this).find('option:selected');
        let customerId = selectedOption.data('customer');
        let customerName = selectedOption.data('customer-name');
        let contactId = selectedOption.data('contact');
        let description = selectedOption.data('desc');

        if(customerId) {
            var newOption = new Option(customerName, customerId, true, true);
            $('#customer_id').append(newOption).trigger('change');
            
            if(description) { $('#description').val("Talep Notu: " + description); }

            setTimeout(() => {
                if(contactId) { $('#contact_id').val(contactId); }
            }, 1000); 
            
            toastr.info('Talep bilgileri form alanlarına aktarıldı.');
        } else {
            $('#customer_id').val(null).trigger('change');
            $('#description').val('');
        }
    });

    $('#currency').on('change', function() { $('.pb-text').text($(this).val()); });

    // --- MODAL AÇMA VE VERİ GETİRME ---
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

    // --- SATIR EKLEME MANTIĞI ---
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

    // --- HESAPLAMA ---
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
            let rowSub = rowNet - rowDisc; 
            let rowTax = rowSub * (tr / 100);
            let rowTotal = rowSub + rowTax; 

            $(this).find('.disc-amount').text(rowDisc.toLocaleString('tr-TR', {minimumFractionDigits:2}));
            $(this).find('.row-subtotal').text(rowSub.toLocaleString('tr-TR', {minimumFractionDigits:2}));
            $(this).find('.row-total').text(rowTotal.toLocaleString('tr-TR', {minimumFractionDigits:2}));

            net += rowNet; discTotal += rowDisc; subTotal += rowSub; taxTotal += rowTax; grandTotal += rowTotal; totalQty += q;
        });

        let discountedTotal = subTotal - docDisc;
        let finalGrandTotal = grandTotal - docDisc; 

        const format = (v) => v.toLocaleString('tr-TR', {minimumFractionDigits:2});
        
        $('#txtNetTotal, #footerSubTotal').text(format(net));
        $('#txtDiscount').text(format(discTotal));
        $('#txtSubTotal').text(format(subTotal));
        $('#txtDiscountedTotal').text(format(discountedTotal));
        $('#txtTaxTotal').text(format(taxTotal));
        $('#txtGrandTotal, #footerGrandTotal').text(format(finalGrandTotal));
        $('#footerQty').text(totalQty);
    }

    // --- KAYDETME İŞLEMİ ---
    $('#mainSaveBtn, #btnFinalSave').on('click', function() {
        const btn = $(this);
        
        if (!$('#customer_id').val()) { toastr.error("Lütfen müşteri seçiniz!"); return; }
        if (!$('#offer_date').val()) { toastr.error("Lütfen teklif tarihi giriniz!"); return; }
        if ($('.line-row').length === 0) { toastr.error("Teklifte kalem bulunamadı!"); return; }

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> BEKLEYİN...');
        
        let formData = new FormData(document.getElementById('offerForm'));
        formData.set('offer_no', $('#offer_no').val() || '{{ $offerNo }}');
        formData.set('document_discount', $('#doc_discount').val() || 0);

        $('.line-row').each(function(i) {
            formData.append(`items[${i}][scope_parameter_id]`, $(this).data('id'));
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
        
        axios.post('{{ route("admin.offers.store") }}', formData)
            .then(res => {
                showNotification('Teklif Başarıyla Kaydedildi!', true);
                setTimeout(() => { window.location.href = "{{ route('admin.offers.index') }}"; }, 1500);
            })
            .catch(err => {
                btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> KAYDET');
                let errors = err.response?.data?.errors;
                if(errors) { Object.values(errors).flat().forEach(v => toastr.error(v)); } 
                else { toastr.error(err.response?.data?.message || 'Sistem hatası!'); }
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

    // --- SİHİRLİ DOKUNUŞ: SAYFA İLK AÇILDIĞINDA TETİKLEME ---
    // (Müşteri detayından butonla gelindiğinde çalışması için Select2'nin içine entegre ettik)
    if ($('#customer_id').val()) {
        setTimeout(function() {
            $('#customer_id').trigger('change');
        }, 100); // Select2 render olana kadar çok kısa bir süre bekliyoruz
    }

}); // DOCUMENT READY BİTİŞİ
</script>
@endpush