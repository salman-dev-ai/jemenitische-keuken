<?php

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('super_admin');

    $admin = User::factory()->create();
    $admin->assignRole('super_admin');

    $this->actingAs($admin);

    Filament::setCurrentPanel('admin');
});

test('customers table shows city, home address and last order date & time', function () {
    $customer = Customer::create([
        'name' => 'Ahmed Ali',
        'phone' => '+31612345678',
        'address' => 'Kerkstraat 12',
        'city' => 'Amsterdam',
        'last_order_at' => now(),
    ]);

    Livewire::test(ListCustomers::class)
        ->assertCanSeeTableRecords([$customer])
        ->assertSee('Kerkstraat 12')
        ->assertSee('Amsterdam');
});

test('customers table can be filtered by city', function () {
    $amsterdam = Customer::create(['name' => 'A', 'phone' => '+31000000001', 'city' => 'Amsterdam']);
    $rotterdam = Customer::create(['name' => 'B', 'phone' => '+31000000002', 'city' => 'Rotterdam']);

    Livewire::test(ListCustomers::class)
        ->filterTable('city', 'Amsterdam')
        ->assertCanSeeTableRecords([$amsterdam])
        ->assertCanNotSeeTableRecords([$rotterdam]);
});

test('customers table can be filtered by customer name', function () {
    $ahmed = Customer::create(['name' => 'Ahmed', 'phone' => '+31000000003']);
    $sara = Customer::create(['name' => 'Sara', 'phone' => '+31000000004']);

    Livewire::test(ListCustomers::class)
        ->filterTable('name', ['name' => 'Ahmed'])
        ->assertCanSeeTableRecords([$ahmed])
        ->assertCanNotSeeTableRecords([$sara]);
});

test('customers table can be filtered by order date range', function () {
    $old = Customer::create(['name' => 'Old', 'phone' => '+31000000005', 'last_order_at' => now()->subDays(10)]);
    $recent = Customer::create(['name' => 'Recent', 'phone' => '+31000000006', 'last_order_at' => now()->subDay()]);

    Livewire::test(ListCustomers::class)
        ->filterTable('order_date', ['from' => now()->subDays(3)->toDateString()])
        ->assertCanSeeTableRecords([$recent])
        ->assertCanNotSeeTableRecords([$old]);
});

test('customers table can be filtered by order time', function () {
    $evening = Customer::create(['name' => 'Evening', 'phone' => '+31000000007', 'last_order_at' => now()->setTime(19, 0)]);
    $morning = Customer::create(['name' => 'Morning', 'phone' => '+31000000008', 'last_order_at' => now()->setTime(10, 0)]);

    Livewire::test(ListCustomers::class)
        ->filterTable('order_time', ['from' => '18:00'])
        ->assertCanSeeTableRecords([$evening])
        ->assertCanNotSeeTableRecords([$morning]);
});
