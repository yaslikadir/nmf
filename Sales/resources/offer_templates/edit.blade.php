@extends('layouts.admin')

@push('css')
<link rel="stylesheet" href="https://unpkg.com/grapesjs/dist/css/grapes.min.css">
<link rel="stylesheet" href="https://unpkg.com/grapesjs-preset-webpage/dist/grapesjs-preset-webpage.min.css">
<link rel="stylesheet" href="https://unpkg.com/grapesjs-blocks-basic/dist/grapesjs-blocks-basic.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

<style>
    /* Panel düzeni: Sağ panel için wrapper ve düzen stilleri */
    .editor-wrapper {
        display: flex;
        height: calc(100vh - 65px);
        position: relative;
    }
    
    .canvas-area {
        flex: 1;
        position: relative;
    }
    
    .right-panel-wrapper {
        width: 300px;
        background-color: #2c3e50;
        border-left: 1px solid #444;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    
    .panel-tabs {
        display: flex;
        background-color: #34495e;
        border-bottom: 2px solid #2c3e50;
    }
    
    .panel-tab {
        flex: 1;
        padding: 12px 8px;
        text-align: center;
        cursor: pointer;
        background-color: #34495e;
        color: #95a5a6;
        border: none;
        border-right: 1px solid #2c3e50;
        font-size: 11px;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    
    .panel-tab:hover {
        background-color: #3498db;
        color: white;
    }
    
    .panel-tab.active {
        background-color: #2980b9;
        color: white;
    }
    
    .panel-tab i {
        display: block;
        font-size: 16px;
        margin-bottom: 4px;
    }
    
    .panel-content {
        flex: 1;
        overflow-y: auto;
        background-color: #2c3e50;
    }
    
    .blocks-container,
    .layers-container,
    .styles-container,
    .traits-container {
        display: none;
        height: 100%;
        overflow-y: auto;
    }
    
    .blocks-container.active,
    .layers-container.active,
    .styles-container.active,
    .traits-container.active {
        display: block;
    }

    /* Editörün ana çerçevesi */
    #gjs { 
        border: none;
        position: relative;
        height: 100%;
        width: 100%;
    }

    /* A4 Görünümü - Gerçekçi Kağıt Hissi */
    .gjs-cv-canvas { 
        background-color: #555 !important; 
        padding: 20px 0 !important;
    }
    .gjs-frame {
        background-color: white !important;
        width: 210mm !important;
        min-height: 297mm !important;
        margin: 0 auto !important;
        box-shadow: 0 0 20px rgba(0,0,0,0.5) !important;
        display: block !important;
    }

    /* Bloklar Paneli Görünümü */
    .gjs-blocks-c {
        background-color: #2c3e50 !important;
        padding: 10px !important;
    }
    
    .gjs-block-category {
        background-color: #34495e !important;
        border-bottom: 1px solid #2c3e50 !important;
        margin-bottom: 15px !important;
        border-radius: 4px !important;
        overflow: hidden !important;
    }
    
    .gjs-block-category .gjs-title {
        background-color: #2980b9 !important;
        color: white !important;
        border: none !important;
        font-weight: 600 !important;
        padding: 10px 15px !important;
        font-size: 11px !important;
        letter-spacing: 0.5px !important;
        text-transform: uppercase !important;
    }
    
    .gjs-blocks-c .gjs-block {
        width: calc(50% - 10px) !important;
        min-height: 70px !important;
        margin: 5px !important;
        background-color: #34495e !important;
        color: white !important;
        border: 1px solid #2c3e50 !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 10px 5px !important;
        border-radius: 4px !important;
        transition: all 0.2s ease !important;
        cursor: move !important;
    }
    
    .gjs-blocks-c .gjs-block:hover { 
        background-color: #3498db !important; 
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 8px rgba(0,0,0,0.3) !important;
    }
    
    .gjs-blocks-c .gjs-block i, 
    .gjs-blocks-c .gjs-block svg { 
        margin-bottom: 5px !important; 
        font-size: 20px !important;
        display: block !important;
    }
    
    .gjs-block-label {
        font-size: 10px !important;
        text-align: center !important;
        line-height: 1.2 !important;
        font-weight: 500 !important;
        color: white !important;
    }

    /* Layer Manager */
    .gjs-layer {
        background-color: #34495e !important;
        color: white !important;
        border-bottom: 1px solid #2c3e50 !important;
        padding: 8px 10px !important;
    }
    
    .gjs-layer:hover {
        background-color: #3498db !important;
    }
    
    .gjs-layer__name {
        color: white !important;
    }

    /* Style Manager */
    .gjs-sm-sector {
        background-color: #34495e !important;
        border-bottom: 1px solid #2c3e50 !important;
    }
    
    .gjs-sm-sector .gjs-sm-title {
        background-color: #2980b9 !important;
        color: white !important;
        font-weight: 600 !important;
        padding: 10px 15px !important;
    }
    
    .gjs-sm-properties {
        background-color: #2c3e50 !important;
        padding: 10px !important;
    }
    
    .gjs-sm-property {
        background-color: #34495e !important;
        border-bottom: 1px solid #2c3e50 !important;
        color: white !important;
        padding: 8px 10px !important;
        margin-bottom: 5px !important;
        border-radius: 3px !important;
    }
    
    .gjs-sm-label {
        color: white !important;
    }
    
    .gjs-field input,
    .gjs-field select,
    .gjs-field textarea {
        background-color: #2c3e50 !important;
        color: white !important;
        border: 1px solid #444 !important;
        border-radius: 3px !important;
        padding: 5px 8px !important;
    }
    
    .gjs-field input:focus,
    .gjs-field select:focus,
    .gjs-field textarea:focus {
        border-color: #3498db !important;
        outline: none !important;
    }

    /* Traits Manager */
    .gjs-trt-traits {
        background-color: #2c3e50 !important;
        padding: 10px !important;
    }
    
    .gjs-trt-trait {
        background-color: #34495e !important;
        border-bottom: 1px solid #2c3e50 !important;
        color: white !important;
        padding: 8px 10px !important;
        margin-bottom: 5px !important;
        border-radius: 3px !important;
    }
    
    .gjs-trt-trait__wrp-label {
        color: white !important;
    }
    
    .gjs-trt-trait__wrp input,
    .gjs-trt-trait__wrp select,
    .gjs-trt-trait__wrp textarea {
        background-color: #2c3e50 !important;
        color: white !important;
        border: 1px solid #444 !important;
        border-radius: 3px !important;
        padding: 5px 8px !important;
    }

    /* RTE Toolbar İyileştirmeleri - Daha kompakt ve kullanışlı */
    .gjs-rte-toolbar {
        background-color: rgba(52, 73, 94, 0.98) !important;
        border-radius: 6px !important;
        padding: 8px 12px !important;
        box-shadow: 0 4px 16px rgba(0,0,0,0.4) !important;
        display: flex !important;
        flex-wrap: nowrap !important;
        gap: 6px !important;
        align-items: center !important;
        z-index: 10000 !important;
    }
    
    .gjs-rte-action {
        background-color: #34495e !important;
        border: 1px solid #2c3e50 !important;
        border-radius: 4px !important;
        padding: 8px 10px !important;
        color: white !important;
        cursor: pointer !important;
        transition: all 0.2s ease !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 36px !important;
        min-height: 36px !important;
        font-size: 14px !important;
        position: relative !important;
    }
    
    .gjs-rte-action:hover {
        background-color: #3498db !important;
        border-color: #2980b9 !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 2px 6px rgba(0,0,0,0.2) !important;
    }
    
    .gjs-rte-action.gjs-rte-active {
        background-color: #2980b9 !important;
        border-color: #1c5a85 !important;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.2) !important;
    }

    /* Dropdown container için stil - icon butonu ve dropdown için */
    .gjs-rte-action .dropdown-container {
        position: relative !important;
        display: inline-block !important;
    }

    .gjs-rte-action .dropdown-toggle {
        background: transparent !important;
        border: none !important;
        color: white !important;
        cursor: pointer !important;
        font-size: 16px !important;
        padding: 0 !important;
        display: flex !important;
        align-items: center !important;
        gap: 4px !important;
    }

    .gjs-rte-action .dropdown-menu {
        display: none !important;
        position: absolute !important;
        top: 100% !important;
        left: 0 !important;
        margin-top: 4px !important;
        background-color: #2c3e50 !important;
        border: 1px solid #444 !important;
        border-radius: 4px !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3) !important;
        z-index: 10001 !important;
        min-width: 180px !important;
        max-height: 300px !important;
        overflow-y: auto !important;
    }

    .gjs-rte-action .dropdown-menu.show {
        display: block !important;
    }

    .gjs-rte-action .dropdown-item {
        padding: 8px 12px !important;
        color: white !important;
        cursor: pointer !important;
        font-size: 13px !important;
        transition: background-color 0.2s ease !important;
        border: none !important;
        background: transparent !important;
        text-align: left !important;
        width: 100% !important;
        display: block !important;
    }

    .gjs-rte-action .dropdown-item:hover {
        background-color: #3498db !important;
    }
    
    /* Renk seçici için kompakt stil */
    .gjs-rte-action input[type="color"] {
        width: 32px !important;
        height: 32px !important;
        border: none !important;
        border-radius: 4px !important;
        cursor: pointer !important;
        padding: 0 !important;
        background: transparent !important;
    }

    /* Toolbar */
    .gjs-toolbar {
        background-color: rgba(52, 73, 94, 0.95) !important;
        border-radius: 4px !important;
    }
    
    .gjs-toolbar-item {
        color: white !important;
    }
    
    .gjs-toolbar-item:hover {
        background-color: #3498db !important;
    }

    /* Üst Toolbar */
    .designer-toolbar { 
        background: #fff; 
        padding: 10px 20px; 
        border-bottom: 1px solid #e3e6f0; 
        z-index: 10; 
        position: relative; 
    }

    /* GrapesJS varsayılan panellerini gizle */
    .gjs-pn-panels {
        display: none !important;
    }
    
    .gjs-pn-views-container {
        display: none !important;
    }

    /* Canvas scroll düzeltmesi */
    .gjs-cv-canvas__frames {
        overflow-y: auto !important;
    }
    
    /* Panel içerik scrollbar stili */
    .panel-content::-webkit-scrollbar {
        width: 8px;
    }
    
    .panel-content::-webkit-scrollbar-track {
        background: #2c3e50;
    }
    
    .panel-content::-webkit-scrollbar-thumb {
        background: #3498db;
        border-radius: 4px;
    }
    
    .panel-content::-webkit-scrollbar-thumb:hover {
        background: #2980b9;
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">
    {{-- ÜST TOOLBAR --}}
    <div class="designer-toolbar d-flex justify-content-between align-items-center">
        <div>
            <h6 class="text-primary fw-bold mb-0">
                <i class="fas fa-magic me-2"></i>TEKLİF TASARIM MERKEZİ 
                <span class="badge bg-light text-muted border ms-2">{{ $template->name ?? 'Yeni Tasarım' }}</span>
            </h6>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-secondary" id="btn-preview">
                <i class="fas fa-eye me-1"></i> ÖNİZLE
            </button>
            <button class="btn btn-sm btn-outline-primary" id="btn-desktop">
                <i class="fas fa-desktop me-1"></i> MASAÜSTÜ
            </button>
            <button class="btn btn-sm btn-outline-primary" id="btn-tablet">
                <i class="fas fa-tablet-alt me-1"></i> TABLET
            </button>
            <button class="btn btn-sm btn-outline-primary" id="btn-mobile">
                <i class="fas fa-mobile-alt me-1"></i> MOBİL
            </button>
            <div class="vr"></div>
            <button class="btn btn-sm btn-outline-danger" id="btn-clear">
                <i class="fas fa-eraser me-1"></i> TEMİZLE
            </button>
            <div class="vr"></div>
            <a href="{{ route('admin.offer-templates.index') }}" class="btn btn-sm btn-light border px-3">
                <i class="fas fa-times me-1"></i> VAZGEÇ
            </a>
            <button class="btn btn-sm btn-success fw-bold px-4 shadow-sm" id="save-template">
                <i class="fas fa-save me-1"></i> TASARIMI KAYDET
            </button>
        </div>
    </div>

    {{-- Yeni düzen: Canvas sol tarafta, paneller sağ tarafta --}}
    <div class="editor-wrapper">
        {{-- Canvas Alanı --}}
        <div class="canvas-area">
            {{-- #gjs divini boşalttık, içeriği JavaScript ile yükleyeceğiz --}}
            <div id="gjs"></div>
        </div>

        {{-- Sağ Panel --}}
        <div class="right-panel-wrapper">
            <div class="panel-tabs">
                <button class="panel-tab active" data-panel="blocks">
                    <i class="fas fa-th-large"></i>
                    <span>Bloklar</span>
                </button>
                <button class="panel-tab" data-panel="layers">
                    <i class="fas fa-layer-group"></i>
                    <span>Katmanlar</span>
                </button>
                <button class="panel-tab" data-panel="styles">
                    <i class="fas fa-paint-brush"></i>
                    <span>Stiller</span>
                </button>
                <button class="panel-tab" data-panel="traits">
                    <i class="fas fa-cog"></i>
                    <span>Ayarlar</span>
                </button>
            </div>
            <div class="panel-content">
                <div class="blocks-container active"></div>
                <div class="layers-container"></div>
                <div class="styles-container"></div>
                <div class="traits-container"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/grapesjs"></script>
<script src="https://unpkg.com/grapesjs-preset-webpage"></script>
<script src="https://unpkg.com/grapesjs-blocks-basic"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
    console.log('[v0] GrapesJS başlatılıyor...');
    
    {{-- Veritabanındaki HTML ve CSS'i güvenli bir şekilde JavaScript değişkenlerine aktar --}}
    const templateHtmlContent = @json($template->html_content ?? '<div style="padding: 50px; font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
                <table style="width: 100%; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px;">
                    <tr>
                        <td style="vertical-align: top;">
                            <h1 style="margin:0; font-size: 28px; color: #2c3e50;">TEKLİF FORMU</h1>
                            <small style="color: #7f8c8d;">Referans: {offer_no}</small>
                        </td>
                        <td style="text-align: right; vertical-align: top;">
                            <img src="https://via.placeholder.com/150x50?text=LOGO" style="width: 150px; height: auto;">
                        </td>
                    </tr>
                </table>
                <p style="margin-bottom: 15px;">Sayın <strong>{customer_name}</strong>,</p>
                <p style="margin-bottom: 20px;">İlgili talebinize istinaden hazırladığımız teklif detayları aşağıda yer almaktadır.</p>
                <p style="color: #7f8c8d; font-size: 14px; margin-top: 50px;">Bu alanı düzenlemek için tıklayın veya sağ panelden yeni bloklar ekleyin.</p>
            </div>');
    
    const templateCssContent = @json($template->css_content ?? '');
    
    console.log('[v0] HTML içeriği yüklendi:', templateHtmlContent ? 'Mevcut' : 'Varsayılan');
    console.log('[v0] CSS içeriği yüklendi:', templateCssContent ? 'Mevcut (' + templateCssContent.length + ' karakter)' : 'Yok');
    
    let editor;

    try {
        editor = grapesjs.init({
            container: '#gjs',
            fromElement: false, // fromElement false yaptık çünkü içeriği manuel yükleyeceğiz
            height: '100%',
            width: 'auto',
            storageManager: false,
            allowScripts: 1,
            
            assetManager: {
                upload: false,
                uploadText: 'Resim yüklemek için dosyayı sürükleyin veya tıklayın',
                addBtnText: 'Resim Ekle',
                modalTitle: 'Resim Seç',
                multiUpload: true
            },
            
            plugins: [
                'gjs-preset-webpage',
                'gjs-blocks-basic'
            ],
            pluginsOpts: {
                'gjs-preset-webpage': {
                    modalImportTitle: 'HTML Kodunu Yapıştır',
                    modalImportLabel: '<div style="margin-bottom: 10px; font-size: 13px;">HTML kodunuzu buraya yapıştırın</div>',
                    modalImportContent: function(editor) {
                        return editor.getHtml();
                    },
                    textCleanCanvas: 'Tüm içeriği silmek istediğinize emin misiniz?',
                    showStylesOnChange: 1,
                    useCustomTheme: 1
                },
                'gjs-blocks-basic': {}
            },

            rte: {
                actions: ['bold', 'italic', 'underline', 'strikethrough', 'fontSize', 'fontColor', 'link', 'wrap']
            },

            canvas: {
                styles: [],
                scripts: []
            },

            panels: { defaults: [] },

            layerManager: {
                appendTo: '.layers-container'
            },

            styleManager: {
                appendTo: '.styles-container',
                sectors: [
                    {
                        name: 'Boyutlar',
                        open: false,
                        buildProps: ['width', 'min-height', 'padding', 'margin'],
                        properties: [
                            {
                                type: 'integer',
                                name: 'Genişlik',
                                property: 'width',
                                units: ['px', '%', 'em', 'rem', 'vw'],
                                defaults: 'auto'
                            },
                            {
                                property: 'min-height',
                                type: 'integer',
                                name: 'Min Yükseklik',
                                units: ['px', '%', 'em', 'rem', 'vh']
                            },
                            {
                                property: 'padding',
                                name: 'İç Boşluk',
                                properties: [
                                    { name: 'Üst', property: 'padding-top' },
                                    { name: 'Sağ', property: 'padding-right' },
                                    { name: 'Alt', property: 'padding-bottom' },
                                    { name: 'Sol', property: 'padding-left' }
                                ]
                            },
                            {
                                property: 'margin',
                                name: 'Dış Boşluk',
                                properties: [
                                    { name: 'Üst', property: 'margin-top' },
                                    { name: 'Sağ', property: 'margin-right' },
                                    { name: 'Alt', property: 'margin-bottom' },
                                    { name: 'Sol', property: 'margin-left' }
                                ]
                            }
                        ]
                    },
                    {
                        name: 'Tipografi',
                        open: false,
                        buildProps: ['font-family', 'font-size', 'font-weight', 'letter-spacing', 'color', 'line-height', 'text-align', 'text-decoration', 'text-transform'],
                        properties: [
                            { name: 'Font', property: 'font-family' },
                            { name: 'Boyut', property: 'font-size' },
                            { name: 'Kalınlık', property: 'font-weight' },
                            { name: 'Renk', property: 'color' },
                            { 
                                name: 'Hizalama', 
                                property: 'text-align',
                                type: 'radio',
                                defaults: 'left',
                                list: [
                                    { value: 'left', name: 'Sol', className: 'fa fa-align-left' },
                                    { value: 'center', name: 'Orta', className: 'fa fa-align-center' },
                                    { value: 'right', name: 'Sağ', className: 'fa fa-align-right' },
                                    { value: 'justify', name: 'İki Yana', className: 'fa fa-align-justify' }
                                ]
                            },
                            { name: 'Satır Yüksekliği', property: 'line-height' },
                            { name: 'Harf Aralığı', property: 'letter-spacing' },
                            { 
                                name: 'Dekorasyon', 
                                property: 'text-decoration',
                                type: 'select',
                                defaults: 'none',
                                list: [
                                    { value: 'none', name: 'Yok' },
                                    { value: 'underline', name: 'Alt Çizgi' },
                                    { value: 'overline', name: 'Üst Çizgi' },
                                    { value: 'line-through', name: 'Üstü Çizili' }
                                ]
                            },
                            { 
                                name: 'Dönüşüm', 
                                property: 'text-transform',
                                type: 'select',
                                defaults: 'none',
                                list: [
                                    { value: 'none', name: 'Normal' },
                                    { value: 'uppercase', name: 'BÜYÜK HARF' },
                                    { value: 'lowercase', name: 'küçük harf' },
                                    { value: 'capitalize', name: 'Her Kelimenin İlk Harfi' }
                                ]
                            }
                        ]
                    },
                    {
                        name: 'Dekorasyon',
                        open: false,
                        buildProps: ['background-color', 'border-radius', 'border', 'box-shadow', 'background'],
                        properties: [
                            { name: 'Arka Plan Rengi', property: 'background-color' },
                            { name: 'Kenarlık Yuvarlaklığı', property: 'border-radius' },
                            { name: 'Kenarlık', property: 'border' },
                            { name: 'Gölge', property: 'box-shadow' }
                        ]
                    },
                    {
                        name: 'Ekstra',
                        open: false,
                        buildProps: ['transition', 'perspective', 'transform'],
                        properties: [
                            { name: 'Geçiş', property: 'transition' },
                            { name: 'Dönüşüm', property: 'transform' }
                        ]
                    }
                ]
            },

            traitManager: {
                appendTo: '.traits-container'
            },

            blockManager: {
                appendTo: '.blocks-container',
                blocks: [
                    {
                        id: 'section',
                        label: '<i class="fa fa-square"></i><div>Bölüm</div>',
                        category: 'Temel',
                        content: '<section style="padding: 40px 20px; background-color: #f5f5f5;"><h2>Yeni Bölüm</h2><p>İçerik buraya...</p></section>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'text',
                        label: '<i class="fa fa-text-height"></i><div>Metin</div>',
                        category: 'Temel',
                        content: '<p style="padding: 10px; margin: 10px 0;">Buraya metninizi yazın</p>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'image',
                        label: '<i class="fa fa-image"></i><div>Resim</div>',
                        category: 'Temel',
                        content: '<img src="data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'350\' height=\'250\'%3E%3Crect fill=\'%23ddd\' width=\'350\' height=\'250\'/%3E%3Ctext fill=\'rgba(0,0,0,0.5)\' font-family=\'sans-serif\' font-size=\'30\' dy=\'10.5\' font-weight=\'bold\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\'%3ERESİM%3C/text%3E%3C/svg%3E" style="max-width: 100%; height: auto; display: block;"/>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'link',
                        label: '<i class="fa fa-link"></i><div>Link</div>',
                        category: 'Temel',
                        content: '<a href="#" style="color: #3498db; text-decoration: none;">Link</a>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'table',
                        label: '<i class="fa fa-table"></i><div>Tablo</div>',
                        category: 'Temel',
                        content: `<table data-gjs-editable="true" style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                            <thead>
                                <tr style="background-color: #f8f9fa;">
                                    <th data-gjs-type="text" data-gjs-editable="true" style="border: 1px solid #dee2e6; padding: 12px; text-align: left;">Başlık 1</th>
                                    <th data-gjs-type="text" data-gjs-editable="true" style="border: 1px solid #dee2e6; padding: 12px; text-align: left;">Başlık 2</th>
                                    <th data-gjs-type="text" data-gjs-editable="true" style="border: 1px solid #dee2e6; padding: 12px; text-align: left;">Başlık 3</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td data-gjs-type="text" data-gjs-editable="true" style="border: 1px solid #dee2e6; padding: 10px;">Veri 1</td>
                                    <td data-gjs-type="text" data-gjs-editable="true" style="border: 1px solid #dee2e6; padding: 10px;">Veri 2</td>
                                    <td data-gjs-type="text" data-gjs-editable="true" style="border: 1px solid #dee2e6; padding: 10px;">Veri 3</td>
                                </tr>
                                <tr>
                                    <td data-gjs-type="text" data-gjs-editable="true" style="border: 1px solid #dee2e6; padding: 10px;">Veri 4</td>
                                    <td data-gjs-type="text" data-gjs-editable="true" style="border: 1px solid #dee2e6; padding: 10px;">Veri 5</td>
                                    <td data-gjs-type="text" data-gjs-editable="true" style="border: 1px solid #dee2e6; padding: 10px;">Veri 6</td>
                                </tr>
                            </tbody>
                        </table>`,
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'html-code',
                        label: '<i class="fa fa-code"></i><div>HTML Kod</div>',
                        category: 'Temel',
                        content: `<div style="padding: 20px; border: 2px dashed #ccc; background-color: #f9f9f9; font-family: monospace;">
                            <p style="margin: 0; color: #666;">HTML kodunuzu buraya yapıştırın</p>
                            <p style="margin: 5px 0 0 0; font-size: 12px; color: #999;">Bu bloğu seçip sağdaki stil panelinden düzenleyebilirsiniz</p>
                        </div>`,
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'video',
                        label: '<i class="fa fa-video"></i><div>Video</div>',
                        category: 'Medya',
                        content: { type: 'video' },
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'map',
                        label: '<i class="fa fa-map"></i><div>Harita</div>',
                        category: 'Medya',
                        content: { type: 'map' },
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'customer-name',
                        label: '<i class="fa fa-user"></i><div>Müşteri Adı</div>',
                        category: 'ERP Verileri - Müşteri',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e8f4f8; border: 1px dashed #3498db; border-radius: 3px; font-weight: 600;">{customer_name}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'customer-address1',
                        label: '<i class="fa fa-map-marker-alt"></i><div>Adres 1</div>',
                        category: 'ERP Verileri - Müşteri',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e8f4f8; border: 1px dashed #3498db; border-radius: 3px;">{customer_address1}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'customer-address2',
                        label: '<i class="fa fa-map-marker"></i><div>Adres 2</div>',
                        category: 'ERP Verileri - Müşteri',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e8f4f8; border: 1px dashed #3498db; border-radius: 3px;">{customer_address2}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'customer-country',
                        label: '<i class="fa fa-globe"></i><div>Ülke</div>',
                        category: 'ERP Verileri - Müşteri',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e8f4f8; border: 1px dashed #3498db; border-radius: 3px;">{customer_country}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'customer-city',
                        label: '<i class="fa fa-city"></i><div>Şehir</div>',
                        category: 'ERP Verileri - Müşteri',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e8f4f8; border: 1px dashed #3498db; border-radius: 3px;">{customer_city}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'customer-district',
                        label: '<i class="fa fa-building"></i><div>İlçe</div>',
                        category: 'ERP Verileri - Müşteri',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e8f4f8; border: 1px dashed #3498db; border-radius: 3px;">{customer_district}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'customer-email',
                        label: '<i class="fa fa-envelope"></i><div>Email</div>',
                        category: 'ERP Verileri - Müşteri',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e8f4f8; border: 1px dashed #3498db; border-radius: 3px;">{customer_email}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'customer-tax-office',
                        label: '<i class="fa fa-landmark"></i><div>Vergi Dairesi</div>',
                        category: 'ERP Verileri - Müşteri',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e8f4f8; border: 1px dashed #3498db; border-radius: 3px;">{customer_tax_office}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'customer-tax-number',
                        label: '<i class="fa fa-receipt"></i><div>Vergi No</div>',
                        category: 'ERP Verileri - Müşteri',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e8f4f8; border: 1px dashed #3498db; border-radius: 3px;">{customer_tax_number}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'contact-full-name',
                        label: '<i class="fa fa-user-circle"></i><div>İrtibat Adı</div>',
                        category: 'ERP Verileri - İrtibat',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #fff0e6; border: 1px dashed #e67e22; border-radius: 3px; font-weight: 600;">{contact_full_name}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'contact-email',
                        label: '<i class="fa fa-at"></i><div>İrtibat Email</div>',
                        category: 'ERP Verileri - İrtibat',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #fff0e6; border: 1px dashed #e67e22; border-radius: 3px;">{contact_email}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'offer-no',
                        label: '<i class="fa fa-hashtag"></i><div>Teklif No</div>',
                        category: 'ERP Verileri - Teklif',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #fff3cd; border: 1px dashed #f39c12; border-radius: 3px; font-weight: 600;">{offer_no}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'offer-date',
                        label: '<i class="fa fa-calendar"></i><div>Teklif Tarihi</div>',
                        category: 'ERP Verileri - Teklif',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #fff3cd; border: 1px dashed #f39c12; border-radius: 3px;">{offer_date}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'offer-valid-until',
                        label: '<i class="fa fa-calendar-check"></i><div>Geçerlilik</div>',
                        category: 'ERP Verileri - Teklif',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #fff3cd; border: 1px dashed #f39c12; border-radius: 3px;">{offer_valid_until}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'offer-reminder-date',
                        label: '<i class="fa fa-bell"></i><div>Hatırlatma Tarihi</div>',
                        category: 'ERP Verileri - Teklif',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #fff3cd; border: 1px dashed #f39c12; border-radius: 3px;">{offer_reminder_date}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'offer-payment-method',
                        label: '<i class="fa fa-credit-card"></i><div>Ödeme Yöntemi</div>',
                        category: 'ERP Verileri - Teklif',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #fff3cd; border: 1px dashed #f39c12; border-radius: 3px;">{offer_payment_method}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'offer-subtotal',
                        label: '<i class="fa fa-calculator"></i><div>Ara Toplam</div>',
                        category: 'ERP Verileri - Teklif',
                        content: '<div style="text-align: right; padding: 10px; font-size: 15px;"><strong>Ara Toplam:</strong> <span style="padding: 5px 10px; background-color: #d5f4e6; border: 1px dashed #27ae60; border-radius: 3px; font-weight: 600;">{offer_subtotal}</span></div>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'offer-tax-total',
                        label: '<i class="fa fa-percent"></i><div>KDV Toplamı</div>',
                        category: 'ERP Verileri - Teklif',
                        content: '<div style="text-align: right; padding: 10px; font-size: 15px;"><strong>KDV:</strong> <span style="padding: 5px 10px; background-color: #fce4ec; border: 1px dashed #e91e63; border-radius: 3px;">{offer_tax_total}</span></div>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'offer-grand-total',
                        label: '<i class="fa fa-money-bill-wave"></i><div>Genel Toplam</div>',
                        category: 'ERP Verileri - Teklif',
                        content: '<div style="text-align: right; padding: 15px; margin-top: 10px; background-color: #f8f9fa; border-top: 2px solid #2c3e50; font-size: 18px;"><strong>GENEL TOPLAM:</strong> <span style="padding: 8px 15px; background-color: #d5f4e6; border: 2px solid #27ae60; border-radius: 4px; font-weight: 700; font-size: 20px; color: #27ae60;">{offer_grand_total}</span></div>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'offer-created-by',
                        label: '<i class="fa fa-user-tie"></i><div>Oluşturan</div>',
                        category: 'ERP Verileri - Teklif',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #fff3cd; border: 1px dashed #f39c12; border-radius: 3px; font-style: italic;">{offer_created_by}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'scope-name',
                        label: '<i class="fa fa-tag"></i><div>Parametre Adı</div>',
                        category: 'ERP Verileri - Parametreler',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e3f2fd; border: 1px dashed #2196f3; border-radius: 3px;">{scope_name}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'scope-analysis-methods',
                        label: '<i class="fa fa-flask"></i><div>Analiz Yöntemleri</div>',
                        category: 'ERP Verileri - Parametreler',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e3f2fd; border: 1px dashed #2196f3; border-radius: 3px;">{scope_analysis_methods}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'scope-analysis-techniques',
                        label: '<i class="fa fa-microscope"></i><div>Analiz Teknikleri</div>',
                        category: 'ERP Verileri - Parametreler',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #e3f2fd; border: 1px dashed #2196f3; border-radius: 3px;">{scope_analysis_techniques}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'user-name',
                        label: '<i class="fa fa-id-card"></i><div>Kullanıcı Adı</div>',
                        category: 'ERP Verileri - Kullanıcı',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #f3e5f5; border: 1px dashed #9c27b0; border-radius: 3px; font-weight: 600;">{user_name}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'user-email',
                        label: '<i class="fa fa-envelope-open"></i><div>Kullanıcı Email</div>',
                        category: 'ERP Verileri - Kullanıcı',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #f3e5f5; border: 1px dashed #9c27b0; border-radius: 3px;">{user_email}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'user-mobile-phone',
                        label: '<i class="fa fa-mobile-alt"></i><div>Kullanıcı Tel</div>',
                        category: 'ERP Verileri - Kullanıcı',
                        content: '<span data-gjs-type="text" style="display: inline-block; padding: 5px 10px; background-color: #f3e5f5; border: 1px dashed #9c27b0; border-radius: 3px;">{user_mobile_phone}</span>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: 'items-table',
                        label: '<i class="fa fa-table"></i><div>Ürün Tablosu</div>',
                        category: 'ERP Verileri - Tablo',
                        content: `
                            <table style="width:100%; border-collapse: collapse; border: 1px solid #ddd; margin: 20px 0; background-color: white;">
                                <thead>
                                    <tr style="background-color: #34495e; color: white; font-size: 13px; font-weight: 600;">
                                        <th style="padding: 12px; border: 1px solid #ddd; text-align: left;">Analiz/Parametre</th>
                                        <th style="padding: 12px; border: 1px solid #ddd; text-align: center;">Miktar</th>
                                        <th style="padding: 12px; border: 1px solid #ddd; text-align: right;">Birim Fiyat</th>
                                        <th style="padding: 12px; border: 1px solid #ddd; text-align: right;">Toplam</th>
                                    </tr>
                                </thead>
                                <tbody style="background-color: #f9f9f9;">
                                    <tr>
                                        <td colspan="4" style="padding: 12px; border: 1px solid #ddd; text-align: center; color: #7f8c8d; font-style: italic;">{item_rows}</td>
                                    </tr>
                                </tbody>
                            </table>`,
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: '2-column',
                        label: '<i class="fa fa-columns"></i><div>2 Sütun</div>',
                        category: 'Düzen',
                        content: '<div style="display: flex; justify-content: space-between; gap: 20px;"><div style="flex: 1; padding: 20px; background-color: #ecf0f1; min-height: 100px;">Sütun 1</div><div style="flex: 1; padding: 20px; background-color: #ecf0f1; min-height: 100px;">Sütun 2</div></div>',
                        attributes: { class: 'gjs-block' }
                    },
                    {
                        id: '3-column',
                        label: '<i class="fa fa-th"></i><div>3 Sütun</div>',
                        category: 'Düzen',
                        content: '<div style="display: flex; justify-content: space-between; gap: 15px;"><div style="flex: 1; padding: 20px; background-color: #ecf0f1; min-height: 100px;">Sütun 1</div><div style="flex: 1; padding: 20px; background-color: #ecf0f1; min-height: 100px;">Sütun 2</div><div style="flex: 1; padding: 20px; background-color: #ecf0f1; min-height: 100px;">Sütun 3</div></div>',
                        attributes: { class: 'gjs-block' }
                    }
                ]
            },

            deviceManager: {
                devices: [
                    {
                        id: 'desktop',
                        name: 'Desktop',
                        width: ''
                    },
                    {
                        id: 'tablet',
                        name: 'Tablet',
                        width: '768px',
                        widthMedia: '992px'
                    },
                    {
                        id: 'mobile',
                        name: 'Mobile',
                        width: '375px',
                        widthMedia: '768px'
                    }
                ]
            },

            assetManager: {
                upload: '{{ route("admin.offer-templates.upload-asset") }}',
                params: { _token: '{{ csrf_token() }}' },
                uploadName: 'files',
                multiUpload: true,
                autoAdd: true
            }
        });

        editor.on('load', function() {
            console.log('[v0] Editör yüklendi, içerik aktarılıyor...');
            
            // HTML içeriğini yükle
            if (templateHtmlContent) {
                editor.setComponents(templateHtmlContent);
                console.log('[v0] HTML içeriği yüklendi');
            }
            
            // CSS içeriğini yükle
            if (templateCssContent) {
                editor.setStyle(templateCssContent);
                console.log('[v0] CSS stilleri yüklendi:', templateCssContent.length, 'karakter');
            }
            
            console.log('[v0] Tasarım başarıyla yüklendi');
            
            // Tablo seçildiğinde özel toolbar göster
            editor.on('component:selected', function(component) {
                const type = component.get('type');
                const tagName = component.get('tagName');
                
                if (tagName === 'table' || tagName === 'tbody' || tagName === 'thead' || tagName === 'tr' || tagName === 'td' || tagName === 'th') {
                    console.log('[v0] Tablo elementi seçildi:', tagName);
                    
                    // Tablo için traits (ayarlar) ekle
                    if (tagName === 'tr') {
                        component.set({
                            traits: [
                                {
                                    type: 'button',
                                    label: 'Üste Satır Ekle',
                                    name: 'add-row-above',
                                    text: '↑ Satır Ekle',
                                    full: true,
                                    command: function(editor) {
                                        const selected = editor.getSelected();
                                        const tr = selected.closestType('tr');
                                        if (tr) {
                                            const newRow = tr.clone();
                                            tr.parent().append(newRow, { at: tr.index() });
                                        }
                                    }
                                },
                                {
                                    type: 'button',
                                    label: 'Alta Satır Ekle',
                                    name: 'add-row-below',
                                    text: '↓ Satır Ekle',
                                    full: true,
                                    command: function(editor) {
                                        const selected = editor.getSelected();
                                        const tr = selected.closestType('tr');
                                        if (tr) {
                                            const newRow = tr.clone();
                                            tr.parent().append(newRow, { at: tr.index() + 1 });
                                        }
                                    }
                                },
                                {
                                    type: 'button',
                                    label: 'Satırı Sil',
                                    name: 'delete-row',
                                    text: '✕ Satırı Sil',
                                    full: true,
                                    command: function(editor) {
                                        const selected = editor.getSelected();
                                        const tr = selected.closestType('tr');
                                        if (tr) {
                                            tr.remove();
                                        }
                                    }
                                }
                            ]
                        });
                    }
                    
                    if (tagName === 'td' || tagName === 'th') {
                        component.set({
                            traits: [
                                {
                                    type: 'button',
                                    label: 'Sola Sütun Ekle',
                                    name: 'add-col-left',
                                    text: '← Sütun Ekle',
                                    full: true,
                                    command: function(editor) {
                                        const selected = editor.getSelected();
                                        const cellIndex = selected.index();
                                        const table = selected.closestType('table');
                                        
                                        if (table) {
                                            const rows = table.find('tr');
                                            rows.forEach(row => {
                                                const cells = row.components();
                                                const cell = cells.at(cellIndex);
                                                if (cell) {
                                                    const newCell = cell.clone();
                                                    newCell.components('');
                                                    row.append(newCell, { at: cellIndex });
                                                }
                                            });
                                        }
                                    }
                                },
                                {
                                    type: 'button',
                                    label: 'Sağa Sütun Ekle',
                                    name: 'add-col-right',
                                    text: '→ Sütun Ekle',
                                    full: true,
                                    command: function(editor) {
                                        const selected = editor.getSelected();
                                        const cellIndex = selected.index();
                                        const table = selected.closestType('table');
                                        
                                        if (table) {
                                            const rows = table.find('tr');
                                            rows.forEach(row => {
                                                const cells = row.components();
                                                const cell = cells.at(cellIndex);
                                                if (cell) {
                                                    const newCell = cell.clone();
                                                    newCell.components('');
                                                    row.append(newCell, { at: cellIndex + 1 });
                                                }
                                            });
                                        }
                                    }
                                },
                                {
                                    type: 'button',
                                    label: 'Sütunu Sil',
                                    name: 'delete-col',
                                    text: '✕ Sütunu Sil',
                                    full: true,
                                    command: function(editor) {
                                        const selected = editor.getSelected();
                                        const cellIndex = selected.index();
                                        const table = selected.closestType('table');
                                        
                                        if (table) {
                                            const rows = table.find('tr');
                                            rows.forEach(row => {
                                                const cells = row.components();
                                                const cell = cells.at(cellIndex);
                                                if (cell) {
                                                    cell.remove();
                                                }
                                            });
                                        }
                                    }
                                }
                            ]
                        });
                    }
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function () {
            editor.RichTextEditor.remove('fontSize');
            editor.RichTextEditor.remove('fontColor');
            editor.RichTextEditor.remove('wrap');

            editor.RichTextEditor.add('fontSize', {
                icon: `<div class="dropdown-container">
                    <button class="dropdown-toggle" type="button">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M9 4v3h5v12h3V7h5V4H9zm-6 8h3v7h3v-7h3V9H3v3z"/>
                        </svg>
                        <span style="font-size: 10px;">▼</span>
                    </button>
                    <div class="dropdown-menu">
                        <button class="dropdown-item" data-value="12px">12px - Çok Küçük</button>
                        <button class="dropdown-item" data-value="14px">14px - Küçük</button>
                        <button class="dropdown-item" data-value="16px">16px - Normal</button>
                        <button class="dropdown-item" data-value="18px">18px - Orta</button>
                        <button class="dropdown-item" data-value="20px">20px - Büyük</button>
                        <button class="dropdown-item" data-value="24px">24px - Çok Büyük</button>
                        <button class="dropdown-item" data-value="28px">28px - Dev</button>
                        <button class="dropdown-item" data-value="32px">32px - Kocaman</button>
                    </div>
                </div>`,
                attributes: { title: 'Font Boyutu' },
                result: (rte, action) => {
                    const toggle = action.btn.querySelector('.dropdown-toggle');
                    const menu = action.btn.querySelector('.dropdown-menu');
                    const items = action.btn.querySelectorAll('.dropdown-item');

                    toggle.addEventListener('click', (e) => {
                        e.stopPropagation();
                        menu.classList.toggle('show');
                    });

                    items.forEach(item => {
                        item.addEventListener('click', (e) => {
                            e.stopPropagation();
                            const value = item.getAttribute('data-value');
                            rte.exec('fontSize', value);
                            menu.classList.remove('show');
                        });
                    });

                    document.addEventListener('click', () => {
                        menu.classList.remove('show');
                    });
                }
            });

            editor.RichTextEditor.add('fontColor', {
                icon: '<input type="color" value="#333333"/>',
                attributes: { title: 'Metin Rengi' },
                result: (rte, action) => {
                    const colorInput = action.btn.querySelector('input');
                    colorInput.addEventListener('input', (e) => {
                        rte.exec('foreColor', e.target.value);
                    });
                },
                update: (rte, action) => {
                    const color = rte.doc.queryCommandValue('foreColor');
                    if (color && color !== 'transparent') {
                        action.btn.querySelector('input').value = color;
                    }
                }
            });

            editor.RichTextEditor.add('wrap', {
                icon: `<div class="dropdown-container">
                    <button class="dropdown-toggle" type="button">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M5 4v3h5.5v12h3V7H19V4H5z"/>
                        </svg>
                        <span style="font-size: 10px;">▼</span>
                    </button>
                    <div class="dropdown-menu">
                        <button class="dropdown-item" data-value="p">Normal Paragraf</button>
                        <button class="dropdown-item" data-value="h1">Başlık 1 (En Büyük)</button>
                        <button class="dropdown-item" data-value="h2">Başlık 2</button>
                        <button class="dropdown-item" data-value="h3">Başlık 3</button>
                        <button class="dropdown-item" data-value="h4">Başlık 4</button>
                        <button class="dropdown-item" data-value="h5">Başlık 5</button>
                        <button class="dropdown-item" data-value="h6">Başlık 6 (En Küçük)</button>
                    </div>
                </div>`,
                attributes: { title: 'Etiket Türü' },
                result: (rte, action) => {
                    const toggle = action.btn.querySelector('.dropdown-toggle');
                    const menu = action.btn.querySelector('.dropdown-menu');
                    const items = action.btn.querySelectorAll('.dropdown-item');

                    toggle.addEventListener('click', (e) => {
                        e.stopPropagation();
                        menu.classList.toggle('show');
                    });

                    items.forEach(item => {
                        item.addEventListener('click', (e) => {
                            e.stopPropagation();
                            const value = item.getAttribute('data-value');
                            rte.exec('formatBlock', value);
                            menu.classList.remove('show');
                        });
                    });

                    document.addEventListener('click', () => {
                        menu.classList.remove('show');
                    });
                }
            });
        });

        console.log('[v0] GrapesJS başarıyla başlatıldı');

        document.querySelectorAll('.panel-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                const panelName = this.getAttribute('data-panel');
                
                // Tüm tabları pasif yap
                document.querySelectorAll('.panel-tab').forEach(t => t.classList.remove('active'));
                // Tıklanan tabı aktif yap
                this.classList.add('active');
                
                // Tüm panel içeriklerini gizle
                document.querySelectorAll('.blocks-container, .layers-container, .styles-container, .traits-container')
                    .forEach(p => p.classList.remove('active'));
                
                // Seçili paneli göster
                document.querySelector(`.${panelName}-container`).classList.add('active');
            });
        });

        document.getElementById('btn-preview').onclick = () => {
            editor.runCommand('preview');
        };

        document.getElementById('btn-desktop').onclick = () => {
            editor.setDevice('Desktop');
        };

        document.getElementById('btn-tablet').onclick = () => {
            editor.setDevice('Tablet');
        };

        document.getElementById('btn-mobile').onclick = () => {
            editor.setDevice('Mobile');
        };

        document.getElementById('btn-clear').onclick = () => {
            if(confirm('Tüm içeriği silmek istediğinize emin misiniz?')) {
                editor.DomComponents.clear();
                editor.CssComposer.clear();
                toastr.info('Canvas temizlendi');
            }
        };

    } catch (e) {
        console.error("[v0] GrapesJS başlatılamadı:", e);
        toastr.error('Editör başlatılırken bir hata oluştu: ' + e.message);
    }

    document.getElementById('save-template').onclick = () => {
        const btn = document.getElementById('save-template');
        const html = editor.getHtml();
        const css = editor.getCss();
        const templateName = "{{ $template->name ?? '' }}" || prompt("Şablon Adı:", "Yeni Teklif Şablonu");
        
        if(!templateName) {
            toastr.warning('Şablon adı gereklidir');
            return;
        }

        console.log('[v0] Kaydedilecek HTML uzunluğu:', html.length);
        console.log('[v0] Kaydedilecek CSS uzunluğu:', css.length);

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> KAYDEDİLİYOR...';

        let url = '{{ isset($template->id) ? route("admin.offer-templates.update", $template->id) : route("admin.offer-templates.store") }}';
        let method = '{{ isset($template->id) ? "PUT" : "POST" }}';

        axios({
            method: method,
            url: url,
            data: {
                name: templateName,
                html_content: html,
                css_content: css,
                _token: '{{ csrf_token() }}'
            }
        }).then(res => {
            console.log('[v0] Tasarım kaydedildi:', res.data);
            toastr.success('Tasarım başarıyla kaydedildi.');
            setTimeout(() => window.location.href = "{{ route('admin.offer-templates.index') }}", 1500);
        }).catch(err => {
            console.error('[v0] Kaydetme hatası:', err);
            toastr.error('Bir hata oluştu: ' + (err.response?.data?.message || err.message));
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save me-1"></i> TASARIMI KAYDET';
        });
    };
</script>

@endpush
