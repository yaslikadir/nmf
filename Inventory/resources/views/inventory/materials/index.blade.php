@extends('layouts.admin')

@push('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
<style>
    .bg-info-soft { background-color: #e3f2fd; }
    .bg-danger-soft { background-color: #ffe6e6; }
    .bg-success-soft { background-color: #e3f9ed; }
    .bg-warning-soft { background-color: #fff9e6; }
    .btn-export { font-size: 0.75rem; padding: 4px 12px; font-weight: bold; }
    .action-icon { cursor: pointer; margin: 0 5px; color: #6c757d; transition: color 0.2s; }
    .action-icon:hover { color: #0d6efd; }
    
    /* Toggle Buton Renkleri */
    .btn-check:checked + .btn-outline-primary {
        background-color: #0d6efd;
        color: white;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    
    @php
        // Geçerli filtre durumunu al (Varsayılan: material)
        $isService = request('filter_type') == 'service';
    @endphp

    {{-- ÜST AKSİYON ÇUBUĞU --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="text-primary fw-bold mb-0 text-uppercase">
            <i class="fas {{ $isService ? 'fa-concierge-bell' : 'fa-boxes' }} me-2"></i>
            {{ $isService ? 'HİZMET LİSTESİ' : 'ENVANTER VE MALZEME LİSTESİ' }}
        </h5>
        <div class="d-flex gap-2">
            {{-- TOPLU SAYIM BUTONU (Sadece Malzeme/Kimyasal modunda görünür) --}}
            @if(!$isService)
                <a href="{{ route('admin.inventory-count.index') }}" class="btn btn-sm btn-warning text-dark px-4 fw-bold shadow-sm" title="Depo Sayım Modülüne Git">
                    <i class="fas fa-clipboard-check me-1"></i> TOPLU SAYIM
                </a>
            @endif

            {{-- YENİ EKLENEN: KİMYASAL FR-06 RAPOR BUTONU --}}
            @if(!$isService)
                <a href="{{ route('admin.materials.chemicalReport') }}" target="_blank" class="btn btn-sm btn-info text-white px-4 fw-bold shadow-sm" title="FR-06 Kimyasal Raporunu Yazdır">
                    <i class="fas fa-print me-1"></i> FR-06 RAPORU
                </a>
            @endif

            <a href="{{ route('admin.materials.create') }}" class="btn btn-sm btn-success px-4 fw-bold shadow-sm">
                <i class="fas fa-plus me-1"></i> YENİ {{ $isService ? 'HİZMET' : 'MALZEME' }} TANIMLA
            </a>
            <button type="button" class="btn btn-sm btn-primary px-4 fw-bold shadow-sm" onclick="location.reload();">
                <i class="fas fa-sync me-1"></i> YENİLE
            </button>
        </div>
    </div>

    {{-- İSTATİSTİK KARTLARI --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-info-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Toplam Kayıt</h6>
                            <h3 class="fw-bold mb-0 text-info">{{ $stats['total'] }}</h3>
                        </div>
                        <div class="fs-1 text-info opacity-50"><i class="fas fa-microscope"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Kritik Stok</h6>
                            <h3 class="fw-bold mb-0 text-danger">{{ $stats['critical'] }}</h3>
                        </div>
                        <div class="fs-1 text-danger opacity-50"><i class="fas fa-exclamation-triangle"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">MSDS Kayıtlı</h6>
                            <h3 class="fw-bold mb-0 text-success">{{ $stats['with_msds'] }}</h3>
                        </div>
                        <div class="fs-1 text-success opacity-50"><i class="fas fa-file-shield"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Kategoriler</h6>
                            <h3 class="fw-bold mb-0 text-warning">{{ $stats['categories'] }}</h3>
                        </div>
                        <div class="fs-1 text-warning opacity-50"><i class="fas fa-tags"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- LİSTE VE FİLTRELER --}}
    <div class="card shadow-none border mb-3">
        <div class="card-header bg-light py-2 border-bottom">
            <div class="row align-items-center g-2">
               <div class="col-md-9">
                    {{-- ARAMA VE SWITCH FORMU --}}
                    <form action="{{ route('admin.materials.index') }}" method="GET" class="d-flex gap-2 align-items-center flex-wrap">
                        
                        {{-- GEÇİŞ (SWITCH) BUTONLARI --}}
                        <div class="btn-group shadow-sm" role="group">
                            <input type="radio" class="btn-check" name="filter_type" id="filterMaterial" value="material" onchange="this.form.submit()" {{ !$isService ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary btn-sm fw-bold px-3" for="filterMaterial"><i class="fas fa-boxes me-1"></i> Malzemeler</label>

                            <input type="radio" class="btn-check" name="filter_type" id="filterService" value="service" onchange="this.form.submit()" {{ $isService ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary btn-sm fw-bold px-3" for="filterService"><i class="fas fa-concierge-bell me-1"></i> Hizmetler</label>
                        </div>

                        {{-- DURUM FİLTRESİ --}}
                        <select name="status_filter" class="form-select form-select-sm shadow-sm border-primary" style="width: 140px; font-weight: 600;" onchange="this.form.submit()">
                            <option value="active" {{ request('status_filter', 'active') == 'active' ? 'selected' : '' }}>Aktif Kayıtlar</option>
                            <option value="passive" {{ request('status_filter') == 'passive' ? 'selected' : '' }}>Pasif Kayıtlar</option>
                            <option value="all" {{ request('status_filter') == 'all' ? 'selected' : '' }}>Tümünü Göster</option>
                        </select>

                        {{-- KATEGORİ FİLTRESİ (Hizmet Değilse Görünür) --}}
                        @if(!$isService)
                        <select name="category_id" class="form-select form-select-sm shadow-sm border-primary" style="width: 160px; font-weight: 600;" onchange="this.form.submit()">
                            <option value="">Tüm Kategoriler</option>
                            @foreach(\Modules\Inventory\Models\InventoryCategory::where('slug', '!=', 'hizmet')->get() as $cat)
                                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @endif

                        {{-- ARAMA ÇUBUĞU --}}
                        <div class="input-group input-group-sm" style="max-width: 250px;">
                            <input type="text" name="search" class="form-control shadow-sm" placeholder="Ad, Kod veya Özellik Ara..." value="{{ request('search') }}">
                            <button type="submit" class="btn btn-primary shadow-sm"><i class="fas fa-search"></i></button>
                        </div>
                        
                    </form>
                </div>
                <div class="col-md-3 text-end">
                    <button type="button" class="btn btn-sm btn-success btn-export shadow-sm" id="btnExportXLS"><i class="fas fa-file-excel me-1"></i> XLS</button>
                    <button type="button" class="btn btn-sm btn-danger btn-export shadow-sm" id="btnExportPDF"><i class="fas fa-file-pdf me-1"></i> PDF</button>
                </div>
            </div>
        </div>
        
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0 align-middle" id="materialsTable" style="font-size: 0.85rem;">
                    <thead class="bg-primary text-white text-center">
                        <tr>
                            <th width="40">#</th>
                            <th>{{ $isService ? 'Hizmet Kodu' : 'Stok Kodu' }}</th>
                            <th class="text-start">{{ $isService ? 'Hizmet Adı' : 'Malzeme Adı' }}</th>
                            
                            {{-- Malzemeyse Üretici Firma burada görünsün --}}
                            @if(!$isService)
                                <th>Üretici Firma</th>
                            @endif

                            <th>Kategori</th>
                            
                            @if($isService)
                                <th>Talep Edilen Özellikler</th>
                            @else
                                <th>Lot No</th>
                                <th>Raf No</th>
                                <th>SKT (Miad)</th>
                                <th>Mevcut Stok</th>
                                <th>Birim</th>
                                <th>Stok Durumu</th>
                            @endif
                            
                            <th width="140">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody class="text-center bg-white">
                        @forelse($materials as $index => $material)
                        <tr data-id="{{ $material->id }}" class="{{ !($material->is_active ?? true) ? 'bg-light text-muted' : '' }}">
                            <td class="text-muted">{{ $materials->firstItem() + $index }}</td>
                            <td class="fw-bold text-primary">{{ $material->sku }}</td>
                            <td class="text-start text-dark fw-bold">
                                {{ $material->name }} 
                                @if(!$isService && $material->formula) 
                                    <small class="text-muted fw-normal ms-1">({{ $material->formula }})</small> 
                                @endif
                            </td>
                            
                            {{-- Üretici Firma Hücresi --}}
                            @if(!$isService)
                                <td>{{ $material->manufacturer ?? '-' }}</td>
                            @endif

                            <td>
                                @if($isService)
                                    <span class="badge bg-info text-white shadow-sm"><i class="fas fa-concierge-bell me-1"></i> {{ $material->category->name ?? 'Hizmet' }}</span>
                                @else
                                    <span class="badge bg-light text-dark border">{{ $material->category->name ?? '-' }}</span>
                                @endif
                            </td>
                            
                            @if($isService)
                                {{-- HİZMET İSE SADECE ÖZELLİKLER --}}
                                <td>{{ $material->cas_no ?? '-' }}</td>
                            @else
                                {{-- MALZEME/KİMYASAL İSE KALAN SÜTUNLAR --}}
                                <td class="fw-bold text-secondary">{{ $material->lot_no ?? '-' }}</td>
                                <td class="text-dark fw-bold">{{ $material->shelf_no ?? '-' }}</td>
                                <td>
                                    @if($material->expiry_date)
                                        <span class="{{ \Carbon\Carbon::parse($material->expiry_date)->isPast() ? 'text-danger fw-bold' : 'text-dark' }}">
                                            {{ \Carbon\Carbon::parse($material->expiry_date)->format('d.m.Y') }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                
                                {{-- Stok Verileri --}}
                                <td>
                                    <span class="badge {{ $material->total_stock <= $material->min_stock ? 'bg-danger' : 'bg-success' }} fs-6">
                                        {{ number_format($material->total_stock, 2) }}
                                    </span>
                                </td>
                                <td>{{ $material->unit }}</td>
                                <td>
                                    @if($material->total_stock <= $material->min_stock)
                                        <span class="badge bg-danger-soft text-danger border border-danger">Kritik</span>
                                    @else
                                        <span class="badge bg-success-soft text-success border border-success">Normal</span>
                                    @endif
                                </td>
                            @endif

                            <td>
                                {{-- Hızlı Durum Değiştirme (Toggle) Butonu --}}
                                <form action="{{ route('admin.materials.toggle', $material->id) }}" method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="border-0 bg-transparent p-0 action-icon {{ ($material->is_active ?? true) ? 'text-secondary' : 'text-success' }}" title="{{ ($material->is_active ?? true) ? 'Pasife Al' : 'Aktif Et' }}">
                                        <i class="fas {{ ($material->is_active ?? true) ? 'fa-eye-slash' : 'fa-check' }}"></i>
                                    </button>
                                </form>

                                <a href="{{ route('admin.materials.show', $material->id) }}" class="action-icon" title="Görüntüle"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('admin.materials.edit', $material->id) }}" class="action-icon text-warning" title="Düzenle"><i class="fas fa-edit"></i></a>
                                @if(!$isService && $material->msds_file)
                                    <a href="{{ asset('storage/'.$material->msds_file) }}" target="_blank" class="action-icon text-info" title="MSDS İndir"><i class="fas fa-file-medical"></i></a>
                                @endif
                                <a href="javascript:void(0);" onclick="deleteMaterial({{ $material->id }})" class="action-icon text-danger" title="Sil"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            {{-- Sütun sayısına göre dinamik colspan ayarı --}}
                            <td colspan="{{ $isService ? '6' : '12' }}" class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                                <p>Aradığınız kritere uygun kayıt bulunamadı.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-between align-items-center p-3 border-top bg-light">
                <div class="small text-muted">
                    Toplam <b>{{ $materials->total() }}</b> kayıttan <b>{{ $materials->firstItem() ?? 0 }} - {{ $materials->lastItem() ?? 0 }}</b> arası gösteriliyor.
                </div>
                <div>
                    {{ $materials->appends(request()->query())->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- SİLME MODALI --}}
<form id="deleteForm" method="POST" style="display:none;">
    @csrf @method('DELETE')
</form>

@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
    function deleteMaterial(id) {
        if(confirm('Bu kaydı silmek istediğinize emin misiniz?')) {
            const form = document.getElementById('deleteForm');
            form.action = '/admin/materials/' + id;
            form.submit();
        }
    }
</script>
@endpush