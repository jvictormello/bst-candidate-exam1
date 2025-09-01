# Ecom Volatile Pricing Starter

**Stack**: Laravel 11, Vue 3 (Inertia), SQLite (tests). Money in integer cents. Idempotent checkout. Mock fulfillment inventory.

## Setup

```bash
make setup       # install deps, .env, migrate/seed
make run         # backend at http://127.0.0.1:8000
npm run dev      # Vite (UI)
make test        # PHPUnit/Pest
```

## Endpoints

- `POST /api/quote {sku, qty}` → quote with 5-min lock
- `POST /api/checkout {quote_id}` (header `Idempotency-Key` required)
- `GET /api/mock-fulfillment/availability/{sku}`
- `POST /api/mock-fulfillment/availability {sku, available_qty}`
- `POST /api/webhooks/payments`

## Implementation notes (Exam1)

- Money: all values in integer cents; no floats in pricing/checkout.
- Time: UTC; `now() == quote_expires_at` counts as expired.
- Tolerance: compare bps between current spot and the quote’s `basis_spot_cents`/`basis_version`.
- Concurrency: `lockForUpdate` + `DB::transaction` around checkout.
- Idempotency: map `Idempotency-Key → order_id` (24h cache) and persist in `idempotency_keys`.
- Errors: 4xx with a single `error` key (`REQUOTE_REQUIRED`, `OUT_OF_STOCK`, `invalid_signature`, `unknown_intent`).
- Observability: INFO logs for fulfillment calls and webhook results.

## Manual UI checks

- Countdown: shows `mm:ss`; at `00:00`, checkout is disabled and “Quote expired — get a new quote.” appears with a re‑quote action.
- Friendly errors: trigger `REQUOTE_REQUIRED` (let it expire) and `OUT_OF_STOCK` (POST mock availability with `available_qty=0`); friendly text and CTA appear.
- Loading/disabled: during checkout, the button is disabled and shows “Processing…”.

## Acceptance tests (must pass)

1. Integer money — `tests/Feature/Pricing/IntegerMoneyTest.php`
2. Quote expiry — `tests/Feature/Checkout/QuoteExpiryTest.php`
3. Tolerance breach — `tests/Feature/Checkout/ToleranceBreachTest.php`
4. Idempotency — `tests/Feature/Checkout/IdempotencyTest.php`
5. Inventory check — `tests/Feature/Checkout/InventoryCheckTest.php`
6. Webhook (valid signature) — `tests/Feature/Webhooks/SignatureTest.php`
7. Webhook (invalid signature) — `tests/Feature/Webhooks/InvalidSignatureTest.php`
8. Totals integrity — `tests/Feature/Checkout/TotalsIntegrityTest.php`

## AI Assistance

This solution was developed with assistance from an AI coding tool (OpenAI Codex CLI) to accelerate repository analysis, implementation, and test authoring. All design decisions and final changes were reviewed by the author.
