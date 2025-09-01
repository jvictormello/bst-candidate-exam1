<?php

namespace App\Services;

use App\DTO\PriceQuoteDTO;
use App\Models\PriceQuote;
use App\Models\Product;
use App\Models\SpotPrice;
use Illuminate\Support\Carbon;

class PricingService
{
    public function quote(string $sku, int $qty, int $toleranceBps = 50): PriceQuoteDTO
    {
        $product = Product::where('sku', $sku)->firstOrFail();
        $spot = SpotPrice::where('metal', $product->metal)->orderByDesc('as_of')->firstOrFail();

        // Integer money math only (no floats):
        // Convert weight_oz (decimal string) to thousandths of an ounce as integer
        $weightStr = (string) $product->weight_oz;
        $parts = explode('.', $weightStr, 2);
        $intPart = (int) ($parts[0] ?? '0');
        $fracPart = substr(str_pad($parts[1] ?? '', 3, '0'), 0, 3); // 3 decimal places
        $milliOz = ($intPart * 1000) + (int) $fracPart; // thousandths of an ounce

        // unit = floor(spot_cents * milli_oz / 1000) + premium_cents
        $unitFromSpot = intdiv($spot->price_per_oz_cents * $milliOz, 1000);
        $unit = $unitFromSpot + (int) $product->premium_cents;

        $q = PriceQuote::create([
            'user_id' => 1, // seeded test user
            'sku' => $sku,
            'unit_price_cents' => $unit,
            'qty' => $qty,
            'quote_expires_at' => Carbon::now('UTC')->addMinutes((int) config('app.quote_lock', 5)),
            'basis_spot_cents' => (int) $spot->price_per_oz_cents,
            'basis_version' => $spot->id,
            'tolerance_bps' => $toleranceBps,
        ]);

        return new PriceQuoteDTO((string) $q->id, $sku, $unit, $qty, $q->quote_expires_at->toIso8601String());
    }
}
