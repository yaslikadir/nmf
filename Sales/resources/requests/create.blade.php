@extends('layouts.admin')

@push('css')
{{-- SELECT2 CSS KÜTÜPHANELERİ --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
<style>
    /* DROPDOWN TAŞMA ENGELLEYİCİ - Uzun şirket isimlerini ... ile keser */
    .select2-container {
        width: 100% !important;
    }
    .select2-selection__rendered {
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        padding-right: 20px !important; /* Çarpı butonu için boşluk */
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="text-primary fw-bold"><i class="fas fa-plus-circle me-2"></i>YENİ MÜŞTERİ TALEBİ OLUŞTUR</h5>
        <a href="{{ route('admin.requests.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Listeye Dön</a>
    </div>

    <form action="{{ route('admin.requests.store') }}" method="POST">
        @csrf
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="row">
                    {{-- SOL KOLON: TALEP BİLGİLERİ --}}
                    <div class="col-md-6 border-end">
                        <h6 class="text-warning fw-bold mb-3 border-bottom pb-2">TALEP BİLGİLERİ</h6>
                        
                        {{-- Talep No --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small">Talep No:</label>
                            <div class="col-sm-8">
                                <input type="text" name="request_no" class="form-control bg-light" value="{{ $newRequestNo }}" readonly>
                            </div>
                        </div>

                        {{-- Müşteri (URL'DEN VEYA HAFIZADAN GELEBİLEN DİNAMİK YAPI) --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Müşteri Adı:*</label>
                            <div class="col-sm-8">
                                <select name="customer_id" id="customer_select" class="form-select select2" required>
                                    {{-- URL'den (request) veya form doğrulama hatasından (old) gelen ID varsa yakalayıp basıyoruz --}}
                                    @if($selectedId = old('customer_id', request('customer_id')))
                                        @php
                                            $selectedCustomer = \Modules\Customers\Models\Customer::find($selectedId);
                                        @endphp
                                        @if($selectedCustomer)
                                            <option value="{{ $selectedCustomer->id }}" selected>{{ $selectedCustomer->name }}</option>
                                        @endif
                                    @endif
                                </select>
                            </div>
                        </div>

                        {{-- Kontak (AJAX ile dolacak) --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small">Kontak Adı:</label>
                            <div class="col-sm-8">
                                <select name="contact_id" id="contact_select" class="form-select">
                                    <option value="">Önce Müşteri Seçiniz</option>
                                </select>
                            </div>
                        </div>

                        {{-- Tarih --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Talep Tarihi:*</label>
                            <div class="col-sm-8">
                                <input type="datetime-local" name="request_date" class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                            </div>
                        </div>

                        {{-- Talep Tipi --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Talep Tipi:*</label>
                            <div class="col-sm-8">
                                <select name="request_type" class="form-select" required>
                                    <option value="">Seçiniz...</option>
                                    <option value="İç İzleme">İç İzleme</option>
                                    <option value="Kapsam Dışı">Kapsam Dışı</option>
                                    <option value="Kapsam İçi">Kapsam İçi</option>
                                </select>
                            </div>
                        </div>

                        {{-- Talep Durumu --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Talep Durumu:*</label>
                            <div class="col-sm-8">
                                <select name="request_status" class="form-select" required>
                                    <option value="Beklemede" selected>Beklemede</option>
                                    <option value="Dönüş Bekleniyor">Dönüş Bekleniyor</option>
                                    <option value="İptal Edildi">İptal Edildi</option>
                                    <option value="Onaylandı">Onaylandı</option>
                                    <option value="Talepte Revize Yapıldı">Talepte Revize Yapıldı</option>
                                </select>
                            </div>
                        </div>

                        {{-- Geliş Şekli --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Talep Geliş Şekli:*</label>
                            <div class="col-sm-8">
                                <select name="request_source" class="form-select" required>
                                    <option value="">Seçiniz...</option>
                                    <option value="İç İzleme">İç İzleme</option>
                                    <option value="Mail">Mail</option>
                                    <option value="Telefon">Telefon</option>
                                    <option value="Ziyaret">Ziyaret</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- SAĞ KOLON: TALEP NOTU --}}
                    <div class="col-md-6">
                        <h6 class="text-warning fw-bold mb-3 border-bottom pb-2">TALEP NOTU</h6>
                        <div class="form-group h-100">
                            <textarea name="description" class="form-control" style="height: 350px; resize: none;" placeholder="Müşterinin talebiyle ilgili detaylı notları buraya giriniz..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-light text-end">
                <button type="submit" class="btn btn-success px-5 fw-bold"><i class="fas fa-save me-1"></i> KAYDET</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
{{-- SELECT2 JAVASCRIPT KÜTÜPHANESİ --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        // 1. SELECT2 AJAX ENTEGRASYONU
        $('#customer_select').select2({
            theme: 'bootstrap-5',
            placeholder: 'Müşteri Adı veya Kodu Yazın...',
            allowClear: true,
            minimumInputLength: 2, // En az 2 harf girilmesini bekler
            ajax: {
                url: "{{ route('admin.customers.search') }}", 
                dataType: 'json',
                delay: 250, // Sunucuyu yormamak için yazarken çeyrek saniye bekler
                data: function (params) {
                    return {
                        q: params.term // Kullanıcının kutuya yazdığı harfler
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            },
            language: {
                inputTooShort: function() { return "Aramak için en az 2 harf yazın..."; },
                searching: function() { return "Aranıyor..."; },
                noResults: function() { return "Müşteri bulunamadı."; }
            }
        });

        // 2. MÜŞTERİ SEÇİLİNCE KONTAKLARI GETİR (AJAX)
        $('#customer_select').on('change', function() {
            var customerId = $(this).val();
            $('#contact_select').html('<option>Yükleniyor...</option>');
            
            if(customerId) {
                $.get('/admin/get-contacts/' + customerId, function(data) {
                    var options = '<option value="">Seçiniz</option>';
                    data.forEach(function(contact) {
                        options += '<option value="' + contact.id + '">' + contact.full_name + '</option>';
                    });
                    $('#contact_select').html(options);
                });
            } else {
                $('#contact_select').html('<option value="">Önce Müşteri Seçiniz</option>');
            }
        });

        // --- SİHİRLİ DOKUNUŞ: SAYFA İLK AÇILDIĞINDA OTOMATİK TETİKLEME ---
        // Müşteri kartındaki eylem menüsünden gelindiğinde tetiklenerek kontakların dolmasını sağlar.
        if ($('#customer_select').val()) {
            setTimeout(function() {
                $('#customer_select').trigger('change');
            }, 100); // Select2 render işlemleri için küçük güvenli bekleme süresi
        }
    });
</script>
@endpush