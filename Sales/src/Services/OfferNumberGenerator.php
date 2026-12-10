<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Facades\DB;

class OfferNumberGenerator
{
    /**
     * Generate the next yearly offer number, including numbers held by soft-deleted
     * offers and revision suffixes. Call inside a transaction when persisting.
     */
    public function next(?int $year = null): string
    {
        $year = $year ?? (int) now()->year;
        $prefix = 'TK-' . $year . '-';

        // A stable existing row serializes concurrent allocations across both
        // manual creation and request conversion while their transactions run.
        DB::table('offers')->orderByDesc('id')->lockForUpdate()->value('id');

        $existing = DB::table('offers')
            ->where('offer_no', 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck('offer_no');

        $max = 0;
        $pattern = '/^TK-' . preg_quote((string) $year, '/') . '-([0-9]+)(?:-R[0-9]+)?$/';
        foreach ($existing as $offerNo) {
            if (preg_match($pattern, (string) $offerNo, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        do {
            $candidate = sprintf('TK-%d-%04d', $year, ++$max);
            $exists = DB::table('offers')
                ->where('offer_no', $candidate)
                ->orWhere('offer_no', 'like', $candidate . '-R%')
                ->exists();
        } while ($exists);

        return $candidate;
    }
}
