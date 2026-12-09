@extends('layouts.admin')

@section('title', 'Depolama Alanı Tanımları')

@push('css')
    {{-- DataTables CSS --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        .table-responsive { overflow-x: hidden; } /* Yatay kaydırmayı engelle */
    </style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-warehouse me-2 text-primary"></i>Depolama Alanı Tanımları
        </h1>
    </div>

    <div class="row">
        {{-- SOL: YENİ EKLEME FORMU --}}
        <div class="col-md-4">
            <div class="card shadow mb-4 border-left-success">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-success">Yeni Lokasyon Ekle</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.storage-locations.store') }}" method="POST">
                        @csrf
                        
                        {{-- OTOMATİK KOD BİLGİSİ --}}
                        <div class="alert alert-light border small text-muted mb-3">
                            <i class="fas fa-info-circle me-1"></i>
                            Lokasyon kodu sistem tarafından otomatik (LOC-XXX) olarak atanacaktır.
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Lokasyon Adı <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Örn: Numune Kabul Dolabı - Raf 1" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Tip <span class="text-danger">*</span></label>
                            <select name="type" class="form-select">
                                <option value="Raf">Raf</option>
                                <option value="Dolap">Dolap</option>
                                <option value="Buzdolabı">Buzdolabı (+4°C)</option>
                                <option value="Derin Dondurucu">Derin Dondurucu (-18°C)</option>
                                <option value="Oda">Oda / Depo</option>
                                <option value="Kutu">Kutu</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Saklama Koşulları / Not</label>
                            <input type="text" name="conditions" class="form-control" placeholder="Örn: Nemden uzak, karanlık ortam">
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i> KAYDET
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- SAĞ: LİSTE (DataTable) --}}
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Tanımlı Lokasyonlar</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        {{-- id="locationsTable" ekledik --}}
                        <table class="table table-bordered table-striped table-hover" id="locationsTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Kod</th>
                                    <th>Adı</th>
                                    <th>Tip</th>
                                    <th>Koşullar</th>
                                    <th width="50" class="text-center">İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($locations as $loc)
                                <tr>
                                    <td class="font-monospace fw-bold small text-primary">{{ $loc->code }}</td>
                                    <td>{{ $loc->name }}</td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $loc->type }}</span>
                                    </td>
                                    <td class="small">{{ $loc->conditions ?? '-' }}</td>
                                    <td class="text-center">
                                        <form action="{{ route('admin.storage-locations.destroy', $loc->id) }}" method="POST" onsubmit="return confirm('Silmek istediğinize emin misiniz?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Sil">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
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
@endsection

@push('scripts')
    {{-- DataTables JS --}}
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#locationsTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/tr.json" // Türkçe Dil Desteği
                },
                "pageLength": 10, // Varsayılan 10 kayıt
                "lengthMenu": [ [10, 25, 50, 100, -1], [10, 25, 50, 100, "Tümü"] ],
                "order": [[ 0, "desc" ]] // Kod sütununa göre azalan sırala (En yeni en üstte)
            });
        });
    </script>
@endpush