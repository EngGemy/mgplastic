<?php

namespace App\Filament\Warehouse\Resources\WarehouseReturnResource\Pages;

use App\Filament\Warehouse\Resources\WarehouseReturnResource as R;
use App\Models\InvoiceReturn;
use App\Support\InvoiceReturnStatus;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewWarehouseReturn extends ViewRecord
{
    protected static string $resource = R::class;

    public function getTitle(): string
    {
        return 'مرتجع '.($this->record->return_number ?: '#'.$this->record->id);
    }

    public function getSubheading(): ?string
    {
        if (R::canDecide($this->record)) {
            return 'هذا المرتجع بانتظار قرارك — راجع البنود ثم اعتمد أو ارفض.';
        }

        if (InvoiceReturnStatus::isPending($this->record->status)) {
            return 'بانتظار قرار '.R::partyName(R::recipientUser($this->record)).' (البائع الأصلي).';
        }

        return null;
    }

    protected function refreshReturnRecord(): void
    {
        $this->record->refresh()->load([
            'items.product.translations',
            'fromUser',
            'toUser',
            'decidedBy',
            'invoice',
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            R::configureApproveAction(Actions\Action::make('approve'))
                ->size('lg')
                ->after(fn () => $this->refreshReturnRecord()),
            R::configureRejectAction(Actions\Action::make('reject'))
                ->outlined()
                ->size('lg')
                ->after(fn () => $this->refreshReturnRecord()),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\ViewEntry::make('hero')
                ->hiddenLabel()
                ->view('filament.warehouse.returns.hero')
                ->columnSpanFull(),

            Infolists\Components\Grid::make(['default' => 1, 'lg' => 3])->schema([
                Infolists\Components\Section::make('بنود المرتجع')
                    ->icon('heroicon-o-cube')
                    ->schema([
                        Infolists\Components\ViewEntry::make('items_table')
                            ->hiddenLabel()
                            ->view('filament.warehouse.returns.items'),
                        Infolists\Components\TextEntry::make('note')
                            ->label('ملاحظات')
                            ->icon('heroicon-m-chat-bubble-left-ellipsis')
                            ->placeholder('لا توجد ملاحظات')
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(['lg' => 2]),

                Infolists\Components\Group::make([
                    Infolists\Components\Section::make('الأطراف')
                        ->icon('heroicon-o-users')
                        ->schema([
                            Infolists\Components\TextEntry::make('from_party')
                                ->label('من (الطالب)')
                                ->state(fn (InvoiceReturn $r) => R::partyName($r->fromUser))
                                ->helperText(fn (InvoiceReturn $r) => R::partyRoleLabel($r->fromUser).($r->fromUser?->phone ? ' · '.$r->fromUser->phone : ''))
                                ->weight('bold')
                                ->icon('heroicon-m-arrow-up-tray'),
                            Infolists\Components\TextEntry::make('to_party')
                                ->label('إلى (المستلم / البائع الأصلي)')
                                ->state(fn (InvoiceReturn $r) => R::partyName(R::recipientUser($r)))
                                ->helperText(fn (InvoiceReturn $r) => R::partyRoleLabel(R::recipientUser($r)).(R::recipientUser($r)?->phone ? ' · '.R::recipientUser($r)->phone : ''))
                                ->weight('bold')
                                ->icon('heroicon-m-arrow-down-tray'),
                        ]),

                    Infolists\Components\Section::make('القرار')
                        ->icon('heroicon-o-shield-check')
                        ->schema([
                            Infolists\Components\TextEntry::make('status')
                                ->label('الحالة')
                                ->formatStateUsing(fn ($state) => InvoiceReturnStatus::label(InvoiceReturnStatus::normalize($state)))
                                ->badge()
                                ->icon(fn ($state) => R::statusIcon($state))
                                ->color(fn ($state) => InvoiceReturnStatus::color(InvoiceReturnStatus::normalize($state))),
                            Infolists\Components\TextEntry::make('decided_by_name')
                                ->label('بواسطة')
                                ->state(fn (InvoiceReturn $r) => $r->decidedBy ? R::partyName($r->decidedBy) : null)
                                ->placeholder('—')
                                ->badge(fn (InvoiceReturn $r) => (bool) ($r->decision_audit['is_admin_override'] ?? false))
                                ->color('warning')
                                ->helperText(fn (InvoiceReturn $r) => ($r->decision_audit['is_admin_override'] ?? false) ? 'قرار إداري (تجاوز)' : null),
                            Infolists\Components\TextEntry::make('decided_at')
                                ->label('تاريخ القرار')
                                ->dateTime('Y/m/d H:i')
                                ->placeholder('لم يُتخذ قرار بعد'),
                        ]),
                ])->columnSpan(['lg' => 1]),
            ])->columnSpanFull(),
        ]);
    }
}
