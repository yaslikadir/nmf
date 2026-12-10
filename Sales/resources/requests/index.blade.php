@extends('layouts.admin')

@push('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
<style>
    /* Ortak Stiller */
    .bg-success-soft { background-color: #e3f9ed; }
    .bg-warning-soft { background-color: #fff9e6; }
    .bg-danger-soft { background-color: #ffe6e6; }
    .bg-info-soft { background-color: #e3f2fd; }
    
    .badge-onaylandi { background-color: #28a745; color: white; }
    .badge-bekliyor { background-color: #ffc107; color: #000; }
    .badge-iptal { background-color: #dc3545; color: white; }
    
    .table-hover tbody tr:hover { background-color: #f8f9fa; cursor: pointer; }
    #requestsTable_wrapper .dataTables_filter { float: right; }
    #requestsTable_wrapper .dataTables_length { float: left; }
    
    .btn-export { font-size: 0.75rem; padding: 4px 12px; font-weight: bold; }
    .action-icon { cursor: pointer; margin: 0 5px; color: #6c757d; transition: color 0.2s; }
    .action-icon:hover { color: #007bff; }
    .dt-buttons { float: left; margin-right: 10px; }

    /* Dönüştür Butonu Efekti */
    .btn-convert {
        transition: all 0.3s;
        border: 1px solid #6610f2;
        color: #6610f2;
        background: white;
    }
    .btn-convert:hover {
        background: #6610f2;
        color: white;
        box-shadow: 0 4px 6px rgba(102, 16, 242, 0.3);
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    {{-- ÜST AKSİYON ÇUBUĞU --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="text-primary fw-bold mb-0 text-uppercase">
            <i class="fas fa-bullhorn me-2"></i>MÜŞTERİ TALEPLERİ
        </h5>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.requests.create') }}" class="btn btn-sm btn-success px-4 fw-bold shadow-sm">
                <i class="fas fa-plus me-1"></i> YENİ TALEP
            </a>
            <button type="button" class="btn btn-sm btn-primary px-4 fw-bold shadow-sm" onclick="location.reload();">
                <i class="fas fa-sync me-1"></i> YENİLE
            </button>
        </div>
    </div>

    {{-- FİLTRE VE EXPORT BÖLÜMÜ --}}
    <div class="card shadow-none border mb-3">
        <div class="card-header bg-light py-2 border-bottom">
            <div class="row align-items-center g-2">
                <div class="col-md-6">
                    <div class="d-flex gap-2 align-items-center">
                        <select class="form-select form-select-sm" id="listeTuru" style="width: auto;">
                            <option value="tum">Durum Filtresi</option>
                            <option value="bekleyen">Bekleyen</option>
                            <option value="onaylanan">Onaylanan / Dönüşen</option>
                            <option value="iptal">İptal Edilen</option>
                        </select>
                        <select class="form-select form-select-sm" id="tumListe" style="width: auto;">
                            <option value="tum">Tarih Filtresi</option>
                            <option value="buay">Bu Ay</option>
                            <option value="bugun">Bugün</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-sm btn-success btn-export" id="btnExportXLS">
                            <i class="fas fa-file-excel me-1"></i> XLS
                        </button>
                        <button type="button" class="btn btn-sm btn-danger btn-export" id="btnExportPDF">
                            <i class="fas fa-file-pdf me-1"></i> PDF
                        </button>
                        <button type="button" class="btn btn-sm btn-warning btn-export" id="btnColumnToggle">
                            <i class="fas fa-columns me-1"></i> SÜTUNLAR
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-2">
            {{-- TABLO --}}
            <div class="table-responsive">
                <table class="table table-sm table-hover table-bordered mb-0 align-middle" id="requestsTable" style="font-size: 0.85rem;">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th width="30">
                                <input type="checkbox" id="checkAll" class="form-check-input">
                            </th>
                            <th width="40">#</th>
                            <th>Talep No</th>
                            <th>Müşteri Adı</th>
                            <th>Kontak</th>
                            <th>Talep Tarihi</th>
                            <th>Tip</th>
                            <th>Kaynak</th>
                            <th>Durum</th>
                            <th>Oluşturan</th>
                            <th width="160" class="text-center">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $index => $req)
                        <tr data-id="{{ $req->id }}">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input req-checkbox" value="{{ $req->id }}">
                            </td>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="fw-bold text-primary">
                                <i class="fas fa-file-alt me-1 text-muted small"></i>
                                {{ $req->request_no }}
                            </td>
                            <td>{{ $req->customer->name ?? '-' }}</td>
                            <td>{{ $req->contact->full_name ?? '-' }}</td>
                            <td>{{ \Carbon\Carbon::parse($req->request_date)->format('d.m.Y H:i') }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $req->request_type }}</span></td>
                            <td><i class="fas fa-info-circle text-muted me-1"></i>{{ $req->request_source }}</td>
                            <td class="text-center">
                                @if($req->request_status == 'Beklemede')
                                    <span class="badge bg-warning text-dark">Beklemede</span>
                                @elseif($req->request_status == 'Onaylandı' || $req->converted_offer_id)
                                    <span class="badge bg-success">Teklife Dönüştü</span>
                                @elseif(str_contains($req->request_status, 'İptal'))
                                    <span class="badge bg-danger">İptal</span>
                                @else
                                    <span class="badge bg-secondary">{{ $req->request_status }}</span>
                                @endif
                            </td>
                            <td>{{ $req->creator->name ?? 'Sistem' }}</td>
                            <td class="text-center">
                                {{-- TEKLİFE DÖNÜŞTÜR BUTONU --}}
                                @if(!$req->converted_offer_id && !str_contains($req->request_status, 'İptal'))
                                    <a href="{{ route('admin.requests.convert', $req->id) }}" 
                                       class="btn btn-xs btn-convert fw-bold shadow-sm"
                                       onclick="return confirm('Bu talebi onaylayıp TEKLİF oluşturmak istiyor musunuz?');"
                                       title="Teklife Dönüştür">
                                        <i class="fas fa-magic me-1"></i> TEKLİFE DÖNÜŞTÜR
                                    </a>
                                @elseif($req->converted_offer_id)
                                    <a href="{{ route('admin.offers.edit', $req->converted_offer_id) }}" class="btn btn-xs btn-success text-white shadow-sm" title="Teklife Git">
                                        <i class="fas fa-check me-1"></i> TEKLİF NO: {{ $req->offer->offer_no ?? 'GİT' }}
                                    </a>
                                @else
                                    <span class="text-muted small"><i class="fas fa-ban"></i> İşlem Yok</span>
                                @endif

                                {{-- Diğer ikonlar (gizli ama erişilebilir) --}}
                                <a href="{{ route('admin.requests.edit', $req->id) }}" class="d-none">Edit</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="fas fa-clipboard-list fa-3x mb-3 d-block opacity-50"></i>
                                Henüz kayıtlı müşteri talebi bulunmuyor.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- İSTATİSTİK KARTLARI --}}
    <div class="row g-3 mt-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-info-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Toplam Talep</h6>
                            <h3 class="fw-bold mb-0 text-primary">{{ $requests->count() }}</h3>
                        </div>
                        <div class="fs-1 text-primary opacity-50"><i class="fas fa-bullhorn"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Bekleyen Talepler</h6>
                            <h3 class="fw-bold mb-0 text-warning">{{ $requests->where('request_status', 'Beklemede')->count() }}</h3>
                        </div>
                        <div class="fs-1 text-warning opacity-50"><i class="fas fa-clock"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Teklife Dönüşen</h6>
                            <h3 class="fw-bold mb-0 text-success">{{ $requests->whereNotNull('converted_offer_id')->count() }}</h3>
                        </div>
                        <div class="fs-1 text-success opacity-50"><i class="fas fa-check-double"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">İptal Edilen</h6>
                            <h3 class="fw-bold mb-0 text-danger">{{ $requests->filter(fn($r) => str_contains($r->request_status, 'İptal'))->count() }}</h3>
                        </div>
                        <div class="fs-1 text-danger opacity-50"><i class="fas fa-times-circle"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- SÜTUN AYARLARI MODAL --}}
<div class="modal fade" id="columnModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title">Sütun Görünürlüğü</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-6"><input type="checkbox" class="column-toggle" data-column="2" checked> Talep No</div>
                    <div class="col-6"><input type="checkbox" class="column-toggle" data-column="3" checked> Müşteri</div>
                    <div class="col-6"><input type="checkbox" class="column-toggle" data-column="6" checked> Tip</div>
                    <div class="col-6"><input type="checkbox" class="column-toggle" data-column="7" checked> Kaynak</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
$(document).ready(function() {
    toastr.options = { "closeButton": true, "progressBar": true, "positionClass": "toast-bottom-right" };
    $.fn.dataTable.ext.errMode = 'none';

    const table = $('#requestsTable').DataTable({
        language: { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/tr.json" },
        pageLength: 25,
        order: [[2, 'desc']], // Talep No'ya göre sırala
        dom: 'Bfrtip',
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel me-1"></i> Excel', className: 'btn btn-success btn-sm' },
            { extend: 'pdfHtml5', text: '<i class="fas fa-file-pdf me-1"></i> PDF', className: 'btn btn-danger btn-sm' }
        ],
        columnDefs: [ { orderable: false, targets: [0, 10] } ] // Checkbox ve İşlemler sıralanmaz
    });

    // Satır Tıklama -> Edit Sayfasına Git
    // (Butonlara ve checkbox'a tıklayınca gitmesin diye filtreliyoruz)
    $('#requestsTable tbody').on('click', 'tr', function(e) {
        if (!$(e.target).closest('a, button, input').length) {
            const id = $(this).data('id');
            if (id) window.location.href = `/admin/requests/${id}/edit`;
        }
    });

    // Filtreleme
    $('#listeTuru').on('change', function() {
        const val = $(this).val();
        if(val === 'tum') table.column(8).search('').draw();
        else if(val === 'bekleyen') table.column(8).search('Beklemede').draw();
        else if(val === 'onaylanan') table.column(8).search('Teklife Dönüştü|Onaylandı', true, false).draw();
        else if(val === 'iptal') table.column(8).search('İptal').draw();
    });

    // Sütun Aç/Kapa
    $('#btnColumnToggle').click(function(){ $('#columnModal').modal('show'); });
    $('.column-toggle').change(function(){
        table.column($(this).data('column')).visible(!table.column($(this).data('column')).visible());
    });

    // Export Tuşları
    $('#btnExportXLS').click(function(){ table.button('.buttons-excel').trigger(); });
    $('#btnExportPDF').click(function(){ table.button('.buttons-pdf').trigger(); });
});
</script>
@endpush