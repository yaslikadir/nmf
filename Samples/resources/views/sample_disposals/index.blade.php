@extends('layouts.admin')
@section('title', 'Numune İmha ve Arşivleme')

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center gap-2">
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-trash-alt me-2 text-danger"></i>Numune İmha ve Arşivleme
            </h1>
            <a href="#" class="text-danger" data-bs-toggle="modal" data-bs-target="#infoModal" title="Modül Hakkında Bilgi">
                <i class="fas fa-info-circle fa-lg"></i>
            </a>
        </div>
    </div>

    {{-- TALEP OLUŞTURMA --}}
    <div class="card shadow mb-4 border-left-danger">
        <div class="card-body">
            <form action="{{ route('admin.sample-disposals.store') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label small fw-bold">İmha Edilecek Numune Barkodu</label>
                    <div class="input-group">
                        <span class="input-group-text bg-danger text-white"><i class="fas fa-barcode"></i></span>
                        <input type="text" name="barcode" class="form-control" placeholder="Okutunuz..." required>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">İmha Nedeni</label>
                    <select name="disposal_reason" class="form-select" required>
                        <option value="Saklama Süresi Doldu">Saklama Süresi Doldu</option>
                        <option value="Analiz Tamamlandı (Atık)">Analiz Tamamlandı (Atık)</option>
                        <option value="Müşteri Talebi">Müşteri Talebi</option>
                        <option value="Numune Bozulması">Numune Bozulması / Hasar</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Açıklama (Opsiyonel)</label>
                    <input type="text" name="notes" class="form-control" placeholder="Notlar...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-danger w-100 fw-bold">
                        <i class="fas fa-plus me-1"></i> TALEP AÇ
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- LİSTELER --}}
    <div class="card shadow mb-4">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" id="dispTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active fw-bold text-dark" id="pending-tab" data-bs-toggle="tab" href="#pending" role="tab">
                        <i class="fas fa-clock text-warning me-1"></i> Onay Bekleyenler ({{ $pending->count() }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold text-dark" id="approved-tab" data-bs-toggle="tab" href="#approved" role="tab">
                        <i class="fas fa-cog fa-spin text-primary me-1"></i> İmha Edilecekler ({{ $approved->count() }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold text-dark" id="completed-tab" data-bs-toggle="tab" href="#completed" role="tab">
                        <i class="fas fa-check-circle text-success me-1"></i> İmha Geçmişi
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                
                {{-- 1. ONAY BEKLEYENLER --}}
                <div class="tab-pane fade show active" id="pending" role="tabpanel">
                    <table class="table table-bordered table-hover align-middle dt-table" id="dispPendingTable" width="100%">
                        <thead class="bg-light"><tr><th>Barkod</th><th>Talep Eden</th><th>Neden</th><th>Tarih</th><th>İşlem</th></tr></thead>
                        <tbody>
                            @foreach($pending as $d)
                            <tr>
                                <td class="fw-bold">{{ $d->sample?->barcode ?? 'Silinmiş Numune' }}</td>
                                <td>{{ $d->requester->name ?? '-' }}</td>
                                <td>{{ $d->disposal_reason }}</td>
                                <td>{{ $d->created_at ? $d->created_at->format('d.m.Y H:i') : '-' }}</td>
                                <td>
                                    <button class="btn btn-sm btn-success fw-bold text-white shadow-sm" data-bs-toggle="modal" data-bs-target="#approveModal{{ $d->id }}">
                                        <i class="fas fa-check me-1"></i> ONAYLA
                                    </button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- 2. İMHA EDİLECEKLER --}}
                <div class="tab-pane fade" id="approved" role="tabpanel">
                    <table class="table table-bordered table-hover align-middle dt-table" id="dispApprovedTable" width="100%">
                        <thead class="bg-light"><tr><th>Barkod</th><th>Onaylayan</th><th>Onay Tarihi</th><th>İşlem</th></tr></thead>
                        <tbody>
                            @foreach($approved as $d)
                            <tr>
                                <td class="fw-bold text-danger">{{ $d->sample?->barcode ?? 'Silinmiş Numune' }}</td>
                                <td>{{ $d->approver->name ?? '-' }}</td>
                                <td>{{ $d->approval_date ? \Carbon\Carbon::parse($d->approval_date)->format('d.m.Y H:i') : '-' }}</td>
                                <td>
                                    <button class="btn btn-sm btn-danger fw-bold text-white shadow-sm" data-bs-toggle="modal" data-bs-target="#disposeModal{{ $d->id }}">
                                        <i class="fas fa-trash-alt me-1"></i> İMHA ET
                                    </button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- 3. GEÇMİŞ --}}
                <div class="tab-pane fade" id="completed" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped dt-table" id="dispCompletedTable" width="100%">
                            <thead class="bg-light"><tr><th>Barkod</th><th>Yöntem</th><th>Atık Kodu</th><th>İmha Eden</th><th>Tarih</th><th>Form</th></tr></thead>
                            <tbody>
                                @foreach($completed as $d)
                                <tr>
                                    <td class="fw-bold">{{ $d->sample?->barcode ?? 'Silinmiş Numune' }}</td>
                                    <td>{{ $d->disposal_method }}</td>
                                    <td>{{ $d->waste_code ?? '-' }}</td>
                                    <td>{{ $d->executor->name ?? '-' }}</td>
                                    <td>{{ $d->disposal_date ? \Carbon\Carbon::parse($d->disposal_date)->format('d.m.Y H:i') : '-' }}</td>
                                    <td>
                                        <a href="{{ route('admin.sample-disposals.print', $d->id) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                                            <i class="fas fa-print me-1"></i> Form
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- ONAY MODALLARI (Tablo dışına alındı - DataTables DOM hızını artırır) --}}
@foreach($pending as $d)
<div class="modal fade" id="approveModal{{ $d->id }}" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.sample-disposals.approve', $d->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">İmha Onay İşlemi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border mb-3">
                        <strong>Numune:</strong> {{ $d->sample?->barcode ?? '-' }}<br>
                        <small class="text-muted">Talep Eden: {{ $d->requester->name ?? '-' }}</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Onaylayan Yönetici / Sorumlu:</label>
                        <select name="approved_by" class="form-select" required>
                            <option value="">Seçiniz...</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ Auth::id() == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="alert alert-info small">
                        <i class="fas fa-info-circle me-1"></i> Onaylanan personel bilgisi imha formunda görünecektir.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success fw-bold w-100">ONAYLA VE DEVAM ET</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

