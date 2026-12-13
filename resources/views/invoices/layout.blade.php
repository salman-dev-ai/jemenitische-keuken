{{--
    ═══════════════════════════════════════════════════════════════════════════
    📄 قالب الفاتورة القابل للطباعة — التخطيط المشترك
    ═══════════════════════════════════════════════════════════════════════════
    صفحة مستقلة نظيفة (بدون واجهة لوحة التحكم) لعرض فاتورة الطلب/الحجز
    بالهولندية وطباعتها. تُشغِّل نافذة الطباعة تلقائياً عند اكتمال التحميل،
    مع زر طباعة احتياطي وCSS مخصّص للطباعة على أي طابعة.

    المتغيّرات المتوقّعة من العرض الابن:
      - $settings : إعدادات المطعم (RestaurantSetting)
    ═══════════════════════════════════════════════════════════════════════════
--}}
<!DOCTYPE html>
<html lang="nl" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Factuur')</title>
    <style>
        :root {
            --brand: #D47716;
            --ink: #1f2937;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f9fafb;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 24px;
            background: #f3f4f6;
            color: var(--ink);
            font-family: "Segoe UI", Arial, Helvetica, sans-serif;
            font-size: 14px;
            line-height: 1.55;
        }

        .invoice {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .08);
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--brand);
        }

        .invoice-header h1 { margin: 0 0 6px; font-size: 20px; }
        .invoice-header h2 { margin: 0; font-size: 24px; color: var(--brand); text-align: right; }

        .muted { color: var(--muted); }
        .label { color: var(--muted); font-weight: 600; }

        .invoice-meta {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            margin: 24px 0;
        }

        .invoice-meta h3 {
            margin: 0 0 8px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--muted);
        }

        .invoice-meta p { margin: 0 0 4px; }

        table.invoice-items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        table.invoice-items th,
        table.invoice-items td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
            text-align: left;
        }

        table.invoice-items thead th {
            background: var(--soft);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .03em;
            color: var(--muted);
        }

        table.invoice-items .num { text-align: right; white-space: nowrap; }

        .invoice-totals {
            width: 320px;
            margin-left: auto;
            margin-bottom: 24px;
        }

        .invoice-totals .row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
        }

        .invoice-totals .row.total {
            margin-top: 6px;
            padding-top: 12px;
            border-top: 2px solid var(--ink);
            font-size: 17px;
            font-weight: 700;
        }

        .invoice-notes,
        .invoice-payment {
            margin-bottom: 16px;
        }

        .invoice-notes p,
        .invoice-payment p { margin: 0 0 4px; }

        .invoice-footer {
            margin-top: 32px;
            padding-top: 16px;
            border-top: 1px solid var(--line);
            font-size: 13px;
            text-align: center;
        }

        .invoice-toolbar { text-align: center; margin: 20px auto 0; }

        .invoice-toolbar button {
            padding: 10px 28px;
            border: none;
            border-radius: 8px;
            background: var(--brand);
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        @media print {
            body { background: #fff; padding: 0; font-size: 12px; }
            .invoice { box-shadow: none; border-radius: 0; max-width: none; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @php
        $restaurantName = $settings->getLocalizedNameAttribute() ?: $settings->getTranslation('name', 'nl');
        $restaurantAddress = $settings->getTranslation('address', 'nl');
    @endphp

    <div class="invoice">
        <header class="invoice-header">
            <div>
                <h1>{{ $restaurantName }}</h1>
                <p class="muted">
                    @if (filled($restaurantAddress)) {{ $restaurantAddress }}<br> @endif
                    @if (filled($settings->postal_code) || filled($settings->city))
                        {{ trim($settings->postal_code.' '.$settings->city) }}<br>
                    @endif
                    @if (filled($settings->phone)) Tel: {{ $settings->phone }}<br> @endif
                    @if (filled($settings->email)) {{ $settings->email }} @endif
                </p>
            </div>
            <h2>@yield('documentTitle', 'Factuur')</h2>
        </header>

        @yield('content')

        <footer class="invoice-footer muted">
            Bedankt voor uw bezoek aan {{ $restaurantName }}.
        </footer>
    </div>

    <div class="invoice-toolbar no-print">
        <button type="button" onclick="window.print()">Afdrukken</button>
    </div>

    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
</body>
</html>
