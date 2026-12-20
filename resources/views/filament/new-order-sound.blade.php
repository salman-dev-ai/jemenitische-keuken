{{--
    ═══════════════════════════════════════════════════════════════════════════
    📄 تنبيه صوتي لوصول طلب جديد — لوحة التحكم
    ═══════════════════════════════════════════════════════════════════════════
    يستعلم دورياً عن عدد إشعارات الطلبات/الحجوزات الجديدة غير المقروءة، ويشغّل
    النغمة في وضع تكرار (loop) عند زيادة العدد — وتستمر بالرنين حتى يُسكِتها
    المدير يدوياً عبر زر «إسكات».

    ما الجديد في هذه النسخة:
    • خط الأساس للعدد محفوظ في localStorage، فلا يضيع طلب وصل أثناء التنقل/التحديث.
    • لو المتصفح منع التشغيل (بعد إعادة تحميل الصفحة) يتحول الزر إلى
      «اضغط لتفعيل الصوت» بدل ما يبقى الصوت ساكتاً بدون تفسير.
    • أي تفاعل (نقر، لمس، لوحة مفاتيح) يستأنف الرنين تلقائياً.
    • حارس (watchdog) يعيد التشغيل لو توقف الصوت والمنبه ما زال فعّالاً.
    • مزامنة بين التبويبات: الإسكات في تبويب يُسكت البقية.
    • مؤقت داخل Web Worker لا يتباطأ في التبويب الخلفي (مع بديل setInterval).
    • حماية من تكرار التهيئة (مثلاً مع wire:navigate / وضع SPA).
    • اختياري: لو أرجعت نقطة النهاية الحقل latest_at (آخر إشعار غير مقروء)
      يُكتشف الطلب الجديد حتى لو بقي العدد ثابتاً.

    • يعتمد على نقطة نهاية محمية بجلسة المدير:
      filament.admin.notifications.unread-orders-count

    ⚠️ المتصفحات تمنع التشغيل التلقائي قبل أول تفاعل — نُجهّز الصوت عند أول نقرة
    لكن بصمت تام (muted) لئلا يصدر أي نغمة أثناء التفعيل.
    ═══════════════════════════════════════════════════════════════════════════
--}}
<audio id="fi-new-order-sound" src="{{ asset('sounds/new-order.wav') }}" preload="auto" loop></audio>

<button id="fi-new-order-silence" type="button" hidden>
    إسكات التنبيه الصوتي
</button>

<style>
    #fi-new-order-silence {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 1rem;
        margin-inline: auto;
        width: max-content;
        z-index: 9999;
        padding: 0.75rem 1.5rem;
        border: 0;
        border-radius: 9999px;
        background: #dc2626;
        color: #fff;
        font-weight: 700;
        font-size: 0.95rem;
        cursor: pointer;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
        animation: fi-new-order-pulse 1.2s ease-in-out infinite;
    }

    /* الصوت محجوب من المتصفح: نغيّر اللون ليلفت الانتباه أكثر. */
    #fi-new-order-silence[data-state="blocked"] {
        background: #d97706;
    }

    /* الضغط على [hidden] من CSS يتغلب على display في القاعدة أعلاه. */
    #fi-new-order-silence[hidden] {
        display: none;
    }

    @keyframes fi-new-order-pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }
</style>

