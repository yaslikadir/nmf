<?php

namespace Modules\Samples\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Sales\Models\Offer;
use Modules\Sales\Models\OfferItem;
use App\Models\Sample;
use App\Models\User;
use App\Models\Device;
use App\Models\MeasurementPlan;
use App\Models\ScopeParameter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Modules\Samples\Support\BranchAuthorization;

class SampleController extends Controller
{
    use BranchAuthorization;

    // Mevcut index methodu
    public function index($id)
    {
        $offer = Offer::withoutGlobalScopes()->findOrFail($id);
        $this->authorizeBranchAction('samples', 'view_level', $offer);

        $samples = Sample::where('offer_id', $id)->get();
        $pendingSamples = $samples->where('status', 'Pending');
        $acceptedSamples = $samples->where('status', 'Kabul Edildi');
        
        return view('sample.items-html', compact('offer', 'samples', 'pendingSamples', 'acceptedSamples'));
    }

    // Status güncelleme methodu
    public function updateSampleStatus(Request $request)
    {
        $sample = Sample::findOrFail($request->sample_id);
        $this->authorizeBranchAction('samples', 'update_level', $sample);

        $sample->update([
            'status' => 'Kabul Edildi',
            'accepted_at' => now()
        ]);
        
        return response()->json(['success' => true, 'message' => 'Numune kabul edildi']);
    }

    /**
     * Numune Oluşturma Sayfası (OPTİMİZE EDİLDİ)
     */
    public function create()
    {
        $branchId = $this->authorizeBranchAction('samples', 'view_level');

        $offers = Offer::withoutGlobalScopes()
                        ->whereNull('deleted_at')
                        ->where('branch_id', $branchId)
                        ->select('id', 'offer_no', 'customer_id', 'status', 'created_at', 'has_samples')
                        ->with('customer:id,name')
                        ->where('status', 'Onaylandı')
                        ->orderBy('id', 'desc')
                        ->get();

        $users = User::select('id', 'name')->where('is_active', true)->orderBy('name')->get();
        $devices = Device::select('id', 'name')->where('status', 'Aktif')->orderBy('name')->get();
        
        $deliveryPlans = MeasurementPlan::select('id', 'plan_code', 'offer_id', 'start_date', 'end_date', 'status', 'created_at')
                                        ->with([
                                            'offer' => function($q) {
                                                $q->withoutGlobalScopes()->select('id', 'offer_no', 'customer_id');
                                            },
                                            'offer.customer:id,name', 
                                            'users:id,name'
                                        ])
                                        ->orderBy('id', 'desc')
                                        ->take(150)
                                        ->get();

        $allSampledOffers = Offer::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('branch_id', $branchId)
            ->select('id', 'offer_no', 'customer_id', 'status', 'created_at')
            ->with([
                'customer:id,name', 
                'samples:id,offer_id,barcode,status,lab_accepted_at,accepted_at,completed_at,analysis_summary,item_count,created_at'
            ])
            ->whereHas('samples')
            ->orderBy('id', 'desc')
            ->take(150)
            ->get();

        $pendingOffers = $allSampledOffers->filter(function($offer) {
            return $offer->samples->contains('status', 'Pending');
        });

        $acceptedOffers = $allSampledOffers->filter(function($offer) {
            return $offer->samples->contains('status', 'Kabul Edildi');
        });

        $labAcceptedOffers = $allSampledOffers->filter(function($offer) {
            return $offer->samples->whereNotNull('lab_accepted_at')->isNotEmpty();
        });

        $completedOffers = $allSampledOffers->filter(function($offer) {
            return $offer->samples->contains('status', 'Tamamlandı');
        });

        return view('samples::samples.create', compact(
            'offers', 'users', 'devices', 'deliveryPlans', 
            'allSampledOffers', 'pendingOffers', 'acceptedOffers', 'completedOffers',
            'labAcceptedOffers'
        ));
    }

