<?php

namespace Modules\Sales\Http\Controllers; // YENİ NAMESPACE

use App\Http\Controllers\Controller;
use Modules\Sales\Models\OfferTemplate;
use Modules\Sales\Models\Offer;
use Modules\Sales\Support\BranchAuthorization;

use App\Services\OdtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

use Symfony\Component\Process\Process; 

class OfferTemplateController extends Controller
{
    use BranchAuthorization;


    // Listeleme
        public function index()
    {
        $this->authorizeBranchAction('offer_templates', 'view_level');
        $templates = OfferTemplate::latest()->paginate(10);
        return view('sales::offer_templates.index', compact('templates')); // YENİ VİEW YOLU
    }

    // Oluşturma Sayfası
        public function create()
    {
        $this->authorizeBranchAction('offer_templates', 'create_level');
        return view('sales::offer_templates.create'); // YENİ VİEW YOLU
    }

        public function edit($id)
    {
        $template = OfferTemplate::findOrFail($id);
        $this->authorizeBranchAction('offer_templates', 'view_level', $template);
        return view('sales::offer_templates.edit', compact('template'));
    }

    public function update(Request $request, $id)
    {
        $template = OfferTemplate::findOrFail($id);
        $this->authorizeBranchAction('offer_templates', 'update_level', $template);
        $template->update($request->only([
            'name', 'subject', 'content', 'html_content', 'css_content',
            'notes', 'terms', 'is_active'
        ]));
        return response()->json(['success' => true, 'message' => 'Şablon güncellendi.']);
    }

    // Kaydetme İşlemi

