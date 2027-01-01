<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessRole;
use App\Models\Cloth;
use App\Models\ClothBrand;
use App\Models\ClothColor;
use App\Models\ClothType;
use App\Models\CounterOrder;
use App\Models\CounterOrderItem;
use App\Models\CustomerMeasurementHistory;
use App\Models\Customers;
use App\Models\MeasurementTemplate;
use App\Models\Order;
use App\Models\Options;
use App\Models\OptionType;
use App\Models\User;
use App\Services\CounterOrderNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CounterOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_counter_order_can_confirm_cloth_and_tailoring_then_accept_more_items(): void
    {
        [$owner, $customer, $cloth, $stock, $template] = $this->fixture();
        $neckType = OptionType::create([
            'user_id' => $owner->id,
            'Name' => 'گلہ',
            'slug' => 'add_neck_type',
            'type' => 'necktype',
        ]);
        Options::create([
            'user_id' => $owner->id,
            'measurement_template_id' => $template->id,
            'option_id' => $neckType->id,
            'slug' => 'band-collar',
            'Name' => 'Band collar',
        ]);
        $template->update(['system_fields' => ['length', 'necktype']]);

        $this->actingAs($owner)->get(route('admin.counter-orders.create', ['customer' => $customer]))
            ->assertOk()->assertSeeText('ایک آرڈر شروع کریں');
        $this->actingAs($owner)->post(route('admin.counter-orders.store'), [
            'customer_id' => $customer->id,
            'profile_id' => $customer->id,
            'note' => 'Wedding order',
        ])->assertRedirectToRoute('admin.counter-orders.edit', [
            'counterOrder' => 1,
            'profile' => $customer->id,
        ]);
        $counterOrder = CounterOrder::firstOrFail();
        $this->actingAs($owner)->get(route('admin.counter-orders.create', ['customer' => $customer, 'profile' => $customer]))
            ->assertOk()->assertSeeText('اس گاہک کے کھلے آرڈرز')->assertSeeText($counterOrder->reference);

        $this->actingAs($owner)->put(route('admin.Customers.update', $customer), [
            'name' => $customer->name,
            'contact' => $customer->phone_number1,
            'measurement_template_id' => $template->id,
            'length' => 40,
            'add_neck_type' => 'Band collar',
            'return_counter_order' => $counterOrder->id,
            'return_profile' => $customer->id,
        ])->assertRedirect(route('admin.counter-orders.edit', [
            'counterOrder' => $counterOrder,
            'profile' => $customer->id,
        ]));

        $this->actingAs($owner)->post(route('admin.counter-orders.cloth-items.store', $counterOrder), [
            'cloth_id' => $cloth->id,
            'color' => $stock->color,
            'length' => 2,
            'total_price' => 600,
            'note' => 'Internal cloth note must not print',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $clothItem = $counterOrder->items()->where('type', CounterOrderItem::TYPE_CLOTH)->firstOrFail();
        $this->assertSame('300.00', $clothItem->unit_price);
        $this->assertSame('600.00', $clothItem->line_total);

        $this->actingAs($owner)->post(route('admin.counter-orders.tailoring-items.store', $counterOrder), [
            'measurement_profile_id' => $customer->id,
            'measurement_template_id' => $template->id,
            'quantity' => 1,
            'unit_price' => 1200,
            'due_date' => now()->addWeek()->toDateString(),
            'note' => 'Customer requested a soft collar',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $tailoringItem = $counterOrder->items()->where('type', CounterOrderItem::TYPE_TAILORING)->firstOrFail();
        $snapshotLength = collect(data_get($tailoringItem->details, 'measurement_snapshot'))
            ->firstWhere('source_key', 'system.length')['value'];
        $this->assertSame('40', (string) $snapshotLength);
        $snapshotNeck = collect(data_get($tailoringItem->details, 'measurement_snapshot'))
            ->firstWhere('source_key', 'system.necktype')['value'];
        $this->assertSame('Band collar', $snapshotNeck);
        $customer->update(['length' => 99]);

        $editor = $this->actingAs($owner)->get(route('admin.counter-orders.edit', $counterOrder));
        $editor->assertOk()->assertSeeText('آئٹمز اور سلائی ایک ہی آرڈر میں')
            ->assertSeeText('آئٹم اسی فہرست میں شامل یا تبدیل کریں')
            ->assertSeeText('ناپ دیکھیں / تبدیل کریں')
            ->assertSeeText('کل سلائی رقم')
            ->assertSee('id="measurementProfileModal"', false)
            ->assertSee(route('admin.counter-orders.measurements.edit', [$counterOrder, $customer]), false)
            ->assertDontSee('return_counter_order='.$counterOrder->id, false)
            ->assertDontSee('name="linked_item_id"', false)
            ->assertSee('name="tailor_id"', false)
            ->assertDontSee('name="rate_id"', false)
            ->assertSee('name="total_price"', false)
            ->assertDontSee('name="unit_price" id="co-cloth-price"', false)
            ->assertDontSee('name="rack"', false);
        $editor->assertDontSeeText($customer->name.' · #');
        $editor->assertSee('name="quantity"', false)
            ->assertSee('id="co-new-cloth-row"', false)
            ->assertSee('data-length="4.5"', false)
            ->assertSee('data-inline-edit="co-edit-cloth-'.$clothItem->id.'"', false)
            ->assertDontSee('id="clothItemModal"', false)
            ->assertSee(route('admin.counter-orders.items.update', [$counterOrder, $clothItem]), false)
            ->assertSee(route('admin.counter-orders.items.update', [$counterOrder, $tailoringItem]), false);
        $this->assertStringContainsString('co-modal-form', $editor->getContent());

        $this->actingAs($owner)->get(route('admin.counter-orders.measurements.edit', [
            $counterOrder, $customer, 'measurement_template_id' => $template->id,
        ]))->assertOk()
            ->assertSee('class="co-measurement-columns"', false)
            ->assertSee('class="co-measurement-stack"', false)
            ->assertSee('name="system_measurements[length]"', false)
            ->assertSee('name="system_measurements[necktype]"', false);
        $this->actingAs($owner)->patchJson(route('admin.counter-orders.measurements.update', [
            $counterOrder, $customer,
        ]), [
            'measurement_template_id' => $template->id,
            'system_measurements' => ['length' => 41, 'necktype' => 'Band collar'],
        ])->assertOk()->assertJson(['profile_name' => $customer->name]);
        // Order-side edits are saved as template measurement history, not into the shared customer columns.
        $this->assertSame(99.0, (float) $customer->fresh()->length);
        $this->assertSame('41', (string) app(\App\Services\MeasurementService::class)
            ->savedMeasurementRows($customer->fresh(), $owner->id, $template)
            ->firstWhere('source_key', 'system.length')['value']);
        $this->assertSame('41', (string) collect($tailoringItem->fresh()->details['measurement_snapshot'])
            ->firstWhere('source_key', 'system.length')['value']);

        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $counterOrder), [
            'payment' => 1800,
            'payment_method' => 'cash',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount('counter_sale_receipts', 1);
        $this->assertDatabaseCount('orders', 1);
        $this->assertEquals(8, (float) $stock->fresh()->length);
        $this->assertSame(2, $counterOrder->items()->where('status', CounterOrderItem::STATUS_CONFIRMED)->count());
        $legacyOrder = Order::firstOrFail();
        $serialUrl = route('admin.order-prints', ['id' => $legacyOrder->id, 'serial_only' => 1]);
        $this->actingAs($owner)->get($serialUrl)->assertOk()->assertViewIs('order.serial-label')
            ->assertViewHas('displaySerial', $tailoringItem->item_serial);
        $savedSerial = $tailoringItem->item_serial;
        $tailoringItem->update(['item_serial' => null]);
        $this->actingAs($owner)->get($serialUrl)->assertOk()
            ->assertViewHas('displaySerial', $legacyOrder->customers->serial_number
                ?? ($legacyOrder->suitNum ?: $legacyOrder->sub_customer));
        $tailoringItem->update(['item_serial' => $savedSerial]);

        $this->actingAs($owner)->get(route('admin.counter-orders.items.print', [$counterOrder, $tailoringItem]))
            ->assertRedirect(route('admin.order-prints', ['id' => $legacyOrder->id]));
        $this->actingAs($owner)->get(route('admin.order-prints', $legacyOrder))
            ->assertOk()->assertViewIs('order.prints')->assertSeeText('Band collar');

        $this->assertSame($customer->id, (int) $legacyOrder->customerId);
        $this->assertSame($template->id, $legacyOrder->measurement_template_id);
        $this->assertDatabaseHas('order_measurement_values', [
            'order_id' => $legacyOrder->id,
            'source_key' => 'system.length',
            'value' => '41',
        ]);
        $this->assertDatabaseHas('order_measurement_values', [
            'order_id' => $legacyOrder->id,
            'source_key' => 'system.necktype',
            'value' => 'Band collar',
        ]);
        $this->assertDatabaseHas('transactions', ['orderId' => $legacyOrder->id, 'recivedPayment' => 1200]);
        $legacyOrder->measurementValues()->where('source_key', 'system.necktype')->update(['value' => '0']);
        $this->actingAs($owner)->get(route('admin.order-print', $legacyOrder))
            ->assertOk()
            ->assertSeeText($tailoringItem->item_serial)
            ->assertDontSeeText('رسید نمبر #')
            ->assertSeeText('Band collar')
            ->assertSeeText('Customer requested a soft collar')
            ->assertDontSee('images/setting/', false);
        $this->actingAs($owner)->get(route('admin.counter-orders.print', $counterOrder))
            ->assertOk()
            ->assertSee('class="order-tracking-qr"', false)
            ->assertSeeText($counterOrder->reference)
            ->assertSeeText('Summer')
            ->assertSeeText('Simple Suit')
            ->assertSeeText('Customer requested a soft collar')
            ->assertDontSeeText('Internal cloth note must not print')
            ->assertDontSee('class="tag"', false)
            ->assertDontSeeText('سلائی جاب شیٹ')
            ->assertSeeText('Rs. 1,800.00');
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $counterOrder))
            ->assertOk()
            ->assertSee('class="co-print-action"', false)
            ->assertSeeText('سلائی رسید')
            ->assertDontSeeText('جاب شیٹ');

        $this->actingAs($owner)->post(route('admin.counter-orders.cloth-items.store', $counterOrder), [
            'cloth_id' => $cloth->id,
            'color' => $stock->color,
            'length' => 1,
            'total_price' => 300,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(CounterOrder::STATUS_CONFIRMED, $counterOrder->fresh()->status);
        $this->assertSame(1, $counterOrder->items()->where('status', CounterOrderItem::STATUS_DRAFT)->count());

        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $counterOrder), [
            'payment' => 0,
            'payment_method' => 'cash',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(7, (float) $stock->fresh()->length);
        $this->assertSame('2100.00', $counterOrder->fresh()->subtotal);
        $this->assertSame('1800.00', $counterOrder->fresh()->paid_amount);
        $this->assertSame('300.00', $counterOrder->fresh()->balance_amount);
    }

    public function test_confirming_from_the_counter_screen_closes_the_order(): void
    {
        [$owner, $customer, $cloth, $stock] = $this->fixture();
        $counterOrder = CounterOrder::create([
            'reference' => 'ORD-TEST-AUTOCLOSE', 'user_id' => $owner->id, 'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id, 'status' => CounterOrder::STATUS_DRAFT,
        ]);
        $counterOrder->items()->create([
            'type' => CounterOrderItem::TYPE_CLOTH, 'cloth_id' => $cloth->id, 'quantity' => 1,
            'length' => 1, 'unit_price' => 300, 'line_total' => 300,
            'details' => ['color' => $stock->color],
        ]);

        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $counterOrder), [
            'payment' => 100, 'payment_method' => 'cash', 'close_after' => 1,
        ])->assertRedirect(route('admin.counter-orders.print', [$counterOrder, 'autoprint' => 1]));

        $counterOrder->refresh();
        $this->assertSame(CounterOrder::STATUS_CLOSED, $counterOrder->status);
        $this->assertNotNull($counterOrder->closed_at);
        $this->assertSame('200.00', $counterOrder->balance_amount);
    }

    public function test_confirmed_order_must_have_no_draft_items_before_it_can_close(): void
    {
        [$owner, $customer, $cloth, $stock] = $this->fixture();
        $counterOrder = CounterOrder::create([
            'reference' => 'ORD-TEST-CLOSE', 'user_id' => $owner->id, 'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id, 'status' => CounterOrder::STATUS_DRAFT,
        ]);
        $counterOrder->items()->create([
            'type' => CounterOrderItem::TYPE_CLOTH, 'cloth_id' => $cloth->id, 'quantity' => 1,
            'length' => 1, 'unit_price' => 300, 'line_total' => 300,
            'details' => ['color' => $stock->color],
        ]);

        $this->actingAs($owner)->post(route('admin.counter-orders.close', $counterOrder))->assertStatus(409);
        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $counterOrder), [
            'payment' => 300, 'payment_method' => 'cash',
        ])->assertRedirect();
        $this->actingAs($owner)->post(route('admin.counter-orders.close', $counterOrder))->assertRedirect();
        $this->assertSame(CounterOrder::STATUS_CLOSED, $counterOrder->fresh()->status);
    }

    public function test_draft_cloth_and_tailoring_items_can_be_edited_before_confirmation(): void
    {
        [$owner, $customer, $cloth, $stock, $template] = $this->fixture();
        $cloth->update([
            'sale_price_basis' => Cloth::SALE_PRICE_PER_SUIT,
            'suit_sale_price' => 1500,
            'default_sale_length' => 4.5,
        ]);
        $stock->update(['length' => 30]);
        $customer->update(['length' => 40]);
        $counterOrder = CounterOrder::create([
            'reference' => 'ORD-EDIT-DRAFTS', 'user_id' => $owner->id, 'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id, 'status' => CounterOrder::STATUS_DRAFT,
        ]);
        $clothItem = $counterOrder->items()->create([
            'type' => CounterOrderItem::TYPE_CLOTH, 'status' => CounterOrderItem::STATUS_DRAFT,
            'cloth_id' => $cloth->id, 'quantity' => 1, 'length' => 4.5,
            'unit_price' => 1500, 'line_total' => 1500,
            'details' => ['color' => $stock->color, 'sale_price_basis' => Cloth::SALE_PRICE_PER_SUIT],
        ]);
        $tailoringItem = $counterOrder->items()->create([
            'type' => CounterOrderItem::TYPE_TAILORING, 'status' => CounterOrderItem::STATUS_DRAFT,
            'measurement_profile_id' => $customer->id, 'measurement_template_id' => $template->id,
            'quantity' => 1, 'unit_price' => 1200, 'line_total' => 1200,
            'due_date' => now()->addWeek(),
        ]);
        $counterOrder->recalculate();

        $this->actingAs($owner)->patch(route('admin.counter-orders.items.update', [$counterOrder, $clothItem]), [
            'color' => $stock->color,
            'quantity' => 3,
            'length' => 4,
            'total_price' => 4500,
            'note' => 'Changed by admin',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $clothItem->refresh();
        $this->assertSame('3.00', $clothItem->quantity);
        $this->assertSame('4.00', $clothItem->length);
        $this->assertSame('1500.00', $clothItem->unit_price);
        $this->assertSame('4500.00', $clothItem->line_total);
        $this->assertSame('Changed by admin', $clothItem->note);

        $this->actingAs($owner)->patch(route('admin.counter-orders.items.update', [$counterOrder, $tailoringItem]), [
            'measurement_profile_id' => $customer->id,
            'measurement_template_id' => $template->id,
            'quantity' => 2,
            'unit_price' => 1400,
            'due_date' => now()->addDays(10)->toDateString(),
            'note' => 'Two suits',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $tailoringItem->refresh();
        $this->assertSame('2.00', $tailoringItem->quantity);
        $this->assertSame('2800.00', $tailoringItem->line_total);
        $this->assertNotEmpty(data_get($tailoringItem->details, 'measurement_snapshot'));
        $this->assertSame('7300.00', $counterOrder->fresh()->subtotal);

        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $counterOrder), [
            'payment' => 0,
            'payment_method' => 'cash',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(18, (float) $stock->fresh()->length);

        $this->actingAs($owner)->patch(route('admin.counter-orders.items.update', [$counterOrder, $clothItem]), [
            'color' => $stock->color, 'quantity' => 1, 'length' => 1, 'total_price' => 1,
        ])->assertStatus(409);
    }

    public function test_cloth_rows_can_be_added_and_updated_without_page_navigation(): void
    {
        [$owner, $customer, $cloth, $stock] = $this->fixture();
        $order = CounterOrder::create([
            'reference' => 'ORD-AJAX-ROWS',
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_DRAFT,
        ]);

        $created = $this->actingAs($owner)->postJson(
            route('admin.counter-orders.cloth-items.store', $order),
            [
                'cloth_id' => $cloth->id,
                'color' => $stock->color,
                'length' => 4.5,
                'total_price' => 1350,
            ]
        );
        $created->assertOk()
            ->assertJsonPath('summary.draft_count', 1)
            ->assertJsonPath('summary.subtotal', 1350)
            ->assertJsonStructure(['item_id', 'row_html', 'summary']);
        $this->assertStringContainsString('data-order-item=', $created->json('row_html'));

        $item = $order->items()->firstOrFail();
        $updated = $this->actingAs($owner)->patchJson(
            route('admin.counter-orders.items.update', [$order, $item]),
            [
                'color' => $stock->color,
                'length' => 4,
                'total_price' => 1280,
            ]
        );
        $updated->assertOk()
            ->assertJsonPath('item_id', $item->id)
            ->assertJsonPath('summary.draft_count', 1)
            ->assertJsonPath('summary.subtotal', 1280);
        $this->assertStringContainsString('value="1280.00"', $updated->json('row_html'));
    }

    public function test_a_lone_stitching_job_is_sent_to_the_workshop_straight_from_the_popup(): void
    {
        [$owner, $customer, , , $template] = $this->fixture();
        $template->update(['system_fields' => ['length']]);
        $customer->update(['measurement_template_id' => $template->id, 'length' => 40]);
        $order = CounterOrder::create([
            'reference' => 'ORD-STITCH-ONLY', 'user_id' => $owner->id,
            'customer_id' => $customer->id, 'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_DRAFT,
        ]);

        $response = $this->actingAs($owner)->post(route('admin.counter-orders.tailoring-items.store', $order), [
            'measurement_profile_id' => $customer->id,
            'measurement_template_id' => $template->id,
            'quantity' => 1, 'unit_price' => 1500,
            'due_date' => now()->addWeek()->toDateString(),
            'finish_now' => 1,
        ])->assertSessionHasNoErrors();

        $item = $order->items()->firstOrFail();
        $response->assertRedirect(route('admin.order-prints', ['id' => $item->source_record_id]));
        $this->assertSame(CounterOrderItem::STATUS_CONFIRMED, $item->status);
        $order->refresh();
        $this->assertSame(CounterOrder::STATUS_CLOSED, $order->status);
        $this->assertSame('0.00', $order->paid_amount);
        $this->assertSame('1500.00', $order->balance_amount);

        // The slip's line height and row gap can be set from the slip and are used on every slip after.
        $slip = route('admin.order-prints', ['id' => $item->source_record_id]);
        $this->actingAs($owner)->get($slip)->assertOk()
            ->assertSee('--slip-line: 1.7; --slip-gap: 6px;', false)->assertSee('id="slipSpacingPanel"', false);
        $this->actingAs($owner)->patchJson(route('admin.setting.print-spacing'), [
            'print_line_height' => 5, 'print_row_gap' => 4,
        ])->assertJsonValidationErrors('print_line_height');
        $this->actingAs($owner)->patchJson(route('admin.setting.print-spacing'), [
            'print_line_height' => 1.8, 'print_row_gap' => 9,
        ])->assertOk();
        $this->actingAs($owner)->get($slip)->assertOk()->assertSee('--slip-line: 1.8; --slip-gap: 9px;', false);
    }

    public function test_a_lone_stitching_job_takes_its_advance_in_the_popup(): void
    {
        [$owner, $customer, , , $template] = $this->fixture();
        $template->update(['system_fields' => ['length']]);
        $customer->update(['measurement_template_id' => $template->id, 'length' => 40]);
        $order = CounterOrder::create([
            'reference' => 'ORD-STITCH-ADVANCE', 'user_id' => $owner->id,
            'customer_id' => $customer->id, 'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_DRAFT,
        ]);

        // The popup offers the advance only when it sends the job straight to the workshop.
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))->assertOk()
            ->assertSee('id="co-finish-payment"', false)
            ->assertSeeText('ایڈوانس (ابھی وصول رقم)')
            ->assertSeeText('باقی رقم (حوالگی پر)');

        $job = [
            'measurement_profile_id' => $customer->id,
            'measurement_template_id' => $template->id,
            'quantity' => 1, 'unit_price' => 1500,
            'due_date' => now()->addWeek()->toDateString(),
            'finish_now' => 1,
        ];

        // Too much, or a wallet payment with no reference, saves nothing.
        $this->actingAs($owner)->post(route('admin.counter-orders.tailoring-items.store', $order), $job + ['payment' => 1600])
            ->assertSessionHasErrors(['payment' => 'ایڈوانس کل قابلِ وصول رقم سے زیادہ نہیں ہو سکتا: Rs. 1,500.00']);
        $this->actingAs($owner)->post(route('admin.counter-orders.tailoring-items.store', $order), $job + [
            'payment' => 500, 'payment_method' => 'easypaisa',
        ])->assertSessionHasErrors('payment_reference');
        $this->assertSame(0, $order->items()->count());

        $response = $this->actingAs($owner)->post(route('admin.counter-orders.tailoring-items.store', $order), $job + [
            'payment' => 500, 'payment_method' => 'easypaisa', 'payment_reference' => 'EP-7788',
        ])->assertSessionHasNoErrors();

        $item = $order->items()->firstOrFail();
        $response->assertRedirect(route('admin.order-prints', ['id' => $item->source_record_id]))
            ->assertSessionHas('success', 'سلائی آرڈر ورکشاپ میں بھیج دیا گیا ہے۔ Rs. 500.00 ایڈوانس وصول ہو گیا، باقی حوالگی پر۔');
        $order->refresh();
        $this->assertSame(CounterOrder::STATUS_CLOSED, $order->status);
        $this->assertSame('500.00', $order->paid_amount);
        $this->assertSame('1000.00', $order->balance_amount);
        // The tailoring order's own payment record carries the advance, so the slip and its account show it.
        $this->assertDatabaseHas('transactions', [
            'orderId' => $item->source_record_id, 'Order_type' => 'Tailor',
            'recivedPayment' => 500, 'remainingBalance' => 1000,
            'payment_method' => 'easypaisa', 'payment_reference' => 'EP-7788',
        ]);
    }

    public function test_stitching_templates_are_limited_to_measurements_saved_for_each_family_member(): void
    {
        [$owner, $customer, , , $shalwarTemplate] = $this->fixture();
        $shalwarTemplate->update(['name' => 'Shalwar Kameez', 'system_fields' => ['length']]);
        $waistcoatTemplate = MeasurementTemplate::create([
            'user_id' => $owner->id, 'name' => 'Waistcoat', 'system_fields' => ['teraa'],
            'custom_field_ids' => [], 'is_default' => false, 'is_active' => true,
        ]);
        $schoolTemplate = MeasurementTemplate::create([
            'user_id' => $owner->id, 'name' => 'School Dress', 'system_fields' => ['length'],
            'custom_field_ids' => [], 'is_default' => false, 'is_active' => true,
        ]);
        $customer->update(['measurement_template_id' => $shalwarTemplate->id, 'length' => 40]);
        $waistcoatHistory = CustomerMeasurementHistory::create([
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'measurement_template_id' => $waistcoatTemplate->id,
            'recorded_by_user_id' => $owner->id,
            'source' => 'customer_update',
        ]);
        $waistcoatHistory->values()->create([
            'source_key' => 'system.teraa', 'label' => 'تیرا', 'value' => '20',
            'unit' => 'inch', 'sort_order' => 0,
        ]);
        $child = Customers::create([
            'name' => 'Child', 'phone_number1' => $customer->phone_number1,
            'user_id' => $owner->id, 'parent_id' => $customer->id,
            'measurement_template_id' => $schoolTemplate->id, 'length' => 28,
        ]);
        $order = CounterOrder::create([
            'reference' => 'ORD-FAMILY-TEMPLATES', 'user_id' => $owner->id,
            'customer_id' => $customer->id, 'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_DRAFT,
        ]);

        // Every active template is offered for each family member so new measurements can be
        // taken from the order; saving still requires that member's measurements for the template.
        $allTemplateIds = MeasurementTemplate::where('user_id', $owner->id)->where('is_active', true)
            ->orderByDesc('is_default')->orderBy('name')->pluck('id')->implode(',');
        $page = $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order));
        $page->assertOk()
            ->assertSee('value="'.$customer->id.'" data-measurement-url=', false)
            ->assertSee('value="'.$child->id.'" data-measurement-url=', false)
            ->assertSee('data-template-ids="'.$allTemplateIds.'"', false)
            ->assertSee('صرف اس فرد کی محفوظ پیمائش دکھائی گئی ہے۔', false);

        $this->actingAs($owner)->post(route('admin.counter-orders.tailoring-items.store', $order), [
            'measurement_profile_id' => $child->id,
            'measurement_template_id' => $waistcoatTemplate->id,
            'quantity' => 1, 'unit_price' => 1000,
            'due_date' => now()->addWeek()->toDateString(),
        ])->assertRedirect()->assertSessionHasErrors('measurement_profile_id');
        $this->assertSame(0, $order->items()->count());

        $this->actingAs($owner)->post(route('admin.counter-orders.tailoring-items.store', $order), [
            'measurement_profile_id' => $customer->id,
            'measurement_template_id' => $waistcoatTemplate->id,
            'quantity' => 1, 'unit_price' => 1200,
            'due_date' => now()->addWeek()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $snapshot = collect($order->items()->where('type', CounterOrderItem::TYPE_TAILORING)->firstOrFail()->details['measurement_snapshot']);
        $this->assertSame('20', $snapshot->firstWhere('source_key', 'system.teraa')['value']);

        // No note on this stitching job, so the customer's standing note goes to the tailor instead.
        $customer->update(['note' => 'Always loose fitting']);

        // A stitching-only confirmation prints the tailoring order's own slip, not the counter receipt.
        $response = $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $order), [
            'payment' => 0, 'payment_method' => 'cash', 'close_after' => 1,
        ])->assertSessionHasNoErrors();
        $tailoringItem = $order->items()->where('type', CounterOrderItem::TYPE_TAILORING)->firstOrFail();
        $response->assertRedirect(route('admin.order-prints', ['id' => $tailoringItem->source_record_id]));
        $this->actingAs($owner)->get(route('admin.order-prints', ['id' => $tailoringItem->source_record_id]))
            ->assertOk()->assertViewIs('order.prints')->assertSeeText('Always loose fitting');
        $this->assertSame('Always loose fitting', Order::findOrFail($tailoringItem->source_record_id)->remarks);
    }

    public function test_laptop_order_desk_enforces_shop_and_tailoring_boundaries_and_retires_legacy_flows(): void
    {
        [$owner, $customer, $cloth] = $this->fixture();
        $business = $owner->business;
        $shopRole = BusinessRole::create([
            'business_id' => $business->id,
            'name' => 'Shop counter only',
            'permissions' => [BusinessRole::CLOTHING_ACCESS, BusinessRole::CLOTHING_SALES],
        ]);
        $tailoringRole = BusinessRole::create([
            'business_id' => $business->id,
            'name' => 'Tailoring counter only',
            'permissions' => [BusinessRole::TAILORING_ACCESS, BusinessRole::TAILORING_ORDERS],
        ]);
        $shopEmployee = User::factory()->create([
            'business_id' => $business->id,
            'business_role_id' => $shopRole->id,
            'is_business_owner' => false,
            'employee_active' => true,
            'must_change_password' => false,
        ]);
        $tailoringEmployee = User::factory()->create([
            'business_id' => $business->id,
            'business_role_id' => $tailoringRole->id,
            'is_business_owner' => false,
            'employee_active' => true,
            'must_change_password' => false,
        ]);
        $counterOrder = CounterOrder::create([
            'reference' => 'ORD-PERMISSIONS',
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_DRAFT,
        ]);
        $clothItem = $counterOrder->items()->create([
            'type' => CounterOrderItem::TYPE_CLOTH,
            'status' => CounterOrderItem::STATUS_DRAFT,
            'cloth_id' => $cloth->id,
            'quantity' => 1,
            'length' => 1,
            'unit_price' => 300,
            'line_total' => 300,
        ]);
        $tailoringItem = $counterOrder->items()->create([
            'type' => CounterOrderItem::TYPE_TAILORING,
            'status' => CounterOrderItem::STATUS_DRAFT,
            'measurement_profile_id' => $customer->id,
            'quantity' => 1,
            'unit_price' => 1000,
            'line_total' => 1000,
            'due_date' => now()->addWeek(),
        ]);

        $this->actingAs($shopEmployee)->get(route('admin.counter-orders.edit', $counterOrder))
            ->assertOk()
            ->assertSee('id="co-add-cloth-button"', false)
            ->assertSee('id="co-new-cloth-row"', false)
            ->assertDontSee('data-target="#tailoringItemModal"', false)
            ->assertDontSee(route('admin.counter-orders.confirm', $counterOrder), false);
        $this->actingAs($shopEmployee)->post(route('admin.counter-orders.tailoring-items.store', $counterOrder), [])
            ->assertForbidden();
        $this->actingAs($shopEmployee)->delete(route('admin.counter-orders.items.destroy', [$counterOrder, $tailoringItem]))
            ->assertForbidden();
        $this->actingAs($shopEmployee)->post(route('admin.counter-orders.confirm', $counterOrder), [
            'payment' => 0,
            'payment_method' => 'cash',
        ])->assertForbidden();

        $this->actingAs($tailoringEmployee)->get(route('admin.counter-orders.edit', $counterOrder))
            ->assertOk()
            ->assertDontSee('id="co-add-cloth-button"', false)
            ->assertDontSee('id="co-new-cloth-row"', false)
            ->assertSee('data-target="#tailoringItemModal"', false)
            ->assertDontSee(route('admin.counter-orders.confirm', $counterOrder), false);
        $this->actingAs($tailoringEmployee)->post(route('admin.counter-orders.cloth-items.store', $counterOrder), [])
            ->assertForbidden();
        $this->actingAs($tailoringEmployee)->delete(route('admin.counter-orders.items.destroy', [$counterOrder, $clothItem]))
            ->assertForbidden();

        $this->actingAs($shopEmployee)->get(route('admin.sellCloth'))
            ->assertRedirect(route('admin.counter-orders.create'));
        $this->actingAs($tailoringEmployee)->get(route('admin.order.create', $customer))
            ->assertRedirect(route('admin.counter-orders.create', [
                'customer' => $customer->id,
                'profile' => $customer->id,
            ]));
        $this->actingAs($tailoringEmployee)->get(route('admin.sale.create'))
            ->assertRedirect(route('admin.counter-orders.create'));
    }

    public function test_clothing_only_owner_cannot_see_or_submit_stitching_items(): void
    {
        [$owner, $customer, $cloth] = $this->fixture();
        $owner->business->update(['tailoring_enabled' => false, 'clothing_enabled' => true]);
        $order = CounterOrder::create([
            'reference' => 'ORD-CLOTH-ONLY',
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_DRAFT,
        ]);

        $this->actingAs($owner)->get(route('admin.counter-orders.create'))
            ->assertOk()
            ->assertSeeText('فروخت ہونے والا آئٹم شامل کریں')
            ->assertDontSeeText('کپڑا اور سلائی');

        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()
            ->assertSee('id="co-add-cloth-button"', false)
            ->assertSee('id="co-new-cloth-row"', false)
            ->assertDontSee('data-target="#tailoringItemModal"', false)
            ->assertSeeText('آئٹمز کی فروخت کا آرڈر')
            ->assertDontSeeText('سلائی شامل کریں');

        $this->actingAs($owner)->post(route('admin.counter-orders.tailoring-items.store', $order), [])
            ->assertForbidden();
    }

    public function test_tailoring_only_owner_cannot_see_or_submit_cloth_items(): void
    {
        [$owner, $customer] = $this->fixture();
        $owner->business->update(['tailoring_enabled' => true, 'clothing_enabled' => false]);
        $order = CounterOrder::create([
            'reference' => 'ORD-TAILORING-ONLY',
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_DRAFT,
        ]);

        $this->actingAs($owner)->get(route('admin.counter-orders.create'))
            ->assertOk()
            ->assertSeeText('گاہک کا سلائی آرڈر شامل کریں')
            ->assertDontSeeText('فروخت ہونے والا آئٹم');

        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()
            ->assertDontSee('id="co-add-cloth-button"', false)
            ->assertDontSee('id="co-new-cloth-row"', false)
            ->assertSee('data-target="#tailoringItemModal"', false)
            ->assertSeeText('سلائی کا آرڈر')
            ->assertDontSeeText('آئٹم شامل کریں');

        $this->actingAs($owner)->post(route('admin.counter-orders.cloth-items.store', $order), [])
            ->assertForbidden();
    }

    public function test_new_orders_receive_shop_scoped_serials_and_legacy_orders_keep_their_reference(): void
    {
        [$owner, $customer] = $this->fixture();

        $this->actingAs($owner)->post(route('admin.counter-orders.store'), [
            'customer_id' => $customer->id,
        ])->assertRedirect();
        $first = CounterOrder::latest('id')->firstOrFail();

        $this->actingAs($owner)->post(route('admin.counter-orders.store'), [
            'customer_id' => $customer->id,
        ])->assertRedirect();
        $second = CounterOrder::latest('id')->firstOrFail();

        $this->assertSame('ORD-000001', $first->serial_number);
        $this->assertSame('ORD-000002', $second->serial_number);
        $this->assertSame($first->id, CounterOrder::whereIdentifier('ORD-000001')->value('id'));
        $this->assertSame($first->id, CounterOrder::whereIdentifier($first->reference)->value('id'));

        [$otherOwner, $otherCustomer] = $this->fixture();
        $this->actingAs($otherOwner)->post(route('admin.counter-orders.store'), [
            'customer_id' => $otherCustomer->id,
        ])->assertRedirect();
        $this->assertSame('ORD-000001', CounterOrder::where('user_id', $otherOwner->id)->latest('id')->value('serial_number'));

        $legacy = CounterOrder::create([
            'reference' => 'ORD-261001-OLD01',
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_DRAFT,
        ]);
        $this->assertNull($legacy->serial_number);
        $this->assertSame('ORD-261001-OLD01', $legacy->displayNumber());
        $this->assertSame($legacy->id, CounterOrder::whereIdentifier('ORD-261001-OLD01')->value('id'));
    }

    public function test_a_shop_can_switch_to_simple_order_numbers_for_new_orders(): void
    {
        [$owner, $customer, $cloth, $stock] = $this->fixture();
        $numbers = app(\App\Services\CounterOrderNumberService::class);
        $itemFor = fn (CounterOrder $order) => $numbers->createItem($order, [
            'type' => CounterOrderItem::TYPE_CLOTH, 'cloth_id' => $cloth->id, 'quantity' => 1,
            'length' => 1, 'unit_price' => 300, 'line_total' => 300, 'details' => ['color' => $stock->color],
        ]);

        $this->actingAs($owner)->post(route('admin.counter-orders.store'), ['customer_id' => $customer->id])->assertRedirect();
        $standard = CounterOrder::latest('id')->firstOrFail();
        $this->assertSame('ORD-000001', $standard->serial_number);

        // The settings page offers the choice; simple numbers carry on from the last order.
        $this->actingAs($owner)->get(route('admin.setting.index'))->assertOk()
            ->assertSee('id="order-serial"', false)->assertSee(route('admin.order-serial.update'), false);
        $this->actingAs($owner)->put(route('admin.order-serial.update'), ['order_serial_style' => 'fancy'])
            ->assertSessionHasErrors('order_serial_style');
        $this->actingAs($owner)->put(route('admin.order-serial.update'), ['order_serial_style' => 'simple'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.setting.index').'#order-serial');

        $this->actingAs($owner)->post(route('admin.counter-orders.store'), ['customer_id' => $customer->id])->assertRedirect();
        $simple = CounterOrder::latest('id')->firstOrFail();
        $this->assertSame('2', $simple->serial_number);
        $this->assertSame('2-1', $itemFor($simple)->item_serial);
        $this->assertSame('2-2', $itemFor($simple)->item_serial);
        $this->assertSame($simple->id, CounterOrder::whereIdentifier('2')->value('id'));

        // The order's first stitching job is the plain order number; another one gets the next 2-N.
        $stitchFor = fn (CounterOrder $order) => $numbers->createItem($order, [
            'type' => CounterOrderItem::TYPE_TAILORING, 'quantity' => 1, 'unit_price' => 1500, 'line_total' => 1500,
        ]);
        $this->assertSame('2', $stitchFor($simple)->item_serial);
        $this->assertSame('2-4', $stitchFor($simple)->item_serial);

        // An order made before the switch keeps its own style for new suits and stitching.
        $this->assertSame('ORD-000001-01', $itemFor($standard)->item_serial);
        $this->assertSame('ORD-000001-02', $stitchFor($standard)->item_serial);
    }

    public function test_item_serials_are_stable_not_reused_and_prints_remain_backward_compatible(): void
    {
        [$owner, $customer, $cloth] = $this->fixture();
        $order = CounterOrder::create([
            'reference' => 'ORD-261007-TECH1',
            'serial_number' => 'ORD-000050',
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_DRAFT,
        ]);
        $numbers = app(CounterOrderNumberService::class);
        $first = $numbers->createItem($order, [
            'type' => CounterOrderItem::TYPE_CLOTH,
            'status' => CounterOrderItem::STATUS_DRAFT,
            'cloth_id' => $cloth->id,
            'quantity' => 1,
            'length' => 1,
            'unit_price' => 300,
            'line_total' => 300,
        ]);
        $second = $numbers->createItem($order, [
            'type' => CounterOrderItem::TYPE_CLOTH,
            'status' => CounterOrderItem::STATUS_CONFIRMED,
            'cloth_id' => $cloth->id,
            'quantity' => 1,
            'length' => 1,
            'unit_price' => 300,
            'line_total' => 300,
        ]);
        $first->delete();
        $third = $numbers->createItem($order, [
            'type' => CounterOrderItem::TYPE_CLOTH,
            'status' => CounterOrderItem::STATUS_DRAFT,
            'cloth_id' => $cloth->id,
            'quantity' => 1,
            'length' => 1,
            'unit_price' => 300,
            'line_total' => 300,
        ]);

        $this->assertSame('ORD-000050-01', $first->item_serial);
        $this->assertSame('ORD-000050-02', $second->item_serial);
        $this->assertSame('ORD-000050-03', $third->item_serial);
        $order->recalculate();
        // A clothing-only order has no stitching to track, so its receipts carry no tracking QR.
        $this->actingAs($owner)->get(route('admin.counter-orders.print', $order))
            ->assertOk()
            ->assertSeeText('ORD-000050')
            ->assertSeeText('ORD-000050-02')
            ->assertSeeText('ORD-261007-TECH1')
            ->assertDontSee('class="order-tracking-qr"', false);
        $this->actingAs($owner)->get(route('admin.counter-orders.items.print', [$order, $second]))
            ->assertOk()
            ->assertSeeText('ORD-000050-02')
            ->assertSeeText('آئٹم کی رقم')
            ->assertDontSeeText('ORD-000050-03')
            ->assertDontSee('class="order-tracking-qr"', false);

        $legacy = CounterOrder::create([
            'reference' => 'ORD-261001-LEGACY',
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_CONFIRMED,
        ]);
        $legacy->items()->create([
            'type' => CounterOrderItem::TYPE_CLOTH,
            'status' => CounterOrderItem::STATUS_CONFIRMED,
            'cloth_id' => $cloth->id,
            'quantity' => 1,
            'length' => 1,
            'unit_price' => 300,
            'line_total' => 300,
        ]);
        $legacy->recalculate();
        $this->actingAs($owner)->get(route('admin.counter-orders.print', $legacy))
            ->assertOk()
            ->assertSeeText('ORD-261001-LEGACY')
            ->assertDontSeeText('ORD-000051');
    }

    public function test_counter_customer_picker_is_bounded_searchable_and_can_create_a_customer_inline(): void
    {
        [$owner, $customer] = $this->fixture();
        foreach (range(1, 25) as $number) {
            Customers::create([
                'name' => 'Picker Customer '.$number,
                'phone_number1' => '0311'.str_pad((string) $number, 7, '0', STR_PAD_LEFT),
                'user_id' => $owner->id,
            ]);
        }

        $this->actingAs($owner)->get(route('admin.counter-orders.create'))
            ->assertOk()
            ->assertSee('id="customer_search"', false)
            ->assertSeeText('نیا گاہک')
            ->assertDontSeeText('Picker Customer 5');

        $this->actingAs($owner)->getJson(route('admin.counter-orders.customers.search', ['q' => 'Picker Customer 1']))
            ->assertOk()
            ->assertJsonPath('customers.0.name', 'Picker Customer 19')
            ->assertJsonCount(11, 'customers');

        $this->actingAs($owner)->postJson(route('admin.counter-orders.customers.store'), [
            'name' => 'Inline Counter Customer',
            'phone' => '03001234567',
        ])->assertCreated()->assertJsonPath('customer.name', 'Inline Counter Customer');
        $this->assertDatabaseHas('customers', [
            'user_id' => $owner->id,
            'name' => 'Inline Counter Customer',
            'phone_number1' => '03001234567',
            'acquisition_source' => 'counter_order',
        ]);
    }

    public function test_cloth_only_complete_receipt_uses_cloth_specific_heading(): void
    {
        [$owner, $customer, $cloth] = $this->fixture();
        $order = CounterOrder::create([
            'reference' => 'ORD-CLOTH-PRINT',
            'serial_number' => 'ORD-000077',
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id,
            'status' => CounterOrder::STATUS_CONFIRMED,
        ]);
        $order->items()->create([
            'type' => CounterOrderItem::TYPE_CLOTH,
            'status' => CounterOrderItem::STATUS_CONFIRMED,
            'cloth_id' => $cloth->id,
            'quantity' => 1,
            'length' => 2,
            'unit_price' => 300,
            'line_total' => 600,
        ]);
        $order->recalculate();

        $this->actingAs($owner)->get(route('admin.counter-orders.print', $order))
            ->assertOk()
            ->assertSeeText('کپڑے کی رسید')
            ->assertDontSeeText('مشترکہ آرڈر رسید');
    }

    public function test_cloth_picker_hides_stock_amounts_and_rejects_more_than_is_available(): void
    {
        [$owner, $customer, $cloth, $stock] = $this->fixture();
        $order = CounterOrder::create([
            'reference' => 'ORD-STOCK-CHECK', 'user_id' => $owner->id, 'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id, 'status' => CounterOrder::STATUS_DRAFT,
        ]);

        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()
            ->assertSee('data-stock="10"', false)
            // The picker lists in-stock cloth without showing how much is left.
            ->assertDontSeeText('10.00 میٹر');

        $this->actingAs($owner)->postJson(route('admin.counter-orders.cloth-items.store', $order), [
            'cloth_id' => $cloth->id, 'color' => $stock->color, 'length' => 11, 'total_price' => 3300,
        ])->assertStatus(422)->assertJsonValidationErrors('length');
        $this->assertSame(0, $order->items()->count());

        // A cloth with no stock is not offered at all.
        $stock->update(['length' => 0]);
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()
            ->assertDontSee('data-stock=', false);
        $this->actingAs($owner)->postJson(route('admin.counter-orders.cloth-items.store', $order), [
            'cloth_id' => $cloth->id, 'color' => $stock->color, 'length' => 1, 'total_price' => 300,
        ])->assertStatus(422)->assertJsonValidationErrors('length');
    }

    public function test_confirming_new_items_can_also_clear_the_previous_balance(): void
    {
        [$owner, $customer, $cloth, $stock] = $this->fixture();
        $order = CounterOrder::create([
            'reference' => 'ORD-PREV-DUE', 'user_id' => $owner->id, 'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id, 'status' => CounterOrder::STATUS_DRAFT,
        ]);
        $addCloth = fn (float $length, float $total) => $this->actingAs($owner)
            ->post(route('admin.counter-orders.cloth-items.store', $order), [
                'cloth_id' => $cloth->id, 'color' => $stock->color, 'length' => $length, 'total_price' => $total,
            ])->assertSessionHasNoErrors();

        // First visit: Rs 1000 of cloth, only Rs 400 paid, so Rs 600 is left unpaid.
        $addCloth(2, 1000);
        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $order), [
            'payment' => 400, 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        // Second visit: Rs 500 of new cloth; the page shows the Rs 600 previous balance.
        $addCloth(1, 500);
        $this->assertEquals(600, app(\App\Services\CounterOrderService::class)->previousDue($order->fresh()));
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()
            ->assertSeeText('پچھلا بقایا')
            ->assertSee('max="1100"', false);

        $this->actingAs($owner)->from(route('admin.counter-orders.edit', $order))
            ->post(route('admin.counter-orders.confirm', $order), ['payment' => 1101, 'payment_method' => 'cash'])
            ->assertSessionHasErrors('payment');

        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $order), [
            'payment' => 1100, 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertEquals(1500, (float) $order->paid_amount);
        $this->assertEquals(0, (float) $order->balance_amount);
        $this->assertEquals(0, (float) \App\Models\Transaction::where('userId', $owner->id)
            ->where('customerId', $customer->id)->sum('remainingBalance'));
        $this->assertDatabaseHas('transactions', [
            'customerId' => $customer->id, 'Order_type' => 'Payment', 'recivedPayment' => 600,
        ]);
    }

    public function test_anonymous_walk_in_can_start_and_buy_cloth_without_customer_registration(): void
    {
        [$owner, $customer, $cloth, $stock] = $this->fixture();
        $this->actingAs($owner)->post(route('admin.counter-orders.store'), [
            'note' => 'Anonymous cloth buyer',
        ])->assertSessionHasNoErrors();
        $order = CounterOrder::latest('id')->firstOrFail();
        $this->assertTrue($order->customer->is_walk_in);
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()->assertSeeText('واک اِن (بغیر شناخت)');
        $this->actingAs($owner)->get(route('admin.Customers.index'))
            ->assertOk()->assertDontSeeText($order->customer->name);

        $this->actingAs($owner)->post(route('admin.counter-orders.cloth-items.store', $order), [
            'cloth_id' => $cloth->id, 'color' => $stock->color, 'length' => 2, 'total_price' => 600,
        ])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $order), [
            'payment' => 300, 'payment_method' => 'cash',
        ])->assertSessionHasErrors('payment');
        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $order), [
            'payment' => 600, 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();
        $this->assertSame($order->customer_id, $order->fresh()->customer_id);
        $this->assertDatabaseHas('counter_sale_receipts', [
            'customer_id' => $order->customer_id, 'status' => 'completed',
        ]);

        // The receipt names the buyer plainly, without the walk-in record's running number.
        $this->actingAs($owner)->get(route('admin.counter-orders.print', $order))
            ->assertOk()->assertSee('<strong>Walk-in</strong>', false)->assertDontSeeText($order->customer->name);
    }

    public function test_walk_in_can_buy_cloth_at_a_discount_with_nothing_left_owing(): void
    {
        [$owner, , $cloth, $stock] = $this->fixture();
        $this->actingAs($owner)->post(route('admin.counter-orders.store'), [])->assertSessionHasNoErrors();
        $order = CounterOrder::latest('id')->firstOrFail();
        foreach ([[2, 600], [1, 300]] as [$length, $total]) {
            $this->actingAs($owner)->post(route('admin.counter-orders.cloth-items.store', $order), [
                'cloth_id' => $cloth->id, 'color' => $stock->color, 'length' => $length, 'total_price' => $total,
            ])->assertSessionHasNoErrors();
        }
        $confirm = fn (array $data) => $this->actingAs($owner)
            ->post(route('admin.counter-orders.confirm', $order), $data + ['payment_method' => 'cash']);

        $confirm(['payment' => 0, 'discounted' => 1, 'final_price' => 901])->assertSessionHasErrors('final_price');
        $confirm(['payment' => 800, 'discounted' => 1])->assertSessionHasErrors('final_price');
        // A price left in the box without the tick is ignored.
        $confirm(['payment' => 800, 'final_price' => 800])->assertSessionHasErrors('payment');
        $confirm(['payment' => 700, 'discounted' => 1, 'final_price' => 800])->assertSessionHasErrors('payment');
        $confirm(['payment' => 900, 'discounted' => 1, 'final_price' => 800])->assertSessionHasErrors('payment');
        $this->assertEquals(900, (float) $order->items()->sum('line_total'));

        $confirm(['payment' => 800, 'discounted' => 1, 'final_price' => 800])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertEquals([800, 800, 0], [(float) $order->subtotal, (float) $order->paid_amount, (float) $order->balance_amount]);
        $this->assertEqualsWithDelta(100, $order->items->sum(fn ($item) => $item->discountAmount()), 0.001);
        $this->assertDatabaseHas('transactions', [
            'customerId' => $order->customer_id, 'Order_type' => 'Sale', 'recivedPayment' => 800, 'remainingBalance' => 0,
        ]);
        $this->actingAs($owner)->get(route('admin.counter-orders.print', $order))
            ->assertOk()->assertSeeText('Rs. 800.00')->assertSeeText('Rs. 533.33')->assertSeeText('Rs. 266.67')
            // The customer's slip never shows the original prices or that a discount was given.
            ->assertDontSeeText('رعایت')->assertDontSeeText('Rs. 900.00')
            ->assertDontSeeText('Rs. 600.00')->assertDontSeeText('Rs. 300.00');
    }

    public function test_discount_on_cloth_and_stitching_leaves_only_the_rest_on_the_customers_account(): void
    {
        [$owner, $customer, $cloth, $stock, $template] = $this->fixture();
        $order = CounterOrder::create([
            'reference' => 'ORD-DISCOUNT', 'user_id' => $owner->id, 'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id, 'status' => CounterOrder::STATUS_DRAFT,
        ]);
        // Two suits sold per suit, and a stitching job.
        $order->items()->create([
            'type' => 'cloth', 'status' => 'draft', 'cloth_id' => $cloth->id, 'quantity' => 2, 'length' => 2,
            'unit_price' => 500, 'line_total' => 1000, 'details' => ['color' => $stock->color, 'sale_price_basis' => 'per_suit'],
        ]);
        $order->items()->create([
            'type' => 'tailoring', 'status' => 'draft', 'measurement_profile_id' => $customer->id,
            'measurement_template_id' => $template->id, 'quantity' => 1, 'unit_price' => 1000, 'line_total' => 1000,
            'due_date' => now()->addDay()->toDateString(),
            'details' => ['measurement_snapshot' => [['source_key' => 'length', 'label' => 'Length', 'value' => '40', 'sort_order' => 0]]],
        ]);

        $this->actingAs($owner)->post(route('admin.counter-orders.confirm', $order), [
            'payment' => 1000, 'discounted' => 1, 'final_price' => 1800, 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(800, (float) $order->fresh()->balance_amount);
        $this->assertEquals(800, (float) \App\Models\Transaction::where('customerId', $customer->id)->sum('remainingBalance'));
        // Returns refund the discounted price, and the workshop order carries the discounted total.
        $this->assertEquals(450, (float) \App\Models\SaleStock::latest('id')->first()->suit_unit_price);
        $this->assertEquals(900, (float) Order::latest('id')->first()->totalPayment);
    }

    public function test_anonymous_walk_in_must_be_identified_before_stitching(): void
    {
        [$owner, $customer, $cloth, $stock, $template] = $this->fixture();
        $this->actingAs($owner)->post(route('admin.counter-orders.store'), [])->assertSessionHasNoErrors();
        $order = CounterOrder::latest('id')->firstOrFail();
        $this->actingAs($owner)->post(route('admin.counter-orders.tailoring-items.store', $order), [
            'measurement_profile_id' => $customer->id, 'measurement_template_id' => $template->id,
            'quantity' => 1, 'unit_price' => 1000, 'due_date' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('customer_id');
        $this->actingAs($owner)->post(route('admin.counter-orders.customer.identify', $order), [
            'existing_customer_id' => $customer->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($customer->id, $order->fresh()->customer_id);
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()->assertSeeText($customer->name);
    }

    public function test_new_order_shortcut_opens_a_walk_in_draft_and_reuses_an_untouched_one(): void
    {
        [$owner, $customer, $cloth, $stock] = $this->fixture();

        $response = $this->actingAs($owner)->get(route('admin.counter-orders.start'));
        $order = CounterOrder::latest('id')->firstOrFail();
        $response->assertRedirect(route('admin.counter-orders.edit', $order));
        $this->assertTrue($order->customer->is_walk_in);
        $this->assertSame(CounterOrder::STATUS_DRAFT, $order->status);

        // Walk-in is preselected in a searchable customer dropdown; the popup is only for new customers.
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()
            ->assertSee('id="co-customer-picker"', false)
            ->assertSee('id="co-customer-search"', false)
            ->assertSee('<span>واک اِن (بغیر شناخت)</span>', false)
            ->assertSee('data-target="#newCustomerModal"', false)
            ->assertSee('data-auto-open="0"', false)
            ->assertSee('id="co-add-cloth-button"', false)
            // Stitching stays hidden for a walk-in; the page reveals it once a customer is picked.
            ->assertSee('data-target="#tailoringItemModal" hidden', false);

        // Clicking "New order" again without touching the draft does not pile up empties.
        $this->actingAs($owner)->get(route('admin.counter-orders.start'))
            ->assertRedirect(route('admin.counter-orders.edit', $order));
        $this->assertSame(1, CounterOrder::count());

        // Once the draft has an item, the next "New order" starts a fresh one.
        $this->actingAs($owner)->post(route('admin.counter-orders.cloth-items.store', $order), [
            'cloth_id' => $cloth->id, 'color' => $stock->color, 'length' => 1, 'total_price' => 300,
        ])->assertSessionHasNoErrors();
        $this->actingAs($owner)->get(route('admin.counter-orders.start'));
        $this->assertSame(2, CounterOrder::count());

        // Picking a customer attaches them; the picker stays so a wrong pick can be changed.
        $this->actingAs($owner)->post(route('admin.counter-orders.customer.identify', $order), [
            'existing_customer_id' => $customer->id,
        ])->assertSessionHasNoErrors();
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()
            ->assertSee('<span>'.e($customer->name).'</span>', false)
            ->assertSee('id="co-customer-picker"', false)
            ->assertSee('id="co-add-cloth-button"', false)
            ->assertSee('data-target="#tailoringItemModal"', false)
            ->assertDontSee('data-target="#tailoringItemModal" hidden', false);
    }

    public function test_new_customer_popup_registers_and_attaches_the_customer(): void
    {
        [$owner] = $this->fixture();
        $this->actingAs($owner)->get(route('admin.counter-orders.start'));
        $order = CounterOrder::latest('id')->firstOrFail();

        $this->actingAs($owner)->post(route('admin.counter-orders.customer.identify', $order), [
            'name' => 'Popup Customer', 'phone' => '03005556677',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Popup Customer', $order->fresh()->customer->name);
        $this->assertFalse((bool) $order->fresh()->customer->is_walk_in);
    }

    public function test_customer_can_be_changed_or_cleared_back_to_walk_in_until_stitching_or_confirmation(): void
    {
        [$owner, $customer, $cloth, $stock, $template] = $this->fixture();
        $other = Customers::create(['name' => 'Second Buyer', 'phone_number1' => '03007770001', 'user_id' => $owner->id]);
        $this->actingAs($owner)->get(route('admin.counter-orders.start'));
        $order = CounterOrder::latest('id')->firstOrFail();
        $walkInId = $order->customer_id;

        // A wrong pick can be corrected and the dropdown stays available.
        $this->actingAs($owner)->post(route('admin.counter-orders.customer.identify', $order), ['existing_customer_id' => $customer->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('admin.counter-orders.customer.identify', $order), ['existing_customer_id' => $other->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($other->id, $order->fresh()->customer_id);
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()
            ->assertSee('id="co-customer-picker"', false)
            ->assertSee('<span>Second Buyer</span>', false);

        // Back to walk-in reuses the unused walk-in record instead of creating another.
        $this->actingAs($owner)->post(route('admin.counter-orders.customer.identify', $order), ['existing_customer_id' => 'walk_in'])
            ->assertSessionHasNoErrors();
        $this->assertSame($walkInId, $order->fresh()->customer_id);
        $this->assertSame(1, Customers::where('user_id', $owner->id)->where('is_walk_in', true)->count());

        // A drafted stitching item locks the customer.
        $this->actingAs($owner)->post(route('admin.counter-orders.customer.identify', $order), ['existing_customer_id' => $customer->id]);
        $order->items()->create([
            'item_sequence' => 1, 'type' => CounterOrderItem::TYPE_TAILORING, 'status' => CounterOrderItem::STATUS_DRAFT,
            'measurement_profile_id' => $customer->id, 'measurement_template_id' => $template->id,
            'quantity' => 1, 'unit_price' => 1000, 'line_total' => 1000,
        ]);
        $this->actingAs($owner)->post(route('admin.counter-orders.customer.identify', $order), ['existing_customer_id' => $other->id])
            ->assertStatus(409);
        $this->actingAs($owner)->get(route('admin.counter-orders.edit', $order))
            ->assertOk()->assertDontSee('id="co-customer-picker"', false);
    }

    public function test_customer_can_be_switched_in_place_over_ajax(): void
    {
        [$owner, $customer] = $this->fixture();
        $this->actingAs($owner)->get(route('admin.counter-orders.start'));
        $order = CounterOrder::latest('id')->firstOrFail();

        $this->actingAs($owner)->postJson(route('admin.counter-orders.customer.identify', $order), [
            'existing_customer_id' => $customer->id,
        ])->assertOk()
            ->assertJsonPath('customer.id', $customer->id)
            ->assertJsonPath('customer.is_walk_in', false)
            ->assertJsonPath('customer.label', $customer->name)
            ->assertJson(fn ($json) => $json
                ->where('profile_options', fn ($html) => str_contains($html, 'value="'.$customer->id.'"'))
                ->where('customer_actions', fn ($html) => $html !== '')
                ->etc());

        $this->actingAs($owner)->postJson(route('admin.counter-orders.customer.identify', $order), [
            'existing_customer_id' => 'walk_in',
        ])->assertOk()
            ->assertJsonPath('customer.is_walk_in', true)
            ->assertJsonPath('customer.label', 'واک اِن (بغیر شناخت)')
            ->assertJsonPath('customer_actions', '');

        $this->actingAs($owner)->postJson(route('admin.counter-orders.customer.identify', $order), [
            'name' => 'Ajax Buyer', 'phone' => 'not-a-phone',
        ])->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->assertTrue($order->fresh()->customer->is_walk_in);
    }

    private function fixture(): array
    {
        $role = Role::firstOrCreate(['name' => 'shop_owner', 'guard_name' => 'web']);
        $owner = User::factory()->create([
            'is_business_owner' => true, 'tailoring_access' => true, 'clothing_access' => true,
            'must_change_password' => false,
        ]);
        $owner->assignRole($role);
        $business = Business::create([
            'name' => 'Combined Shop', 'owner_user_id' => $owner->id,
            'tailoring_enabled' => true, 'clothing_enabled' => true, 'status' => Business::STATUS_ACTIVE,
        ]);
        $owner->update(['business_id' => $business->id]);
        $customer = Customers::create([
            'name' => 'Combined Customer', 'phone_number1' => '03007770000', 'user_id' => $owner->id,
        ]);
        $template = MeasurementTemplate::create([
            'user_id' => $owner->id, 'name' => 'Simple Suit', 'system_fields' => ['length'],
            'custom_field_ids' => [], 'is_default' => true, 'is_active' => true,
        ]);
        $type = ClothType::create(['name' => 'Lawn', 'user_id' => $owner->id]);
        $brand = ClothBrand::create(['name' => 'Summer', 'user_id' => $owner->id]);
        $cloth = Cloth::create([
            'cloth_type_id' => $type->id, 'cloth_brand_id' => $brand->id,
            'price' => 100, 'sale_price' => 300, 'color_tracking_mode' => Cloth::COLOR_TRACKING_PER_COLOR,
            'user_id' => $owner->id,
        ]);
        $stock = ClothColor::create([
            'cloth_id' => $cloth->id, 'color' => 'Blue', 'length' => 10,
            'average_unit_cost' => 100, 'user_id' => $owner->id,
        ]);

        return [$owner->fresh(), $customer, $cloth->load(['brand', 'type']), $stock, $template];
    }
}