    /**
     * Teslim Formu ve Plan Kaydetme (Dış Lab 500 Hatası Düzeltildi)
     */
    public function storeDeliveryPlan(Request $request)
    {
        $branchId = $this->authorizeBranchAction('samples', 'create_level');
        try {
            DB::beginTransaction();

            $year = date('Y');
            $count = DB::table('measurement_plans')->whereYear('created_at', $year)->count() + 1;
            $planCode = 'PLN-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
            while (DB::table('measurement_plans')->where('plan_code', $planCode)->exists()) {
                $count++;
                $planCode = 'PLN-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
            }

            $isExternal = $request->has('is_external_lab') && $request->is_external_lab == 1;
            
            // DÜZELTME 1: Dış Lab seçili olsa bile formdan seçilen offer_id'yi alıyoruz!
            // Böylece hem teklif bağlantısı kopmaz hem de offer_id NOT NULL hatası (500) vermez.
            $offer = null;
            if ($request->filled('offer_id')) {
                $offer = Offer::withoutGlobalScopes()->find((int) $request->offer_id);
            }

            if (!$offer) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Lütfen yukarıdan barkodu basılmış bir teklif seçiniz.'
                ], 422);
            }

            $startDate = ($isExternal || empty($request->start_date)) ? now()->format('Y-m-d') : $request->start_date;
            $endDate   = ($isExternal || empty($request->end_date)) ? now()->format('Y-m-d') : $request->end_date;

            // DÜZELTME 2: Formdaki Tutanak Bilgileri (teslim_eden ve teslim_alan) doldurulmuşsa onları koru, boşsa varsayılan ata
            $teslimEden = $request->filled('teslim_eden') 
                ? $request->teslim_eden 
                : ($isExternal ? 'Dış Laboratuvar / Müşteri' : (auth()->user()->name ?? 'Sistem'));

            $teslimAlan = $request->filled('teslim_alan') 
                ? $request->teslim_alan 
                : (auth()->user()->name ?? 'Sistem');

            $tasimaKosulu = $request->tasima_kosulu ?? 'Uygun';
            $not = $request->description ?? '-';
            $kriptoluAciklama = "||Teslim Eden: {$teslimEden}|| ||Teslim Alan: {$teslimAlan}|| ||Koşul: {$tasimaKosulu}|| ||Not: {$not}||";

            $plan = MeasurementPlan::create([
                'plan_code'   => $planCode,
                'branch_id'   => $branchId,
                'offer_id'    => $offer->id,
                'start_date'  => $startDate,
                'end_date'    => $endDate,
                'status'      => $isExternal ? 'Tamamlandı' : 'Planlandı', 
                'description' => $kriptoluAciklama
            ]);
            $plan->branch_id = $branchId;
            $plan->save();

            if (!$isExternal) {
                if (!empty($request->user_ids) && is_array($request->user_ids)) {
                    $plan->users()->sync($request->user_ids);
                    
                    $assignedUsers = \App\Models\User::whereIn('id', $request->user_ids)->get();
                    if ($assignedUsers->count() > 0 && class_exists('\App\Notifications\NewMeasurementPlanAssignedNotification')) {
                        try {
                            \Illuminate\Support\Facades\Notification::send($assignedUsers, new \App\Notifications\NewMeasurementPlanAssignedNotification($plan));
                        } catch (\Throwable $mailErr) {
                            Log::warning('Plan bildirim hatası: ' . $mailErr->getMessage());
                        }
                    }
                }
                
                if (!empty($request->devices) && is_array($request->devices)) {
                    $plan->devices()->sync($request->devices);
                }
            } else {
                $teslimAlanUser = \App\Models\User::where('name', $teslimAlan)->first();
                if ($teslimAlanUser) {
                    $plan->users()->sync([$teslimAlanUser->id]);
                } elseif (auth()->check()) {
                    $plan->users()->sync([auth()->id()]);
                }
            }

            DB::commit();

            return response()->json([
                'success'     => true,
                'plan_id'     => $plan->id,
                'is_planless' => $isExternal,
                'message'     => $isExternal 
                    ? 'Direkt teslim alındı. Numune Kabul ekranına yönlendiriliyorsunuz.' 
                    : 'Ölçüm Planı oluşturuldu ve tutanak kaydedildi.'
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('storeDeliveryPlan Hatası: ' . $e->getMessage());
            return response()->json([
                'success' => false, 
                'message' => 'Sistem Hatası: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Teslim Tutanağını PDF/HTML Olarak Basma (Kriptoyu Çözme Sistemi)
     */
    public function printDelivery($planId)
    {
        $plan = MeasurementPlan::with([
            'offer' => function($q) {
                $q->withoutGlobalScopes();
            },
            'offer.customer', 
            'offer.samples', 
            'users'
        ])->findOrFail($planId);
        
        $desc = $plan->description ?? '';
        preg_match('/\|\|Teslim Eden: (.*?)\|\|/', $desc, $m1);
        preg_match('/\|\|Teslim Alan: (.*?)\|\|/', $desc, $m2);
        preg_match('/\|\|Koşul: (.*?)\|\|/', $desc, $m3);
        preg_match('/\|\|Not: (.*?)\|\|/', $desc, $m4);
        
        $formData = [
            'teslim_eden'   => $m1[1] ?? '-',
            'teslim_alan'   => $m2[1] ?? '-',
            'tasima_kosulu' => $m3[1] ?? 'Uygun',
            'not'           => $m4[1] ?? '-'
        ];

        return view('samples::samples.print_delivery', compact('plan', 'formData'));
    }

    /**
     * Analizci (Laboratuvar) Teslim Formunu Yazdırma (F-16/01)
     */
    public function printLabReceipt($offerId)
    {
        $offer = Offer::withoutGlobalScopes()->with('customer')->findOrFail($offerId);
        $this->authorizeBranchAction('samples', 'view_level', $offer);
        
        $samples = Sample::with(['acceptor', 'labAcceptor'])
            ->where('offer_id', $offerId)
            ->whereNotNull('lab_accepted_at')
            ->get();

        if($samples->isEmpty()) {
            return back()->with('error', 'Bu teklife ait laboratuvara teslim alınmış numune bulunamadı.');
        }

        return view('samples::samples.print_delivery', compact('offer', 'samples')); 
    }

    /**
     * AJAX: Teklif Kalemlerini Getir (Sol Taraf)
     */
    public function getOfferItems($offerId)
    {
        try {
            $offer = Offer::withoutGlobalScopes()->findOrFail($offerId);
            $this->authorizeBranchAction('samples', 'view_level', $offer);
            
            $items = OfferItem::withoutGlobalScopes()
                              ->with('parameter:id,name')
                              ->where('offer_id', $offerId)
                              ->get()
                              ->map(function($item) {
                                  return [
                                      'id' => $item->id,
                                      'name' => $item->parameter->name ?? 'Tanımsız Parametre',
                                      'quantity' => $item->quantity ?? 1
                                  ];
                              });

            $samples = Sample::select('id', 'offer_id', 'barcode', 'analysis_summary', 'status', 'created_at')
                             ->where('offer_id', $offerId)
                             ->latest('id')
                             ->get();

            return response()->json([
                'success' => true,
                'items' => $items,
                'samples' => $samples,
                'offer' => [
                    'id' => $offer->id,
                    'offer_no' => $offer->offer_no
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('getOfferItems Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Teklif kalemleri yüklenirken bir hata oluştu.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * AJAX: Numune/Barkod Kaydet
     */
    public function store(Request $request)
    {
        $branchId = $this->authorizeBranchAction('samples', 'create_level');
        try {
            $offer = null;
            $prefix = '1000';

            $customDate = $request->filled('custom_date') ? \Carbon\Carbon::parse($request->custom_date) : now();

            if (!empty($request->offer_id)) {
                $offer = Offer::withoutGlobalScopes()->find($request->offer_id);
                if ($offer) {
                    $prefix = $offer->offer_no;
                }
            }

            $createdCount = 0;
            $copyCount = (int) ($request->copy_count ?? 1);
            if ($copyCount < 1) $copyCount = 1;

            $round = (int) ($request->sampling_round ?? 1);
            if ($round < 1) $round = 1;

            if (empty($request->items) || !is_array($request->items)) {
                return response()->json(['success' => false, 'message' => 'Lütfen barkod oluşturulacak parametre seçiniz.'], 400);
            }

            foreach ($request->items as $item) {
                for ($i = 1; $i <= $copyCount; $i++) {
                    $sample = new Sample();
                    $sample->branch_id = $branchId;
                    $sample->offer_id = $offer ? $offer->id : null; 
                    
                    $baseBarcode = $prefix . '-' . $round; 
                    
                    $counter = 1;
                    while (DB::table('samples')->where('barcode', $baseBarcode . '-' . $counter)->exists()) {
                        $counter++;
                    }
                    $proposedBarcode = $baseBarcode . '-' . $counter;

                    $sample->barcode = $proposedBarcode;
                    $sample->analysis_summary = $item['name']; 
                    $sample->item_count = 1; 
                    $sample->status = 'Pending';
                    
                    $sample->timestamps = false; 
                    $sample->created_at = $customDate->format('Y-m-d H:i:s');
                    $sample->updated_at = $customDate->format('Y-m-d H:i:s');
                    
                    $sample->save();
                    
                    $createdCount++;
                }
            }

            if ($offer && $createdCount > 0) {
                $offer->has_samples = true;
                $offer->save();
            }

            return response()->json([
                'success' => true, 
                'message' => $createdCount . ' adet numune barkodu başarıyla oluşturuldu.',
                'count' => $createdCount
            ]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Veritabanı Hatası: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Barkod Yazdırma Ekranı (50x30mm)
     */
    public function printLabel($id)
    {
        $sample = Sample::with('offer.customer')->findOrFail($id);
        $this->authorizeBranchAction('samples', 'view_level', $sample);
        return view('samples::samples.print', compact('sample'));
    }

    /**
     * Numune Silme
     */
    public function destroy($id)
    {
        try {
            $sample = Sample::findOrFail($id);
            $this->authorizeBranchAction('samples', 'delete_level', $sample);
            $sample->delete();
            return response()->json(['success' => true, 'message' => 'Kayıt silindi.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Hata.'], 500);
        }
    }

    // TOPLU YAZDIRMA EKRANI
    public function printBulk(Request $request)
    {
        if (!$request->has('ids')) {
            abort(404);
        }

        $ids = explode(',', $request->ids);
        $samples = Sample::with('offer.customer')
                         ->whereIn('id', $ids)
                         ->get();

        return view('samples::samples.print_bulk', compact('samples'));
    }

    /**
     * AJAX: İlave Parametre Arama (Select2 İçin)
     */
    public function searchParameters(Request $request)
    {
        $search = $request->q;
        
        $query = \App\Models\ScopeParameter::withoutGlobalScopes()->where('is_active', true);

        if (!empty($search)) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $parameters = $query->select('id', 'name')->limit(50)->get();

        $formatted = [];
        foreach ($parameters as $param) {
            $formatted[] = ['id' => $param->id, 'text' => $param->name];
        }

        return response()->json(['results' => $formatted]);
    }

    // YENİ CİHAZ (GoDEX 4'lü Etiket) İÇİN TOPLU YAZDIRMA
    public function printBulkV2(Request $request)
    {
        if (!$request->has('ids')) {
            abort(404);
        }

        $ids = explode(',', $request->ids);
        $samples = \App\Models\Sample::with('offer.customer')
                         ->whereIn('id', $ids)
                         ->get();

        $chunks = $samples->chunk(4);

        return view('samples::samples.print_bulk_v2', compact('chunks'));
    }

    /**
     * AJAX: Numune Statüsünü Dinamik Olarak Güncelle (Raporlama Sayfası İçin)
     */
    public function updateStatus(Request $request, $id)
    {
        $sample = Sample::findOrFail($id);
        $this->authorizeBranchAction('samples', 'update_level', $sample);
        $request->validate([
            'status' => 'required|string'
        ]);

        $sample->status = $request->status;
        $sample->save();

        return response()->json([
            'status' => 'success', 
            'message' => 'Numune durumu güncellendi.'
        ]);
    }
}