<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';

const sku = ref('GOLD1OZ');
const qty = ref(1);
const quote = ref(null);
const status = ref('');
const error = ref('');
const loading = ref(false);
let timer = null as ReturnType<typeof setInterval> | null;

const expiresAt = computed(() => (quote.value ? new Date(quote.value.quote_expires_at) : null));
const remainingMs = ref(0);
const remaining = computed(() => {
    const ms = Math.max(0, remainingMs.value);
    const totalSec = Math.floor(ms / 1000);
    const mm = String(Math.floor(totalSec / 60)).padStart(2, '0');
    const ss = String(totalSec % 60).padStart(2, '0');
    return `${mm}:${ss}`;
});
const expired = computed(() => expiresAt.value ? Date.now() >= expiresAt.value.getTime() : false);

async function getQuote() {
    error.value = '';
    const res = await fetch('/api/quote', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ sku: sku.value, qty: qty.value }),
    });
    quote.value = await res.json();
    tick();
}

async function checkout() {
    error.value = '';
    status.value = '';
    loading.value = true;
    const res = await fetch('/api/checkout', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Idempotency-Key': crypto.randomUUID() },
        body: JSON.stringify({ quote_id: quote.value.quote_id }),
    });
    if (res.status === 200) {
        status.value = 'Order created';
    } else {
        const j = await res.json();
        const map = {
            REQUOTE_REQUIRED: 'Prices moved while you were checking out. Get a fresh quote to continue.',
            OUT_OF_STOCK: 'This item just sold out at our fulfillment partner. Try a smaller quantity or another product.',
            invalid_signature: 'We couldn’t confirm payment with the provider. Please retry.',
            unknown_intent: 'We couldn’t confirm payment with the provider. Please retry.',
        } as Record<string, string>;
        error.value = map[j.error] || 'Something went wrong. Please try again.';
    }
    loading.value = false;
}

function tick() {
    if (!expiresAt.value) return;
    if (timer) clearInterval(timer);
    const update = () => {
        if (!expiresAt.value) return;
        remainingMs.value = Math.max(0, expiresAt.value.getTime() - Date.now());
        if (expired.value && timer) {
            clearInterval(timer);
            timer = null;
        }
    };
    update();
    timer = setInterval(update, 1000);
}

onUnmounted(() => {
    if (timer) clearInterval(timer);
});
</script>

<template>
    <div class="mx-auto max-w-xl space-y-4 p-6">
        <h1 class="text-2xl font-bold">Quote Demo</h1>
        <div class="space-x-2">
            <select v-model="sku">
                <option value="GOLD1OZ">GOLD1OZ</option>
                <option value="SILV1OZ">SILV1OZ</option>
                <option value="SILV10OZ">SILV10OZ</option>
            </select>
            <input type="number" v-model="qty" min="1" class="border px-2" />
            <button class="bg-black px-3 py-1 text-white" @click="getQuote">Get Quote</button>
        </div>
        <div v-if="quote" class="border p-3 space-y-2">
            <div>Unit Price: {{ Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(quote.unit_price_cents / 100) }}</div>
            <div class="py-2">
                Total Price: {{ Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format((quote.unit_price_cents / 100) * qty) }}
            </div>
            <div>Expires at: {{ new Date(quote.quote_expires_at).toLocaleString() }}</div>
            <div>Time remaining: <strong>{{ remaining }}</strong></div>
            <button
                class="mt-3 bg-emerald-600 px-3 py-1 text-white disabled:opacity-50"
                :disabled="expired || loading"
                @click="checkout"
            >
                {{ loading ? 'Processing…' : 'Checkout' }}
            </button>
            <div v-if="expired" class="mt-2 text-sm text-amber-700" role="alert">
                Quote expired — get a new quote.
            </div>
        </div>
        <div v-if="status" class="p-2 text-emerald-800" role="alert">{{ status }}</div>
        <div v-if="error" class="p-2 text-red-800" role="alert">
            {{ error }}
            <button class="ml-2 underline" @click="getQuote">Get a new quote</button>
        </div>
    </div>
</template>
