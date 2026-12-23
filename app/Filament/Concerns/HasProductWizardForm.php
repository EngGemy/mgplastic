<?php

namespace App\Filament\Concerns;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductTag;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;

trait HasProductWizardForm
{
    use HasProductPointsForm;

    protected static function isAccessoriesCategory(?int $categoryId): bool
    {
        if (! $categoryId) {
            return false;
        }

        $cat = ProductCategory::with('translations')->find($categoryId);
        if (! $cat) {
            return false;
        }

        $nameEn = mb_strtolower((string) optional($cat->translate('en'))->name);
        $nameAr = (string) optional($cat->translate('ar'))->name;
        $slug = mb_strtolower((string) $cat->slug);

        return str_contains($nameEn, 'accessor')
            || str_contains($nameAr, 'ملحق')
            || str_contains($slug, 'accessor')
            || str_contains($slug, 'ملحق');
    }

    protected static function parentCategoryOptions(): array
    {
        return ProductCategory::query()
            ->whereNull('parent_id')
            ->with('translations')
            ->get()
            ->mapWithKeys(fn (ProductCategory $category) => [
                $category->id => static::categoryOptionHtml($category),
            ])
            ->sortBy(fn ($name) => mb_strtolower(trim(strip_tags($name))))
            ->toArray();
    }

    protected static function childCategoryOptions(?int $parentId): array
    {
        $query = ProductCategory::query()->with('translations');

        if ($parentId) {
            $query->where('parent_id', $parentId);
        } else {
            $query->whereNull('parent_id');
        }

        return $query->get()
            ->mapWithKeys(fn (ProductCategory $category) => [
                $category->id => static::categoryOptionHtml($category),
            ])
            ->sortBy(fn ($name) => mb_strtolower(trim(strip_tags($name))))
            ->toArray();
    }

    protected static function categoryOptionHtml(ProductCategory $category): string
    {
        $name = localized_name($category, 'name', "تصنيف #{$category->id}");
        $thumb = '<span class="prod-cat-option-badge">#'.e((string) $category->id).'</span>';
        $image = $category->image;

        if (is_string($image) && $image !== '' && Storage::disk('public')->exists($image)) {
            $thumb = '<img src="'.e(Storage::disk('public')->url($image)).'" alt="" class="prod-cat-option-img">';
        }

        return '<span class="prod-cat-option">'.$thumb.'<span><b>#'.$category->id.'</b> '.e($name).'</span></span>';
    }

    protected static function productCategoryFields(): array
    {
        return [
            Forms\Components\Grid::make(3)->schema([
                Forms\Components\Select::make('parent_category_id')
                    ->label('الفئة الرئيسية')
                    ->helperText('اختر القسم العام أولاً')
                    ->allowHtml()
                    ->native(false)
                    ->searchable()
                    ->preload()
                    ->options(fn () => static::parentCategoryOptions())
                    ->afterStateHydrated(function ($set, ?Product $record) {
                        if ($record?->category) {
                            $set('parent_category_id', $record->category->parent_id);
                        }
                    })
                    ->live()
                    ->afterStateUpdated(fn ($state, callable $set) => $set('product_category_id', null)),

                Forms\Components\Select::make('product_category_id')
                    ->label('التصنيف')
                    ->helperText('يظهر رقم التصنيف وصورته. استخدم نفس الرقم في شيت المنتجات.')
                    ->allowHtml()
                    ->native(false)
                    ->searchable()
                    ->preload()
                    ->required()
                    ->options(fn (Get $get) => static::childCategoryOptions($get('parent_category_id')))
                    ->rules([
                        function (Get $get) {
                            $parentId = $get('parent_category_id');
                            if ($parentId) {
                                return Rule::exists('product_categories', 'id')->where('parent_id', $parentId);
                            }

                            return Rule::exists('product_categories', 'id');
                        },
                    ])
                    ->live(),

                Forms\Components\FileUpload::make('main_image')
                    ->label('الصورة الرئيسية')
                    ->helperText('صورة واضحة تظهر في القوائم والفواتير (تُصغَّر تلقائياً للسرعة)')
                    ->disk('public')
                    ->directory('products/main')
                    ->visibility('public')
                    ->image()
                    ->imageEditor()
                    ->imageResizeMode('contain')
                    ->imageResizeTargetWidth('1600')
                    ->imageResizeTargetHeight('1600')
                    ->maxSize(4096)
                    ->imagePreviewHeight('200')
                    ->openable()
                    ->downloadable(),
            ]),

            Forms\Components\Placeholder::make('selected_category_card')
                ->hiddenLabel()
                ->content(fn (Get $get) => new HtmlString(
                    view('filament.forms.product-category-card', [
                        'categoryId' => $get('product_category_id'),
                    ])->render()
                )),

            Forms\Components\TagsInput::make('tag_names')
                ->label('الوسوم')
                ->placeholder('اختر وسم من التصنيف أو اكتب وسمًا جديدًا')
                ->helperText('الاقتراحات من الفئة الرئيسية والتصنيف الفرعي. الوسم الجديد يُحفظ على التصنيف المختار.')
                ->suggestions(fn (Get $get) => ProductTag::suggestionsFor(
                    $get('parent_category_id') ? (int) $get('parent_category_id') : null,
                    $get('product_category_id') ? (int) $get('product_category_id') : null,
                ))
                ->splitKeys(['Tab', ','])
                ->reorderable()
                ->columnSpanFull(),
        ];
    }

