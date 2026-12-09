<?php

namespace Modules\Samples\Support;

use Illuminate\Database\Eloquent\Builder;

trait BranchScoped
{
    protected static function bootBranchScoped(): void
    {
        static::addGlobalScope('branch_scope', function (Builder $builder) {
            $branchId = session('active_branch_id');

            if ($branchId !== null && $branchId !== '') {
                $builder->where(
                    $builder->getModel()->getTable() . '.branch_id',
                    $branchId
                );
            } else {
                // Aktif şube yoksa güvenli varsayılan: hiçbir kayıt döndürme.
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            $branchId = session('active_branch_id');
            abort_unless($branchId !== null && $branchId !== '', 403, 'Aktif şube seçilmemiş.');
            $model->branch_id = $branchId;
        });
    }
}
