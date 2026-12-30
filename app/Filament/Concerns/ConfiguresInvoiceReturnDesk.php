<?php

namespace App\Filament\Concerns;

use App\Models\InvoiceReturn;
use App\Models\User;
use App\Services\InvoiceReturnService;
use App\Support\InvoiceReturnRouting;
use App\Support\InvoiceReturnStatus;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

trait ConfiguresInvoiceReturnDesk
{
    public static function tierLabel(mixed $tier): string
    {
        return match ((int) $tier) {
            1 => 'مخزن الدعوة → جملة',
            2 => 'جملة → قطاعي',
            3 => 'قطاعي → سباك',
            default => '#'.$tier,
        };
    }

    public static function tierColor(mixed $tier): string
    {
        return match ((int) $tier) {
            1 => 'primary',
            2 => 'info',
            3 => 'gray',
            default => 'gray',
        };
    }

    public static function partyRoleLabel(?User $user): string
    {
        if (! $user) {
            return '—';
        }

        if ($user->isCentralWarehouse()) {
            return 'مخزن الدعوة';
        }

        return match ($user->role) {
            'wholesale_distributor' => 'تاجر جملة',
            'retail_trader' => 'تاجر قطاعي',
            'plumber' => 'سباك',
            'super_admin', 'admin' => 'المصنع',
            default => (string) $user->role,
        };
    }

    public static function partyName(?User $user): string
    {
        return $user ? (trim((string) ($user->brand_name ?: $user->name)) ?: '—') : '—';
    }

    public static function recipientUser(?InvoiceReturn $record): ?User
    {
        return InvoiceReturnRouting::displayRecipient($record);
    }

    protected static function approvedReturnPointsSuffix(InvoiceReturn $return): string
    {
        $moved = (int) data_get($return->decision_audit, 'wallet_points_moved', 0);

        return $moved > 0 ? " ونُقلت {$moved} نقطة للطرف الأعلى" : '';
    }

    public static function canDecide(InvoiceReturn $record): bool
    {
        $user = auth()->user();

        return $user
            && InvoiceReturnStatus::isPending($record->status)
            && app(InvoiceReturnService::class)->actorCanDecide($record, $user);
    }

    /**
     * @return array{needs_action:int, network_pending:int, approved:int, rejected:int, total:int}
     */
    public static function inboxStats(): array
    {
        $userId = (int) auth()->id();
        $base = static::getEloquentQuery();
        $needs = InvoiceReturnRouting::constrainWarehouseNeedsAction(clone $base, $userId)->count();

        return [
            'needs_action' => $needs,
            'network_pending' => (clone $base)
                ->where('status', InvoiceReturnStatus::PENDING)
                ->where(function (Builder $q) use ($userId) {
                    $q->where('to_user_id', '!=', $userId)
                        ->where(function (Builder $inner) {
                            $inner->where('tier', '!=', 1)
                                ->orWhereDoesntHave('toUser', fn (Builder $u) => $u->whereIn('role', ['super_admin', 'admin']));
                        });
                })
                ->count(),
            'approved' => (clone $base)->whereIn('status', InvoiceReturnStatus::settled())->count(),
            'rejected' => (clone $base)->where('status', InvoiceReturnStatus::REJECTED)->count(),
            'total' => (clone $base)->count(),
        ];
    }

    public static function statusIcon(?string $state): string
    {
        return match (InvoiceReturnStatus::normalize($state)) {
            InvoiceReturnStatus::APPROVED => 'heroicon-m-check-badge',
            InvoiceReturnStatus::REJECTED => 'heroicon-m-x-circle',
            default => 'heroicon-m-clock',
        };
    }

