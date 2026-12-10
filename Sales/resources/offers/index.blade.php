@extends('layouts.admin')

@push('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
<style>
    /* Tablo ve Kart Stilleri */
    .bg-success-soft { background-color: #e3f9ed; }
    .bg-warning-soft { background-color: #fff9e6; }
    .bg-danger-soft { background-color: #ffe6e6; }
    .badge-onaylandi { background-color: #28a745; color: white; font-weight: bold; padding: 4px 12px; }
    .badge-bekliyor { background-color: #ffc107; color: #000; font-weight: bold; padding: 4px 12px; }
    .badge-iptal { background-color: #dc3545; color: white; font-weight: bold; padding: 4px 12px; }
    .table-hover tbody tr:hover { background-color: #f8f9fa; cursor: pointer; }
    #offersTable_wrapper .dataTables_filter { float: right; }
    #offersTable_wrapper .dataTables_length { float: left; }
    .btn-export { font-size: 0.75rem; padding: 4px 12px; font-weight: bold; }
    .action-icon { cursor: pointer; margin: 0 5px; color: #6c757d; transition: color 0.2s; }
    .action-icon:hover { color: #007bff; }
    .dt-buttons { float: left; margin-right: 10px; }
    .group-info { 
        background-color: #e3f9ed; 
        padding: 8px 15px; 
        border-radius: 4px; 
        margin-bottom: 10px;
        font-size: 0.85rem;
        color: #155724;
        border-left: 4px solid #28a745;
    }

    /* Şablon Seçim Modalı Stilleri */
    .template-item {
        padding: 15px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        background: white;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
    }
    .template-item:hover {
        border-color: #0d6efd;
        background: #f0f7ff;
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(13, 110, 253, 0.15);
    }
    .template-item i {
        font-size: 2rem;
        margin-bottom: 10px;
        color: #6c757d;
    }
    .template-item:hover i {
        color: #0d6efd;
    }
    .template-name {
        font-weight: 600;
        color: #343a40;
        font-size: 0.9rem;
    }
    .template-type {
        font-size: 0.75rem;
        color: #adb5bd;
        margin-top: 4px;
        text-transform: uppercase;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    {{-- ÜST AKSİYON ÇUBUĞU --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="text-primary fw-bold mb-0 text-uppercase">
            <i class="fas fa-file-invoice-dollar me-2"></i>TEKLİF LİSTESİ
        </h5>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.offers.create') }}" class="btn btn-sm btn-success px-4 fw-bold shadow-sm">
                <i class="fas fa-plus me-1"></i> YENİ TEKLİF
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
                        <div class="d-flex gap-1">
                            <select class="form-select form-select-sm" id="listeTuru" style="width: auto;">
                                <option value="tum">Tüm Teklifler</option>
                                <option value="aktif" selected>Aktif / Bekleyen</option>
                                <option value="onaylanan">Onaylanan</option>
                                <option value="iptal">İptal Edilenler</option>
                            </select>
                            <select class="form-select form-select-sm" id="tumListe" style="width: auto;">
                                <option value="tum">Tüm Liste</option>
                                <option value="buay">Bu Ay</option>
                                <option value="bugun">Bugün</option>
                                <option value="gecenay">Geçen Ay</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-export">
                            <i class="fas fa-filter me-1"></i> KATEGORİ
                        </button>
                        <button type="button" class="btn btn-sm btn-success btn-export" id="btnExportXLS">
                            <i class="fas fa-file-excel me-1"></i> XLS
                        </button>
                        <button type="button" class="btn btn-sm btn-danger btn-export" id="btnExportPDF">
                            <i class="fas fa-file-pdf me-1"></i> PDF
                        </button>
                        <button type="button" class="btn btn-sm btn-warning btn-export" id="btnColumnToggle">
                            <i class="fas fa-columns me-1"></i> SÜTUN AYARI
                        </button>
                        <button type="button" class="btn btn-sm btn-info btn-export text-white" id="btnSaveView">
                            <i class="fas fa-save me-1"></i> KAYDET
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-2">
            {{-- TABLO --}}
            <div class="table-responsive">
                <table class="table table-sm table-hover table-bordered mb-0 align-middle" id="offersTable" style="font-size: 0.85rem;">
                    <thead class="bg-success-soft text-dark">
                        <tr>
                            <th width="30">
                                <input type="checkbox" id="checkAllOffers" class="form-check-input">
                            </th>
                            <th width="40">#</th>
                            <th>Teklif No</th>
                            <th>Talep No</th>
                            <th>Müşteri Adı</th>
                            <th>Kontak Adı</th>
                            <th>Teklif Tarihi</th>
                            <th>Geçerlilik Tarihi</th>
                            <th>Açıklama</th>
                            <th>Toplam Tutar</th>
                            <th width="50">PB</th>
                            <th>Teklif Durumu</th>
                            <th>Gerç. İhtim. (%)</th>
                            <th>Oluş. Kullanıcı</th>
                            <th width="120" class="text-center">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($offers as $index => $offer)
                        <tr data-id="{{ $offer->id }}">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input offer-checkbox" value="{{ $offer->id }}">
                            </td>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="fw-bold text-primary">{{ $offer->offer_no }}</td>
                            <td>{{ $offer->request_no ?? '-' }}</td>
                            <td>{{ $offer->customer->name ?? '-' }}</td>
                            <td>{{ $offer->contact->name ?? '-' }}</td>
                            <td>{{ \Carbon\Carbon::parse($offer->offer_date)->format('d.m.Y') }}</td>
                            <td>{{ $offer->valid_until ? \Carbon\Carbon::parse($offer->valid_until)->format('d.m.Y') : '-' }}</td>
                            <td title="{{ $offer->description }}">{{ \Illuminate\Support\Str::limit($offer->description, 30) ?: '-' }}</td>
                            <td class="text-end fw-bold">{{ number_format($offer->grand_total, 2, ',', '.') }}</td>
                            <td class="text-center fw-bold">{{ $offer->currency ?? 'TL' }}</td>
                            <td class="text-center">
                                @if($offer->status == 'Açık')
                                    <span class="badge bg-primary">Açık</span>
                                @elseif($offer->status == 'Onaylandı')
                                    <span class="badge bg-success">Onaylandı</span>
                                @else
                                    <span class="badge bg-danger">İptal</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info">{{ $offer->probability ?? 0 }}%</span>
                            </td>
                            <td>{{ $offer->creator->name ?? 'Sistem' }}</td>
                            <td class="text-center">
    {{-- ODT YAZDIRMA BUTONU --}}
    <a href="javascript:void(0);" class="action-icon text-primary" title="Word (ODT) İndir" onclick="openPrintTemplateModal({{ $offer->id }}, 'odt'); return false;">
        <i class="fas fa-file-word"></i>
    </a>

    {{-- [YENİ] PDF YAZDIRMA BUTONU --}}
    <a href="javascript:void(0);" class="action-icon text-danger" title="PDF Olarak İndir" onclick="openPrintTemplateModal({{ $offer->id }}, 'pdf'); return false;">
        <i class="fas fa-file-pdf"></i>
    </a>

    <a href="#" class="action-icon text-secondary" onclick="deleteOffer({{ $offer->id }}); return false;" title="Sil">
        <i class="fas fa-trash"></i>
    </a>
</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="14" class="text-center py-4 text-muted">
                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                Henüz teklif kaydı bulunmuyor. Yeni teklif oluşturmak için yukarıdaki butonu kullanın.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-light fw-bold">
    <tr>
        <td colspan="9" class="text-end pe-3">TOPLAM:</td>
        <!-- id="filteredTotal" eklendi, içindeki PHP kodu kaldırıldı (JS dolduracak) -->
        <td class="text-end pe-3 text-primary" id="filteredTotal">0,00</td>
        <td colspan="5"></td>
    </tr>
</tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- İSTATİSTİK KARTLARI --}}
    <div class="row g-3 mt-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Toplam Teklif</h6>
                            <h3 class="fw-bold mb-0 text-success">{{ $offers->count() }}</h3>
                        </div>
                        <div class="fs-1 text-success opacity-50">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Bekleyen</h6>
                            <h3 class="fw-bold mb-0 text-warning">{{ $offers->where('status', 'Açık')->count() }}</h3>
                        </div>
                        <div class="fs-1 text-warning opacity-50">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm" style="background-color: #e3f2fd;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Onaylanan Teklif Fiyatı</h6>
                            <h3 class="fw-bold mb-0 text-primary">{{ number_format($offers->where('status', 'Onaylandı')->sum('grand_total'), 0, ',', '.') }} TL</h3>
                        </div>
                        <div class="fs-1 text-primary opacity-50">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger-soft">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small">Toplam Tutar</h6>
                            <h3 class="fw-bold mb-0 text-danger">{{ number_format($offers->sum('grand_total'), 0, ',', '.') }} TL</h3>
                        </div>
                        <div class="fs-1 text-danger opacity-50">
                            <i class="fas fa-lira-sign"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- SİLME ONAY MODAL --}}
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fas fa-exclamation-triangle me-2"></i>Silme Onayı
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center py-4">
                <p class="mb-0">Bu teklifi silmek istediğinize emin misiniz?</p>
                <small class="text-muted">Bu işlem geri alınamaz.</small>
            </div>
            <div class="modal-footer justify-content-center border-0">
                <button type="button" class="btn btn-sm btn-secondary px-4" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-sm btn-danger px-4" id="confirmDelete">
                    <i class="fas fa-trash me-1"></i> Sil
                </button>
            </div>
        </div>
    </div>
</div>

{{-- SÜTUN AYARLARI MODAL --}}
<div class="modal fade" id="columnModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fas fa-columns me-2"></i>Sütun Görünürlük Ayarları
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
    <div class="col-md-6"><div class="form-check"><input class="form-check-input column-toggle" type="checkbox" data-column="2" checked id="col2"><label class="form-check-label" for="col2">Teklif No</label></div></div>
    <div class="col-md-6"><div class="form-check"><input class="form-check-input column-toggle" type="checkbox" data-column="4" checked id="col4"><label class="form-check-label" for="col4">Müşteri Adı</label></div></div>
    <div class="col-md-6"><div class="form-check"><input class="form-check-input column-toggle" type="checkbox" data-column="5" checked id="col5"><label class="form-check-label" for="col5">Kontak Adı</label></div></div>
    <div class="col-md-6"><div class="form-check"><input class="form-check-input column-toggle" type="checkbox" data-column="6" checked id="col6"><label class="form-check-label" for="col6">Teklif Tarihi</label></div></div>
    <div class="col-md-6"><div class="form-check"><input class="form-check-input column-toggle" type="checkbox" data-column="7" checked id="col7"><label class="form-check-label" for="col7">Geçerlilik Tarihi</label></div></div>
    
    <div class="col-md-6"><div class="form-check"><input class="form-check-input column-toggle" type="checkbox" data-column="8" checked id="col8"><label class="form-check-label" for="col8">Açıklama</label></div></div>
    
    <div class="col-md-6"><div class="form-check"><input class="form-check-input column-toggle" type="checkbox" data-column="9" checked id="col9"><label class="form-check-label" for="col9">Toplam Tutar</label></div></div>
    <div class="col-md-6"><div class="form-check"><input class="form-check-input column-toggle" type="checkbox" data-column="12" checked id="col12"><label class="form-check-label" for="col12">Gerç. İhtimali</label></div></div>
</div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-sm btn-primary" id="applyColumnSettings">Uygula</button>
            </div>
        </div>
    </div>
</div>

{{-- ŞABLON SEÇİM MODAL (YENİ ODT SİSTEMİ) --}}
<div class="modal fade" id="printTemplateModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fas fa-file-word me-2"></i>Teklif Çıktısı Al (Şablon Seçimi)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted mb-4 text-center">Lütfen yazdırmak için bir şablon seçin:</p>
                <div class="row g-3" id="templateList">
                    @php
                        // Tüm şablonları çekiyoruz.
                        $templates = \Modules\Sales\Models\OfferTemplate::all();
                    @endphp

                    @if($templates->count() > 0)
                        @foreach($templates as $template)
                        <div class="col-md-4 col-sm-6">
                            <div class="template-item" onclick="selectPrintTemplate({{ $template->id }})">
                                @if($template->type == 'odt')
                                    <i class="fas fa-file-word text-primary"></i>
                                @else
                                    <i class="fas fa-file-pdf text-danger"></i>
                                @endif
                                <div class="template-name">{{ $template->name }}</div>
                                <div class="template-type">{{ $template->type == 'odt' ? 'Word / ODT Şablonu' : 'HTML Şablonu' }}</div>
                            </div>
                        </div>
                        @endforeach
                    @else
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3 opacity-25"></i>
                            <p class="text-muted">Henüz sisteme kayıtlı bir şablon bulunmuyor.</p>
                            @if(auth()->user()->role == 'admin')
                                <a href="{{ route('admin.offer-templates.create') }}" class="btn btn-sm btn-outline-primary mt-2">
                                    <i class="fas fa-plus me-1"></i> Yeni Şablon Yükle
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            <div class="modal-footer border-0 justify-content-center">
                <button type="button" class="btn btn-sm btn-secondary px-5 rounded-pill" data-bs-dismiss="modal">İptal</button>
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
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
let selectedOfferId = null;

$(document).ready(function() {
    toastr.options = {
        "closeButton": true,
        "progressBar": true,
        "positionClass": "toast-bottom-right",
        "timeOut": "3000"
    };
    
    $.fn.dataTable.ext.errMode = 'none';

    // TABLO AYARLARI
    const table = $('#offersTable').DataTable({
        language: {
            "emptyTable": "Tabloda veri yok",
            "info": "_TOTAL_ kayıttan _START_ - _END_ arası gösteriliyor",
            "infoEmpty": "Kayıt yok",
            "infoFiltered": "(_MAX_ kayıt içerisinden)",
            "lengthMenu": "_MENU_ kayıt göster", // Bu alanı Türkçe'ye çevirdik
            "loadingRecords": "Yükleniyor...",
            "processing": "İşleniyor...",
            "search": "Ara:",
            "zeroRecords": "Eşleşen kayıt bulunamadı",
            "paginate": { "first": "İlk", "last": "Son", "next": "Sonraki", "previous": "Önceki" }
        },
        pageLength: 25,
        lengthMenu: [
            [10, 25, 50, 100, -1],
            [10, 25, 50, 100, "Tümü"]
        ],
        order: [[2, 'desc']],
        // YENİ DOM AYARI (l harfi Length Menu'yü ekler)
        dom: "<'row mb-3 align-items-center'<'col-sm-12 col-md-4'l><'col-sm-12 col-md-4 d-flex justify-content-center'B><'col-sm-12 col-md-4'f>>" +
             "<'row'<'col-sm-12'tr>>" +
             "<'row mt-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel me-1"></i> Excel',
                className: 'btn btn-success btn-sm',
                exportOptions: { columns: ':visible:not(:first-child):not(:last-child)' }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="fas fa-file-pdf me-1"></i> PDF (Liste)',
                className: 'btn btn-danger btn-sm',
                orientation: 'landscape',
                exportOptions: { columns: ':visible:not(:first-child):not(:last-child)' }
            }
        ],
        columnDefs: [
        { orderable: false, targets: [0, 14] }
    ],
    // YENİ EKLENEN KISIM: Tablo her çizildiğinde/filtrelendiğinde toplamı hesaplar
    drawCallback: function () {
        let api = this.api();

        // 1.234,56 TL gibi string formatındaki parayı matematiksel işleme uygun hale getiren fonksiyon
        let parseCurrency = function(val) {
            if (!val) return 0;
            if (typeof val === 'number') return val;
            // Noktaları (binlik ayracı) sil, Virgülü (ondalık ayracı) noktaya çevir
            return parseFloat(val.toString().replace(/\./g, '').replace(',', '.')) || 0;
        };

        // 9 Numaralı Sütun (Toplam Tutar) verilerinden "sadece filtrelenenleri" al ve topla
        let total = api
            .column(9, { search: 'applied' }) 
            .data()
            .reduce(function (a, b) {
                return parseCurrency(a) + parseCurrency(b);
            }, 0);

        // Çıkan sonucu tekrar TR para birimi formatına (1.234,56) çevir
        let formattedTotal = new Intl.NumberFormat('tr-TR', { 
            minimumFractionDigits: 2, 
            maximumFractionDigits: 2 
        }).format(total);

        // Hesaplanıp formatlanan tutarı footer'daki ID'ye yazdır
        $('#filteredTotal').text(formattedTotal);
    }
    // EKLEME BİTİŞİ
    });

    // VARSAYILAN AÇILIŞ FİLTRESİ (SADECE AÇIK/BEKLEYEN TEKLİFLER)
    table.column(11).search('Açık').draw();

    // Checkbox Tümünü Seç
    $('#checkAllOffers').on('change', function() {
        $('.offer-checkbox').prop('checked', $(this).prop('checked'));
    });

    // Filtreleme İşlemleri
    $('#listeTuru').on('change', function() {
        const value = $(this).val();
        if (value === 'tum') table.column(11).search('').draw(); // 10 yerine 11
        else if (value === 'aktif') table.column(11).search('Açık').draw(); // 10 yerine 11
        else if (value === 'onaylanan') table.column(11).search('Onaylandı').draw(); // 10 yerine 11
        else if (value === 'iptal') table.column(11).search('İptal').draw(); // 10 yerine 11
    });

    $('#tumListe').on('change', function() {
        const value = $(this).val();
        const today = new Date();
        if (value === 'bugun') {
            const todayStr = today.toLocaleDateString('tr-TR');
            table.column(6).search(todayStr).draw();
        } else if (value === 'buay') {
            const month = (today.getMonth() + 1).toString().padStart(2, '0');
            const year = today.getFullYear();
            table.column(6).search(month + '.' + year).draw();
        } else {
            table.column(6).search('').draw();
        }
    });

    // Export Butonları (Kendi Butonlarımıza Entegre)
    $('#btnExportXLS').on('click', function() { table.button('.buttons-excel').trigger(); });
    $('#btnExportPDF').on('click', function() { table.button('.buttons-pdf').trigger(); });

    // Sütun Ayarları
    $('#btnColumnToggle').on('click', function() { $('#columnModal').modal('show'); });
    $('.column-toggle').on('change', function() {
        const column = table.column($(this).data('column'));
        column.visible(!column.visible());
    });
    $('#applyColumnSettings').on('click', function() {
        $('#columnModal').modal('hide');
        toastr.success('Görünüm güncellendi');
    });

    // Satır Tıklama (Detaya Git)
    $('#offersTable tbody').on('click', 'tr', function(e) {
        if (!$(e.target).closest('a, input, .action-icon, .template-item').length) {
            const offerId = $(this).data('id');
            if (offerId) window.location.href = `/admin/offers/${offerId}`;
        }
    });

    // Silme İşlemi
    let deleteOfferId = null;
    window.deleteOffer = function(id) {
        deleteOfferId = id;
        $('#deleteModal').modal('show');
    };
    
    $('#confirmDelete').on('click', function() {
        if (deleteOfferId) {
            $.ajax({
                url: `/admin/offers/${deleteOfferId}`,
                type: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    $('#deleteModal').modal('hide');
                    toastr.success('Teklif silindi');
                    setTimeout(() => location.reload(), 1000);
                },
                error: function() {
                    toastr.error('Silme işlemi başarısız');
                }
            });
        }
    });

    window.exportOfferToExcel = function(id) {
        window.location.href = `/admin/offers/${id}/export/excel`;
        toastr.success('Excel indiriliyor...');
    };
});

// --- YENİ ŞABLON SEÇİM FONKSİYONLARI ---

// --- YENİ ŞABLON SEÇİM FONKSİYONLARI ---

let selectedDownloadType = 'odt'; // Varsayılan indirme türü

// Modalı Aç
window.openPrintTemplateModal = function(offerId, type) {
    selectedOfferId = offerId;
    selectedDownloadType = type; // Hangi butona basıldıysa onu kaydet (odt veya pdf)
    
    // Modal başlığını dinamik yapalım
    if(type === 'pdf') {
        $('#printTemplateModal .modal-title').html('<i class="fas fa-file-pdf me-2"></i>Teklif Çıktısı Al (PDF)');
    } else {
        $('#printTemplateModal .modal-title').html('<i class="fas fa-file-word me-2"></i>Teklif Çıktısı Al (ODT)');
    }
    
    $('#printTemplateModal').modal('show');
};

// Şablon Seç ve İndir
window.selectPrintTemplate = function(templateId) {
    if (!selectedOfferId) {
        toastr.error('Teklif seçilmedi');
        return;
    }
    
    let downloadUrl = '';
    
    // Basılan butona göre doğru rotayı çalıştır
    if (selectedDownloadType === 'pdf') {
        downloadUrl = `/admin/offers/${selectedOfferId}/print/${templateId}`;
        toastr.info('PDF dosyası LibreOffice ile hazırlanıyor, lütfen 3-5 saniye bekleyin...');
    } else {
        downloadUrl = `/admin/offers/${selectedOfferId}/download-odt/${templateId}`;
        toastr.success('Teklif dosyası hazırlanıyor, indirme başlayacak...');
    }
    
    window.location.href = downloadUrl;
    
    $('#printTemplateModal').modal('hide');
};
</script>
@endpush