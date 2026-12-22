<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderNotificationService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Utilities\Get;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // 🖨️ طباعة فاتورة الطلب (الهولندية) — تُفتح في تبويب جديد
            Action::make('print_invoice')
                ->label('طباعة الفاتورة')
                ->icon('lucide-printer')
                ->color('gray')
                ->url(fn (Order $record): string => route('filament.admin.invoices.order', $record))
                ->openUrlInNewTab(),

            Action::make('complete')
                ->label('إكتمل')
                ->icon('lucide-check')
                ->color('success')
                ->hidden(fn (Order $record) => $record->status === OrderStatus::COMPLETED)
                ->action(function (Order $record): void {
                    $data = ['status' => OrderStatus::COMPLETED];

                    // الطلب الإلكتروني تحدده PayPro وحدها. النقدي فقط يُعلَّم مدفوعاً يدوياً
                    if (! $record->payments()->exists() && $record->payment_status !== 'refunded') {
                        $data['payment_status'] = 'paid';
                    }

                    $record->update($data);
                }),

            // ⏱️ تحديد/تعديل وقت التجهيز (30 / 60 / مخصص) — يحفظ ووقت الجاهزية المتوقع
            Action::make('set_prep_time')
                ->label('وقت التجهيز')
                ->icon('lucide-timer')
                ->color('warning')
                ->fillForm(fn (Order $record): array => [
                    'preset' => in_array($record->prep_minutes, [30, 60], true)
                        ? (string) $record->prep_minutes
                        : ($record->prep_minutes !== null ? 'custom' : '30'),
                    'custom_minutes' => in_array($record->prep_minutes, [30, 60], true)
                        ? null
                        : $record->prep_minutes,
                ])
                ->schema([
                    Select::make('preset')
                        ->label('مدة التجهيز')
                        ->options([
                            '30' => '30 دقيقة',
                            '60' => '60 دقيقة',
                            'custom' => 'وقت مخصص (بالدقائق)',
                        ])
                        ->default('30')
                        ->native(false)
                        ->required()
                        ->live(),

                    TextInput::make('custom_minutes')
                        ->label('عدد الدقائق')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(600)
                        ->visible(fn (Get $get): bool => $get('preset') === 'custom')
                        ->required(fn (Get $get): bool => $get('preset') === 'custom'),
                ])
                ->action(function (Order $record, array $data): void {
                    $minutes = $data['preset'] === 'custom'
                        ? (int) $data['custom_minutes']
                        : (int) $data['preset'];

                    // الحفظ يُطلق OrderObserver::updated → إشعار واتساب للمدير
                    $record->update([
                        'prep_minutes' => $minutes,
                        'estimated_ready_at' => now()->addMinutes($minutes),
                    ]);
                }),

            // ✅ إبلاغ العميل أن الطلب أصبح جاهزاً فعلياً (لا يحدث تلقائياً)
            Action::make('mark_as_ready')
                ->label('طلب جاهز (Mark as Ready)')
                ->icon('lucide-bell-ring')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (?Order $record): bool => $record !== null
                    && $record->ready_at === null
                    && ! in_array($record->status, [OrderStatus::COMPLETED, OrderStatus::CANCELLED], true)
                    && app(OrderNotificationService::class)->whatsAppUrl($record, OrderNotificationService::EVENT_READY) !== null)
                ->action(function (Order $record): void {
                    $record->update(['ready_at' => now()]);
                }),

            DeleteAction::make(),
        ];
    }
}
