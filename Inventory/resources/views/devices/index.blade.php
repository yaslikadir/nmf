@extends('layouts.admin')

@push('styles')
{{-- DataTables ve Buton Stilleri --}}
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
<style>
    /* Kartlara hover efekti vererek tıklanabilir hissi uyandıralım */
    .transform-hover {
        transition: transform 0.2s, box-shadow 0.2s;
        cursor: pointer;
    }
    .transform-hover:hover {
        transform: translateY(-5px);
        box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important;
    }
    /* Kart içindeki linklerin rengini bozmamak için */
    a.text-decoration-none:hover { text-decoration: none; }
    
    /* DataTables Özelleştirmeleri */
    .dataTables_filter, .dataTables_info, .dataTables_paginate { display: none; } /* Laravel pagination kullanıyoruz */
    .dt-buttons .btn { margin-right: 5px; }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    
    {{-- BAŞLIK VE YENİ EKLE BUTONU --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-microscope me-2"></i>Cihaz ve Ekipman Yönetimi</h1>
        <a href="{{ route('admin.devices.create') }}" class="btn btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50 me-1"></i> Yeni Cihaz Ekle
        </a>
    </div>

    {{-- DASHBOARD KARTLARI (TIKLANABİLİR & FİLTRELİ) --}}
    <div class="row mb-4">
        
        {{-- 1. Toplam Cihaz --}}
        <div class="col-xl col-md-6 mb-4">
            <a href="{{ route('admin.devices.index') }}" class="text-decoration-none">
                <div class="card border-left-primary shadow h-100 py-2 transform-hover">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Toplam Cihaz</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total'] }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-server fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 2. Bakımı Yaklaşanlar --}}
        <div class="col-xl col-md-6 mb-4">
            <a href="{{ route('admin.devices.index', ['filter' => 'maintenance_due']) }}" class="text-decoration-none">
                <div class="card border-left-warning shadow h-100 py-2 transform-hover {{ $stats['maintenance_due'] > 0 ? 'bg-warning-soft' : '' }}">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Bakım (7 Gün)</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['maintenance_due'] }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-tools fa-2x {{ $stats['maintenance_due'] > 0 ? 'text-warning' : 'text-gray-300' }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 3. Kalibrasyon Bitiş --}}
        <div class="col-xl col-md-6 mb-4">
            <a href="{{ route('admin.devices.index', ['filter' => 'calibration_due']) }}" class="text-decoration-none">
                <div class="card border-left-danger shadow h-100 py-2 transform-hover {{ $stats['calibration_due'] > 0 ? 'bg-danger-soft' : '' }}">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Kalibrasyon (15 Gün)</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['calibration_due'] }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-balance-scale fa-2x {{ $stats['calibration_due'] > 0 ? 'text-danger' : 'text-gray-300' }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 4. Doğrulama Bitiş --}}
        <div class="col-xl col-md-6 mb-4">
            <a href="{{ route('admin.devices.index', ['filter' => 'verification_due']) }}" class="text-decoration-none">
                <div class="card border-left-info shadow h-100 py-2 transform-hover {{ $stats['verification_due'] > 0 ? 'bg-info-soft' : '' }}">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Doğrulama (7 Gün)</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['verification_due'] }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-check-double fa-2x {{ $stats['verification_due'] > 0 ? 'text-info' : 'text-gray-300' }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        {{-- 5. Arızalı Cihazlar --}}
        <div class="col-xl col-md-6 mb-4">
            <a href="{{ route('admin.devices.index', ['filter' => 'malfunction']) }}" class="text-decoration-none">
                <div class="card border-left-dark shadow h-100 py-2 transform-hover">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-dark text-uppercase mb-1">Arızalı / Serviste</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['malfunction'] }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- AKTİF FİLTRE UYARISI --}}
    @if(request('filter'))
    <div class="alert alert-info d-flex justify-content-between align-items-center mb-4 shadow-sm">
        <span>
            <i class="fas fa-filter me-2"></i>
            Şu an filtrelenmiş liste görüntüleniyor: 
            <strong>
                @if(request('filter') == 'maintenance_due') Bakımı Yaklaşanlar
                @elseif(request('filter') == 'calibration_due') Kalibrasyonu Bitenler
                @elseif(request('filter') == 'verification_due') Doğrulaması Yaklaşanlar
                @elseif(request('filter') == 'malfunction') Arızalı Cihazlar
                @endif
            </strong>
        </span>
        <a href="{{ route('admin.devices.index') }}" class="btn btn-sm btn-light border fw-bold text-danger">Filtreyi Temizle</a>
    </div>
    @endif

    {{-- FİLTRELEME VE ARAMA --}}
    <div class="card shadow mb-4">
        <div class="card-header py-3 bg-light">
            <form action="{{ route('admin.devices.index') }}" method="GET" class="row g-3 align-items-center">
                {{-- Kart filtresini korumak için hidden input --}}
                @if(request('filter'))
                    <input type="hidden" name="filter" value="{{ request('filter') }}">
                @endif

                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Cihaz Adı, Envanter No, Seri No..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Tüm Durumlar</option>
                        <option value="Aktif" {{ request('status') == 'Aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="Bakımda" {{ request('status') == 'Bakımda' ? 'selected' : '' }}>Bakımda</option>
                        <option value="Arızalı" {{ request('status') == 'Arızalı' ? 'selected' : '' }}>Arızalı</option>
                        <option value="Kalibrasyonda" {{ request('status') == 'Kalibrasyonda' ? 'selected' : '' }}>Kalibrasyonda</option>
                        <option value="Pasif" {{ request('status') == 'Pasif' ? 'selected' : '' }}>Pasif</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100"><i class="fas fa-filter me-1"></i> Filtrele</button>
                </div>
                
                {{-- EXPORT BUTONLARI BURAYA GELECEK (JS İLE) --}}
                <div class="col-md-auto ms-auto" id="exportArea"></div>

                @if(request()->anyFilled(['search', 'status', 'filter']))
                <div class="col-md-1">
                    <a href="{{ route('admin.devices.index') }}" class="btn btn-outline-secondary w-100" title="Temizle"><i class="fas fa-times"></i></a>
                </div>
                @endif
            </form>
        </div>

        {{-- CİHAZ TABLOSU --}}
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="devicesTable" class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th width="50">#</th>
                            <th>Cihaz Bilgisi</th>
                            <th>Envanter / Seri No</th>
                            <th>Lokasyon / Sorumlu</th>
                            <th>Durum</th>
                            <th>Gelecek Bakım</th>
                            <th>Kalibrasyon Bitiş</th>
                            <th class="text-end">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($devices as $device)
                        <tr>
                            <td>
                                @if($device->image)
                                    <img src="{{ Storage::url($device->image) }}" class="rounded shadow-sm" width="40" height="40" style="object-fit: cover">
                                @else
                                    <div class="bg-secondary text-white rounded d-flex align-items-center justify-content-center shadow-sm" style="width: 40px; height: 40px">
                                        <i class="fas fa-microscope"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-primary">{{ $device->name }}</div>
                                <div class="small text-muted">{{ $device->brand }} - {{ $device->model }}</div>
                            </td>
                            <td>
                                <div class="small fw-bold">{{ $device->inventory_no }}</div>
                                <div class="small text-muted">{{ $device->serial_no ?? '-' }}</div>
                            </td>
                            <td>
                                {{-- GÜNCELLEME: İsim Çakışmasını (Shadowing) engellemek için getRelation() kullanıldı ve label çekildi --}}
                                <div class="small fw-bold text-dark mb-1">
                                    <i class="fas fa-map-marker-alt text-danger me-1"></i> 
                                    @php
                                        // Laravel eski boş 'location' sütunu ile 'location' ilişkisini karıştırmasın diye ilişkiyi direk çağırıyoruz:
                                        $relLoc = $device->relationLoaded('location') ? $device->getRelation('location') : $device->location()->first();
                                    @endphp
                                    {{ $relLoc ? $relLoc->label : '-' }}
                                </div>
                                <div class="small text-muted">
                                    <i class="fas fa-user-tag text-primary me-1"></i> 
                                    @if($device->responsibles && $device->responsibles->count() > 0)
                                        {{ $device->responsibles->pluck('name')->join(', ') }}
                                    @else
                                        <span class="fst-italic">Atanmamış</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @php
                                    $badgeClass = match($device->status) {
                                        'Aktif' => 'success',
                                        'Bakımda' => 'warning',
                                        'Arızalı' => 'danger',
                                        'Kalibrasyonda' => 'info',
                                        'Pasif' => 'secondary',
                                        default => 'light'
                                    };
                                @endphp
                                <span class="badge bg-{{ $badgeClass }} rounded-pill">{{ $device->status }}</span>
                            </td>
                            <td>
                                @if($device->next_maintenance_date)
                                    @php $mDiff = round(\Carbon\Carbon::now()->diffInDays($device->next_maintenance_date, false)); @endphp
                                    <span class="{{ $mDiff < 7 ? 'text-danger fw-bold' : '' }}">
                                        {{ $device->next_maintenance_date->format('d.m.Y') }}
                                        @if($mDiff < 0) <i class="fas fa-exclamation-circle text-danger ms-1" title="Gecikmiş!"></i> @endif
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($device->next_calibration_date)
                                    @php $cDiff = round(\Carbon\Carbon::now()->diffInDays($device->next_calibration_date, false)); @endphp
                                    <span class="{{ $cDiff < 15 ? 'text-danger fw-bold' : '' }}">
                                        {{ $device->next_calibration_date->format('d.m.Y') }}
                                        @if($cDiff < 0) <i class="fas fa-exclamation-triangle text-danger ms-1" title="Süresi Dolmuş!"></i> @endif
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.devices.show', $device->id) }}" class="btn btn-sm btn-info shadow-sm" title="Detay & Geçmiş"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('admin.devices.edit', $device->id) }}" class="btn btn-sm btn-primary shadow-sm" title="Düzenle"><i class="fas fa-edit"></i></a>
                                
                                <form action="{{ route('admin.devices.destroy', $device->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Bu cihazı silmek (arşive kaldırmak) istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger shadow-sm" title="Sil"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr class="no-data-row">
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-search fa-3x mb-3 opacity-50"></i><br>
                                Kayıtlı cihaz bulunamadı.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            {{-- SAYFALAMA --}}
            <div class="p-3 d-flex justify-content-end">
                {{ $devices->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- DataTables ve Export Kütüphaneleri --}}
<script src="https://code.jquery.com/jquery-3.7.0.js"></script> 
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

<script>
    $(document).ready(function() {
        if ($('#devicesTable tbody tr.no-data-row').length === 0) {
            var table = $('#devicesTable').DataTable({
                paging: false,      
                searching: false,   
                ordering: false,    
                info: false,        
                dom: 'Bfrtip',      
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-success btn-sm shadow-sm',
                        title: 'Cihaz_Listesi_' + new Date().toLocaleDateString(),
                        exportOptions: { columns: ':not(:last-child)' }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fas fa-file-pdf me-1"></i> PDF',
                        className: 'btn btn-danger btn-sm shadow-sm',
                        orientation: 'landscape',
                        pageSize: 'A4',
                        exportOptions: { columns: ':not(:last-child)' }
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print me-1"></i> Yazdır',
                        className: 'btn btn-secondary btn-sm shadow-sm',
                        exportOptions: { columns: ':not(:last-child)' }
                    }
                ],
                language: {
                    emptyTable: "Tabloda veri bulunamadı"
                }
            });

            table.buttons().container().appendTo('#exportArea');
        }
    });
</script>
@endpush