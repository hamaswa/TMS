<!DOCTYPE html>
<html lang="ur" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $receiptItems = isset($singleItem)
            ? collect([$singleItem])
            : $counterOrder->items->where('status', 'confirmed');
        $hasClothItems = $receiptItems->contains('type', 'cloth');
        $hasTailoringItems = $receiptItems->contains('type', 'tailoring');
        $receiptNumber = isset($singleItem)
            ? ($singleItem->item_serial ?:
            $counterOrder->displayNumber())
            : $counterOrder->displayNumber();
        $receiptLabel =
            $hasClothItems && $hasTailoringItems
                ? 'مشترکہ آرڈر رسید'
                : ($hasTailoringItems
                    ? 'سلائی آرڈر رسید'
                    : 'کپڑے کی رسید');
    @endphp
    <title>{{ isset($singleItem) ? 'آئٹم رسید' : $receiptLabel }} — {{ $receiptNumber }}</title>
    <style>
        @font-face {
            font-family: 'Noto Nastaliq Urdu';
            src: url('/assets/fonts/noto-nastaliq-urdu/NotoNastaliqUrdu-VariableFont_wght.woff2') format('woff2');
            font-display: swap
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            color: #16283d;
            background: #eef2f6;
            font-family: 'Noto Nastaliq Urdu', serif
        }

        .print-toolbar {
            display: flex;
            justify-content: center;
            gap: 8px;
            padding: 12px
        }

        .print-toolbar a,
        .print-toolbar button {
            border: 1px solid #bdd0e4;
            border-radius: 8px;
            padding: 7px 12px;
            color: #173b62;
            background: #fff;
            font: 700 13px inherit;
            text-decoration: none;
            cursor: pointer
        }

        .print-toolbar .primary {
            border-color: #1769e0;
            color: #fff;
            background: #1769e0
        }

        .receipt {
            width: 80mm;
            min-height: 120mm;
            margin: 0 auto 24px;
            padding: 7mm;
            background: #fff;
            box-shadow: 0 10px 30px rgba(22, 40, 61, .12)
        }

        .tms-paper-a4 .receipt {
            width: 210mm;
            min-height: 297mm;
            padding: 16mm
        }

        /* Logo beside the shop name and receipt title in one compact row, to save paper. */
        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-align: center
        }

        .brand img {
            display: block;
            flex: 0 0 auto;
            max-width: 72px;
            max-height: 60px;
            object-fit: contain
        }

        .brand-text {
            min-width: 0
        }

        .brand h1 {
            margin: 0;
            font-size: 19px;
            line-height: 1.3
        }

        /* Long shop names print a little smaller so they take fewer lines. */
        .brand h1.is-long {
            font-size: 16px
        }

        /* Nastaliq letters reach high above the line, so the title gets a tall line and clear space under the
           name, however many lines the name wraps to. */
        .brand p {
            margin: 0;
            padding-top: 7px;
            color: #68798b;
            font-size: 12px;
            line-height: 2.4
        }

        .receipt-head {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin: 10px 0 8px;
            padding: 6px 0;
            border-top: 2px solid #173b62;
            border-bottom: 1px solid #ccd7e3
        }

        .receipt-head div {
            min-width: 0
        }

        .receipt-head small {
            display: block;
            color: #718096;
            font-size: 10px
        }

        .receipt-head strong {
            display: block;
            direction: ltr;
            font: 800 13px Arial, sans-serif;
            overflow-wrap: anywhere
        }

        /* Customer on one line, label and name side by side like the totals, so it takes little paper. */
        .customer {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 8px;
            padding: 4px 0 6px;
            border-bottom: 1px solid #e1e7ee
        }

        .customer small {
            flex: 0 0 auto;
            color: #718096;
            font-size: 13px
        }

        .customer strong {
            min-width: 0;
            font-size: 15px;
            overflow-wrap: anywhere
        }

        .items {
            display: grid;
            gap: 8px
        }

        .item {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 5px;
            padding: 10px 0;
            border-bottom: 1px solid #dce4ec;
            break-inside: avoid
        }

        .item-kind {
            margin: 0 0 2px;
            color: #42566c;
            font-size: 9px;
            font-weight: 900
        }

        .item h2 {
            min-width: 0;
            margin: 0 0 3px;
            font-size: 13px;
            line-height: 1.75
        }

        .item p {
            margin: 0;
            color: #65768a;
            font-size: 10px;
            line-height: 1.9
        }

        .item-price {
            direction: ltr;
            justify-self: start;
            white-space: nowrap;
            font: 800 12px Arial, sans-serif;
            text-align: left
        }

        .stitching-note {
            margin-top: 6px !important;
            padding: 6px 8px;
            border-right: 2px solid #173b62;
            color: #243649 !important;
            background: #f7f9fb
        }

        .summary {
            margin-top: 14px;
            border-top: 2px solid #173b62
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 7px 0;
            border-bottom: 1px solid #e1e7ee
        }

        .summary-row strong {
            direction: ltr;
            font: 800 13px Arial, sans-serif
        }

        .summary-row.total {
            font-size: 15px
        }

        .item-serial-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 2px;
        }

        .item-serial-row .item-serial {
            margin-bottom: 0;
        }

        /* Thermal paper prints only black (red came out faint grey), so "returned" is large, extra bold black text. */
        .returned-note {
            display: inline-block;
            color: #000;
            font-weight: 900;
            font-size: 15px;
            line-height: 1.8;
        }

        .item--returned .item-price {
            text-decoration: line-through;
            color: #8a94a3;
        }

        .summary-row.balance {
            color: #a63b32
        }

        .footer {
            margin-top: 10px;
            text-align: center;
            color: #526477;
            font-size: 10px
        }

        /* Address, phone and note sit close together; 1.6 still leaves room for an Urdu address. */
        .footer p {
            margin: 0;
            line-height: 1.6
        }

        .qr {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 12px
        }

        .qr svg {
            width: 68px;
            height: 68px
        }

        .qr span {
            max-width: 120px;
            font-size: 9px
        }

        .reference {
            direction: ltr;
            font: 700 9px Arial, sans-serif
        }

        .tms-paper-a4 .items {
            grid-template-columns: 1fr 1fr;
            gap: 0 20px
        }

        .tms-paper-a4 .item {
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 10px;
            padding: 13px 0
        }

        .tms-paper-a4 .item h2 {
            font-size: 15px
        }

        .tms-paper-a4 .item p {
            font-size: 12px
        }

        .tms-paper-a4 .summary {
            max-width: 390px;
            margin-right: auto
        }

        .tms-paper-a4 .receipt-head strong {
            font-size: 15px
        }

        .brand p,
        .receipt-head small,
        .customer small,
        .item p,
        .footer {
            color: #243649;
            font-weight: 700
        }

        .receipt-head,
        .item,
        .summary,
        .summary-row {
            border-color: #586b7e
        }

        .item p {
            font-size: 11px;
            line-height: 2
        }

        .footer {
            font-size: 10.5px
        }

        .receipt-head .receipt-number {
            white-space: nowrap;
            overflow-wrap: normal;
            font-size: 11px
        }

        .item-serial {
            display: block;
            margin-bottom: 2px;
            direction: ltr;
            font: 800 10px Arial, sans-serif;
            text-align: right
        }

        .order-tracking-qr {
            direction: rtl;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin: 12px 0 7px;
            padding: 9px 0;
            border-top: 1px solid #999;
            border-bottom: 1px solid #999;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .order-tracking-qr svg {
            display: block;
            flex: 0 0 105px;
            width: 105px;
            height: 105px;
        }

        .order-tracking-qr__text {
            max-width: 145px;
            color: #000;
            font-size: 12px;
            font-weight: 900;
            line-height: 1.9;
            text-align: right;
        }

        @media screen and (max-width:700px) {

            .receipt,
            .tms-paper-a4 .receipt {
                width: calc(100% - 20px);
                min-height: 0;
                padding: 18px
            }

            .tms-paper-a4 .items {
                grid-template-columns: 1fr
            }

            .print-toolbar {
                flex-wrap: wrap
            }
        }

        @media print {
            @page {
                size: 80mm auto;
                margin: 6mm 0 3mm
            }

            /* The buttons are for the screen only; the paper shows just the receipt. */
            .print-toolbar {
                display: none !important
            }

            /* Fill the roll's printable width (about 72 mm on an 80 mm POS printer) instead of a fixed
               80 mm plus padding, which ran past the paper and was cut off on the left. */
            body {
                background: #fff
            }

            .receipt {
                width: 100%;
                min-height: 0;
                margin: 0;
                padding: 0 2mm;
                box-shadow: none
            }
        }
    </style>
    @include('print.partials.bold-ink')
