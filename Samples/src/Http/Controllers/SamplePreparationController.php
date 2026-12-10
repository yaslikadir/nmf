<?php

namespace Modules\Samples\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Sample;
use Modules\Sales\Models\Offer;
use App\Models\SamplePreparation;
use App\Models\Device;
use App\Models\User;
use App\Models\SampleTransaction;
use App\Models\Material; 
use App\Models\StockMovement; 
use App\Models\Inventory;
use App\Models\AnalysisMethod; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Samples\Support\BranchAuthorization;

class SamplePreparationController extends Controller
{
    use BranchAuthorization;

    public function index()
    {
        $branchId = $this->authorizeBranchAction('samples', 'view_level');

        // Analistin 'offers' modülü yetkisi olmasa bile laboratuvar işlerini görebilmesi için withoutGlobalScopes() + branch_id kullanıyoruz
        $activeOffers = Offer::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('branch_id', $branchId)
            ->select('id', 'offer_no', 'customer_id', 'status', 'created_at')
            ->whereHas('samples', function($q) {
                $q->where('status', 'Kabul Edildi')
                  ->whereNull('lab_accepted_at') 
                  ->where(function($subQ) {
                      $subQ->whereNull('global_status')->orWhere('global_status', '!=', 'İmha Edildi');
                  });
            })->orderBy('id', 'desc')->get();

        $labReceivedSamples = Sample::with([
                'offer' => function($q) {
                    $q->withoutGlobalScopes()->select('id', 'offer_no', 'customer_id');
                },
                'acceptor:id,name', 
                'labAcceptor:id,name'
            ])
            ->whereNotNull('lab_accepted_at')
            ->orderBy('lab_accepted_at', 'desc')
            ->take(200)
            ->get()
            ->groupBy('offer_id');

        // Sadece lokasyonu "Laboratuvar" (ID: 53) olan aktif cihazları getir
        $devices = Device::select('id', 'name', 'device_location_id', 'is_active')
            ->where('is_active', true)
            ->where('device_location_id', 53)
            ->get();

        $users = User::select('id', 'name')->where('is_active', true)->orderBy('name')->get(); 

        // 1. Ön işlem bekleyen teklifler (withCount ile N+1 olmadan sadece işlem bekleyen numune sayısını tek sorguda alır)
        $offersForPrep = Offer::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('branch_id', $branchId)
            ->select('id', 'offer_no', 'customer_id', 'status', 'created_at')
            ->withCount(['samples as pending_prep_count' => function($q) {
                $q->whereIn('global_status', ['Laboratuvara Alındı', 'Ön İşlem Bekliyor', 'Ön İşlemde']);
            }])
            ->whereHas('samples', function($q) {
                $q->whereIn('global_status', ['Laboratuvara Alındı', 'Ön İşlem Bekliyor', 'Ön İşlemde']);
            })->orderBy('id', 'desc')->get();

        // 2. Tamamlanan işlemleri olan teklifler ve işlem sayıları (TEK GROUP BY sorgusu)
        $completedPrepCounts = SamplePreparation::where('sample_preparations.status', 'Tamamlandı')
            ->join('samples', 'sample_preparations.sample_id', '=', 'samples.id')
            ->whereNotNull('samples.offer_id')
            ->select('samples.offer_id', DB::raw('COUNT(sample_preparations.id) as total_preps'))
            ->groupBy('samples.offer_id')
            ->pluck('total_preps', 'offer_id');
            
        $completedOffersForPrep = Offer::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('branch_id', $branchId)
            ->select('id', 'offer_no', 'customer_id', 'status', 'created_at')
            ->whereIn('id', $completedPrepCounts->keys())
            ->orderBy('id', 'desc')
            ->take(150)
            ->get()
            ->each(function($offer) use ($completedPrepCounts) {
                $offer->completed_preps_count = $completedPrepCounts[$offer->id] ?? 0;
            });

        // 3. Kimyasallar (Stoktan düşmek için - sku, expiry_date ve total_stock korundu)
        $chemicals = Material::whereHas('category', function($q) {
                $q->whereIn('slug', ['kimyasal', 'referans-malzeme']);
            })
            ->where(function($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->orderBy('name', 'asc')->get();

        // 4. Dinamik Metotları Çek
        $methods = AnalysisMethod::select('id', 'code', 'name', 'status')
            ->whereIn('status', ['Published', 'Pending'])
            ->orderBy('code')->get();

        return view('samples::sample_preparations.index', compact(
            'activeOffers', 'labReceivedSamples', 'devices', 'users', 
            'offersForPrep', 'completedOffersForPrep', 'chemicals', 'methods'
        ));
    }

    public function getPendingReceiptSamples(Request $request)
    {
        $this->authorizeBranchAction('samples', 'view_level');
        $offerId = $request->offer_id;
        if (!$offerId) return response()->json(['status' => 'error', 'message' => 'Geçersiz Teklif']);

        $samples = Sample::with([
                'offer' => function($q) {
                    $q->withoutGlobalScopes()->select('id', 'offer_no', 'customer_id');
                },
                'acceptor:id,name', 
                'storageLocation:id,name'
            ])
            ->where('offer_id', $offerId)
            ->where('status', 'Kabul Edildi')
            ->whereNull('lab_accepted_at')
            ->get();

        if ($samples->isEmpty()) return response()->json(['status' => 'empty', 'message' => 'Bu teklife ait laboratuvara teslim alınacak yeni numune yok.']);
        return response()->json(['status' => 'success', 'data' => $samples]);
    }

    public function receiveSamples(Request $request)
    {
        $this->authorizeBranchAction('samples', 'update_level');
        $request->validate(['sample_ids' => 'required|array|min:1']);

        try {
            DB::beginTransaction();
            $userId = Auth::id();
            $count = 0;

            $samples = Sample::with('storageLocation:id,name')->whereIn('id', $request->sample_ids)->get();

            foreach($samples as $sample) {
                if ($sample->lab_accepted_at != null) continue;

                $sample->update([
                    'lab_accepted_by' => $userId,
                    'lab_accepted_at' => now(),
                    'lab_acceptance_note' => $request->note,
                    'global_status' => 'Laboratuvara Alındı'
                ]);

                SampleTransaction::create([
                    'sample_id' => $sample->id,
                    'user_id' => $userId,
                    'action_type' => 'LAB_HANDOVER',
                    'from_location' => $sample->storageLocation->name ?? 'Numune Kabul',
                    'to_location' => 'Laboratuvar İşlem Alanı',
                    'description' => "Numune analizci tarafından teslim alındı. Not: " . ($request->note ?? '-')
                ]);
                $count++;
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => $count . ' adet numune laboratuvara teslim alındı.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Hata: ' . $e->getMessage()], 500);
        }
    }

    public function getAcceptedSamples(Request $request)
    {
        $this->authorizeBranchAction('samples', 'view_level');
        $offerId = $request->offer_id;
        if (!$offerId) return response()->json(['status' => 'error', 'message' => 'Geçersiz Teklif']);

        $samples = Sample::with([
                'offer' => function($q) {
                    $q->withoutGlobalScopes()->select('id', 'offer_no', 'customer_id');
                }
            ])
            ->where('offer_id', $offerId)
            ->where('status', 'Kabul Edildi')
            ->whereNotNull('lab_accepted_at')
            ->where(function($q) {
                $q->where('global_status', 'Laboratuvara Alındı')
                  ->orWhereNull('global_status');
            })->get();

        if ($samples->isEmpty()) return response()->json(['status' => 'empty', 'message' => 'Önce numuneleri teslim almalısınız. İşlem atanacak numune bulunamadı.']);
        return response()->json(['status' => 'success', 'data' => $samples]);
    }

    public function getOfferSamplesForPrep($offerId)
    {
        $this->authorizeBranchAction('samples', 'view_level');
        $samples = Sample::where('offer_id', $offerId)
            ->whereIn('global_status', ['Laboratuvara Alındı', 'Ön İşlem Bekliyor', 'Ön İşlemde'])
            ->get();

        if ($samples->isEmpty()) {
            return response()->json(['status' => 'empty', 'message' => 'Bu teklife ait işlem bekleyen numune bulunamadı.']);
        }

        // Tüm alt parametreleri tek sorguda çekip eşleştiriyoruz (N+1 Çözümü)
        $allSubIds = $samples->pluck('selected_sub_parameters')->flatten()->filter()->unique()->values()->toArray();
        $subParametersMap = !empty($allSubIds)
            ? \App\Models\SubParameter::whereIn('id', $allSubIds)->pluck('name', 'id')->toArray()
            : [];

        foreach($samples as $sample) {
            $sample->sub_parameter_names = '-';
            if (!empty($sample->selected_sub_parameters) && is_array($sample->selected_sub_parameters)) {
                $names = [];
                foreach ($sample->selected_sub_parameters as $subId) {
                    if (isset($subParametersMap[$subId])) {
                        $names[] = $subParametersMap[$subId];
                    }
                }
                if (count($names) > 0) {
                    $sample->sub_parameter_names = implode(', ', $names);
                }
            }
        }

        return response()->json(['status' => 'success', 'data' => $samples]);
    }

    public function bulkComplete(Request $request)
    {
        $this->authorizeBranchAction('samples', 'update_level');
        $request->validate([
            'sample_ids' => 'required|array|min:1',
            'process_name' => 'required|string',
            'materials' => 'nullable|array',
            'material_quantities' => 'nullable|array',
            'material_usage_units' => 'nullable|array'
        ]);

        try {
            DB::beginTransaction();
            $userId = Auth::id();
            $count = 0;

            $materialsArr = $request->input('materials', []);
            $quantitiesArr = $request->input('material_quantities', []);
            $usageUnitsArr = $request->input('material_usage_units', []);

            $samples = Sample::with([
                'offer' => function($q) {
                    $q->withoutGlobalScopes()->select('id', 'offer_no');
                }
            ])->whereIn('id', $request->sample_ids)->get();

            foreach ($samples as $sample) {
                $prep = SamplePreparation::firstOrNew([
                    'sample_id' => $sample->id,
                    'status' => 'Bekliyor'
                ]);

                $prep->process_name = $request->process_name;
                $prep->technician_id = $request->technician_id ?? $userId;
                $prep->device_id = $request->device_id;
                $prep->method_used = $request->method_used;
                $prep->observations = $request->observations;
                $prep->secret_note = $request->secret_note; 
                $prep->status = 'Tamamlandı';
                $prep->started_at = $prep->started_at ?? now();
                $prep->completed_at = now();
                $prep->save();

                $sample->update(['global_status' => 'Analize Hazır']);

                SampleTransaction::create([
                    'sample_id' => $sample->id,
                    'user_id' => $userId,
                    'action_type' => 'PREP_COMPLETE',
                    'from_location' => 'Ön Hazırlık',
                    'to_location' => 'Analiz Sırası',
                    'description' => "{$prep->process_name} toplu olarak tamamlandı. Numune analize hazır."
                ]);

                if (!empty($materialsArr) && is_array($materialsArr)) {
                    foreach ($materialsArr as $index => $matId) {
                        if (empty($matId)) continue; 
                        
                        $rawQty = isset($quantitiesArr[$index]) ? str_replace(',', '.', $quantitiesArr[$index]) : '0';
                        $inputQty = floatval($rawQty);
                        $usageUnit = isset($usageUnitsArr[$index]) ? strtolower(trim($usageUnitsArr[$index])) : '';
                        
                        if ($inputQty > 0) {
                            $material = Material::find($matId);
                            if ($material) {
                                $baseUnit = strtolower(trim($material->unit));
                                $finalQtyToDeduct = $inputQty;

                                if (in_array($baseUnit, ['litre', 'l', 'lt']) && $usageUnit === 'ml') {
                                    $finalQtyToDeduct = $inputQty / 1000;
                                } elseif (in_array($baseUnit, ['kg', 'kilogram']) && $usageUnit === 'gr') {
                                    $finalQtyToDeduct = $inputQty / 1000;
                                } elseif (in_array($baseUnit, ['kg', 'kilogram']) && $usageUnit === 'mg') {
                                    $finalQtyToDeduct = $inputQty / 1000000;
                                } elseif (in_array($baseUnit, ['gr', 'gram']) && $usageUnit === 'mg') {
                                    $finalQtyToDeduct = $inputQty / 1000;
                                }

                                $offerNo = $sample->offer ? $sample->offer->offer_no : 'Belirtilmemiş';
                                $logDescPrefix = "Teklif: {$offerNo} | Barkod: {$sample->barcode} numunesi {$prep->process_name} işlemi için";
                                $logDesc = "{$logDescPrefix} kullanıldı. (Girdi: {$inputQty} {$usageUnit})";

                                StockMovement::create([
                                    'material_id' => $material->id,
                                    'type' => 'out',
                                    'quantity' => -abs($finalQtyToDeduct), 
                                    'user_id' => $userId,
                                    'description' => $logDesc
                                ]);

                                $remainingToDeduct = $finalQtyToDeduct;
                                $inventories = Inventory::where('material_id', $material->id)
                                    ->where('quantity', '>', 0)
                                    ->orderBy('expiration_date', 'asc')
                                    ->get();

                                foreach ($inventories as $inv) {
                                    if ($remainingToDeduct <= 0) break;
                                    if ($inv->quantity >= $remainingToDeduct) {
                                        $inv->quantity -= $remainingToDeduct;
                                        $inv->save();
                                        $remainingToDeduct = 0;
                                    } else {
                                        $remainingToDeduct -= $inv->quantity;
                                        $inv->quantity = 0;
                                        $inv->save();
                                    }
                                }

                                if ($remainingToDeduct > 0) {
                                    Inventory::create([
                                        'material_id' => $material->id,
                                        'quantity' => -$remainingToDeduct,
                                        'lot_number' => 'OTO-EKSİ-STOK',
                                        'storage_location' => 'Sistem Zorunlu Çıkış'
                                    ]);
                                }
                            }
                        }
                    }
                }
                $count++;
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => "{$count} adet numunenin ön işlemi başarıyla tamamlandı ve kimyasallar fiziksel stoktan düşüldü."]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Hata: ' . $e->getMessage()], 500);
        }
    }

    public function getCompletedOfferPreps($offerId)
    {
        $this->authorizeBranchAction('samples', 'view_level');
        $preps = SamplePreparation::with(['sample', 'technician:id,name'])
            ->where('status', 'Tamamlandı')
            ->whereHas('sample', function($q) use ($offerId) {
                $q->where('offer_id', $offerId);
            })
            ->orderBy('completed_at', 'desc')
            ->get();

        if ($preps->isEmpty()) {
            return response()->json(['status' => 'empty', 'message' => 'Kayıt bulunamadı.']);
        }
        return response()->json(['status' => 'success', 'data' => $preps]);
    }

    public function revertPreparation($id)
    {
        $this->authorizeBranchAction('samples', 'update_level');
        try {
            DB::beginTransaction();

            $prep = SamplePreparation::with([
                'sample.offer' => function($q) {
                    $q->withoutGlobalScopes()->select('id', 'offer_no');
                }
            ])->findOrFail($id);

            $sample = $prep->sample;
            $processName = $prep->process_name;
            $offerNo = $sample->offer ? $sample->offer->offer_no : 'Belirtilmemiş';

            $logDescPrefix = "Teklif: {$offerNo} | Barkod: {$sample->barcode} numunesi {$processName} işlemi için";
            $movements = StockMovement::where('description', 'like', $logDescPrefix . '%')->get();

            foreach ($movements as $movement) {
                $qtyToRestore = abs($movement->quantity);
                
                $inv = Inventory::where('material_id', $movement->material_id)->orderBy('id', 'desc')->first();
                if ($inv) {
                    $inv->quantity += $qtyToRestore;
                    $inv->save();
                } else {
                    Inventory::create([
                        'material_id' => $movement->material_id,
                        'quantity' => $qtyToRestore,
                        'lot_number' => 'İADE-STOK',
                        'storage_location' => 'İptal İade Deposu'
                    ]);
                }
                
                $movement->delete();
            }

            $prep->delete();

            $otherPreps = SamplePreparation::where('sample_id', $sample->id)->where('status', 'Tamamlandı')->count();
            if ($otherPreps == 0) {
                $sample->update(['global_status' => 'Laboratuvara Alındı']);
            }

            SampleTransaction::create([
                'sample_id' => $sample->id,
                'user_id' => Auth::id(),
                'action_type' => 'PREP_REVERT',
                'from_location' => 'Analiz Sırası',
                'to_location' => 'Ön Hazırlık',
                'description' => "{$processName} işlemi İPTAL EDİLDİ. Stoklar (Lotlara) geri yüklendi."
            ]);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Ön işlem iptal edildi ve stoklar fiziksel olarak iade edildi.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Hata: ' . $e->getMessage()], 500);
        }
    }

    public function revertAllPreparations($offerId)
    {
        $this->authorizeBranchAction('samples', 'update_level');
        try {
            DB::beginTransaction();

            $preps = SamplePreparation::with([
                    'sample.offer' => function($q) {
                        $q->withoutGlobalScopes()->select('id', 'offer_no');
                    }
                ])
                ->where('status', 'Tamamlandı')
                ->whereHas('sample', function($q) use ($offerId) {
                    $q->where('offer_id', $offerId);
                })->get();

            if ($preps->isEmpty()) return response()->json(['status' => 'info', 'message' => 'Geri alınacak bir işlem bulunamadı.']);

            $count = 0;
            foreach ($preps as $prep) {
                $sample = $prep->sample;
                $processName = $prep->process_name;
                $offerNo = $sample->offer ? $sample->offer->offer_no : 'Belirtilmemiş';

                $logDescPrefix = "Teklif: {$offerNo} | Barkod: {$sample->barcode} numunesi {$processName} işlemi için";
                $movements = StockMovement::where('description', 'like', $logDescPrefix . '%')->get();
                
                foreach ($movements as $movement) {
                    $qtyToRestore = abs($movement->quantity);
                    
                    $inv = Inventory::where('material_id', $movement->material_id)->orderBy('id', 'desc')->first();
                    if ($inv) {
                        $inv->quantity += $qtyToRestore;
                        $inv->save();
                    } else {
                        Inventory::create([
                            'material_id' => $movement->material_id,
                            'quantity' => $qtyToRestore,
                            'lot_number' => 'İADE-STOK'
                        ]);
                    }
                    $movement->delete();
                }

                $prep->delete();

                $otherPreps = SamplePreparation::where('sample_id', $sample->id)->where('status', 'Tamamlandı')->count();
                if ($otherPreps == 0) {
                    $sample->update(['global_status' => 'Laboratuvara Alındı']);
                }

                SampleTransaction::create([
                    'sample_id' => $sample->id,
                    'user_id' => Auth::id(),
                    'action_type' => 'PREP_REVERT_ALL',
                    'from_location' => 'Analiz Sırası',
                    'to_location' => 'Ön Hazırlık',
                    'description' => "{$processName} işlemi TOPLU İPTAL EDİLDİ. Stoklar geri yüklendi."
                ]);
                $count++;
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => "{$count} adet işlem topluca iptal edildi ve düşülen fiziksel kimyasallar iade edildi."]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Hata: ' . $e->getMessage()], 500);
        }
    }
}