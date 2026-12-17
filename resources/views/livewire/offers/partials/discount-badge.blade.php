{{--
    شارة نسبة/قيمة الخصم — تُعرض في رأس بطاقة العرض.
    تُستخدم مع البطاقة العادية والمميزة معاً، ويحدّد كل كارد موضعها.
    يُمرَّر لها: $coupon
--}}
@php
    $isPercentage = $coupon->discount_type->isPercentage();
    $value = (float) $coupon->discount_value;

    $formattedValue = $isPercentage
        ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.')
        : number_format($value, 2);

    $label = $isPercentage
        ? __('offers.discount_badge.percentage', ['value' => $formattedValue])
        : __('offers.discount_badge.fixed', ['value' => $formattedValue]);
@endphp

<span
    class="pointer-events-none inline-flex select-none items-center gap-1.5 rounded-full bg-gradient-to-br from-amber-300 via-amber-500 to-amber-700 px-3 py-1.5 text-sm font-black leading-none text-[#3b1a05] shadow-lg shadow-black/40 ring-2 ring-white/80">
    @svg('lucide-ticket-percent', 'h-4 w-4 shrink-0', ['aria-hidden' => 'true'])
    <span class="tabular-nums">{{ $label }}</span>
</span>
