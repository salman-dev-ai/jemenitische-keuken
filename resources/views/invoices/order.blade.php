@extends('invoices.layout')

@section('title', 'Factuur '.$order->order_number)
@section('documentTitle', 'Factuur')

@section('content')
    @php
        $eur = fn ($value): string => '€ '.number_format((float) $value, 2, ',', '.');

        $paymentStatusLabels = [
            'paid' => 'Betaald',
            'unpaid' => 'Onbetaald',
            'pending' => 'In behandeling',
            'refunded' => 'Terugbetaald',
        ];

        $paymentMethodLabels = [
            'online' => 'Online betaling',
            'cash' => 'Contant',
            'ideal' => 'iDEAL',
            'bancontact' => 'Bancontact',
            'creditcard' => 'Creditcard',
        ];

        $isDelivery = $order->type === \App\Enums\OrderType::DELIVERY;
    @endphp

    <section class="invoice-meta">
        <div>
            <h3>Factuurgegevens</h3>
            <p><span class="label">Factuurnummer:</span> {{ $order->order_number }}</p>
            <p><span class="label">Datum:</span> {{ $order->created_at?->format('d-m-Y H:i') }}</p>
            <p><span class="label">Type:</span> {{ $order->type?->getLabel() }}</p>
            <p><span class="label">Status:</span> {{ $order->status?->getLabel() }}</p>
        </div>
        <div>
            <h3>Klantgegevens</h3>
            @if (filled($order->customer_name))
                <p>{{ $order->customer_name }}</p>
            @endif
            @if (filled($order->customer_phone))
                <p>{{ $order->customer_phone }}</p>
            @endif
            @if (filled($order->customer_email))
                <p>{{ $order->customer_email }}</p>
            @endif

            @if ($isDelivery)
                <p class="label" style="margin-top:8px;">Bezorgadres:</p>
                <p>{{ $order->delivery_address }}</p>
                <p>{{ trim($order->delivery_postal_code.' '.$order->delivery_city) }}</p>
            @endif
        </div>
    </section>

    <table class="invoice-items">
        <thead>
            <tr>
                <th>Omschrijving</th>
                <th class="num">Aantal</th>
                <th class="num">Prijs</th>
                <th class="num">Totaal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($order->items as $item)
                <tr>
                    <td>{{ $item->menuItem?->getLocalizedNameAttribute() ?? 'Artikel' }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ $eur($item->unit_price) }}</td>
                    <td class="num">{{ $eur($item->total_price) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="muted">Geen artikelen.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <section class="invoice-totals">
        <div class="row">
            <span>Subtotaal</span>
            <span>{{ $eur($order->subtotal) }}</span>
        </div>

        @if ((float) $order->discount_amount > 0)
            <div class="row">
                <span>
                    Korting
                    @if (filled($order->coupon_code)) ({{ $order->coupon_code }}) @endif
                </span>
                <span>- {{ $eur($order->discount_amount) }}</span>
            </div>
        @endif

        <div class="row">
            <span>BTW</span>
            <span>{{ $eur($order->tax) }}</span>
        </div>

        <div class="row total">
            <span>Totaal</span>
            <span>{{ $eur($order->total) }}</span>
        </div>
    </section>

    <section class="invoice-payment">
        <p>
            <span class="label">Betaalmethode:</span>
            {{ $paymentMethodLabels[$order->payment_method] ?? ($order->payment_method ?: '—') }}
        </p>
        <p>
            <span class="label">Betaalstatus:</span>
            {{ $paymentStatusLabels[$order->payment_status] ?? ($order->payment_status ?: '—') }}
        </p>
        @if (filled($order->notes))
            <p><span class="label">Opmerkingen:</span> {{ $order->notes }}</p>
        @endif
    </section>
@endsection
