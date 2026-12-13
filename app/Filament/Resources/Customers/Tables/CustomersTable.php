<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('المعرف')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->weight('semibold'),

                TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('email')
                    ->label('البريد الإلكتروني')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),

                TextColumn::make('city')
                    ->label('المدينة')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                // 🏠 عنوان السكن الافتراضي للعميل
                TextColumn::make('address')
                    ->label('عنوان السكن')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('postal_code')
                    ->label('الرمز البريدي')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                // 📊 عدد الحجوزات للعميل
                TextColumn::make('reservations_count')
                    ->label('عدد الحجوزات')
                    ->counts('reservations')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                // 📊 عدد الطلبات للعميل
                TextColumn::make('orders_count')
                    ->label('عدد الطلبات')
                    ->counts('orders')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color('success'),

                // 📅 تاريخ ووقت آخر طلب (التاريخ والساعة معاً)
                TextColumn::make('last_order_at')
                    ->label('تاريخ ووقت الطلب')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y-m-d')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('deleted_at')
                    ->label('تاريخ الحذف')
                    ->dateTime('Y-m-d')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make()
                    ->label('العملاء المحذوفين'),

                // 🏙️ تصفية حسب المدينة
                SelectFilter::make('city')
                    ->label('تصفية حسب المدينة')
                    ->searchable()
                    ->options(fn (): array => Customer::query()
                        ->whereNotNull('city')
                        ->where('city', '!=', '')
                        ->distinct()
                        ->orderBy('city')
                        ->pluck('city', 'city')
                        ->all()),

                // 🔎 تصفية حسب اسم عميل معين
                Filter::make('name')
                    ->label('اسم العميل')
                    ->schema([
                        TextInput::make('name')
                            ->label('اسم العميل')
                            ->placeholder('اكتب جزءاً من الاسم'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['name'] ?? null, fn (Builder $q, $name): Builder => $q->where('name', 'like', "%{$name}%"))),

                // 📅 تصفية حسب تاريخ الطلب
                Filter::make('order_date')
                    ->label('تاريخ الطلب')
                    ->schema([
                        DatePicker::make('from')->label('من تاريخ'),
                        DatePicker::make('until')->label('إلى تاريخ'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('last_order_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('last_order_at', '<=', $date))),

                // ⏰ تصفية حسب وقت الطلب (الساعة)
                Filter::make('order_time')
                    ->label('وقت الطلب')
                    ->schema([
                        TimePicker::make('from')->label('من الساعة')->seconds(false),
                        TimePicker::make('until')->label('إلى الساعة')->seconds(false),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $time): Builder => $q->whereTime('last_order_at', '>=', $time))
                        ->when($data['until'] ?? null, fn (Builder $q, $time): Builder => $q->whereTime('last_order_at', '<=', $time))),
            ])
            ->recordActions([

                EditAction::make()->label('تعديل'),
                DeleteAction::make()->label('حذف'),
                RestoreAction::make()->label('استعادة'),
                ForceDeleteAction::make()->label('حذف نهائي'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('حذف المحدد'),
                    ForceDeleteBulkAction::make()
                        ->label('حذف نهائي'),
                    RestoreBulkAction::make()
                        ->label('استعادة'),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
