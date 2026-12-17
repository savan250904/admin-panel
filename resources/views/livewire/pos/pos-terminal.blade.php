@php
    $currency = $business?->currency_symbol ?? '₹';
@endphp

<div x-data="{
        focusSearch() { $refs.posSearch?.focus(); },
        focusCash() { $refs.cashInput?.focus(); $refs.cashInput?.select(); },
        focusDiscount() { $refs.discountInput?.focus(); $refs.discountInput?.select(); }
    }"
    @keydown.window.f1.prevent="focusSearch()"
    @keydown.window.f4.prevent="focusDiscount()"
    @keydown.window.f8.prevent="$wire.holdCurrentCart()"
    @keydown.window.f9.prevent="focusCash()"
    @keydown.window.f10.prevent="$wire.completeSale()"
    @keydown.window.escape="search = ''; $wire.set('search', '')"
    class="space-y-4">

    <!-- Shift & Terminal Header Bar -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <div class="text-sm font-semibold text-slate-900 dark:text-white">
                Branch: <span class="text-emerald-600 dark:text-emerald-400">{{ $branch?->name ?? 'None' }} ({{ $branch?->state_code }})</span>
            </div>

            @if($activeShift)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    {{ $activeShift->register?->name }} &middot; Drawer: {{ $currency }}{{ number_format((float) $expectedShiftCash, 2) }}
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800">
                    Shift Closed — Open Shift Required to Bill
                </span>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <button type="button" wire:click="$set('showHeldModal', true)"
                    class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                Held Carts ({{ $heldCarts->count() }})
            </button>

            @can('pos.shift')
                @if($activeShift)
                    <button type="button" wire:click="openCloseShiftModal"
                            class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-semibold cursor-pointer">
                        Close Shift
                    </button>
                @else
                    <button type="button" wire:click="$set('showOpenShiftModal', true)"
                            class="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-semibold cursor-pointer">
                        Open Shift
                    </button>
                @endif
            @endcan
        </div>
    </div>

    <!-- Alerts -->
    @if($errorMessage)
        <div class="rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 px-4 py-3 text-sm text-rose-700 dark:text-rose-200 flex items-center justify-between">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', '')" class="text-xs font-semibold underline cursor-pointer">Dismiss</button>
        </div>
    @endif
    @if($statusMessage)
        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200 flex items-center justify-between">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', '')" class="text-xs font-semibold underline cursor-pointer">Dismiss</button>
        </div>
    @endif

    <!-- Main Split POS Terminal -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <!-- Left Catalog Column -->
        <div class="xl:col-span-7 space-y-4">
            <!-- Barcode / Search Input -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <input x-ref="posSearch" id="pos-search-input" type="text"
                               wire:model.live.debounce.200ms="search"
                               wire:keydown.enter.prevent="handleBarcodeEnter"
                               autofocus
                               placeholder="Scan barcode, type SKU (e.g. 8901001000011 or BEV-001), or search product... [F1]"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 pl-10 pr-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <button type="button" wire:click="handleBarcodeEnter"
                            class="px-4 py-2.5 rounded-xl bg-slate-900 dark:bg-emerald-500 text-white dark:text-slate-950 text-xs font-semibold cursor-pointer">
                        Scan / Add
                    </button>
                </div>

                <!-- Category Filter Pills -->
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" wire:click="selectCategory(null)"
                            class="px-3 py-1 rounded-full text-xs font-semibold transition cursor-pointer {{ $selectedCategoryId === null ? 'bg-emerald-500 text-slate-950' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200' }}">
                        All Items
                    </button>
                    @foreach($categories as $category)
                        <button type="button" wire:click="selectCategory({{ $category->id }})"
                                class="px-3 py-1 rounded-full text-xs font-semibold transition cursor-pointer {{ $selectedCategoryId === $category->id ? 'bg-emerald-500 text-slate-950' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200' }}">
                            {{ $category->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Product Grid -->
            @if($variants->isEmpty())
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-10 text-center text-sm text-slate-500">
                    No matching products found.
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($variants as $variant)
                        @php
                            $stockQty = (float) ($variant->stockBalances->first()?->quantity ?? 0);
                            $isOut = ! $variant->product->is_service && $stockQty <= 0 && ! ($business?->allow_negative_stock ?? false);
                            $isLow = ! $variant->product->is_service && $stockQty > 0 && $stockQty <= (float) $variant->reorder_threshold;
                        @endphp
                        <button type="button"
                                wire:key="pos-var-{{ $variant->id }}"
                                wire:click="addVariant({{ $variant->id }})"
                                @disabled($isOut)
                                class="text-left p-3.5 rounded-2xl border transition flex flex-col justify-between gap-2.5 {{ $isOut ? 'bg-slate-100/80 dark:bg-slate-900/40 border-slate-200 dark:border-slate-800 opacity-60 cursor-not-allowed' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-emerald-500 hover:shadow-sm cursor-pointer' }}">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-mono uppercase px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                        {{ $variant->sku }}
                                    </span>
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded {{ $isOut ? 'bg-rose-100 text-rose-700' : ($isLow ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300') }}">
                                        {{ $variant->product->is_service ? 'Service' : ($isOut ? 'Out' : number_format($stockQty, 0).' '.$variant->product->unit?->short_name) }}
                                    </span>
                                </div>
                                <div class="mt-2 text-sm font-semibold text-slate-900 dark:text-white line-clamp-2">
                                    {{ $variant->displayName() }}
                                </div>
                                <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    HSN {{ $variant->product->hsn_sac_code ?: '—' }} &middot; GST {{ number_format((float) ($variant->product->taxRate?->rate ?? 0), 0) }}%
                                </div>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800">
                                <span class="text-base font-bold tabular-nums text-slate-900 dark:text-white">
                                    {{ $currency }}{{ number_format((float) $variant->retail_price, 2) }}
                                </span>
                                <span class="h-7 w-7 rounded-lg flex items-center justify-center {{ $isOut ? 'bg-slate-200 text-slate-500' : 'bg-emerald-500 text-slate-950 font-bold' }}">+</span>
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Right Cart & Checkout Column -->
        <div class="xl:col-span-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-4 sticky top-20">
            <!-- Customer + Tax Mode -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Customer</label>
                        @can('customers.manage')
                            <button type="button" wire:click="$set('showCustomerModal', true)" class="text-[11px] font-semibold text-emerald-600 hover:underline cursor-pointer">+ Quick Add</button>
                        @endcan
                    </div>
                    <select wire:model.live="customerId"
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-xs font-medium text-slate-900 dark:text-white">
                        @foreach($customers as $cust)
                            <option value="{{ $cust->id }}">{{ $cust->name }}{{ $cust->gstin ? ' ('.$cust->state_code.')' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">GST Tax Mode</label>
                        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded {{ $preview['is_interstate'] ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }}">
                            {{ $preview['is_interstate'] ? 'IGST (Inter-State)' : 'CGST+SGST (Intra)' }}
                        </span>
                    </div>
                    <select wire:model.live="taxMode"
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-xs font-medium text-slate-900 dark:text-white">
                        <option value="exclusive">Exclusive (+ GST)</option>
                        <option value="inclusive">Inclusive (GST Included)</option>
                        <option value="exempt">Tax Exempt (0%)</option>
                    </select>
                </div>
            </div>

            <!-- Cart Items -->
            <div class="border-t border-b border-slate-200 dark:border-slate-800 py-3 max-h-72 overflow-y-auto space-y-2.5">
                @if(count($cartItems) === 0)
                    <div class="py-8 text-center text-xs text-slate-400">
                        Cart is empty. Scan a barcode or click a product card.
                    </div>
                @else
                    @foreach($cartItems as $index => $item)
                        <div wire:key="cart-line-{{ $item['product_variant_id'] }}"
                             class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ $item['name'] }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $currency }}{{ number_format((float) $item['unit_price'], 2) }} &times; {{ $item['unit'] }} &middot; GST {{ number_format((float) $item['tax_rate'], 0) }}%
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $currency }}{{ number_format((float) ($preview['line_totals'][$index] ?? 0), 2) }}
                                    </div>
                                    <button type="button" wire:click="removeCartItem({{ $index }})" class="text-[11px] text-rose-600 hover:underline cursor-pointer">Remove</button>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <div class="inline-flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                    <button type="button" wire:click="decrementQty({{ $index }})" class="px-2 py-1 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">-</button>
                                    <input type="number" min="0.01" step="1"
                                           value="{{ $item['quantity'] }}"
                                           wire:change="updateCartQty({{ $index }}, $event.target.value)"
                                           class="w-12 text-center text-xs font-semibold tabular-nums bg-transparent focus:outline-none">
                                    <button type="button" wire:click="incrementQty({{ $index }})" class="px-2 py-1 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">+</button>
                                </div>

                                <div class="flex items-center gap-1">
                                    <span class="text-[10px] text-slate-500">Disc</span>
                                    <select wire:model.live="cartItems.{{ $index }}.discount_type"
                                            class="rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] px-1 py-0.5">
                                        <option value="fixed">{{ $currency }}</option>
                                        <option value="percent">%</option>
                                    </select>
                                    <input type="number" min="0" step="0.01"
                                           wire:model.live.debounce.250ms="cartItems.{{ $index }}.discount_value"
                                           class="w-16 rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-right tabular-nums px-1.5 py-0.5">
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Order Discount & Totals -->
            <div class="space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2 pb-1">
                    <span class="text-slate-600 dark:text-slate-300">Bill Discount [F4]</span>
                    <div class="flex items-center gap-1">
                        <select wire:model.live="orderDiscountType" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2 py-1 text-xs">
                            <option value="fixed">{{ $currency }}</option>
                            <option value="percent">%</option>
                        </select>
                        <input x-ref="discountInput" type="number" min="0" step="0.01" wire:model.live.debounce.250ms="orderDiscountValue"
                               class="w-20 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2 py-1 text-xs text-right tabular-nums">
                    </div>
                </div>

                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>Subtotal</span>
                    <span class="tabular-nums">{{ $currency }}{{ number_format((float) $preview['subtotal'], 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>Discounts</span>
                    <span class="tabular-nums text-rose-600">-{{ $currency }}{{ number_format((float) $preview['discount_total'], 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>Taxable Value</span>
                    <span class="tabular-nums">{{ $currency }}{{ number_format((float) $preview['taxable_total'], 2) }}</span>
                </div>
                @if($preview['is_interstate'])
                    <div class="flex justify-between text-slate-600 dark:text-slate-400">
                        <span>IGST</span>
                        <span class="tabular-nums">{{ $currency }}{{ number_format((float) $preview['igst_total'], 2) }}</span>
                    </div>
                @else
                    <div class="flex justify-between text-slate-600 dark:text-slate-400">
                        <span>CGST + SGST</span>
                        <span class="tabular-nums">{{ $currency }}{{ number_format((float) $preview['cgst_total'], 2) }} + {{ $currency }}{{ number_format((float) $preview['sgst_total'], 2) }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-base font-bold text-slate-900 dark:text-white pt-2 border-t border-slate-200 dark:border-slate-800">
                    <span>Grand Total</span>
                    <span class="tabular-nums text-emerald-600 dark:text-emerald-400">{{ $currency }}{{ number_format((float) $preview['grand_total'], 2) }}</span>
                </div>
            </div>

            <!-- Tender / Payment Tabs -->
            <div class="space-y-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                <div class="grid grid-cols-4 gap-1.5 text-xs font-semibold">
                    @foreach(['cash' => 'Cash', 'upi' => 'UPI / QR', 'card' => 'Card', 'split' => 'Split'] as $method => $label)
                        <button type="button" wire:click="$set('paymentTab', '{{ $method }}')"
                                class="py-2 rounded-xl border transition cursor-pointer {{ $paymentTab === $method ? 'bg-slate-900 text-white border-slate-900 dark:bg-emerald-500 dark:text-slate-950 dark:border-emerald-500' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                @if($paymentTab === 'cash')
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Cash Tendered [F9]</label>
                            <input x-ref="cashInput" type="number" step="0.01" min="0" wire:model.live.debounce.150ms="tenderedCash"
                                   class="w-32 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-1.5 text-sm font-bold text-right tabular-nums">
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" wire:click="setExactCash" class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-[11px] font-semibold cursor-pointer">Exact</button>
                            @foreach([100, 200, 500, 2000] as $note)
                                <button type="button" wire:click="addCashDenomination({{ $note }})" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-semibold cursor-pointer">+{{ $currency }}{{ $note }}</button>
                            @endforeach
                        </div>
                        <div class="flex justify-between text-xs font-semibold text-slate-700 dark:text-slate-300">
                            <span>Change Due</span>
                            <span class="tabular-nums text-indigo-600 dark:text-indigo-400">{{ $currency }}{{ number_format((float) $preview['change_due'], 2) }}</span>
                        </div>
                    </div>
                @elseif($paymentTab === 'upi' || $paymentTab === 'card')
                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-slate-600 dark:text-slate-300">
                            {{ strtoupper($paymentTab) }} Reference / Auth ID (Recorded Tender Only)
                        </label>
                        <input type="text" wire:model="paymentReference" placeholder="e.g. UPI-UTR / POS Slip Ref"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-xs">
                        <p class="text-[11px] text-slate-400">Records tender confirmation; card PAN/CVV numbers are never collected.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($splitPayments as $sIdx => $splitRow)
                            <div class="flex items-center gap-1.5" wire:key="split-row-{{ $sIdx }}">
                                <select wire:model="splitPayments.{{ $sIdx }}.method" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2 py-1.5 text-xs">
                                    <option value="cash">Cash</option>
                                    <option value="upi">UPI</option>
                                    <option value="card">Card</option>
                                    <option value="bank_transfer">Bank</option>
                                </select>
                                <input type="number" step="0.01" min="0" wire:model="splitPayments.{{ $sIdx }}.amount" placeholder="Amount"
                                       class="w-24 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2 py-1.5 text-xs text-right tabular-nums">
                                <input type="text" wire:model="splitPayments.{{ $sIdx }}.reference_code" placeholder="Ref"
                                       class="flex-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2 py-1.5 text-xs">
                                @if(count($splitPayments) > 1)
                                    <button type="button" wire:click="removeSplitRow({{ $sIdx }})" class="text-rose-500 text-xs px-1 cursor-pointer">&times;</button>
                                @endif
                            </div>
                        @endforeach
                        <button type="button" wire:click="addSplitRow" class="text-xs font-semibold text-emerald-600 hover:underline cursor-pointer">+ Add Payment Line</button>
                    </div>
                @endif
            </div>

            <!-- Action Buttons -->
            <div class="grid grid-cols-4 gap-2 pt-1">
                <button type="button" wire:click="holdCurrentCart" @disabled(count($cartItems) === 0)
                        class="col-span-1 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 disabled:opacity-40 cursor-pointer">
                    Hold [F8]
                </button>
                <button type="button" wire:click="clearCart" @disabled(count($cartItems) === 0)
                        class="col-span-1 py-2.5 rounded-xl border border-rose-200 text-xs font-semibold text-rose-600 hover:bg-rose-50 disabled:opacity-40 cursor-pointer">
                    Clear
                </button>
                <button type="button" wire:click="completeSale" wire:loading.attr="disabled" @disabled(!$activeShift || count($cartItems) === 0)
                        class="col-span-2 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-bold shadow-sm disabled:opacity-40 cursor-pointer">
                    <span wire:loading.remove wire:target="completeSale">Complete Sale [F10]</span>
                    <span wire:loading wire:target="completeSale">Posting...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Bottom Keyboard Shortcuts Bar -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 px-4 py-2 text-[11px] text-slate-500 flex flex-wrap gap-x-5 gap-y-1">
        <span><kbd class="font-mono font-semibold text-slate-700 dark:text-slate-200">F1</kbd> Search / Barcode</span>
        <span><kbd class="font-mono font-semibold text-slate-700 dark:text-slate-200">F4</kbd> Bill Discount</span>
        <span><kbd class="font-mono font-semibold text-slate-700 dark:text-slate-200">F8</kbd> Hold Cart</span>
        <span><kbd class="font-mono font-semibold text-slate-700 dark:text-slate-200">F9</kbd> Cash Tender</span>
        <span><kbd class="font-mono font-semibold text-slate-700 dark:text-slate-200">F10</kbd> Complete Sale</span>
        <span><kbd class="font-mono font-semibold text-slate-700 dark:text-slate-200">Esc</kbd> Clear Search</span>
    </div>

    <!-- Open Shift Modal -->
    @if($showOpenShiftModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-6 space-y-4 border border-slate-200 dark:border-slate-800">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Open Cash Register Shift</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Register</label>
                        <select wire:model="registerId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
                            @foreach($registers as $reg)
                                <option value="{{ $reg->id }}">{{ $reg->name }} ({{ $reg->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Opening Cash Float ({{ $currency }})</label>
                        <input type="number" step="0.01" min="0" wire:model="openingCash" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Notes</label>
                        <input type="text" wire:model="openingNotes" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showOpenShiftModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold cursor-pointer">Cancel</button>
                    <button type="button" wire:click="openShift" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold cursor-pointer">Open Shift</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Close Shift Modal -->
    @if($showCloseShiftModal && $activeShift)
        <div class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-6 space-y-4 border border-slate-200 dark:border-slate-800">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Close Shift &amp; Reconcile Drawer</h3>
                <div class="rounded-xl bg-slate-50 dark:bg-slate-800 p-3 text-xs space-y-1">
                    <div class="flex justify-between"><span>Opening Cash:</span><span class="font-semibold">{{ $currency }}{{ number_format((float) $activeShift->opening_cash, 2) }}</span></div>
                    <div class="flex justify-between"><span>Expected Drawer Cash:</span><span class="font-bold text-emerald-600">{{ $currency }}{{ number_format((float) $expectedShiftCash, 2) }}</span></div>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Actual Counted Cash ({{ $currency }})</label>
                        <input type="number" step="0.01" min="0" wire:model="countedCash" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Closing Remarks</label>
                        <input type="text" wire:model="closingNotes" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showCloseShiftModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold cursor-pointer">Cancel</button>
                    <button type="button" wire:click="closeShift" class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold cursor-pointer">Confirm Close Shift</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Held Carts Modal -->
    @if($showHeldModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full p-6 space-y-4 border border-slate-200 dark:border-slate-800">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Held Carts ({{ $branch?->name }})</h3>
                    <button type="button" wire:click="$set('showHeldModal', false)" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                @if($heldCarts->isEmpty())
                    <p class="text-sm text-slate-500 py-4">No held carts in this branch.</p>
                @else
                    <div class="space-y-2.5 max-h-80 overflow-y-auto">
                        @foreach($heldCarts as $held)
                            <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-sm font-semibold text-slate-900 dark:text-white">
                                        #{{ $held->id }} &middot; {{ $held->customer?->name ?? 'Walk-in' }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ $held->items->count() }} lines &middot; {{ $currency }}{{ number_format((float) $held->grand_total, 2) }}
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" wire:click="resumeHeldCart({{ $held->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-500 text-slate-950 text-xs font-semibold cursor-pointer">Resume</button>
                                    <button type="button" wire:click="discardHeldCart({{ $held->id }})" class="px-3 py-1.5 rounded-lg bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">Discard</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Quick Add Customer Modal -->
    @if($showCustomerModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-6 space-y-4 border border-slate-200 dark:border-slate-800">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Quick Add Customer</h3>
                <div class="space-y-3 text-sm">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Full Name / Business *</label>
                        <input type="text" wire:model="newCustomerName" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                        @error('newCustomerName') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Mobile</label>
                            <input type="text" wire:model="newCustomerPhone" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">GSTIN (Optional)</label>
                            <input type="text" wire:model="newCustomerGstin" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 uppercase">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold mb-1">State Code (PoS) *</label>
                            <input type="text" wire:model="newCustomerStateCode" placeholder="24 or 27" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">State Name *</label>
                            <input type="text" wire:model="newCustomerStateName" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showCustomerModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold cursor-pointer">Cancel</button>
                    <button type="button" wire:click="saveQuickCustomer" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold cursor-pointer">Save Customer</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Sale Completed Modal -->
    @if($completedSale)
        <div class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-6 space-y-4 border border-slate-200 dark:border-slate-800 text-center">
                <div class="mx-auto h-12 w-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Sale Completed</h3>
                    <p class="text-sm text-slate-500 mt-0.5">Invoice <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $completedSale->invoice_number }}</span></p>
                </div>
                <div class="rounded-xl bg-slate-50 dark:bg-slate-800 p-4 text-sm space-y-1">
                    <div class="flex justify-between"><span>Grand Total:</span><span class="font-bold tabular-nums">{{ $currency }}{{ number_format((float) $completedSale->grand_total, 2) }}</span></div>
                    <div class="flex justify-between"><span>Change Due:</span><span class="font-semibold tabular-nums text-indigo-600">{{ $currency }}{{ number_format((float) $completedSale->change_due, 2) }}</span></div>
                </div>
                <div class="grid grid-cols-3 gap-2 text-xs font-semibold">
                    <a href="{{ route('sales.print', ['sale' => $completedSale, 'format' => '80mm']) }}" target="_blank"
                       class="py-2.5 rounded-xl bg-slate-900 text-white dark:bg-slate-800 hover:opacity-90">Print 80mm</a>
                    <a href="{{ route('sales.print', ['sale' => $completedSale, 'format' => 'a4']) }}" target="_blank"
                       class="py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">Print A4</a>
                    <a href="{{ route('sales.pdf', $completedSale) }}"
                       class="py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">PDF</a>
                </div>
                <button type="button" wire:click="$set('completedSaleId', null)"
                        class="w-full py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold text-sm cursor-pointer">
                    Start Next Sale
                </button>
            </div>
        </div>
    @endif
</div>
