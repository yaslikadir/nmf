@extends('layouts.admin')
@section('title', 'Sistem Ayarları')

@section('content')
<div class="container-fluid px-4 mt-4">
    <h4 class="fw-bold mb-4"><i class="fas fa-cogs me-2"></i>Sistem Ayarları</h4>

    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <ul class="nav nav-tabs card-header-tabs" id="settingTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-bold" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button">Genel Ayarlar</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-bold" id="mail-tab" data-bs-toggle="tab" data-bs-target="#mail" type="button">E-Posta (SMTP)</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-bold" id="company-tab" data-bs-toggle="tab" data-bs-target="#company" type="button">Firma Bilgileri</button>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="settingTabsContent">
                    
                    {{-- 1. GENEL AYARLAR --}}
                    <div class="tab-pane fade show active" id="general">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small fw-bold">Site Başlığı (Title)</label>
                                <input type="text" name="site_title" class="form-control" value="{{ \App\Models\Setting::where('key', 'site_title')->value('value') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Footer Metni</label>
                                <input type="text" name="footer_text" class="form-control" value="{{ \App\Models\Setting::where('key', 'footer_text')->value('value') }}">
                            </div>
                            
                            {{-- LOGO ALANI (REVİZE EDİLDİ) --}}
                            <div class="col-md-6">
                                <label class="small fw-bold">Site Logosu</label>
                                <input type="file" name="site_logo" class="form-control">
                                @php $logo = \App\Models\Setting::where('key', 'site_logo')->value('value'); @endphp
                                @if($logo)
                                    <div class="mt-2 p-2 border rounded d-inline-block bg-light">
                                        {{-- Controller'da 'set/...' olarak kaydettiğimiz için direkt asset() içine alıyoruz --}}
                                        <img src="{{ asset($logo) }}" height="50" alt="Site Logo">
                                    </div>
                                @endif
                            </div>

                            {{-- FAVICON ALANI (REVİZE EDİLDİ) --}}
                            <div class="col-md-6">
                                <label class="small fw-bold">Favicon</label>
                                <input type="file" name="site_favicon" class="form-control">
                                @php $favicon = \App\Models\Setting::where('key', 'site_favicon')->value('value'); @endphp
                                @if($favicon)
                                    <div class="mt-2 p-2 border rounded d-inline-block bg-light">
                                        <img src="{{ asset($favicon) }}" height="32" alt="Favicon">
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- 2. MAİL AYARLARI --}}
                    <div class="tab-pane fade" id="mail">
                        <div class="alert alert-info small"><i class="fas fa-info-circle"></i> Bildirimlerin gitmesi için SMTP ayarlarının doğru olması gerekir.</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small fw-bold">Mail Sunucusu (Host)</label>
                                <input type="text" name="mail_host" class="form-control" placeholder="smtp.gmail.com" value="{{ \App\Models\Setting::where('key', 'mail_host')->value('value') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Port</label>
                                <input type="text" name="mail_port" class="form-control" placeholder="587" value="{{ \App\Models\Setting::where('key', 'mail_port')->value('value') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Kullanıcı Adı (Email)</label>
                                <input type="text" name="mail_username" class="form-control" value="{{ \App\Models\Setting::where('key', 'mail_username')->value('value') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Şifre (App Password)</label>
                                <input type="password" name="mail_password" class="form-control" value="{{ \App\Models\Setting::where('key', 'mail_password')->value('value') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Şifreleme</label>
                                <select name="mail_encryption" class="form-select">
                                    @php $enc = \App\Models\Setting::where('key', 'mail_encryption')->value('value'); @endphp
                                    <option value="tls" @selected($enc == 'tls')>TLS</option>
                                    <option value="ssl" @selected($enc == 'ssl')>SSL</option>
                                    <option value="null" @selected($enc == 'null')>Yok</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Gönderen Adresi (From)</label>
                                <input type="text" name="mail_from_address" class="form-control" value="{{ \App\Models\Setting::where('key', 'mail_from_address')->value('value') }}">
                            </div>
                        </div>
                    </div>

                    {{-- 3. FİRMA BİLGİLERİ --}}
                    <div class="tab-pane fade" id="company">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="small fw-bold">Firma Ünvanı</label>
                                <input type="text" name="company_name" class="form-control" value="{{ \App\Models\Setting::where('key', 'company_name')->value('value') }}">
                            </div>
                            <div class="col-md-12">
                                <label class="small fw-bold">Adres</label>
                                <textarea name="company_address" class="form-control" rows="2">{{ \App\Models\Setting::where('key', 'company_address')->value('value') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Telefon</label>
                                <input type="text" name="company_phone" class="form-control" value="{{ \App\Models\Setting::where('key', 'company_phone')->value('value') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Web Sitesi</label>
                                <input type="text" name="company_web" class="form-control" value="{{ \App\Models\Setting::where('key', 'company_web')->value('value') }}">
                            </div>
                        </div>

                        {{-- YENİ EKLENEN LİSANS BÖLÜMÜ --}}
                            <div class="col-12 mt-4">
                                <hr>
                                <h6 class="fw-bold text-primary mb-3"><i class="fas fa-key me-2"></i>Lisans Bilgileri</h6>
                                <div class="alert alert-warning small py-2">
                                    <i class="fas fa-exclamation-triangle me-1"></i> Sistemi kesintisiz kullanabilmek için size verilen geçerli lisans anahtarını buraya giriniz. 
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="small fw-bold text-danger">Sistem Lisans Anahtarı</label>
                                {{-- Dikkat: Value kısmını doğrudan env() fonksiyonundan çekiyoruz! --}}
                                <input type="text" name="env_license_key" class="form-control font-monospace text-uppercase fw-bold" placeholder="Örn: XXXX-XXXX-XXXX-XXXX" value="{{ env('LICENSE_KEY') }}">
                            </div>
                            {{-- BİTİŞ --}}

                    </div>

                </div>
            </div>
            <div class="card-footer bg-white text-end py-3">
                <button type="submit" class="btn btn-primary fw-bold px-4">
                    <i class="fas fa-save me-1"></i> AYARLARI KAYDET
                </button>
            </div>
        </div>
    </form>
</div>
@endsection