<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Samples\Support\BranchScoped;

class SampleTransaction extends Model
{
    use BranchScoped;
    
    protected $guarded = []; 

    public function user() {
        return $this->belongsTo(User::class);
    }
}