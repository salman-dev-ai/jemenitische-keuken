{{--
    أكورديون أقسام الطعام (نسخة مطوّرة):
    - القسم المغلق: صف أنيق بصورة مصغّرة.
    - القسم المفتوح: يتحول رأسه إلى بانر بصورة القسم الكاملة وخلفية داكنة، مع شريط ذهبي جانبي.
    - يُفتح قسم واحد في كل مرة، وعند الفتح تنزلق الصفحة تلقائياً إلى رأس القسم.
    - الفتح والإغلاق بـ CSS فقط (grid-rows) بدون أي إضافات، ويحترم prefers-reduced-motion.
    - كل الأطباق تُرسَم مرة واحدة ويُتحكَّم بظهورها عبر القسم المفتوح (selected).
--}}
@php
    $itemsByCategory = $this->menuItems->groupBy(fn ($item) => $item->category->slug);
    $freeDrinkItems = $this->freeDrinkCatalog['items'];
@endphp

<div id="dishes" class="space-y-3 sm:space-y-4">
    @foreach ($this->categories as $category)
        <section wire:key="category-accordion-{{ $category->id }}" x-data="{ slug: @js($category->slug) }"
            class="relative scroll-mt-24 overflow-hidden rounded-3xl border bg-white transition-all duration-500 motion-reduce:transition-none"
            :class="selected === slug
                ? 'border-amber-400/70 shadow-xl shadow-amber-900/10 ring-1 ring-amber-400/30'
                : 'border-stone-200 shadow-sm hover:border-amber-300 hover:shadow-md'">

            {{-- رأس القسم: يتحول إلى بانر عند الفتح --}}
            <button type="button"
                @click="
                    const opening = selected !== slug;
                    selected = opening ? slug : 'all';
                    if (opening) setTimeout(() => $root.scrollIntoView({ behavior: 'smooth', block: 'start' }), 320);
                "
                :aria-expanded="selected === slug ? 'true' : 'false'"
                aria-controls="category-panel-{{ $category->id }}"
                class="group relative flex w-full items-center gap-3 overflow-hidden p-3 text-start transition-[padding] duration-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-amber-500 motion-reduce:transition-none sm:gap-4 sm:p-4"
                :class="selected === slug ? 'py-6 sm:py-8' : ''">

                {{-- خلفية البانر: صورة القسم + تدرج داكن (تظهر عند الفتح فقط) --}}
                <div class="pointer-events-none absolute inset-0 transition-opacity duration-500 motion-reduce:transition-none"
                    :class="selected === slug ? 'opacity-100' : 'opacity-0'" aria-hidden="true">
                    @if ($category->image_path)
                        <img src="{{ Storage::url($category->image_path) }}" alt="" loading="lazy" width="640"
                            height="240"
                            class="h-full w-full scale-110 object-cover transition-transform duration-[1200ms] ease-out motion-reduce:transition-none"
                            :class="selected === slug ? 'scale-100' : 'scale-110'">
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-l from-[#2C0D0A]/95 via-[#2C0D0A]/80 to-[#2C0D0A]/45">
                    </div>
                </div>

                {{-- الشريط الذهبي الجانبي --}}
                <span aria-hidden="true"
                    class="absolute inset-y-0 start-0 w-1.5 origin-center bg-gradient-to-b from-amber-300 via-amber-500 to-amber-600 transition-transform duration-500 motion-reduce:transition-none"
                    :class="selected === slug ? 'scale-y-100' : 'scale-y-0'"></span>

                {{-- الصورة المصغّرة --}}
                <div class="relative h-16 w-16 shrink-0 overflow-hidden rounded-2xl bg-stone-200 transition-all duration-500 motion-reduce:transition-none sm:h-20 sm:w-20"
                    :class="selected === slug ? 'ring-2 ring-amber-400 ring-offset-2 ring-offset-[#2C0D0A]/40 sm:h-24 sm:w-24' : ''">
                    @if ($category->image_path)
                        <img src="{{ Storage::url($category->image_path) }}" alt="{{ $category->localized_name }}"
                            loading="lazy" width="160" height="160"
                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110 motion-reduce:transition-none">
                    @else
                        <div class="flex h-full w-full items-center justify-center bg-stone-100">
                            @svg('lucide-utensils', 'h-7 w-7 text-stone-400', ['aria-hidden' => 'true'])
                        </div>
                    @endif
                </div>

                {{-- الاسم + الوصف + العدد --}}
                <div class="relative min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <h3 class="truncate text-base font-black transition-all duration-500 motion-reduce:transition-none sm:text-lg"
                            :class="selected === slug ? 'text-white sm:text-2xl' : 'text-[#2C0D0A]'">
                            {{ $category->localized_name }}
                        </h3>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold tabular-nums transition-colors duration-300"
                            :class="selected === slug ? 'bg-amber-400 text-[#2C0D0A]' : 'bg-amber-50 text-amber-800'">
                            {{ $category->menu_items_count }}
                        </span>
                    </div>
                    @if ($category->localized_description)
                        <p class="mt-1 line-clamp-1 text-xs transition-colors duration-500 sm:text-sm"
                            :class="selected === slug ? 'text-stone-200' : 'text-stone-500'">
                            {{ $category->localized_description }}
                        </p>
                    @endif
                </div>

                {{-- السهم --}}
                <span
                    class="relative grid h-10 w-10 shrink-0 place-items-center rounded-full transition-all duration-500 motion-reduce:transition-none"
                    :class="selected === slug
                        ? 'bg-amber-400 text-[#2C0D0A] shadow-lg shadow-amber-500/30'
                        : 'bg-stone-100 text-stone-600 group-hover:bg-amber-100 group-hover:text-amber-700'">
                    @svg('lucide-chevron-down', 'h-5 w-5 transition-transform duration-500 motion-reduce:transition-none', [
                        ':class' => "selected === slug ? 'rotate-180' : ''",
                        'aria-hidden' => 'true',
                    ])
                </span>
            </button>

            {{-- جسم القسم: انسدال ناعم بدون إضافات (الارتفاع من 0fr إلى 1fr) --}}
            <div id="category-panel-{{ $category->id }}"
                class="grid transition-[grid-template-rows] duration-500 ease-out motion-reduce:transition-none"
                :class="selected === slug ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                :inert="selected !== slug">
                <div class="min-h-0 overflow-hidden">
                    <div class="bg-gradient-to-b from-amber-50/70 to-stone-50 p-4 sm:p-6">
                        <div class="grid grid-cols-1 gap-3 sm:gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            @forelse ($itemsByCategory[$category->slug] ?? [] as $item)
                                @include('livewire.menu.menu-item-card', [
                                    'item' => $item,
                                    'freeDrinkItems' => $freeDrinkItems,
                                ])
                            @empty
                                <div
                                    class="col-span-full rounded-2xl border border-dashed border-amber-300 bg-white py-12 text-center">
                                    @svg('lucide-utensils', 'mx-auto mb-3 h-8 w-8 text-amber-400', ['aria-hidden' => 'true'])
                                    <p class="font-bold text-stone-700">{{ __('messages.menu.empty') }}</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endforeach
</div>