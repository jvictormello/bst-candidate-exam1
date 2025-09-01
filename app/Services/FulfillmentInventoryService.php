<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class FulfillmentInventoryService
{
    public function checkAvailability(string $sku, int $qty): bool
    {
        // In tests, read mock stock directly from cache (no outbound HTTP)
        if (app()->environment('testing')) {
            $available = (int) cache()->get("stock:$sku", 10);
            info('fulfillment.availability.testing', ['sku' => $sku, 'requested_qty' => $qty, 'available' => $available]);
            return $available >= $qty;
        }

        // mocked local endpoint (dev)
        $res = Http::acceptJson()->get(url("/api/mock-fulfillment/availability/{$sku}"));
        info('fulfillment.availability', ['sku' => $sku, 'requested_qty' => $qty, 'status' => $res->status()]);
        if (! $res->ok()) {
            return false;
        }

        return (int) $res->json('available_qty', 0) >= $qty;
    }
}
