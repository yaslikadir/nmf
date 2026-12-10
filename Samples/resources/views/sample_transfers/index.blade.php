@extends('layouts.admin')
@section('title', 'Numune Transfer ve Lojistik')

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        .log-step { display: flex; align-items: center; font-size: 0.75rem; margin-bottom: 2px; }
        .log-step i { width: 16px; text-align: center; margin-right: 5px; }
        .log-user { font-weight: bold; margin-right: 4px; }
        .log-time { color: #6c757d; font-size: 0.7rem; }
        .table-responsive { overflow-x: hidden; }
    </style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center gap-2">
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-truck-loading me-2 text-primary"></i>Numune Transfer Yönetimi
            </h1>
            <a href="#" class="text-info" data-bs-toggle="modal" data-bs-target="#infoModal" title="Modül Hakkında Bilgi">
                <i class="fas fa-info-circle fa-lg"></i>
            </a>
        </div>
    </div>

    {{-- YENİ TALEP FORMU --}}
    <div class="card shadow mb-4 border-left-info">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-info">Yeni Transfer Talebi Oluştur</h6>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.sample-transfers.store') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Numune Barkodu</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                        <input type="text" name="barcode" class="form-control" placeholder="Okutunuz..." required>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Hedef Lokasyon</label>
                    <select name="to_location_id" class="form-select" required>
                        <option value="">Seçiniz...</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Taşıma Koşulu</label>
                    <select name="transport_conditions" class="form-select">
                        <option value="Normal">Normal</option>
                        <option value="Soğuk Zincir (+4C)">Soğuk Zincir (+4C)</option>
                        <option value="Dondurulmuş (-18C)">Dondurulmuş (-18C)</option>
                        <option value="Kırılacak Eşya">Kırılacak Eşya</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-info w-100 fw-bold text-white">
                        <i class="fas fa-paper-plane me-1"></i> TALEBİ OLUŞTUR
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- TABLOLAR --}}
    <div class="card shadow mb-4">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" id="transferTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active fw-bold" id="transit-tab" data-bs-toggle="tab" href="#transit" role="tab">
                        <i class="fas fa-shipping-fast text-warning me-1"></i> Yoldaki Transferler
                        <span class="badge bg-warning text-dark ms-1">{{ $incomingTransfers->count() }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold" id="pending-tab" data-bs-toggle="tab" href="#pending" role="tab">
                        <i class="fas fa-hourglass-half text-secondary me-1"></i> Onay Bekleyenler
                        <span class="badge bg-secondary ms-1">{{ $pendingTransfers->count() }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold" id="completed-tab" data-bs-toggle="tab" href="#completed" role="tab">
                        <i class="fas fa-check-double text-success me-1"></i> Transfer Geçmişi
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                
                {{-- 1. SEKME: YOLDAKİLER --}}
                <div class="tab-pane fade show active" id="transit" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle dt-table" id="transferTransitTable" width="100%">
                            <thead class="bg-light">
                                <tr>
                                    <th>Barkod</th>
                                    <th>Güzergah (Çıkış -> Hedef)</th>
                                    <th width="30%">Transfer Logu (Kim? Ne Zaman?)</th>
                                    <th>Koşul</th>
                                    <th>İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($incomingTransfers as $t)
                                <tr>
                                    <td class="fw-bold text-primary">{{ $t->sample?->barcode ?? 'Silinmiş Numune' }}</td>
                                    <td>
                                        <div class="small"><span class="text-muted">Çıkış:</span> {{ $t->fromLocation->name ?? '-' }}</div>
                                        <div class="small fw-bold"><span class="text-muted">Hedef:</span> {{ $t->toLocation->name ?? 'Dış Merkez' }}</div>
                                    </td>
                                    <td>
                                        <div class="log-step text-secondary">
                                            <i class="fas fa-user-edit"></i> 
                                            <span class="log-user">{{ $t->requester->name ?? '-' }}</span>
                                            <span class="log-time">(Talep: {{ $t->created_at ? $t->created_at->format('d.m H:i') : '-' }})</span>
                                        </div>
                                        <div class="log-step text-warning">
                                            <i class="fas fa-truck"></i> 
                                            <span class="log-user">{{ $t->transporter->name ?? '?' }}</span>
                                            <span class="log-time">(Başlangıç: {{ $t->transfer_date ? $t->transfer_date->format('d.m H:i') : '-' }})</span>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-info text-dark">{{ $t->transport_conditions }}</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-success text-white fw-bold" data-bs-toggle="modal" data-bs-target="#receiveModal{{ $t->id }}">
                                            <i class="fas fa-box-open me-1"></i> TESLİM AL
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- 2. SEKME: BEKLEYENLER --}}
                <div class="tab-pane fade" id="pending" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle dt-table" id="transferPendingTable" width="100%">
                            <thead class="bg-light">
                                <tr>
                                    <th>Barkod</th>
                                    <th>Güzergah</th>
                                    <th>Talep Eden & Zamanı</th>
                                    <th>İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendingTransfers as $t)
                                <tr>
                                    <td class="fw-bold">{{ $t->sample?->barcode ?? 'Silinmiş Numune' }}</td>
                                    <td>
                                        <small>{{ $t->fromLocation->name ?? '-' }}</small> 
                                        <i class="fas fa-arrow-right mx-1 text-muted"></i> 
                                        <small class="fw-bold">{{ $t->toLocation->name ?? '-' }}</small>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 25px; height: 25px; font-size: 10px;">
                                                {{ strtoupper(substr($t->requester->name ?? '?', 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="fw-bold small">{{ $t->requester->name ?? '-' }}</div>
                                                <div class="text-muted text-xs">{{ $t->created_at ? $t->created_at->format('d.m.Y H:i') : '-' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <form action="{{ route('admin.sample-transfers.start', $t->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary shadow-sm">
                                                <i class="fas fa-truck me-1"></i> YOLA ÇIKAR
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- 3. SEKME: GEÇMİŞ (LOG GÖRÜNÜMÜ) --}}
                <div class="tab-pane fade" id="completed" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped dt-table" id="transferCompletedTable" width="100%">
                            <thead class="bg-light">
                                <tr>
                                    <th>Barkod</th>
                                    <th>Transfer Logu (Süreç)</th>
                                    <th>Durum Kontrolü</th>
                                    <th>Sonuç</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($completedTransfers as $t)
                                <tr>
                                    <td class="fw-bold">{{ $t->sample?->barcode ?? 'Silinmiş Numune' }}</td>
                                    <td>
                                        <div class="log-step text-muted">
                                            <i class="fas fa-user-edit"></i> 
                                            <span class="log-user">{{ $t->requester->name ?? '-' }}</span>
                                            <span class="log-time">(Talep)</span>
                                        </div>
                                        <div class="log-step text-primary">
                                            <i class="fas fa-truck"></i> 
                                            <span class="log-user">{{ $t->transporter->name ?? '-' }}</span>
                                            <span class="log-time">(Taşıyan)</span>
                                        </div>
                                        <div class="log-step text-success">
                                            <i class="fas fa-check-circle"></i> 
                                            <span class="log-user">{{ $t->receiver->name ?? '-' }}</span>
                                            <span class="log-time">({{ $t->received_date ? $t->received_date->format('d.m H:i') : '-' }})</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small"><strong>Koşul:</strong> {{ $t->transport_conditions }}</div>
                                        <div class="small"><strong>Sonuç:</strong> {{ $t->condition_check_result }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success">Tamamlandı</span>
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

{{-- TESLİM ALMA MODALLARI (Tablo dışında tek sefer oluşturulur, çift ID çakışmasını önler) --}}
@foreach($incomingTransfers as $t)
<div class="modal fade" id="receiveModal{{ $t->id }}" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.sample-transfers.complete', $t->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Numune Teslim Onayı</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Barkod:</strong> {{ $t->sample?->barcode ?? '-' }}</p>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Taşıma Koşulları Kontrolü:</label>
                        <select name="condition_result" class="form-select" required>
                            <option value="Sorunsuz / Uygun">Sorunsuz / Uygun</option>
                            <option value="Ambalaj Hasarlı">Ambalaj Hasarlı</option>
                            <option value="Sıcaklık İhlali">Sıcaklık İhlali</option>
                            <option value="Numune Dökülmüş">Numune Dökülmüş</option>
                        </select>
                    </div>
                    <div class="alert alert-warning small">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Onayladığınızda numunenin sistemdeki konumu <strong>{{ $t->toLocation->name ?? '-' }}</strong> olarak güncellenecektir.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-success fw-bold">TESLİM ALINDI ONAYLA</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

{{-- BİLGİ MODALI --}}
<div class="modal fade" id="infoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-info-circle me-2"></i>Modül Hakkında</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-justify" style="font-size: 1.05rem; line-height: 1.6;">
                <p>Bu bileşen, laboratuvara kabul edilmiş numunelerin <strong>laboratuvar içindeki farklı analiz bölümlerine</strong> veya <strong>harici test merkezlerine</strong> zamanında ve uygun koşullarda taşınmasını yönetir.</p>
                <p>Numunelerin transfer süreci boyunca tüm <strong>lojistik adımların kayıt altına alınmasını</strong> sağlar. Böylece hem iç laboratuvarlar arası süreçlerde hem de dış laboratuvarlarla olan iş birliklerinde <strong>numune güvenliği</strong>, <strong>izlenebilirlik</strong> ve <strong>operasyonel doğruluk</strong> en üst seviyede korunur.</p>
                <p><strong>Chain of Custody (Gözetim Zinciri)</strong> prensiplerine uygun olarak tasarlanan bu süreç, <strong>ISO 17025 laboratuvar akreditasyonu</strong> için temel ve vazgeçilmez bir gerekliliktir.</p>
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

        function initTransferTable(selector) {
            let $tbl = $(selector);
            if ($tbl.length && !$.fn.DataTable.isDataTable($tbl)) {
                $tbl.DataTable({
                    language: dtTurkish,
                    deferRender: true,
                    order: [[ 0, "desc" ]]
                });
            }
        }

        initTransferTable('#transferTransitTable');

        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            let target = $(e.target).attr('href');
            if (target === '#pending') initTransferTable('#transferPendingTable');
            else if (target === '#completed') initTransferTable('#transferCompletedTable');
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });
    });
</script>
@endpush