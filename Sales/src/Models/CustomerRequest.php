<?php

namespace Modules\Sales\Models;

use App\Traits\HasPermissionScope;
use App\Traits\HasBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CustomerRequest extends Model
{
    use HasPermissionScope, HasBranch;

    protected $fillable = [
                'branch_id', 'customer_id', 'contact_id', 'request_no', 'request_date',
        'request_type', 'request_source', 'request_status', 'subject', 'description',
        'type', 'priority', 'status', 'due_date', 'resolved_at', 'converted_offer_id', 'created_by'

    ];

    protected $casts = [
                'request_date' => 'datetime',
        'due_date' => 'date',

        'resolved_at' => 'datetime'
    ];

    protected static function booted()
    {
        static::addGlobalScope('permission_filter', function (Builder $builder) {
            if (Auth::check() && !app()->runningInConsole()) {
                $builder->withPermission('requests');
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

        public function offer()
    {
        return $this->belongsTo(Offer::class, 'converted_offer_id');
    }

    public function creator()

    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}