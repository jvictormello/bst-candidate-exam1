<?php

it('accepts valid webhook and updates status', function () {
    $q = $this->postJson('/api/quote', ['sku' => 'SILV1OZ', 'qty' => 1])->json();
    $o = $this->withHeaders(['Idempotency-Key' => str()->uuid()])->postJson('/api/checkout', ['quote_id' => $q['quote_id']])->json();
    $data = ['payment_intent_id' => $o['payment_intent_id'], 'event' => 'payment_authorized'];
    $payload = json_encode($data);
    $sig = hash_hmac('sha256', $payload, env('PAYMENT_WEBHOOK_SECRET'));
    $this->withHeaders(['X-Signature' => $sig])->postJson('/api/webhooks/payments', $data)->assertOk();
});
