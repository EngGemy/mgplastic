<?php

namespace App\Filament\Support;

use App\Models\User;
use App\Services\UserPurgeService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Illuminate\Support\Collection;

class UserPurgeActions
{
    public static function tableAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('purgeUser')
            ->label('مسح تام')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->visible(fn (User $record) => app(UserPurgeService::class)->canPurge($record))
            ->requiresConfirmation()
            ->modalHeading('مسح تام للمستخدم')
            ->modalDescription('سيتم حذف الحساب وكل بياناته نهائيًا: النقاط، المحفظة، المشتريات، المبيعات، الطلبات، المتجر، والجلسات. لا يمكن التراجع.')
            ->modalSubmitActionLabel('مسح تام الآن')
            ->form(self::confirmFields())
            ->action(function (User $record): void {
                $result = app(UserPurgeService::class)->purge([$record]);
                self::notify($result['deleted'], $result['skipped']);
            });
    }

    public static function bulkAction(): Tables\Actions\BulkAction
    {
        return Tables\Actions\BulkAction::make('purgeSelectedUsers')
            ->label('مسح تام للمحدد')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->visible(fn () => auth()->user()?->isSuperAdmin() ?? false)
            ->requiresConfirmation()
            ->modalHeading('مسح تام للمستخدمين المحددين')
            ->modalDescription('سيتم حذف الحسابات المحددة وكل بياناتها نهائيًا: النقاط، المحافظ، المشتريات، المبيعات، الطلبات، والمتاجر. حساب السوبر أدمن والحساب الحالي لن يُمسحا.')
            ->modalSubmitActionLabel('مسح تام الآن')
            ->deselectRecordsAfterCompletion()
            ->form(self::confirmFields())
            ->action(function (Collection $records): void {
                $result = app(UserPurgeService::class)->purge($records);
                self::notify($result['deleted'], $result['skipped']);
            });
    }

    public static function headerAction(): Actions\Action
    {
        return Actions\Action::make('purgeUser')
            ->label('مسح تام')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->visible(function (\Livewire\Component $livewire): bool {
                if (! method_exists($livewire, 'getRecord')) {
                    return false;
                }

                $record = $livewire->getRecord();

                return $record instanceof User && app(UserPurgeService::class)->canPurge($record);
            })
            ->requiresConfirmation()
            ->modalHeading('مسح تام للمستخدم')
            ->modalDescription('سيتم حذف الحساب وكل بياناته نهائيًا: النقاط، المحفظة، المشتريات، المبيعات، الطلبات، المتجر، والجلسات. لا يمكن التراجع.')
            ->modalSubmitActionLabel('مسح تام الآن')
            ->form(self::confirmFields())
            ->action(function (\Livewire\Component $livewire): void {
                if (! method_exists($livewire, 'getRecord')) {
                    return;
                }

                $record = $livewire->getRecord();
                if (! $record instanceof User) {
                    return;
                }

                $result = app(UserPurgeService::class)->purge([$record]);
                self::notify($result['deleted'], $result['skipped']);
            })
            ->successRedirectUrl(fn () => \App\Filament\Resources\UserResource::getUrl('index'));
    }

    /** @return array<int, Forms\Components\Component> */
    private static function confirmFields(): array
    {
        return [
            Forms\Components\Checkbox::make('confirm_wipe')
                ->label('أؤكد المسح التام لكل البيانات والنقاط والمشتريات')
                ->accepted()
                ->required(),
        ];
    }

    private static function notify(int $deleted, int $skipped): void
    {
        if ($deleted > 0) {
            Notification::make()
                ->success()
                ->title('تم المسح التام')
                ->body("تم حذف {$deleted} حساب مع كل البيانات المرتبطة.")
                ->send();
        }

        if ($skipped > 0) {
            Notification::make()
                ->warning()
                ->title('تم تخطي بعض الحسابات')
                ->body('لا يمكن مسح السوبر أدمن أو حسابك الحالي.')
                ->send();
        }
    }
}
