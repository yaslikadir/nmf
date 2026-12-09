<div class="card border-top-primary">
    <div class="card-body">
        <h5 class="text-primary fw-bold mb-3">{{ $sample->barcode }} - Numune Detayları</h5>
        
        <div class="alert alert-info py-2 small">
            <strong>Müşteri:</strong> {{ $sample->offer->customer->name ?? '-' }}<br>
            <strong>Numune Tipi:</strong> {{ $sample->analysis_summary ?? 'Belirtilmemiş' }}
        </div>

        <form id="acceptForm">
            <input type="hidden" name="sample_id" value="{{ $sample->id }}">
            
            <div class="row g-2">
                <div class="col-md-6">
                    <label class="small fw-bold">Fiziksel Form</label>
                    <select name="physical_form" class="form-select form-select-sm">
                        <option value="Sıvı">Sıvı</option>
                        <option value="Katı">Katı</option>
                        <option value="Toz">Toz</option>
                        <option value="Gaz">Gaz</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Durum</label>
                    <select name="condition_status" class="form-select form-select-sm">
                        <option value="Uygun">Uygun</option>
                        <option value="Hasarlı">Hasarlı / Kırık</option>
                        <option value="Sızıntı">Sızıntı Var</option>
                        <option value="Yetersiz">Miktar Yetersiz</option>
                    </select>
                </div>
                <div class="col-md-12 mt-2">
                    <label class="small fw-bold text-danger">Depolama Alanı (Zorunlu)</label>
                    {{-- ID'si storageSelect, ana sayfadaki JS bunu dolduracak --}}
                    <select name="storage_location_id" id="storageSelect" class="form-select form-select-sm" required>
                        <option value="">Yükleniyor...</option>
                    </select>
                </div>
                <div class="col-md-12 mt-2">
                    <label class="small fw-bold">Saklama Koşulları / Not</label>
                    <input type="text" name="storage_conditions" class="form-control form-select-sm" placeholder="Örn: +4 Derece, Işıktan Koruyun">
                </div>
            </div>

            {{-- onclick kaldırıldı, id eklendi --}}
            <button type="button" id="btnAcceptSample" class="btn btn-success w-100 mt-3">
                <i class="fas fa-check-circle me-1"></i> NUMUNEYİ KABUL ET
            </button>
        </form>
    </div>
</div>