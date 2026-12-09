@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-danger text-white py-3">
                    <h5 class="mb-0"><i class="fas fa-minus-circle me-2"></i>Stok Düşme / Kullanım: {{ $material->name }}</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info py-2">
                        <i class="fas fa-info-circle me-2"></i> Mevcut Toplam Stok: <strong>{{ number_format($material->total_stock, 2) }} {{ $material->unit }}</strong>
                    </div>

                    <form action="{{ route('admin.inventory.store-decrement') }}" method="POST">
                        @csrf
                        <input type="hidden" name="material_id" value="{{ $material->id }}">

                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Düşülecek Miktar ({{ $material->unit }})</label>
                                <input type="number" name="quantity" class="form-control form-control-lg" step="0.01" max="{{ $material->total_stock }}" required>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold">Kullanım Nedeni / Açıklama</label>
                                <select name="reason" class="form-select" required>
                                    <option value="">Neden Seçiniz...</option>
                                    <option value="Analiz Kullanımı">Analiz Kullanımı</option>
                                    <option value="Dökülme / Zayiat">Dökülme / Zayiat</option>
                                    <option value="Sarfiyat">Sarfiyat</option>
                                    <option value="Miadı Dolmuş İmha">Miadı Dolmuş İmha</option>
                                    <option value="Diğer">Diğer (Açıklamaya yazınız)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-between">
                            <a href="{{ route('admin.materials.show', $material->id) }}" class="btn btn-secondary px-4">İptal</a>
                            <button type="submit" class="btn btn-danger px-5 fw-bold shadow">Stoku Düş</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection