<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Every string / image / list of the MG home page exactly as designed.
 *
 * Whatever the admin leaves empty falls back to these values, so the page
 * always renders identical to the approved design.
 *
 * Text markers (see HomeText): [[x]] = LTR run, [[*x]] = bold white LTR run,
 * [[hl:x]] = highlighted words in the vision paragraph.
 */
final class HomeContentDefaults
{
    public const ASSET_DIR = 'home';

    /** @return array<string, mixed> */
    public static function content(): array
    {
        return [
            'seo' => [
                'title' => 'MG | أنابيب وملحقات صناعة ليبية',
                'description' => 'MG — أكثر من 258 منتجًا من الأنابيب والملحقات بالنظامين الأوروبي والأمريكي. صناعة ليبية منذ 2010.',
            ],
            'brand' => [
                'logo' => self::ASSET_DIR.'/logo.webp',
                'name' => 'MG',
                'sub' => 'مواسير وملحقات إم جي',
                'footer_name' => 'MG · مواسير وملحقات إم جي',
                'footer_sub' => 'شركة الراجحا للصناعات البلاستيكية · MG Plastic',
                'copyright' => 'MG. جميع الحقوق محفوظة.',
                'cta_text' => 'انضم لشبكة MG',
                'cta_url' => '#contact',
                'login_text' => 'دخول',
            ],
            'nav' => [
                'story' => 'من نحن',
                'vision' => 'رؤيتنا',
                'products' => 'المنتجات',
                'quality' => 'الجودة',
                'map' => 'انتشارنا',
                'distributors' => 'الموزعون',
                'network' => 'التعاملات',
                'app' => 'التطبيق',
            ],
            'tabbar' => [
                'home' => 'الرئيسية',
                'story' => 'من نحن',
                'products' => 'المنتجات',
                'quality' => 'الجودة',
                'contact' => 'تواصل',
            ],
            'hero' => [
                'title_short' => 'MG',
                'badge' => '2010',
                'tag' => 'صناعة ليبية · طرابلس ومصراتة',
                'line1' => 'صُنعت في ليبيا.',
                'line2' => 'لتدوم في كل بيت.',
                'sub' => 'أكثر من [[*258]] منتجًا من الأنابيب والملحقات بالنظامين الأوروبي والأمريكي، ومنظومة واحدة تربط المصنع بالموزع والتاجر والسبّاك.',
                'cta1_text' => 'شاهد المنتجات',
                'cta1_url' => '#products',
                'cta2_text' => 'قصة MG',
                'cta2_url' => '#story',
                'ghost' => 'MG',
                'drag_hint' => 'اسحب لتدوير المنتجات',
                'stage_label' => 'منتجات MG — اسحب للتدوير',
                'stats' => [
                    ['value' => 15, 'prefix' => '+', 'label' => 'سنة صناعة'],
                    ['value' => 30, 'prefix' => '+', 'label' => 'مدينة'],
                    ['value' => 500, 'prefix' => '+', 'label' => 'سبّاك مسجّل'],
                ],
                'orbit' => array_map(
                    fn (string $i) => ['image' => self::img($i)],
                    ['p00', 'p02', 'p25', 'p03', 'p11', 'p05', 'p22', 'p10', 'p13', 'p07'],
                ),
            ],
            'story' => [
                'title_short' => 'من نحن',
                'panels' => [
                    [
                        'year' => '2010',
                        'kicker' => 'البداية · طرابلس',
                        'title' => 'مصنع ليبي لأدوات السباكة، برؤية واضحة.',
                        'text' => 'منتجات سباكة تنافس المستورد بجودة يُعتمد عليها وسعر مناسب. من هنا بدأت MG Plastic.',
                        'chips' => [
                            ['text' => 'أنابيب PVC'], ['text' => 'ملحقات السباكة'], ['text' => 'مواسير الخط الذهبي'],
                        ],
                        'images' => [
                            ['image' => self::img('p22'), 'style' => 'bottom:8%;left:6%', 'par' => '1.2'],
                        ],
                    ],
                    [
                        'year' => '2012',
                        'kicker' => 'التوسّع · الراجحا للصناعات البلاستيكية',
                        'title' => 'خط ثانٍ متخصص في أنظمة الصرف الصحي.',
                        'text' => 'أنابيب UPVC البيضاء وملحقاتها بضغوط ومقاسات متعددة، لخدمة السوق المحلي والإقليمي ومشاريع البنية التحتية.',
                        'chips' => [
                            ['text' => 'UPVC'], ['text' => 'صرف صحي'], ['text' => 'ضغوط متعددة'],
                        ],
                        'images' => [
                            ['image' => self::img('p02'), 'style' => 'top:14%;left:8%', 'par' => '-1'],
                            ['image' => self::img('p00'), 'style' => 'bottom:8%;left:24%;width:140px', 'par' => '1.4'],
                        ],
                    ],
                    [
                        'year' => '2013',
                        'kicker' => 'الإنتاج · نظامان',
                        'title' => 'الأوروبي [[110]] والأمريكي [[114]]، تحت سقف واحد.',
                        'text' => 'بدأ الإنتاج بالمعيارين، مع مختبر جودة متكامل يديره مهندسون متخصصون — ليجد كل مشروع في ليبيا نظامه عند MG.',
                        'chips' => [
                            ['text' => '● النظام الأوروبي', 'border' => 'rgba(224,38,43,.6)'],
                            ['text' => '● النظام الأمريكي', 'border' => 'rgba(20,168,90,.6)'],
                        ],
                        'images' => [
                            ['image' => self::img('p03'), 'style' => 'top:12%;left:6%', 'par' => '1'],
                            ['image' => self::img('p11'), 'style' => 'bottom:10%;left:22%;width:150px', 'par' => '-1.3'],
                        ],
                    ],
                    [
                        'year' => 'ISO',
                        'kicker' => 'الاعتماد',
                        'title' => 'ثلاث شهادات دولية: الجودة، البيئة، والسلامة.',
                        'text' => 'ISO 9001 و ISO 14001 و ISO 45001 — التزام موثّق بأن كل قطعة تخرج من مصانعنا تُصنع وتُختبر بمعايير عالمية.',
                        'chips' => [
                            ['text' => 'ISO 9001'], ['text' => 'ISO 14001'], ['text' => 'ISO 45001'],
                        ],
                        'images' => [
                            ['image' => self::img('p25'), 'style' => 'bottom:12%;left:5%;width:260px', 'par' => '1.1'],
                        ],
                    ],
                ],
                'showroom' => [
                    'image' => self::img('showroom'),
                    'alt' => 'صالة عرض MG في مصراتة',
                    'kicker' => 'اليوم · مصراتة',
                    'title' => 'علامة واحدة: MG.',
                    'text' => 'صالة عرض تجمع النظامين — الأحمر للأوروبي والأخضر للأمريكي — وشبكة تمتد لأكثر من [[30]] مدينة ليبية.',
                ],
            ],
            'vision' => [
                'title_short' => 'رؤيتنا ورسالتنا',
                'kicker' => 'رؤيتنا',
                'text' => 'أن يصبح المنتج الليبي [[hl:معيارًا للجودة]] لا بديلًا عن المستورد، وأن تكون MG [[hl:الخيار الأول]] لكل شبكة مياه وصرف في ليبيا والمنطقة.',
                'sound_enable' => 'شغّل صوت الآلة الكاتبة',
                'sound_on' => 'الصوت يعمل',
                'sound_off' => 'الصوت متوقف',
                'replay' => 'أعد الكتابة',
                'pillars' => [
                    [
                        'icon' => 'eye', 'featured' => true, 'title' => 'رسالتنا',
                        'text' => 'نصنع أنابيب وملحقات بالمعيارين الأوروبي والأمريكي، نختبر كل دفعة في مختبرنا، ونوصلها عبر شبكة موزعين معتمدين إلى البيوت ومشاريع البنية التحتية.',
                    ],
                    [
                        'icon' => 'factory', 'featured' => false, 'title' => 'صناعة محلية بمعايير عالمية',
                        'text' => 'نظامان كاملان تحت سقف واحد، وثلاث شهادات ISO للجودة والبيئة والسلامة المهنية.',
                    ],
                    [
                        'icon' => 'plumber', 'featured' => false, 'title' => 'السبّاك شريكنا',
                        'text' => 'نظام نقاط يكافئ السبّاك على كل منتج، وتطبيق يوصله بعملائه، وملتقيات مهنية تبدأ من مصراتة إلى كل مدن ليبيا.',
                    ],
                ],
            ],
            'products' => [
                'title_short' => 'المنتجات',
                'kicker' => 'المنتجات',
                'title' => 'جدار من الحلول، لكل نظام لونه.',
                'systems' => [
                    'eu' => ['name' => 'النظام الأوروبي', 'small' => 'قطر [[110]]', 'diameter' => '110', 'fit' => 109, 'pipe' => 15, 'material' => 'UPVC'],
                    'us' => ['name' => 'النظام الأمريكي', 'small' => 'قطر [[114]]', 'diameter' => '114', 'fit' => 104, 'pipe' => 14, 'material' => 'UPVC'],
                ],
                'meta_fit' => 'قطعة ملحقات',
                'meta_pipe' => 'مقاس مواسير',
                'meta_diameter' => 'القطر القياسي',
                'meta_material' => 'المادة',
                'catalog_text' => 'الكتالوج الكامل · [[258]] منتجًا',
                'catalog_url' => 'https://mg-plastic.com/',
                'quote_text' => 'اطلب عرض سعر',
                'quote_url' => '#contact',
                'wall' => self::products(),
                'sheet' => [
                    'pipe_desc' => 'من مواسير MG المصنوعة في ليبيا، مطبوع عليها شعار MG على طولها.',
                    'fit_desc' => 'قطعة من ملحقات {system} — UPVC أبيض بشعار MG، ضمن أكثر من {fit} قطعة في هذا النظام.',
                    'label_system' => 'النظام',
                    'label_type' => 'الفئة',
                    'label_diameter' => 'القطر القياسي',
                    'label_material' => 'المادة',
                    'btn_quote' => 'اطلب عرض سعر',
                    'btn_dealer' => 'أقرب موزع',
                    'wa_text' => 'مرحبًا MG، أرغب في عرض سعر لـ: {product} ({system})',
                ],
            ],
            'pipes' => [
                'title_short' => 'المواسير',
                'slides' => [
                    [
                        'tag' => '● مواسير الخط الذهبي', 'tag_bg' => '#E2B33C', 'tag_fg' => '#4A3300',
                        'title' => 'الخط الذهبي. توقيع MG على كل ماسورة.',
                        'text' => 'عائلة من [[15]] مقاسًا من [[1]] بوصة حتى [[160]]، تتعرّف عليها من خطها الذهبي المطبوع على طولها.',
                        'chips' => [['text' => 'من [[1"]] إلى [[160]]'], ['text' => 'PAR 6 · PAR 10'], ['text' => 'طباعة MG على الطول']],
                        'image' => self::img('p22'), 'alt' => 'مواسير الخط الذهبي MG',
                        'callouts' => [
                            ['text' => 'الخط الذهبي', 'style' => 'top:16%;right:4%', 'dot' => '#E2B33C', 'border' => false],
                        ],
                    ],
                    [
                        'tag' => '● ثلاث طبقات', 'tag_bg' => '#E0262B', 'tag_fg' => '#FFFFFF',
                        'title' => 'ماسورة كاتمة للصوت، بثلاث طبقات.',
                        'text' => 'ماسورة صرف بثلاث طبقات تقلّل صوت سريان المياه داخل الجدران — متاحة بالنظامين وبمقاسات حتى [[160]].',
                        'chips' => [['text' => '[[75 · 90 · 110 · 160]]'], ['text' => 'النظام الأوروبي'], ['text' => '[[6"]] للنظام الأمريكي']],
                        'image' => self::img('p25'), 'alt' => 'ماسورة ثلاث طبقات كاتمة للصوت MG',
                        'callouts' => [
                            ['text' => 'طبقة داخلية ملساء', 'style' => 'top:20%;right:10%', 'dot' => '#FFFFFF', 'border' => true],
                            ['text' => 'طبقة وسطى', 'style' => 'top:44%;left:2%', 'dot' => '#E0262B', 'border' => false],
                            ['text' => 'طبقة خارجية', 'style' => 'bottom:20%;right:20%', 'dot' => '#E7EBF2', 'border' => true],
                        ],
                    ],
                    [
                        'tag' => '● الكهرباء والتكييف', 'tag_bg' => '#14A85A', 'tag_fg' => '#FFFFFF',
                        'title' => 'مواسير للكهرباء والتكييف أيضًا.',
                        'text' => 'من النظام الأمريكي: مواسير كهربائية بمقاسات [[1.5]] و[[2]] بوصة، وماسورة [[1]] بوصة مخصصة للتكييف.',
                        'chips' => [['text' => 'كهربائي [[1.5" · 2"]]'], ['text' => 'تكييف [[1"]]'], ['text' => 'PVC-U']],
                        'image' => self::img('p28'), 'alt' => 'مواسير كهربائية MG',
                        'callouts' => [
                            ['text' => 'PVC-U · كهرباء', 'style' => 'top:18%;right:8%', 'dot' => '#14A85A', 'border' => false],
                        ],
                    ],
                ],
            ],
            'quality' => [
                'title_short' => 'الجودة والشهادات',
                'kicker' => 'الجودة والشهادات',
                'title' => 'ثلاث شهادات دولية، ومختبر لا يمرّر شيئًا.',
                'lead' => 'المس أي شهادة لمعرفة نطاقها.',
                'hint' => 'اضغط على الشهادة لقلبها',
                'certs' => [
                    ['icon' => 'check', 'code' => 'ISO 9001', 'scope' => 'نظام إدارة الجودة', 'small_top' => 'CERTIFIED MANAGEMENT SYSTEM', 'small_bottom' => 'MG · LIBYA', 'back_title' => 'إدارة الجودة', 'back_text' => 'نظام موثّق يضمن ثبات جودة المنتج من المادة الخام حتى التسليم، مع تحسين مستمر للعمليات.'],
                    ['icon' => 'leaf', 'code' => 'ISO 14001', 'scope' => 'نظام الإدارة البيئية', 'small_top' => 'CERTIFIED MANAGEMENT SYSTEM', 'small_bottom' => 'MG · LIBYA', 'back_title' => 'الإدارة البيئية', 'back_text' => 'التزام بتقليل الأثر البيئي لعمليات التصنيع وإدارة الموارد والمخلفات بمسؤولية.'],
                    ['icon' => 'shield', 'code' => 'ISO 45001', 'scope' => 'السلامة والصحة المهنية', 'small_top' => 'CERTIFIED MANAGEMENT SYSTEM', 'small_bottom' => 'MG · LIBYA', 'back_title' => 'السلامة المهنية', 'back_text' => 'بيئة عمل آمنة لفرقنا في المصانع، بإجراءات موثّقة للوقاية من المخاطر.'],
                ],
                'labs' => [
                    ['anim' => 'gauge', 'title' => 'الضغط الهيدروستاتيكي', 'text' => 'تحمّل ضغط المياه الداخلي لفترة ممتدة.'],
                    ['anim' => 'press', 'title' => 'الانضغاط', 'text' => 'مقاومة الماسورة للأحمال الخارجية.'],
                    ['anim' => 'flask', 'title' => 'فحص المواد الخام', 'text' => 'مطابقة المادة قبل دخول خط الإنتاج.'],
                    ['anim' => 'stretch', 'title' => 'الشد', 'text' => 'متانة المادة تحت قوى السحب.'],
                ],
            ],
            'map' => [
                'title_short' => 'انتشارنا',
                'kicker' => 'انتشارنا',
                'title' => 'من مصراتة إلى أكثر من [[30]] مدينة.',
                'lead' => 'اختر مدينتك وتواصل معنا لمعرفة أقرب موزع معتمد.',
                'sea_label' => 'البحر المتوسط',
                'button' => 'اسأل عن أقرب موزع',
                'city_default_text' => 'تواصل معنا لمعرفة أقرب موزع أو تاجر معتمد لمنتجات MG في {city}.',
                'wa_text' => 'مرحبًا MG، أبحث عن أقرب موزع في {city}',
                'map_label' => 'خريطة ليبيا وشبكة توزيع MG',
            ],
            'network' => [
                'title_short' => 'التعاملات',
                'kicker' => 'التعاملات وشبكة MG',
                'title' => 'كل قطعة تتحرك في الشبكة، تكافئ من ركّبها.',
                'lead' => 'نظام نقاط يمرّ من المصنع إلى الموزع والتاجر، ويصل إلى السبّاك الذي يجمع النقاط على منتجات MG ويستبدلها نقدًا.',
                'coin' => 'MG',
                'nodes' => [
                    ['icon' => 'factory', 'title' => 'المصنع', 'sub' => 'إنتاج واختبار'],
                    ['icon' => 'truck', 'title' => 'الموزع', 'sub' => 'جملة معتمد'],
                    ['icon' => 'store', 'title' => 'التاجر', 'sub' => 'بيع تجزئة'],
                    ['icon' => 'wrench', 'title' => 'السبّاك', 'sub' => 'يجمع ويستبدل'],
                ],
                'points_title' => 'قيمة النقطة',
                'points_value' => '0.05',
                'points_unit' => 'د.ل',
                'points_text' => 'لكل نقطة يجمعها السبّاك، وفق نظام نقاط ثابت لكل منتج.',
                'points_rows' => [
                    ['label' => 'ماسورة [[160]] خط ذهبي', 'value' => '230.3 نقطة'],
                    ['label' => 'كوع [[90°]] – [[3]] بوصة', 'value' => '9.412 نقطة'],
                ],
                'portals' => [
                    ['icon' => 'truck', 'title' => 'بوابة الموزع', 'text' => 'إدارة الطلبات والمخزون والنقاط', 'url' => ''],
                    ['icon' => 'store', 'title' => 'بوابة التاجر', 'text' => 'اطلب من موزعك وتابع نقاط عملائك', 'url' => ''],
                    ['icon' => 'user', 'title' => 'دخول النظام', 'text' => 'للسبّاكين المسجّلين في نظام النقاط', 'url' => ''],
                ],
            ],
            'distributors' => [
                'title_short' => 'شبكة الموزعين',
                'kicker' => 'شبكة الموزعين',
                'title' => 'أقرب موزع معتمد لك، في مدينتك.',
                'lead' => 'تجّار جملة معتمدون من MG في مدن ليبيا — منتجات أصلية بضمان المصنع وأسعار جملة وتوصيل سريع.',
                'stat_distributors' => 'موزع معتمد',
                'stat_cities' => 'مدينة',
                'marquee_label' => 'موزعونا المعتمدون',
                'cta' => 'تصفّح كل الموزعين',
                'badge' => 'تاجر جملة معتمد',
                'featured_badge' => 'موزع مميز',
                'default_blurb' => 'موزع جملة معتمد لمنتجات MG — أنابيب وملحقات أصلية بضمان المصنع.',
                'whatsapp' => 'واتساب',
                'call' => 'اتصال',
                'location' => 'الموقع',
                'wa_text' => 'مرحبًا {name}، أود الاستفسار عن منتجات MG.',
                'page_title' => 'شبكة موزعي MG المعتمدين | أنابيب وملحقات صناعة ليبية',
                'page_description' => 'ابحث عن أقرب تاجر جملة معتمد لمنتجات MG في مدينتك وتواصل معه مباشرة عبر واتساب أو الهاتف.',
                'page_heading' => 'شبكة موزعي MG',
                'page_lead' => 'اختر مدينتك وتواصل مباشرة مع تاجر الجملة المعتمد الأقرب إليك — منتجات أصلية بضمان المصنع.',
                'back' => 'الرئيسية',
                'search_label' => 'ابحث عن موزع',
                'search_placeholder' => 'ابحث باسم الموزع أو المدينة…',
                'all_cities' => 'كل المدن',
                'only_featured' => 'المميزون فقط',
                'count_text' => 'موزع',
                'empty_title' => 'لا يوجد موزع مطابق لبحثك',
                'empty_text' => 'جرّب مدينة أخرى أو اكتب جزءًا من الاسم، أو تواصل معنا ونرشدك لأقرب موزع.',
                'empty_reset' => 'إظهار كل الموزعين',
                'none_title' => 'نعمل على إضافة موزعين جدد',
                'none_text' => 'ستظهر هنا قائمة الموزعين المعتمدين قريبًا — تواصل معنا لمعرفة أقرب نقطة بيع.',
                'join_title' => 'هل أنت تاجر جملة؟',
                'join_text' => 'انضم إلى شبكة MG واحصل على أسعار الجملة، ونقاط السبّاكين، ولوحة تحكم كاملة للطلبات والمخزون.',
                'join_button' => 'انضم لشبكة MG',
                'join_url' => '',
            ],
            'login' => [
                'title_short' => 'دخول النظام',
                'kicker' => 'دخول النظام',
                'title' => 'ادخل إلى حسابك بضغطة واحدة.',
                'lead' => 'اختر نوع حسابك للوصول مباشرة إلى لوحتك — للموزعين والتجار والسبّاكين.',
                'enter' => 'دخول',
                'items' => [
                    ['kind' => 'distributor', 'icon' => 'truck', 'title' => 'موزع الجملة', 'text' => 'إدارة الطلبات والمخزون والفواتير والنقاط', 'button' => 'دخول الموزع', 'url' => ''],
                    ['kind' => 'trader', 'icon' => 'store', 'title' => 'تاجر التجزئة', 'text' => 'نقطة البيع وتوزيع النقاط ومتابعة السبّاكين', 'button' => 'دخول التاجر', 'url' => ''],
                    ['kind' => 'plumber', 'icon' => 'wrench', 'title' => 'السبّاك', 'text' => 'محفظة النقاط وطلبات السحب عبر تطبيق السبّاك', 'button' => 'دخول السبّاك', 'url' => ''],
                ],
            ],
            'app' => [
                'title_short' => 'تطبيق سباكين MG',
                'kicker' => 'تطبيق سباكين MG',
                'title' => 'سبّاكك على بُعد دقائق.',
                'lead' => 'أول تطبيق في ليبيا يربط العملاء بالسبّاكين وفنيي الصيانة المنزلية — ويحفظ نقاط السبّاك في محفظة واحدة.',
                'demo' => 'واجهات توضيحية للتطبيق · قيم النقاط من كتالوج MG',
                'features' => [
                    ['text' => 'سبّاك خلال دقائق'], ['text' => 'اطلب من أقرب متجر'], ['text' => 'حدّد موقعك'],
                    ['text' => 'قيّم الفني'], ['text' => 'دعم [[24/7]]'],
                ],
                'home' => [
                    'greeting' => 'أهلًا بك 👋',
                    'heading' => 'ماذا تحتاج اليوم؟',
                    'cta_title' => 'اطلب سبّاك الآن',
                    'cta_sub' => 'أقرب فني معتمد يصلك خلال دقائق',
                    'cta_btn' => 'اطلب الآن',
                    'services_title' => 'الخدمات',
                    'services' => ['تسريب', 'تركيب', 'صيانة', 'سخانات'],
                    'stores_title' => 'متاجر قريبة منك',
                    'stores' => [
                        ['image' => self::img('p00'), 'title' => 'متجر معتمد · مصراتة', 'sub' => 'منتجات MG متوفرة', 'distance' => '1.2 كم'],
                        ['image' => self::img('p02'), 'title' => 'متجر معتمد · زليتن', 'sub' => 'منتجات MG متوفرة', 'distance' => '3.5 كم'],
                    ],
                ],
                'map_phone' => [
                    'avatar' => 'س',
                    'name' => 'سبّاك معتمد من MG',
                    'sub' => '★ 4.9 · تسريبات وتركيب',
                    'eta' => '6',
                    'eta_unit' => 'دقائق',
                    'btn' => 'تأكيد الطلب',
                ],
                'wallet' => [
                    'label' => 'محفظة نقاطي',
                    'unit' => 'نقطة',
                    'balance' => 1250.6,
                    'rate' => 0.05,
                    'currency' => 'د.ل',
                    'scan_title' => 'امسح كود المنتج',
                    'scan_sub' => 'أضف النقاط فورًا',
                    'txs' => [
                        ['image' => self::img('p22'), 'title' => 'ماسورة 160 خط ذهبي', 'sub' => 'تاجر معتمد · مصراتة', 'value' => '+230.3'],
                        ['image' => self::img('p11'), 'title' => 'كوع 90° – 3 بوصة', 'sub' => 'تاجر معتمد · مصراتة', 'value' => '+9.412'],
                        ['image' => self::img('p25'), 'title' => 'ماسورة ثلاث طبقات', 'sub' => 'تاجر معتمد · زليتن', 'value' => '+—'],
                    ],
                ],
            ],
            'contact' => [
                'title_short' => 'تواصل',
                'kicker' => 'تواصل',
                'title' => 'موزع، تاجر، سبّاك، أو صاحب مشروع؟',
                'whatsapp_number' => '218947007555',
                'whatsapp_label' => 'واتساب وهاتف',
                'whatsapp_display' => '+218 94 700 7555',
                'phone_label' => 'هاتف',
                'phone_number' => '+218927007555',
                'phone_display' => '092 700 7555',
                'email_label' => 'البريد الإلكتروني',
                'email' => 'info@mg-plastic.ly',
                'address_label' => 'المقر وصالة العرض',
                'address' => 'مصراتة — المنطقة الصناعية، شارع المجمدات خلف مسجد عمر بن الخطاب',
                'hours_label' => 'ساعات العمل',
                'hours' => 'الأحد – الخميس · [[8:00 – 17:00]]',
                'form' => [
                    'title' => 'انضم إلى شبكة MG',
                    'label_name' => 'الاسم الكامل',
                    'label_city' => 'المدينة',
                    'label_role' => 'أنا',
                    'label_msg' => 'رسالتك',
                    'other_city' => 'مدينة أخرى',
                    'roles' => [
                        ['text' => 'سبّاك'], ['text' => 'تاجر تجزئة'], ['text' => 'موزع جملة'],
                        ['text' => 'مقاول / صاحب مشروع'], ['text' => 'عميل'],
                    ],
                    'submit' => 'تجهيز الرسالة',
                    'ready' => 'رسالتك جاهزة — افتح واتساب',
                    'wa_greeting' => 'مرحبًا MG',
                ],
            ],
        ];
    }

