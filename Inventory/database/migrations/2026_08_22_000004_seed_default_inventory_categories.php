<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('inventory_categories')) {
            return;
        }

        $categories = [
            [
                'name' => 'Kimyasal',
                'slug' => 'kimyasal',
                'description' => 'Laboratuvarda kullanılan kimyasal malzemeler.',
            ],
            [
                'name' => 'Referans Malzeme (RM/CRM)',
                'slug' => 'referans-malzeme',
                'description' => 'RM ve CRM kapsamındaki referans malzemeler.',
            ],
            [
                'name' => 'Sarf Malzeme',
                'slug' => 'sarf-malzemesi',
                'description' => 'Laboratuvar sarf ve tüketim malzemeleri.',
            ],
        ];

        $branchIds = Schema::hasTable('branches')
            ? DB::table('branches')->pluck('id')->all()
            : [];

        // Şube tablosu yoksa null kayıt bırakılır; mevcut global kurulumlar bozulmaz.
        // Şube tablosu varsa her şubeye ayrı kategori kaydı yazılır.
        if (!$branchIds) {
            $branchIds = [null];
        }

        foreach ($branchIds as $branchId) {
            foreach ($categories as $category) {
                $query = DB::table('inventory_categories')
                    ->where('slug', $category['slug']);

                $branchId === null
                    ? $query->whereNull('branch_id')
                    : $query->where('branch_id', $branchId);

                if (!$query->exists()) {
                    DB::table('inventory_categories')->insert([
                        'branch_id' => $branchId,
                        'name' => $category['name'],
                        'slug' => $category['slug'],
                        'description' => $category['description'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('inventory_categories')) {
            return;
        }

        DB::table('inventory_categories')
            ->whereIn('slug', ['kimyasal', 'referans-malzeme', 'sarf-malzemesi'])
            ->delete();
    }
};
