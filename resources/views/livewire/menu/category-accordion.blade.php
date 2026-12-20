{{--
    أقسام الطعام — لوحة عائمة (Floating Panel)

    السلوك:
    - الأقسام المغلقة صفوف أنيقة بصورة مصغّرة، ولا يتغير ارتفاعها عند الفتح (لا قفزات في الصفحة).
    - عند فتح قسم: يتحول رأسه إلى بانر داكن بشريط ذهبي، وتطفو قائمته فوق بقية الأقسام
      كلوحة بظل عميق، مع خلفية معتمة خفيفة تُركّز النظر عليها.
    - على الشاشات الكبيرة تمتد اللوحة على عرض العمودين؛ على الجوال بعرض القسم.
    - الإغلاق: الضغط على الرأس، أو زر الإغلاق، أو الخلفية المعتمة، أو مفتاح Escape.
    - قسم واحد مفتوح في كل مرة، والحركة تحترم prefers-reduced-motion.

    المتطلبات:
    - `selected` معرَّف في x-data لعنصر أب (القيمة 'all' = لا قسم مفتوح).
    - computed properties: menuItems (مع category) و categories و freeDrinkCatalog.
    - مفتاح ترجمة جديد: messages.menu.close (لزر الإغلاق).
--}}
@php
    $itemsByCategory = $this->menuItems->groupBy(fn ($item) => $item->category->slug);
    $freeDrinkItems  = $this->freeDrinkCatalog['items'];
@endphp

