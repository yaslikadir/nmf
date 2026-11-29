@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success fw-bold"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning fw-bold"><i class="fas fa-exclamation-triangle me-1"></i> {{ session('warning') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger fw-bold"><i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}</div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-file-import me-2"></i>Excel İçe Aktarma</h4>
            <p class="text-muted mb-0">Şablonu indirin, örnek satırı kendi verilerinizle değiştirin ve aynı karttan içeri aktarın.</p>
        </div>
    </div>

    <div class="alert alert-info small">
        <i class="fas fa-info-circle me-1"></i>
        Kolon başlıklarını değiştirmeyin. Tarihleri <strong>YYYY-AA-GG</strong> formatında girin.
        Cihaz ve risk aktarımları aktif şubeye kaydedilir.
    </div>

    <div class="row g-4">
        {{-- MÜŞTERİ --}}
        <div class="col-xl-6">
            <div class="card h-100 border-primary shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-users me-2"></i>Müşteri Import</h5>
                    <a href="{{ route('admin.settings.import.template', 'customers') }}" class="btn btn-light btn-sm">
                        <i class="fas fa-download me-1"></i>Şablon İndir
                    </a>
                </div>
                <div class="card-body">
                    <p class="small text-muted">Müşteri kayıtlarını mevcut müşteri import yapısına göre aktarır.</p>
                    <form action="{{ route('admin.settings.import.customers') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="file" class="form-control mb-3" accept=".xlsx,.xls,.csv" required>
                        <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="fas fa-upload me-1"></i>Müşterileri Aktar</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- KİMYASAL --}}
        <div class="col-xl-6">
            <div class="card h-100 border-info shadow-sm">
                <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-flask me-2"></i>Kimyasal / Malzeme Import</h5>
                    <a href="{{ route('admin.settings.import.template', 'chemicals') }}" class="btn btn-light btn-sm">
                        <i class="fas fa-download me-1"></i>Şablon İndir
                    </a>
                </div>
                <div class="card-body">
                    <p class="small text-muted">Kimyasal kategorisine malzeme kaydı açar; SKU sistem tarafından üretilir.</p>
                    <form action="{{ route('admin.settings.import.chemicals') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="file" class="form-control mb-3" accept=".xlsx,.xls,.csv" required>
                        <button type="submit" class="btn btn-info text-white w-100 fw-bold"><i class="fas fa-upload me-1"></i>Kimyasalları Aktar</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- CİHAZ --}}
        <div class="col-xl-6">
            <div class="card h-100 border-success shadow-sm">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-microscope me-2"></i>Cihaz / Ekipman Import</h5>
                    <a href="{{ route('admin.settings.import.template', 'devices') }}" class="btn btn-light btn-sm">
                        <i class="fas fa-download me-1"></i>Şablon İndir
                    </a>
                </div>
                <div class="card-body">
                    <p class="small text-muted">Cihazları Inventory modülüne aktif şube kapsamında aktarır.</p>
                    <form action="{{ route('admin.settings.import.devices') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="file" class="form-control mb-3" accept=".xlsx,.xls,.csv" required>
                        <button type="submit" class="btn btn-success w-100 fw-bold"><i class="fas fa-upload me-1"></i>Cihazları Aktar</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- RİSK --}}
        <div class="col-xl-6">
            <div class="card h-100 border-warning shadow-sm">
                <div class="card-header bg-warning d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-triangle-exclamation me-2"></i>Risk / Fırsat Import</h5>
                    <a href="{{ route('admin.settings.import.template', 'risks') }}" class="btn btn-light btn-sm">
                        <i class="fas fa-download me-1"></i>Şablon İndir
                    </a>
                </div>
                <div class="card-body">
                    <p class="small text-muted">QMS risk/fırsat kayıtlarını aktif şubeye aktarır. Skor model tarafından hesaplanır.</p>
                    <form action="{{ route('admin.settings.import.risks') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="file" class="form-control mb-3" accept=".xlsx,.xls,.csv" required>
                        <button type="submit" class="btn btn-warning w-100 fw-bold"><i class="fas fa-upload me-1"></i>Riskleri Aktar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
