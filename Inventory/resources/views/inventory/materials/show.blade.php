@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">
    
    @php
        // 1. Hizmet Kontrolü
        $isService = \Illuminate\Support\Str::startsWith($material->sku, 'HZMT') || ($material->category && $material->category->slug == 'hizmet');
        
        // 2. Kimyasal Kontrolü
        $isChemical = $material->category && in_array($material->category->slug, ['kimyasal', 'referans-malzeme']);
    @endphp

    {{-- BAŞLIK ALANI --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 mb-0 text-gray-800 fw-bold">
            @if($isService)
                <i class="fas fa-concierge-bell text-info me-2"></i> Hizmet Detay Kartı
            @elseif($isChemical)
                <i class="fas fa-flask text-danger me-2"></i> Kimyasal Detay Kartı
            @else
                <i class="fas fa-box text-primary me-2"></i> Malzeme Detay Kartı
            @endif
        </h2>
        <div>
            <a href="{{ route('admin.materials.edit', $material->id) }}" class="btn btn-warning text-dark fw-bold btn-sm shadow-sm">
                <i class="fas fa-edit me-1"></i> Düzenle
            </a>
            
            {{-- YENİ EKLENEN: HAFIZADAKİ LİSTE SAYFASINA DÖNÜŞ (Örn: sayfa 3) --}}
            <a href="{{ session('material_list_url', route('admin.materials.index', ['filter_type' => $isService ? 'service' : 'material'])) }}" class="btn btn-secondary btn-sm shadow-sm ms-2">
                <i class="fas fa-arrow-left me-1"></i> Listeye Dön
            </a>
        </div>
    </div>

    <div class="row">
        {{-- ========================================== --}}
        {{-- SOL KOLON: MALZEME / HİZMET KÜNYESİ --}}
        {{-- ========================================== --}}
        <div class="col-xl-4 col-md-5 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body text-center py-4">
                    
                    {{-- QR KOD ALANI --}}
                    <div class="mb-4 d-inline-block p-3 border rounded bg-light shadow-sm">
                        {!! QrCode::size(130)->generate($material->sku) !!}
                        <div class="mt-2 fw-bold text-primary fs-5">{{ $material->sku }}</div>
                    </div>
                    
                    <h4 class="fw-bold mb-1 text-dark">{{ $material->name }}</h4>
                    <p class="text-muted small mb-4 border border-secondary rounded d-inline-block px-3 py-1 bg-light">
                        {{ $material->category->name ?? 'Kategori Atanmamış' }}
                    </p>
                    
                    <hr>

                    {{-- BİLGİ LİSTESİ --}}
                    <div class="row text-start mt-3 g-3">
                        <div class="col-12">
                            <label class="small text-muted mb-0 d-block">{{ $isService ? 'Talep Edilen Özellikler' : 'CAS No / Özellikler' }}</label>
                            <span class="fw-bold text-dark">{{ $material->cas_no ?? '-' }}</span>
                        </div>
                        
                        {{-- KİMYASALLARA ÖZEL ALANLAR --}}
                        @if($isChemical)
                            <div class="col-12">
                                <label class="small text-muted mb-0 d-block">Üretici Firma</label>
                                <span class="fw-bold text-dark">{{ $material->manufacturer ?? '-' }}</span>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted mb-0 d-block">Master Lot No</label>
                                <span class="fw-bold text-dark">{{ $material->lot_no ?? '-' }}</span>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted mb-0 d-block">Saklama Koşulu</label>
                                <span class="fw-bold text-dark">{{ $material->storage_condition ?? '-' }}</span>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted mb-0 d-block">Raf No</label>
                                <span class="fw-bold text-dark">{{ $material->shelf_no ?? '-' }}</span>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted mb-0 d-block">Master SKT</label>
                                <span class="fw-bold {{ ($material->expiry_date && $material->expiry_date < now()) ? 'text-danger' : 'text-dark' }}">
                                    {{ $material->expiry_date ? \Carbon\Carbon::parse($material->expiry_date)->format('d.m.Y') : '-' }}
                                </span>
                            </div>
                        @endif

                        {{-- HİZMET DEĞİLSE (Malzeme veya Kimyasalsa) GÖSTERİLECEK ORTAK ALANLAR --}}
                        @if(!$isService)
                            <div class="col-12">
                                <label class="small text-muted mb-0 d-block">Formül</label>
                                <span class="fw-bold text-dark">{{ $material->formula ?? '-' }}</span>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted mb-0 d-block">Birim</label>
                                <span class="fw-bold text-uppercase text-dark">{{ $material->unit ?? '-' }}</span>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted mb-0 d-block">Kritik Stok (Min)</label>
                                <span class="fw-bold text-danger">{{ number_format($material->min_stock ?? 0, 2) }}</span>
                            </div>
                        @endif
                    </div>

                    @if(!$isService)
                        <hr class="my-4">
                        @if($material->msds_file)
                            <a href="{{ asset('storage/' . $material->msds_file) }}" target="_blank" class="btn btn-outline-danger w-100 fw-bold shadow-sm">
                                <i class="fas fa-file-shield me-2"></i> MSDS PDF Görüntüle
                            </a>
                        @else
                            <button class="btn btn-outline-secondary w-100 disabled" disabled><i class="fas fa-ban me-1"></i> MSDS Dosyası Yok</button>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        {{-- ========================================== --}}
        {{-- SAĞ KOLON: İŞLEM VE ENVANTER DETAYLARI --}}
        {{-- ========================================== --}}
        <div class="col-xl-8 col-md-7 mb-4">
            
            @if($isService)
                {{-- HİZMET GÖRÜNÜMÜ --}}
                <div class="card shadow-sm border-0 mb-4 bg-info text-white">
                    <div class="card-body py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white-50 mb-1 text-uppercase fw-bold">Hizmet Durumu</h6>
                                <h2 class="display-6 fw-bold mb-0">Aktif ve Kullanılabilir</h2>
                            </div>
                            <div class="opacity-50 display-3">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-history me-2"></i>Satın Alma Geçmişi</h6>
                        <a href="{{ route('admin.purchase.requests.create', ['material_id' => $material->id]) }}" class="btn btn-sm btn-info text-white fw-bold px-3 shadow-sm">
                            <i class="fas fa-shopping-cart me-1"></i> Yeni Hizmet Talebi
                        </a>
                    </div>
                    <div class="card-body text-center py-5 text-muted">
                        <i class="fas fa-clipboard-list fa-3x mb-3 opacity-25"></i>
                        <p class="mb-0">Bu hizmet için henüz satın alma veya talep geçmişi bulunmuyor.</p>
                    </div>
                </div>

            @else
                {{-- MALZEME / KİMYASAL GÖRÜNÜMÜ --}}
                <div class="card shadow-sm border-0 mb-4 {{ $isChemical ? 'bg-danger' : 'bg-primary' }} text-white">
                    <div class="card-body py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white-50 mb-1">Toplam Mevcut Stok</h6>
                                <h2 class="display-5 fw-bold mb-0">
                                    {{ number_format($material->total_stock, 2) }} <small class="fs-4">{{ $material->unit }}</small>
                                </h2>
                            </div>
                            <div class="opacity-50 display-3">
                                <i class="fas {{ $isChemical ? 'fa-vials' : 'fa-boxes-stacked' }}"></i>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- AKTİF ENVANTER VE SAYIM BUTONLARI --}}
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center border-bottom gap-2">
                        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-list me-2"></i>Aktif Envanter (Lot Bazlı)</h6>
                        <div class="d-flex gap-1 flex-wrap">
                            {{-- Stok Giriş Butonu (Mevcut) --}}
                            <a href="{{ route('admin.inventory.create', $material->id) }}" class="btn btn-sm btn-success fw-bold px-3 shadow-sm">
                                <i class="fas fa-plus me-1"></i> Stok Giriş
                            </a>
                            {{-- Stok Düş Butonu (Mevcut) --}}
                            <a href="{{ route('admin.inventory.decrement', $material->id) }}" class="btn btn-sm btn-danger fw-bold px-3 shadow-sm">
                                <i class="fas fa-minus me-1"></i> Çıkış
                            </a>
                            {{-- YENİ EKLENEN: SAYIM / DÜZELTME BUTONU --}}
                            <a href="#" class="btn btn-sm btn-warning text-dark fw-bold px-3 shadow-sm" title="Yakında: Stok Sayım Modülü">
                                <i class="fas fa-clipboard-check me-1"></i> Sayım / Düzeltme
                            </a>
                        </div>
                    </div>
                    
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <strong class="d-block p-2 bg-light text-muted small text-center border-bottom">Fiziksel Depo Kayıtları</strong>
                                <thead class="bg-light small text-uppercase">
                                    <tr>
                                        <th class="ps-3">Parti (Lot) No</th>
                                        <th>Miktar</th>
                                        <th>SKT (Miad)</th>
                                        <th>Saklama Alanı</th>
                                        <th>Durum</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($material->stocks as $stock)
                                    <tr>
                                        <td class="ps-3 fw-bold text-dark">{{ $stock->lot_number ?? 'BELİRTİLMEMİŞ' }}</td>
                                        <td class="fw-bold">{{ number_format($stock->quantity, 2) }} {{ $material->unit }}</td>
                                        <td>
                                            <span class="{{ $stock->expiration_date < now() ? 'text-danger fw-bold' : '' }}">
                                                {{ $stock->expiration_date ? \Carbon\Carbon::parse($stock->expiration_date)->format('d.m.Y') : '-' }}
                                            </span>
                                        </td>
                                        <td>{{ $stock->storage_location ?? '-' }}</td>
                                        <td>
                                            @if($stock->expiration_date && $stock->expiration_date < now())
                                                <span class="badge bg-danger">MİADI DOLMUŞ</span>
                                            @elseif($stock->expiration_date && $stock->expiration_date < now()->addMonths(3))
                                                <span class="badge bg-warning text-dark">AZ KALDI</span>
                                            @else
                                                <span class="badge bg-success text-white">UYGUN</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="fas fa-box-open fa-2x mb-2 opacity-50 d-block"></i>
                                            Bu malzeme için henüz fiziksel stok girişi yapılmamış.<br>
                                            <small>Yukarıdaki yeşil <b>"Stok Giriş"</b> butonunu kullanarak ilk lotu ekleyebilirsiniz.</small>
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                {{-- YENİ EKLENEN: KULLANIM VE HAREKET LOGLARI --}}
                <div class="card shadow-sm border-0 mt-4">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-list-ul me-2 text-warning"></i>Kullanım ve Hareket Geçmişi</h6>
                        <span class="badge bg-secondary">Son 50 İşlem</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-hover table-sm align-middle mb-0" style="font-size: 0.85rem;">
                                <thead class="table-light sticky-top" style="z-index: 1;">
                                    <tr>
                                        <th class="ps-3">Tarih</th>
                                        <th>İşlem Yapan</th>
                                        <th class="text-center">Yön</th>
                                        <th>Miktar</th>
                                        <th>Detay / Teklif No</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($material->movements()->take(50)->get() as $log)
                                    <tr>
                                        <td class="ps-3 text-muted fw-bold">
                                            {{ $log->created_at->format('d.m.Y') }}<br>
                                            <small>{{ $log->created_at->format('H:i') }}</small>
                                        </td>
                                        <td>{{ $log->user->name ?? 'Sistem' }}</td>
                                        <td class="text-center">
                                            @if($log->type == 'in')
                                                <i class="fas fa-arrow-down text-success fs-5" title="GİRİŞ"></i>
                                            @else
                                                <i class="fas fa-arrow-up text-danger fs-5" title="ÇIKIŞ"></i>
                                            @endif
                                        </td>
                                        <td class="fw-bold {{ $log->quantity < 0 ? 'text-danger' : 'text-success' }}">
                                            {{ $log->quantity > 0 ? '+' : '' }}{{ number_format($log->quantity, 3) }} {{ $material->unit }}
                                        </td>
                                        <td class="text-dark small">
                                            {{ $log->description }}
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="fas fa-history fa-2x mb-2 opacity-50 d-block"></i>
                                            Bu kimyasal/malzeme için henüz bir kullanım geçmişi bulunmuyor.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            @endif
            
        </div>
    </div>
</div>
@endsection