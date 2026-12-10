<?php

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Customers\Models\Customer;
use Modules\Customers\Models\Contact;
use App\Models\ScopeType;
use App\Models\ScopeTable;
use App\Models\ScopeParameter;
use Modules\Sales\Models\Offer;
use Modules\Sales\Models\OfferItem;
use Modules\Sales\Models\OfferTemplate; 
use Modules\Sales\Models\CustomerRequest;
use Modules\Sales\Support\BranchAuthorization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Modules\Sales\Services\OfferNumberGenerator;

class OfferController extends Controller 
{
    use BranchAuthorization;

    /**
     * Teklif Listesi ve Şablon Seçimi
     */
    public function index() 
    {
        $this->authorizeBranchAction('offers', 'view_level');

        $offers = Offer::with(['customer', 'contact', 'creator'])
            ->where('status', '!=', 'Silindi') 
            ->latest()
            ->get();
        
        $templates = OfferTemplate::all(); 

        return view('sales::offers.index', compact('offers', 'templates'));
    }

    /**
     * Yeni Teklif Formu
     */
    public function create(OfferNumberGenerator $offerNumbers) 
    {
        $this->authorizeBranchAction('offers', 'create_level');

        $customers = Customer::where('is_active', 1)->orderBy('name')->get();
        $scopeTypes = ScopeType::orderBy('name')->get();
        
        $offerNo = $offerNumbers->next();

        $pendingRequests = CustomerRequest::where('request_status', 'Onaylandı')
            ->whereNull('converted_offer_id')
            ->with(['customer', 'contact'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('sales::offers.create', compact('customers', 'scopeTypes', 'offerNo', 'pendingRequests'));
    }

    /**
     * Yeni Teklif Kaydetme (Store)
     */
    public function store(Request $request, OfferNumberGenerator $offerNumbers)
    {
        $branchId = $this->authorizeBranchAction('offers', 'create_level');

        $request->validate([
            'customer_id' => 'required|integer',
            'offer_date'  => 'required|date',
            'request_no'  => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Ignore the hidden form value and allocate again server-side.
            $offerNo = $offerNumbers->next();

            $customer = Customer::query()->whereKey($request->customer_id)->firstOrFail();
            abort_unless((string) $customer->branch_id === (string) $branchId, 404);
            if ($request->filled('contact_id')) {
                Contact::query()->whereKey($request->contact_id)
                    ->where('customer_id', $customer->id)
                    ->where('branch_id', $branchId)
                    ->firstOrFail();
            }

            // Formda name="consultant_1" olarak geldiği için consultant_name sütununa eşliyoruz
            $consultantName = $request->input('consultant_name', $request->input('consultant_1'));

            // 1. Ana Teklif Verisi
            $offer = Offer::create([
                'branch_id'            => $branchId,
                'offer_no'             => $offerNo,
                'request_no'           => $request->request_no,
                'customer_id'          => $request->customer_id,
                'contact_id'           => $request->contact_id,
                'created_by'           => Auth::id(),
                'subject'              => $request->subject,
                'offer_date'           => $request->offer_date,
                'valid_until'          => $request->valid_until,
                'reminder_date'        => $request->reminder_date,
                'payment_method'       => $request->payment_method,
                'status'               => $request->status ?? 'Açık',
                'address'              => $request->address,
                'address_type'         => $request->address_type,
                'description'          => $request->description,
                'probability'          => $request->probability ?? 50,
                'probability_date'     => $request->probability_date,
                'consultant_name'      => $consultantName,
                'consultant_1_contact' => $request->consultant_1_contact,
                'consultant_2'         => $request->consultant_2,
                'consultant_2_contact' => $request->consultant_2_contact,
                'consultant_notes'     => $request->consultant_notes,
                'loss_reason'          => $request->loss_reason,
                'scope_type_id'        => $request->scope_type_id,
                'currency'             => $request->currency ?? 'TL',
                'subtotal'             => $this->normalizePrice($request->subtotal),
                'discount_total'       => $this->normalizePrice($request->discount_total),
                'document_discount'    => $this->normalizePrice($request->document_discount), 
                'tax_total'            => $this->normalizePrice($request->tax_total),
                'grand_total'          => $this->normalizePrice($request->grand_total),
            ]);

            // 2. Teklif Kalemleri
            if ($request->has('items') && is_array($request->items)) {
                foreach ($request->items as $index => $item) {
                    OfferItem::create([
                        'offer_id'           => $offer->id,
                        'scope_parameter_id' => $item['scope_parameter_id'],
                        'row_order'          => $index + 1,
                        'source_name'        => $item['source_name'] ?? null,
                        'quantity'           => $item['quantity'] ?? 1,
                        'unit_price'         => $this->normalizePrice($item['unit_price']),
                        'discount_rate'      => $item['discount_rate'] ?? 0,
                        'tax_rate'           => $item['tax_rate'] ?? 20,
                        'row_total'          => $this->normalizePrice($item['row_total'] ?? 0),
                    ]);
                }
            }

            // 3. Bağlı Talep Varsa Güncelle
            if ($request->request_no) {
                $linkedRequest = CustomerRequest::where('request_no', $request->request_no)->first();
                if ($linkedRequest) {
                    $linkedRequest->converted_offer_id = $offer->id;
                    $linkedRequest->save();
                }
            }

            DB::commit();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Teklif başarıyla oluşturuldu!', 'redirect' => route('admin.offers.index')]);
            }

            return redirect()->route('admin.offers.index')->with('success', 'Teklif başarıyla oluşturuldu.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Teklif Oluşturma Hatası: ' . $e->getMessage());
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Hata: ' . $e->getMessage()], 500);
            }
            return back()->withInput()->with('error', 'Hata: ' . $e->getMessage());
        }
    }

    /**
     * Teklif Detayı
     */
    public function show(Offer $offer)
    {
        $this->authorizeBranchAction('offers', 'view_level', $offer);

        $offer->load(['customer', 'contact', 'items.parameter', 'scopeType', 'creator', 'revisions.user']);
        return view('sales::offers.show', compact('offer'));
    }

    /**
     * Teklif Düzenleme Formu
     */
    public function edit(Offer $offer)
    {
        $this->authorizeBranchAction('offers', 'view_level', $offer);

        $customers = Customer::where('is_active', 1)->orderBy('name')->get();
        $scopeTypes = ScopeType::orderBy('name')->get();
        
        $offer->load('items.parameter');

        return view('sales::offers.edit', compact('offer', 'customers', 'scopeTypes'));
    }

    /**
     * Teklif Güncelleme
     */
    public function update(Request $request, Offer $offer)
    {
        $branchId = $this->authorizeBranchAction('offers', 'update_level', $offer);

        $request->validate([
            'customer_id' => 'required|integer',
            'offer_date'  => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            $customer = Customer::query()->whereKey($request->customer_id)->firstOrFail();
            abort_unless((string) $customer->branch_id === (string) $branchId, 404);
            if ($request->filled('contact_id')) {
                Contact::query()->whereKey($request->contact_id)
                    ->where('customer_id', $customer->id)
                    ->where('branch_id', $branchId)
                    ->firstOrFail();
            }

            $newOfferNo = $offer->offer_no;
            $newRevisionNumber = $offer->revision_number;
            $hasRevision = false;
            $archivedPdfPath = null; 

            if ($request->filled('revision_note')) {
                $baseOfferNo = preg_replace('/-R\d+$/', '', $offer->offer_no);
                $newRevisionNumber = $offer->revision_number + 1;
                $newOfferNo = $baseOfferNo . '-R' . $newRevisionNumber;
                $hasRevision = true;

                try {
                    $defaultTemplate = OfferTemplate::where('type', 'odt')->first();

                    if ($defaultTemplate) {
                        $templateCtrl = app(\Modules\Sales\Http\Controllers\OfferTemplateController::class);
                        $odtData = $templateCtrl->generateOdtDocument($offer->id, $defaultTemplate->id);
                        $odtFilePath = $odtData['file_path'];

                        $revisionsDir = storage_path('app/public/revisions');
                        if (!file_exists($revisionsDir)) {
                            mkdir($revisionsDir, 0755, true);
                        }

                        $process = new \Symfony\Component\Process\Process([
                            'libreoffice',
                            '--headless',
                            '--convert-to', 'pdf',
                            $odtFilePath,
                            '--outdir', $revisionsDir
                        ]);
                        $process->setEnv(['HOME' => '/tmp']);
                        $process->setTimeout(60);
                        $process->mustRun();

                        $baseFileName = pathinfo($odtFilePath, PATHINFO_FILENAME);
                        $generatedPdfPath = $revisionsDir . '/' . $baseFileName . '.pdf';

                        $finalPdfName = $offer->offer_no . '_eski_surum_' . time() . '.pdf';
                        $finalPdfPath = $revisionsDir . '/' . $finalPdfName;

                        if (file_exists($generatedPdfPath)) {
                            rename($generatedPdfPath, $finalPdfPath);
                            $archivedPdfPath = 'revisions/' . $finalPdfName; 
                        }

                        if (file_exists($odtFilePath)) {
                            @unlink($odtFilePath);
                        }
                    } else {
                        Log::warning("Revizyon arşivlemesi için sistemde kayıtlı bir ODT şablonu bulunamadı.");
                    }
                } catch (\Exception $e) {
                    Log::error("Revizyon öncesi PDF arşivlenemedi: " . $e->getMessage());
                }

                Log::info("Teklif Revize Edildi | Eski No: {$offer->offer_no} | Yeni No: {$newOfferNo} | Revizyon Nedeni: {$request->revision_note} | Yapan Kullanıcı ID: " . Auth::id());
            }

            $consultantName = $request->input('consultant_name', $request->input('consultant_1'));

            // 3. Teklif Güncelleme
            $offer->update([
                'offer_no'             => $newOfferNo,
                'revision_number'      => $newRevisionNumber,
                'revision_note'        => $hasRevision ? $request->revision_note : $offer->revision_note,
                'branch_id'            => $branchId,
                'request_no'           => $request->request_no ?? $offer->request_no,
                'customer_id'          => $request->customer_id,
                'contact_id'           => $request->contact_id,
                'subject'              => $request->subject,
                'offer_date'           => $request->offer_date,
                'valid_until'          => $request->valid_until,
                'reminder_date'        => $request->reminder_date,
                'payment_method'       => $request->payment_method,
                'status'               => $request->status,
                'address'              => $request->address,
                'address_type'         => $request->address_type,
                'description'          => $request->description,
                'probability'          => $request->probability ?? 50,
                'probability_date'     => $request->probability_date,
                'consultant_name'      => $consultantName,
                'consultant_1_contact' => $request->consultant_1_contact,
                'consultant_2'         => $request->consultant_2,
                'consultant_2_contact' => $request->consultant_2_contact,
                'consultant_notes'     => $request->consultant_notes,
                'scope_type_id'        => $request->scope_type_id,
                'loss_reason'          => $request->loss_reason,
                'currency'             => $request->currency ?? 'TL',
                'subtotal'             => $this->normalizePrice($request->subtotal),
                'discount_total'       => $this->normalizePrice($request->discount_total),
                'document_discount'    => $this->normalizePrice($request->document_discount),
                'tax_total'            => $this->normalizePrice($request->tax_total),
                'grand_total'          => $this->normalizePrice($request->grand_total),
            ]);

            // Kalemleri Yenile
            $offer->items()->delete();

            if ($request->has('items') && is_array($request->items)) {
                foreach ($request->items as $index => $item) {
                    OfferItem::create([
                        'offer_id'           => $offer->id,
                        'scope_parameter_id' => $item['scope_parameter_id'],
                        'row_order'          => $index + 1,
                        'source_name'        => $item['source_name'] ?? null,  
                        'quantity'           => $item['quantity'] ?? 1,
                        'unit_price'         => $this->normalizePrice($item['unit_price']),
                        'discount_rate'      => $item['discount_rate'] ?? 0,
                        'tax_rate'           => $item['tax_rate'] ?? 20,
                        'row_total'          => $this->normalizePrice($item['row_total'] ?? 0),
                    ]);
                }
            }

            if ($hasRevision) {
                $offer->revisions()->create([
                    'revision_number' => $newRevisionNumber,
                    'revision_note'   => $request->revision_note,
                    'user_id'         => Auth::id(),
                    'pdf_path'        => $archivedPdfPath
                ]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Teklif başarıyla güncellendi!']);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Teklif Güncelleme Hatası: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Hata: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Teklif Silme
     */
    public function destroy(Offer $offer)
    {
        $this->authorizeBranchAction('offers', 'delete_level', $offer);

        try {
            DB::beginTransaction();

            $offer->update(['status' => 'Silindi']);

            $linkedRequest = CustomerRequest::where('converted_offer_id', $offer->id)->first();
            if ($linkedRequest) {
                $linkedRequest->update(['converted_offer_id' => null]);
            }

            DB::commit();

            if (request()->ajax()) {
                return response()->json(['success' => true, 'message' => 'Teklif silindi ve bağlı talep tekrar boşa çıkarıldı.']);
            }

            return redirect()->route('admin.offers.index')->with('success', 'Teklif çöp kutusuna taşındı (Durum: Silindi).');

        } catch (\Exception $e) {
            DB::rollBack();
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Hata: ' . $e->getMessage()], 500);
            }
            return back()->with('error', 'Hata: ' . $e->getMessage());
        }
    }

    /**
     * EXCEL İNDİRME
     */
    public function exportExcel(Offer $offer)
    {
        $this->authorizeBranchAction('offers', 'view_level', $offer);
        return back()->with('info', 'Excel indirme modülü hazırlanıyor. Yakında aktif olacak.');
    }

    /**
     * AJAX: Müşteri Kontaklarını Getir
     */
    public function getContacts($customerId) 
    {
        $branchId = $this->authorizeBranchAction('offers', 'view_level');
        Customer::query()->whereKey($customerId)->where('branch_id', $branchId)->firstOrFail();

        $customer = Customer::findOrFail($customerId);

        $contacts = Contact::where('customer_id', $customerId)
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'full_name']);

        return response()->json([
            'contacts' => $contacts,
            'customer' => $customer
        ]);
    }

    /**
     * AJAX: Teklif için Analiz Parametrelerini Getir
     */
    public function getParamsForOffer(Request $request)
    {
        $this->authorizeBranchAction('offers', 'view_level');

        $scopeTypeId = $request->scope_type_id;
        $scopeTableId = $request->scope_table_id;

        $tables = ScopeTable::where('scope_type_id', $scopeTypeId)->where('is_active', true)->get(['id', 'name']);
        $query = ScopeParameter::where('scope_type_id', $scopeTypeId);

        if ($scopeTableId) {
            $query->whereHas('tables', function($q) use ($scopeTableId) {
                $q->where('scope_tables.id', $scopeTableId);
            });
        }

        return response()->json([
            'params' => $query->orderBy('name')->get(),
            'tables' => $tables
        ]);
    }

    private function normalizePrice($price) {
        if (!$price) return 0;
        if (is_numeric($price)) return $price;
        $clean = str_replace('.', '', $price); 
        return str_replace(',', '.', $clean); 
    }
}