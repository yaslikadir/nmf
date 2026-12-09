@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white py-3">
                    <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Yeni Stok Girişi: {{ $material->name }}</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.inventory.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="material_id" value="{{ $material->id }}">

                        <div class="row g-3">
                            {{-- Miktar --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Giriş Miktarı ({{ $material->unit }})</label>
                                <input type="number" name="quantity" class="form-control" step="0.01" required>
                            </div>

                            {{-- Lot Numarası --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Parti (Lot) No</label>
                                <input type="text" name="lot_number" class="form-control" placeholder="Örn: LOT-5544">
                            </div>

                            {{-- SKT --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Son Kullanma Tarihi</label>
                                <input type="date" name="expiration_date" class="form-control">
                            </div>

                            {{-- Lokasyon --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Depo / Raf Adı</label>
                                <input type="text" name="storage_location" class="form-control" placeholder="Örn: Dolap-A Raf-2">
                            </div>

                            {{-- Açıklama --}}
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Giriş Notu / Açıklama</label>
                                <textarea name="reason" class="form-control" rows="2" placeholder="Hangi satınalma veya neden eklendiği..."></textarea>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-between">
                            <a href="{{ route('admin.materials.show', $material->id) }}" class="btn btn-secondary px-4">İptal</a>
                            <button type="submit" class="btn btn-success px-5 fw-bold">Envanteri Güncelle</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection