<?php

namespace App\Filament\Support;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\HtmlString;

/**
 * Filament schema for the redesigned home page. The state shape matches
 * App\Support\HomeContentDefaults::content() one to one.
 */
final class HomePageForm
{
    public const MARKERS_HELP = 'للأرقام والرموز اللاتينية داخل النص العربي اكتب [[110]] — وللتمييز الأبيض الغامق [[*258]].';

    /** @return array<int, Tab> */
    public static function tabs(): array
    {
        return [
            self::generalTab(),
            self::heroTab(),
            self::storyTab(),
            self::visionTab(),
            self::productsTab(),
            self::pipesTab(),
            self::qualityTab(),
            self::mapTab(),
            self::distributorsTab(),
            self::networkTab(),
            self::appTab(),
            self::loginTab(),
            self::contactTab(),
        ];
    }

    public static function schema(): array
    {
        return [Tabs::make('home')->tabs(self::tabs())->persistTabInQueryString()->columnSpanFull()];
    }

    // ---------------------------------------------------------------- tabs

    protected static function generalTab(): Tab
    {
        return Tab::make('عام والقوائم')->icon('heroicon-o-cog-6-tooth')->schema([
            Group::make([
                Section::make('SEO')->schema([
                    self::text('title', 'عنوان الصفحة (title)'),
                    self::area('description', 'وصف الصفحة (description)', 2),
                ])->columns(1),
            ])->statePath('seo'),

            Group::make([
                Section::make('الهوية')->schema([
                    self::image('logo', 'الشعار (يظهر في الهيدر والفوتر والـ splash)'),
                    self::text('name', 'اسم العلامة'),
                    self::text('sub', 'السطر الصغير تحت الاسم'),
                    self::text('footer_name', 'اسم الفوتر'),
                    self::text('footer_sub', 'سطر الفوتر الفرعي'),
                    self::text('copyright', 'نص الحقوق', 'السنة تُضاف تلقائيًا قبل النص.'),
                    self::text('cta_text', 'زر الهيدر'),
                    self::text('cta_url', 'رابط زر الهيدر'),
                    self::text('login_text', 'زر الدخول في الهيدر'),
                ])->columns(2),
            ])->statePath('brand'),

            Group::make([
                Section::make('قائمة الهيدر (شاشة الكمبيوتر)')->schema([
                    self::text('story', 'من نحن'),
                    self::text('vision', 'رؤيتنا'),
                    self::text('products', 'المنتجات'),
                    self::text('quality', 'الجودة'),
                    self::text('map', 'انتشارنا'),
                    self::text('distributors', 'الموزعون'),
                    self::text('network', 'التعاملات'),
                    self::text('app', 'التطبيق'),
                ])->columns(4),
            ])->statePath('nav'),

            Group::make([
                Section::make('شريط التبويب السفلي (الموبايل)')->schema([
                    self::text('home', 'الرئيسية'),
                    self::text('story', 'من نحن'),
                    self::text('products', 'المنتجات'),
                    self::text('quality', 'الجودة'),
                    self::text('contact', 'تواصل'),
                ])->columns(5),
            ])->statePath('tabbar'),
        ]);
    }

