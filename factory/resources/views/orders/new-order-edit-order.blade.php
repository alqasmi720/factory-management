<style>
.order-sheet-wrap {
    max-width: 820px;
    margin: 0 auto;
}
.order-utility-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}
.order-utility-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.order-sheet {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.05);
    padding: clamp(20px, 4vw, 38px);
}
.order-sheet-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    padding-bottom: 20px;
    margin-bottom: 24px;
    border-bottom: 1px solid #e2e8f0;
}
.order-sheet-title {
    margin: 0;
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -0.025em;
    line-height: 1.1;
    color: #0f172a;
}
.order-sheet-meta {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 6px;
    font-size: 13px;
    color: #64748b;
}
.order-sheet-ref {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-weight: 700;
    color: #1e293b;
}
.order-pay-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    background: #FEF3C7;
    color: #92400E;
}
.order-pay-pill.is-unpaid { background: #FEE2E2; color: #991B1B; }
.order-pay-pill.is-partial { background: #FEF3C7; color: #92400E; }
.order-pay-pill.is-paid { background: #DCFCE7; color: #166534; }

.order-section-label {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #64748b;
    margin-bottom: 12px;
}
.order-info-block {
    padding-bottom: 24px;
    margin-bottom: 24px;
    border-bottom: 1px solid #e2e8f0;
}

/* Invoice Line-Items Table */
.order-items-block {
    padding-bottom: 24px;
    margin-bottom: 24px;
    border-bottom: 1px solid #e2e8f0;
}
.inv-table-head {
    display: grid;
    grid-template-columns: 32px minmax(0, 1fr) 74px 104px 104px 30px;
    gap: 10px;
    padding: 0 4px 10px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
}
.order-item-row {
    display: grid;
    grid-template-columns: 32px minmax(0, 1fr) 74px 104px 104px 30px;
    gap: 10px;
    align-items: start;
    padding: 16px 4px;
    border-bottom: 1px solid #e2e8f0;
}
.order-item-row:last-child {
    border-bottom: 0;
}
.order-item-row > div {
    min-width: 0;
}
.inv-col-num {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    padding-top: 8px;
}
.item-heading {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 28px;
    height: 28px;
    padding: 0 7px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #334155;
    font-size: 12px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
.inv-specs-stack {
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-width: 0;
}
.inv-dims-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    min-width: 0;
}
.inv-dims-grid > div {
    min-width: 0;
}
@media (min-width: 1120px) {
    .inv-dims-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}
.order-sheet input[type="number"] {
    -moz-appearance: textfield;
    appearance: textfield;
    font-variant-numeric: tabular-nums;
}
.order-sheet input[type="number"]::-webkit-inner-spin-button,
.order-sheet input[type="number"]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    appearance: none;
    display: none;
    margin: 0;
}
.order-sheet .inv-dims-grid .form-control,
.order-sheet .inv-dims-grid .form-select,
.order-sheet .inv-col-qty .form-control,
.order-sheet .inv-col-price .form-control {
    width: 100%;
    min-width: 0;
    border-radius: 8px;
    padding: 8px 12px;
    font-variant-numeric: tabular-nums;
}
.order-sheet .inv-dims-grid .form-select {
    padding-right: 28px;
}
.inv-formula-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.inv-formula-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-size: 12px;
    color: #475569;
}
.inv-formula-chip strong {
    color: #0f172a;
    font-variant-numeric: tabular-nums;
}
.inv-mobile-label {
    display: none;
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    margin-bottom: 4px;
}
.inv-amount-box {
    min-height: 42px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    font-weight: 700;
    color: #0f172a;
    font-size: 13.5px;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.inv-remove-btn {
    width: 34px;
    height: 42px;
    padding: 0;
    border-radius: 8px;
    border: 1px solid transparent;
    background: transparent;
    color: #94a3b8;
    font-size: 18px;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.inv-remove-btn:hover:not(:disabled) {
    background: #fef2f2;
    color: #dc2626;
}
.inv-remove-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}
.inv-table-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 14px;
    border-top: 1px solid #e2e8f0;
}

/* Footer Totals & Payment */
.order-sheet-footer {
    display: grid;
    grid-template-columns: 55% 1fr;
    gap: 28px;
    align-items: start;
}
.order-footer-note-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
}
.order-totals-box {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.order-total-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 13.5px;
}
.order-total-row.is-remaining {
    padding: 12px 14px;
    margin-top: 2px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
}

/* Sticky Mobile Action Bar */
.order-mobile-bar {
    display: none;
}

/* Preview Mode */
.order-sheet.is-preview .form-control,
.order-sheet.is-preview .form-select {
    border-color: transparent;
    background: transparent;
    padding-left: 0;
    padding-right: 0;
    box-shadow: none;
    pointer-events: none;
}
.order-sheet.is-preview .inv-remove-btn,
.order-sheet.is-preview .inv-table-footer .btn,
.order-sheet.is-preview .quick-customer summary,
.order-sheet.is-preview .item-product-search,
.order-sheet.is-preview .form-text {
    display: none !important;
}

