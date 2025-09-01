<?php

use App\Models\Order;
use App\Models\OrderLine;

it('ensures totals integrity on orders and order_lines', function () {
    $q = $this->postJson('/api/quote', ['sku' => 'SILV10OZ', 'qty' => 2])->json();
    $r = $this->withHeaders(['Idempotency-Key' => str()->uuid()])->postJson('/api/checkout', ['quote_id' => $q['quote_id']])->json();

    $order = Order::find($r['order_id']);
    $lines = OrderLine::where('order_id', $order->id)->get();

    $sumSub = $lines->sum('subtotal_cents');
    expect($order->total_cents)->toBe($sumSub);

    foreach ($lines as $line) {
        expect($line->subtotal_cents)->toBe($line->unit_price_cents * $line->qty);
    }
});

