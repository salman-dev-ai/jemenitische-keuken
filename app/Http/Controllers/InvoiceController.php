<?php

declare(strict_types=1);

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 📄 المسار: app/Http/Controllers/InvoiceController.php
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * 🎯 الغرض:
 *    عرض فاتورة قابلة للطباعة لطلب أو حجز في صفحة مستقلة نظيفة.
 *
 * 🖨️ آلية الطباعة:
 *    الصفحة تعرض الفاتورة بالهولندية ثم تُشغّل نافذة طباعة المتصفح تلقائياً،
 *    فتُطبع على أي طابعة مربوطة بالكمبيوتر دون أي مكتبة إضافية.
 *
 * 🔐 الأمان:
 *    المسارات مسجّلة داخل لوحة التحكم وموضوعة خلف مصادقة المدير.
 *
 * 🕒 آخر تحديث: 2026-12-13
 * ═══════════════════════════════════════════════════════════════════════════
 */

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Reservation;
use App\Models\RestaurantSetting;
use Illuminate\Contracts\View\View;

class InvoiceController extends Controller
{
    /**
     * 🖨️ فاتورة طلب.
     */
    public function order(Order $order): View
    {
        // الفاتورة بالهولندية دائماً — لتُقرأ أسماء الأطباق المترجمة بها.
        app()->setLocale('nl');

        $order->loadMissing(['items.menuItem', 'reservation']);

        return view('invoices.order', [
            'order' => $order,
            'settings' => RestaurantSetting::current(),
        ]);
    }

    /**
     * 🖨️ فاتورة/تأكيد حجز (يعرض الطلب المسبق المرتبط إن وُجد).
     */
    public function reservation(Reservation $reservation): View
    {
        app()->setLocale('nl');

        $reservation->loadMissing(['preorder.items.menuItem']);

        return view('invoices.reservation', [
            'reservation' => $reservation,
            'preorder' => $reservation->preorder,
            'settings' => RestaurantSetting::current(),
        ]);
    }
}