<script>
    (function () {
        // يمنع تكرار التهيئة (وضع SPA / wire:navigate يعيد تنفيذ السكربت)
        if (window.__fiNewOrderAlarm) {
            window.__fiNewOrderAlarm.rebind();
            return;
        }

        const endpoint = @json(route('filament.admin.notifications.unread-orders-count'));
        const storageKey = 'fi_new_order_alarm_active';
        const countKey = 'fi_new_order_last_count';
        const latestKey = 'fi_new_order_last_latest_at';
        const silenceLabel = 'إسكات التنبيه الصوتي';
        const unlockLabel = '🔔 اضغط لتفعيل الصوت';

        let audio = null;
        let silenceButton = null;
        let blocked = false;          // المتصفح رفض التشغيل
        let checking = false;         // يمنع تداخل الطلبات
        let memoryCount = null;       // بديل إن كان localStorage محجوباً
        let memoryLatest = null;
        let primePromise = null;
        let tickCount = 0;

        // ───────────── تخزين آمن ─────────────
        const readStore = (key) => {
            try {
                return localStorage.getItem(key);
            } catch (error) {
                return null;
            }
        };

        const writeStore = (key, value) => {
            try {
                if (value === null) {
                    localStorage.removeItem(key);
                } else {
                    localStorage.setItem(key, value);
                }
            } catch (error) {
                // تجاهل حجب التخزين (وضع التصفح الخاص)
            }
        };

        const isAlarmActive = () => readStore(storageKey) === '1';
        const persistAlarm = (active) => writeStore(storageKey, active ? '1' : null);

        // ───────────── الواجهة ─────────────
        const syncUi = () => {
            if (!silenceButton) {
                return;
            }

            const active = isAlarmActive();

            silenceButton.hidden = !active;

            if (active && blocked) {
                silenceButton.textContent = unlockLabel;
                silenceButton.dataset.state = 'blocked';
            } else {
                silenceButton.textContent = silenceLabel;
                delete silenceButton.dataset.state;
            }
        };

        const setBlocked = (value) => {
            if (blocked !== value) {
                blocked = value;
                syncUi();
            }
        };

        // ───────────── الصوت ─────────────
        // تشغيل النغمة بلا كتم — قد يفشل قبل أول تفاعل من المدير، فنعرض زر التفعيل.
        const playAlarm = () => {
            if (!audio) {
                return;
            }

            try {
                audio.muted = false;
                audio.loop = true;

                const promise = audio.play();

                if (promise !== undefined) {
                    promise.then(() => setBlocked(false)).catch(() => setBlocked(true));
                } else {
                    setBlocked(false);
                }
            } catch (error) {
                setBlocked(true);
            }
        };

        const pauseAudio = () => {
            if (!audio) {
                return;
            }

            try {
                audio.pause();
                audio.currentTime = 0;
            } catch (error) {
                // تجاهل
            }
        };

        // بدء المنبه: يُحفظ كحالة نشطة ويظهر زر الإسكات، ويستمر الرنين (loop) حتى الإسكات.
        const startAlarm = () => {
            persistAlarm(true);
            syncUi();

            if (audio) {
                audio.muted = false;

                if (audio.paused) {
                    try {
                        audio.currentTime = 0;
                    } catch (error) {
                        // تجاهل
                    }

                    playAlarm();
                }
            }
        };

        // إسكات المنبه يدوياً بواسطة مدير المطعم.
        const stopAlarm = () => {
            persistAlarm(false);
            blocked = false;
            pauseAudio();
            syncUi();
        };

        const onSilenceClick = () => {
            // إن كان الصوت محجوباً/متوقفاً والمنبه فعّال: النقرة تفعّل الصوت ولا تُسكته.
            if (isAlarmActive() && (blocked || (audio && audio.paused))) {
                playAlarm();

                return;
            }

            stopAlarm();
        };

        // تفعيل عنصر الصوت عند أول تفاعل — بصمت تام (muted) ثم إلغاء الكتم.
        const primeAudio = () => {
            if (primePromise !== null || !audio) {
                return primePromise ?? Promise.resolve();
            }

            audio.muted = true;

            let promise;

            try {
                promise = audio.play();
            } catch (error) {
                audio.muted = false;

                return Promise.resolve();
            }

            primePromise = (promise !== undefined ? promise : Promise.resolve())
                .then(() => {
                    // لو بدأ المنبه أثناء التفعيل لا نوقفه.
                    if (!isAlarmActive()) {
                        audio.pause();
                        audio.currentTime = 0;
                    }

                    audio.muted = false;
                })
                .catch(() => {
                    audio.muted = false;
                    primePromise = null; // أعد المحاولة في التفاعل التالي
                });

            return primePromise;
        };

        const onUserGesture = (event) => {
            // النقر على الزر له معالج خاص به (تفعيل أو إسكات).
            if (silenceButton && event.target instanceof Node && silenceButton.contains(event.target)) {
                return;
            }

            if (isAlarmActive()) {
                if (audio && audio.paused) {
                    playAlarm();
                }

                return;
            }

            primeAudio();
        };

        // ───────────── ربط عناصر الصفحة (يُعاد بعد كل تنقل SPA) ─────────────
        const rebind = () => {
            audio = document.getElementById('fi-new-order-sound');
            silenceButton = document.getElementById('fi-new-order-silence');

            if (!audio || !silenceButton) {
                return;
            }

            if (!silenceButton.dataset.bound) {
                silenceButton.addEventListener('click', onSilenceClick);
                silenceButton.dataset.bound = '1';
            }

            primePromise = null;
            syncUi();

            if (isAlarmActive() && audio.paused) {
                playAlarm();
            }
        };

        ['pointerdown', 'keydown', 'touchstart', 'click'].forEach((eventName) => {
            window.addEventListener(eventName, onUserGesture, { passive: true, capture: true });
        });

        // مزامنة التبويبات: الإسكات/البدء في تبويب ينعكس على البقية.
        window.addEventListener('storage', (event) => {
            if (event.key !== null && event.key !== storageKey) {
                return;
            }

            syncUi();

            if (isAlarmActive()) {
                if (audio && audio.paused) {
                    playAlarm();
                }
            } else {
                blocked = false;
                pauseAudio();
                syncUi();
            }
        });

        document.addEventListener('livewire:navigated', rebind);

        // ───────────── الاستعلام الدوري ─────────────
        const readBaseline = () => {
            const stored = readStore(countKey);
            const count = stored !== null ? Number(stored) : memoryCount;
            const latest = readStore(latestKey) ?? memoryLatest;

            return {
                count: Number.isFinite(count) ? count : null,
                latest: latest !== null && latest !== undefined ? Number(latest) : null,
            };
        };

        const saveBaseline = (count, latest) => {
            memoryCount = count;
            writeStore(countKey, String(count));

            if (latest !== null) {
                memoryLatest = latest;
                writeStore(latestKey, String(latest));
            }
        };

        const checkUnreadOrders = async () => {
            if (checking) {
                return;
            }

            checking = true;

            try {
                const response = await fetch(endpoint, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                const count = Number(data.count ?? 0);

                if (!Number.isFinite(count)) {
                    return;
                }

                // اختياري: وقت آخر إشعار غير مقروء (يكشف وصول طلب جديد مع بقاء العدد ثابتاً).
                const latestRaw = data.latest_at ?? null;
                const latestParsed = latestRaw !== null ? Date.parse(latestRaw) : NaN;
                const latest = Number.isFinite(latestParsed) ? latestParsed : null;

                const baseline = readBaseline();

                // أول قراءة صحيحة على الإطلاق تُعتمد كخط أساس ولا تُصدر صوتاً.
                if (baseline.count !== null) {
                    const countIncreased = count > baseline.count;
                    const newerNotification = latest !== null && baseline.latest !== null && latest > baseline.latest;

                    if (countIncreased || newerNotification) {
                        startAlarm();
                    }
                }

                saveBaseline(count, latest);
            } catch (error) {
                // تجاهل أخطاء الشبكة المؤقتة
            } finally {
                checking = false;
            }
        };

        // حارس: لو المنبه فعّال والصوت متوقف لأي سبب، أعد التشغيل.
        const watchdog = () => {
            if (audio && isAlarmActive() && audio.paused) {
                playAlarm();
            }
        };

        const onTick = () => {
            tickCount++;
            watchdog();

            if (tickCount % 5 === 0) {
                checkUnreadOrders();
            }
        };

        // مؤقت داخل Worker: لا يتباطأ في التبويبات الخلفية كما يحدث مع setInterval.
        const startTicker = () => {
            try {
                const source = 'setInterval(function(){postMessage(0)},1000)';
                const url = URL.createObjectURL(new Blob([source], { type: 'text/javascript' }));
                const worker = new Worker(url);

                worker.onmessage = onTick;
                worker.onerror = () => {
                    worker.terminate();
                    setInterval(onTick, 1000);
                };

                return;
            } catch (error) {
                // CSP أو متصفح لا يدعم Worker من Blob
            }

            setInterval(onTick, 1000);
        };

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                checkUnreadOrders();
                watchdog();
            }
        });

        window.__fiNewOrderAlarm = { rebind };

        // عند التحميل: إن كان المنبه قد بدأ ولم يُسكَت بعد، استأنف الرنين.
        rebind();

        if (isAlarmActive()) {
            startAlarm();
        }

        checkUnreadOrders();
        startTicker();
    })();
</script>