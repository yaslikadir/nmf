<?php

namespace Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Inventory\Models\Device;

class PublicDeviceController extends Controller
{
    /**
     * QR Kod ile Herkese Açık Cihaz Doğrulama Ekranı
     */
    public function show($inventory_no)
    {
        // Şube kalkanını indiriyoruz
        $device = Device::withoutGlobalScopes()
            ->with(['location', 'responsibles'])
            ->where('inventory_no', $inventory_no)
            ->firstOrFail();

        // İŞTE ÇÖZÜM BURADA: Dosyan resources/views/public klasöründe olduğu için yolu güncelledik!
        return view('public.device-card', compact('device'));
    }
}