</head>

<body class="tms-counter-order-print tms-paper-{{ $printConfig['paper'] }}">
    <nav class="print-toolbar" aria-label="پرنٹ اختیارات">
        <button class="primary" type="button" onclick="window.print()">ابھی پرنٹ کریں</button>
        @if (count($printConfig['paper_options']) > 1)
            @foreach ($printConfig['paper_options'] as $paper => $label)
                <a href="{{ request()->fullUrlWithQuery(['paper' => $paper]) }}">{{ $label }}</a>
            @endforeach
        @endif
        @if (request()->boolean('autoprint'))
            {{-- Opened right after confirming: go back to the order rather than history. --}}
            <a href="{{ route('admin.counter-orders.edit', $counterOrder) }}">آرڈر پر واپس جائیں</a>
        @else
            <button type="button"
                onclick="window.close(); window.setTimeout(function () { window.history.back(); }, 100);">
                رسید بند کریں
            </button>
        @endif
    </nav>
    <main class="receipt">
        <header class="brand">
            @if ($setting?->logo_url)
                <img src="{{ $setting->logo_url }}" alt="{{ $setting->name }} لوگو">
            @endif
            <div class="brand-text">
                <h1 @class(['is-long' => mb_strlen($setting?->name ?: 'BuyNStitch') > 18])>{{ $setting?->name ?: 'BuyNStitch' }}</h1>
                <p>{{ isset($singleItem) ? ($singleItem->type === 'tailoring' ? 'سلائی رسید' : 'کپڑے کی رسید') : $receiptLabel }}
                </p>
            </div>
        </header>
        <section class="receipt-head">
            <div><small>{{ isset($singleItem) ? 'آئٹم سیریل' : 'آرڈر نمبر' }}</small><strong
                    class="receipt-number">{{ $receiptNumber }}</strong></div>
            <div><small>تاریخ</small><strong>{{ $counterOrder->created_at?->format('d-m-Y h:i A') }}</strong></div>
        </section>
        <section class="customer"><small>گاہک</small><strong>{{ \App\Services\ReportDashboardService::customerLabel($counterOrder->customer?->name) }}</strong></section>
        @php
            $returnedItems = isset($singleItem) ? collect() : ($returnedItems ?? collect());
            $returnedTotal = (float) $returnedItems->sum('amount');
        @endphp
        <section class="items" aria-label="آرڈر آئٹمز">
            @foreach ($receiptItems as $item)
                @php
                    $returned = $returnedItems->get($item->id);
                    $fullyReturned = $returned && $returned->amount >= (float) $item->line_total - 0.01;
                @endphp
                <article class="item {{ $fullyReturned ? 'item--returned' : '' }}">
                    <div>
                        @if ($item->item_serial && !isset($singleItem))
                            <div class="item-serial-row">
                                <span class="item-serial">{{ $item->item_serial }}</span>
                                @if ($returned)
                                    <span class="returned-note">↩ {{ $fullyReturned ? 'واپس شدہ' : rtrim(rtrim(number_format($returned->quantity, 2), '0'), '.').' واپس · Rs. '.number_format($returned->amount, 2) }}</span>
                                @endif
                            </div>
                        @endif
                        @if ($item->type === 'cloth')
                            <div class="item-kind">{{ $item->cloth?->countsPieces() ? 'آئٹم کی خریداری' : 'کپڑے کی خریداری' }}</div>
                            <h2 dir="auto">{{ collect([$item->cloth?->name, $item->cloth?->brand?->name, $item->cloth?->type?->name])->filter()->implode(' — ') }}</h2>
                            <p>{{ data_get($item->details, 'color') ?: 'رنگ لاگو نہیں' }} ·
                                @if ($item->cloth?->countsWholeItems())
                                    {{ (int) $item->quantity }} {{ $item->cloth->stockUnitLabel() }} · Rs. {{ number_format((float) $item->unit_price, 2) }} فی {{ $item->cloth->stockUnitLabel() }}
                                @elseif (data_get($item->details, 'sale_price_basis') === \App\Models\Cloth::SALE_PRICE_PER_SUIT)
                                    {{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }} سوٹ × {{ number_format((float) $item->length, 2) }} میٹر · Rs. {{ number_format((float) $item->unit_price, 2) }} فی سوٹ
                                @else
                                    {{ number_format((float) $item->length, 2) }} میٹر · Rs. {{ number_format((float) $item->unit_price, 2) }} فی میٹر
                                @endif
                            </p>
                        @else
                            <div class="item-kind">سلائی کا آرڈر</div>
                            <h2 dir="auto">{{ $item->measurementProfile?->name }}</h2>
                            <p>{{ $item->measurementTemplate?->name }} · {{ (int) $item->quantity }} سوٹ · واپسی
                                {{ $item->due_date?->format('d-m-Y') }}</p>
                            @if ($item->note)
                                <p class="stitching-note" dir="auto"><strong>خصوصی ہدایت:</strong>
                                    {{ $item->note }}</p>
                            @endif
                        @endif
                    </div>
                    <strong class="item-price">Rs. {{ number_format((float) $item->line_total, 2) }}</strong>
                </article>
            @endforeach
        </section>
        @if (! empty($trackingQrSvg))
            <aside class="order-tracking-qr" data-tracking-url="{{ $trackingUrl ?? '' }}"
                aria-label="آرڈر کی صورتحال دیکھنے کا QR کوڈ">
                {!! $trackingQrSvg !!}
                <div class="order-tracking-qr__text">آرڈر کی صورتحال اور بقایا دیکھنے کے لیے اسکین کریں۔</div>
            </aside>
        @endif
        <section class="summary">
            {{-- With returns the slip reads: order total, minus what came back, (minus received, plus cash given
                 back), and what is still owed. --}}
            <div class="summary-row total"><span>{{ isset($singleItem) ? 'آئٹم کی رقم' : 'کل آرڈر' }}</span><strong>Rs. {{ number_format((float) (isset($singleItem) ? $singleItem->line_total : $counterOrder->subtotal), 2) }}</strong>
            </div>
            @unless (isset($singleItem))
                @if ($returnedTotal > 0)
                    <div class="summary-row"><span>واپسی</span><strong>− Rs. {{ number_format($returnedTotal, 2) }}</strong></div>
                @endif
                @if ($returnedTotal <= 0 || (float) $counterOrder->paid_amount > 0)
                    <div class="summary-row"><span>وصول شدہ</span><strong>Rs. {{ number_format((float) $counterOrder->paid_amount, 2) }}</strong></div>
                @endif
                @if (($returnRefund ?? 0) > 0)
                    <div class="summary-row"><span>نقد واپس دیا</span><strong>Rs. {{ number_format((float) $returnRefund, 2) }}</strong></div>
                @endif
                <div class="summary-row balance"><span>اس آرڈر کا بقایا</span><strong>Rs. {{ number_format(max(0, (float) $counterOrder->balance_amount - (float) ($returnBalanceReduction ?? 0)), 2) }}</strong></div>
            @endunless
        </section>
        <footer class="footer">
            @if ($setting?->address)
                <p>{{ $setting->address }}</p>
            @endif
            @if ($setting?->contact_no)
                <p dir="ltr">{{ $setting->contact_no }}</p>
            @endif
            @if ($setting?->note)
                <p>{{ $setting->note }}</p>
            @endif
            @if ($printConfig['show_qr'] && $printConfig['qr_svg'])
                <div class="qr">{!! $printConfig['qr_svg'] !!}<span>رسید کی شناخت کے لیے تصدیقی حوالہ</span></div>
            @endif
            <p class="reference">{{ $counterOrder->serial_number ? 'TECHNICAL REF' : 'ORDER REF' }}: {{ $counterOrder->reference }}</p>
        </footer>
    </main>
    @if (request()->boolean('autoprint'))
        <script>
            // The order was just confirmed: open the print dialog once the receipt (and its logo) has loaded.
            window.addEventListener('load', function() { window.setTimeout(function() { window.print(); }, 300); });
        </script>
    @endif
</body>

</html>
