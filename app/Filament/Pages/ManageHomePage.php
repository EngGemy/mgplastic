<?php

namespace App\Filament\Pages;

use App\Filament\Support\HomePageForm;
use App\Models\WebsiteSetting;
use App\Services\HomePageService;
use App\Services\ImageThumbnailService;
use App\Support\AdminPermissions;
use App\Support\HomeContentDefaults;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;

class ManageHomePage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?int $navigationSort = 49;

    protected static string $view = 'filament.pages.manage-home-page';

    protected static ?string $slug = 'home-page-design';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->isSuperAdmin()
            || $user?->canAdminPermission(AdminPermissions::USERS_MANAGE);
    }

    public static function getNavigationGroup(): ?string
    {
        return 'الموقع والمحتوى';
    }

    public static function getNavigationLabel(): string
    {
        return 'تصميم الصفحة الرئيسية';
    }

    public function getTitle(): string
    {
        return 'تصميم الصفحة الرئيسية';
    }

    public function mount(): void
    {
        HomeContentDefaults::syncAssets();

        $this->form->fill(app(HomePageService::class)->content());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema(HomePageForm::schema())
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('عرض الصفحة')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => url('/'), shouldOpenInNewTab: true),

            Action::make('reset')
                ->label('استعادة التصميم الافتراضي')
                ->icon('heroicon-o-arrow-path')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('استعادة المحتوى الافتراضي؟')
                ->modalDescription('سيتم حذف كل التعديلات على نصوص وصور الصفحة الرئيسية والرجوع للتصميم الأصلي. المنتجات والمدن لا تتأثر.')
                ->action(function (): void {
                    WebsiteSetting::instance()->update(['home_content' => null]);
                    $this->form->fill(app(HomePageService::class)->content());

                    Notification::make()->title('تمت استعادة التصميم الافتراضي')->success()->send();
                }),
        ];
    }

    public function save(): void
    {
        $data = self::optimizeImages(self::normalize($this->form->getState()));

        WebsiteSetting::instance()->update(['home_content' => $data]);
        HomePageService::forget();

        Notification::make()->title('تم حفظ الصفحة الرئيسية')->success()->send();
    }

    /**
     * Flatten FileUpload arrays to a single path and turn UUID-keyed
     * repeater items into plain lists so the JSON stays predictable.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function normalize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (! is_array($value)) {
                continue;
            }

            if (in_array($key, ['image', 'logo'], true)) {
                $data[$key] = WebsiteSetting::normalizeUploadPath($value);

                continue;
            }

            $data[$key] = self::normalize($value);
        }

        if ($data !== [] && ! array_is_list($data) && collect(array_keys($data))->every(fn ($k) => Str::isUuid((string) $k) || (is_string($k) && Str::startsWith($k, ['record-', 'item'])))) {
            $data = array_values($data);
        }

        return $data;
    }

    /**
     * Shrink uploaded homepage photos so the public site can show them immediately.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function optimizeImages(array $data): array
    {
        $optimizer = app(ImageThumbnailService::class);

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::optimizeImages($value);

                continue;
            }

            if (in_array($key, ['image', 'logo'], true) && is_string($value) && $value !== '') {
                $data[$key] = $optimizer->optimizeHomeImage($value) ?? $value;
            }
        }

        return $data;
    }
}
