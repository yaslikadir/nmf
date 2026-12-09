@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">

    {{-- ÜST BAŞLIK --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 mb-0 text-gray-800 fw-bold">
            <i class="fas fa-clipboard-check text-warning me-2"></i> Toplu Stok Sayım & Eşitleme
        </h2>
        <a href="{{ route('admin.materials.index') }}" class="btn btn-secondary btn-sm shadow-sm">
            <i class="fas fa-arrow-left me-1"></i> Malzeme Listesine Dön
        </a>
    </div>

    {{-- BİLDİRİM MESAJLARI --}}
    @if(session('success'))
        <div class="alert alert-success fw-bold shadow-sm"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div>
    @endif
    @if(session('info'))
        <div class="alert alert-info fw-bold shadow-sm"><i class="fas fa-info-circle me-1"></i> {{ session('info') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger fw-bold shadow-sm"><i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}</div>
    @endif

    {{-- 1. FİLTRELEME KARTI --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body bg-light border-bottom rounded-top">
            <form action="{{ route('admin.inventory-count.index') }}" method="GET" class="row align-items-end g-3">
                <div class="col-md-4">
                    <label class="fw-bold text-muted small mb-1">Kategoriye Göre Filtrele (Sadece Sayılacaklar)</label>
                    <select name="category_id" class="form-select border-0 shadow-sm">
                        <option value="">Tümü (Hizmetler Hariç)</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 shadow-sm fw-bold">
                        <i class="fas fa-filter me-1"></i> Filtrele
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- 2. SAYIM LİSTESİ KARTI --}}
    <div class="card shadow-sm border-0 mb-5">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-list-ol me-2"></i> Aktif Lot / Depo Listesi 
                <span class="badge bg-secondary ms-2">{{ $materials->count() }} Kayıt</span>
            </h6>
        </div>
        <div class="card-body p-0">
            <form action="{{ route('admin.inventory-count.sync') }}" method="POST" id="countForm">
                @csrf
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light small text-uppercase text-muted">
                            <tr>
                                <th class="ps-4">Malzeme / Kimyasal Adı</th>
                                <th>Kategori</th>
                                <th>Parti (Lot) No</th>
                                <th>Raf / Alan</th>
                                <th class="text-center bg-warning bg-opacity-10" width="120">Sistem Stoku</th>
                                <th width="200" class="text-primary">Gerçek Sayım</th>
                                <th width="150" class="text-center">Değişim (Fark)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($materials as $material)
                                
                                {{-- EĞER MALZEMENİN FİZİKSEL LOTLARI VARSA (MEVCUT STOK) --}}
                                @if($material->stocks->count() > 0)
                                    @foreach($material->stocks as $inv)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-bold text-dark">{{ $material->name }}</div>
                                                <small class="text-muted">{{ $material->sku }}</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">{{ $material->category->name ?? 'Kategorisiz' }}</span>
                                            </td>
                                            <td class="fw-bold">{{ $inv->lot_number ?? 'BELİRTİLMEMİŞ' }}</td>
                                            <td>{{ $inv->storage_location ?? '-' }}</td>
                                            
                                            <td class="text-center bg-warning bg-opacity-10 fw-bold fs-6">
                                                {{ number_format($inv->quantity, 2) }} <small class="text-muted">{{ $material->unit }}</small>
                                            </td>
                                            
                                            <td>
                                                <div class="input-group input-group-sm shadow-sm">
                                                    <input type="number" step="0.01" min="0" 
                                                           name="counts[{{ $inv->id }}]" 
                                                           class="form-control count-input border-primary" 
                                                           placeholder="Mevcudu güncelle..."
                                                           data-system-qty="{{ $inv->quantity }}"
                                                           data-unit="{{ $material->unit }}">
                                                    <span class="input-group-text bg-light text-muted">{{ $material->unit }}</span>
                                                </div>
                                            </td>
                                            <td class="text-center"><span class="diff-badge badge bg-secondary px-3 py-2 w-100">Değişiklik Yok</span></td>
                                        </tr>
                                    @endforeach
                                
                                {{-- EĞER MALZEME YENİYSE VE HİÇ STOĞU YOKSA (İLK SAYIM / DEVİR) --}}
                                @else
                                    <tr class="bg-light">
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $material->name }}</div>
                                            <small class="text-muted">{{ $material->sku }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $material->category->name ?? 'Kategorisiz' }}</span>
                                        </td>
                                        <td class="fw-bold text-success"><i class="fas fa-star text-warning me-1"></i> İLK SAYIM (YENİ)</td>
                                        <td>-</td>
                                        
                                        <td class="text-center bg-warning bg-opacity-10 fw-bold fs-6 text-danger">
                                            0.00 <small class="text-muted">{{ $material->unit }}</small>
                                        </td>
                                        
                                        <td>
                                            <div class="input-group input-group-sm shadow-sm">
                                                {{-- Dikkat: name="new_counts" olarak gönderiyoruz! --}}
                                                <input type="number" step="0.01" min="0" 
                                                       name="new_counts[{{ $material->id }}]" 
                                                       class="form-control count-input border-success" 
                                                       placeholder="İlk stoğu girin..."
                                                       data-system-qty="0"
                                                       data-unit="{{ $material->unit }}">
                                                <span class="input-group-text bg-light text-muted">{{ $material->unit }}</span>
                                            </div>
                                        </td>
                                        <td class="text-center"><span class="diff-badge badge bg-secondary px-3 py-2 w-100">Değişiklik Yok</span></td>
                                    </tr>
                                @endif
                                
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fas fa-boxes fa-3x mb-3 opacity-25"></i>
                                        <p class="mb-0">Seçili kritere uygun aktif envanter/lot kaydı bulunamadı.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($materials->count() > 0)
                    <div class="card-footer bg-white border-top p-4 d-flex justify-content-between align-items-center">
                        <div class="text-muted small">
                            <i class="fas fa-info-circle me-1"></i> Boş bırakılan kutularda işlem yapılmayacaktır. Sadece rakam girdiğiniz satırlar eşitlenir.
                        </div>
                        <button type="button" class="btn btn-success fw-bold px-5 shadow-sm btn-lg" id="btnSync">
                            <i class="fas fa-sync-alt me-2"></i> Miktarları Eşitle ve Kaydet
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    
    // Rakam girildikçe canlı farkı hesapla
    $('.count-input').on('input', function() {
        let inputVal = $(this).val();
        let systemQty = parseFloat($(this).data('system-qty'));
        let unit = $(this).data('unit');
        let diffBadge = $(this).closest('tr').find('.diff-badge');

        // Eğer input boşsa sıfırla
        if (inputVal === '') {
            diffBadge.removeClass('bg-success bg-danger').addClass('bg-secondary').text('Değişiklik Yok');
            return;
        }

        let countedQty = parseFloat(inputVal);
        let diff = countedQty - systemQty;

        if (diff > 0) {
            // FAZLA (GİRİŞ)
            diffBadge.removeClass('bg-secondary bg-danger').addClass('bg-success');
            diffBadge.html('<i class="fas fa-arrow-up me-1"></i> +' + diff.toFixed(2) + ' (Fazla)');
        } else if (diff < 0) {
            // EKSİK / FİRE (ÇIKIŞ)
            diffBadge.removeClass('bg-secondary bg-success').addClass('bg-danger');
            diffBadge.html('<i class="fas fa-arrow-down me-1"></i> ' + diff.toFixed(2) + ' (Fire)');
        } else {
            // BİREBİR EŞİT
            diffBadge.removeClass('bg-success bg-danger').addClass('bg-secondary').text('Tam Eşit');
        }
    });

    // Kaydetme Onayı (Kritik İşlem)
    $('#btnSync').on('click', function() {
        let filledCount = 0;
        $('.count-input').each(function() {
            if($(this).val() !== '') filledCount++;
        });

        if (filledCount === 0) {
            alert('Lütfen eşitleme yapmak için en az bir kaydın karşısına sayım miktarını girin!');
            return;
        }

        if (confirm('Dikkat! Girdiğiniz ' + filledCount + ' adet miktar için stok eşitlemesi yapılacak ve aradaki farklar "Sayım Logu" olarak hareket geçmişine yazılacaktır. Onaylıyor musunuz?')) {
            // Butonu kilitleyip formu gönder
            $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> İşleniyor...');
            $('#countForm').submit();
        }
    });

});
</script>
@endpush