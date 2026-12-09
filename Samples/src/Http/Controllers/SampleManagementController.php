<?php

namespace Modules\Samples\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Sample;
use Modules\Sales\Models\Offer;
use App\Models\MeasurementPlan;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Samples\Support\BranchAuthorization;
use Carbon\Carbon;

// QR Kod Kütüphanesi (SVG formatı için)
use SimpleSoftwareIO\QrCode\Facades\QrCode;

// FPDI ve TCPDF (PDF Birleştirme ve Manipülasyon)
use setasign\Fpdi\Tcpdf\Fpdi;

class SampleManagementController extends Controller
{
    use BranchAuthorization;

    /**
     * ISO 17025 Müşteri Körlüğü Kontrolü:
     * Giriş yapan kullanıcı Analist ise veya Müşteri/Teklif görme yetkisi yoksa true döner.
     */
    protected function shouldHideCustomer(): bool
    {
        $user = auth()->user();
        if (!$user) return true;

        // Admin ise her zaman görsün
        if ((method_exists($user, 'isAdmin') && $user->isAdmin()) || (method_exists($user, 'hasRole') && $user->hasRole('admin'))) {
            return false;
        }

        // Rol adı veya kodu analist içeriyorsa gizle
        $roleName = strtolower($user->role ?? '');
        if (str_contains($roleName, 'analist') || str_contains($roleName, 'analyst')) {
            return true;
        }
        if (method_exists($user, 'hasRole') && ($user->hasRole('analyst') || $user->hasRole('analist') || $user->hasRole('Analist'))) {
            return true;
        }

        // Aktif rolünün 'customers' veya 'offers' görüntüleme yetkisi yoksa gizle
        if ($user->active_role_id) {
            $hasCustomerPerm = DB::table('role_permissions')
                ->join('modules', 'role_permissions.module_id', '=', 'modules.id')
                ->where('role_permissions.role_id', $user->active_role_id)
                ->whereIn('modules.module_key', ['customers', 'offers'])
                ->where('role_permissions.view_level', '>', 0)
                ->exists();

            if (!$hasCustomerPerm) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ana Sayfa - Numune Kabul Ekranı (Müşteri Körlüğü + Hız Optimizasyonlu)
     */
    public function index()
    {
        $branchId = $this->authorizeBranchAction('samples', 'view_level');
        $hideCustomer = $this->shouldHideCustomer();
        
        // Geçmiş Kabuller sekmesi için son 150 numune
        // DİKKAT: $hideCustomer true ise müşteri tablosu (customer) hiç yüklenmez, sadece offer_no çekilir!
        $recentSamples = Sample::with([
                'offer' => function($q) use ($hideCustomer) {
                    $q->withoutGlobalScopes()->select('id', 'offer_no', 'customer_id');
                    if (!$hideCustomer) {
                        $q->with(['customer' => fn($cq) => $cq->withoutGlobalScopes()->select('id', 'name')]);
                    }
                },
                'storageLocation:id,name,code'
            ])
            ->whereNotNull('accepted_at')
            ->orderBy('accepted_at', 'desc')
            ->take(150)
            ->get();
        
        // Aktif depo lokasyonları
        $locations = StorageLocation::select('id', 'name', 'code')->where('is_active', 1)->get();

        // 1. ADIM: Ölçüm Planı "Tamamlandı" olan tekliflerin ID'lerini çek
        $completedPlanOfferIds = DB::table('measurement_plans')
            ->where('status', 'LIKE', '%Tamamlandı%')
            ->whereNotNull('offer_id')
            ->distinct()
            ->pluck('offer_id');

        // 2. ADIM: Ölçüm Planı "Planlandı" VEYA "Tamamlandı" olan tekliflerin ID'lerini çek
        $allPlannedOfferIds = DB::table('measurement_plans')
            ->whereIn('status', ['Planlandı', 'Tamamlandı'])
            ->whereNotNull('offer_id')
            ->distinct()
            ->pluck('offer_id');

        // 3. ADIM: Sadece planı "Tamamlandı" olan teklifler (Sadece TK numarası veya yetkiliyse müşteri adı)
        $activeOffersQuery = Offer::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('branch_id', $branchId)
            ->select('id', 'offer_no', 'customer_id', 'status', 'created_at')
            ->whereIn('id', $completedPlanOfferIds)
            ->whereHas('samples', function($query) {
                $query->where(function($q) {
                    $q->where('status', '!=', 'Kabul Edildi')
                      ->orWhereNull('status');
                });
            })
            ->orderBy('offer_no', 'desc');

        if (!$hideCustomer) {
            $activeOffersQuery->with(['customer' => fn($q) => $q->withoutGlobalScopes()->select('id', 'name')]);
        }
        $activeOffers = $activeOffersQuery->get();

        // 4. ADIM: Planı yapılmış ama "Planlandı" statüsünde bekleyenleri de kapsayan teklifler
        $allPendingOffersQuery = Offer::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('branch_id', $branchId)
            ->select('id', 'offer_no', 'customer_id', 'status', 'created_at')
            ->whereIn('id', $allPlannedOfferIds)
            ->whereHas('samples', function($query) {
                $query->where(function($q) {
                    $q->where('status', '!=', 'Kabul Edildi')
                      ->orWhereNull('status');
                });
            })
            ->orderBy('offer_no', 'desc');

        if (!$hideCustomer) {
            $allPendingOffersQuery->with(['customer' => fn($q) => $q->withoutGlobalScopes()->select('id', 'name')]);
        }
        $allPendingOffers = $allPendingOffersQuery->get();

        // Personel listesi
        $personnels = User::select('id', 'name')->where('is_active', 1)->orderBy('name')->get(); 

        // Alt Parametre Modalı için tüm Ana Parametreler
        $allScopeParameters = \App\Models\ScopeParameter::withoutGlobalScopes()->select('id', 'name')->orderBy('name', 'asc')->get();

        return view('samples::sample_management.index', compact(
            'recentSamples', 'locations', 'activeOffers', 
            'allPendingOffers', 'personnels', 'allScopeParameters', 'hideCustomer'
        ));
    }

    /**
     * Rapor Oluşturma/Birleştirme Ekranını Gösterir
     */
    public function create($id)
    {
        $sample = Sample::findOrFail($id);
        $this->authorizeBranchAction('samples', 'view_level', $sample);

        $sample = Sample::with([
            'offer' => fn($q) => $q->withoutGlobalScopes()->with([
                'customer' => fn($cq) => $cq->withoutGlobalScopes()
            ]),
            'workOrders.result', 
            'workOrders.parameter', 
            'workOrders.method'
        ])->findOrFail($id);

        return view('samples::reporting.generate', compact('sample'));
    }

    /**
     * Dosyaları Birleştirir, QR Kod Basar ve Raporu Kaydeder
     */
    public function store(Request $request, $id)
    {
        $sample = Sample::findOrFail($id);
        $this->authorizeBranchAction('samples', 'update_level', $sample);
        set_time_limit(300); 
        
        $request->validate([
            'attachments'   => 'required|array',
            'attachments.*' => 'mimes:pdf,jpg,jpeg,png|max:10240',
            'qr_page'       => 'nullable|integer|min:1',
            'qr_x'          => 'nullable|numeric',
            'qr_y'          => 'nullable|numeric',
        ]);

        $tempDir = storage_path('app/temp_processing');
        $reportsDir = storage_path('app/public/reports');
        
        if (!File::exists($tempDir)) File::makeDirectory($tempDir, 0755, true);
        if (!File::exists($reportsDir)) File::makeDirectory($reportsDir, 0755, true);

        try {
            $targetPage = (int) $request->input('qr_page', 1);
            $qrX = (float) $request->input('qr_x', 10);
            $qrY = (float) $request->input('qr_y', 260);

            $qrUrl = route('public.report.show', $sample->barcode);
            $qrFilename = 'qr_' . uniqid() . '.svg';
            $qrPath = $tempDir . '/' . $qrFilename;
            
            QrCode::format('svg')
                    ->size(300)
                    ->margin(1)
                    ->generate($qrUrl, $qrPath);

            $filesToMerge = [];

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $name = uniqid() . '_' . $file->getClientOriginalName();
                    $file->move($tempDir, $name);
                    $filesToMerge[] = $tempDir . '/' . $name;
                }
            }

            $pdf = new Fpdi();
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);

            $globalPageCounter = 0;

            foreach ($filesToMerge as $filePath) {
                $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

                if ($extension === 'pdf') {
                    try {
                        $pageCount = $pdf->setSourceFile($filePath);
                        
                        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                            $globalPageCounter++;
                            $templateId = $pdf->importPage($pageNo);
                            $size = $pdf->getTemplateSize($templateId);
                            
                            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                            $pdf->useTemplate($templateId);

                            $this->addQrToPage($pdf, $globalPageCounter, $targetPage, $qrPath, $qrX, $qrY);
                        }
                    } catch (\Exception $e) {
                        Log::error("PDF Merge Hatası (Dosya: $filePath): " . $e->getMessage());
                        continue; 
                    }
                } 
                elseif (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                    $globalPageCounter++;
                    $pdf->AddPage('P', 'A4');
                    $pdf->Image($filePath, 10, 10, 190, 0, '', '', 'T', false, 300, 'C');
                    $this->addQrToPage($pdf, $globalPageCounter, $targetPage, $qrPath, $qrX, $qrY);
                }
            }

