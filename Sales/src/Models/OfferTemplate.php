<?php

namespace Modules\Sales\Models;

use App\Traits\HasPermissionScope;
use App\Traits\HasBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class OfferTemplate extends Model
{
    use HasPermissionScope, HasBranch;

    protected $fillable = [
        'branch_id', 'name', 'subject', 'content', 'html_content', 'css_content', 'notes', 'terms', 'file_path', 'type', 'is_active', 'created_by'

    ];

    protected static function booted()
    {
        static::addGlobalScope('permission_filter', function (Builder $builder) {
            if (Auth::check() && !app()->runningInConsole()) {
                $builder->withPermission('offer_templates');
            }
        });
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}