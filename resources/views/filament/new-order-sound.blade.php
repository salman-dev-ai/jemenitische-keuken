{{--
    ═══════════════════════════════════════════════════════════════════════════
    📄 تنبيه صوتي لوصول طلب جديد — لوحة التحكم
    ═══════════════════════════════════════════════════════════════════════════
    يستعلم دورياً عن عدد إشعارات الطلبات الجديدة غير المقروءة، ويشغّل نغمة
    قصيرة عند زيادة العدد. يعتمد على نقطة نهاية محمية بجلسة المدير:
    filament.admin.notifications.unread-orders-count

    ⚠️ المتصفحات تمنع التشغيل التلقائي قبل أول تفاعل — نُجهّز الصوت عند أول نقرة
    لكن بصمت تام (muted) لئلا يصدر أي نغمة أثناء التفعيل.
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
                // نُلغي الكتم قبل التشغيل الفعلي فقط، فلا تصدر نغمة أثناء تفعيل المتصفح.
                audio.muted = false;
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

                // نُشغّل النغمة فقط عند زيادة حقيقية في العدد (وصول طلب/حجز جديد فعلاً).
                // أول قراءة صحيحة تُعتمد كخط أساس ولا تُصدر صوتاً.
                if (Number.isFinite(count) && lastCount !== null && count > lastCount) {
                    playSound();
                }

                lastCount = count;
            } catch (error) {
                // تجاهل أخطاء الشبكة المؤقتة
            }
        };

        // تفعيل عنصر الصوت عند أول تفاعل من المدير — بصمت تام (muted).
        // سياسة التشغيل التلقائي تسمح بتشغيل الصوت المكتوم دون نغمة مسموعة،
        // ثم نُلغي الكتم عند الحاجة فقط.
        window.addEventListener('pointerdown', () => {
            try {
                audio.muted = true;

                const promise = audio.play();

                if (promise !== undefined) {
                    promise.then(() => {
                        audio.pause();
                        audio.currentTime = 0;
                        audio.muted = false;
                    }).catch(() => {
                        audio.muted = false;
                    });
                } else {
                    audio.pause();
                    audio.currentTime = 0;
                    audio.muted = false;
                }
            } catch (error) {
                audio.muted = false;
            }
        }, { once: true });

        checkUnreadOrders();
        setInterval(checkUnreadOrders, pollInterval);
    })();
</script>