body.dark-mode .order-sheet {
    background: #1e293b;
    border-color: #334155;
}
body.dark-mode .order-sheet-title,
body.dark-mode .order-sheet-ref,
body.dark-mode .inv-formula-chip strong,
body.dark-mode .inv-amount-box,
body.dark-mode .order-total-row.is-remaining {
    color: #f1f5f9;
}
body.dark-mode .order-sheet-header,
body.dark-mode .order-info-block,
body.dark-mode .order-items-block,
body.dark-mode .inv-table-head,
body.dark-mode .order-item-row,
body.dark-mode .inv-table-footer,
body.dark-mode .order-total-row {
    border-color: #334155;
}
body.dark-mode .inv-formula-chip,
body.dark-mode .order-footer-note-box,
body.dark-mode .order-total-row.is-remaining,
body.dark-mode .item-heading {
    background: #0f172a;
    border-color: #334155;
    color: #cbd5e1;
}

/* Mobile Layout (< 768px) */
@media (max-width: 767.98px) {
    .order-sheet-wrap {
        padding-bottom: 84px;
    }
    .order-sheet {
        padding: 18px 16px;
    }
    .order-sheet .form-control,
    .order-sheet .form-select {
        min-height: 44px;
    }
    .inv-table-head {
        display: none;
    }
    .order-item-row {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        padding: 14px;
        margin-bottom: 12px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
    }
    .order-item-row:last-child {
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 0;
    }
    .inv-col-num {
        grid-column: 1 / 3;
        padding-top: 0;
    }
    .inv-col-remove {
        grid-column: 3 / 4;
        justify-self: end;
    }
    .inv-col-specs {
        grid-column: 1 / -1;
        order: 3;
    }
    .inv-col-qty {
        grid-column: 1 / 2;
        order: 4;
    }
    .inv-col-price {
        grid-column: 2 / 3;
        order: 5;
    }
    .inv-col-amount {
        grid-column: 3 / 4;
        order: 6;
    }
    .inv-mobile-label {
        display: block;
    }
    .inv-amount-box {
        justify-content: flex-start;
        padding: 0 10px;
        min-height: 44px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 12.5px;
    }
    .inv-dims-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .order-sheet-footer {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    .order-mobile-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 950;
        padding: 10px 16px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(10px);
        border-top: 1px solid #e2e8f0;
        box-shadow: 0 -8px 24px rgba(15, 23, 42, 0.08);
    }
    body.dark-mode .order-item-row {
        background: #0f172a;
        border-color: #334155;
    }
    body.dark-mode .order-mobile-bar {
        background: rgba(15, 23, 42, 0.96);
        border-color: #334155;
    }
}

@media print {
    .order-utility-bar,
    .order-mobile-bar,
    .inv-remove-btn,
    .inv-table-footer .btn,
    #saveOrderBtn,
    .quick-customer summary,
    .item-product-search,
    .form-text {
        display: none !important;
    }
    .order-sheet-wrap {
        max-width: none;
        padding-bottom: 0;
    }
    .order-sheet {
        box-shadow: none !important;
        border: 0 !important;
        padding: 0 !important;
    }
    .order-sheet .form-control,
    .order-sheet .form-select {
        border: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        background: transparent !important;
    }
}
</style>