    protected static function heroTab(): Tab
    {
        return Tab::make('الواجهة (Hero)')->icon('heroicon-o-home')->schema([
            Group::make([
                Section::make('النصوص')->schema([
                    self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                    self::text('badge', 'شارة السنة'),
                    self::text('tag', 'نص الشارة'),
                    self::text('line1', 'العنوان - السطر الأول'),
                    self::text('line2', 'العنوان - السطر الثاني (متدرج الألوان)'),
                    self::area('sub', 'الوصف', 3, self::MARKERS_HELP)->columnSpanFull(),
                    self::text('cta1_text', 'الزر الأول'),
                    self::text('cta1_url', 'رابط الزر الأول'),
                    self::text('cta2_text', 'الزر الثاني'),
                    self::text('cta2_url', 'رابط الزر الثاني'),
                    self::text('ghost', 'الحروف الخلفية الكبيرة'),
                    self::text('drag_hint', 'تلميح السحب'),
                    self::text('stage_label', 'وصف المسرح (إتاحة)'),
                ])->columns(2),
                Section::make('الأرقام المتحركة')->schema([
                    Repeater::make('stats')->label('الإحصائيات')->schema([
                        TextInput::make('prefix')->label('بادئة')->default('+'),
                        TextInput::make('value')->label('الرقم')->numeric()->required(),
                        TextInput::make('label')->label('التسمية')->required(),
                    ])->columns(3)->reorderable()->maxItems(4)->minItems(1)->itemLabel(fn (array $state) => $state['label'] ?? null),
                ]),
                Section::make('منتجات الحلقة الدوّارة')
                    ->description('صور مفرّغة (PNG/WebP بخلفية شفافة) تدور حول المسرح.')
                    ->schema([
                        Repeater::make('orbit')->label('الصور')->schema([
                            self::image('image', 'الصورة')->required(),
                        ])->grid(5)->reorderable()->minItems(3)->maxItems(16),
                    ]),
            ])->statePath('hero'),
        ]);
    }

