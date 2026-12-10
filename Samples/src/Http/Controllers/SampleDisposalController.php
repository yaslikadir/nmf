<?php

namespace Modules\Samples\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Sample;
use App\Models\SampleDisposal;
use App\Models\SampleTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Samples\Support\BranchAuthorization;

class SampleDisposalController extends Controller
{
    use BranchAuthorization;

    public function index()
    {
        $this->authorizeBranchAction('samples', 'view_level');

        // Onay Bekleyenler
        $pending = SampleDisposal::with(['sample:id,barcode,global_status', 'requester:id,name'])
            ->where('status', 'Pending')
            ->latest('id')
            ->get();

        // İmha Edilmeyi Bekleyenler
        $approved = SampleDisposal::with(['sample:id,barcode,global_status', 'approver:id,name'])
            ->where('status', 'Approved')
            ->latest('id')
            ->get();

        // Geçmiş (DataTables ile çakışan paginate(20) yerine son 250 kayıt çekilir)
        $completed = SampleDisposal::with(['sample:id,barcode', 'executor:id,name'])
            ->where('status', 'Completed')
            ->latest('disposal_date')
            ->take(250)
            ->get();

        // Personel Listesi (Aktif Kullanıcılar - Sadece id ve name)
        $users = User::select('id', 'name')->where('is_active', true)->orderBy('name')->get();

        return view('samples::sample_disposals.index', compact('pending', 'approved', 'completed', 'users'));
    }

    /**
     * İmha Talebi Oluştur
     */
    public function store(Request $request)
    {
        $this->authorizeBranchAction('samples', 'create_level');
        $request->validate([
            'barcode' => 'required|string|max:255',
            'disposal_reason' => 'required|string|max:2000',
            'notes' => 'nullable|string|max:5000',
        ]);

        $sample = Sample::where('barcode', trim($request->barcode))->first();
        if (!$sample) {
            return back()->with('error', 'Belirtilen barkoda ait numune sistemde bulunamadı!');
        }

        if ($sample->global_status == 'İmha Edildi') {
            return back()->with('error', 'HATA: Bu numune zaten İMHA EDİLMİŞTİR! Tekrar imha talebi açılamaz.');
        }

        if (SampleDisposal::where('sample_id', $sample->id)->where('status', '!=', 'Completed')->exists()) {
            return back()->with('error', 'Bu numune için zaten açık (onay bekleyen) bir imha talebi var.');
        }

        SampleDisposal::create([
            'sample_id' => $sample->id,
            'requested_by' => Auth::id(),
            'disposal_reason' => $request->disposal_reason,
            'notes' => $request->notes,
            'status' => 'Pending'
        ]);

        return back()->with('success', 'İmha talebi oluşturuldu, yönetici onayı bekleniyor.');
    }

    /**
     * Talebi Onayla
     */
    public function approve(Request $request, $id)
    {
        $disposal = SampleDisposal::findOrFail($id);
        $this->authorizeBranchAction('samples', 'update_level', $disposal);
        $request->validate([
            'approved_by' => 'required|exists:users,id'
        ]);

        $disposal->update([
            'status' => 'Approved',
            'approved_by' => $request->approved_by,
            'approval_date' => now()
        ]);

        return back()->with('success', 'İmha talebi onaylandı. Atık yönetimine sevk edildi.');
    }

    /**
     * İmhayı Gerçekleştir
     */
    public function complete(Request $request, $id)
    {
        $disposal = SampleDisposal::with('sample')->findOrFail($id);
        $this->authorizeBranchAction('samples', 'update_level', $disposal);
        $request->validate([
            'disposed_by' => 'required|exists:users,id'
        ]);

        try {
            DB::beginTransaction();

            $disposal->update([
                'status' => 'Completed',
                'disposed_by' => $request->disposed_by,
                'disposal_date' => now(),
                'disposal_method' => $request->disposal_method,
                'waste_code' => $request->waste_code
            ]);

            if ($disposal->sample) {
                $disposal->sample->update([
                    'global_status' => 'İmha Edildi',
                    'storage_location_id' => null 
                ]);
            }

            SampleTransaction::create([
                'sample_id' => $disposal->sample_id,
                'user_id' => Auth::id(), 
                'action_type' => 'DISPOSAL',
                'from_location' => 'Depo',
                'to_location' => 'Atık/İmha',
                'description' => "Numune imha edildi. Yöntem: {$request->disposal_method}"
            ]);

            DB::commit();
            return back()->with('success', 'Numune başarıyla imha edildi ve kayıtlardan düşüldü.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Hata: ' . $e->getMessage());
        }
    }

    public function printForm($id)
    {
        $disposal = SampleDisposal::with(['sample.offer.customer', 'requester', 'approver', 'executor'])->findOrFail($id);
        return view('samples::sample_disposals.print', compact('disposal'));
    }
}