@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0"><i class="fas fa-upload me-2"></i>Yeni ODT Şablonu Yükle</h5>
        </div>
        <div class="card-body">
            
            {{-- Hata Mesajları --}}
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- DÜZELTİLEN SATIR: route('admin.offer-templates.store') --}}
            <form action="{{ route('admin.offer-templates.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                <div class="mb-4">
                    <label class="form-label fw-bold">Şablon Adı</label>
                    <input type="text" name="name" class="form-control" placeholder="Örn: Kurumsal Teklif Şablonu" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">Şablon Dosyası (.odt)</label>
                    <input type="file" name="odt_file" class="form-control" accept=".odt" required>
                    <div class="form-text text-muted">
                        <i class="fas fa-info-circle me-1"></i> LibreOffice veya Word ile hazırladığınız <strong>.odt</strong> uzantılı dosyayı yükleyin.
                    </div>
                </div>

                <div class="alert alert-warning border-warning">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-code me-2 fs-5"></i>
                        <strong>Şablon İçine Yazılacak Değişkenler:</strong>
                    </div>
                    <p class="mb-0 small">Word dosyanızın içine aşağıdaki kodları süslü parantezlerle yazın, sistem otomatik değiştirecektir:</p>
                    <hr class="my-2">
                    <code>{musteri_adi}</code>, 
                    <code>{teklif_no}</code>, 
                    <code>{tarih}</code>, 
                    <code>{toplam_tutar}</code>,
                    <code>{personel_adi}</code>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    {{-- DÜZELTİLEN SATIR: route('admin.offer-templates.index') --}}
                    <a href="{{ route('admin.offer-templates.index') }}" class="btn btn-light border">İptal</a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Şablonu Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection