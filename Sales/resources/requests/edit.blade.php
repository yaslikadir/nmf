@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">
    {{-- ÜST BAŞLIK VE BUTONLAR --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="text-primary fw-bold">
            <i class="fas fa-edit me-2"></i>TALEP DÜZENLE: <span class="text-dark">{{ $request->request_no }}</span>
        </h5>
        <div>
            <a href="{{ route('admin.requests.create') }}" class="btn btn-sm btn-info text-white me-1">
                <i class="fas fa-plus me-1"></i> Yeni Kayıt
            </a>
            <a href="{{ route('admin.requests.index') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Listeye Dön
            </a>
        </div>
    </div>

    <form action="{{ route('admin.requests.update', $request->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <div class="row">
                    {{-- SOL KOLON: TALEP BİLGİLERİ --}}
                    <div class="col-md-5 border-end">
                        <h6 class="text-warning fw-bold mb-3 border-bottom pb-2">TALEP BİLGİLERİ</h6>
                        
                        {{-- Talep No --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small">Talep No:</label>
                            <div class="col-sm-8">
                                <input type="text" class="form-control bg-light" value="{{ $request->request_no }}" readonly>
                            </div>
                        </div>

                        {{-- Müşteri --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Müşteri Adı:*</label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <select name="customer_id" id="customer_select" class="form-select select2" required {{ $request->converted_offer_id ? 'disabled' : '' }}>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}" {{ $request->customer_id == $customer->id ? 'selected' : '' }}>
                                                {{ $customer->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    {{-- Müşteri Detayına Git Butonu (Görseldeki turuncu ok) --}}
                                    <a href="{{ route('admin.customers.show', $request->customer_id) }}" class="btn btn-outline-warning" target="_blank">
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        {{-- Kontak --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small">Kontak Adı:</label>
                            <div class="col-sm-8">
                                <select name="contact_id" id="contact_select" class="form-select" {{ $request->converted_offer_id ? 'disabled' : '' }}>
                                    <option value="">Seçiniz</option>
                                    @foreach($request->customer->contacts as $contact)
                                        <option value="{{ $contact->id }}" {{ $request->contact_id == $contact->id ? 'selected' : '' }}>
                                            {{ $contact->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Tarih --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Talep Tarihi:*</label>
                            <div class="col-sm-8">
                                <input type="datetime-local" name="request_date" class="form-control" 
                                       value="{{ \Carbon\Carbon::parse($request->request_date)->format('Y-m-d\TH:i') }}" required>
                            </div>
                        </div>

                        {{-- Tip --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Talep Tipi:*</label>
                            <div class="col-sm-8">
                                <select name="request_type" class="form-select" required>
                                    @foreach(['İç İzleme', 'Kapsam Dışı', 'Kapsam İçi'] as $opt)
                                        <option value="{{ $opt }}" {{ $request->request_type == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Durum --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Talep Durumu:*</label>
                            <div class="col-sm-8">
                                <select name="request_status" class="form-select" required>
                                    @foreach(['Beklemede', 'Dönüş Bekleniyor', 'İptal Edildi', 'Onaylandı', 'Talepte Revize Yapıldı'] as $opt)
                                        <option value="{{ $opt }}" {{ $request->request_status == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Kaynak --}}
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label fw-bold small text-danger">Talep Geliş Şekli:*</label>
                            <div class="col-sm-8">
                                <select name="request_source" class="form-select" required>
                                    @foreach(['İç İzleme', 'Mail', 'Telefon', 'Ziyaret'] as $opt)
                                        <option value="{{ $opt }}" {{ $request->request_source == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- ORTA KOLON: TALEP NOTU --}}
                    <div class="col-md-4 border-end">
                        <h6 class="text-warning fw-bold mb-3 border-bottom pb-2">TALEP NOTU</h6>
                        <div class="form-group h-100">
                            <textarea name="description" class="form-control h-100" style="min-height: 300px; resize: none;">{{ $request->description }}</textarea>
                        </div>
                    </div>

                    {{-- SAĞ KOLON: BAĞLI TEKLİF & BİLGİLER --}}
                    <div class="col-md-3">
                        
                        {{-- Eğer Teklife Dönüştüyse Göster --}}
                        @if($request->converted_offer_id)
                            <div class="alert alert-warning border-warning bg-light">
                                <label class="fw-bold small mb-1">Bağlı Teklif:</label>
                                <div class="input-group">
                                    <input type="text" class="form-control fw-bold text-primary" value="{{ $request->offer->offer_no ?? '-' }}" readonly>
                                    <a href="{{ route('admin.offers.edit', $request->converted_offer_id) }}" class="btn btn-warning text-white" title="Teklife Git">
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                                <small class="d-block mt-2 text-muted">Bu talep onaylanmış ve teklife dönüştürülmüştür.</small>
                            </div>
                        @else
                            {{-- Teklife Dönüştür Butonu (Edit Sayfasında da olsun) --}}
                            <div class="alert alert-info border-info bg-light text-center">
                                <i class="fas fa-info-circle fa-2x mb-2 text-info"></i>
                                <p class="small mb-3">Bu talep henüz teklife dönüştürülmedi.</p>
                                <a href="{{ route('admin.requests.convert', $request->id) }}" class="btn btn-primary w-100 btn-sm" onclick="return confirm('Teklif oluşturulacak, onaylıyor musunuz?')">
                                    <i class="fas fa-magic me-1"></i> Teklife Dönüştür
                                </a>
                            </div>
                        @endif

                    </div>
                </div>
            </div>

            {{-- ALT BUTONLAR VE LOG BİLGİSİ --}}
            <div class="card-footer bg-light">
                <div class="row align-items-center">
                    {{-- Butonlar --}}
                    <div class="col-md-6 text-center">
                        <button type="submit" class="btn btn-success px-4 fw-bold rounded-pill">
                            <i class="fas fa-save me-1"></i> Güncelle
                        </button>
                        
                        {{-- Silme Butonu --}}
                        <button type="button" class="btn btn-danger px-4 fw-bold rounded-pill ms-2" onclick="confirmDelete()">
                            <i class="fas fa-trash me-1"></i> Kayıt Sil
                        </button>
                    </div>

                    {{-- Log Bilgileri (Görseldeki gibi alt kısım) --}}
                    <div class="col-md-6">
                        <div class="d-flex justify-content-end gap-4 text-muted" style="font-size: 0.75rem;">
                            <div>
                                <span class="fw-bold">Oluş. Kullanıcı:</span> {{ $request->creator->name ?? '-' }}
                            </div>
                            <div>
                                <span class="fw-bold">Oluş. Tarihi:</span> {{ $request->created_at->format('d.m.Y H:i:s') }}
                            </div>
                            <div>
                                <span class="fw-bold">Günc. Tarihi:</span> {{ $request->updated_at->format('d.m.Y H:i:s') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- GİZLİ SİLME FORMU --}}
    <form id="deleteForm" action="{{ route('admin.requests.destroy', $request->id) }}" method="POST" class="d-none">
        @csrf @method('DELETE')
    </form>

</div>
@endsection

@push('scripts')
<script>
    // Silme Onayı
    function confirmDelete() {
        if(confirm('Bu talebi silmek istediğinize emin misiniz?')) {
            document.getElementById('deleteForm').submit();
        }
    }

    // Müşteri Seçilince Kontakları Getir
    $('#customer_select').change(function() {
        var customerId = $(this).val();
        var contactSelect = $('#contact_select');
        
        contactSelect.html('<option>Yükleniyor...</option>');
        
        if(customerId) {
            $.get('/admin/get-contacts/' + customerId, function(data) {
                var options = '<option value="">Seçiniz</option>';
                data.forEach(function(contact) {
                    options += '<option value="' + contact.id + '">' + contact.full_name + '</option>';
                });
                contactSelect.html(options);
            });
        } else {
            contactSelect.html('<option value="">Önce Müşteri Seçiniz</option>');
        }
    });
</script>
@endpush