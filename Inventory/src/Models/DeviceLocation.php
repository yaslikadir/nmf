<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Inventory\Support\BranchScoped;

class DeviceLocation extends Model
{
    use BranchScoped;
    protected $fillable = ['name'];
}