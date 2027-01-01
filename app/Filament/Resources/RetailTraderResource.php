<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasNetworkInfolist;
use App\Filament\Concerns\HasStoreLocationForm;
use App\Filament\Resources\RetailTraderResource\Pages;
use App\Filament\Resources\RetailTraderResource\RelationManagers;
use App\Models\SystemLabel;
use App\Models\User;
use App\Services\RetailNetworkLinkService;
use App\Services\StoreApprovalService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RetailTraderResource extends Resource
{
    use HasNetworkInfolist;
    use HasStoreLocationForm;

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $slug = 'retail-traders';

    protected static ?int $navigationSort = 30;

    public static function getNavigationGroup(): ?string
    {
        return 'الشبكة التجارية';
    }

    public static function getNavigationLabel(): string
    {
        return SystemLabel::get('retail_trader', 'موزعون قطاعيون');
    }

    public static function getModelLabel(): string
    {
        return 'موزع قطاعي';
    }

    public static function getPluralModelLabel(): string
    {
        return SystemLabel::get('retail_trader', 'موزعون قطاعيون');
    }

    public static function getNavigationBadge(): ?string
    {
        if (! in_array(auth()->user()?->role, ['super_admin', 'admin'], true)) {
            return null;
        }

        $count = StoreApprovalService::pendingRetailCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'طلبات تفعيل تاجر قطاعي بانتظار الموافقة';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->where('role', 'retail_trader')
            ->with(['parentDistributor', 'linkedWholesalers', 'country', 'city', 'storeMedia', 'socialLinks'])
            ->withCount(['plumbers', 'linkedWholesalers']);

        $user = auth()->user();

        if ($user?->isWholesaleDistributor()) {
            $wholesalerId = (int) $user->id;
            $query->visibleToWholesaler($wholesalerId);
        }

        return $query;
    }

    /** نموذج التعديل — تبويبات */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('retail_tabs')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('البيانات')
                            ->id('profile')
                            ->icon('heroicon-o-user')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    ...self::storeIdentityFields(
                                        withPassword: false,
                                        nameLabel: 'اسم الموزع / المتجر',
                                        compactPhoto: true,
                                    ),
                                ]),
                                ...self::brandCompanyFields(),
                            ]),

                        Forms\Components\Tabs\Tab::make('الموقع')
                            ->id('location')
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                Forms\Components\Section::make('عنوان المحل')
                                    ->description('الدولة والمدينة والعنوان، ثم حدّد النقطة على الخريطة')
                                    ->icon('heroicon-o-map-pin')
                                    ->schema(self::storeLocationFields())
                                    ->columns(2),
                            ]),

                        Forms\Components\Tabs\Tab::make('الحساب')
                            ->id('account')
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                Forms\Components\Section::make('ملاحظات وكلمة المرور')
                                    ->schema([
                                        ...self::storeDetailsFields(),
                                        Forms\Components\TextInput::make('password')
                                            ->label('كلمة مرور جديدة')
                                            ->password()
                                            ->revealable()
                                            ->dehydrated(fn ($state) => filled($state))
                                            ->minLength(6)
                                            ->validationAttribute('كلمة المرور')
                                            ->helperText('اتركها فارغة إذا لم ترد تغييرها'),
                                    ]),
                                Forms\Components\Section::make('حالة الحساب')
                                    ->schema(self::storeStatusFields())
                                    ->columns(2),
                                ...(in_array(auth()->user()?->role, ['super_admin', 'admin'], true)
                                    ? self::storePanelPermissionFields()
                                    : []),
                            ]),
                    ])
                    ->columnSpanFull()
                    ->persistTabInQueryString(),
            ]);
    }

    /** نموذج الإنشاء — معالج خطوات */
    public static function createWizardForm(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Wizard::make([
                Forms\Components\Wizard\Step::make('البيانات الأساسية')
                    ->description('الاسم والتواصل')
                    ->icon('heroicon-o-identification')
                    ->schema([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\FileUpload::make('profile_photo')
                                ->label('صورة')
                                ->disk('public')
                                ->directory('profile_photos')
                                ->image()
                                ->avatar()
                                ->imageEditor()
                                ->columnSpan(1),

                            Forms\Components\Group::make([
                                Forms\Components\TextInput::make('name')
                                    ->label('اسم الموزع / المتجر')
                                    ->placeholder('مثال: متجر الأندلس')
                                    ->required()
                                    ->maxLength(255),

                                Forms\Components\TextInput::make('phone')
                                    ->label('رقم الهاتف')
                                    ->placeholder('09XXXXXXXX')
                                    ->tel()
                                    ->required(),

                                Forms\Components\TextInput::make('email')
                                    ->label('البريد')
                                    ->placeholder('اختياري')
                                    ->email(),
                            ])->columnSpan(2),
                        ]),

                        Forms\Components\TextInput::make('password')
                            ->label('كلمة المرور')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(6)
                            ->helperText('سيستخدمها الموزع لتسجيل الدخول للتطبيق')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Wizard\Step::make('الانتماء')
                    ->description('تابع لمتجر أو منفرد')
                    ->icon('heroicon-o-link')
                    ->schema(
                        auth()->user()?->isWholesaleDistributor()
                            ? self::retailAffiliationLockedToWholesaler((int) auth()->id())
                            : [
                                Forms\Components\Placeholder::make('affiliation_help')
                                    ->content('حدّد هل هذا الموزع تابعاً لمتجر جملة موجود، أم يعمل بشكل مستقل.')
                                    ->columnSpanFull(),
                                ...self::retailAffiliationFields(),
                            ]
                    ),

                Forms\Components\Wizard\Step::make('الموقع')
                    ->description('العنوان والخريطة')
                    ->icon('heroicon-o-map-pin')
                    ->schema([
                        Forms\Components\Section::make('عنوان المحل')
                            ->schema(self::storeLocationFields())
                            ->columns(2),

                        ...self::storeCatalogFields(),
                    ]),

                Forms\Components\Wizard\Step::make('تأكيد')
                    ->description('مراجعة وحفظ')
                    ->icon('heroicon-o-check-circle')
                    ->schema([
                        Forms\Components\Placeholder::make('summary')
                            ->label('جاهز للحفظ')
                            ->content('اضغط «إنشاء» لحفظ الموزع القطاعي. الحساب سيكون معتمداً ونشطاً افتراضياً.')
                            ->columnSpanFull(),

                        Forms\Components\Hidden::make('is_approved')->default(true),
                        Forms\Components\Hidden::make('is_active')->default(true),
                        Forms\Components\Hidden::make('is_phone_verified')->default(true),
                    ]),
            ])
                ->skippable(false)
                ->nextAction(fn (\Filament\Forms\Components\Actions\Action $action) => $action->label('التالي ←'))
                ->previousAction(fn (\Filament\Forms\Components\Actions\Action $action) => $action->label('→ السابق'))
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            self::networkProfileHeaderEntry(),
            self::networkContactSection(),
            self::networkCatalogSection(),
            self::networkSocialSection(),
            self::networkMapSection(),
            self::networkStatusSection(),
            self::pointsBalanceSection(),
            self::receivedDistributionsSection(),
        ]);
    }

    protected static function pointsBalanceSection(): Infolists\Components\Section
    {
        return Infolists\Components\Section::make('رصيد النقاط')
            ->icon('heroicon-o-star')
            ->schema([
                Infolists\Components\Grid::make(3)->schema([
                    Infolists\Components\TextEntry::make('wallet_points')
                        ->label('المتبقي للتوزيع')
                        ->getStateUsing(function ($record) {
                            $summary = app(\App\Services\RetailTraderNetworkService::class)->getSummary($record);

                            return number_format((int) ($summary['remaining_points'] ?? 0)).' نقطة';
                        })
                        ->size(\Filament\Infolists\Components\TextEntry\TextEntrySize::Large)
                        ->weight(\Filament\Support\Enums\FontWeight::Bold)
                        ->color('success')
                        ->icon('heroicon-o-star'),

                    Infolists\Components\TextEntry::make('total_points_received')
                        ->label('إجمالي ما استُلم')
                        ->getStateUsing(function ($record) {
                            $summary = app(\App\Services\RetailTraderNetworkService::class)->getSummary($record);

                            return number_format((int) ($summary['received_points'] ?? 0)).' نقطة';
                        })
                        ->icon('heroicon-o-arrow-trending-up')
                        ->color('primary'),

                    Infolists\Components\TextEntry::make('distributions_count')
                        ->label('توزيعات مستلمة')
                        ->getStateUsing(function ($record) {
                            return \App\Models\InvoiceDistribution::where('to_user_id', $record->id)
                                ->whereIn('status', ['confirmed', 'points_awarded'])
                                ->count().' توزيع';
                        })
                        ->icon('heroicon-o-arrows-pointing-out')
                        ->color('info'),
                ]),
            ]);
    }

    protected static function receivedDistributionsSection(): Infolists\Components\Section
    {
        return Infolists\Components\Section::make('تفاصيل النقاط المستلمة — بالمنتجات والفواتير')
            ->icon('heroicon-o-document-text')
            ->collapsible()
            ->collapsed(false)
            ->schema([
                Infolists\Components\ViewEntry::make('received_distributions_table')
                    ->view('filament.infolists.retail-trader-distributions')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->selectCurrentPageOnly(false)
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->recordClasses(fn (User $record) => ! $record->is_approved
                ? 'bg-warning-50 dark:bg-warning-950/20'
                : null)
            ->columns([
                Tables\Columns\TextColumn::make('network_code')
                    ->label('الرقم الموحّد')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('تم نسخ الرقم الموحّد')
                    ->weight('bold')
                    ->color('primary')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('parentDistributor.name')
                    ->label('الجملة الأساسي')
                    ->default('—')
                    ->badge()
                    ->color(fn ($state) => $state ? 'primary' : 'gray')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('linked_wholesalers_count')
                    ->label('موزّعي جملة')
                    ->badge()
                    ->color('info')
                    ->tooltip('عدد موزّعي الجملة المرتبطين (يمكن أكثر من واحد)'),

                Tables\Columns\TextColumn::make('phone')->label('الهاتف')->searchable(),

                Tables\Columns\TextColumn::make('plumbers_count')
                    ->label('سباكين')
                    ->badge()
                    ->color('warning'),

                Tables\Columns\IconColumn::make('is_independent')
                    ->label('منفرد')
                    ->boolean()
                    ->tooltip('سجّل بدون موزّع جملة (يمكن ربطه لاحقاً بعدة موزّعين)'),

                Tables\Columns\IconColumn::make('is_approved')
                    ->label('معتمد')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('warning'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('التسجيل')
                    ->since()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_approved')
                    ->label('الاعتماد')
                    ->placeholder('الكل')
                    ->trueLabel('معتمد')
                    ->falseLabel('بانتظار التفعيل'),
                Tables\Filters\TernaryFilter::make('is_active')->label('نشط'),
                Tables\Filters\TernaryFilter::make('is_independent')->label('منفرد'),
                Tables\Filters\SelectFilter::make('parent_distributor_id')
                    ->label('الجملة الأساسي')
                    ->options(fn () => User::where('role', 'wholesale_distributor')->pluck('name', 'id')),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('تفعيل')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (User $record) => ! $record->is_approved
                        && in_array(auth()->user()?->role, ['super_admin', 'admin'], true))
                    ->requiresConfirmation()
                    ->modalHeading('تفعيل تاجر قطاعي')
                    ->modalDescription(fn (User $record) => "اعتماد وتفعيل «{$record->name}» ليعمل على النظام؟")
                    ->action(function (User $record) {
                        app(StoreApprovalService::class)->approve($record, auth()->user());
                        Notification::make()->success()->title('تم تفعيل التاجر القطاعي')->send();
                    }),

                Tables\Actions\Action::make('activate')
                    ->label('إعادة تفعيل')
                    ->icon('heroicon-o-bolt')
                    ->color('success')
                    ->visible(fn (User $record) => $record->is_approved && ! $record->is_active
                        && in_array(auth()->user()?->role, ['super_admin', 'admin'], true))
                    ->requiresConfirmation()
                    ->action(function (User $record) {
                        app(StoreApprovalService::class)->activate($record);
                        Notification::make()->success()->title('تم تفعيل النشاط')->send();
                    }),

                Tables\Actions\Action::make('deactivate')
                    ->label('إيقاف')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (User $record) => (bool) $record->is_active
                        && in_array(auth()->user()?->role, ['super_admin', 'admin'], true))
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('سبب الإيقاف (اختياري)')
                            ->rows(2),
                    ])
                    ->requiresConfirmation()
                    ->action(function (User $record, array $data) {
                        app(StoreApprovalService::class)->deactivate($record, $data['reason'] ?? null);
                        Notification::make()->success()->title('تم إيقاف النشاط')->send();
                    }),

                \App\Filament\Support\CustomerWhatsAppActions::welcomeTableAction(),

                Tables\Actions\ViewAction::make()->label('عرض'),
                Tables\Actions\EditAction::make()->label('تعديل'),
                \App\Filament\Support\UserPurgeActions::tableAction(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulkApprove')
                        ->label('تفعيل المحدد')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->visible(fn () => in_array(auth()->user()?->role, ['super_admin', 'admin'], true))
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $service = app(StoreApprovalService::class);
                            $records->each(fn (User $retail) => $service->approve($retail, auth()->user()));
                            Notification::make()->success()->title('تم تفعيل المحددين')->send();
                        }),
                    Tables\Actions\BulkAction::make('bulkActivate')
                        ->label('إعادة تفعيل المحدد')
                        ->icon('heroicon-o-bolt')
                        ->color('success')
                        ->visible(fn () => in_array(auth()->user()?->role, ['super_admin', 'admin'], true))
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $service = app(StoreApprovalService::class);
                            $records->each(fn (User $retail) => $service->activate($retail));
                            Notification::make()->success()->title('تم تفعيل النشاط')->send();
                        }),
                    Tables\Actions\BulkAction::make('bulkDeactivate')
                        ->label('إيقاف المحدد')
                        ->icon('heroicon-o-no-symbol')
                        ->color('danger')
                        ->visible(fn () => in_array(auth()->user()?->role, ['super_admin', 'admin'], true))
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $service = app(StoreApprovalService::class);
                            $records->each(fn (User $retail) => $service->deactivate($retail));
                            Notification::make()->success()->title('تم إيقاف المحددين')->send();
                        }),
                    \App\Filament\Support\UserPurgeActions::bulkAction(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\LinkedWholesalersRelationManager::class,
            RelationManagers\PlumbersRelationManager::class,
            \App\Filament\RelationManagers\StoreMediaRelationManager::class,
            \App\Filament\RelationManagers\SocialLinksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRetailTraders::route('/'),
            'create' => Pages\CreateRetailTrader::route('/create'),
            'view' => Pages\ViewRetailTrader::route('/{record}'),
            'edit' => Pages\EditRetailTrader::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['super_admin', 'admin', 'wholesale_distributor'], true);
    }

    public static function canCreate(): bool
    {
        return in_array(auth()->user()?->role, ['super_admin', 'admin', 'wholesale_distributor'], true);
    }

    public static function canView($record): bool
    {
        if (! $record instanceof User) {
            return false;
        }

        if (in_array(auth()->user()?->role, ['super_admin', 'admin'], true)) {
            return true;
        }

        $user = auth()->user();

        return $user?->isWholesaleDistributor()
            && app(RetailNetworkLinkService::class)->isLinked($user, $record);
    }

    public static function canEdit($record): bool
    {
        return static::canView($record);
    }
}
