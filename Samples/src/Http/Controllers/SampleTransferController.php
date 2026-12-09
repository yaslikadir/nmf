<?php

namespace Modules\Samples\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Sample;
use App\Models\SampleTransfer;
use App\Models\StorageLocation;
use App\Models\SampleTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Samples\Support\BranchAuthorization;

class SampleTransferController extends Controller
{
    use BranchAuthorization;

    /**
     * Transfer Paneli (OPTİMİZE EDİLDİ)
     */
    public function index()
    {
        $this->authorizeBranchAction('samples', 'view_level');

        // 1. Bekleyenler
        $pendingTransfers = SampleTransfer::with([
                'sample:id,barcode,storage_location_id', 
                'fromLocation:id,name,code', 
                'toLocation:id,name,code', 
                'requester:id,name'
            ])
            ->where('status', 'Pending')
            ->latest('id')
            ->get();

        // 2. Yoldakiler
        $incomingTransfers = SampleTransfer::with([
                'sample:id,barcode,storage_location_id', 
                'fromLocation:id,name,code', 
                'toLocation:id,name,code', 
                'requester:id,name', 
                'transporter:id,name'
            ])
            ->where('status', 'InTransit')
            ->latest('id')
            ->get();

        // 3. Tamamlananlar (Sınırsız get() yerine son 250 kayıt ile sınırlandırıldı)
        $completedTransfers = SampleTransfer::with([
                'sample:id,barcode', 
                'fromLocation:id,name,code', 
                'toLocation:id,name,code', 
                'requester:id,name', 
                'transporter:id,name', 
                'receiver:id,name'
            ])
            ->whereIn('status', ['Delivered', 'Rejected'])
            ->latest('id')
            ->take(250)
            ->get();

        $locations = StorageLocation::select('id', 'name', 'code')->where('is_active', true)->get();

        return view('samples::sample_transfers.index', compact(
            'pendingTransfers', 'incomingTransfers', 'completedTransfers', 'locations'
        ));
    }

    /**
     * Transfer Talebi Oluştur (Adım 1)
     */
    public function store(Request $request)
    {
        $branchId = $this->authorizeBranchAction('samples', 'create_level');
        $request->validate([
            'barcode' => 'required|string|max:255',
            'to_location_id' => 'required|integer',
            'notes' => 'nullable|string|max:5000',
            'transport_conditions' => 'nullable|string|max:1000',
        ]);

        $sample = Sample::where('barcode', trim($request->barcode))->first();
        if (!$sample) {
            return back()->with('error', 'Belirtilen barkoda ait numune sistemde bulunamadı!');
        }

        $toLocation = StorageLocation::findOrFail((int) $request->to_location_id);

        if ($sample->storage_location_id == $toLocation->id) {
            return back()->with('error', 'Numune zaten seçilen lokasyonda bulunuyor.');
        }

        if ($sample->global_status == 'İmha Edildi') {
            return back()->with('error', 'HATA: İmha edilmiş bir numune transfer edilemez!');
        }

        SampleTransfer::create([
            'sample_id' => $sample->id,
            'from_location_id' => $sample->storage_location_id,
            'to_location_id' => $toLocation->id,
            'branch_id' => $branchId,
            'requested_by' => Auth::id(),
            'status' => 'Pending',
            'notes' => $request->notes,
            'transport_conditions' => $request->transport_conditions
        ]);

        return back()->with('success', 'Transfer talebi oluşturuldu. Lojistik onayı bekleniyor.');
    }

    /**
     * Transferi Başlat / Yola Çıkar (Adım 2)
     */
    public function startTransfer($id)
    {
        $transfer = SampleTransfer::with(['fromLocation:id,name', 'toLocation:id,name'])->findOrFail($id);
        $this->authorizeBranchAction('samples', 'update_level', $transfer);

        $transfer->update([
            'status' => 'InTransit',
            'transferred_by' => Auth::id(),
            'transfer_date' => now()
        ]);

        SampleTransaction::create([
            'sample_id' => $transfer->sample_id,
            'user_id' => Auth::id(),
            'action_type' => 'TRANSFER_START',
            'from_location' => $transfer->fromLocation->name ?? '?',
            'to_location' => 'Yolda',
            'description' => 'Transfer başladı. Hedef: ' . ($transfer->toLocation->name ?? 'Dış Merkez')
        ]);

        return back()->with('success', 'Numune yola çıkarıldı.');
    }

    /**
     * Numuneyi Teslim Al ve Onayla (Adım 3)
     */
    public function completeTransfer(Request $request, $id)
    {
        $transfer = SampleTransfer::with('toLocation:id,name')->findOrFail($id);
        $this->authorizeBranchAction('samples', 'update_level', $transfer);
        $request->validate(['condition_result' => 'nullable|string|max:1000']);

        try {
            DB::beginTransaction();

            $transfer->update([
                'status' => 'Delivered',
                'received_by' => Auth::id(),
                'received_date' => now(),
                'condition_check_result' => $request->condition_result
            ]);

            $sample = Sample::find($transfer->sample_id);
            if ($sample) {
                $sample->update([
                    'storage_location_id' => $transfer->to_location_id,
                    'storage_conditions' => 'Transfer Sonrası: ' . $request->condition_result
                ]);

                SampleTransaction::create([
                    'sample_id' => $sample->id,
                    'user_id' => Auth::id(),
                    'action_type' => 'TRANSFER_COMPLETE',
                    'from_location' => 'Transfer',
                    'to_location' => $transfer->toLocation->name ?? '-',
                    'description' => 'Numune teslim alındı. Kontrol Sonucu: ' . $request->condition_result
                ]);
            }

            DB::commit();
            return back()->with('success', 'Numune başarıyla teslim alındı ve yeni lokasyonuna atandı.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Hata: ' . $e->getMessage());
        }
    }
}