    protected static function storyTab(): Tab
    {
        return Tab::make('قصتنا')->icon('heroicon-o-clock')->schema([
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                Repeater::make('panels')->label('مراحل القصة')->schema([
                    self::text('year', 'السنة / الرمز الكبير'),
                    self::text('kicker', 'العنوان الصغير'),
                    self::text('title', 'العنوان', self::MARKERS_HELP)->columnSpanFull(),
                    self::area('text', 'النص', 3)->columnSpanFull(),
                    Repeater::make('chips')->label('الوسوم')->schema([
                        TextInput::make('text')->label('النص')->required(),
                        ColorPicker::make('border')->label('لون الحد (اختياري)'),
                    ])->columns(2)->columnSpanFull()->reorderable(),
                    Repeater::make('images')->label('صور المنتجات العائمة')->schema([
                        self::image('image', 'الصورة'),
                        TextInput::make('style')->label('الموضع (CSS)')->helperText('مثال: bottom:8%;left:6%;width:140px'),
                        TextInput::make('par')->label('سرعة الحركة')->default('1')->helperText('رقم موجب أو سالب، مثل 1.2 أو -1'),
                    ])->columns(3)->columnSpanFull()->reorderable(),
                ])->columns(2)->reorderable()->collapsible()->itemLabel(fn (array $state) => ($state['year'] ?? '').' · '.($state['kicker'] ?? '')),
                Section::make('المشهد الأخير (صالة العرض)')->schema([
                    Group::make([
                        self::image('image', 'صورة صالة العرض'),
                        self::text('alt', 'النص البديل للصورة'),
                        self::text('kicker', 'العنوان الصغير'),
                        self::text('title', 'العنوان'),
                        self::area('text', 'النص', 3, self::MARKERS_HELP)->columnSpanFull(),
                    ])->statePath('showroom')->columns(2),
                ]),
            ])->statePath('story'),
        ]);
    }

    protected static function visionTab(): Tab
    {
        return Tab::make('الرؤية')->icon('heroicon-o-eye')->schema([
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                self::text('kicker', 'العنوان الصغير'),
                self::area('text', 'نص الرؤية', 3, 'يُكتب بأسلوب الآلة الكاتبة. لتمييز كلمات بالأخضر اكتب [[hl:الكلمات]].')->columnSpanFull(),
                Section::make('أزرار الآلة الكاتبة')->schema([
                    self::text('sound_enable', 'تشغيل الصوت (قبل أول نقرة)'),
                    self::text('sound_on', 'الصوت يعمل'),
                    self::text('sound_off', 'الصوت متوقف'),
                    self::text('replay', 'زر الإعادة'),
                ])->columns(4)->columnSpanFull(),
                Repeater::make('pillars')->label('الرسالة والبطاقات')->schema([
                    Select::make('icon')->label('الأيقونة')->options([
                        'eye' => 'عين', 'factory' => 'مصنع', 'plumber' => 'سبّاك', 'shield' => 'درع', 'globe' => 'عالم',
                    ])->required(),
                    Toggle::make('featured')->label('الرسالة (تُكتب بجانب الرؤية)')->inline(false)
                        ->helperText('فعّلها لبطاقة واحدة فقط — تُكتب بالآلة الكاتبة بجانب الرؤية وتختفي من البطاقات.'),
                    self::text('title', 'العنوان'),
                    self::area('text', 'النص', 3)->columnSpanFull(),
                ])->columns(3)->reorderable()->minItems(1)->maxItems(6)->itemLabel(fn (array $state) => $state['title'] ?? null),
            ])->statePath('vision'),
        ]);
    }

    protected static function productsTab(): Tab
    {
        return Tab::make('المنتجات')->icon('heroicon-o-cube')->schema([
            Placeholder::make('products_note')->hiddenLabel()->content(new HtmlString(
                'صور الخلايا السداسية تُغيَّر من <b>صور جدار المنتجات</b> هنا. '
                .'النظام الأمريكي أخضر، الأوروبي أحمر، والماسورة خلية زرقاء. '
                .'لو فعّلت «عرض في الصفحة الرئيسية» على منتج من الكتالوج، منتجات الكتالوج تحل محل هذه القائمة.'
            )),
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                self::text('kicker', 'العنوان الصغير'),
                self::text('title', 'العنوان'),
                Section::make('النظامان')->schema([
                    Group::make([
                        Section::make('النظام الأوروبي (أحمر)')->schema([
                            Group::make(self::systemFields())->statePath('eu')->columns(3),
                        ]),
                        Section::make('النظام الأمريكي (أخضر)')->schema([
                            Group::make(self::systemFields())->statePath('us')->columns(3),
                        ]),
                    ])->statePath('systems'),
                ]),
                Section::make('صور جدار المنتجات')
                    ->description('الخلايا السداسية تحت العنوان. غيّر الصورة أو الاسم أو النظام أو ترتيب الخلايا من هنا.')
                    ->schema([
                        Repeater::make('wall')->label('الخلايا')->schema([
                            self::image('image', 'الصورة')->required(),
                            self::text('name', 'الاسم')->required(),
                            Select::make('system')->label('النظام')->options([
                                'eu' => 'أوروبي (أحمر)',
                                'us' => 'أمريكي (أخضر)',
                            ])->required(),
                            Toggle::make('pipe')->label('ماسورة (خلية زرقاء)')->inline(false),
                            self::text('type', 'الفئة'),
                        ])->columns(2)->reorderable()->collapsible()->minItems(1)->maxItems(40)
                            ->itemLabel(fn (array $state): string => trim(($state['name'] ?? 'خلية').' · '.match ($state['system'] ?? '') {
                                'us' => 'أمريكي',
                                'eu' => 'أوروبي',
                                default => '',
                            })),
                    ]),
                Section::make('تسميات الأرقام')->schema([
                    self::text('meta_fit', 'قطعة ملحقات'),
                    self::text('meta_pipe', 'مقاس مواسير'),
                    self::text('meta_diameter', 'القطر القياسي'),
                    self::text('meta_material', 'المادة'),
                ])->columns(4),
                Section::make('الأزرار')->schema([
                    self::text('catalog_text', 'زر الكتالوج', self::MARKERS_HELP),
                    self::text('catalog_url', 'رابط الكتالوج'),
                    self::text('quote_text', 'زر عرض السعر'),
                    self::text('quote_url', 'رابط عرض السعر'),
                ])->columns(2),
                Section::make('نافذة تفاصيل المنتج')->schema([
                    Group::make([
                        self::area('pipe_desc', 'وصف المواسير', 2)->columnSpanFull(),
                        self::area('fit_desc', 'وصف الملحقات', 2, 'المتغيرات: {system} اسم النظام، {fit} عدد القطع.')->columnSpanFull(),
                        self::text('label_system', 'تسمية: النظام'),
                        self::text('label_type', 'تسمية: الفئة'),
                        self::text('label_diameter', 'تسمية: القطر'),
                        self::text('label_material', 'تسمية: المادة'),
                        self::text('btn_quote', 'زر عرض السعر'),
                        self::text('btn_dealer', 'زر أقرب موزع'),
                        self::text('wa_text', 'رسالة واتساب', 'المتغيرات: {product} و{system}.')->columnSpanFull(),
                    ])->statePath('sheet')->columns(2),
                ]),
            ])->statePath('products'),
        ]);
    }

    protected static function pipesTab(): Tab
    {
        return Tab::make('المواسير')->icon('heroicon-o-arrows-right-left')->schema([
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                Repeater::make('slides')->label('الشرائح')->schema([
                    self::text('tag', 'الوسم'),
                    ColorPicker::make('tag_bg')->label('لون خلفية الوسم'),
                    ColorPicker::make('tag_fg')->label('لون نص الوسم'),
                    self::text('title', 'العنوان')->columnSpanFull(),
                    self::area('text', 'النص', 3, self::MARKERS_HELP)->columnSpanFull(),
                    Repeater::make('chips')->label('الوسوم الصغيرة')->schema([
                        TextInput::make('text')->label('النص')->required(),
                    ])->columnSpanFull()->reorderable(),
                    self::image('image', 'صورة الماسورة'),
                    self::text('alt', 'النص البديل للصورة'),
                    Repeater::make('callouts')->label('الملاحظات على الصورة')->schema([
                        TextInput::make('text')->label('النص')->required(),
                        TextInput::make('style')->label('الموضع (CSS)')->helperText('مثال: top:16%;right:4%'),
                        ColorPicker::make('dot')->label('لون النقطة'),
                        Toggle::make('border')->label('حد حول النقطة')->inline(false),
                    ])->columns(4)->columnSpanFull()->reorderable(),
                ])->columns(3)->reorderable()->collapsible()->minItems(1)->maxItems(6)->itemLabel(fn (array $state) => $state['title'] ?? null),
            ])->statePath('pipes'),
        ]);
    }

    protected static function qualityTab(): Tab
    {
        return Tab::make('الجودة')->icon('heroicon-o-check-badge')->schema([
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                self::text('kicker', 'العنوان الصغير'),
                self::text('title', 'العنوان'),
                self::text('lead', 'النص التمهيدي'),
                self::text('hint', 'تلميح قلب الشهادة'),
                Repeater::make('certs')->label('الشهادات')->schema([
                    Select::make('icon')->label('رمز الختم')->options(['check' => 'علامة صح', 'leaf' => 'ورقة', 'shield' => 'درع'])->required(),
                    self::text('code', 'الرمز (ISO 9001)'),
                    self::text('scope', 'النطاق'),
                    self::text('small_top', 'سطر علوي صغير'),
                    self::text('small_bottom', 'سطر سفلي صغير'),
                    self::text('back_title', 'عنوان الوجه الخلفي'),
                    self::area('back_text', 'نص الوجه الخلفي', 3)->columnSpanFull(),
                ])->columns(3)->reorderable()->collapsible()->minItems(1)->maxItems(5)->itemLabel(fn (array $state) => $state['code'] ?? null),
                Repeater::make('labs')->label('بطاقات المختبر')->schema([
                    Select::make('anim')->label('الحركة')->options([
                        'gauge' => 'مقياس الضغط', 'press' => 'الانضغاط', 'flask' => 'فحص المواد', 'stretch' => 'الشد',
                    ])->required(),
                    self::text('title', 'العنوان'),
                    self::text('text', 'النص'),
                ])->columns(3)->reorderable()->minItems(1)->maxItems(8)->itemLabel(fn (array $state) => $state['title'] ?? null),
            ])->statePath('quality'),
        ]);
    }

    protected static function mapTab(): Tab
    {
        return Tab::make('الانتشار')->icon('heroicon-o-map')->schema([
            Placeholder::make('map_note')->hiddenLabel()->content(new HtmlString(
                'المدن على الخريطة تُدار من <b>الموقع والمحتوى ← مدن الخريطة</b> (الإحداثيات، المركز الرئيسي، الترتيب). المدينة الأولى هي نقطة انطلاق الخطوط.'
            )),
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                self::text('kicker', 'العنوان الصغير'),
                self::text('title', 'العنوان', self::MARKERS_HELP),
                self::text('lead', 'النص التمهيدي'),
                self::text('sea_label', 'نص البحر على الخريطة'),
                self::text('map_label', 'وصف الخريطة (إتاحة)'),
                self::text('button', 'زر بطاقة المدينة'),
                self::text('city_default_text', 'نص المدينة الافتراضي', 'المتغير: {city}'),
                self::text('wa_text', 'رسالة واتساب للمدينة', 'المتغير: {city}'),
            ])->statePath('map')->columns(2),
        ]);
    }

    protected static function networkTab(): Tab
    {
        $icons = ['factory' => 'مصنع', 'truck' => 'شاحنة', 'store' => 'متجر', 'wrench' => 'مفتاح', 'user' => 'شخص'];

        return Tab::make('التعاملات')->icon('heroicon-o-banknotes')->schema([
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                self::text('kicker', 'العنوان الصغير'),
                self::text('title', 'العنوان'),
                self::area('lead', 'النص التمهيدي', 2)->columnSpanFull(),
                self::text('coin', 'نص العملة المتحركة'),
                Repeater::make('nodes')->label('سلسلة التوزيع (4 مراحل)')->schema([
                    Select::make('icon')->label('الأيقونة')->options($icons)->required(),
                    self::text('title', 'العنوان'),
                    self::text('sub', 'الوصف'),
                ])->columns(3)->reorderable()->minItems(4)->maxItems(4)->itemLabel(fn (array $state) => $state['title'] ?? null),
                Section::make('قيمة النقطة')->schema([
                    self::text('points_title', 'العنوان'),
                    self::text('points_value', 'القيمة'),
                    self::text('points_unit', 'العملة'),
                    self::text('points_text', 'الوصف')->columnSpanFull(),
                    Repeater::make('points_rows')->label('جدول الأمثلة')->schema([
                        self::text('label', 'المنتج', self::MARKERS_HELP),
                        self::text('value', 'النقاط'),
                    ])->columns(2)->columnSpanFull()->reorderable(),
                ])->columns(3),
                Repeater::make('portals')->label('البوابات')->schema([
                    Select::make('icon')->label('الأيقونة')->options($icons)->required(),
                    self::text('title', 'العنوان'),
                    self::text('text', 'الوصف'),
                    self::text('url', 'الرابط', 'اتركه فارغًا لاستخدام صفحة البوابة الداخلية.')->columnSpanFull(),
                ])->columns(3)->reorderable()->minItems(1)->maxItems(5)->itemLabel(fn (array $state) => $state['title'] ?? null),
            ])->statePath('network'),
        ]);
    }

    protected static function distributorsTab(): Tab
    {
        return Tab::make('شبكة الموزعين')->icon('heroicon-o-building-storefront')->schema([
            Section::make('قائمة الموزعين')->description('تُسحب الأسماء والشعارات والمدن تلقائيًا من حسابات تجّار الجملة المعتمدين والنشطين. للتحكم في الظهور استخدم مفتاح «إظهار في شبكة الموزعين» و«أهم الموزعين» داخل حساب الموزع.')->schema([])->columns(1),
            Group::make([
                Section::make('القسم في الصفحة الرئيسية')->schema([
                    self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                    self::text('kicker', 'العنوان الصغير'),
                    self::text('title', 'العنوان'),
                    self::text('cta', 'نص زر «كل الموزعين»'),
                    self::area('lead', 'النص التمهيدي', 2)->columnSpanFull(),
                    self::text('stat_distributors', 'عنوان عدّاد الموزعين'),
                    self::text('stat_cities', 'عنوان عدّاد المدن'),
                    self::text('marquee_label', 'وصف شريط الشعارات (للقارئ الصوتي)'),
                ])->columns(2),
                Section::make('بطاقة الموزع')->schema([
                    self::text('badge', 'شارة الاعتماد'),
                    self::text('featured_badge', 'شارة الموزع المميز'),
                    self::text('whatsapp', 'زر واتساب'),
                    self::text('call', 'زر الاتصال'),
                    self::text('location', 'زر الموقع'),
                    self::text('default_blurb', 'وصف افتراضي', 'يظهر لو لم يكتب الموزع وصفًا.')->columnSpanFull(),
                    self::text('wa_text', 'رسالة واتساب الجاهزة', 'استخدم {name} لاسم الموزع.')->columnSpanFull(),
                ])->columns(3),
                Section::make('صفحة الموزعين الكاملة')->schema([
                    self::text('page_title', 'عنوان الصفحة (title)')->columnSpanFull(),
                    self::area('page_description', 'وصف الصفحة (description)', 2)->columnSpanFull(),
                    self::text('page_heading', 'العنوان الرئيسي'),
                    self::text('back', 'نص رابط العودة'),
                    self::area('page_lead', 'النص التمهيدي', 2)->columnSpanFull(),
                    self::text('search_label', 'عنوان حقل البحث'),
                    self::text('search_placeholder', 'نص حقل البحث'),
                    self::text('all_cities', 'زر «كل المدن»'),
                    self::text('only_featured', 'زر «المميزون فقط»'),
                    self::text('count_text', 'كلمة العدّاد'),
                    self::text('empty_title', 'عنوان «لا نتائج»'),
                    self::text('empty_reset', 'زر إظهار الكل'),
                    self::text('empty_text', 'نص «لا نتائج»')->columnSpanFull(),
                    self::text('none_title', 'عنوان «لا يوجد موزعون بعد»'),
                    self::text('none_text', 'نص «لا يوجد موزعون بعد»')->columnSpanFull(),
                ])->columns(2),
                Section::make('دعوة الانضمام')->schema([
                    self::text('join_title', 'العنوان'),
                    self::text('join_button', 'نص الزر'),
                    self::text('join_text', 'النص')->columnSpanFull(),
                    self::text('join_url', 'رابط الزر', 'اتركه فارغًا لفتح قسم التواصل في الصفحة الرئيسية.')->columnSpanFull(),
                ])->columns(2),
            ])->statePath('distributors'),
        ]);
    }

    protected static function loginTab(): Tab
    {
        $icons = ['truck' => 'شاحنة', 'store' => 'متجر', 'wrench' => 'مفتاح', 'user' => 'شخص', 'factory' => 'مصنع'];
        $kinds = [
            'distributor' => 'موزع الجملة',
            'trader' => 'تاجر التجزئة',
            'plumber' => 'السبّاك (رابط التطبيق)',
            'custom' => 'رابط مخصص',
        ];

        return Tab::make('دخول النظام')->icon('heroicon-o-arrow-right-on-rectangle')->schema([
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                self::text('kicker', 'العنوان الصغير'),
                self::text('title', 'العنوان'),
                self::text('enter', 'نص الزر الافتراضي'),
                self::area('lead', 'النص التمهيدي', 2)->columnSpanFull(),
                Repeater::make('items')->label('بطاقات الدخول (تظهر في الهيدر والقسم والفوتر)')->schema([
                    Select::make('kind')->label('نوع الحساب')->options($kinds)->required()
                        ->helperText('يحدد الرابط تلقائيًا. السبّاك يستخدم رابط التطبيق PLUMBER_APP_URL إن وُجد وإلا قسم التطبيق.'),
                    Select::make('icon')->label('الأيقونة')->options($icons)->required(),
                    self::text('title', 'العنوان'),
                    self::text('button', 'نص الزر'),
                    self::text('text', 'الوصف')->columnSpanFull(),
                    self::text('url', 'رابط مخصص (اختياري)', 'اتركه فارغًا لاستخدام الرابط التلقائي حسب نوع الحساب.')->columnSpanFull(),
                ])->columns(2)->columnSpanFull()->reorderable()->minItems(1)->maxItems(6)->itemLabel(fn (array $state) => $state['title'] ?? null),
            ])->columns(2)->statePath('login'),
        ]);
    }

    protected static function appTab(): Tab
    {
        return Tab::make('التطبيق')->icon('heroicon-o-device-phone-mobile')->schema([
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                self::text('kicker', 'العنوان الصغير'),
                self::text('title', 'العنوان'),
                self::area('lead', 'النص التمهيدي', 2)->columnSpanFull(),
                self::text('demo', 'ملاحظة تحت الهواتف')->columnSpanFull(),
                Repeater::make('features')->label('مميزات التطبيق')->schema([
                    TextInput::make('text')->label('النص')->required(),
                ])->reorderable()->columnSpanFull(),

                Section::make('الهاتف الأول — الرئيسية')->schema([
                    Group::make([
                        self::text('greeting', 'التحية'),
                        self::text('heading', 'السؤال'),
                        self::text('cta_title', 'عنوان البطاقة'),
                        self::text('cta_sub', 'وصف البطاقة'),
                        self::text('cta_btn', 'الزر'),
                        self::text('services_title', 'عنوان الخدمات'),
                        Repeater::make('services')->label('الخدمات (4)')->simple(
                            TextInput::make('name')->required()
                        )->minItems(4)->maxItems(4)->columnSpanFull(),
                        self::text('stores_title', 'عنوان المتاجر'),
                        Repeater::make('stores')->label('المتاجر')->schema([
                            self::image('image', 'الصورة'),
                            self::text('title', 'الاسم'),
                            self::text('sub', 'الوصف'),
                            self::text('distance', 'المسافة'),
                        ])->columns(4)->columnSpanFull()->reorderable()->maxItems(4),
                    ])->statePath('home')->columns(2),
                ]),
                Section::make('الهاتف الثاني — الخريطة')->schema([
                    Group::make([
                        self::text('avatar', 'حرف الصورة الرمزية'),
                        self::text('name', 'اسم الفني'),
                        self::text('sub', 'الوصف'),
                        self::text('eta', 'الوقت'),
                        self::text('eta_unit', 'وحدة الوقت'),
                        self::text('btn', 'زر التأكيد'),
                    ])->statePath('map_phone')->columns(3),
                ]),
                Section::make('الهاتف الثالث — المحفظة')->schema([
                    Group::make([
                        self::text('label', 'عنوان المحفظة'),
                        self::text('unit', 'وحدة النقاط'),
                        TextInput::make('balance')->label('الرصيد المعروض')->numeric()->required(),
                        TextInput::make('rate')->label('قيمة النقطة بالعملة')->numeric()->required(),
                        self::text('currency', 'العملة'),
                        self::text('scan_title', 'عنوان المسح'),
                        self::text('scan_sub', 'وصف المسح'),
                        Repeater::make('txs')->label('العمليات')->schema([
                            self::image('image', 'الصورة'),
                            self::text('title', 'المنتج'),
                            self::text('sub', 'الوصف'),
                            self::text('value', 'النقاط'),
                        ])->columns(4)->columnSpanFull()->reorderable()->maxItems(4),
                    ])->statePath('wallet')->columns(3),
                ]),
            ])->statePath('app'),
        ]);
    }

    protected static function contactTab(): Tab
    {
        return Tab::make('التواصل')->icon('heroicon-o-phone')->schema([
            Group::make([
                self::text('title_short', 'عنوان الشريط العلوي بالموبايل'),
                self::text('kicker', 'العنوان الصغير'),
                self::text('title', 'العنوان'),
                Section::make('بيانات التواصل')->schema([
                    self::text('whatsapp_label', 'تسمية الواتساب'),
                    self::text('whatsapp_display', 'رقم الواتساب (للعرض)'),
                    self::text('whatsapp_number', 'رقم الواتساب (للروابط)', 'بصيغة دولية بدون +، مثل 218947007555. يُستخدم في كل أزرار واتساب بالصفحة.'),
                    self::text('phone_label', 'تسمية الهاتف'),
                    self::text('phone_display', 'رقم الهاتف (للعرض)'),
                    self::text('phone_number', 'رقم الهاتف (للاتصال)', 'مثل +218927007555'),
                    self::text('email_label', 'تسمية البريد'),
                    self::text('email', 'البريد الإلكتروني'),
                    self::text('address_label', 'تسمية العنوان'),
                    self::text('address', 'العنوان')->columnSpanFull(),
                    self::text('hours_label', 'تسمية ساعات العمل'),
                    self::text('hours', 'ساعات العمل', self::MARKERS_HELP),
                ])->columns(3),
                Section::make('نموذج الانضمام')->schema([
                    Group::make([
                        self::text('title', 'العنوان'),
                        self::text('label_name', 'تسمية الاسم'),
                        self::text('label_city', 'تسمية المدينة'),
                        self::text('label_role', 'تسمية الصفة'),
                        self::text('label_msg', 'تسمية الرسالة'),
                        self::text('other_city', 'خيار مدينة أخرى'),
                        self::text('submit', 'زر الإرسال'),
                        self::text('ready', 'زر فتح واتساب'),
                        self::text('wa_greeting', 'أول سطر في رسالة واتساب'),
                        Repeater::make('roles')->label('خيارات الصفة')->schema([
                            TextInput::make('text')->label('النص')->required(),
                        ])->columnSpanFull()->reorderable()->minItems(1),
                    ])->statePath('form')->columns(3),
                ]),
            ])->statePath('contact'),
        ]);
    }

    // ------------------------------------------------------------- helpers

    /** @return array<int, \Filament\Forms\Components\Component> */
    protected static function systemFields(): array
    {
        return [
            self::text('name', 'اسم النظام'),
            self::text('small', 'النص الصغير', self::MARKERS_HELP),
            self::text('diameter', 'القطر القياسي'),
            TextInput::make('fit')->label('عدد قطع الملحقات')->numeric()->required(),
            TextInput::make('pipe')->label('عدد مقاسات المواسير')->numeric()->required(),
            self::text('material', 'المادة'),
        ];
    }

    protected static function text(string $name, string $label, ?string $help = null): TextInput
    {
        return TextInput::make($name)->label($label)->maxLength(500)
            ->extraInputAttributes(['dir' => 'rtl'])
            ->helperText($help);
    }

    protected static function area(string $name, string $label, int $rows = 3, ?string $help = null): Textarea
    {
        return Textarea::make($name)->label($label)->rows($rows)->maxLength(2000)
            ->extraInputAttributes(['dir' => 'rtl'])
            ->helperText($help);
    }

    protected static function image(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)->label($label)
            ->image()
            ->disk('public')
            ->directory('home')
            ->visibility('public')
            ->maxSize(6144)
            ->imagePreviewHeight('90');
    }
}
