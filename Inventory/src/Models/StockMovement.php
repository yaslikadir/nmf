<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Inventory\Support\BranchScoped;

class StockMovement extends Model
{
    use BranchScoped;

    protected $guarded = ['branch_id'];

    protected $casts = [
        'quantity' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}