{{-- İMHA KESİNLEŞTİRME MODALLARI (Tablo dışına alındı) --}}
@foreach($approved as $d)
<div class="modal fade" id="disposeModal{{ $d->id }}" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.sample-disposals.complete', $d->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">İmha İşlemi Kesinleştirme</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="fw-bold">Numune: {{ $d->sample?->barcode ?? '-' }}</p>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">İmhayı Gerçekleştiren Personel:</label>
                        <select name="disposed_by" class="form-select border-danger" required>
                            <option value="">Seçiniz...</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ Auth::id() == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">İmha Yöntemi</label>
                        <select name="disposal_method" class="form-select" required>
                            <option value="Tıbbi Atık Konteyneri">Tıbbi Atık Konteyneri</option>
                            <option value="Kimyasal Atık Bertarafı">Kimyasal Atık Bertarafı</option>
                            <option value="Kanalizasyon (Nötralize)">Kanalizasyon (Nötralize)</option>
                            <option value="Geri Dönüşüm">Geri Dönüşüm</option>
                            <option value="Yakma">Yakma</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Atık Kodu (Yönetmelik)</label>
                        <input type="text" name="waste_code" class="form-control" placeholder="Örn: 18 01 03">
                    </div>
                    <div class="alert alert-warning small">
                        <i class="fas fa-exclamation-triangle me-1"></i> 
                        Bu işlem geri alınamaz. Numune sistemden düşülecektir.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger fw-bold w-100">ONAYLA VE SİL</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

{{-- BİLGİ MODALI --}}
<div class="modal fade" id="infoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-info-circle me-2"></i>Modül Hakkında</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-justify" style="font-size: 1.05rem; line-height: 1.6;">
                <p>Analiz süreci tamamlanan numunelerin <strong>kontrollü ve izlenebilir şekilde imha edilmesini</strong> ve analiz sonuçlarının dijital ortamda uzun süreli, güvenli biçimde arşivlenmesini sağlar.</p>
                <p>Numune imha süreci; <strong>çevresel güvenlik, yasal düzenlemeler ve ISO/IEC 17025 standardının</strong> kayıtların muhafazası ve izlenebilirlik gereklilikleri doğrultusunda yürütülür.</p>
                <hr>
                <h6 class="fw-bold text-danger">Özellikler</h6>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item"><i class="fas fa-check text-success me-2"></i>Numune imhası için yetkilendirilmiş onay süreci</li>
                    <li class="list-group-item"><i class="fas fa-check text-success me-2"></i>Çevre mevzuatı ve standartlarına uygun atık yönetimi</li>
                    <li class="list-group-item"><i class="fas fa-check text-success me-2"></i>Analiz sonuçlarının ISO/IEC 17025 gerekliliklerine uygun arşivlenmesi</li>
                    <li class="list-group-item"><i class="fas fa-check text-success me-2"></i>Uzun süreli ve bütünlüğü korunmuş veri saklama</li>
                    <li class="list-group-item"><i class="fas fa-check text-success me-2"></i>Yetki bazlı veri erişim ve kayıt güvenliği</li>
                </ul>
            </div>
            <div class="modal-footer bg-light"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anlaşıldı</button></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>window.jQuery || document.write('<script src="https://code.jquery.com/jquery-3.6.0.min.js"><\/script>')</script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
    $(document).ready(function() {
        const dtTurkish = {
            "emptyTable": "Tabloda herhangi bir veri mevcut değil",
            "info": "_TOTAL_ kayıttan _START_ - _END_ arasındaki kayıtlar gösteriliyor",
            "infoEmpty": "Kayıt yok",
            "infoFiltered": "(_MAX_ kayıt içerisinden bulunan)",
            "lengthMenu": "Sayfada _MENU_ kayıt göster",
            "loadingRecords": "Yükleniyor...",
            "processing": "İşleniyor...",
            "search": "Ara:",
            "zeroRecords": "Eşleşen kayıt bulunamadı",
            "paginate": { "first": "İlk", "last": "Son", "next": "Sonraki", "previous": "Önceki" }
        };

        function initDisposalTable(selector) {
            let $tbl = $(selector);
            if ($tbl.length && !$.fn.DataTable.isDataTable($tbl)) {
                $tbl.DataTable({
                    language: dtTurkish,
                    deferRender: true,
                    order: [[ 0, "desc" ]]
                });
            }
        }

        initDisposalTable('#dispPendingTable');

        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            let target = $(e.target).attr('href');
            if (target === '#approved') initDisposalTable('#dispApprovedTable');
            else if (target === '#completed') initDisposalTable('#dispCompletedTable');
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });
    });
</script>
@endpush