@extends('invoices.layout')

@section('title', 'Reservering '.$reservation->reference_code)
@section('documentTitle', 'Reserveringsbevestiging')

@section('content')
    @php
        $eur = fn ($value): string => '€ '.number_format((float) $value, 2, ',', '.');

        $paymentStatusLabels = [
            'paid' => 'Betaald',
            'unpaid' => 'Onbetaald',
            'pending' => 'In behandeling',
            'refunded' => 'Terugbetaald',
        ];
    @endphp

    <section class="invoice-meta">
        <div>
            <h3>Reserveringsgegevens</h3>
            <p><span class="label">Referentie:</span> {{ $reservation->reference_code }}</p>
            <p><span class="label">Datum van aanvraag:</span> {{ $reservation->created_at?->format('d-m-Y H:i') }}</p>
            <p><span class="label">Status:</span> {{ $reservation->status?->getLabel() }}</p>
        </div>
        <div>
            <h3>Klantgegevens</h3>
            @if (filled($reservation->customer_name))
                <p>{{ $reservation->customer_name }}</p>
            @endif
            @if (filled($reservation->customer_phone))
                <p>{{ $reservation->customer_phone }}</p>
            @endif
            @if (filled($reservation->customer_email))
                <p>{{ $reservation->customer_email }}</p>
            @endif
        </div>
    </section>

    <table class="invoice-items">
        <tbody>
            <tr>
                <th style="width:33%;">Reserveringsdatum</th>
                <td>{{ $reservation->reservation_date?->format('d-m-Y') }}</td>
                <th style="width:33%;">Tijd</th>
                <td>{{ $reservation->reservation_time }}</td>
            </tr>
            <tr>
                <th>Aantal gasten</th>
                <td>{{ $reservation->party_size }}</td>
                <th>Speciale verzoeken</th>
                <td>{{ filled($reservation->special_requests) ? $reservation->special_requests : '—' }}</td>
            </tr>
        </tbody>
    </table>

    @if ($preorder)
        <h3 class="muted" style="margin-top:24px; text-transform:uppercase; letter-spacing:.04em; font-size:13px;">
            Voorbestelling — {{ $preorder->order_number }}
        </h3>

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
                @forelse ($preorder->items as $item)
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
                <span>{{ $eur($preorder->subtotal) }}</span>
            </div>

            @if ((float) $preorder->discount_amount > 0)
                <div class="row">
                    <span>
                        Korting
                        @if (filled($preorder->coupon_code)) ({{ $preorder->coupon_code }}) @endif
                    </span>
                    <span>- {{ $eur($preorder->discount_amount) }}</span>
                </div>
            @endif

            <div class="row">
                <span>BTW</span>
                <span>{{ $eur($preorder->tax) }}</span>
            </div>

            <div class="row total">
                <span>Totaal</span>
                <span>{{ $eur($preorder->total) }}</span>
            </div>
        </section>

        <section class="invoice-payment">
            <p>
                <span class="label">Betaalstatus:</span>
                {{ $paymentStatusLabels[$preorder->payment_status] ?? ($preorder->payment_status ?: '—') }}
            </p>
        </section>
    @endif
@endsection