    protected static function productBilingualContentFields(): array
    {
        return [
            Forms\Components\Grid::make(2)->schema([
                Forms\Components\Section::make('🇸🇦 العربية')
                    ->schema([
                        Forms\Components\TextInput::make('name_ar')
                            ->label('اسم المنتج')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('مثال: ماسورة صرف خارجي')
                            ->extraAttributes(['dir' => 'rtl']),

                        Forms\Components\TextInput::make('usage_ar')
                            ->label('الاستخدام')
                            ->maxLength(255)
                            ->placeholder('مثال: شبكات الصرف الصحي')
                            ->extraAttributes(['dir' => 'rtl']),

                        Forms\Components\RichEditor::make('description_ar')
                            ->label('الوصف')
                            ->extraAttributes(['dir' => 'rtl'])
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(1),

                Forms\Components\Section::make('🇬🇧 English')
                    ->schema([
                        Forms\Components\TextInput::make('name_en')
                            ->label('Product name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. External drainage pipe'),

                        Forms\Components\TextInput::make('usage_en')
                            ->label('Usage')
                            ->maxLength(255)
                            ->placeholder('e.g. Sanitary drainage networks'),

                        Forms\Components\RichEditor::make('description_en')
                            ->label('Description')
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(1),
            ]),
        ];
    }

    protected static function productSpecsFields(): array
    {
        return [
            Forms\Components\Grid::make(3)->schema([
                Forms\Components\TextInput::make('length_m')
                    ->label('الطول (م)')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.001'),

                Forms\Components\TextInput::make('thickness_mm')
                    ->label('السُمك (مم)')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.001'),

                Forms\Components\TextInput::make('volume_ml')
                    ->label('الحجم (مل)')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.001'),
            ])
                ->hidden(fn (Get $get) => static::isAccessoriesCategory($get('product_category_id'))),

            Forms\Components\TextInput::make('pieces_per_box')
                ->label('عدد الوحدات في الصندوق')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->suffix('قطعة')
                ->placeholder('فارغ = يُباع بالوحدة')
                ->helperText('للملحقات: كم قطعة داخل الصندوق. الفاتورة تضرب عدد الصناديق في هذا الرقم وتعطي الكمية كلها. المواسير تُباع بالوحدة فاتركه فارغاً. نفس الرقم يظهر في الشيت وعرض السعر.'),

            Forms\Components\Grid::make(2)->schema([
                Forms\Components\TextInput::make('classification')
                    ->label('الدرجة')
                    ->maxLength(50)
                    ->datalist(['standard', 'premium', 'economy'])
                    ->placeholder('standard / premium / economy')
                    ->hidden(fn (Get $get) => static::isAccessoriesCategory($get('product_category_id'))),

                Forms\Components\Textarea::make('notes')
                    ->label('ملاحظات داخلية')
                    ->rows(3)
                    ->placeholder('أي ملاحظات للفريق الإداري...')
                    ->hidden(fn (Get $get) => static::isAccessoriesCategory($get('product_category_id'))),
            ]),
        ];
    }

    protected static function productMediaFields(): array
    {
        return [
            Forms\Components\Grid::make(2)->schema([
                Forms\Components\FileUpload::make('catalog_image_path')
                    ->label('صورة دليل المنتج')
                    ->disk('public')
                    ->directory('products/catalog/images')
                    ->visibility('public')
                    ->image()
                    ->imageEditor()
                    ->imageResizeMode('contain')
                    ->imageResizeTargetWidth('1600')
                    ->imageResizeTargetHeight('1600')
                    ->maxSize(4096)
                    ->imagePreviewHeight('180')
                    ->openable()
                    ->downloadable()
                    ->deletable()
                    ->nullable(),

                Forms\Components\FileUpload::make('catalog_pdf_path')
                    ->label('ملف PDF')
                    ->disk('public')
                    ->directory('products/catalog/pdfs')
                    ->visibility('public')
                    ->acceptedFileTypes(['application/pdf'])
                    ->openable()
                    ->downloadable()
                    ->deletable()
                    ->nullable()
                    ->helperText('ورقة بيانات أو كتالوج المنتج'),
            ]),

            Forms\Components\Repeater::make('images')
                ->relationship()
                ->label('معرض الصور')
                ->helperText('احذف العنصر من أيقونة السلة ثم احفظ. اسحب لإعادة الترتيب — تظهر في صفحة المنتج')
                ->orderable('sort')
                ->reorderableWithButtons()
                ->collapsible()
                ->deletable()
                ->defaultItems(0)
                ->grid(2)
                ->schema([
                    Forms\Components\FileUpload::make('image')
                        ->label('صورة')
                        ->disk('public')
                        ->directory('products/gallery')
                        ->image()
                        ->imageEditor()
                        ->imageResizeMode('contain')
                        ->imageResizeTargetWidth('1600')
                        ->imageResizeTargetHeight('1600')
                        ->maxSize(4096)
                        ->deletable()
                        ->required(),
                    Forms\Components\TextInput::make('sort')
                        ->label('الترتيب')
                        ->numeric()
                        ->default(0),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ];
    }

    protected static function productPreviewFields(): array
    {
        return [
            Forms\Components\Section::make('معاينة سريعة')
                ->icon('heroicon-o-eye')
                ->compact()
                ->schema([
                    Forms\Components\Placeholder::make('preview_image')
                        ->content(function (?Product $record, callable $get) {
                            $raw = $get('main_image') ?? ($record?->main_image);
                            $path = is_array($raw) ? ($raw['path'] ?? $raw[0] ?? null) : $raw;
                            if (! is_string($path) || $path === '') {
                                return '—';
                            }
                            $url = Storage::disk('public')->url(ltrim($path, '/'));

                            return "<img src=\"{$url}\" alt=\"preview\" style=\"border-radius:12px;max-width:100%;height:auto;display:block;\">";
                        })
                        ->disableLabel()
                        ->columnSpanFull(),

                    Forms\Components\Placeholder::make('preview_name')
                        ->label('الاسم')
                        ->content(fn (callable $get) => $get('name_ar') ?: $get('name_en') ?: '—'),

                    Forms\Components\Placeholder::make('preview_category')
                        ->label('الفئة')
                        ->content(function (?Product $record, callable $get) {
                            $id = $get('product_category_id');
                            $cat = $id
                                ? ProductCategory::with('translations', 'parent.translations')->find($id)
                                : $record?->category?->loadMissing('translations', 'parent.translations');

                            if (! $cat) {
                                return '—';
                            }

                            $parent = $cat->parent ? localized_name($cat->parent, 'name').' ← ' : '';

                            return '#'.$cat->id.' '.$parent.localized_name($cat, 'name');
                        }),

                    Forms\Components\Placeholder::make('preview_points')
                        ->label('النقاط/وحدة')
                        ->content(fn (callable $get) => number_format((float) ($get('points_per_unit') ?? 0), 2).' نقطة'),
                ]),
        ];
    }

    protected static function quotePriceFields(): array
    {
        $money = fn (string $name, string $label, string $suffix) => Forms\Components\TextInput::make($name)
            ->label($label)
            ->numeric()
            ->minValue(0)
            ->step(0.001)
            ->suffix($suffix)
            ->placeholder('0');

        return [
            Forms\Components\Section::make('أسعار قائمة الأسعار')
                ->description('تظهر في عرض السعر فقط. لا تُرسل للتطبيق ولا لكتالوج المنتجات ولا لنقاط البيع.')
                ->schema([
                    $money('piece_price_lyd', 'سعر القطعة (دينار)', 'د.ل'),
                    $money('piece_price_aed', 'سعر القطعة (درهم)', 'د.إ'),
                    $money('box_price_lyd', 'سعر الصندوق (دينار)', 'د.ل'),
                    $money('box_price_aed', 'سعر الصندوق (درهم)', 'د.إ'),
                ])
                ->columns(2),
        ];
    }

    /** Showroom wall options for the public home page. */
    protected static function productHomeFields(): array
    {
        return [
            Forms\Components\Section::make('جدار المنتجات في الصفحة الرئيسية')
                ->description('يظهر المنتج في خلايا جدار المنتجات حسب نظامه (أوروبي/أمريكي). إن لم يُحدَّد أي منتج تظهر منتجات التصميم الافتراضية.')
                ->icon('heroicon-o-sparkles')
                ->columns(2)
                ->schema([
                    Forms\Components\Toggle::make('show_on_home')
                        ->label('عرض في الصفحة الرئيسية')
                        ->inline(false),
                    Forms\Components\TextInput::make('home_sort')
                        ->label('الترتيب')
                        ->numeric()
                        ->default(0)
                        ->minValue(0),
                    Forms\Components\Toggle::make('home_is_pipe')
                        ->label('ماسورة (خلية زرقاء)')
                        ->helperText('المواسير تظهر بخلية زرقاء بدل لون النظام.')
                        ->inline(false),
                    Forms\Components\FileUpload::make('home_image')
                        ->label('صورة مفرّغة للجدار (اختياري)')
                        ->helperText('PNG/WebP بخلفية شفافة. إن تُركت فارغة تُستخدم صورة المنتج الأساسية.')
                        ->image()
                        ->disk('public')
                        ->directory('home/products')
                        ->visibility('public')
                        ->maxSize(4096),
                ]),
        ];
    }

    public static function editTabbedForm(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Grid::make(12)->schema([
                Forms\Components\Tabs::make('product_edit_tabs')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('التصنيف')
                            ->icon('heroicon-o-tag')
                            ->schema(static::productCategoryFields()),

                        Forms\Components\Tabs\Tab::make('المحتوى')
                            ->icon('heroicon-o-language')
                            ->schema(static::productBilingualContentFields()),

                        Forms\Components\Tabs\Tab::make('المواصفات')
                            ->icon('heroicon-o-cube')
                            ->schema(static::productSpecsFields()),

                        Forms\Components\Tabs\Tab::make('أسعار العرض')
                            ->icon('heroicon-o-banknotes')
                            ->schema(static::quotePriceFields()),

                        Forms\Components\Tabs\Tab::make('النقاط')
                            ->icon('heroicon-o-star')
                            ->schema([static::productPointsSection()]),

                        Forms\Components\Tabs\Tab::make('الوسائط')
                            ->icon('heroicon-o-photo')
                            ->schema(static::productMediaFields()),

                        Forms\Components\Tabs\Tab::make('الصفحة الرئيسية')
                            ->icon('heroicon-o-sparkles')
                            ->schema(static::productHomeFields()),
                    ])
                    ->persistTabInQueryString()
                    ->columnSpan(8),

                Forms\Components\Group::make(static::productPreviewFields())
                    ->columnSpan(4),
            ]),
        ]);
    }

    public static function createWizardForm(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Wizard::make([
                Forms\Components\Wizard\Step::make('التصنيف')
                    ->description('رقم التصنيف وصورته')
                    ->icon('heroicon-o-tag')
                    ->schema([
                        Forms\Components\Placeholder::make('step1_help')
                            ->content('① اختر الفئة ثم التصنيف — يظهر رقمه وصورته. ② ارفع صورة المنتج. نفس رقم التصنيف يُستخدم في شيت المنتجات.')
                            ->columnSpanFull(),
                        ...static::productCategoryFields(),
                    ]),

                Forms\Components\Wizard\Step::make('المحتوى')
                    ->description('الاسم والوصف — عربي وإنجليزي')
                    ->icon('heroicon-o-language')
                    ->schema(static::productBilingualContentFields()),

                Forms\Components\Wizard\Step::make('المواصفات')
                    ->description('الأبعاد والدرجة')
                    ->icon('heroicon-o-cube')
                    ->schema(static::productSpecsFields()),

                Forms\Components\Wizard\Step::make('أسعار العرض')
                    ->description('قطعة وصندوق — للقائمة فقط')
                    ->icon('heroicon-o-banknotes')
                    ->schema(static::quotePriceFields()),

                Forms\Components\Wizard\Step::make('النقاط')
                    ->description('قيمة النقاط وتحويلها المالي')
                    ->icon('heroicon-o-star')
                    ->schema(static::productPointsSchema()),

                Forms\Components\Wizard\Step::make('الوسائط')
                    ->description('دليل PDF ومعرض الصور')
                    ->icon('heroicon-o-photo')
                    ->schema(static::productMediaFields()),

                Forms\Components\Wizard\Step::make('تأكيد')
                    ->description('مراجعة قبل الحفظ')
                    ->icon('heroicon-o-check-circle')
                    ->schema([
                        Forms\Components\ViewField::make('create_summary')
                            ->view('filament.forms.product-create-summary'),
                    ]),
            ])
                ->skippable(false)
                ->nextAction(fn (Forms\Components\Actions\Action $action) => $action->label('التالي ←'))
                ->previousAction(fn (Forms\Components\Actions\Action $action) => $action->label('→ السابق'))
                ->columnSpanFull(),
        ]);
    }
}
