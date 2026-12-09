<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 13px; color: #1F2937; line-height: 1.5; }
        .container { max-width: 760px; margin: 0 auto; padding: 40px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 40px; }
        .logo { font-size: 22px; font-weight: bold; color: #1D4ED8; }
        .logo-sub { font-size: 11px; color: #6B7280; margin-top: 2px; }
        .invoice-title { text-align: right; }
        .invoice-title h1 { font-size: 24px; font-weight: bold; color: #111827; }
        .invoice-num { font-size: 13px; color: #6B7280; }
        .badge { display: inline-block; background: #D1FAE5; color: #065F46; padding: 2px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .bill-grid { display: flex; justify-content: space-between; background: #F9FAFB; padding: 20px; border-radius: 10px; margin-bottom: 30px; }
        .bill-col h3 { font-size: 10px; font-weight: bold; color: #9CA3AF; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
        .bill-col p { font-size: 12px; color: #374151; margin-bottom: 3px; }
        .bill-col .name { font-weight: bold; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        thead tr { border-bottom: 2px solid #1F2937; }
        thead th { padding: 8px 5px; text-align: left; font-size: 12px; font-weight: bold; color: #374151; }
        thead th:last-child, thead th:nth-child(3), thead th:nth-child(2) { text-align: right; }
        tbody tr { border-bottom: 1px solid #F3F4F6; }
        tbody td { padding: 10px 5px; font-size: 12px; color: #4B5563; }
        tbody td:last-child, tbody td:nth-child(3) { text-align: right; }
        tbody td:nth-child(2) { text-align: center; }
        .totals { display: flex; justify-content: flex-end; margin-bottom: 30px; }
        .totals-box { width: 260px; }
        .totals-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 12px; color: #4B5563; }
        .totals-total { display: flex; justify-content: space-between; padding: 8px 0; font-weight: bold; color: #111827; font-size: 14px; border-top: 2px solid #1F2937; margin-top: 4px; }
        .footer { text-align: center; font-size: 11px; color: #9CA3AF; border-top: 1px solid #E5E7EB; padding-top: 20px; }
        .footer p { margin-bottom: 3px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <div class="logo"><x-icon name="bolt" class="h-4 w-4 inline" /> Lead365</div>
            <div class="logo-sub">
                Akestech Infotech Pvt. Ltd.<br>
                Noida, UP, India<br>
                GSTIN: 09AASCA4031G1ZN
            </div>
        </div>
        <div class="invoice-title">
            <h1>TAX INVOICE</h1>
            <div class="invoice-num">{{ $invoice->invoice_number }}</div>
            <div class="invoice-num">{{ $invoice->issued_at?->format('d M Y') }}</div>
            <div class="badge" style="margin-top: 6px;">PAID</div>
        </div>
    </div>

    <div class="bill-grid">
        <div class="bill-col">
            <h3>Bill To</h3>
            <p class="name">{{ $invoice->billing_address['name'] ?? '' }}</p>
            <p>{{ $invoice->billing_address['email'] ?? '' }}</p>
            <p>{{ $invoice->billing_address['phone'] ?? '' }}</p>
            <p>{{ $invoice->billing_address['city'] ?? '' }}, {{ $invoice->billing_address['state'] ?? 'India' }}</p>
            @if($invoice->billing_address['gstin'] ?? null)
                <p>GSTIN: {{ $invoice->billing_address['gstin'] }}</p>
            @endif
        </div>
        <div class="bill-col">
            <h3>Payment Info</h3>
            <p>Payment ID: {{ $invoice->payment?->razorpay_payment_id ?? '—' }}</p>
            <p>Date: {{ $invoice->paid_at?->format('d M Y') }}</p>
            <p>Method: Online (Razorpay)</p>
            <p>Currency: INR</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th>Qty</th>
                <th>Unit Price</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->line_items ?? [] as $item)
                <tr>
                    <td>{{ $item['description'] }}</td>
                    <td>{{ $item['quantity'] }}</td>
                    <td>₹{{ number_format($item['unit_price'], 2) }}</td>
                    <td>₹{{ number_format($item['amount'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="totals-box">
            <div class="totals-row"><span>Subtotal (excl. GST)</span><span>₹{{ number_format($invoice->subtotal, 2) }}</span></div>
            <div class="totals-row"><span>CGST (9%)</span><span>₹{{ number_format($invoice->tax_amount / 2, 2) }}</span></div>
            <div class="totals-row"><span>SGST (9%)</span><span>₹{{ number_format($invoice->tax_amount / 2, 2) }}</span></div>
            <div class="totals-total"><span>Total</span><span>₹{{ number_format($invoice->total, 2) }}</span></div>
        </div>
    </div>

    <div class="footer">
        <p>Thank you for your business! This is a computer-generated invoice.</p>
        <p>Questions? Email: billing@leadflow.in | Phone: +91 98765 43210</p>
    </div>
</div>
</body>
</html>