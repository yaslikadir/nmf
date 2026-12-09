<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Samples\Support\BranchScoped;

// App\Models\StorageLocation.php
class StorageLocation extends Model {
    use BranchScoped;
    protected $guarded = [];
    
    public function samples() {
        return $this->hasMany(Sample::class);
    }
}