<?php

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\ReservationStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Reservations\Pages\ListReservations;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Reservation;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/*
|--------------------------------------------------------------------------
| اختبارات طباعة الفاتورة (الطلب + الحجز)
|--------------------------------------------------------------------------
| تتحقّق من أن صفحة الفاتورة القابلة للطباعة تُرسم بالبيانات الصحيحة، وأن
| زرّ الطباعة مُسجَّل في جدولي الطلبات والحجوزات، وأن الصفحات محمية بالدخول.
*/

beforeEach(function () {
    Role::findOrCreate('super_admin');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
});

test('an authenticated admin can open a printable order invoice', function () {
    $this->actingAs($this->admin);

    $order = Order::factory()->create([
        'customer_name' => 'Jan Jansen',
        'type' => OrderType::PICKUP,
        'status' => OrderStatus::COMPLETED,
        'payment_status' => 'paid',
        'payment_method' => 'cash',
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'quantity' => 2,
        'unit_price' => 12.50,
        'total_price' => 25.00,
    ]);

    $this->get(route('filament.admin.invoices.order', $order))
        ->assertOk()
        ->assertSee('Factuur')
        ->assertSee($order->order_number)
        ->assertSee('Jan Jansen')
        ->assertSee('Subtotaal');
});

test('the order invoice shows the delivery address for delivery orders', function () {
    $this->actingAs($this->admin);

    $order = Order::factory()->create([
        'type' => OrderType::DELIVERY,
        'delivery_address' => 'Kerkstraat 12',
        'delivery_city' => 'Amsterdam',
        'delivery_postal_code' => '1012 AB',
    ]);

    $this->get(route('filament.admin.invoices.order', $order))
        ->assertOk()
        ->assertSee('Bezorging')
        ->assertSee('Kerkstraat 12')
        ->assertSee('1012 AB Amsterdam');
});

test('an authenticated admin can open a printable reservation invoice', function () {
    $this->actingAs($this->admin);

    $reservation = Reservation::factory()->create([
        'customer_name' => 'Maria de Vries',
        'status' => ReservationStatus::CONFIRMED,
    ]);

    $this->get(route('filament.admin.invoices.reservation', $reservation))
        ->assertOk()
        ->assertSee('Reserveringsbevestiging')
        ->assertSee($reservation->reference_code)
        ->assertSee('Maria de Vries');
});

test('the reservation invoice includes the linked pre-order', function () {
    $this->actingAs($this->admin);

    $reservation = Reservation::factory()->create();

    $preorder = Order::factory()->create([
        'reservation_id' => $reservation->id,
        'type' => OrderType::PREORDER,
    ]);

    OrderItem::factory()->create(['order_id' => $preorder->id]);

    $this->get(route('filament.admin.invoices.reservation', $reservation))
        ->assertOk()
        ->assertSee('Voorbestelling')
        ->assertSee($preorder->order_number);
});

test('the print invoice action is registered in the orders and reservations tables', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListOrders::class)
        ->assertTableActionExists('print_invoice');

    Livewire::test(ListReservations::class)
        ->assertTableActionExists('print_invoice');
});

test('guests cannot open the invoice pages', function () {
    $order = Order::factory()->create();
    $reservation = Reservation::factory()->create();

    $this->get(route('filament.admin.invoices.order', $order))->assertRedirect();
    $this->get(route('filament.admin.invoices.reservation', $reservation))->assertRedirect();
});
