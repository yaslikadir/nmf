<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Inventory\Support\BranchScoped;

class Definition extends Model
{
    use BranchScoped;

    protected $guarded = ['branch_id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeByGroup($query, $group)
    {
        return $query->where('group_key', $group)->orderBy('sort_order');
    }
}
