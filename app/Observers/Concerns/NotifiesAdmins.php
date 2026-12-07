<?php

declare(strict_types=1);

namespace App\Observers\Concerns;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

trait NotifiesAdmins
{
    /** الأدوار التي تستلم التنبيهات. */
    private const NOTIFIED_ROLES = ['super_admin', 'admin'];

    /**
     * يرسل الإشعار لمديري اللوحة، ولا يُفشل العملية الأصلية إن حدث خطأ.
     * يتجاهل الإنشاء اليدوي من مدير مسجّل دخوله.
     */
    protected function notifyAdmins(Notification $notification): void
    {
        try {
            // نتخطى الإشعار فقط إذا أُنشئ السجل من داخل لوحة الإدارة
            // (أدمن ينشئ/يعدّل سجلاً يدوياً). أما طلبات العملاء من الواجهة
            // فيُرسل الإشعار دائماً، حتى لو كان الأدمن هو من يختبرها.
            // ملاحظة: لا يمكن الاعتماد على auth()->user() لأن Filament
            // يستخدم نفس guard الافتراضي للواجهة ولوحة الإدارة.
            if (request()?->is('admin/*')) {
                return;
            }

            // استخدام whereHas بدلاً من role() لأن role() يرمي استثناءً
            // إن كان أي دور من المصفوفة غير موجود في قاعدة البيانات.
            $admins = User::query()
                ->whereHas('roles', fn ($q) => $q->whereIn('name', self::NOTIFIED_ROLES))
                ->get();

            if ($admins->isNotEmpty()) {
                NotificationFacade::send($admins, $notification);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