    /**
     * Showroom products shown when no product is flagged "show on home" yet.
     *
     * @return list<array{image:string,name:string,system:string,type:string,pipe:bool}>
     */
    public static function products(): array
    {
        $rows = [
            ['p00', 'كوع 90° – 160', 'eu', 'أكواع', 0], ['p01', 'كوع 45° – 160', 'eu', 'أكواع', 0],
            ['p02', 'واي 160', 'eu', 'تفريعات', 0], ['p03', 'مثلث باب 160', 'eu', 'تفريعات', 0],
            ['p04', 'حرف S قطعتين – 110', 'eu', 'سيفونات', 0], ['p05', 'مخفّض من 160 إلى 110', 'eu', 'وصلات', 0],
            ['p06', 'نهاية 160', 'eu', 'نهايات', 0], ['p07', 'وصلة 160', 'eu', 'وصلات', 0],
            ['p08', 'طابة نظافة', 'eu', 'نهايات', 0], ['p09', 'مجمع كبير 125', 'eu', 'تفريعات', 0],
            ['p10', 'كوع باب 160', 'eu', 'أكواع', 0], ['p25', 'ماسورة 160 ثلاث طبقات كاتمة للصوت', 'eu', 'مواسير', 1],
            ['p11', 'كوع 90° – 3 بوصة', 'us', 'أكواع', 0], ['p13', 'واي 6 بوصة', 'us', 'تفريعات', 0],
            ['p15', 'حرف S قطعتين – 4 بوصة', 'us', 'سيفونات', 0], ['p17', 'طابة نهاية خط – 4 بوصة', 'us', 'نهايات', 0],
            ['p18', 'وصلة من 110 إلى 114', 'us', 'وصلات', 0], ['p19', 'طابة نظافة – 4 بوصة', 'us', 'نهايات', 0],
            ['p28', 'ماسورة كهربائية 2 بوصة', 'us', 'مواسير', 1], ['p22', 'ماسورة 160 خط ذهبي', 'us', 'مواسير', 1],
        ];

        return array_map(fn (array $r) => [
            'image' => self::img($r[0]),
            'name' => $r[1],
            'system' => $r[2],
            'type' => $r[3],
            'pipe' => (bool) $r[4],
        ], $rows);
    }