        public function store(Request $request)
    {
        $branchId = $this->authorizeBranchAction('offer_templates', 'create_level');
        $request->validate([

            'name' => 'required|string|max:255',
            'odt_file' => 'required|file|mimes:odt', // Sadece ODT
        ]);

        $path = $request->file('odt_file')->store('templates');

        OfferTemplate::create([
            'branch_id' => $branchId,
            'name' => $request->name,
            'file_path' => $path,
            'type' => 'odt',
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('admin.offer-templates.index')
                         ->with('success', 'Şablon başarıyla yüklendi.');
    }

    // Silme İşlemi
    public function destroy($id)
    {
        $template = OfferTemplate::findOrFail($id);
        $this->authorizeBranchAction('offer_templates', 'delete_level', $template);

        if(Storage::exists($template->file_path)) {
            Storage::delete($template->file_path);
        }
        
        $template->delete();

        return redirect()->route('admin.offer-templates.index')
                         ->with('success', 'Şablon silindi.');
    }

        public function show($id)
    {
        $template = OfferTemplate::findOrFail($id);
        $this->authorizeBranchAction('offer_templates', 'view_level', $template);
        return redirect()->route('admin.offer-templates.edit', $template->id);
    }

    public function uploadAsset(Request $request)
    {
        $this->authorizeBranchAction('offer_templates', 'update_level');
        $request->validate([
            'files' => 'required|array',
            'files.*' => 'image|mimes:jpeg,png,jpg,gif,svg,webp|max:4096',
        ]);

        $assets = [];
        foreach ($request->file('files', []) as $file) {
            $path = $file->store('templates/assets', 'public');
            $assets[] = ['src' => Storage::disk('public')->url($path)];
        }

        return response()->json(['data' => $assets]);
    }

    /**
     * ORTAK ODT ÜRETME MERKEZİ

     * Hem ODT indirme hem de PDF dönüştürme işlemleri önce bu fonksiyonu kullanır.
     */
        public function generateOdtDocument($offerId, $templateId)
    {
        // 1. Verileri Çek

        $offer = Offer::with(['customer', 'contact', 'creator', 'items.scopeParameter.scopeType'])->findOrFail($offerId);
                $template = OfferTemplate::findOrFail($templateId);
        $this->authorizeBranchAction('offers', 'view_level', $offer);
        $this->authorizeBranchAction('offer_templates', 'view_level', $template);

        $odt = new OdtService($template->file_path);

        // Alt Kısım Hesaplamaları
        $belgeIndirimi = $offer->document_discount ?? 0;
        $indirimliToplam = $offer->subtotal - $offer->discount_total - $belgeIndirimi;
        $kdvSizGenelToplam = $offer->grand_total - $offer->tax_total;

        // İlişkileri kısa adlarla kullan
        $customer = $offer->customer;
        $contact = $offer->contact;
        $creator = $offer->creator;
        $now = Carbon::now();
        $months = [1=>'Ocak',2=>'Şubat',3=>'Mart',4=>'Nisan',5=>'Mayıs',6=>'Haziran',7=>'Temmuz',8=>'Ağustos',9=>'Eylül',10=>'Ekim',11=>'Kasım',12=>'Aralık'];
        $days = [0=>'Pazar',1=>'Pazartesi',2=>'Salı',3=>'Çarşamba',4=>'Perşembe',5=>'Cuma',6=>'Cumartesi'];
        $date = static fn ($value) => $value ? Carbon::parse($value)->format('d.m.Y') : '-';
        $money = static fn ($value) => number_format((float)($value ?? 0), 2, ',', '.');
        $musteriAdi = $customer->name ?: ($customer->official_title ?: '-');

        // PDF rehberindeki değişkenler ve mevcut eski şablon alias'ları
        $data = [
            // Teklif bilgileri
            'teklif_no' => $offer->offer_no ?? '-',
            'talep_no' => $offer->request_no ?? '-',
            'teklif_tarihi' => $date($offer->offer_date),
            'gecerlilik_tarihi' => $date($offer->valid_until),
            'hatirlatma_tarihi' => $date($offer->reminder_date),
            'teklif_konusu' => $offer->subject ?? '',
            'teklif_durumu' => $offer->status ?? '-',
            'adres_tipi' => $offer->address_type ?? '-',
            'teklif_adresi' => $offer->address ?? '-',
            'aciklama' => $offer->description ?? '',
            'olasilik' => $offer->probability ?? '-',
            'odeme_sekli' => $offer->payment_method ?? 'Peşin',
            'para_birimi' => $offer->currency ?? 'TL',
            // Eski adlar
            'teklif_kapsami' => $offer->scopeType?->name ?? '-',
            'konu' => $offer->subject ?? '',
            'teslimat_adresi' => $offer->address ?? '-',

            // Müşteri bilgileri
            'musteri_kodu' => $customer->customer_code ?? '-',
            'musteri_adi' => $musteriAdi,
            'musteri_resmi_unvan' => $customer->official_title ?? '-',
            'musteri_tipi' => $customer->customer_type ?? '-',
            'musteri_kategori' => $customer->category ?? '-',
            'musteri_sektor' => $customer->sector ?? '-',
            'musteri_ekip' => $customer->team ?? '-',
            'musteri_adres1' => $customer->address1 ?? '-',
            'musteri_adres2' => $customer->address2 ?? '-',
            'musteri_adres' => implode(' ', array_filter([$customer->address1 ?? '', $customer->address2 ?? '', $customer->district ?? '', $customer->city ?? '', $customer->postal_code ?? ''])) ?: '-',
            'musteri_ulke' => $customer->country ?? '-',
            'musteri_il' => $customer->city ?? '-',
            'musteri_ilce' => $customer->district ?? '-',
            'musteri_posta_kodu' => $customer->postal_code ?? '-',
            'musteri_telefon1' => $customer->phone1 ?? '-',
            'musteri_telefon2' => $customer->phone2 ?? '-',
            'musteri_faks' => $customer->fax ?? '-',
            'musteri_cep' => $customer->mobile ?? '-',
            'musteri_email' => $customer->email ?? '-',
            'musteri_email2' => $customer->email2 ?? '-',
            'musteri_web' => $customer->website ?? '-',
            'musteri_vergi_dairesi' => $customer->tax_office ?? '-',
            'musteri_vergi_no' => $customer->tax_number ?? '-',
            'musteri_indirim_orani' => $customer->discount_rate ?? '-',
            'musteri_bakiye' => $money($customer->balance),
            // Eski müşteri adları
            'musteri_telefon' => $customer->mobile ?? $customer->phone1 ?? $contact?->work_phone ?? '-',
            'musteri_tel' => $customer->mobile ?? $customer->phone1 ?? $contact?->work_phone ?? '-',
            'musteri_mail' => $customer->email ?? '-',

            // Kontak bilgileri
            'kontak_adi' => $contact?->full_name ?? '-',
            'kontak_unvan' => $contact?->title ?? '-',
            'kontak_departman' => $contact?->department ?? '-',
            'kontak_is_telefon' => $contact?->work_phone ?? '-',
            'kontak_dahili' => $contact?->extension ?? '-',
            'kontak_cep' => $contact?->mobile_phone ?? '-',
            'kontak_email' => $contact?->email ?? '-',
            'kontak_cinsiyet' => $contact?->gender ?? '-',
            'kontak_karar_durumu' => $contact?->decision_status ?? '-',
            'kontak_iliski_durumu' => $contact?->relationship_status ?? '-',
            'kontak_asistan_adi' => $contact?->assistant_name ?? '-',
            'kontak_asistan_tel' => $contact?->assistant_phone ?? '-',
            // Eski kontak adları
            'ilgili_kisi' => $contact?->full_name ?? '-',
            'ilgili_kisi_unvan' => $contact?->title ?? '-',
            'ilgili_kisi_mail' => $contact?->email ?? '-',

            // Danışman bilgileri
            'danisman_adi' => $offer->consultant_name ?? '-',
            'danisman_1_adi' => $offer->consultant_name ?? '-',
            'danisman_1_iletisim' => $offer->consultant_1_contact ?? '-',
            'danisman_2_adi' => $offer->consultant_2 ?? '-',
            'danisman_2_iletisim' => $offer->consultant_2_contact ?? '-',
            'danisman_notlari' => $offer->consultant_notes ?? '',

            // Finansal toplamlar
            'ara_toplam' => $money($offer->subtotal),
            'indirim_toplam' => $money(($offer->discount_total ?? 0) + $belgeIndirimi),
            'kdv_toplam' => $money($offer->tax_total),
            'genel_toplam' => $money($offer->grand_total),
            'toplam_iskonto' => $money($offer->discount_total),
            'toplam_kdv' => $money($offer->tax_total),
            'indirimli_toplam' => $money($indirimliToplam),
            'kdv_siz_genel_toplam' => $money($kdvSizGenelToplam),
            'belge_indirimi' => $money($belgeIndirimi),
            'toplam_indirim' => $money(($offer->discount_total ?? 0) + $belgeIndirimi),
            'toplam_tutar_birimli' => $money($offer->grand_total) . ' ' . ($offer->currency ?? 'TL'),

            // Personel / kullanıcı bilgileri
            'personel_adi' => $creator?->name ?? 'Sistem',
            'personel_kodu' => $creator?->employee_code ?? $creator?->user_code ?? '-',
            'personel_email' => $creator?->email ?? '-',
            'personel_unvan' => $creator?->title ?? '-',
            'personel_departman' => $creator?->department ?? '-',
            'personel_rol' => $creator?->role ?? '-',
            'personel_ev_tel' => $creator?->home_phone ?? '-',
            'personel_cep' => $creator?->mobile_phone ?? $creator?->phone ?? '-',
            'personel_adres' => $creator?->address ?? '-',
            'personel_tc' => $creator?->tc_no ?? '-',
            'personel_ise_giris' => $date($creator?->hire_date),
            // Eski personel adları
            'hazirlayan_personel' => $creator?->name ?? 'Sistem',
            'hazirlayan_email' => $creator?->email ?? '-',
            'hazirlayan_unvan' => $creator?->title ?? '-',

            // Sistem bilgileri
            'bugun' => $now->format('d.m.Y'),
            'bugun_uzun' => $now->format('d') . ' ' . $months[(int)$now->format('n')] . ' ' . $now->format('Y') . ' ' . $days[$now->dayOfWeek],
            'saat' => $now->format('H:i'),
            'yil' => $now->format('Y'),
            'ay' => $months[(int)$now->format('n')],
        ];

        // 1. Standart Değişkenleri Bas
        foreach ($data as $key => $val) {
            $odt->setVar($key, $val !== null ? (string)$val : '');
        }

        // --- 2. İMZA GÖRSELİ İŞLEME ---
        if ($offer->creator && $offer->creator->signature_stamp) {
            $signaturePath = public_path($offer->creator->signature_stamp);
            if (file_exists($signaturePath)) {
                $odt->setImage('personel_imza', $signaturePath);
            } else {
                $odt->setVar('personel_imza', ''); 
            }
        } else {
            $odt->setVar('personel_imza', ''); 
        }

        // --- B) TABLO DÖNGÜLERİ ---
        if ($offer->items && $offer->items->count() > 0) {
            
            // 1. ÜRÜN / HİZMET TABLOSU
            $priceTableData = $offer->items->map(function($item, $index) {
                $urunAdi = $item->scopeParameter ? $item->scopeParameter->name : ($item->name ?? '-');
                $kapsamTipi = ($item->scopeParameter && $item->scopeParameter->scopeType) ? $item->scopeParameter->scopeType->name : '-';
                $miktar = $item->quantity ?? 1;
                $birimFiyat = $item->unit_price ?? 0;
                $iskontoOrani = $item->discount_rate ?? 0;
                $kdvOrani = $item->tax_rate ?? 0;

                $kdvSizSatirToplam = ($miktar * $birimFiyat) * (1 - ($iskontoOrani / 100));
                $kdvliSatirToplam = $kdvSizSatirToplam + ($kdvSizSatirToplam * ($kdvOrani / 100));

                return [
                    'sira_no'               => $index + 1,
                    'kapsam'                => (string)$kapsamTipi,  
                    't_param'               => (string)$urunAdi, 
                    'kaynak_adi'            => $item->source_name ?? '-',
                    'miktar'                => number_format($miktar, 0, ',', '.'),
                    'birim_fiyat'           => number_format($birimFiyat, 2, ',', '.'),
                    'satir_toplami'         => number_format($item->row_total, 2, ',', '.'), 
                    'iskonto_orani'         => '%' . $iskontoOrani,
                    'kdv_orani'             => '%' . $kdvOrani,
                    'kdv_siz_satir_toplami' => number_format($kdvSizSatirToplam, 2, ',', '.'),
                    'kdvli_satir_toplami'   => number_format($kdvliSatirToplam, 2, ',', '.') 
                ];
            })->toArray();

            $priceMapping = [
                '{sira}'           => 'sira_no',
                '{kapsam_tipi}'    => 'kapsam',  
                '{t_parametre}'    => 't_param', 
                '{kaynak_adi}'     => 'kaynak_adi',
                '{miktar}'         => 'miktar',
                '{birim_fiyat}'    => 'birim_fiyat',
                // Yeni rehber adı; eski tablo düzeni ve ilk mapping anahtarı korunur.
                '{kalem_indirim_orani}' => 'iskonto_orani',
                '{toplam}'         => 'satir_toplami',
                '{iskonto}'        => 'iskonto_orani',
                '{kdv}'            => 'kdv_orani',
                '{kdv_siz_toplam}' => 'kdv_siz_satir_toplami',
                '{kdvli_toplam}'   => 'kdvli_satir_toplami',
            ];
            
            $odt->setRows($priceTableData, $priceMapping);

            // 2. METOT VE STANDART TABLOSU
            $methodTableData = $offer->items->map(function($item, $index) {
                $paramName = $item->scopeParameter ? $item->scopeParameter->name : ($item->name ?? '-');
                $metot    = $item->scopeParameter ? $item->scopeParameter->analysis_methods : '';
                $standart = $item->scopeParameter ? $item->scopeParameter->standard_ref : '';
                $fullMetot = ($metot && $standart) ? $metot . ' (' . $standart . ')' : ($metot . $standart);

                return [
                    'm_sira'  => $index + 1,
                    'm_param' => (string)$paramName, 
                    'm_metot' => empty($fullMetot) ? '-' : (string)$fullMetot
                ];
            })->toArray();

            $methodMapping = [
                '{m_sira}'      => 'm_sira',
                '{m_parametre}' => 'm_param',
                '{m_metot}'     => 'm_metot'
            ];

            $odt->setRows($methodTableData, $methodMapping);
        }

        // Dosyayı kaydet ve tam yolu ile offer objesini döndür
        $file = $odt->save();
        return [
            'file_path' => $file,
            'offer' => $offer
        ];
    }

    /**
     * GERÇEK TEKLİF İNDİRME (ODT FORMATINDA)
     */
    public function downloadProposal($offerId, $templateId)
    {
        try {
            $data = $this->generateOdtDocument($offerId, $templateId);
            $offer = $data['offer'];
            
            // Müşteri unvanını veya adını alıyoruz
            $customerName = $offer->customer->company_name ?: ($offer->customer->name ?: 'Musteri');
            
            // Firma adını Türkçe karakterleri koruyarak "İlk Harfler Büyük" (Title Case) formata çeviriyoruz
            $formattedCustomerName = mb_convert_case(mb_strtolower($customerName, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
            
            // TEHLİKELİ KARAKTERLERİ TEMİZLE (Dosya isminde hata verdiren / ve \ işaretlerini tireye çeviriyoruz)
            $safeCustomerName = str_replace(['/', '\\'], '-', $formattedCustomerName);
            
            // Eğer TK-2026-0005 formatındaki tireleri kaldırıp TK20260005 yapmak isterseniz alt satırı kullanın:
            $cleanOfferNo = str_replace('-', '', $offer->offer_no);
            
            // Çıktı Örn: TK20260005-Akademi Çevre.odt
            $filename = $cleanOfferNo . '-' . $safeCustomerName . '.odt';
            
            return response()->download($data['file_path'], $filename)->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            Log::error('ODT İndirme Hatası: ' . $e->getMessage());
            return back()->with('error', 'Hata: ' . $e->getMessage());
        }
    }

    /**
     * GERÇEK TEKLİF İNDİRME (PDF FORMATINDA)
     */
    public function exportPdf($offerId, $templateId)
    {
        try {
            // 1. Önce arka planda ODT dosyasını hazırla
            $data = $this->generateOdtDocument($offerId, $templateId);
            $odtFilePath = $data['file_path'];
            $offer = $data['offer'];
            
            // ODT'nin bulunduğu klasörü PDF çıktısı için hedef klasör olarak belirle
            $outputDir = dirname($odtFilePath);

            // 2. LibreOffice Process'ini Başlat
            $process = new Process([
                'libreoffice',
                '--headless',
                '--convert-to', 'pdf',
                $odtFilePath,
                '--outdir', $outputDir
            ]);

            $process->setEnv(['HOME' => '/tmp']);
            $process->setTimeout(60);
            $process->mustRun();

            // 3. Dosya Yollarını ve İsimlerini Ayarla
            $pdfFilePath = str_replace('.odt', '.pdf', $odtFilePath);
            
            // Müşteri unvanını al ve "İlk Harfler Büyük" formata çevir
            $customerName = $offer->customer->company_name ?: ($offer->customer->name ?: 'Musteri');
            $formattedCustomerName = mb_convert_case(mb_strtolower($customerName, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
            
            // TEHLİKELİ KARAKTERLERİ TEMİZLE (Dosya isminde hata verdiren / ve \ işaretlerini tireye çeviriyoruz)
            $safeCustomerName = str_replace(['/', '\\'], '-', $formattedCustomerName);
            
            // Teklif numarasındaki tireleri temizle (TK-2026-0005 -> TK20260005)
            $cleanOfferNo = str_replace('-', '', $offer->offer_no);
            
            // Çıktı Örn: TK20260005-Akademi Çevre.pdf (Temizlenmiş müşteri adı kullanılıyor)
            $pdfFilename = $cleanOfferNo . '-' . $safeCustomerName . '.pdf';

            // Temizlik: İşimiz biten orijinal ODT'yi sunucudan siliyoruz
            if (file_exists($odtFilePath)) {
                @unlink($odtFilePath);
            }

            // PDF başarıyla oluştuysa kullanıcıya indir ve sunucudan sil
            if (file_exists($pdfFilePath)) {
                return response()->download($pdfFilePath, $pdfFilename)->deleteFileAfterSend(true);
            }

            throw new \Exception("PDF dosyası oluşturulamadı.");

        } catch (\Exception $e) {
            Log::error('PDF Çevirme Hatası: ' . $e->getMessage());
            return back()->with('error', 'PDF Dönüştürme Hatası: ' . $e->getMessage());
        }
    }

        public function downloadExample($id)
    {
        $this->authorizeBranchAction('offer_templates', 'view_level');
        $latestOffer = Offer::latest()->first();

        if (!$latestOffer) {
            return back()->with('error', 'Sistemde henüz hiç teklif kaydı bulunmuyor.');
        }
        return $this->downloadProposal($latestOffer->id, $id);
    }

        public function downloadRaw($id)
    {
        $template = OfferTemplate::findOrFail($id);
        $this->authorizeBranchAction('offer_templates', 'view_level', $template);

        $path = storage_path('app/' . $template->file_path);

        if (!file_exists($path)) {
            return back()->with('error', 'Orijinal şablon dosyası bulunamadı.');
        }

        // basename() fonksiyonu "revisions/teklif.pdf" içinden sadece "teklif.pdf" kısmını alır.
       return response()->download($path, basename($template->file_path));
    }
}
