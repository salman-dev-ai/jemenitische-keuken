<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\PaymentAttemptStatus;
use App\Models\Payment;
use App\Models\RestaurantSetting;
use App\Services\Payments\PayProService;
use Illuminate\Console\Command;

class SyncPendingPayments extends Command
{
    protected $signature = 'payments:sync-pending';

    protected $description = 'Re-check pending PayPro payments in case a webhook was missed';

    public function handle(PayProService $payments): int
    {
        if (blank(RestaurantSetting::current()->paypro_api_key)) {
            return self::SUCCESS;
        }

        Payment::query()
            ->where('status', PaymentAttemptStatus::PENDING)
            ->whereBetween('created_at', [now()->subDays(3), now()->subMinutes(10)])
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->each(function (Payment $payment) use ($payments): void {
                try {
                    $payments->syncPayment($payment->provider_payment_id);
                } catch (\Throwable $e) {
                    report($e);
                }
            });

        return self::SUCCESS;
    }
}
