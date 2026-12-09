<?php

namespace Modules\Sales\Models;

use App\Traits\HasPermissionScope;
use App\Traits\HasBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class Offer extends Model
{
    use HasPermissionScope, HasBranch, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'offer_no',
        'revision_number',
        'revision_note',
        'request_no',
        'customer_id',
        'contact_id',
        'consultant_id',
        'scope_type_id',
        'subject',
        'date',
        'offer_date',
        'valid_until',
        'reminder_date',
        'payment_method',
        'address',
        'address_type',
        'description',
        'probability',
        'probability_date',
        'consultant_name',
        'consultant_1_contact',
        'consultant_2',
        'consultant_2_contact',
        'consultant_notes',
        'loss_reason',
        'subtotal',
        'discount_total',
        'document_discount',
        'tax_total',
        'grand_total',
        'currency',
        'has_samples',
        'raw_data_file',
        'status',
        'notes',
        'terms',
        'internal_notes',
        'created_by'
    ];

    protected $casts = [
        'offer_date'       => 'date',
        'has_samples'      => 'boolean',
        'date'             => 'date',
        'valid_until'      => 'date',
        'reminder_date'    => 'date',
        'probability_date' => 'date',
        'subtotal'         => 'decimal:2',
        'discount_total'   => 'decimal:2',
        'tax_total'        => 'decimal:2',
        'grand_total'      => 'decimal:2'
    ];

    protected static function booted()
    {
        static::addGlobalScope('permission_filter', function (Builder $builder) {
            if (Auth::check() && !app()->runningInConsole()) {
                $builder->withPermission('offers');
            }
        });
    }

    public function customer()
    {
        return $this->belongsTo(\Modules\Customers\Models\Customer::class)->withoutGlobalScope('permission_filter');
    }

    public function contact()
    {
        return $this->belongsTo(\Modules\Customers\Models\Contact::class)->withoutGlobalScope('permission_filter');
    }

    /**
     * Teklife bağlı numune kayıtları.
     */
    public function samples()
    {
        return $this->hasMany(\App\Models\Sample::class, 'offer_id');
    }

    public function items()
    {
        return $this->hasMany(OfferItem::class, 'offer_id');
    }

    /**
     * Eski Analysis/raporlama ekranlarıyla geriye dönük uyumluluk.
     */
    public function offerItems()
    {
        return $this->items();
    }

    public function revisions()
    {
        return $this->hasMany(OfferRevision::class, 'offer_id');
    }

    public function scopeType()
    {
        return $this->belongsTo(\App\Models\ScopeType::class, 'scope_type_id');
    }

    public function consultant()
    {
        return $this->belongsTo(\App\Models\User::class, 'consultant_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}