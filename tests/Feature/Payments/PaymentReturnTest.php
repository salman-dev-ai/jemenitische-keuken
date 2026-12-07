<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

function returnTestOrder(): Order
{
    return Order::create([
        'order_number' => 'ORD-RET-'.uniqid(),
        'customer_name' => 'Test Customer',
        'customer_phone' => '0612345678',
        'type' => 'pickup',
        'status' => OrderStatus::PENDING,
        'subtotal' => 13.76,
        'tax' => 1.24,
        'total' => 15.00,
        'payment_status' => 'unpaid',
        'payment_method' => 'online',
    ]);
}

it('shows the return page for a signed url', function () {
    $order = returnTestOrder();

    $this->get(URL::signedRoute('payment.return', ['order' => $order->order_number]))
        ->assertOk();
});

it('rejects an unsigned return url', function () {
    $order = returnTestOrder();

    $this->get(route('payment.return', ['order' => $order->order_number]))
        ->assertForbidden();
});
