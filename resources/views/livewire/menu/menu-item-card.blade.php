{{--
    بطاقة طبق: الصورة + الاسم كاملاً + السعر + زر المعلومات ⓘ + زر الإضافة للسلة.

    المتغيرات: $item (مع activeAllergens محمّلة مسبقاً لتفادي N+1)، $freeDrinkItems، $cart (من المكوّن).
--}}
@php
    $inCart  = isset($cart[$item->id]);
    $cartQty = $inCart ? $cart[$item->id]['quantity'] : 0;

    $hasFreeDrink = isset($freeDrinkItems[$item->id]);
    $infoId       = "item-info-{$item->id}";

    // معلومات الحساسية والعلامات الغذائية — القاموس المُدار من لوحة التحكم (المفعّل فقط)
    $itemAllergens = $item->relationLoaded('activeAllergens')
        ? $item->activeAllergens
        : $item->activeAllergens()->get();
@endphp

{{-- self-start: توسّع بطاقة واحدة (عند فتح المعلومات) لا يمدّد البطاقات المجاورة في نفس الصف --}}
<div wire:key="item-{{ $item->id }}" x-data="{ expanded: false }"
    class="group flex flex-col self-start overflow-hidden rounded-2xl border border-stone-100 bg-white shadow-sm transition-shadow duration-300 hover:shadow-lg hover:shadow-stone-200/50 motion-reduce:transition-none">

    {{-- الصف الرئيسي --}}
    <div class="flex items-center gap-3 p-3 sm:gap-4 sm:p-4">

        {{-- 1) صورة الوجبة --}}
        <div class="relative h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-stone-100 sm:h-20 sm:w-20">
            @if ($item->image_path)
                <img src="{{ Storage::url($item->image_path) }}" alt="" loading="lazy" decoding="async"
                    width="160" height="160" class="h-full w-full object-cover">
            @else
                <div class="flex h-full w-full items-center justify-center bg-stone-50">
                    @svg('lucide-soup', 'h-6 w-6 text-stone-300', ['aria-hidden' => 'true'])
                </div>
            @endif
        </div>

        <div class="min-w-0 flex-1">
            {{-- 2) اسم الوجبة: كامل بدون قصّ، يلتف على عدة أسطر عند الحاجة --}}
            <h4 class="break-words text-sm font-black leading-snug text-stone-900 sm:text-base">
                {{ $item->localized_name }}
            </h4>

            {{-- السعر في طرف، والأزرار في الطرف الآخر؛ تلتف تحت بعضها في المساحات الضيقة --}}
            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-2">

                {{-- 3) السعر --}}
                <span dir="ltr" class="text-base font-black tabular-nums text-stone-900 sm:text-lg">
                    €{{ number_format($item->price, 2) }}
                </span>

                <div class="flex flex-wrap items-center gap-2">
                    {{-- 4) زر المعلومات ⓘ --}}
                    <button type="button" @click="expanded = !expanded"
                        :aria-expanded="expanded ? 'true' : 'false'" aria-controls="{{ $infoId }}"
                        class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-2 text-xs font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
                        :class="expanded ? 'border-amber-400 bg-amber-50 text-amber-600' :
                            'border-stone-200 text-stone-500 hover:border-amber-400 hover:text-amber-600'">
                        @svg('lucide-info', 'h-3.5 w-3.5', ['aria-hidden' => 'true'])
                        <span>{{ __('messages.menu.details') }}</span>
                    </button>

                    {{-- 5) إضافة إلى السلة / التحكم بالكمية --}}
                    @if (!$inCart)
                        <button type="button" wire:click="addToCart({{ $item->id }})" wire:loading.attr="disabled"
                            wire:target="addToCart({{ $item->id }})"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-stone-900 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-amber-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-1 disabled:cursor-wait disabled:opacity-70">
                            <span wire:loading.remove wire:target="addToCart({{ $item->id }})"
                                class="inline-flex items-center gap-1.5">
                                @svg('lucide-plus', 'h-3.5 w-3.5', ['aria-hidden' => 'true'])
                                {{ __('messages.menu.addToCart') }}
                            </span>
                            <span wire:loading wire:target="addToCart({{ $item->id }})"
                                class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                        </button>
                    @else
                        <div class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 p-0.5">
                            <button type="button" wire:click="updateQuantity({{ $item->id }}, -1)"
                                class="grid h-8 w-8 place-items-center rounded-md bg-white font-bold text-stone-900 shadow-sm transition hover:bg-red-50 hover:text-red-600">−</button>

                            <span class="w-6 text-center text-sm font-black tabular-nums text-stone-900">{{ $cartQty }}</span>

                            <button type="button" wire:click="updateQuantity({{ $item->id }}, 1)"
                                class="grid h-8 w-8 place-items-center rounded-md bg-amber-500 font-bold text-white shadow-sm transition hover:bg-amber-600">+</button>

                            <button type="button" wire:click="removeFromCart({{ $item->id }})"
                                wire:loading.attr="disabled" wire:target="removeFromCart({{ $item->id }})"
                                title="{{ __('messages.menu.removeFromCart') }}"
                                aria-label="{{ __('messages.menu.removeFromCart') }}"
                                class="grid h-8 w-8 place-items-center rounded-md bg-white text-red-500 shadow-sm transition hover:bg-red-100 hover:text-red-600 disabled:opacity-50">
                                <span wire:loading.remove wire:target="removeFromCart({{ $item->id }})">
                                    @svg('lucide-trash-2', 'h-3.5 w-3.5', ['aria-hidden' => 'true'])
                                </span>
                                <span wire:loading wire:target="removeFromCart({{ $item->id }})"
                                    class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-red-500/30 border-t-red-600"></span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- لوحة معلومات الوجبة: تظهر عند الضغط على ⓘ --}}
    <div id="{{ $infoId }}" x-show="expanded" x-cloak x-transition.opacity.duration.200ms
        class="border-t border-stone-100 bg-stone-50/70 px-3 py-3 sm:px-4">

        @if ($hasFreeDrink || $item->is_featured || $item->is_spicy)
            <div class="flex flex-wrap gap-1.5">
                @if ($hasFreeDrink)
                    <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-500 px-2 py-1 text-[10px] font-black text-white">
                        @svg('lucide-gift', 'h-3.5 w-3.5', ['aria-hidden' => 'true'])
                        {{ __('messages.menu.free_drink_badge') }}
                    </span>
                @endif
                @if ($item->is_featured)
                    <span class="inline-flex items-center gap-1 rounded-lg bg-amber-500 px-2 py-1 text-[10px] font-black text-white">
                        @svg('lucide-star', 'h-3 w-3 fill-white', ['aria-hidden' => 'true'])
                        {{ __('messages.menu.featured') }}
                    </span>
                @endif
                @if ($item->is_spicy)
                    <span class="inline-flex items-center gap-1 rounded-lg bg-red-500 px-2 py-1 text-[10px] font-black text-white">
                        @svg('lucide-flame', 'h-3 w-3', ['aria-hidden' => 'true'])
                        {{ __('messages.menu.spicy') }}
                    </span>
                @endif
            </div>
        @endif

        @if ($item->localized_description)
            <p class="mt-2 text-xs leading-relaxed text-stone-600 sm:text-sm">{{ $item->localized_description }}</p>
        @endif

        @if ($hasFreeDrink)
            <p class="mt-2 text-[11px] font-bold text-emerald-700">{{ __('messages.menu.free_drink_hint') }}</p>
        @endif

        @if ($itemAllergens->isNotEmpty())
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($itemAllergens as $allergen)
                    @php
                        // كهرماني لمسببات الحساسية، أخضر للعلامات الغذائية
                        $badgeClasses = $allergen->isDietaryLabel()
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : 'bg-amber-50 text-amber-700 border-amber-200';

                        // صورة مرفوعة أولاً، وإلا أيقونة Lucide المحفوظة في القاموس
                        $svgMarkup = (! $allergen->hasImage() && $allergen->iconName() !== null)
                            ? rescue(fn () => svg($allergen->iconName(), 'w-3.5 h-3.5')->toHtml(), null, false)
                            : null;
                    @endphp

                    <span class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-[10px] font-bold {{ $badgeClasses }}">
                        @if ($allergen->hasImage())
                            <img src="{{ Storage::disk('public')->url($allergen->image_path) }}" alt=""
                                loading="lazy" decoding="async" width="14" height="14"
                                class="h-3.5 w-3.5 object-contain">
                        @elseif ($svgMarkup)
                            {!! $svgMarkup !!}
                        @else
                            @svg('lucide-info', 'h-3.5 w-3.5', ['aria-hidden' => 'true'])
                        @endif
                        {{ $allergen->localized_name }}
                    </span>
                @endforeach
            </div>
        @endif
    </div>
</div>