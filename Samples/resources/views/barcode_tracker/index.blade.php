@extends('layouts.admin')

@push('css')
<style>
    /* Google Tarzı Arama Çubuğu */
    .search-container {
        margin-top: {{ isset($sample) ? '20px' : '15vh' }};
        transition: all 0.5s ease-in-out;
    }
    .search-box {
        border-radius: 50px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        border: 2px solid #0d6efd;
        padding: 10px 25px;
        font-size: 1.2rem;
    }
    .search-box:focus {
        box-shadow: 0 4px 20px rgba(13, 110, 253, 0.3);
        border-color: #0b5ed7;
    }

    /* Sol Taraf Barkod Listesi Özel Kaydırma Çubuğu */
    .barcode-list-container {
        max-height: 700px;
        overflow-y: auto;
    }
    .barcode-list-container::-webkit-scrollbar { width: 6px; }
    .barcode-list-container::-webkit-scrollbar-track { background: #f1f1f1; }
    .barcode-list-container::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 4px; }
    .barcode-list-container::-webkit-scrollbar-thumb:hover { background: #a8a8a8; }

    /* Dikey Zaman Çizelgesi (Timeline) */
    .timeline {
        position: relative;
        padding-left: 3rem;
        margin-top: 1rem;
    }
    .timeline::before {
        content: '';
        position: absolute;
        left: 14px;
        top: 0;
        bottom: 0;
        width: 3px;
        background: #e9ecef;
        border-radius: 3px;
    }
    .timeline-item {
        position: relative;
        margin-bottom: 1.5rem;
    }
    .timeline-icon {
        position: absolute;
        left: -3rem;
        top: 0;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        z-index: 1;
        box-shadow: 0 0 0 4px #f8f9fa;
    }
    .timeline-content {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
        padding: 1rem;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    .timeline-date {
        font-size: 0.85rem;
        font-weight: bold;
        color: #6c757d;
    }
</style>
@endpush

@section('content')
<div class="container py-4">
    
    {{-- ARAMA ALANI --}}
    <div class="row justify-content-center search-container">
        <div class="col-md-8 text-center">
            @if(!isset($sample))
                <i class="fas fa-search-location fa-4x text-primary mb-3"></i>
                <h2 class="fw-bold mb-4 text-dark">Barkod Kontrol Masası</h2>
                <p class="text-muted mb-4">Numunenin tüm geçmişini, geçirdiği evreleri ve anlık durumunu görmek için barkod numarasını giriniz.</p>
            @endif

            <form action="{{ route('admin.barcode-tracker.search') }}" method="GET">
                <div class="input-group input-group-lg">
                    <input type="text" name="barcode" class="form-control search-box" placeholder="Örn: 0516-7" value="{{ request('barcode') }}" required autocomplete="off" autofocus>
                    <button class="btn btn-primary rounded-end-pill px-4" type="submit" style="border-radius: 0 50px 50px 0;">
                        <i class="fas fa-search"></i> Sorgula
                    </button>
                </div>
            </form>
            
            @if(session('error'))
                <div class="alert alert-danger mt-3 rounded-pill"><i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}</div>
            @endif
        </div>
    </div>

    {{-- SONUÇ ALANI --}}
    @if(isset($sample))
        <div class="row mt-5">
            
            {{-- SOL KOLON (4/12): TEKLİFTEKİ DİĞER BARKODLAR --}}
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm border-0 border-top border-info border-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="m-0 fw-bold text-info"><i class="fas fa-list me-2"></i>Teklifin Tüm Barkodları</h6>
                        <small class="text-muted">Teklif No: <span class="fw-bold">{{ $sample->offer->offer_no ?? 'Belirtilmedi' }}</span></small>
                    </div>
                    <div class="list-group list-group-flush barcode-list-container">
                        @foreach($relatedSamples as $rs)
                            <a href="{{ route('admin.barcode-tracker.search', ['barcode' => $rs->barcode]) }}" 
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $rs->id == $sample->id ? 'active bg-primary border-primary shadow-sm' : '' }}">
                                
                                <div style="width: 70%;">
                                    <div class="fw-bold font-monospace {{ $rs->id == $sample->id ? 'text-white' : 'text-dark' }}" style="font-size: 0.95rem;">
                                        {{ $rs->barcode }}
                                    </div>
                                    <small class="d-block text-truncate {{ $rs->id == $sample->id ? 'text-white-50' : 'text-muted' }}" title="{{ $rs->analysis_summary }}">
                                        {{ $rs->analysis_summary }}
                                    </small>
                                </div>
                                
                                <span class="badge {{ $rs->id == $sample->id ? 'bg-light text-primary' : 'bg-secondary' }} rounded-pill text-wrap" style="font-size: 0.7rem; max-width: 30%;">
                                    {{ $rs->status }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- SAĞ KOLON (8/12): SEÇİLİ BARKOD DETAYI VE TARİHÇESİ --}}
            <div class="col-lg-8">
                
                {{-- Barkod Özet Kartı --}}
                <div class="card shadow-sm border-0 border-top border-primary border-3 mb-4">
                    <div class="card-body d-flex justify-content-between align-items-center p-4">
                        <div>
                            <h4 class="fw-bold text-primary mb-1"><i class="fas fa-barcode me-2"></i>{{ $sample->barcode }}</h4>
                            <div class="text-muted fw-bold">{{ $sample->offer->customer->name ?? 'Müşteri Bilgisi Yok' }}</div>
                            <div class="badge bg-secondary mt-2">{{ $sample->analysis_summary }}</div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-{{ $sample->status == 'Tamamlandı' ? 'dark' : ($sample->status == 'Kabul Edildi' ? 'success' : 'warning') }} fs-6 px-3 py-2">
                                Mevcut Durum: {{ $sample->status }}
                            </span>
                        </div>
                    </div>
                </div>

                <h5 class="fw-bold text-secondary mb-3"><i class="fas fa-history me-2"></i>Zaman Çizelgesi (Yaşam Döngüsü)</h5>
                
                {{-- DİKEY TIMELINE --}}
                <div class="timeline">
                    @forelse($timeline as $event)
                        <div class="timeline-item">
                            <div class="timeline-icon bg-{{ $event['color'] }}">
                                <i class="{{ $event['icon'] }}"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold mb-0 text-{{ $event['color'] }}">{{ $event['title'] }}</h6>
                                    <span class="timeline-date"><i class="fas fa-calendar-alt me-1"></i>{{ \Carbon\Carbon::parse($event['date'])->format('d.m.Y H:i') }}</span>
                                </div>
                                <p class="text-muted mb-1 small">{{ $event['description'] }}</p>
                                <div class="text-end">
                                    <span class="badge bg-light text-dark border"><i class="fas fa-user me-1"></i>{{ $event['user'] }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="alert alert-warning">Bu barkoda ait herhangi bir tarihçe bulunamadı.</div>
                    @endforelse
                </div>

            </div>
        </div>
    @endif
</div>
@endsection