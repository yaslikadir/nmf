<?php

namespace Modules\Sales\Http\Controllers; // YENİ NAMESPACE

use App\Http\Controllers\Controller;
use Modules\Sales\Models\CustomerRequest;
use Modules\Sales\Models\Offer;
use Modules\Customers\Models\Customer;
use Modules\Sales\Support\BranchAuthorization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Sales\Services\OfferNumberGenerator;

class CustomerRequestController extends Controller
{
    use BranchAuthorization;

    // LİSTELEME
    public function index()
    {
        $this->authorizeBranchAction('requests', 'view_level');

        // İlişkileriyle beraber çekiyoruz (Performans için eager loading)
        $requests = CustomerRequest::with(['customer', 'creator', 'offer'])->latest()->paginate(15);
        return view('sales::requests.index', compact('requests')); // YENİ VİEW YOLU
    }

    // YENİ EKLEME SAYFASI
    public function create()
    {
        $this->authorizeBranchAction('requests', 'create_level');

        // Talep No Üret (TLP-YYYY-0001) - Global DB::table ile silinenleri de dikkate alır
        $year = date('Y');
        $prefix = 'TLP-';

        $lastReq = DB::table('customer_requests')
            ->whereYear('created_at', $year)
            ->where('request_no', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastReq && $lastReq->request_no) {
            $parts = explode('-', $lastReq->request_no);
            $number = (int) end($parts) + 1;
        } else {
            $number = 1;
        }
        
        $newRequestNo = $prefix . $year . '-' . str_pad($number, 4, '0', STR_PAD_LEFT);

        $customers = Customer::where('is_active', 1)->orderBy('name')->get();
        
        return view('sales::requests.create', compact('customers', 'newRequestNo')); // YENİ VİEW YOLU
    }

    // KAYDETME İŞLEMİ
    public function store(Request $request)
    {
        $branchId = $this->authorizeBranchAction('requests', 'create_level');

        $request->validate([
            'customer_id' => 'required|integer',
            'request_date' => 'required',
            'request_type' => 'required',
            'request_source' => 'required',
        ]);

        $customer = Customer::query()->whereKey($request->customer_id)->firstOrFail();
        abort_unless((string) $customer->branch_id === (string) $branchId, 404);

        $req = new CustomerRequest();
        $req->fill($request->only($req->getFillable()));
        $req->branch_id = $branchId;
        $req->customer_id = $customer->id;

        // --- TLP (Talep) KODU OLUŞTURMA MANTIĞI ---
        $year = date('Y');
        $prefix = 'TLP-';

        // ÇÖZÜM BURADA: Model yerine doğrudan DB::table kullanıyoruz!
        // Bu sayede SoftDelete (silinmiş) veya pasif yapılmış kayıtları bile atlamaz, numarayı kaldığı yerden artırır.
        $lastRequest = DB::table('customer_requests')
                        ->whereYear('created_at', $year)
                        ->where('request_no', 'like', $prefix . '%')
                        ->orderBy('id', 'desc')
                        ->first();

        if ($lastRequest && $lastRequest->request_no) {
            $parts = explode('-', $lastRequest->request_no);
            $lastSequence = (int) end($parts);
            $sequence = $lastSequence + 1;
        } else {
            $sequence = 1;
        }

        // En güncel ve benzersiz numarayı atıyoruz
        $req->request_no = $prefix . $year . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
        while (DB::table('customer_requests')->where('request_no', $req->request_no)->exists()) {
            $sequence++;
            $req->request_no = $prefix . $year . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
        }
        
        $req->created_by = Auth::id();
        $req->request_status = 'Beklemede'; // İlk kayıt
        $req->save();

        return redirect()->route('admin.requests.index')
            ->with('success', 'Talep başarıyla oluşturuldu. Kod: ' . $req->request_no);
    }

    // DÜZENLEME SAYFASI
    public function edit($id)
    {
        $request = CustomerRequest::with(['customer.contacts', 'offer'])->findOrFail($id);
        $this->authorizeBranchAction('requests', 'view_level', $request);

        $customers = Customer::where('is_active', 1)->orderBy('name')->get();

        return view('sales::requests.edit', compact('request', 'customers')); // YENİ VİEW YOLU
    }

    // GÜNCELLEME İŞLEMİ
    public function update(Request $request, $id)
    {
        $req = CustomerRequest::findOrFail($id);
        $branchId = $this->authorizeBranchAction('requests', 'update_level', $req);

        $customer = Customer::query()->whereKey($request->customer_id)->firstOrFail();
        abort_unless((string) $customer->branch_id === (string) $branchId, 404);
        $req->fill($request->only([
            'contact_id', 'request_date', 'request_type', 'request_source',
            'request_status', 'subject', 'description', 'type', 'priority',
            'status', 'due_date', 'resolved_at'
        ]));
        $req->branch_id = $branchId;
        $req->customer_id = $customer->id;

        $req->save();

        return redirect()->route('admin.requests.edit', $id)->with('success', 'Talep bilgileri güncellendi.');
    }

    // SİLME İŞLEMİ
    public function destroy($id)
    {
        $req = CustomerRequest::findOrFail($id);
        $this->authorizeBranchAction('requests', 'delete_level', $req);

        if($req->converted_offer_id) {
            return back()->with('error', 'Teklife dönüşmüş bir talep silinemez. Önce teklifi silmelisiniz.');
        }

        $req->delete();
        return redirect()->route('admin.requests.index')->with('success', 'Talep silindi.');
    }

    // --- KRİTİK NOKTA: TALEBİ TEKLİFE DÖNÜŞTÜR ---
    public function convertToOffer($id, OfferNumberGenerator $offerNumbers)
    {
        $talep = CustomerRequest::findOrFail($id);
        $branchId = $this->authorizeBranchAction('requests', 'update_level', $talep);

        if($talep->converted_offer_id) {
            return back()->with('error', 'Bu talep zaten teklife dönüştürülmüş.');
        }

        // Teklif oluşturma ve talep dönüşümünü tek transaction içinde yap; numara
        // yıl bazlı ortak sayaçtan sunucu tarafında ayrılır.
        [$offer, $newOfferNo] = DB::transaction(function () use ($talep, $branchId, $offerNumbers) {
            $lockedRequest = CustomerRequest::whereKey($talep->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $lockedRequest->converted_offer_id, 409, 'Bu talep zaten teklife dönüştürülmüş.');
            $newOfferNo = $offerNumbers->next();

            $offer = new Offer();
            $offer->branch_id = $branchId;
            $offer->offer_no = $newOfferNo;
            $offer->request_no = $lockedRequest->request_no;
            $offer->customer_id = $lockedRequest->customer_id;
            $offer->contact_id = $lockedRequest->contact_id;
            $offer->subject = 'Talep Dönüşümü: ' . $lockedRequest->request_type;
            $offer->offer_date = now();
            $offer->status = 'Açık';
            $offer->created_by = Auth::id();
            $offer->description = $lockedRequest->description;
            $offer->subtotal = 0;
            $offer->tax_total = 0;
            $offer->grand_total = 0;
            $offer->discount_total = 0;
            $offer->document_discount = 0;
            $offer->save();

            $lockedRequest->request_status = 'Onaylandı';
            $lockedRequest->converted_offer_id = $offer->id;
            $lockedRequest->save();

            return [$offer, $newOfferNo];
        });

        return redirect()->route('admin.offers.edit', $offer->id)
                         ->with('success', "Talep onaylandı ve taslak teklif oluşturuldu. Kod: {$newOfferNo}");
    }
}
