<x-public-layout title="Place order">
    @php
        $symbol = $listing->currency === 'NGN' ? '₦' : $listing->currency . ' ';
        [$readyFrom, $readyTo] = $listing->readyWindow();
    @endphp

    <div class="max-w-2xl mx-auto">
        <a href="{{ route('listings.show', $listing) }}" class="text-sm underline">← Back to item</a>
        <h1 class="text-2xl font-bold mt-2 mb-4">Place order</h1>

        <div class="mb-4 p-3 bg-amber-100 text-amber-900 rounded text-sm">
            Test mode: payments use Paystack test cards, so no real money moves.
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex items-center gap-3 bg-white border rounded-lg p-3 mb-4">
            @if ($listing->images->first())
                <img src="{{ $listing->images->first()->thumb_url }}" alt=""
                     style="width:64px;height:64px;min-width:64px;object-fit:cover;border-radius:6px;">
            @else
                <div style="width:64px;height:64px;min-width:64px;border-radius:6px;background:#e5e7eb;"></div>
            @endif
            <div class="min-w-0">
                <p class="font-medium truncate">{{ $listing->title }}</p>
                <p class="text-sm text-gray-600">{{ $listing->price_formatted }} each · {{ $listing->quantity }} in stock</p>
                <p class="text-sm text-gray-600">Sold by {{ $listing->seller->display_name }}</p>
            </div>
        </div>

        <div class="mb-4 p-3 rounded text-sm" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;">
            ⏱ If you pay today, your order should be ready
            <strong>{{ \App\Support\ReadyWindow::format($readyFrom, $readyTo) }}</strong>.
            <span class="block text-xs mt-1" style="color:#1d4ed8;">
                The seller prepares it ({{ $listing->ready_label }}). Delivery time, if any, is extra and agreed with the seller.
            </span>
        </div>

        <form id="order-form" method="POST" action="{{ route('orders.store', $listing) }}"
              data-unit="{{ $listing->price }}" data-wallet="{{ $walletBalance }}"
              class="bg-white border rounded-lg p-6 space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium">Quantity</label>
                <input type="number" name="quantity" min="1" max="{{ $listing->quantity }}"
                       value="{{ old('quantity', $quantity) }}" required class="w-full rounded border-gray-300">
            </div>

            <div>
                <p class="text-sm font-medium mb-1">How do you want to get it?</p>
                <label class="flex items-center gap-2 py-1">
                    <input type="radio" name="delivery_method" value="pickup" @checked(old('delivery_method', 'pickup') === 'pickup')>
                    <span>Pick up from the seller</span>
                </label>
                <label class="flex items-center gap-2 py-1">
                    <input type="radio" name="delivery_method" value="delivery" @checked(old('delivery_method') === 'delivery')>
                    <span>Delivery to my address</span>
                </label>
            </div>

            <div>
                <label class="block text-sm font-medium">Your name</label>
                <input type="text" name="recipient_name" value="{{ old('recipient_name', auth()->user()->name) }}" required class="w-full rounded border-gray-300">
            </div>

            <div>
                <label class="block text-sm font-medium">Phone number</label>
                <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="e.g. 0803 123 4567" required class="w-full rounded border-gray-300">
            </div>

            <div id="delivery-fields" class="space-y-4" style="display:none;">
                <div>
                    <label class="block text-sm font-medium">Delivery address</label>
                    <input type="text" name="address" value="{{ old('address') }}" class="w-full rounded border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium">City</label>
                    <input type="text" name="city" value="{{ old('city', $listing->city) }}" class="w-full rounded border-gray-300">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium">Note for the seller (optional)</label>
                <textarea name="note" rows="3" maxlength="500" class="w-full rounded border-gray-300">{{ old('note') }}</textarea>
            </div>

            <div>
                <p class="text-sm font-medium mb-1">How do you want to pay?</p>
                <label class="flex items-center gap-2 py-1">
                    <input type="radio" name="payment_method" value="paystack" @checked(old('payment_method', 'paystack') === 'paystack')>
                    <span>Card or bank transfer (Paystack)</span>
                </label>
                @if ($walletBalance > 0)
                    <label class="flex items-center gap-2 py-1">
                        <input type="radio" name="payment_method" value="wallet" @checked(old('payment_method') === 'wallet')>
                        <span>Wallet balance (<strong>{{ $symbol }}{{ number_format($walletBalance, 2) }}</strong> available)</span>
                    </label>
                    <p id="wallet-hint" class="text-xs text-gray-500" style="display:none;">
                        Your wallet doesn't cover this order. Wallet credit can only pay for a whole order.
                    </p>
                @endif
            </div>

            <div class="flex items-center justify-between border-t pt-4">
                <span class="text-gray-600">Total</span>
                <span id="order-total" class="text-2xl font-semibold"></span>
            </div>
            <p class="text-xs text-gray-500">Delivery fees, if any, are agreed with the seller.</p>

            <button id="submit-btn" class="bg-black text-white px-6 py-3 rounded">Continue to payment</button>
        </form>
    </div>

    <script>
        (function () {
            const form = document.getElementById('order-form');
            const qty = form.querySelector('[name=quantity]');
            const totalEl = document.getElementById('order-total');
            const deliveryBox = document.getElementById('delivery-fields');
            const submitBtn = document.getElementById('submit-btn');
            const hint = document.getElementById('wallet-hint');
            const walletRadio = form.querySelector('[name=payment_method][value=wallet]');
            const paystackRadio = form.querySelector('[name=payment_method][value=paystack]');
            const unit = parseFloat(form.dataset.unit);
            const wallet = parseFloat(form.dataset.wallet) || 0;
            const symbol = @json($symbol);

            function update() {
                const q = Math.max(1, parseInt(qty.value, 10) || 1);
                const total = unit * q;

                totalEl.textContent = symbol + total.toLocaleString('en-NG', {
                    minimumFractionDigits: 2, maximumFractionDigits: 2
                });

                const method = form.querySelector('[name=delivery_method]:checked').value;
                deliveryBox.style.display = method === 'delivery' ? 'block' : 'none';

                if (walletRadio) {
                    const enough = wallet + 0.001 >= total;
                    walletRadio.disabled = !enough;
                    hint.style.display = enough ? 'none' : 'block';
                    if (!enough && walletRadio.checked) paystackRadio.checked = true;
                }

                const usingWallet = walletRadio && walletRadio.checked;
                submitBtn.textContent = usingWallet ? 'Pay with wallet' : 'Continue to payment';
            }

            qty.addEventListener('input', update);
            form.querySelectorAll('input[type=radio]').forEach(r => r.addEventListener('change', update));
            update();
        })();
    </script>
</x-public-layout>