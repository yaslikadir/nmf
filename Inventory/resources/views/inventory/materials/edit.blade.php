@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="text-primary fw-bold mb-0" id="formTitle">
                        <i class="fas fa-edit me-2"></i>KAYIT DÜZENLE: {{ $material->sku }}
                    </h5>
                    <a href="{{ route('admin.materials.index') }}" class="btn btn-sm btn-secondary shadow-sm">
                        <i class="fas fa-arrow-left me-1"></i> Listeye Dön
                    </a>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.materials.update', $material->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            
                            {{-- Kategori Seçimi --}}
                            <div class="col-md-12 mb-3 border-bottom pb-3">
                                <label class="form-label fw-bold text-primary">Kategori (Malzeme / Kimyasal / Hizmet Türü)</label>
                                <select name="category_id" id="categorySelect" class="form-select form-control-lg @error('category_id') is-invalid @enderror">
                                    <option value="">Kategori Seçiniz...</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id', $material->category_id) == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <small class="text-muted text-danger mt-1 d-block"><i class="fas fa-exclamation-circle"></i> Dikkat: Kategoriyi değiştirirseniz, stok kodunun ön eki otomatik güncellenecektir.</small>
                            </div>

                            {{-- Malzeme / Hizmet Adı --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold" id="labelName">Kimyasal / Malzeme Adı</label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $material->name) }}">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            {{-- CAS No / Özellikler --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold" id="labelCas">CAS Numarası / Teknik Özellikler</label>
                                <textarea name="cas_no" id="inputCas" class="form-control bg-light" rows="2" style="resize: vertical;">{{ old('cas_no', $material->cas_no) }}</textarea>
                            </div>

                            {{-- ===== KİMYASALLARA ÖZEL ALANLAR (GİZLİ BAŞLAR) ===== --}}
                            <div class="col-12 mb-3" id="chemicalFields" style="display: none;">
                                <div class="card bg-light border-info shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title text-info border-bottom pb-2 mb-3">
                                            <i class="fas fa-flask"></i> Kimyasal & Referans Malzeme Detayları
                                        </h5>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-bold small">Üretici Firma Adı</label>
                                                <input type="text" name="manufacturer" class="form-control" value="{{ old('manufacturer', $material->manufacturer) }}">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-bold small">Katalog / Lot No</label>
                                                <input type="text" name="lot_no" class="form-control" value="{{ old('lot_no', $material->lot_no) }}">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-bold small">Saklama Koşulu</label>
                                                <input type="text" name="storage_condition" class="form-control" value="{{ old('storage_condition', $material->storage_condition) }}">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-bold small">Bulunduğu Raf No</label>
                                                <input type="text" name="shelf_no" class="form-control" value="{{ old('shelf_no', $material->shelf_no) }}">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-bold small text-danger">Son Kullanma Tarihi (SKT)</label>
                                                <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date', $material->expiry_date ? \Carbon\Carbon::parse($material->expiry_date)->format('Y-m-d') : '') }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {{-- =================================================== --}}

                            {{-- Formül (Gizlenebilir) --}}
                            <div class="col-md-4 mb-3" id="divFormula">
                                <label class="form-label fw-bold">Formül</label>
                                <input type="text" name="formula" class="form-control" value="{{ old('formula', $material->formula) }}">
                            </div>

                            {{-- Stok/Hizmet Kodu (Salt Okunur) --}}
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold" id="labelSku">Mevcut Kod (Değiştirilemez)</label>
                                <input type="text" name="sku" id="inputSku" class="form-control bg-light text-primary fw-bold" value="{{ $material->sku }}" readonly>
                                <small class="text-muted" id="helpSku">Kategori değişiminde sistem kodu yeniden atar.</small>
                            </div>

                            {{-- Birim (Gizlenebilir) --}}
                            <div class="col-md-4 mb-3" id="divUnit">
                                <label class="form-label fw-bold">Birim</label>
                                <select name="unit" class="form-select">
                                    <option value="">Seçiniz...</option>
                                    <option value="ml" {{ $material->unit == 'ml' ? 'selected' : '' }}>Mililitre (ml)</option>
                                    <option value="gr" {{ $material->unit == 'gr' ? 'selected' : '' }}>Gram (gr)</option>
                                    <option value="kg" {{ $material->unit == 'kg' ? 'selected' : '' }}>Kilogram (kg)</option>
                                    <option value="litre" {{ $material->unit == 'litre' ? 'selected' : '' }}>Litre (L)</option>
                                    <option value="adet" {{ $material->unit == 'adet' ? 'selected' : '' }}>Adet</option>
                                    <option value="paket" {{ $material->unit == 'paket' ? 'selected' : '' }}>Paket</option>
                                    <option value="kutu" {{ $material->unit == 'kutu' ? 'selected' : '' }}>Kutu</option>
                                </select>
                            </div>

                            {{-- Kritik Stok (Gizlenebilir) --}}
                            <div class="col-md-4 mb-3" id="divMinStock">
                                <label class="form-label fw-bold text-danger">Kritik Stok Seviyesi</label>
                                <input type="number" name="min_stock" class="form-control" value="{{ old('min_stock', $material->min_stock) }}" step="0.01">
                            </div>

                            {{-- MSDS Dosyası (Gizlenebilir) --}}
                            <div class="col-md-4 mb-3" id="divMsds">
                                <label class="form-label fw-bold">MSDS (PDF Güncelle)</label>
                                <input type="file" name="msds_file" class="form-control @error('msds_file') is-invalid @enderror">
                                @if($material->msds_file)
                                    <div class="mt-2">
                                        <a href="{{ asset('storage/' . $material->msds_file) }}" target="_blank" class="text-danger small fw-bold">
                                            <i class="fas fa-file-pdf me-1"></i> Mevcut Dosyayı Görüntüle
                                        </a>
                                    </div>
                                @endif
                                @error('msds_file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.materials.index') }}" class="btn btn-light px-4 border shadow-sm">Vazgeç</a>
                            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                <i class="fas fa-save me-1"></i> Değişiklikleri Kaydet
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    
    function toggleFormFields() {
        let selectedCategoryText = $('#categorySelect').find("option:selected").text().trim();
        let currentSku = "{{ $material->sku }}"; 

        // 1. KİMYASAL SEÇİMİ
        if (selectedCategoryText === 'Kimyasal' || selectedCategoryText === 'Referans Malzeme') {
            $('#formTitle').html('<i class="fas fa-edit me-2"></i>KİMYASAL DÜZENLE: <span class="text-secondary">' + currentSku + '</span>');
            $('#labelName').text('Tam Adı');
            $('#labelCas').text('CAS Numarası');
            
            $('#chemicalFields').slideDown();
            $('#divFormula, #divUnit, #divMsds, #divMinStock').show();

            $('#labelSku').text('Stok Kodu (Değiştirilemez)');
            $('#helpSku').text('Sistem kodlaması korunur.');
        } 
        // 2. HİZMET / DİĞER SEÇİMİ
        else if (selectedCategoryText === 'Hizmet' || selectedCategoryText === 'Diğer') {
            let tipIsmi = selectedCategoryText;
            $('#formTitle').html('<i class="fas fa-edit me-2"></i>' + tipIsmi.toUpperCase() + ' KARTI DÜZENLE: <span class="text-secondary">' + currentSku + '</span>');
            $('#labelName').text(tipIsmi + ' Adı');
            $('#labelCas').text('Talep Edilen Özellikler / Teknik Şartlar');
            
            $('#chemicalFields').slideUp();
            $('#divFormula, #divUnit, #divMsds, #divMinStock').hide();

            $('#labelSku').text(tipIsmi + ' Kodu (Değiştirilemez)');
            $('#helpSku').text('Sistem kodlaması korunur.');
        } 
        // 3. STANDART FİZİKSEL MALZEME
        else {
            $('#formTitle').html('<i class="fas fa-edit me-2"></i>MALZEME KARTI DÜZENLE: <span class="text-secondary">' + currentSku + '</span>');
            $('#labelName').text('Malzeme Adı');
            $('#labelCas').text('Teknik Özellikler / Model Bilgisi');
            
            $('#chemicalFields').slideUp();
            $('#divFormula, #divUnit, #divMsds, #divMinStock').show();

            $('#labelSku').text('Stok Kodu (Değiştirilemez)');
            $('#helpSku').text('Sistem kodlaması korunur.');
        }
    }

    // Sayfa ilk yüklendiğinde veritabanından gelen kategoriye göre formu ayarla
    toggleFormFields();

    // Kullanıcı kategoriyi elle değiştirirse formu anında uyarla
    $('#categorySelect').on('change', function() {
        toggleFormFields();
    });

});
</script>
@endpush