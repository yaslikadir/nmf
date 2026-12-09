<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Inventory\Support\BranchScoped;

class InventoryCategory extends Model
{
    use BranchScoped;

    protected $guarded = ['branch_id'];

    public function materials()
    {
        return $this->hasMany(Material::class, 'category_id');
    }
}
