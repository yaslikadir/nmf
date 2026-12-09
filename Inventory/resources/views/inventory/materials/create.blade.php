@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title" id="formTitle">Yeni Malzeme / Hizmet Tanımla</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.materials.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            
                            {{-- Kategori Seçimi --}}
                            <div class="col-md-12 mb-3 border-bottom pb-3">
                                <label class="form-label fw-bold text-primary">Kategori Seçiniz (Malzeme / Kimyasal / Hizmet)</label>
                                <select name="category_id" id="categorySelect" class="form-control form-control-lg @error('category_id') is-invalid @enderror" required>
                                    <option value="">-- Lütfen Bir Kategori Seçin --</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            {{-- Adı --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold" id="labelName">Malzeme / Tam Adı</label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Örn: Sülfürik Asit">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            {{-- CAS / Özellik --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-primary" id="labelCas">CAS Numarası / Teknik Özellikler</label>
                                <textarea name="cas_no" id="inputCas" class="form-control bg-light" rows="3" style="resize: vertical;">{{ old('cas_no') }}</textarea>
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
                                                <input type="text" name="manufacturer" class="form-control" value="{{ old('manufacturer') }}" placeholder="Örn: Merck, Sigma-Aldrich">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-bold small">Katalog / Lot No</label>
                                                <input type="text" name="lot_no" class="form-control" value="{{ old('lot_no') }}" placeholder="Örn: 100317 / LOT: K98765">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-bold small">Saklama Koşulu</label>
                                                <input type="text" name="storage_condition" class="form-control" value="{{ old('storage_condition') }}" placeholder="Örn: Oda Sıcaklığı, +4°C">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-bold small">Bulunduğu Raf No</label>
                                                <input type="text" name="shelf_no" class="form-control" value="{{ old('shelf_no') }}" placeholder="Örn: Raf-A3, Dolap-2">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-bold small text-danger">Son Kullanma Tarihi (SKT)</label>
                                                <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date') }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {{-- =================================================== --}}

                            {{-- Formül --}}
                            <div class="col-md-4 mb-3" id="divFormula">
                                <label class="form-label fw-bold">Formül</label>
                                <input type="text" name="formula" class="form-control" value="{{ old('formula') }}" placeholder="Örn: H2SO4">
                            </div>

                            {{-- Stok Kodu --}}
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold" id="labelSku">Sistem Kodu</label>
                                <input type="text" class="form-control fw-bold text-primary" value="Sistem Tarafından Oluşturulacak" readonly style="background-color: #e9ecef; cursor: not-allowed;">
                                <small class="text-muted" id="helpSku">Otomatik atanır</small>
                            </div>

                            {{-- Birim --}}
                            <div class="col-md-4 mb-3" id="divUnit">
                                <label class="form-label fw-bold">Birim</label>
                                <select name="unit" class="form-control">
                                    <option value="">Seçiniz...</option>
                                    <option value="ml">Mililitre (ml)</option>
                                    <option value="gr">Gram (gr)</option>
                                    <option value="kg">Kilogram (kg)</option>
                                    <option value="litre">Litre (L)</option>
                                    <option value="adet">Adet</option>
                                    <option value="paket">Paket</option>
                                    <option value="kutu">Kutu</option>
                                </select>
                            </div>

                            {{-- Min Stok (Kritik Miktar) --}}
                            <div class="col-md-4 mb-3" id="divMinStock">
                                <label class="form-label fw-bold text-danger">Kritik Miktar (Min Stok)</label>
                                <input type="number" name="min_stock" class="form-control" value="{{ old('min_stock', 0) }}" step="0.01">
                            </div>

                            {{-- MSDS Dosyası --}}
                            <div class="col-md-4 mb-3" id="divMsds">
                                <label class="form-label fw-bold">Güvenlik Bilgi Formu (MSDS - PDF)</label>
                                <input type="file" name="msds_file" class="form-control @error('msds_file') is-invalid @enderror">
                                @error('msds_file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                        </div>

                        <div class="mt-4 border-top pt-3 text-end">
                            <a href="{{ route('admin.materials.index') }}" class="btn btn-secondary me-2 px-4">İptal</a>
                            <button type="submit" class="btn btn-primary fw-bold px-4"><i class="fas fa-save me-1"></i> Kaydet ve Oluştur</button>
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
    
    $('#categorySelect').on('change', function() {
        let selectedCategoryText = $(this).find('option:selected').text().trim();

        // 1. KİMYASAL SEÇİMİ
        if (selectedCategoryText === 'Kimyasal' || selectedCategoryText === 'Referans Malzeme') {
            $('#formTitle').text('Yeni Kimyasal / Referans Malzeme Tanımla');
            $('#labelName').text('Tam Adı');
            $('#labelCas').text('CAS Numarası');
            $('#inputCas').attr('placeholder', 'Örn: 7664-93-9').attr('rows', '2');
            
            // Kimyasal Kutusunu Göster
            $('#chemicalFields').slideDown();

            // Diğer standartları göster
            $('#divFormula, #divUnit, #divMsds, #divMinStock').show();
            $('#labelSku').text('Stok Kodu');
            $('#helpSku').text('Örn: STK-2026-000X (Otomatik)');

        } 
        // 2. HİZMET / DİĞER SEÇİMİ
        else if (selectedCategoryText === 'Hizmet' || selectedCategoryText === 'Diğer') {
            let tipIsmi = selectedCategoryText;
            
            $('#formTitle').text('Yeni ' + tipIsmi + ' Tanımla');
            $('#labelName').text(tipIsmi + ' Adı');
            $('#labelCas').text('Talep Edilen Özellikler / Teknik Şartlar');
            $('#inputCas').attr('placeholder', tipIsmi + 'in tüm detaylarını buraya yazabilirsiniz.').attr('rows', '4');
            
            // Kimyasal kutusunu ve gereksizleri gizle
            $('#chemicalFields').slideUp().find('input').val(''); 
            $('#divFormula').hide().find('input').val('');
            $('#divUnit').hide().find('select').val('');
            $('#divMsds').hide().find('input').val('');
            $('#divMinStock').hide().find('input').val(0);

            $('#labelSku').text(tipIsmi + ' Kodu');
            $('#helpSku').text('Örn: ' + (tipIsmi === 'Hizmet' ? 'HZMT' : 'DGR') + '-2026-000X');

        } 
        // 3. STANDART FİZİKSEL MALZEME (Örn: Sarf Malzeme, Ekipman vs.)
        else {
            $('#formTitle').text('Yeni Malzeme Tanımla');
            $('#labelName').text('Malzeme Adı');
            $('#labelCas').text('Teknik Özellikler / Model Bilgisi');
            $('#inputCas').attr('placeholder', 'Ürünün teknik detayları...').attr('rows', '3');
            
            // Kimyasal kutusunu gizle
            $('#chemicalFields').slideUp().find('input').val('');

            // Standartları göster
            $('#divFormula, #divUnit, #divMsds, #divMinStock').show();
            $('#labelSku').text('Stok Kodu');
            $('#helpSku').text('Örn: STK-2026-000X (Otomatik)');
        }
    });

    // Sayfa yüklendiğinde eski bir seçim varsa tetikle (Validasyon hatası dönünce açık kalması için)
    if($('#categorySelect').val() !== '') {
        $('#categorySelect').trigger('change');
    }
});
</script>
@endpush