<div class="order-sheet-wrap">
    <div class="order-utility-bar">
        <a class="btn btn-outline-secondary btn-sm" href="/?page_name=orders">
            <i class="bi bi-arrow-left"></i>Back to orders
        </a>
        <div class="order-utility-actions">
           
            <button type="button" class="btn btn-outline-primary btn-sm d-none" id="triggerPrintBtn" onclick="window.print()">
                <i class="bi bi-printer"></i>Print
            </button>
            <button type="submit" form="orderForm" class="btn btn-primary btn-sm" id="topSaveOrderBtn">
                <i class="bi bi-check2"></i>Save order
            </button>
        </div>
    </div>

    <form method="post" action="{{ $editing ? '/orders/' . $record->id . '/edit' : '/orders' }}" id="orderForm" class="order-sheet">@csrf
        <div class="order-sheet-header">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h1 class="order-sheet-title">ORDER</h1>
                    @if($editing)
                        <span class="badge bg-light text-secondary border">Edit order</span>
                    @endif
                </div>
                <div class="order-sheet-meta">
                    <span class="order-sheet-ref">#{{ $editing ? $record->number : ($nextOrderPreview ?? ('ORD-' . now()->year . '-000001')) }}</span>
                    <span>·</span>
                    <span>{{ $editing ? \Carbon\Carbon::parse($record->ordered_at)->format('d M Y') : now()->format('d M Y') }}</span>
                </div>
            </div>
            <span class="order-pay-pill is-unpaid" id="orderPaymentStatusPill">Unpaid</span>
        </div>

        <div class="order-info-block">
            <div class="order-section-label">Order information</div>
            <div class="row g-3">
                <div class="col-md-7">
                    <label class="form-label" for="existingCustomer">Customer *</label>
                    <select class="form-select" id="existingCustomer" name="customer_id">
                        <option value="">Choose an existing customer</option>
                        @foreach($customersList as $c)
                            <option value="{{ $c->id }}" @selected(old('customer_id', $selectedCustomer) == $c->id)>{{ $c->code }} · {{ $c->name }}</option>
                        @endforeach
                    </select>
                    @unless($editing)
                        <details class="quick-customer mt-2" id="quickCustomer" @if(old('new_customer.name'))open @endif>
                            <summary><i class="bi bi-person-plus me-1"></i>Customer not listed? Add them here</summary>
                            <div class="row g-2 mt-2">
                                <div class="col-md-6">
                                    <label class="form-label" for="quickCustomerName">Name *</label>
                                    <input class="form-control" id="quickCustomerName" name="new_customer[name]" value="{{ old('new_customer.name') }}" maxlength="160" placeholder="Customer full name">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="quickCustomerPhone">Phone</label>
                                    <input class="form-control" id="quickCustomerPhone" name="new_customer[phone]" value="{{ old('new_customer.phone') }}" maxlength="60" placeholder="0300 0000000">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="quickCustomerAddress">Address</label>
                                    <input class="form-control" id="quickCustomerAddress" name="new_customer[address]" value="{{ old('new_customer.address') }}" maxlength="2000" placeholder="Factory, shop, or delivery address">
                                </div>
                            </div>
                        </details>
                    @endunless
                    @if(!$customersList->count() && !$editing)
                        <small class="text-secondary d-block mt-2">No customers yet? Add the customer details above, then save this order.</small>
                    @endif
                </div>
                <div class="col-md-5">
                    @unless($editing)
                    <div class="mb-3">
                        <label class="form-label" for="previousOrder">Start from a previous order</label>
                        <select class="form-select" id="previousOrder" disabled>
                            <option value="">Select a customer first</option>
                        </select>
                        <small class="form-text" id="previousOrderHelp">Previous order items will be added to this new order. Unit prices need fresh approval.</small>
                        <div class="small text-danger d-none mt-1" id="previousOrderError" role="alert"></div>
                    </div>
                    @endunless
                    <label class="form-label" for="expectedAt">Expected completion / delivery</label>
                    <input class="form-control" id="expectedAt" type="date" name="expected_at" value="{{ old('expected_at', $editing && $record->expected_at ? \Carbon\Carbon::parse($record->expected_at)->format('Y-m-d') : '') }}">
                </div>
                <div class="col-12">
                    <label class="form-label" for="orderNotes">Order notes</label>
                    <textarea class="form-control" id="orderNotes" name="notes" rows="2" placeholder="General order instructions, delivery preferences, or packaging specs">{{ old('notes', $editing ? $record->notes : '') }}</textarea>
                </div>
            </div>
        </div>

        <div class="order-items-block">
            <div class="order-section-label">Order items</div>
            <div class="inv-table-head">
                <div>#</div>
                <div>Item &amp; Specifications</div>
                <div>Qty</div>
                <div>Unit Price</div>
                <div class="text-end">Amount</div>
                <div></div>
            </div>

            <div id="orderItems"></div>

            <div class="inv-table-footer">
                <button type="button" class="btn btn-outline-primary btn-sm" id="addItem">
                    <i class="bi bi-plus-lg"></i>Add item
                </button>
                <span class="text-secondary small"><i class="bi bi-info-circle me-1"></i>Unit prices are manually entered and require factory approval.</span>
            </div>
        </div>

        <div class="order-sheet-footer">
            <div class="order-footer-note-box">
                <div class="order-section-label mb-2">Order summary</div>
                <div class="small text-secondary mb-2">
                    <strong class="text-dark tabular-nums" id="summaryItemCount">1 line item</strong> included in this order.
                </div>
                <p class="text-secondary small mb-0">
                    Saving creates the order, item lines, initial payment, and status history in one transaction. All PKR totals are validated by the server from factory-approved unit prices.
                </p>
            </div>

            <div class="order-totals-box">
                <div class="order-total-row">
                    <span class="text-secondary">Items total</span>
                    <strong class="tabular-nums" id="totalLabel">PKR 0.00</strong>
                </div>

                @unless($editing)
                    <div class="pt-1">
                        <div class="order-section-label mb-2">Initial payment</div>
                        <div class="mb-2">
                            <label class="form-label" for="initialPayment">Payment amount</label>
                            <input class="form-control tabular-nums" type="number" inputmode="decimal" name="initial_payment" id="initialPayment" min="0" step=".01" value="{{ old('initial_payment', 0) }}">
                            <small class="text-secondary">Must not exceed the order total.</small>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="paymentMethod">Payment method</label>
                            <select class="form-select" name="payment_method" id="paymentMethod">
                                <option value="Cash" @selected(old('payment_method', 'Cash') === 'Cash')>Cash</option>
                                <option value="Bank Transfer" @selected(old('payment_method') === 'Bank Transfer')>Bank Transfer</option>
                                <option value="Cheque" @selected(old('payment_method') === 'Cheque')>Cheque</option>
                                <option value="Online" @selected(old('payment_method') === 'Online')>Online</option>
                            </select>
                        </div>
                        <div class="mb-2 d-none" id="paymentRefWrapper">
                            <label class="form-label" id="paymentRefLabel" for="paymentReference">Reference number</label>
                            <input class="form-control" type="text" name="payment_reference" id="paymentReference" maxlength="120" value="{{ old('payment_reference') }}" placeholder="Enter transaction or cheque reference">
                        </div>
                    </div>
                    <div class="order-total-row">
                        <span class="text-secondary">Initial payment</span>
                        <strong class="tabular-nums" id="paymentSummaryLabel">PKR 0.00</strong>
                    </div>
                @else
                    <input type="hidden" id="initialPayment" value="{{ $existingPaid ?? '0.00' }}">
                    <div class="order-total-row">
                        <span class="text-secondary">Payments allocated</span>
                        <strong class="tabular-nums" id="paymentSummaryLabel">PKR {{ number_format((float)($existingPaid ?? 0), 2) }}</strong>
                    </div>
                @endunless

                <div class="order-total-row is-remaining">
                    <span>Remaining amount</span>
                    <strong class="tabular-nums" id="balanceLabel">PKR 0.00</strong>
                </div>
                <div class="text-danger small d-none" id="balanceError">Initial payment cannot exceed the items total.</div>

                <button type="submit" class="btn btn-primary w-100 mt-1" id="saveOrderBtn">
                    <i class="bi bi-check2"></i>Save order
                </button>
            </div>
        </div>
    </form>
