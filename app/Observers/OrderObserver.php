<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\NewOrderPlaced;
use App\Observers\Concerns\NotifiesAdmins;
use App\Services\OrderNotificationService;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;

class OrderObserver
{
    use NotifiesAdmins;

    /** لغة نصوص لوحة التحكم (لا تتأثر بلغة الواجهة العامة). */
    private const ADMIN_LOCALE = 'ar';

    /** يُنفَّذ بعد نجاح الـ commit فقط (آمن داخل DB::transaction). */
    public bool $afterCommit = true;

    public function created(Order $order): void
    {
        // الطلب الإلكتروني لا يصل للمطبخ إلا بعد تأكيد الدفع (OrderPaid)
        if ($order->payment_method === 'online') {
            return;
        }

        $this->notifyAdmins(new NewOrderPlaced($order));
    }

    /**
     * 📲 يبني إشعار إرسال للعميل حسب التغيير الحاصل:
     *   1) تغيير حالة الطلب إلى «مكتمل» أو «ملغى».
     *   2) تعليم الطلب كجاهز (Mark as Ready).
     *   3) تعيين/تعديل وقت التجهيز.
     *
     * 🌐 نص الرسالة يُبنى من OrderNotificationService بلغة الطلب المحفوظة.
     */
    public function updated(Order $order): void
    {
        $service = app(OrderService::class);

        if ($this->shouldPromptStatusMessage($order)) {
            $this->promptCustomerWhatsApp(
                $service->customerWhatsAppUrl($order),
                __('messages.order_status.toast_title', [], self::ADMIN_LOCALE),
                __('messages.order_status.toast_body', ['number' => $order->order_number], self::ADMIN_LOCALE),
            );

            return;
        }

        $event = $this->resolveNotificationEvent($order);

        if ($event === null) {
            return;
        }

        $notifier = app(OrderNotificationService::class);
        $payload = $notifier->notificationPayload($order, $event, self::ADMIN_LOCALE);

        // لا رقم صالح ⇒ لا رابط إرسال. أو إشعار مكرّر خلال النافذة ⇒ يُتجاهل.
        if ($payload === null || ! $notifier->shouldNotify($order, $event)) {
            return;
        }

        $this->promptCustomerWhatsApp($payload['url'], $payload['title'], $payload['body']);
    }

    /**
     * 🎯 الحدث المستحق لإشعار العميل: الجاهزية أولاً (أهم)، ثم وقت التجهيز.
     *
     * الجاهزية تُضبط يدوياً فقط بزر «Mark as Ready»، ولا تتحقّق تلقائياً
     * بانتهاء الوقت المقدّر.
     */
    protected function resolveNotificationEvent(Order $order): ?string
    {
        if ($order->wasChanged('ready_at') && $order->ready_at !== null) {
            return OrderNotificationService::EVENT_READY;
        }

        if ($order->wasChanged('estimated_ready_at') && $order->estimated_ready_at !== null) {
            return OrderNotificationService::EVENT_PREP_TIME;
        }

        return null;
    }

    /**
     * 📲 يعرض إشعاراً للمدير يحوي زر إرسال رسالة واتساب للعميل.
     */
    protected function promptCustomerWhatsApp(?string $url, string $title, string $body): void
    {
        if ($url === null) {
            return;
        }

        try {
            FilamentNotification::make()
                ->title($title)
                ->body($body)
                ->icon('lucide-message-circle')
                ->success()
                ->persistent()
                ->actions([
                    Action::make('send_customer_whatsapp')
                        ->label(__('messages.order_status.send_action', [], self::ADMIN_LOCALE))
                        ->url($url)
                        ->openUrlInNewTab()
                        ->button(),
                ])
                ->send();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * هل يجب اقتراح إرسال تحديث للعميل؟ (الحالة صارت مكتملة/ملغاة لتوّها)
     */
    protected function shouldPromptStatusMessage(Order $order): bool
    {
        if (! in_array($order->status, [OrderStatus::COMPLETED, OrderStatus::CANCELLED], true)) {
            return false;
        }

        return $order->wasChanged('status');
    }
}