<div id="dishes" class="relative grid grid-cols-1 gap-3 sm:gap-4 lg:grid-cols-2 lg:items-start">
    @foreach ($this->categories as $category)
        @php
            $items    = $itemsByCategory->get($category->slug, collect());
            $imageUrl = $category->image_path ? Storage::url($category->image_path) : null;
            $headerId = "category-header-{$category->id}";
            $panelId  = "category-panel-{$category->id}";
            // العمود الأول يثبّت اللوحة من البداية، والثاني من النهاية، فتمتد داخل الشبكة دون أن تخرج منها
            $anchor   = $loop->odd ? 'start-0' : 'end-0';
        @endphp

        <section wire:key="category-accordion-{{ $category->id }}"
            x-data="{
                slug: @js($category->slug),
                get open() { return this.selected === this.slug; },
                toggle() {
                    if (this.open) return this.close();

                    this.selected = this.slug;
                    this.$nextTick(() => {
                        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        this.$root.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
                    });
                },
                close() {
                    if (!this.open) return;
                    this.selected = 'all';
                    this.$refs.trigger.focus({ preventScroll: true });
                },
            }"
            @keydown.escape.window="close()"
            class="relative scroll-mt-24">

            {{-- خلفية معتمة تُركّز النظر على اللوحة العائمة --}}
            <div x-show="open" x-cloak @click="close()" aria-hidden="true"
                x-transition:enter="transition duration-300 ease-out motion-reduce:transition-none"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition duration-200 ease-in motion-reduce:transition-none"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-30 bg-[#2C0D0A]/50 backdrop-blur-[2px]"></div>

            {{-- بطاقة الرأس --}}
            <div class="relative overflow-hidden rounded-3xl border bg-white transition-[border-color,box-shadow] duration-300 motion-reduce:transition-none"
                :class="open
                    ? 'z-40 border-amber-400/70 shadow-xl shadow-amber-900/10 ring-1 ring-amber-400/30'
                    : 'border-stone-200 shadow-sm hover:border-amber-300 hover:shadow-md'">

                {{-- نمط WAI-ARIA: زر داخل عنوان --}}
                <h3>
                    <button type="button" id="{{ $headerId }}" x-ref="trigger" @click="toggle()"
                        :aria-expanded="open ? 'true' : 'false'" aria-controls="{{ $panelId }}"
                        class="group relative flex w-full items-center gap-3 overflow-hidden p-3 text-start focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-amber-500 sm:gap-4 sm:p-4">

                        {{-- خلفية البانر: صورة القسم + تدرج داكن (تظهر عند الفتح) --}}
                        <span class="pointer-events-none absolute inset-0 block transition-opacity duration-500 motion-reduce:transition-none"
                            :class="open ? 'opacity-100' : 'opacity-0'" aria-hidden="true">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="" loading="lazy" width="640" height="240"
                                    class="h-full w-full object-cover transition-transform duration-[1200ms] ease-out motion-reduce:transition-none"
                                    :class="open ? 'scale-100' : 'scale-110'">
                            @endif
                            <span class="absolute inset-0 bg-gradient-to-r from-[#2C0D0A]/95 via-[#2C0D0A]/80 to-[#2C0D0A]/45 rtl:bg-gradient-to-l"></span>
                        </span>

                        {{-- الشريط الذهبي الجانبي --}}
                        <span aria-hidden="true"
                            class="absolute inset-y-0 start-0 w-1.5 origin-center bg-gradient-to-b from-amber-300 via-amber-500 to-amber-600 transition-transform duration-500 motion-reduce:transition-none"
                            :class="open ? 'scale-y-100' : 'scale-y-0'"></span>

                        {{-- الصورة المصغّرة (زخرفية: الاسم ظاهر بجانبها) --}}
                        <span class="relative block h-16 w-16 shrink-0 overflow-hidden rounded-2xl bg-stone-200 transition-shadow duration-500 motion-reduce:transition-none sm:h-20 sm:w-20"
                            :class="open ? 'ring-2 ring-amber-400 ring-offset-2 ring-offset-[#2C0D0A]/40' : ''">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="" loading="lazy" width="160" height="160"
                                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110 motion-reduce:transition-none">
                            @else
                                <span class="flex h-full w-full items-center justify-center bg-stone-100">
                                    @svg('lucide-utensils', 'h-7 w-7 text-stone-400', ['aria-hidden' => 'true'])
                                </span>
                            @endif
                        </span>

                        {{-- الاسم + الوصف + العدد --}}
                        <span class="relative block min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="truncate text-base font-black transition-colors duration-500 motion-reduce:transition-none sm:text-lg"
                                    :class="open ? 'text-white' : 'text-[#2C0D0A]'">
                                    {{ $category->localized_name }}
                                </span>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold tabular-nums transition-colors duration-300"
                                    :class="open ? 'bg-amber-400 text-[#2C0D0A]' : 'bg-amber-50 text-amber-800'">
                                    {{ $items->count() }}
                                </span>
                            </span>

                            @if ($category->localized_description)
                                <span class="mt-1 line-clamp-1 block text-xs transition-colors duration-500 sm:text-sm"
                                    :class="open ? 'text-stone-200' : 'text-stone-500'">
                                    {{ $category->localized_description }}
                                </span>
                            @endif
                        </span>

                        {{-- السهم --}}
                        <span class="relative grid h-10 w-10 shrink-0 place-items-center rounded-full transition-colors duration-300"
                            :class="open
                                ? 'bg-amber-400 text-[#2C0D0A] shadow-lg shadow-amber-500/30'
                                : 'bg-stone-100 text-stone-600 group-hover:bg-amber-100 group-hover:text-amber-700'">
                            @svg('lucide-chevron-down', 'h-5 w-5 transition-transform duration-500 motion-reduce:transition-none', [
                                ':class' => "open ? 'rotate-180' : ''",
                                'aria-hidden' => 'true',
                            ])
                        </span>
                    </button>
                </h3>
            </div>

            {{-- اللوحة العائمة: تطفو تحت الرأس فوق باقي الأقسام --}}
            <div id="{{ $panelId }}" role="region" aria-labelledby="{{ $headerId }}"
                x-show="open" x-cloak
                x-transition:enter="transition duration-200 ease-out motion-reduce:transition-none"
                x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.98]"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition duration-150 ease-in motion-reduce:transition-none"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.98]"
                class="absolute {{ $anchor }} top-full z-40 mt-3 flex w-full origin-top flex-col overflow-hidden rounded-3xl border border-t-4 border-amber-300/60 border-t-amber-400 bg-white shadow-2xl shadow-[#2C0D0A]/30 ring-1 ring-black/5 max-h-[min(40rem,calc(100dvh_-_12rem))] lg:w-[calc(200%_+_1rem)]">

                {{-- شريط ثابت: اسم القسم + العدد + إغلاق --}}
                <div class="flex shrink-0 items-center justify-between gap-3 border-b border-stone-100 bg-white/95 px-4 py-3 backdrop-blur sm:px-6">
                    <div class="flex min-w-0 items-center gap-2">
                        @svg('lucide-utensils', 'h-4 w-4 shrink-0 text-amber-600', ['aria-hidden' => 'true'])
                        <span class="truncate text-sm font-black text-[#2C0D0A]">{{ $category->localized_name }}</span>
                        <span class="shrink-0 text-xs font-bold text-stone-500">
                            {{ $items->count() }} {{ trans_choice('messages.menu.dishes', 2) }}
                        </span>
                    </div>

                    <button type="button" @click="close()" aria-label="{{ __('messages.menu.close') }}"
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-stone-100 text-stone-600 transition-colors hover:bg-amber-100 hover:text-amber-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                        @svg('lucide-x', 'h-4 w-4', ['aria-hidden' => 'true'])
                    </button>
                </div>

                {{-- المحتوى القابل للتمرير --}}
                <div class="overflow-y-auto overscroll-contain bg-gradient-to-b from-amber-50/70 to-stone-50 p-4 sm:p-6">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-3">
                        @forelse ($items as $item)
                            @include('livewire.menu.menu-item-card', [
                                'item' => $item,
                                'freeDrinkItems' => $freeDrinkItems,
                            ])
                        @empty
                            <div class="col-span-full rounded-2xl border border-dashed border-amber-300 bg-white py-12 text-center">
                                @svg('lucide-utensils', 'mx-auto mb-3 h-8 w-8 text-amber-400', ['aria-hidden' => 'true'])
                                <p class="font-bold text-stone-700">{{ __('messages.menu.empty') }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    @endforeach
</div>