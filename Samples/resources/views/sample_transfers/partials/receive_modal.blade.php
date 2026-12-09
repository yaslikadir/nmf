{{-- Numune transfer teslim alma modalı --}}
<div class="modal fade" id="receiveModal{{ $t->id }}" tabindex="-1" aria-labelledby="receiveModalLabel{{ $t->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="receiveModalLabel{{ $t->id }}">
                    <i class="fas fa-box-open me-2"></i>Numuneyi Teslim Al
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <form action="{{ route('admin.sample-transfers.complete', $t->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-light border mb-3">
                        <div><strong>Barkod:</strong> {{ $t->sample->barcode ?? '-' }}</div>
                        <div><strong>Güzergâh:</strong> {{ $t->fromLocation->name ?? '-' }} → {{ $t->toLocation->name ?? '-' }}</div>
                    </div>

                    <div class="mb-3">
                        <label for="condition_result_{{ $t->id }}" class="form-label fw-bold">Teslimat Kontrol Sonucu</label>
                        <select class="form-select" id="condition_result_{{ $t->id }}" name="condition_result" required>
                            <option value="Uygun">Uygun</option>
                            <option value="Koşullu Kabul">Koşullu Kabul</option>
                            <option value="Hasarlı">Hasarlı</option>
                            <option value="Eksik">Eksik</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label for="receive_note_{{ $t->id }}" class="form-label">Teslim Notu</label>
                        <textarea class="form-control" id="receive_note_{{ $t->id }}" name="receive_note" rows="3" maxlength="2000" placeholder="Varsa teslimat notunu yazınız..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-1"></i>Teslim Aldım
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
