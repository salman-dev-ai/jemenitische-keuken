{{--
    بانر تثبيت التطبيق (PWA).
    يظهر فقط عندما يكون التثبيت ممكناً:
      - كروم/إيدج/أندرويد/سطح المكتب: بعد حدث beforeinstallprompt.
      - سفاري على iOS: مع إرشادات الإضافة اليدوية.
    ويُخفى تلقائياً إذا كان التطبيق مثبتاً (وضع standalone) أو أُغلق سابقاً.
--}}
<div
    x-data="{
        visible: false,
        needsIosHelp: false,
        storageKey: 'pwa-install-dismissed',
        init() {
            if (this.isStandalone() || this.wasDismissed()) {
                return;
            }

            if (window.__pwaInstallPrompt) {
                this.visible = true;

                return;
            }

            if (this.isIosSafari()) {
                this.needsIosHelp = true;
                this.visible = true;
            }

            window.addEventListener('pwa-install-available', () => {
                if (!this.isStandalone() && !this.wasDismissed()) {
                    this.needsIosHelp = false;
                    this.visible = true;
                }
            });
        },
        wasDismissed() {
            try { return window.localStorage.getItem(this.storageKey) === '1'; } catch (e) { return false; }
        },
        isStandalone() {
            return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        },
        isIosSafari() {
            const ua = window.navigator.userAgent;
            const isIosDevice = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

            return isIosDevice && !/(CriOS|FxiOS|EdgiOS|OPiOS|Mercury)/.test(ua);
        },
        async install() {
            const promptEvent = window.__pwaInstallPrompt;

            if (!promptEvent) {
                this.needsIosHelp = true;

                return;
            }

            promptEvent.prompt();
            const choice = await promptEvent.userChoice;
            window.__pwaInstallPrompt = null;

            if (choice && choice.outcome === 'accepted') {
                this.persistDismissed();
            }

            this.visible = false;
        },
        dismiss() {
            this.persistDismissed();
            this.visible = false;
        },
        persistDismissed() {
            try { window.localStorage.setItem(this.storageKey, '1'); } catch (e) {}
        },
    }"
    x-cloak
    x-show="visible"
    x-transition:enter="transition duration-300 ease-out"
    x-transition:enter-start="-translate-y-4 opacity-0"
    x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition duration-200 ease-in"
    x-transition:leave-start="translate-y-0 opacity-100"
    x-transition:leave-end="-translate-y-4 opacity-0"
    class="pointer-events-none fixed inset-x-0 top-0 z-[60] flex justify-center px-3 pt-3 sm:px-4"
    role="region"
    aria-label="{{ __('pwa.title') }}">

    <div
        class="pointer-events-auto w-full max-w-md overflow-hidden rounded-2xl border border-[#E07513]/25 bg-white/95 shadow-2xl shadow-black/20 backdrop-blur-md">

        <div class="flex items-center gap-3 p-3">
            <img src="{{ asset('icons/icon-192.png') }}" width="48" height="48" decoding="async"
                alt="{{ __('messages.brand.name') }}"
                class="h-12 w-12 shrink-0 rounded-xl border border-[#E07513]/20 object-cover shadow-sm">

            <div class="min-w-0 flex-1">
                <p class="text-sm font-extrabold leading-tight text-[#2C1810]" x-show="! needsIosHelp">
                    {{ __('pwa.title') }}
                </p>
                <p class="text-sm font-extrabold leading-tight text-[#2C1810]" x-show="needsIosHelp" x-cloak>
                    {{ __('pwa.ios.title') }}
                </p>
                <p class="mt-0.5 text-xs leading-snug text-[#2C1810]/70" x-show="! needsIosHelp">
                    {{ __('pwa.subtitle') }}
                </p>
            </div>

            <button type="button" @click="dismiss()" aria-label="{{ __('pwa.dismiss') }}"
                class="shrink-0 rounded-full p-1.5 text-[#2C1810]/50 transition hover:bg-black/5 hover:text-[#2C1810]">
                @svg('lucide-x', 'h-4 w-4', ['aria-hidden' => 'true'])
            </button>
        </div>

        {{-- زر التثبيت المباشر (كروم/أندرويد/سطح المكتب) --}}
        <div class="px-3 pb-3" x-show="! needsIosHelp">
            <button type="button" @click="install()"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#E07513] to-[#B85709] px-4 py-2.5 text-sm font-extrabold text-white shadow-lg shadow-[#E07513]/25 transition hover:brightness-110 active:scale-[.98]">
                @svg('lucide-download', 'h-4 w-4', ['aria-hidden' => 'true'])
                {{ __('pwa.install') }}
            </button>
        </div>

        {{-- إرشادات التثبيت اليدوي على iOS --}}
        <div class="border-t border-[#E07513]/15 bg-[#FDFBF7] px-3 py-2.5" x-show="needsIosHelp">
            <ol class="space-y-1.5 text-xs text-[#2C1810]/80">
                <li class="flex items-center gap-2">
                    @svg('lucide-share', 'h-4 w-4 shrink-0 text-[#E07513]', ['aria-hidden' => 'true'])
                    <span>{{ __('pwa.ios.step_share') }}</span>
                </li>
                <li class="flex items-center gap-2">
                    @svg('lucide-square-plus', 'h-4 w-4 shrink-0 text-[#E07513]', ['aria-hidden' => 'true'])
                    <span>{{ __('pwa.ios.step_add') }}</span>
                </li>
            </ol>
        </div>
    </div>
</div>
