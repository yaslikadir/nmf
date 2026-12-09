<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Inventory\Support\BranchScoped;

class Inventory extends Model
{
    use BranchScoped;

    protected $guarded = ['branch_id'];

    protected $casts = [
        'quantity' => 'decimal:2',
        'expiration_date' => 'date',
    ];

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