</div>

<div class="order-mobile-bar">
    <div>
        <div class="small text-secondary" style="font-size: 11px;">Remaining amount</div>
        <strong class="tabular-nums" id="mobileBalanceLabel" style="font-size: 15px; color: #0f172a;">PKR 0.00</strong>
    </div>
    <button type="submit" form="orderForm" class="btn btn-primary" style="min-height: 44px; padding: 0 20px;">
        <i class="bi bi-check2"></i>Save order
    </button>
</div>

<template id="orderItemTemplate">
    <div class="order-item-row" data-index="__INDEX__">
        <div class="inv-col-num">
            <span class="item-heading">#__NUM__</span>
        </div>

        <div class="inv-col-specs inv-specs-stack">
            <div>
                <label class="form-label">Find an existing product (optional)</label>
                <div class="position-relative">
                    <input class="form-control item-product-search" type="search" placeholder="Search by product name or code" autocomplete="off">
                    <div class="list-group position-absolute w-100 shadow-sm mt-1 d-none item-product-results" style="z-index:1050;max-height:240px;overflow-y:auto"></div>
                </div>
                <div class="d-none border rounded-3 p-2 bg-light mt-2 item-product-selection">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold item-selected-product"></span>
                        <button type="button" class="btn btn-sm btn-outline-secondary item-use-custom">Use custom item</button>
                    </div>
                </div>
                <small class="form-text">Choose a catalog product or enter a custom item name below.</small>
            </div>

            <div>
                <label class="form-label">Product / item name *</label>
                <input class="form-control item-name" type="text" name="items[__INDEX__][product_type]" maxlength="120" placeholder="Enter any product or service">
                <input class="item-product-id" type="hidden" name="items[__INDEX__][product_id]">
                <input class="item-paper-grade" type="hidden" name="items[__INDEX__][paper_grade]">
                <input class="item-paper-type" type="hidden" name="items[__INDEX__][paper_type]">
                <div class="invalid-feedback">Enter an item name.</div>
            </div>

            <div class="inv-dims-grid">
                <div class="min-w-0">
                    <label class="form-label">Unit</label>
                    <select class="form-select item-unit w-100" name="items[__INDEX__][unit]">
                        <option value="ft">ft</option>
                        <option value="in">in</option>
                        <option value="sqft">sqft</option>
                        <option value="mm">mm</option>
                        <option value="cm">cm</option>
                        <option value="m">m</option>
                        <option value="pcs">pcs</option>
                    </select>
                </div>
                <div class="spec-field min-w-0" data-spec="length">
                    <label class="form-label">Length</label>
                    <input class="form-control item-length w-100 tabular-nums" type="number" inputmode="decimal" step="0.01" min="0" name="items[__INDEX__][length]" placeholder="0.00">
                </div>
                <div class="spec-field min-w-0" data-spec="width">
                    <label class="form-label">Width</label>
                    <input class="form-control item-width w-100 tabular-nums" type="number" inputmode="decimal" step="0.01" min="0" name="items[__INDEX__][width]" placeholder="0.00">
                </div>
                <div class="spec-field min-w-0" data-spec="height">
                    <label class="form-label">Height</label>
                    <input class="form-control item-height w-100 tabular-nums" type="number" inputmode="decimal" step="0.01" min="0" name="items[__INDEX__][height]" placeholder="0.00">
                </div>
            </div>

            <div class="dimension-results">
                <div class="inv-formula-bar">
                    <span class="inv-formula-chip">Nali (نالی): <strong class="item-nali-result">Enter all dimensions</strong></span>
                    <span class="inv-formula-chip">Kat (کاٹ): <strong class="item-kat-result">Enter all dimensions</strong></span>
                </div>
                <small class="text-secondary item-formula-status d-block mt-1"></small>
                <small class="text-danger d-none item-formula-error"></small>
                <div class="row g-2 mt-2">
                    <div class="col-6"><label class="form-label">Final Nali</label><input class="form-control item-nali-final" type="number" min="0" step="0.000001" name="items[__INDEX__][nali]" placeholder="Enter or use suggestion"></div>
                    <div class="col-6"><label class="form-label">Final Kat</label><input class="form-control item-kat-final" type="number" min="0" step="0.000001" name="items[__INDEX__][kat]" placeholder="Enter or use suggestion"></div>
                </div>
                <small class="text-secondary">Calculated values are suggestions. Final values are saved with this order item.</small>
            </div>

            <div>
                <input class="form-control item-notes" type="text" name="items[__INDEX__][notes]" maxlength="255" placeholder="Optional item notes">
            </div>
        </div>

        <div class="inv-col-qty">
            <label class="inv-mobile-label">Quantity *</label>
            <input class="form-control item-qty w-100 tabular-nums" type="number" inputmode="numeric" step="1" min="1" name="items[__INDEX__][quantity]" value="1">
            <div class="invalid-feedback">Quantity must be greater than 0.</div>
        </div>

        <div class="inv-col-price">
            <label class="inv-mobile-label">Approved unit price *</label>
            <input class="form-control item-price w-100 tabular-nums" type="number" inputmode="decimal" step="0.01" min="0" name="items[__INDEX__][unit_price]" placeholder="0.00">
            <div class="invalid-feedback">Enter a valid unit price.</div>
        </div>

        <div class="inv-col-amount">
            <label class="inv-mobile-label">Line total</label>
            <div class="inv-amount-box item-line-total">PKR 0.00</div>
        </div>

        <div class="inv-col-remove">
            <button type="button" class="inv-remove-btn remove-item" aria-label="Remove item" title="Remove item">&times;</button>
        </div>
    </div>
