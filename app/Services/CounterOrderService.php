<?php

namespace App\Services;

use App\Models\Cloth;
use App\Models\CounterOrder;
use App\Models\CounterOrderItem;
use App\Models\Customers;
use App\Models\MeasurementTemplate;
use App\Models\Order;
use App\Models\SaleSession;
use App\Models\Tailor;
use App\Models\Tailorsalary;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\SaleSessionCompletedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CounterOrderService
{
    public function __construct(
        private readonly CounterSaleService $counterSales,
        private readonly MeasurementService $measurements,
        private readonly ProductionWorkforceService $workforce,
        private readonly CounterOrderNumberService $numbers,
        private readonly CustomerLedgerService $ledger,
    ) {}

    /**
     * Unpaid balance of the order's already-confirmed items, capped by what the
     * customer still owes in the ledger (it may have been paid elsewhere).
     */
    public function previousDue(CounterOrder $order): float
    {
        $draftTotal = (float) $order->items()->where('status', CounterOrderItem::STATUS_DRAFT)->sum('line_total');
        $orderPrevious = max(0, round((float) $order->balance_amount - $draftTotal, 2));
        if ($orderPrevious <= 0) {
            return 0.0;
        }

        $ledgerBalance = (float) Transaction::where('userId', (string) $order->user_id)
            ->where('customerId', $order->customer_id === null ? null : (string) $order->customer_id)
            ->sum('remainingBalance');

        return max(0, min($orderPrevious, round($ledgerBalance, 2)));
    }

    public function create(User $actor, Customers $customer, ?string $note = null): CounterOrder
    {
        return CounterOrder::create([
            'reference' => $this->reference(),
            'serial_number' => $this->numbers->nextOrderSerial($actor->businessOwnerId()),
            'user_id' => $actor->businessOwnerId(),
            'customer_id' => $customer->id,
            'created_by_user_id' => $actor->id,
            'status' => CounterOrder::STATUS_DRAFT,
            'note' => $note,
        ]);
    }

    public function fromSaleSession(SaleSession $session, User $actor): CounterOrder
    {
        return DB::transaction(function () use ($session, $actor) {
            $session = SaleSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            $existing = CounterOrder::where('sale_session_id', $session->id)->first();
            if ($existing) {
                return $existing;
            }

            $customer = $this->customerForSession($session);
            $order = CounterOrder::create([
                'reference' => $this->reference(),
                'serial_number' => $this->numbers->nextOrderSerial($session->user_id),
                'user_id' => $session->user_id,
                'customer_id' => $customer->id,
                'sale_session_id' => $session->id,
                'created_by_user_id' => $session->agent_user_id,
                'claimed_by_user_id' => $actor->id,
                'status' => CounterOrder::STATUS_CLAIMED,
                'note' => $session->note,
            ]);

            foreach ($session->items ?? [] as $line) {
                $cloth = Cloth::where('user_id', $session->user_id)
                    ->when(data_get($line, 'setCode'), fn ($query, $code) => $query->where('set_code', $code))
                    ->when(! data_get($line, 'setCode') && data_get($line, 'brandId'), fn ($query) => $query
                        ->where('cloth_brand_id', data_get($line, 'brandId'))
                        ->where('cloth_type_id', data_get($line, 'clothTypeId')))
                    ->first();
                if (! $cloth) {
                    continue;
                }

                $length = (float) (data_get($line, 'length') ?: data_get($line, 'quantity') ?: 1);
                $quantity = max(1, (float) (data_get($line, 'quantity') ?: 1));
                // Order items keep the length of ONE suit; confirming takes length × quantity from stock.
                if ($cloth->countsWholeItems()) {
                    // A packed suit or a piece is one stock unit.
                    $length = 1.0;
                    $line['salePriceBasis'] = Cloth::SALE_PRICE_PER_SUIT;
                } elseif (($line['salePriceBasis'] ?? null) === Cloth::SALE_PRICE_PER_SUIT) {
                    // The app sends the total metres for all suits, e.g. 9 m for 2 suits of 4.5 m.
                    $length = round($length / $quantity, 2);
                }
                $unitPrice = (float) (data_get($line, 'unitPrice') ?: 0);
                $lineTotal = ($line['salePriceBasis'] ?? null) === Cloth::SALE_PRICE_PER_SUIT
                    ? round($unitPrice * $quantity, 2)
                    : round($unitPrice * $length, 2);
                $this->numbers->createItem($order, [
                    'type' => CounterOrderItem::TYPE_CLOTH,
                    'status' => CounterOrderItem::STATUS_DRAFT,
                    'cloth_id' => $cloth->id,
                    'quantity' => $quantity,
                    'length' => $length,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'details' => [
                        'color' => data_get($line, 'color'),
                        'sale_price_basis' => data_get($line, 'salePriceBasis', $cloth->sale_price_basis),
                        'mobile_local_id' => data_get($line, 'localId'),
                    ],
                ]);
            }

            $order->recalculate();

            return $order->fresh('items');
        });
    }

    public function confirm(CounterOrder $order, User $actor, float $payment, string $method, ?string $reference, ?float $finalPrice = null): CounterOrder
    {
        return DB::transaction(function () use ($order, $actor, $payment, $method, $reference, $finalPrice) {
            $order = CounterOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->isClosed()) {
                throw ValidationException::withMessages(['order' => 'بند آرڈر میں نئی تصدیق نہیں ہو سکتی۔']);
            }

            $draftItems = $order->items()->where('status', CounterOrderItem::STATUS_DRAFT)
                ->with(['cloth.brand', 'cloth.type', 'measurementProfile', 'measurementTemplate', 'tailor'])
                ->lockForUpdate()->get();
            if ($draftItems->isEmpty()) {
                throw ValidationException::withMessages(['order' => 'تصدیق کے لیے کوئی نیا آئٹم موجود نہیں ہے۔']);
            }
            $draftTotal = round((float) $draftItems->sum('line_total'), 2);
            $discount = $finalPrice === null ? 0.0 : round($draftTotal - $finalPrice, 2);
            if ($discount < 0 || $discount > $draftTotal) {
                throw ValidationException::withMessages(['final_price' => 'رعایتی قیمت نئے آئٹمز کی رقم سے زیادہ نہیں ہو سکتی۔']);
            }
            $this->applyDiscount($draftItems, $draftTotal, $discount);
            $draftTotal = round($draftTotal - $discount, 2);
            if ($order->customer?->is_walk_in && (
                $draftItems->contains('type', CounterOrderItem::TYPE_TAILORING)
                || round($payment, 2) !== $draftTotal
            )) {
                throw ValidationException::withMessages(['payment' => 'واک اِن فروخت کے لیے پوری ادائیگی لازم ہے؛ کم رقم لینی ہو تو رعایت پر نشان لگا کر قیمت درج کریں۔ سلائی یا ادھار کے لیے پہلے گاہک منتخب کریں۔']);
            }
            $order->recalculate();
            $previousDue = $this->previousDue($order);
            if ($payment < 0 || $payment > round($draftTotal + $previousDue, 2)) {
                throw ValidationException::withMessages(['payment' => 'وصول رقم نئے آئٹمز اور پچھلے بقایا کی کل رقم سے زیادہ نہیں ہو سکتی۔']);
            }
            // Items confirmed earlier, captured before this confirmation adds new ones.
            $previousTailoringItems = $order->items()->where('status', CounterOrderItem::STATUS_CONFIRMED)
                ->where('source_record_type', 'tailoring_order')->orderBy('id')->get();

            // New items are paid first; anything above that clears the previous balance.
            $extraPayment = round(max(0, $payment - $draftTotal), 2);
            $remainingPayment = round($payment - $extraPayment, 2);
            $clothItems = $draftItems->where('type', CounterOrderItem::TYPE_CLOTH)->values();
            if ($clothItems->isNotEmpty()) {
                $clothTotal = round((float) $clothItems->sum('line_total'), 2);
                $clothPayment = min($remainingPayment, $clothTotal);
                $result = $this->counterSales->complete($actor, [
                    'brand_name' => $clothItems->map(fn ($item) => $item->cloth->cloth_brand_id)->all(),
                    'cloth_id' => $clothItems->pluck('cloth_id')->all(),
                    'cloth_type' => $clothItems->map(fn ($item) => $item->cloth->cloth_type_id)->all(),
                    'color' => $clothItems->map(fn ($item) => (string) data_get($item->details, 'color', ''))->all(),
                    'item_total' => $clothItems->pluck('line_total')->map(fn ($value) => (float) $value)->all(),
                    'clothes_rack' => $clothItems->map(fn () => null)->all(),
                    'length' => $clothItems->map(fn ($item) =>
                        data_get($item->details, 'sale_price_basis') === Cloth::SALE_PRICE_PER_SUIT
                            ? (float) $item->length * (float) $item->quantity
                            : (float) $item->length
                    )->all(),
                    'sale_price_basis' => $clothItems->map(fn ($item) =>
                        data_get($item->details, 'sale_price_basis', Cloth::SALE_PRICE_PER_SUIT)
                    )->all(),
                    'suit_quantity' => $clothItems->map(fn ($item) => (float) $item->quantity)->all(),
                    // The sale keeps the price after discount, so returns and profit use what was really charged.
                    'suit_unit_price' => $clothItems->map(fn ($item) => $item->chargedUnitPrice())->all(),
                    'customer_mode' => 'regular',
                    'existing_customer_id' => $order->customer_id,
                    'payment' => $clothPayment,
                    'payment_method' => $method,
                    'payment_reference' => $reference,
                    'paid_on' => now()->toDateString(),
                ]);
                $clothItems->each->update([
                    'status' => CounterOrderItem::STATUS_CONFIRMED,
                    'source_record_type' => 'counter_sale_receipt',
                    'source_record_id' => $result['receipt']->id,
                ]);
                $remainingPayment = round($remainingPayment - $clothPayment, 2);
            }

            foreach ($draftItems->where('type', CounterOrderItem::TYPE_TAILORING) as $item) {
                $paid = min($remainingPayment, (float) $item->line_total);
                $legacyOrder = $this->createTailoringOrder($order, $item, $actor, $paid, $method, $reference);
                $item->update([
                    'status' => CounterOrderItem::STATUS_CONFIRMED,
                    'source_record_type' => 'tailoring_order',
                    'source_record_id' => $legacyOrder->id,
                ]);
                $remainingPayment = round($remainingPayment - $paid, 2);
            }

            if ($extraPayment > 0) {
                $this->payPreviousBalance($order, $previousTailoringItems, $extraPayment, $method, $reference);
            }

            $order->forceFill([
                'status' => CounterOrder::STATUS_CONFIRMED,
                'confirmed_at' => $order->confirmed_at ?: now(),
                'paid_amount' => round((float) $order->paid_amount + $payment, 2),
            ])->save();
            $order->recalculate();

            if ($order->saleSession && ! $order->saleSession->isTerminal()) {
                $receiptId = $order->items()->where('source_record_type', 'counter_sale_receipt')->value('source_record_id');
                $order->saleSession->update([
                    'status' => SaleSession::STATUS_COMPLETED,
                    'completed_by_user_id' => $actor->id,
                    'counter_sale_receipt_id' => $receiptId,
                    'completed_at' => now(),
                    'revision' => $order->saleSession->revision + 1,
                ]);
                $order->saleSession->agent?->notify(new SaleSessionCompletedNotification(
                    $order->saleSession->fresh(['agent', 'completedBy', 'receipt'])
                ));
            }

            return $order->fresh(['items.cloth.brand', 'items.cloth.type', 'items.measurementProfile', 'customer']);
        });
    }

    /**
     * Shares a discount over the new items by their amount. Each line_total becomes the discounted
     * amount; unit_price keeps the original price and details.discount keeps the line's share.
     */
    private function applyDiscount(\Illuminate\Support\Collection $items, float $total, float $discount): void
    {
        if ($discount <= 0) {
            return;
        }
        $remainingTotal = $total;
        $remainingDiscount = $discount;
        foreach ($items as $item) {
            $lineTotal = (float) $item->line_total;
            if ($remainingTotal <= 0 || $lineTotal <= 0) {
                continue;
            }
            $share = round($remainingDiscount * $lineTotal / $remainingTotal, 2);
            $item->update([
                'line_total' => round($lineTotal - $share, 2),
                'details' => array_merge($item->details ?? [], ['discount' => $share]),
            ]);
            $remainingTotal = round($remainingTotal - $lineTotal, 2);
            $remainingDiscount = round($remainingDiscount - $share, 2);
        }
    }

    private function createTailoringOrder(
        CounterOrder $counterOrder,
        CounterOrderItem $item,
        User $actor,
        float $paid,
        string $method,
        ?string $reference,
    ): Order {
        $ownerId = $actor->businessOwnerId();
        $profile = Customers::where('user_id', $ownerId)->findOrFail($item->measurement_profile_id);
        $primaryId = $profile->parent_id ?: $profile->id;
        if ((int) $primaryId !== (int) $counterOrder->customer_id) {
            throw ValidationException::withMessages(['measurement_profile_id' => 'منتخب ناپ اس گاہک کے اکاؤنٹ سے متعلق نہیں ہے۔']);
        }
        $template = MeasurementTemplate::where('user_id', $ownerId)->where('is_active', true)
            ->findOrFail($item->measurement_template_id);
        $measurementSnapshot = collect(data_get($item->details, 'measurement_snapshot', []));
        $missing = $measurementSnapshot->isEmpty()
            ? $this->measurements->missingRequiredMeasurements($profile, $ownerId, $template)
            : collect();
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'measurement_profile_id' => 'محفوظ ناپ نامکمل ہے: '.$missing->join('، '),
            ]);
        }

        $tailor = $item->tailor_id ? Tailor::where('user_id', $ownerId)->findOrFail($item->tailor_id) : null;
        $rate = null;
        if ($tailor && $item->rate_id) {
            $rate = Tailorsalary::where('tailor_id', $tailor->id)->findOrFail($item->rate_id);
        }
        $quantity = max(1, (int) $item->quantity);
        $order = Order::create([
            'customerId' => $counterOrder->customer_id,
            'sub_customer' => $profile->id,
            'measurement_template_id' => $template->id,
            'suitQuantity' => $quantity,
            'totalPayment' => $item->line_total,
            'returnDate' => $item->due_date,
            'design' => 0,
            'tailorId' => $tailor?->id,
            'rateId' => $rate?->id,
            'userId' => $ownerId,
            // The order's own note wins; without one, the customer's standing note (family member first) prints.
            'remarks' => filled($item->note) ? $item->note : ($profile->note ?: $counterOrder->customer?->note),
            'tailor_price' => $rate?->price ?? 0,
            'suitNum' => (string) ($profile->serial_number ?? $profile->id),
            'designPrice' => 0,
            'status' => $tailor ? 'assigned' : 'unassigned',
            'status_changed_at' => now(),
            'tailor_paid_amount' => 0,
            'tailor_payment_status' => 'unpaid',
        ]);
        Transaction::create([
            'recivedPayment' => $paid,
            'remainingBalance' => round((float) $item->line_total - $paid, 2),
            'orderId' => $order->id,
            'customerId' => $counterOrder->customer_id,
            'userId' => $ownerId,
            'Order_type' => 'Tailor',
            'payment_method' => $method,
            'payment_reference' => $reference,
            'paid_on' => now()->toDateString(),
        ]);
        if ($measurementSnapshot->isNotEmpty()) {
            $order->measurementValues()->createMany($measurementSnapshot->all());
        } else {
            $this->measurements->snapshotOrder($order, $profile, $template);
        }
        $this->workforce->syncOrder($order);

        return $order;
    }

    /**
     * Records a payment against the order's earlier items: unpaid tailoring orders
     * first (targeted by orderId), then a general payment that the customer ledger
     * applies to the oldest remaining charges, such as earlier cloth receipts.
     */
    private function payPreviousBalance(
        CounterOrder $order,
        \Illuminate\Support\Collection $previousTailoringItems,
        float $amount,
        string $method,
        ?string $reference,
    ): void {
        $remaining = round($amount, 2);
        $entry = [
            'customerId' => $order->customer_id,
            'userId' => $order->user_id,
            'Order_type' => 'Payment',
            'payment_method' => $method,
            'payment_reference' => $reference,
            'paid_on' => now()->toDateString(),
            'comment' => 'Counter order '.$order->displayNumber().' previous balance',
        ];

        foreach ($previousTailoringItems as $item) {
            if ($remaining <= 0) {
                break;
            }
            $legacyOrder = Order::where('userId', $order->user_id)->find($item->source_record_id);
            $due = $legacyOrder ? $this->ledger->orderBalance($legacyOrder) : 0;
            $paid = round(min($remaining, $due), 2);
            if ($paid <= 0) {
                continue;
            }
            Transaction::create($entry + [
                'orderId' => $legacyOrder->id,
                'recivedPayment' => $paid,
                'remainingBalance' => -$paid,
            ]);
            $remaining = round($remaining - $paid, 2);
        }

        if ($remaining > 0) {
            Transaction::create($entry + [
                'recivedPayment' => $remaining,
                'remainingBalance' => -$remaining,
            ]);
        }
    }

    private function customerForSession(SaleSession $session): Customers
    {
        if ($session->customer_id) {
            return Customers::where('user_id', $session->user_id)->findOrFail($session->customer_id);
        }
        $name = trim((string) data_get($session->customer_data, 'name'));
        $phone = trim((string) data_get($session->customer_data, 'phone'));
        if ($phone !== '' && ($existing = Customers::findByPhoneForOwner($session->user_id, $phone))) {
            return $existing;
        }
        if ($session->customer_mode === 'new' && $name !== '') {
            return Customers::create([
                'name' => $name,
                'phone_number1' => $phone,
                'user_id' => $session->user_id,
                'acquisition_source' => 'sales_agent',
            ]);
        }

        // Each walk-in sale gets its own record, so its dues are never mixed with other buyers'.
        return Customers::newWalkIn((int) $session->user_id);
    }

    private function reference(): string
    {
        do {
            $reference = 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (CounterOrder::where('reference', $reference)->exists());

        return $reference;
    }
}
