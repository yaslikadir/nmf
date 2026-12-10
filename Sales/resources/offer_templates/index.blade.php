@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4 mt-4">
    {{-- ÜST BAŞLIK VE BUTON --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="text-primary fw-bold mb-0 text-uppercase">
            <i class="fas fa-file-word me-2"></i>TEKLİF ŞABLONLARI (ODT)
        </h5>
        <a href="{{ route('admin.offer-templates.create') }}" class="btn btn-sm btn-primary px-4 fw-bold shadow-sm">
            <i class="fas fa-upload me-1"></i> YENİ ŞABLON YÜKLE
        </a>
    </div>

    {{-- LİSTE KARTI --}}
    <div class="card shadow-none border">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0 align-middle">
                    <thead class="bg-light">
                        <tr>
                            <th width="50" class="text-center">ID</th>
                            <th>Şablon Adı</th>
                            <th>Dosya Yolu</th>
                            <th class="text-center">Tür</th>
                            <th class="text-center">Son Güncelleme</th>
                            <th width="200" class="text-center">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($templates as $template)
                        <tr>
                            <td class="text-center">{{ $template->id }}</td>
                            <td class="fw-bold">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary-soft text-primary p-2 rounded me-2">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    {{ $template->name }}
                                </div>
                            </td>
                            <td class="small text-muted">
                                <i class="fas fa-folder-open me-1"></i> {{ $template->file_path }}
                            </td>
                            <td class="text-center">
                                @if($template->type == 'odt')
                                    <span class="badge bg-info text-dark">ODT / WORD</span>
                                @else
                                    <span class="badge bg-secondary">ESKİ (HTML)</span>
                                @endif
                            </td>
                            <td class="text-center text-muted small">
                                {{ $template->updated_at->format('d.m.Y H:i') }}
                            </td>
                            <td class="text-center">
                                <a href="{{ route('admin.offer-templates.download-raw', $template->id) }}" class="btn btn-datatable btn-icon btn-transparent-dark me-2" title="Orijinal Şablonu İndir">
    <i class="fas fa-file-download text-primary"></i>
</a>

                                {{-- SİLME BUTONU --}}
                                <form action="{{ route('admin.offer-templates.destroy', $template->id) }}" method="POST" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-datatable btn-icon btn-transparent-dark" onclick="return confirm('Bu şablonu silmek istediğinize emin misiniz?')" title="Şablonu Sil">
                                        <i class="fas fa-trash text-danger"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-file-word fa-3x mb-3 text-secondary"></i>
                                <p class="mb-0">Henüz hiç şablon yüklenmemiş.</p>
                                <small>Tekliflerinizi çıktı alabilmek için lütfen bir ODT şablonu yükleyin.</small>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        {{-- SAYFALAMA (Eğer Controller'da paginate kullanıldıysa) --}}
        @if(method_exists($templates, 'links'))
            <div class="card-footer bg-white border-top">
                {{ $templates->links() }}
            </div>
        @endif
    </div>
</div>
@endsection