</template>

<script>
(function () {
    const form = document.getElementById('orderForm');
    const itemsEl = document.getElementById('orderItems');
    const tpl = document.getElementById('orderItemTemplate');
    const addBtn = document.getElementById('addItem');
    const customerSelect = document.getElementById('existingCustomer');
    const previousOrderSelect = document.getElementById('previousOrder');
    const previousOrderError = document.getElementById('previousOrderError');
    const quickCustomerName = document.getElementById('quickCustomerName');
    const paymentInput = document.getElementById('initialPayment');
    const paymentMethod = document.getElementById('paymentMethod');
    const paymentRefWrapper = document.getElementById('paymentRefWrapper');
    const paymentRefLabel = document.getElementById('paymentRefLabel');
    const paymentRefInput = document.getElementById('paymentReference');
    const totalLabel = document.getElementById('totalLabel');
    const paymentSummaryLabel = document.getElementById('paymentSummaryLabel');
    const balanceLabel = document.getElementById('balanceLabel');
    const mobileBalanceLabel = document.getElementById('mobileBalanceLabel');
    const balanceError = document.getElementById('balanceError');
    const paymentStatusPill = document.getElementById('orderPaymentStatusPill');
    const summaryItemCount = document.getElementById('summaryItemCount');
    const previewPrintBtn = document.getElementById('previewPrintBtn');
    const triggerPrintBtn = document.getElementById('triggerPrintBtn');

    const initialItems = @json(old('items', $editItems ?? []));
    const dimensionFormulas = @json(($dimensionFormulas ?? collect())->mapWithKeys(fn($f, $kind) => [$kind => ['name' => $f->name, 'expression' => $f->expression]])->all());
    let itemCounter = 0;

    function fmt(val) {
        const n = Number.isFinite(val) ? val : 0;
        return 'PKR ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function updateItemNumbers() {
        const rows = itemsEl.querySelectorAll('.order-item-row');
        rows.forEach((row, i) => {
            row.querySelector('.item-heading').textContent = '#' + (i + 1);
            const removeBtn = row.querySelector('.remove-item');
            removeBtn.disabled = rows.length <= 1;
        });
        if (summaryItemCount) {
            summaryItemCount.textContent = rows.length + ' ' + (rows.length === 1 ? 'line item' : 'line items');
        }
    }

    function updatePaymentStatusPill(itemsTotal, payment) {
        if (!paymentStatusPill) return;
        paymentStatusPill.classList.remove('is-unpaid', 'is-partial', 'is-paid');
        if (itemsTotal > 0 && payment >= itemsTotal - 0.0001) {
            paymentStatusPill.textContent = 'Paid';
            paymentStatusPill.classList.add('is-paid');
        } else if (payment > 0.0001) {
            paymentStatusPill.textContent = 'Partial';
            paymentStatusPill.classList.add('is-partial');
        } else {
            paymentStatusPill.textContent = 'Unpaid';
            paymentStatusPill.classList.add('is-unpaid');
        }
    }

    function recalc() {
        let itemsTotal = 0;
        itemsEl.querySelectorAll('.order-item-row').forEach((row) => {
            calculateDimensions(row);
            const qty = Math.max(0, parseFloat(row.querySelector('.item-qty').value) || 0);
            const price = Math.max(0, parseFloat(row.querySelector('.item-price').value) || 0);
            const lineTotal = qty * price;
            itemsTotal += lineTotal;
            row.querySelector('.item-line-total').textContent = fmt(lineTotal);
        });

        const payment = Math.max(0, parseFloat(paymentInput?.value) || 0);
        const exceeds = payment > itemsTotal + 0.0001;
        const remaining = exceeds ? 0 : Math.max(0, itemsTotal - payment);
        const formattedRemaining = fmt(remaining);

        totalLabel.textContent = fmt(itemsTotal);
        if (paymentSummaryLabel) paymentSummaryLabel.textContent = fmt(payment);
        balanceLabel.textContent = formattedRemaining;
        if (mobileBalanceLabel) mobileBalanceLabel.textContent = formattedRemaining;

        if (balanceError) balanceError.classList.toggle('d-none', !exceeds);
        if (paymentInput && paymentInput.type !== 'hidden') {
            paymentInput.classList.toggle('is-invalid', exceeds);
        }

        updatePaymentStatusPill(itemsTotal, payment);
    }

    function calculateDimensions(row) {
        const dims = {
            Length: row.querySelector('.item-length').value,
            Width: row.querySelector('.item-width').value,
            Height: row.querySelector('.item-height').value,
        };
        const error = row.querySelector('.item-formula-error');
        error.classList.add('d-none');
        const status = row.querySelector('.item-formula-status');
        const inactive = ['nali', 'kat'].filter(kind => !dimensionFormulas[kind]);
        status.textContent = inactive.length
            ? inactive.map(kind => kind === 'nali' ? 'Nali' : 'Kat').join(' and ') + ' formula not active. Ask an Administrator / Owner to configure and activate it in Settings.'
            : '';

        for (const kind of ['nali', 'kat']) {
            const out = row.querySelector('.item-' + kind + '-result');
            const formula = dimensionFormulas[kind];
            if (!formula) { out.textContent = 'Inactive'; continue; }
            if (!dims.Length || !dims.Width || !dims.Height) { out.textContent = 'Enter all dimensions'; continue; }
            try {
                out.textContent = evaluateFormula(formula.expression, dims).toLocaleString('en-US', { maximumFractionDigits: 6 });
            } catch (e) {
                out.textContent = '—';
                error.textContent = e.message;
                error.classList.remove('d-none');
            }
        }
    }

    function evaluateFormula(s, d) {
        const tokens = s.match(/Length|Width|Height|(?:\d+(?:\.\d*)?|\.\d+)|[()+\-*\/]/gi) || [];
        if (s.replace(/Length|Width|Height|(?:\d+(?:\.\d*)?|\.\d+)|[()+\-*\/]/gi, '').trim() || !tokens.length) throw Error('Invalid formula.');
        let i = 0;
        const factor = () => {
            if (i >= tokens.length) throw Error('Formula is incomplete.');
            const x = tokens[i++];
            if (x === '+') return factor();
            if (x === '-') return -factor();
            if (x === '(') {
                const v = expr();
                if (tokens[i++] !== ')') throw Error('Check formula parentheses.');
                return v;
            }
            if (/^[\d.]+$/.test(x)) return Number(x);
            const v = d[x[0].toUpperCase() + x.slice(1).toLowerCase()];
            if (v === undefined || v === '') throw Error('Enter all dimensions.');
            return Number(v);
        };
        const term = () => {
            let v = factor();
            while (tokens[i] === '*' || tokens[i] === '/') {
                const o = tokens[i++], r = factor();
                if (o === '/' && r === 0) throw Error('Formula divides by zero.');
                v = o === '*' ? v * r : v / r;
            }
            return v;
        };
        const expr = () => {
            let v = term();
            while (tokens[i] === '+' || tokens[i] === '-') {
                const o = tokens[i++], r = term();
                v = o === '+' ? v + r : v - r;
            }
            return v;
        };
        const value = expr();
        if (i !== tokens.length || !Number.isFinite(value)) throw Error('Invalid formula.');
        return value;
    }

    function togglePaymentRef() {
        if (!paymentMethod || !paymentRefWrapper) return;
        const method = paymentMethod.value;
        const show = method === 'Bank Transfer' || method === 'Cheque' || method === 'Online';
        paymentRefWrapper.classList.toggle('d-none', !show);
        paymentRefLabel.textContent = method === 'Cheque' ? 'Cheque number' : 'Transaction / reference number';
        if (!show) {
            paymentRefInput.value = '';
            paymentRefInput.classList.remove('is-invalid');
        }
    }

    function selectProduct(row, product) {
        row.querySelector('.item-product-id').value = product.id;
        row.querySelector('.item-name').value = product.name;
        row.querySelector('.item-selected-product').textContent =
            (product.product_code ? product.product_code + ' · ' : '') + product.name;
        row.querySelector('.item-product-selection').classList.remove('d-none');
        row.querySelector('.item-product-results').classList.add('d-none');
        row.querySelector('.item-product-search').value = '';
        row.querySelector('.item-name').classList.remove('is-invalid');
    }

    function wireProductSearch(row) {
        const searchInput = row.querySelector('.item-product-search');
        const results = row.querySelector('.item-product-results');
        const selection = row.querySelector('.item-product-selection');
        let timer;
        let requestNumber = 0;

        async function searchProducts(term) {
            const currentRequest = ++requestNumber;
            results.innerHTML = '<div class="loading-skeleton" aria-hidden="true"><span class="loading-skeleton-line"></span><span class="loading-skeleton-line"></span><span class="loading-skeleton-line"></span></div>';
            results.classList.remove('d-none');
            try {
                const response = await fetch('/products/search?q=' + encodeURIComponent(term), {
                    headers: { Accept: 'application/json' }
                });
                if (!response.ok) throw new Error('Product search failed.');

                const products = await response.json();
                if (currentRequest !== requestNumber) return;
                results.replaceChildren();

                if (!products.length) {
                    const empty = document.createElement('div');
                    empty.className = 'list-group-item text-secondary small';
                    empty.textContent = 'No active products found. You can enter a custom item name below.';
                    results.appendChild(empty);
                } else {
                    products.forEach((product) => {
                        const option = document.createElement('button');
                        option.type = 'button';
                        option.className = 'list-group-item list-group-item-action text-start';
                        option.textContent = [
                            product.product_code,
                            product.name,
                            product.product_type,
                            product.paper_type,
                            product.paper_grade
                        ].filter(Boolean).join(' · ');
                        option.addEventListener('click', () => selectProduct(row, product));
                        results.appendChild(option);
                    });
                }
                results.classList.remove('d-none');
            } catch (error) {
                if (currentRequest !== requestNumber) return;
                results.replaceChildren();
                const failure = document.createElement('div');
                failure.className = 'list-group-item text-danger small';
                failure.textContent = 'Could not load products. You can still enter a custom item name.';
                results.appendChild(failure);
                results.classList.remove('d-none');
            }
        }

        searchInput.addEventListener('focus', () => searchProducts(searchInput.value));
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => searchProducts(searchInput.value), 180);
        });
        row.querySelector('.item-name').addEventListener('input', () => {
            row.querySelector('.item-product-id').value = '';
            selection.classList.add('d-none');
        });
        row.querySelector('.item-use-custom').addEventListener('click', () => {
            row.querySelector('.item-product-id').value = '';
            selection.classList.add('d-none');
            row.querySelector('.item-name').focus();
        });
        document.addEventListener('click', (event) => {
            if (!row.contains(event.target)) results.classList.add('d-none');
        });
    }

    function addItem(initialItem) {
        const idx = itemCounter++;
        const num = itemsEl.children.length + 1;
        const html = tpl.innerHTML.replaceAll('__INDEX__', idx).replaceAll('__NUM__', num);
        const div = document.createElement('div');
        div.innerHTML = html.trim();
        const row = div.firstElementChild;
        wireProductSearch(row);

        row.querySelector('.item-unit').addEventListener('change', () => {
            row.dataset.unitSet = '1';
        });
        row.querySelector('.item-price').addEventListener('input', () => {
            row.dataset.priceSet = '1';
            recalc();
        });
        row.querySelector('.item-qty').addEventListener('input', recalc);
        row.querySelectorAll('.item-length,.item-width,.item-height').forEach(input => input.addEventListener('input', recalc));
        row.querySelector('.remove-item').addEventListener('click', () => {
            if (itemsEl.querySelectorAll('.order-item-row').length <= 1) return;
            row.remove();
            updateItemNumbers();
            recalc();
        });

        itemsEl.appendChild(row);
        if (initialItem) {
            row.querySelector('.item-name').value = initialItem.product_name || initialItem.product_type || '';
            row.querySelector('.item-paper-grade').value = initialItem.paper_grade || '';
            row.querySelector('.item-paper-type').value = initialItem.paper_type || '';
            row.querySelector('.item-unit').value = initialItem.unit || 'ft';
            row.querySelector('.item-length').value = initialItem.length ?? '';
            row.querySelector('.item-width').value = initialItem.width ?? '';
            row.querySelector('.item-height').value = initialItem.height ?? '';
            row.querySelector('.item-qty').value = initialItem.quantity ?? 1;
            row.querySelector('.item-price').value = initialItem.unit_price ?? '';
            row.querySelector('.item-notes').value = initialItem.notes || '';
            row.querySelector('.item-nali-final').value = initialItem.nali ?? '';
            row.querySelector('.item-kat-final').value = initialItem.kat ?? '';
            if (initialItem.product_id) {
                selectProduct(row, {
                    id: initialItem.product_id,
                    product_code: initialItem.product_code,
                    name: initialItem.product_name || initialItem.product_type
                });
            }
        }
        updateItemNumbers();
        recalc();
    }

    async function loadPreviousOrders() {
        if (!previousOrderSelect) return;
        const customerId = customerSelect.value;
        previousOrderSelect.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = customerId ? 'Choose a previous order' : 'Select a customer first';
        previousOrderSelect.appendChild(placeholder);
        previousOrderSelect.disabled = !customerId;
        if (!customerId) return;
        try {
            const response = await fetch('/orders/previous?customer_id=' + encodeURIComponent(customerId), { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Could not load previous orders.');
            const orders = await response.json();
            if (!orders.length) {
                placeholder.textContent = 'No previous orders available';
                return;
            }
            orders.forEach(order => {
                const option = document.createElement('option');
                option.value = order.id;
                const date = new Date(order.ordered_at).toLocaleDateString();
                option.textContent = order.number + ' · ' + date + ' · PKR ' + Number(order.total).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                previousOrderSelect.appendChild(option);
            });
        } catch (error) {
            placeholder.textContent = 'Could not load previous orders';
            if (previousOrderError) { previousOrderError.textContent = error.message; previousOrderError.classList.remove('d-none'); }
        }
    }

    if (previousOrderSelect) {
        customerSelect.addEventListener('change', () => {
            previousOrderSelect.value = '';
            if (previousOrderError) previousOrderError.classList.add('d-none');
            loadPreviousOrders();
        });
        previousOrderSelect.addEventListener('change', async () => {
            if (!previousOrderSelect.value) return;
            previousOrderSelect.disabled = true;
            if (previousOrderError) previousOrderError.classList.add('d-none');
            try {
                const url = '/orders/' + encodeURIComponent(previousOrderSelect.value) + '/previous-items?customer_id=' + encodeURIComponent(customerSelect.value);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error(response.status === 404 ? 'That order is not available for this customer.' : 'Could not load order items.');
                const copiedItems = await response.json();
                if (!copiedItems.length) throw new Error('This order has no items to copy.');
                itemsEl.replaceChildren();
                itemCounter = 0;
                copiedItems.forEach(item => addItem(item));
                recalc();
            } catch (error) {
                if (previousOrderError) { previousOrderError.textContent = error.message; previousOrderError.classList.remove('d-none'); }
            } finally {
                previousOrderSelect.disabled = false;
            }
        });
        if (customerSelect.value) loadPreviousOrders();
    }

    if (previewPrintBtn) {
        previewPrintBtn.addEventListener('click', () => {
            const isPreview = form.classList.toggle('is-preview');
            previewPrintBtn.querySelector('span').textContent = isPreview ? 'Back to edit' : 'Preview / Print';
            if (triggerPrintBtn) triggerPrintBtn.classList.toggle('d-none', !isPreview);
        });
    }

    addBtn.addEventListener('click', () => addItem());
    if (paymentInput) paymentInput.addEventListener('input', recalc);
    if (paymentMethod) paymentMethod.addEventListener('change', togglePaymentRef);

    form.addEventListener('submit', (e) => {
        let ok = true;

        const hasCustomer = Boolean(customerSelect && customerSelect.value) || Boolean(quickCustomerName && quickCustomerName.value.trim());
        if (!hasCustomer) {
            ok = false;
            customerSelect.classList.add('is-invalid');
        } else {
            customerSelect.classList.remove('is-invalid');
        }

        itemsEl.querySelectorAll('.order-item-row').forEach((row) => {
            const name = row.querySelector('.item-name');
            const productId = row.querySelector('.item-product-id');
            const qty = row.querySelector('.item-qty');
            const price = row.querySelector('.item-price');

            if (!productId.value && !name.value.trim()) {
                ok = false;
                name.classList.add('is-invalid');
            } else {
                name.classList.remove('is-invalid');
            }

            if (!(Number.isInteger(Number(qty.value)) && Number(qty.value) > 0)) {
                ok = false;
                qty.classList.add('is-invalid');
            } else {
                qty.classList.remove('is-invalid');
            }

            if (price.value === '' || parseFloat(price.value) < 0 || Number.isNaN(parseFloat(price.value))) {
                ok = false;
                price.classList.add('is-invalid');
            } else {
                price.classList.remove('is-invalid');
            }
        });

        let itemsTotal = 0;
        itemsEl.querySelectorAll('.order-item-row').forEach((row) => {
            itemsTotal += (Math.max(0, parseFloat(row.querySelector('.item-qty').value) || 0)) * (Math.max(0, parseFloat(row.querySelector('.item-price').value) || 0));
        });

        if (paymentInput && paymentInput.type !== 'hidden') {
            const payment = Math.max(0, parseFloat(paymentInput.value) || 0);
            if (payment > itemsTotal + 0.0001) {
                ok = false;
                paymentInput.classList.add('is-invalid');
                if (balanceError) balanceError.classList.remove('d-none');
            }
        }

        if (paymentMethod) {
            const method = paymentMethod.value;
            if ((method === 'Bank Transfer' || method === 'Cheque') && !paymentRefInput.value.trim()) {
                ok = false;
                paymentRefInput.classList.add('is-invalid');
            } else if (paymentRefInput) {
                paymentRefInput.classList.remove('is-invalid');
            }
        }

        if (!ok) {
            e.preventDefault();
            const firstErr = form.querySelector('.is-invalid');
            if (firstErr) firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    const seedItems = Array.isArray(initialItems) ? initialItems : Object.values(initialItems || {});
    if (seedItems.length) {
        seedItems.forEach(addItem);
    } else {
        addItem();
    }
    togglePaymentRef();
    recalc();
})();
</script>