    /**
     * The 11 map cities of the design (lng/lat are real coordinates).
     *
     * @return list<array<string, mixed>>
     */
    public static function cities(): array
    {
        $base = ['text' => null, 'is_hub' => false, 'is_small' => false, 'anchor' => null, 'dx' => null, 'dy' => null];

        $rows = [
            ['name' => 'مصراتة', 'kind' => 'المقر الرئيسي وصالة العرض', 'lng' => 15.09, 'lat' => 32.38, 'is_hub' => true, 'anchor' => 'end', 'dx' => 12,
                'text' => 'المنطقة الصناعية، شارع المجمدات خلف مسجد عمر بن الخطاب — وصالة عرض MG. هنا انطلق أول ملتقى لسبّاكي MG.'],
            ['name' => 'طرابلس', 'kind' => 'المصنع الأول', 'lng' => 13.19, 'lat' => 32.9, 'is_hub' => true, 'anchor' => 'middle', 'dy' => -18,
                'text' => 'هنا تأسس مصنع MG Plastic لأدوات السباكة عام 2010.'],
            ['name' => 'بنغازي', 'kind' => 'المنطقة الشرقية', 'lng' => 20.07, 'lat' => 32.12],
            ['name' => 'الزاوية', 'kind' => 'المنطقة الغربية', 'lng' => 12.73, 'lat' => 32.76, 'is_small' => true],
            ['name' => 'صبراتة', 'kind' => 'المنطقة الغربية', 'lng' => 12.49, 'lat' => 32.79, 'is_small' => true],
            ['name' => 'غريان', 'kind' => 'المنطقة الغربية', 'lng' => 13.02, 'lat' => 32.17, 'is_small' => true],
            ['name' => 'ترهونة', 'kind' => 'المنطقة الغربية', 'lng' => 13.63, 'lat' => 32.43, 'is_small' => true],
            ['name' => 'الخمس', 'kind' => 'المنطقة الغربية', 'lng' => 14.26, 'lat' => 32.65, 'is_small' => true],
            ['name' => 'زليتن', 'kind' => 'المنطقة الوسطى', 'lng' => 14.57, 'lat' => 32.47, 'is_small' => true],
            ['name' => 'درنة', 'kind' => 'المنطقة الشرقية', 'lng' => 22.64, 'lat' => 32.77, 'anchor' => 'middle', 'dy' => -16],
            ['name' => 'سبها', 'kind' => 'المنطقة الجنوبية', 'lng' => 14.43, 'lat' => 27.04],
        ];

        return array_map(function (array $r, int $i) use ($base) {
            return array_merge($base, $r, ['sort_order' => ($i + 1) * 10, 'is_active' => true]);
        }, $rows, array_keys($rows));
    }

