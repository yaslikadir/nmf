@extends('layouts.admin')

@push('css')
<style>
    .bg-info-soft { background-color: #e3f2fd; }
    .bg-danger-soft { background-color: #ffe6e6; }
    .bg-success-soft { background-color: #e3f9ed; }
    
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
        $isService = request('filter_type') == 'service';
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 mb-0 text-gray-800">
            <i class="fas fa-history me-2 text-primary"></i>
            Detaylı {{ $isService ? 'Hizmet' : 'Stok' }} Hareket Raporu
        </h2>
        <div class="btn-group shadow-sm">
            <button class="btn btn-sm btn-success px-3" onclick="window.print()"><i class="fas fa-print me-1"></i> Yazdır</button>
            <button class="btn btn-sm btn-outline-success px-3"><i class="fas fa-file-excel me-1"></i> Excel'e Aktar</button>
        </div>
    </div>

    {{-- FİLTRELEME PANELİ --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body bg-light rounded">
            <form action="{{ route('admin.materials.movements') }}" method="GET">
                
                {{-- GEÇİŞ (SWITCH) BUTONLARI --}}
                <div class="mb-3 border-bottom pb-3">
                    <div class="btn-group shadow-sm" role="group">
                        <input type="radio" class="btn-check" name="filter_type" id="filterMaterial" value="material" onchange="this.form.submit()" {{ !$isService ? 'checked' : '' }}>
                        <label class="btn btn-outline-primary btn-sm fw-bold px-4" for="filterMaterial"><i class="fas fa-boxes me-1"></i> Malzeme Hareketleri</label>

                        <input type="radio" class="btn-check" name="filter_type" id="filterService" value="service" onchange="this.form.submit()" {{ $isService ? 'checked' : '' }}>
                        <label class="btn btn-outline-primary btn-sm fw-bold px-4" for="filterService"><i class="fas fa-concierge-bell me-1"></i> Hizmet Hareketleri</label>
                    </div>
                </div>

                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="small fw-bold">{{ $isService ? 'Hizmet Seçiniz' : 'Malzeme Seçiniz' }}</label>
                        <select name="material_id" class="form-select form-select-sm">
                            <option value="">Tümü</option>
                            @foreach($materials as $mat)
                                <option value="{{ $mat->id }}" {{ request('material_id') == $mat->id ? 'selected' : '' }}>
                                    {{ $mat->name }} ({{ $mat->sku }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Hareket Tipi</label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="">Hepsi</option>
                            <option value="in" {{ request('type') == 'in' ? 'selected' : '' }}>Giriş (+)</option>
                            <option value="out" {{ request('type') == 'out' ? 'selected' : '' }}>Çıkış (-)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Başlangıç</label>
                        <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Bitiş</label>
                        <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold">Sorgula</button>
                        <a href="{{ route('admin.materials.movements', ['filter_type' => request('filter_type')]) }}" class="btn btn-sm btn-secondary w-100 fw-bold">Temizle</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- HAREKET TABLOSU --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-primary text-white small text-uppercase">
                        <tr>
                            <th class="ps-3">Tarih / Saat</th>
                            <th>Personel</th>
                            <th>{{ $isService ? 'Hizmet Bilgisi' : 'Malzeme Bilgisi' }}</th>
                            <th>İşlem Tipi</th>
                            <th class="text-end">Miktar</th>
                            @if(!$isService)
                                <th>Lot / Parti No</th>
                            @endif
                            <th>İşlem Nedeni / Referans</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movements as $mov)
                        <tr>
                            <td class="ps-3 small text-muted">{{ $mov->created_at->format('d.m.Y H:i') }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-xs me-2 bg-light rounded-circle text-center" style="width:24px; height:24px; line-height:24px;">
                                        <i class="fas fa-user-circle text-secondary"></i>
                                    </div>
                                    <span class="small fw-bold">{{ $mov->user?->name ?? 'Sistem / Silinmiş' }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $mov->material?->name ?? 'Malzeme bulunamadı' }}</div>
                                <div class="small text-muted">{{ $mov->inventory?->material?->sku ?? $mov->material?->sku ?? 'KOD-YOK' }}</div>
                            </td>
                            <td>
                                @if($mov->type == 'in')
                                    <span class="badge bg-success-soft text-success border border-success px-2">
                                        <i class="fas fa-arrow-down me-1"></i> {{ $isService ? 'HİZMET ALIMI' : 'STOK GİRİŞİ' }}
                                    </span>
                                @else
                                    <span class="badge bg-danger-soft text-danger border border-danger px-2">
                                        <i class="fas fa-arrow-up me-1"></i> {{ $isService ? 'HİZMET KULLANIMI' : 'STOK ÇIKIŞI' }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-end fw-bold {{ $mov->type == 'in' ? 'text-success' : 'text-danger' }}">
                                {{ $mov->type == 'in' ? '+' : '-' }}{{ number_format($mov->quantity, 2) }} <span class="small">{{ $mov->material->unit ?? '' }}</span>
                            </td>
                            
                            @if(!$isService)
                                <td class="small fw-bold">{{ $mov->inventory->lot_number ?? '-' }}</td>
                            @endif

                            <td>
                                <span class="small border-start ps-2 border-3 {{ str_contains($mov->reason, 'Analiz') ? 'border-info' : 'border-warning' }}">
                                    {{ $mov->reason }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $isService ? '6' : '7' }}" class="text-center py-5 text-muted">Belirtilen kriterlere uygun hareket kaydı bulunamadı.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white border-top-0 d-flex justify-content-end py-3">
            {{ $movements->appends(request()->query())->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection