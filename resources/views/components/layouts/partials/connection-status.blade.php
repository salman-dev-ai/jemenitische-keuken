{{--
    مؤشر حالة الاتصال بالشبكة.
    يعرض إشعاراً عائماً أعلى منتصف الشاشة عبر Alpine، مستمعاً لأحداث المتصفح
    الأصلية (online/offline) وإشارات فشل الطلبات ليميّز بين:
      - انقطاع الشبكة عن الجهاز (يبقى ظاهراً حتى عودة الاتصال).
      - تعذّر الوصول إلى الخادم مؤقتاً مع بقاء الشبكة متصلة.
      - استعادة الاتصال (إشعار نجاح يختفي تلقائياً بعد ٣ ثوانٍ).
    الرسائل تُقرأ من سمات data- عند العرض لا من حالة مسجّلة مسبقاً،
    لتبقى بلغة الصفحة الحالية حتى بعد التنقل بين اللغات عبر wire:navigate.
    لا يُنشئ أي طلبات شبكة إضافية، ولا يمنع التفاعل مع بقية الصفحة.
--}}
<div x-data="connectionStatus" x-cloak x-show="visible" data-offline="{{ __('connection.offline') }}"
    data-online="{{ __('connection.online') }}" data-server="{{ __('connection.server') }}"
    x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-y-4 opacity-0"
    x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition duration-200 ease-in"
    x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="-translate-y-4 opacity-0"
    class="pointer-events-none fixed inset-x-0 top-0 z-[80] flex justify-center px-3 pt-3 sm:px-4" role="status"
    aria-live="polite" aria-atomic="true">

    <div class="pointer-events-auto flex w-full max-w-md items-center gap-3 rounded-2xl border px-4 py-3 shadow-2xl backdrop-blur-md"
        :class="{
            'border-red-500/30 bg-white/95 text-[#2C1810]': state === 'offline',
            'border-amber-500/30 bg-white/95 text-[#2C1810]': state === 'server',
            'border-emerald-500/30 bg-white/95 text-[#2C1810]': state === 'online'
        }">

        {{-- الأيقونة تتبدّل حسب الحالة --}}
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border"
            :class="{
                'border-red-500/30 bg-red-500/10': state === 'offline',
                'border-amber-500/30 bg-amber-500/10': state === 'server',
                'border-emerald-500/30 bg-emerald-500/10': state === 'online'
            }">
            <template x-if="state === 'offline'">
                @svg('lucide-wifi-off', 'h-5 w-5 text-red-600', ['aria-hidden' => 'true'])
            </template>
            <template x-if="state === 'server'">
                @svg('lucide-cloud-off', 'h-5 w-5 text-amber-600', ['aria-hidden' => 'true'])
            </template>
            <template x-if="state === 'online'">
                @svg('lucide-wifi', 'h-5 w-5 text-emerald-600', ['aria-hidden' => 'true'])
            </template>
        </span>

        {{-- نص الحالة بلغة الموقع الحالية --}}
        <p class="min-w-0 flex-1 text-start text-sm font-bold leading-snug" x-text="message"></p>
    </div>
</div>

<script>
    (function () {
        // اعتراض واحد لنتائج طلبات fetch الحالية (Livewire وغيرها) لتمييز تعذّر الخادم
        // عن انقطاع الشبكة، دون إجراء أي طلب شبكة إضافي.
        if (!window.__connectionStatusFetchPatched) {
            window.__connectionStatusFetchPatched = true;

            var nativeFetch = window.fetch ? window.fetch.bind(window) : null;

            if (nativeFetch) {
                window.fetch = function (input, init) {
                    var url = typeof input === 'string' ? input : (input && input.url) || '';
                    var sameOrigin = !/^https?:\/\//i.test(url) || url.indexOf(window.location.origin) === 0;

                    return nativeFetch(input, init).then(function (response) {
                        if (sameOrigin) {
                            window.dispatchEvent(new Event('app:server-reachable'));
                        }

                        return response;
                    }).catch(function (error) {
                        // فشل على مستوى الشبكة فقط، وليس استجابة HTTP بخطأ.
                        if (sameOrigin && navigator.onLine) {
                            window.dispatchEvent(new Event('app:server-unreachable'));
                        }

                        throw error;
                    });
                };
            }
        }

        document.addEventListener('alpine:init', function () {
            Alpine.data('connectionStatus', function () {
                var hideTimer = null;

                return {
                    state: 'online',
                    visible: false,
                    message: '',

                    init: function () {
                        this.boundOnline = this.onOnline.bind(this);
                        this.boundOffline = this.onOffline.bind(this);
                        this.boundServerDown = this.onServerDown.bind(this);
                        this.boundServerUp = this.onServerUp.bind(this);

                        window.addEventListener('online', this.boundOnline);
                        window.addEventListener('offline', this.boundOffline);
                        window.addEventListener('app:server-unreachable', this.boundServerDown);
                        window.addEventListener('app:server-reachable', this.boundServerUp);

                        // فحص الحالة عند أول تحميل للصفحة.
                        if (typeof navigator.onLine === 'boolean' && !navigator.onLine) {
                            this.show('offline', false);
                        }
                    },

                    destroy: function () {
                        window.removeEventListener('online', this.boundOnline);
                        window.removeEventListener('offline', this.boundOffline);
                        window.removeEventListener('app:server-unreachable', this.boundServerDown);
                        window.removeEventListener('app:server-reachable', this.boundServerUp);
                        clearTimeout(hideTimer);
                    },

                    onOffline: function () {
                        this.show('offline', false);
                    },

                    onOnline: function () {
                        // لا نعرض رسالة الاستعادة إلا إذا كانت الحالة السابقة غير متصلة.
                        if (this.state === 'online') {
                            return;
                        }
                        this.show('online', true);
                    },

                    onServerDown: function () {
                        // عند انقطاع الشبكة يبقى إشعار الشبكة أولى بالعرض.
                        if (!navigator.onLine) {
                            return;
                        }
                        this.show('server', false);
                    },

                    onServerUp: function () {
                        if (this.state === 'server') {
                            this.show('online', true);
                        }
                    },

                    // الرسالة تُقرأ من سمات العنصر وقت العرض، فتبقى بلغة الصفحة الحالية
                    // حتى لو أُعيد استخدام المكوّن بعد التنقل عبر wire:navigate.
                    localizedMessage: function (state) {
                        return (this.$el.dataset && this.$el.dataset[state]) || '';
                    },

                    show: function (state, autoHide) {
                        var self = this;
                        clearTimeout(hideTimer);
                        this.state = state;
                        this.message = this.localizedMessage(state);
                        this.visible = true;

                        if (autoHide) {
                            hideTimer = setTimeout(function () {
                                self.visible = false;
                            }, 3000);
                        }
                    },
                };
            });
        });
    })();
</script>
