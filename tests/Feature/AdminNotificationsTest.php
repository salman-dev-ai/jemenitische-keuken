<?php

use App\Models\Order;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\NewOrderPlaced;
use App\Notifications\NewReservationCreated;
use App\Observers\OrderObserver;
use App\Observers\ReservationObserver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Notification::fake();

    Role::findOrCreate('admin');
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
});

test('admins are notified when an order is created', function () {
    $order = Order::factory()->create();

    (new OrderObserver)->created($order);

    Notification::assertSentTo($this->admin, NewOrderPlaced::class);
});

test('admins are notified when a reservation is created', function () {
    $reservation = Reservation::factory()->create();

    (new ReservationObserver)->created($reservation);

    Notification::assertSentTo($this->admin, NewReservationCreated::class);
});

test('no notification is sent when an order is created from the admin panel', function () {
    // محاكاة طلب من لوحة الإدارة (path يبدأ بـ admin/)
    $this->app->instance('request', Request::create('/admin/orders', 'POST'));

    $order = Order::factory()->create();

    (new OrderObserver)->created($order);

    Notification::assertNothingSent();
});

test('notification is sent for customer-facing orders even if admin is logged in', function () {
    $this->actingAs($this->admin);

    // الطلب ليس من لوحة الإدارة (مسار الواجهة العامة)
    $this->app->instance('request', Request::create('/nl/menu', 'POST'));

    $order = Order::factory()->create();

    (new OrderObserver)->created($order);

    Notification::assertSentTo($this->admin, NewOrderPlaced::class);
});

test('the unread orders count endpoint returns the number of unread new-order notifications', function () {
    $this->actingAs($this->admin);

    $this->admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NewOrderPlaced::class,
        'data' => ['format' => 'filament'],
        'read_at' => null,
    ]);

    $this->getJson(route('filament.admin.notifications.unread-orders-count'))
        ->assertOk()
        ->assertJson(['count' => 1]);
});

test('the unread orders count endpoint ignores read notifications', function () {
    $this->actingAs($this->admin);

    $this->admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NewOrderPlaced::class,
        'data' => ['format' => 'filament'],
        'read_at' => now(),
    ]);

    $this->getJson(route('filament.admin.notifications.unread-orders-count'))
        ->assertOk()
        ->assertJson(['count' => 0]);
});

test('the unread count endpoint includes new reservation notifications', function () {
    $this->actingAs($this->admin);

    $this->admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NewReservationCreated::class,
        'data' => ['format' => 'filament'],
        'read_at' => null,
    ]);

    $this->getJson(route('filament.admin.notifications.unread-orders-count'))
        ->assertOk()
        ->assertJson(['count' => 1]);
});

test('the unread count endpoint combines order and reservation notifications', function () {
    $this->actingAs($this->admin);

    $this->admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NewOrderPlaced::class,
        'data' => ['format' => 'filament'],
        'read_at' => null,
    ]);

    $this->admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NewReservationCreated::class,
        'data' => ['format' => 'filament'],
        'read_at' => null,
    ]);

    $this->getJson(route('filament.admin.notifications.unread-orders-count'))
        ->assertOk()
        ->assertJson(['count' => 2]);
});

test('the unread orders count endpoint requires authentication', function () {
    $this->getJson(route('filament.admin.notifications.unread-orders-count'))
        ->assertUnauthorized();
});

test('the admin panel loads the new-order sound alert', function () {
    $this->withoutVite();
    $this->actingAs($this->admin);

    $this->get('/admin')
        ->assertOk()
        ->assertSee('fi-new-order-sound', false)
        ->assertSee('sounds/new-order.wav', false)
        // نغمة متكررة (loop) تستمر حتى الإسكات اليدوي لا حتى انتهاء مدتها
        ->assertSee('preload="auto" loop', false)
        // زر إسكات التنبيه + مفتاح الحالة المحفوظة في المتصفح
        ->assertSee('fi-new-order-silence', false)
        ->assertSee('fi_new_order_alarm_active', false);
});
