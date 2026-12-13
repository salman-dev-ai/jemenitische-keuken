{{--
    ═══════════════════════════════════════════════════════════════════════════
    📄 تنبيه صوتي لوصول طلب جديد — لوحة التحكم
    ═══════════════════════════════════════════════════════════════════════════
    يستعلم دورياً عن عدد إشعارات الطلبات الجديدة غير المقروءة، ويشغّل نغمة
    قصيرة عند زيادة العدد. يعتمد على نقطة نهاية محمية بجلسة المدير:
    filament.admin.notifications.unread-orders-count

    ⚠️ المتصفحات تمنع التشغيل التلقائي قبل أول تفاعل — نُجهّز الصوت عند أول نقرة.
    ═══════════════════════════════════════════════════════════════════════════
--}}
<audio id="fi-new-order-sound" src="{{ asset('sounds/new-order.wav') }}" preload="auto"></audio>

<script>
    (function () {
        const audio = document.getElementById('fi-new-order-sound');

        if (!audio) {
            return;
        }

        const endpoint = @json(route('filament.admin.notifications.unread-orders-count'));
        const pollInterval = 5000;
        let lastCount = null;

        const playSound = () => {
            try {
                audio.currentTime = 0;
                audio.play().catch(() => {});
            } catch (error) {
                // تجاهل حجب المتصفح للتشغيل التلقائي
            }
        };

        const checkUnreadOrders = async () => {
            try {
                const response = await fetch(endpoint, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                const count = Number(data.count ?? 0);

                if (lastCount !== null && count > lastCount) {
                    playSound();
                }

                lastCount = count;
            } catch (error) {
                // تجاهل أخطاء الشبكة المؤقتة
            }
        };

        // تفعيل الصوت عند أول تفاعل من المدير (سياسة التشغيل التلقائي)
        window.addEventListener('pointerdown', () => {
            const promise = audio.play();

            if (promise !== undefined) {
                promise.then(() => {
                    audio.pause();
                    audio.currentTime = 0;
                }).catch(() => {});
            }
        }, { once: true });

        checkUnreadOrders();
        setInterval(checkUnreadOrders, pollInterval);
    })();
</script>
