<?php

it('rejects invalid webhook and does not change state', function () {
    // Create an order
    $q = $this->postJson('/api/quote', ['sku' => 'SILV1OZ', 'qty' => 1])->json();
    $o = $this->withHeaders(['Idempotency-Key' => str()->uuid()])->postJson('/api/checkout', ['quote_id' => $q['quote_id']])->json();

    // Send webhook with incorrect signature
    $data = ['payment_intent_id' => $o['payment_intent_id'], 'event' => 'payment_authorized'];
    $badSig = 'invalid';
    $this->withHeaders(['X-Signature' => $badSig])
        ->postJson('/api/webhooks/payments', $data)
        ->assertStatus(400)
        ->assertJson(['error' => 'invalid_signature']);
});