            $finalFileName = 'Rapor_' . $sample->barcode . '_' . time() . '.pdf';
            $finalPath = str_replace('\\', '/', $reportsDir . '/' . $finalFileName);

            $pdf->Output($finalPath, 'F'); 

            foreach ($filesToMerge as $file) {
                File::delete($file);
            }
            File::delete($qrPath);

            $sample->update([
                'status'       => 'Tamamlandı',
                'completed_at' => now(),
                'report_file'  => 'reports/' . $finalFileName,
            ]);

            return redirect()->route('admin.reporting.index')
                             ->with('success', 'Rapor başarıyla oluşturuldu. QR Kod ' . $targetPage . '. sayfaya eklendi.');

        } catch (\Exception $e) {
            if(isset($filesToMerge)) {
                foreach ($filesToMerge as $file) File::delete($file);
            }
            return back()->with('error', 'Rapor oluşturulurken hata: ' . $e->getMessage());
        }
    }

    private function addQrToPage($pdf, $currentPage, $targetPage, $qrPath, $qrX, $qrY)
    {
        if ($currentPage == $targetPage) {
            $pdf->ImageSVG($qrPath, $qrX, $qrY, 25, 25);
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->SetXY($qrX, $qrY + 26);
            $pdf->Write(0, 'Doğrulama Kodu');
        }
    }

    public function findByBarcode(Request $request)
    {
        $this->authorizeBranchAction('samples', 'view_level');
        $hideCustomer = $this->shouldHideCustomer();
        $barcode = trim($request->barcode);
        
        $sample = Sample::with([
            'offer' => function($q) use ($hideCustomer) {
                $q->withoutGlobalScopes()->select('id', 'offer_no', 'customer_id');
                if (!$hideCustomer) {
                    $q->with(['customer' => fn($cq) => $cq->withoutGlobalScopes()->select('id', 'name')]);
                }
            }
        ])->where('barcode', $barcode)->first();

        if (!$sample) {
            return response()->json([
                'status' => 'error', 
                'message' => 'Bu barkoda ait sistemde herhangi bir numune kaydı bulunamadı!'
            ]);
        }

        if ($sample->status === 'Kabul Edildi') {
            return response()->json([
                'status' => 'error', 
                'message' => "Bu numune zaten kabul edilmiş. (Kabul Tarihi: {$sample->accepted_at})"
            ]);
        }

        $locations = StorageLocation::where('is_active', 1)->select('id', 'name', 'code')->get();

        $offerNo = $sample->offer->offer_no ?? '-';
        $customerLabel = $hideCustomer 
            ? "Teklif No: {$offerNo} (Müşteri Gizlidir)" 
            : (($sample->offer->customer->name ?? 'Bilinmeyen Müşteri') . " ({$offerNo})");

        $html = '
            <div class="alert alert-success border shadow-sm">
                <h5 class="fw-bold text-success"><i class="fas fa-check-circle me-2"></i>Numune Eşleşti!</h5>
                <hr>
                <div class="mb-2"><strong>Teklif Bilgisi:</strong> ' . $customerLabel . '</div>
                <div class="mb-3"><strong>İçerik:</strong> ' . $sample->analysis_summary . '</div>
                
                <form id="acceptForm">
                    <input type="hidden" name="sample_id" value="' . $sample->id . '">
                    <div class="mb-3">
                        <label class="fw-bold mb-1">Depolama Alanı Seçin <span class="text-danger">*</span></label>
                        <select class="form-select" name="storage_location_id" id="storageSelect" required>
                        </select>
                    </div>
                    <button type="button" class="btn btn-success w-100 fw-bold shadow-sm" id="btnAcceptSample">
                        <i class="fas fa-download me-1"></i> NUMUNEYİ KABUL ET VE DEPOYA AL
                    </button>
                </form>
            </div>
        ';

        return response()->json([
            'status' => 'success',
            'html' => $html,
            'locations' => $locations
        ]);
    }

    public function accept(Request $request)
    {
        $this->authorizeBranchAction('samples', 'update_level');
        $request->validate([
            'sample_id' => 'required|exists:samples,id',
            'storage_location_id' => 'required|exists:storage_locations,id'
        ]);

        try {
            $sample = Sample::findOrFail($request->sample_id);
            $location = StorageLocation::findOrFail((int) $request->storage_location_id);
            
            $sample->update([
                'status' => 'Kabul Edildi',
                'storage_location_id' => $location->id,
                'accepted_at' => now(),
                'acceptor_id' => auth()->id()
            ]);

            return response()->json([
                'status' => 'success', 
                'message' => 'Numune başarıyla kabul edildi ve depoya atandı.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error', 
                'message' => 'Kabul işlemi sırasında bir hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request)
    {
        $this->authorizeBranchAction('samples', 'update_level');
        $request->validate([
            'sample_id' => 'required|exists:samples,id',
            'storage_location_id' => 'required|exists:storage_locations,id'
        ]);

        try {
            $sample = Sample::findOrFail($request->sample_id);
            $location = StorageLocation::findOrFail((int) $request->storage_location_id);
            $sample->storage_location_id = $location->id;
            $sample->save();

            return response()->json([
                'status' => 'success', 
                'message' => 'Numunenin depo konumu başarıyla güncellendi.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error', 
                'message' => 'Güncelleme sırasında bir hata oluştu.'
            ], 500);
        }
    }

    /**
     * AJAX: Seçilen teklife ait henüz kabul edilmemiş numuneleri getirir (Müşteri bilgisi içermez, sadece TK No ve Parametreler)
     */
    public function getSamplesByOffer(Request $request)
    {
        $this->authorizeBranchAction('samples', 'view_level');
        try {
            $offerId = $request->offer_id;
            
            if (!$offerId) {
                return response()->json([
                    'status' => 'error', 
                    'message' => 'Geçersiz Teklif ID'
                ]);
            }

            $samples = \App\Models\Sample::with([
                'offer' => fn($q) => $q->withoutGlobalScopes()->select('id', 'offer_no'),                      
                'offer.items' => fn($q) => $q->withoutGlobalScopes()->select('id', 'offer_id', 'scope_parameter_id'),                
                'offer.items.parameter' => fn($q) => $q->withoutGlobalScopes()->select('id', 'name'),
                'offer.items.parameter.subParameters'       
            ])
            ->where('samples.offer_id', $offerId)
            ->where(function($query) {
                $query->where('samples.status', '!=', 'Kabul Edildi')
                      ->orWhereNull('samples.status'); 
            })
            ->get();

            if ($samples->isEmpty()) {
                return response()->json([
                    'status' => 'empty', 
                    'message' => 'Bu teklife ait kabul edilecek bekleyen numune kalmamıştır.'
                ]);
            }

            return response()->json([
                'status' => 'success', 
                'data' => $samples
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error', 
                'message' => 'Sistem Hatası: ' . $e->getMessage() . ' (Satır: ' . $e->getLine() . ')'
            ]);
        }
    }

    public function acceptMultiple(Request $request)
    {
        $this->authorizeBranchAction('samples', 'update_level');
        $request->validate([
            'samples' => 'required|array|min:1',
            'samples.*.id' => 'required|exists:samples,id',
            'storage_location_id' => 'required|exists:storage_locations,id'
        ]);

        try {
            DB::beginTransaction();

            $location = StorageLocation::findOrFail((int) $request->storage_location_id);
            $locationId = $location->id;
            $userId = auth()->id();
            $globalAdv = $request->advanced_options ?? [];

            foreach ($request->samples as $sampleData) {
                $acceptedAt = !empty($sampleData['accepted_at']) ? Carbon::parse($sampleData['accepted_at']) : now();
                $adv = $sampleData['advanced_options'] ?? $globalAdv;

                $updateData = [
                    'status' => 'Kabul Edildi',
                    'storage_location_id' => $locationId,
                    'accepted_at' => $acceptedAt,
                    'acceptor_id' => $userId,
                    'arrival_type' => !empty($sampleData['arrival_type']) ? $sampleData['arrival_type'] : null,
                    'sampler_id' => !empty($sampleData['sampler_id']) ? $sampleData['sampler_id'] : null,
                    'description' => $sampleData['content_note'] ?? null, 
                    'packaging_type' => $sampleData['packaging_type'] ?? ($adv['packaging_type'] ?? null),
                    'selected_sub_parameters' => !empty($sampleData['selected_sub_parameters']) ? json_encode($sampleData['selected_sub_parameters']) : null,
                    'sampling_location' => $adv['sampling_location'] ?? null,
                    'coordinate_x' => $adv['coordinate_x'] ?? null,
                    'coordinate_y' => $adv['coordinate_y'] ?? null,
                    'sampling_start_date' => !empty($adv['sampling_start_date']) ? $adv['sampling_start_date'] : null,
                    'sampling_end_date' => !empty($adv['sampling_end_date']) ? $adv['sampling_end_date'] : null,
                    'sampling_purpose' => $adv['sampling_purpose'] ?? null,
                    'sampling_standard' => $adv['sampling_standard'] ?? null,
                    'sampling_method' => $adv['sampling_method'] ?? null,
                    'is_protected' => $adv['is_protected'] ?? null,
                    'transport_method' => $adv['transport_method'] ?? null,
                    'seal_number' => $adv['seal_number'] ?? null,
                    'total_volume' => $adv['total_volume'] ?? null,
                    'environment_temp' => $adv['environment_temp'] ?? null,
                    'has_witness_sample' => $adv['has_witness_sample'] ?? null,
                    'witness_seal_number' => $adv['witness_seal_number'] ?? null,
                    'report_number' => $adv['report_number'] ?? null,
                    'pre_treatments' => $adv['pre_treatments'] ?? null,
                ];

                Sample::where('id', $sampleData['id'])->update($updateData);
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => count($request->samples) . ' adet numune başarıyla kabul edildi.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Sistem Hatası: ' . $e->getMessage()], 500);
        }
    }

    public function findOfferByBarcode(Request $request)
    {
        $this->authorizeBranchAction('samples', 'view_level');
        $barcode = trim($request->barcode);
        $sample = Sample::where('barcode', $barcode)->first();

        if (!$sample) {
            return response()->json(['status' => 'error', 'message' => 'Sistemde böyle bir barkod bulunamadı.']);
        }

        if ($sample->status === 'Kabul Edildi') {
            return response()->json(['status' => 'error', 'message' => "Bu numune zaten kabul edilmiş. (Kabul Tarihi: {$sample->accepted_at})"]);
        }

        $validPlan = MeasurementPlan::withoutGlobalScopes()
            ->where('offer_id', $sample->offer_id)
            ->whereIn('status', ['Tamamlandı', 'Planlandı'])
            ->first();

        if (!$validPlan) {
            return response()->json([
                'status' => 'error', 
                'message' => 'Bu numunenin ölçüm planı henüz oluşturulmamış! Lütfen önce planlama departmanının planı oluşturmasını bekleyin.'
            ]);
        }

        return response()->json([
            'status' => 'success',
            'offer_id' => $sample->offer_id
        ]);
    }
    
    public function getSampleDetails($id)
    {
        try {
            $hideCustomer = $this->shouldHideCustomer();
            $sample = Sample::with([
                'offer' => function($q) use ($hideCustomer) {
                    $q->withoutGlobalScopes()->select('id', 'offer_no', 'customer_id');
                    if (!$hideCustomer) {
                        $q->with(['customer' => fn($cq) => $cq->withoutGlobalScopes()->select('id', 'name')]);
                    }
                },
                'storageLocation'
            ])->findOrFail($id);
            
            $this->authorizeBranchAction('samples', 'view_level', $sample);

            if ($sample->accepted_at) {
                $sample->accepted_at_formatted = \Carbon\Carbon::parse($sample->accepted_at)->format('Y-m-d\TH:i');
            }

            return response()->json(['status' => 'success', 'data' => $sample]);

        } catch (\Exception $e) {
            Log::error("Modal Detay Hatası: " . $e->getMessage());
            
            return response()->json([
                'status' => 'error', 
                'message' => 'Sistem Hatası: ' . $e->getMessage()
            ], 500);
        }
    }

    public function printDeliveryForm($offer_no)
    {
        $branchId = $this->authorizeBranchAction('samples', 'view_level');
        
        $offer = Offer::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('branch_id', $branchId)
            ->where('offer_no', $offer_no)
            ->first();

        if (!$offer) {
            return abort(404, 'İlgili teklif bulunamadı.');
        }

        //Numune İletim Formu (F-16/01) zaten müşteri adı içermez, sadece Teklif No ve barkodları basar
        $samples = \App\Models\Sample::with([
                'offer' => fn($q) => $q->withoutGlobalScopes()->select('id', 'offer_no')->with([
                    'items' => fn($iq) => $iq->withoutGlobalScopes()->with('parameter')
                ]),
                'acceptor',
                'labAcceptor'
            ])
            ->where('offer_id', $offer->id)
            ->where('status', 'Kabul Edildi')
            ->orderBy('barcode', 'asc')
            ->get();

        if ($samples->isEmpty()) {
            return abort(404, 'Bu teklife ait kabul edilmiş numune bulunamadı.');
        }

        $commonTemps = $samples->pluck('environment_temp')->filter()->unique()->implode(', ');
        $commonSeals = $samples->pluck('seal_number')->filter()->unique()->implode(', ');
        $commonDates = $samples->pluck('sampling_start_date')->filter()->map(function($d) {
            return \Carbon\Carbon::parse($d)->format('d.m.Y');
        })->unique()->implode(', ');

        return view('samples::sample_management.print_delivery_form', compact('samples', 'offer', 'commonTemps', 'commonSeals', 'commonDates'));
    }

    public function updateAcceptedDetails(Request $request, $id)
    {
        try {
            $sample = Sample::findOrFail($id);
            $this->authorizeBranchAction('samples', 'update_level', $sample);

            if ($sample->status !== 'Kabul Edildi') {
                return response()->json(['status' => 'error', 'message' => 'Sadece kabul edilmiş numuneler düzenlenebilir.']);
            }

            $updateData = [
                'storage_location_id' => $request->storage_location_id,
                'sampling_location'   => $request->sampling_location,
                'packaging_type'      => $request->packaging_type,
                'seal_number'         => $request->seal_number,
                'environment_temp'    => $request->environment_temp,
                'transport_method'    => $request->transport_method,
                'is_protected'        => $request->is_protected,
                'report_number'       => $request->report_number,
                'description'         => $request->description,
            ];

            if ($request->filled('accepted_at')) {
                $updateData['accepted_at'] = Carbon::parse($request->accepted_at);
            }

            $sample->update($updateData);

            return response()->json(['status' => 'success', 'message' => 'Numune detayları başarıyla güncellendi.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Güncelleme hatası: ' . $e->getMessage()], 500);
        }
    }

    public function revertAcceptance($id)
    {
        try {
            $sample = Sample::findOrFail($id);
            $this->authorizeBranchAction('samples', 'update_level', $sample);

            $sample->update([
                'status'              => 'Pending',
                'storage_location_id' => null,
                'accepted_at'         => null,
                'acceptor_id'         => null,
            ]);

            return response()->json(['status' => 'success', 'message' => 'Kabul işlemi geri alındı. Numune tekrar bekleyenler listesine taşındı.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Geri alma hatası: ' . $e->getMessage()], 500);
        }
    }
}