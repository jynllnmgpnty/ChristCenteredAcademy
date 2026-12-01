@extends('layouts.dashboard')

@section('title', 'Open Daily Closing - ' . $closingDate)
@section('page_title', 'Open Daily Closing')

@section('content')
<div class="portal-page-container">

    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
        <a href="{{ route('admin.cashier.index') }}" style="color: #64748b; display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem; text-decoration: none;">
            <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Back to Closing History
        </a>
    </div>

    <h2 style="margin: 0 0 4px; font-size: 1.35rem; font-weight: 800; color: #07095a;">
        Daily Closing Report
    </h2>
    <p style="color: #64748b; font-size: 0.875rem; margin: 0 0 24px;">
        {{ \Carbon\Carbon::parse($closingDate)->format('l, F j, Y') }} &mdash; {{ auth()->user()->name }}
    </p>

    {{-- Today's System Summary KPIs --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 28px;">
        <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #166534; letter-spacing: 0.05em; margin-bottom: 4px;">Gross Collections</div>
            <div style="font-size: 1.4rem; font-weight: 800; font-family: 'Courier New', monospace; color: #166534;">₱{{ number_format($grossCollections, 2) }}</div>
        </div>
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #059669; letter-spacing: 0.05em; margin-bottom: 4px;">Cash Receipts</div>
            <div style="font-size: 1.4rem; font-weight: 800; font-family: 'Courier New', monospace; color: #059669;">₱{{ number_format($cashCollections, 2) }}</div>
        </div>
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #0284c7; letter-spacing: 0.05em; margin-bottom: 4px;">GCash</div>
            <div style="font-size: 1.4rem; font-weight: 800; font-family: 'Courier New', monospace; color: #0284c7;">₱{{ number_format($gcashCollections, 2) }}</div>
        </div>
        <div style="background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #7c3aed; letter-spacing: 0.05em; margin-bottom: 4px;">Bank Transfer</div>
            <div style="font-size: 1.4rem; font-weight: 800; font-family: 'Courier New', monospace; color: #7c3aed;">₱{{ number_format($bankCollections, 2) }}</div>
        </div>
        <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #c2410c; letter-spacing: 0.05em; margin-bottom: 4px;">Check</div>
            <div style="font-size: 1.4rem; font-weight: 800; font-family: 'Courier New', monospace; color: #c2410c;">₱{{ number_format($checkCollections, 2) }}</div>
        </div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 4px;">Transactions</div>
            <div style="font-size: 1.4rem; font-weight: 800; font-family: 'Courier New', monospace; color: #1e293b;">{{ $todayPayments->count() }}</div>
        </div>
    </div>

    @if($todayPayments->isEmpty())
    <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 10px; padding: 16px 18px; margin-bottom: 24px; font-size: 0.875rem; color: #92400e;">
        <strong>⚠ No posted payment transactions found for today.</strong> You may still submit a closing with zero collections.
    </div>
    @endif

    <form method="POST" action="{{ route('admin.cashier.store') }}">
        @csrf
        <input type="hidden" name="closing_date" value="{{ $closingDate }}">
        <input type="hidden" name="school_year_id" value="{{ $schoolYearId }}">

        {{-- Hidden system-computed totals --}}
        <input type="hidden" name="system_cash_collections" value="{{ $cashCollections }}">
        <input type="hidden" name="system_gcash_collections" value="{{ $gcashCollections }}">
        <input type="hidden" name="system_bank_collections" value="{{ $bankCollections }}">

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">

            {{-- Left: Cashier Input --}}
            <div>
                <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
                    <h4 style="margin: 0 0 18px; font-size: 1rem; font-weight: 700; color: #07095a; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="wallet" style="width: 16px; height: 16px;"></i> Cashier Input
                    </h4>

                    <div style="margin-bottom: 16px;">
                        <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #374151; margin-bottom: 6px;">
                            Opening Float (Cash on Hand at Start of Day) <span style="color:#cf0707">*</span>
                        </label>
                        <input type="number" name="opening_float" step="0.01" min="0" value="{{ old('opening_float', 0) }}" required
                            style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 9px 12px; font-size: 0.9rem; box-sizing: border-box;">
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #374151; margin-bottom: 6px;">
                            Actual Physical Cash Counted <span style="color:#cf0707">*</span>
                        </label>
                        <input type="number" name="actual_cash_counted" id="actualCashCounted" step="0.01" min="0" value="{{ old('actual_cash_counted', 0) }}" required
                            style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 9px 12px; font-size: 0.9rem; box-sizing: border-box;"
                            oninput="computeVariance()">
                        <p style="font-size: 0.78rem; color: #64748b; margin: 4px 0 0;">This is the physical cash you counted at end of day, excluding GCash / bank transfers.</p>
                    </div>

                    {{-- Computed Variance Preview --}}
                    <div id="variancePreview" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; font-size: 0.85rem;">
                        <div style="display: flex; justify-content: space-between; color: #475569; margin-bottom: 4px;">
                            <span>Opening Float</span>
                            <span style="font-family: 'Courier New', monospace;">₱{{ number_format($cashCollections, 2) }}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; color: #475569; margin-bottom: 4px;">
                            <span>+ Cash Received Today</span>
                            <span style="font-family: 'Courier New', monospace;">₱{{ number_format($cashCollections, 2) }}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-weight: 700; color: #1e293b; border-top: 1px solid #e2e8f0; padding-top: 6px; margin-top: 4px;">
                            <span>Expected Cash on Hand</span>
                            <span style="font-family: 'Courier New', monospace;" id="expectedCashDisplay">₱{{ number_format($cashCollections, 2) }}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-weight: 800; margin-top: 8px; padding-top: 8px; border-top: 2px solid #e2e8f0;">
                            <span>Cash Variance</span>
                            <span style="font-family: 'Courier New', monospace;" id="varianceDisplay">₱0.00</span>
                        </div>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #374151; margin-bottom: 6px;">Notes / Remarks</label>
                        <textarea name="notes" rows="3" placeholder="Any discrepancies, explanations, or notes for the supervisor..."
                            style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 9px 12px; font-size: 0.875rem; resize: vertical; box-sizing: border-box;">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Right: Denomination Breakdown --}}
            <div>
                <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
                    <h4 style="margin: 0 0 18px; font-size: 1rem; font-weight: 700; color: #07095a; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="coins" style="width: 16px; height: 16px;"></i> Cash Denomination Count
                    </h4>
                    <p style="font-size: 0.8rem; color: #64748b; margin: 0 0 16px;">Enter the quantity of each bill/coin counted. Total auto-computes and updates actual cash field.</p>

                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <th style="padding: 8px 10px; text-align: left; font-size: 0.75rem; font-weight: 700; color: #64748b;">Denomination</th>
                                <th style="padding: 8px 10px; text-align: center; font-size: 0.75rem; font-weight: 700; color: #64748b;">Qty</th>
                                <th style="padding: 8px 10px; text-align: right; font-size: 0.75rem; font-weight: 700; color: #64748b;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $denomList = [1000, 500, 200, 100, 50, 20, 10, 5, 1, '0.25']; @endphp
                            @foreach($denomList as $i => $denom)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 8px 10px; font-weight: 600; color: #1e293b;">
                                    <input type="hidden" name="denominations[{{ $i }}][denomination]" value="{{ $denom }}">
                                    ₱{{ number_format((float)$denom, $denom < 1 ? 2 : 0) }}
                                </td>
                                <td style="padding: 8px 10px; text-align: center;">
                                    <input type="number" name="denominations[{{ $i }}][quantity]" min="0" value="0"
                                        class="denom-qty" data-value="{{ $denom }}"
                                        style="width: 70px; border: 1px solid #d1d5db; border-radius: 6px; padding: 4px 8px; text-align: center; font-size: 0.85rem;"
                                        oninput="recomputeDenomTotal()">
                                </td>
                                <td style="padding: 8px 10px; text-align: right; font-family: 'Courier New', monospace; font-size: 0.85rem;" id="sub_{{ $i }}">₱0.00</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="border-top: 2px solid #07095a; background: #f8fafc;">
                                <td colspan="2" style="padding: 10px 10px; font-weight: 800; color: #07095a; font-size: 0.9rem;">Total Counted</td>
                                <td style="padding: 10px 10px; text-align: right; font-family: 'Courier New', monospace; font-weight: 800; color: #07095a; font-size: 0.9rem;" id="denomTotal">₱0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                    <p style="font-size: 0.77rem; color: #94a3b8; margin: 8px 0 0;">Denomination total auto-fills Actual Cash Counted above.</p>
                </div>
            </div>
        </div>

        <div style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 12px;">
            <a href="{{ route('admin.cashier.index') }}" class="btn btn-outline" style="padding: 10px 24px; color: #475569; border-color: #d1d5db;">Cancel</a>
            <button type="submit" class="btn" style="background: #07095a; color: #ffde1b; font-weight: 700; padding: 10px 28px; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                <i data-lucide="check-circle" style="width: 15px; height: 15px;"></i>
                Submit Daily Closing
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    const cashCollections = {{ $cashCollections }};
    let openingFloat = 0;

    function recomputeDenomTotal() {
        let total = 0;
        document.querySelectorAll('.denom-qty').forEach(function(input, i) {
            const qty = parseInt(input.value) || 0;
            const val = parseFloat(input.dataset.value) || 0;
            const subtotal = Math.round(qty * val * 100) / 100;
            total += subtotal;
            document.getElementById('sub_' + i).textContent = '₱' + subtotal.toFixed(2);
        });
        total = Math.round(total * 100) / 100;
        document.getElementById('denomTotal').textContent = '₱' + total.toFixed(2);
        document.getElementById('actualCashCounted').value = total.toFixed(2);
        computeVariance();
    }

    function computeVariance() {
        const openFloat = parseFloat(document.querySelector('[name=opening_float]').value) || 0;
        const actual = parseFloat(document.getElementById('actualCashCounted').value) || 0;
        const expected = Math.round((openFloat + cashCollections) * 100) / 100;
        const variance = Math.round((actual - expected) * 100) / 100;
        document.getElementById('expectedCashDisplay').textContent = '₱' + expected.toFixed(2);
        const varEl = document.getElementById('varianceDisplay');
        varEl.textContent = (variance >= 0 ? '+' : '') + '₱' + variance.toFixed(2);
        varEl.style.color = variance === 0 ? '#059669' : (variance > 0 ? '#0284c7' : '#cf0707');
    }

    document.querySelector('[name=opening_float]').addEventListener('input', computeVariance);
    computeVariance();
</script>
@endpush
@endsection