    /**
     * @template T of Tables\Actions\Action|Actions\Action
     *
     * @param  T  $action
     * @return T
     */
    public static function configureApproveAction(Tables\Actions\Action|Actions\Action $action): Tables\Actions\Action|Actions\Action
    {
        return $action
            ->label('موافقة')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (InvoiceReturn $record) => static::canDecide($record))
            ->modalHeading('اعتماد المرتجع')
            ->modalDescription('راجع البنود ثم اعتمد. يُرسل إشعار واتساب بشعار MG للطرفين بعد الموافقة.')
            ->modalIcon('heroicon-o-check-badge')
            ->modalIconColor('success')
            ->modalWidth(MaxWidth::TwoExtraLarge)
            ->modalContent(fn (InvoiceReturn $record) => view('filament.warehouse.returns.decision-card', [
                'record' => $record,
                'mode' => 'approve',
            ]))
            ->form([
                Forms\Components\Textarea::make('note')
                    ->label('ملاحظة الاعتماد (اختياري)')
                    ->placeholder('مثال: تم فحص البضاعة واستلامها بحالة جيدة')
                    ->rows(2)
                    ->maxLength(500),
            ])
            ->modalSubmitActionLabel('اعتماد المرتجع')
            ->modalCancelActionLabel('إلغاء')
            ->action(function (InvoiceReturn $record, array $data) {
                static::decide($record, 'approve', $data['note'] ?? null);
            });
    }

    /**
     * @template T of Tables\Actions\Action|Actions\Action
     *
     * @param  T  $action
     * @return T
     */
    public static function configureRejectAction(Tables\Actions\Action|Actions\Action $action): Tables\Actions\Action|Actions\Action
    {
        return $action
            ->label('رفض')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (InvoiceReturn $record) => static::canDecide($record))
            ->modalHeading('رفض المرتجع')
            ->modalDescription('الرفض لا يغيّر المخزون. السبب يصل للطالب مع إشعار واتساب.')
            ->modalIcon('heroicon-o-x-circle')
            ->modalIconColor('danger')
            ->modalWidth(MaxWidth::TwoExtraLarge)
            ->modalContent(fn (InvoiceReturn $record) => view('filament.warehouse.returns.decision-card', [
                'record' => $record,
                'mode' => 'reject',
            ]))
            ->form([
                Forms\Components\Textarea::make('reason')
                    ->label('سبب الرفض')
                    ->placeholder('اكتب سبباً واضحاً — يصل للطالب في الإشعار')
                    ->required()
                    ->rows(2)
                    ->maxLength(500),
            ])
            ->modalSubmitActionLabel('تأكيد الرفض')
            ->modalCancelActionLabel('إلغاء')
            ->action(function (InvoiceReturn $record, array $data) {
                static::decide($record, 'reject', $data['reason'] ?? null);
            });
    }

    protected static function decide(InvoiceReturn $record, string $decision, ?string $note): bool
    {
        $note = filled($note) ? trim($note) : null;
        $service = app(InvoiceReturnService::class);

        try {
            $fresh = $decision === 'approve'
                ? $service->approve($record, auth()->user(), $note)
                : $service->reject($record, auth()->user(), $note);
        } catch (\DomainException $e) {
            Notification::make()
                ->danger()
                ->title($decision === 'approve' ? 'تعذّر اعتماد المرتجع' : 'تعذّر رفض المرتجع')
                ->body($e->getMessage())
                ->persistent()
                ->send();

            return false;
        }

        $record->refresh();
        $number = $fresh->return_number ?: '#'.$fresh->id;
        $approved = $decision === 'approve';

        Notification::make()
            ->status($approved ? 'success' : 'warning')
            ->icon($approved ? 'heroicon-o-check-badge' : 'heroicon-o-x-circle')
            ->title($approved ? "تم اعتماد المرتجع {$number}" : "تم رفض المرتجع {$number}")
            ->body($approved
                ? "أُعيدت {$fresh->total_quantity} وحدة للمخزون".static::approvedReturnPointsSuffix($fresh).' وأُرسل إشعار واتساب بشعار MG للطرفين.'
                : 'أُرسل إشعار واتساب بالرفض والسبب للطرفين.')
            ->send();

        if ($fresh->fromUser) {
            try {
                Notification::make()
                    ->status($approved ? 'success' : 'danger')
                    ->title($approved ? "تم قبول مرتجعك {$number}" : "تم رفض مرتجعك {$number}")
                    ->body($approved
                        ? 'اعتمد '.static::partyName(auth()->user())." المرتجع — {$fresh->total_quantity} وحدة."
                        : 'السبب: '.($note ?: '—'))
                    ->sendToDatabase($fresh->fromUser);
            } catch (\Throwable) {
                // WhatsApp alert from the observer still covers the requester.
            }
        }

        return true;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('return_number')
                    ->label('رقم المرتجع')
                    ->searchable()
                    ->weight(FontWeight::Black)
                    ->color('danger')
                    ->icon('heroicon-m-arrow-uturn-left')
                    ->copyable()
                    ->copyMessage('تم نسخ رقم المرتجع')
                    ->description(fn (InvoiceReturn $r) => $r->invoice?->number ? 'فاتورة '.$r->invoice->number : null),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->formatStateUsing(fn ($state) => InvoiceReturnStatus::label(InvoiceReturnStatus::normalize($state)))
                    ->badge()
                    ->icon(fn ($state) => static::statusIcon($state))
                    ->color(fn ($state) => InvoiceReturnStatus::color(InvoiceReturnStatus::normalize($state)))
                    ->description(fn (InvoiceReturn $r) => InvoiceReturnStatus::isPending($r->status) && ! static::canDecide($r)
                        ? 'بانتظار '.static::partyName(static::recipientUser($r))
                        : (static::canDecide($r) ? 'جاهز لقرارك' : null)),
                Tables\Columns\TextColumn::make('tier')
                    ->label('المسار')
                    ->formatStateUsing(fn ($state) => static::tierLabel($state))
                    ->badge()
                    ->color(fn ($state) => static::tierColor($state)),
                Tables\Columns\TextColumn::make('fromUser.brand_name')
                    ->label('من (الطالب)')
                    ->state(fn (InvoiceReturn $r) => static::partyName($r->fromUser))
                    ->description(fn (InvoiceReturn $r) => static::partyRoleLabel($r->fromUser))
                    ->weight(FontWeight::Bold)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas(
                        'fromUser',
                        fn (Builder $u) => $u->where('name', 'like', "%{$search}%")->orWhere('brand_name', 'like', "%{$search}%")
                    )),
                Tables\Columns\TextColumn::make('toUser.brand_name')
                    ->label('إلى (المستلم)')
                    ->state(fn (InvoiceReturn $r) => static::partyName(static::recipientUser($r)))
                    ->description(fn (InvoiceReturn $r) => static::partyRoleLabel(static::recipientUser($r)))
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas(
                        'toUser',
                        fn (Builder $u) => $u->where('name', 'like', "%{$search}%")->orWhere('brand_name', 'like', "%{$search}%")
                    )),
                Tables\Columns\TextColumn::make('total_quantity')
                    ->label('الكمية')
                    ->numeric()
                    ->badge()
                    ->color('gray')
                    ->suffix(' وحدة')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_points')
                    ->label('النقاط')
                    ->numeric()
                    ->badge()
                    ->color(fn ($state) => (int) $state > 0 ? 'warning' : 'gray')
                    ->icon('heroicon-m-star')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الطلب')
                    ->dateTime('Y/m/d H:i')
                    ->description(fn (InvoiceReturn $r) => $r->created_at?->locale('ar')->diffForHumans())
                    ->sortable(),
                Tables\Columns\TextColumn::make('decided_at')
                    ->label('تاريخ القرار')
                    ->dateTime('Y/m/d H:i')
                    ->description(fn (InvoiceReturn $r) => $r->decidedBy ? 'بواسطة '.static::partyName($r->decidedBy) : null)
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->striped()
            ->poll('60s')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->extremePaginationLinks()
            ->persistSearchInSession()
            ->persistFiltersInSession()
            ->persistSortInSession()
            ->deferFilters()
            ->searchPlaceholder('ابحث برقم المرتجع أو اسم الطرف…')
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->recordUrl(fn (InvoiceReturn $record) => static::getUrl('view', ['record' => $record]))
            ->recordClasses(fn (InvoiceReturn $record) => static::canDecide($record) ? 'wr-row-needs-action' : null)
            ->emptyStateIcon('heroicon-o-arrow-uturn-left')
            ->emptyStateHeading('لا توجد مرتجعات هنا')
            ->emptyStateDescription('عند طلب أي مرتجع من الشبكة سيظهر هنا للمراجعة والاعتماد.')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options([
                        InvoiceReturnStatus::PENDING => 'بانتظار الموافقة',
                        InvoiceReturnStatus::APPROVED => 'مقبول',
                        InvoiceReturnStatus::REJECTED => 'مرفوض',
                    ]),
                Tables\Filters\SelectFilter::make('tier')
                    ->label('المسار')
                    ->options([1 => static::tierLabel(1), 2 => static::tierLabel(2), 3 => static::tierLabel(3)]),
                Tables\Filters\Filter::make('created_at')
                    ->label('الفترة')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('من تاريخ'),
                        Forms\Components\DatePicker::make('until')->label('إلى تاريخ'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d)))
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['from'] ?? null) ? 'من '.$data['from'] : null,
                        ($data['until'] ?? null) ? 'إلى '.$data['until'] : null,
                    ])),
            ])
            ->filtersFormColumns(3)
            ->actions([
                static::configureApproveAction(Tables\Actions\Action::make('approve'))->button()->size('sm'),
                static::configureRejectAction(Tables\Actions\Action::make('reject'))->button()->outlined()->size('sm'),
                Tables\Actions\ViewAction::make()->label('تفاصيل')->iconButton()->tooltip('تفاصيل المرتجع'),
            ], position: Tables\Enums\ActionsPosition::BeforeColumns)
            ->bulkActions([
                Tables\Actions\BulkAction::make('approve_selected')
                    ->label('اعتماد المحدد')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('اعتماد المرتجعات المحددة')
                    ->modalDescription('سيتم اعتماد المرتجعات المعلّقة التي يمكنك البت فيها فقط، ويُرسل إشعار واتساب بشعار MG لكل طرف.')
                    ->modalIcon('heroicon-o-check-badge')
                    ->modalIconColor('success')
                    ->modalContent(fn () => view('filament.warehouse.returns.bulk-approve-card'))
                    ->modalSubmitActionLabel('اعتماد المحدد')
                    ->modalCancelActionLabel('إلغاء')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records) {
                        $ok = 0;
                        $skipped = 0;
                        $service = app(InvoiceReturnService::class);

                        foreach ($records as $record) {
                            if (! static::canDecide($record)) {
                                $skipped++;

                                continue;
                            }

                            try {
                                $fresh = $service->approve($record, auth()->user());
                                $ok++;

                                if ($fresh->fromUser) {
                                    try {
                                        Notification::make()
                                            ->success()
                                            ->title('تم قبول مرتجعك '.($fresh->return_number ?: '#'.$fresh->id))
                                            ->body('اعتمد '.static::partyName(auth()->user()).' المرتجع — '.$fresh->total_quantity.' وحدة.')
                                            ->sendToDatabase($fresh->fromUser);
                                    } catch (\Throwable) {
                                        // WhatsApp alert from the observer still covers the requester.
                                    }
                                }
                            } catch (\DomainException) {
                                $skipped++;
                            }
                        }

                        Notification::make()
                            ->status($ok > 0 ? 'success' : 'warning')
                            ->icon('heroicon-o-check-badge')
                            ->title("تم اعتماد {$ok} مرتجع")
                            ->body($ok > 0
                                ? 'أُرسل إشعار واتساب بشعار MG للأطراف المعنية.'.($skipped > 0 ? " تم تخطي {$skipped}." : '')
                                : ($skipped > 0 ? "تم تخطي {$skipped} (ليست بانتظار قرارك أو تعذّر اعتمادها)." : null))
                            ->send();
                    }),
            ]);
    }

    /**
     * @return array<int|string, string>
     */
    public static function returnDeskEagerLoads(): array
    {
        return [
            'items.product.translations',
            'fromUser:id,name,brand_name,role,phone,is_central_warehouse',
            'toUser:id,name,brand_name,role,phone,is_central_warehouse',
            'decidedBy:id,name,brand_name,role',
            'invoice:id,number',
        ];
    }
}
