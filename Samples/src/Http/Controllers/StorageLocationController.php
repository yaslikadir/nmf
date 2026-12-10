<?php

namespace Modules\Samples\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\StorageLocation;
use Illuminate\Http\Request;
use Modules\Samples\Support\BranchAuthorization;

class StorageLocationController extends Controller
{
    use BranchAuthorization;

    /**
     * Depolama Alanları Listesi
     */
    public function index()
    {
        $this->authorizeBranchAction('samples', 'view_level');
        $locations = StorageLocation::latest()->get();
        return view('samples::storage_locations.index', compact('locations'));
    }

    /**
     * Yeni Lokasyon Kaydetme (Otomatik Kodlu)
     */
    public function store(Request $request)
    {
        $this->authorizeBranchAction('samples', 'create_level');
        $request->validate([
            'name' => 'required|string|max:255',
            // 'code' validasyonunu kaldırdık çünkü otomatik üreteceğiz
            'type' => 'required', 
        ]);

        // --- OTOMATİK KOD ÜRETİMİ ---
        // Mevcut en büyük ID'yi bul, 1 ekle ve formatla (LOC-001 gibi)
        $lastId = StorageLocation::max('id') ?? 0;
        $nextId = $lastId + 1;
        $autoCode = 'LOC-' . str_pad($nextId, 3, '0', STR_PAD_LEFT); 
        // Eğer 4 haneli istersen '3'ü '4' yap: LOC-0001 olur.

        StorageLocation::create([
            'name' => $request->name,
            'code' => $autoCode, // Otomatik kod buraya atandı
            'type' => $request->type,
            'conditions' => $request->conditions,
            'is_active' => true
        ]);

        return back()->with('success', 'Depolama alanı başarıyla oluşturuldu. Atanan Kod: ' . $autoCode);
    }

    /**
     * Lokasyon Silme
     */
    public function destroy($id)
    {
        $location = StorageLocation::findOrFail($id);
        $this->authorizeBranchAction('samples', 'delete_level', $location);
        
        if($location->samples()->exists()) {
            return back()->with('error', 'Bu lokasyonda kayıtlı numuneler var, silinemez!');
        }

        $location->delete();
        return back()->with('success', 'Lokasyon silindi.');
    }
}