    /** Storage path of a bundled design image (copied to the public disk by syncAssets). */
    public static function img(string $name): string
    {
        return self::ASSET_DIR.'/'.$name.'.webp';
    }

    /**
     * Copy bundled design images to the public disk so Filament FileUploads
     * can show/replace them. Idempotent; never overwrites admin uploads.
     */
    public static function syncAssets(): void
    {
        $source = self::assetSource();
        if ($source === null) {
            return;
        }

        $disk = Storage::disk('public');

        foreach (File::files($source) as $file) {
            $target = self::ASSET_DIR.'/'.$file->getFilename();
            if (! $disk->exists($target)) {
                $disk->put($target, File::get($file->getPathname()));
            }
        }
    }

    /**
     * Directory holding the bundled design images. `resources/home-assets` ships
     * with the app on every deploy layout (public/ does not on cPanel split
     * deploys), `public/images/home` is the fallback.
     */
    public static function assetSource(): ?string
    {
        foreach ([resource_path('home-assets'), public_path('images/home')] as $dir) {
            if (File::isDirectory($dir)) {
                return $dir;
            }
        }

        return null;
    }

    /** Is `home/<file>` one of the bundled design images? */
    public static function hasBundledAsset(string $path): bool
    {
        if (! str_starts_with($path, self::ASSET_DIR.'/')) {
            return false;
        }

        $source = self::assetSource();

        return $source !== null && File::exists($source.'/'.substr($path, strlen(self::ASSET_DIR) + 1));
    }
}
