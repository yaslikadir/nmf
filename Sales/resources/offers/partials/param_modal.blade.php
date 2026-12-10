<div class="modal fade" id="paramModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-3">
                <h6 class="modal-title fw-bold text-uppercase"><i class="fas fa-search-plus me-2"></i>Analiz Parametre Seçimi</h6>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-light">
                {{-- FİLTRELER --}}
                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label class="small fw-bold text-muted">1. Kapsam Tipi Seçin:</label>
                        <select id="modalScopeType" class="form-select form-select-sm border-primary shadow-none">
                            <option value="">-- Kapsam Seçiniz --</option>
                            @foreach($scopeTypes as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="small fw-bold text-muted">2. Kapsam Tablosu (Opsiyonel):</label>
                        <select id="modalScopeTable" class="form-select form-select-sm border-primary shadow-none">
                            <option value="">Önce Kapsam Tipi Seçin...</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" class="btn btn-primary btn-sm w-100 fw-bold" id="btnFilterParams">
                            <i class="fas fa-filter me-1"></i> SÜZ
                        </button>
                    </div>
                </div>

                {{-- LİSTE --}}
                <div class="card shadow-none border">
                    <div class="table-responsive" style="max-height: 450px;">
                        <table class="table table-sm table-hover mb-0 align-middle" id="modalParamsTable">
                            <thead class="bg-light sticky-top" style="top:0; z-index:5;">
                                <tr class="small text-uppercase fw-bold">
                                    <th width="40" class="text-center"><input type="checkbox" id="modalCheckAll" class="form-check-input"></th>
                                    <th>Parametre Adı</th>
                                    <th>Analiz Metodu</th>
                                    <th class="text-end pe-3">Birim Fiyat</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                <tr><td colspan="4" class="text-center py-5 text-muted">Kapsam seçimi yaparak parametreleri listeleyin.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top-0">
                <button class="btn btn-sm btn-outline-dark fw-bold px-4" type="button" data-bs-dismiss="modal">İPTAL</button>
                <button class="btn btn-sm btn-success fw-bold px-5 shadow-sm" type="button" id="btnAddSelectedParams">
                    SEÇİLENLERİ TEKLİFE EKLE <i class="fas fa-arrow-right ms-2"></i>
                </button>
            </div>
        </div>
    </div>
</div>