<?php

namespace App\Support;

/**
 * Canonical privacy / terms copy for the public website and mobile API.
 * Used as seed data and as a hard fallback when the DB row is missing or still a placeholder.
 */
final class LegalContentDefaults
{
    public const PRIVACY_SLUG = 'mg-privacy';

    public const TERMS_SLUG = 'mg-terms';

    /** @var list<string> */
    private const PLACEHOLDER_SNIPPETS = [
        'English Privacy...',
        'الخصوصية بالعربية...',
        'These are the English terms and conditions for MG company mobile app.',
        'هذه هي الشروط والأحكام باللغة العربية لتطبيق شركة MG.',
    ];

    public static function privacy(string $locale = 'ar'): array
    {
        $locale = self::locale($locale);

        return [
            'slug' => self::PRIVACY_SLUG,
            'title' => $locale === 'ar' ? 'سياسة الخصوصية' : 'Privacy Policy',
            'content' => $locale === 'ar' ? self::privacyAr() : self::privacyEn(),
        ];
    }

    public static function terms(string $locale = 'ar'): array
    {
        $locale = self::locale($locale);

        return [
            'slug' => self::TERMS_SLUG,
            'title' => $locale === 'ar' ? 'الشروط والأحكام' : 'Terms and Conditions',
            'content' => $locale === 'ar' ? self::termsAr() : self::termsEn(),
        ];
    }

    public static function isUsable(?string $content): bool
    {
        $plain = trim(html_entity_decode(strip_tags((string) $content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($plain === '' || mb_strlen($plain) < 220) {
            return false;
        }

        foreach (self::PLACEHOLDER_SNIPPETS as $snippet) {
            if ($plain === $snippet || str_contains($plain, $snippet)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve title + HTML body for a locale, preferring a real DB translation.
     *
     * @param  object|null  $record  Privacy|TermsCondition with translations loaded
     * @return array{title: string, content: string, from_defaults: bool}
     */
    public static function resolve(?object $record, string $kind, string $locale = 'ar'): array
    {
        $locale = self::locale($locale);
        $fallback = $kind === 'terms' ? self::terms($locale) : self::privacy($locale);

        if ($record === null) {
            return [
                'title' => $fallback['title'],
                'content' => $fallback['content'],
                'from_defaults' => true,
            ];
        }

        $preferred = method_exists($record, 'translate')
            ? ($record->translate($locale) ?? $record->translate($locale === 'ar' ? 'en' : 'ar'))
            : null;

        $title = trim((string) ($preferred->title ?? ''));
        $content = (string) ($preferred->content ?? '');

        if (! self::isUsable($content)) {
            return [
                'title' => $title !== '' ? $title : $fallback['title'],
                'content' => $fallback['content'],
                'from_defaults' => true,
            ];
        }

        return [
            'title' => $title !== '' ? $title : $fallback['title'],
            'content' => $content,
            'from_defaults' => false,
        ];
    }

    private static function locale(string $locale): string
    {
        $locale = strtolower(substr(str_replace('_', '-', $locale), 0, 2));

        return in_array($locale, ['ar', 'en'], true) ? $locale : 'ar';
    }

    private static function privacyAr(): string
    {
        return <<<'HTML'
<p><strong>آخر تحديث:</strong> 4 ديسمبر 2026</p>
<p>تحترم شركة MG Plastic («نحن»، «الشركة») خصوصيتكم. توضّح هذه السياسة كيف نجمع البيانات الشخصية ونستخدمها ونحميها عبر موقع <strong>mg-plastic.com</strong> وتطبيقات MG للموبايل (السبّاك، تاجر التجزئة، وموزع الجملة) والخدمات المرتبطة بها في ليبيا.</p>

<h3>1) من نحن وكيف تتواصل معنا</h3>
<p>الجهة المسؤولة عن معالجة البيانات: <strong>MG Plastic</strong>.</p>
<ul>
<li>الموقع: <a href="https://mg-plastic.com">https://mg-plastic.com</a></li>
<li>البريد: <a href="mailto:info@mg-plastic.ly">info@mg-plastic.ly</a></li>
<li>واتساب / هاتف الدعم: عبر صفحة <a href="/contact">التواصل</a></li>
</ul>

<h3>2) البيانات التي نجمعها</h3>
<ul>
<li><strong>بيانات الحساب:</strong> الاسم، رقم الهاتف، البريد الإلكتروني إن وُجد، نوع الحساب (سبّاك / تاجر / موزع)، المدينة، وبيانات النشاط التجاري عند التسجيل.</li>
<li><strong>بيانات الاستخدام:</strong> الطلبات، الفواتير، النقاط، المحفظة، طلبات السحب، وسجلّات الشبكة بين الموزع والتاجر والسبّاك.</li>
<li><strong>بيانات الجهاز:</strong> معرّف الجهاز، نظام التشغيل، رموز الإشعارات (FCM)، وعنوان IP لأغراض الأمان والدعم.</li>
<li><strong>الموقع التقريبي:</strong> فقط عند موافقتكم داخل التطبيق (مثل إيجاد سبّاك قريب أو عرض موزعين).</li>
<li><strong>وسائط اختيارية:</strong> صورة الملف الشخصي، شعار المحل، أو صور الأعمال التي ترفعونها طواعية.</li>
<li><strong>بيانات التواصل:</strong> الرسائل التي ترسلونها عبر النماذج أو واتساب أو البريد.</li>
</ul>
<p>لا نطلب بيانات بطاقات الدفع عبر التطبيق؛ أي مدفوعات نقدية أو تحويلات تتم خارج المنصة وفق اتفاقكم مع الطرف الآخر.</p>

<h3>3) لماذا نستخدم بياناتكم</h3>
<ul>
<li>إنشاء الحساب وتشغيل الشبكة (طلبات، فواتير، نقاط، محفظة).</li>
<li>التحقق من الهوية ومنع الاحتيال وإساءة الاستخدام.</li>
<li>إرسال إشعارات تشغيلية (حالة طلب، نقاط، تنبيهات أمنية) عند تفعيلها.</li>
<li>تحسين الخدمة والدعم الفني والتحليلات الداخلية المجمّعة.</li>
<li>الالتزام بالمتطلبات القانونية والتنظيمية المعمول بها في ليبيا.</li>
</ul>

<h3>4) المشاركة مع أطراف أخرى</h3>
<p>لا نبيع بياناتكم الشخصية. قد نشارك حداً أدنى من البيانات مع:</p>
<ul>
<li>مستخدمي الشبكة المرتبطين بحسابكم (مثل ظهور اسم المحل للسبّاك ضمن الطلبات).</li>
<li>مزوّدي بنية تحتية ضروريين (الاستضافة، الإشعارات، التخزين) وفق عقود ملزمة بالسرية.</li>
<li>الجهات المختصة عند وجود التزام قانوني أو لحماية الحقوق والسلامة.</li>
</ul>

<h3>5) الاحتفاظ بالبيانات وأمنها</h3>
<p>نحتفظ بالبيانات طالما الحساب نشط، أو للمدة اللازمة لتقديم الخدمة وتسوية النقاط/المعاملات والالتزامات القانونية. نستخدم إجراءات تقنية وتنظيمية مناسبة لحماية البيانات، مع العلم أنه لا توجد وسيلة نقل أو تخزين إلكتروني آمنة بنسبة 100%.</p>

<h3 id="account-deletion">6) حذف الحساب والبيانات (مطلوب لمتاجر التطبيقات)</h3>
<p>يحق لكم طلب حذف حساب MG والبيانات الشخصية المرتبطة به في أي وقت.</p>
<p><strong>طريقة طلب الحذف:</strong></p>
<ol>
<li>أرسلوا بريداً إلى <a href="mailto:info@mg-plastic.ly?subject=طلب%20حذف%20حساب%20MG">info@mg-plastic.ly</a> بعنوان «طلب حذف حساب MG»، مع ذكر رقم الهاتف المسجّل ونوع الحساب (سبّاك / تاجر / موزع).</li>
<li>أو استخدموا صفحة <a href="/contact">التواصل</a> واكتبوا صراحةً أنكم تطلبون حذف الحساب.</li>
<li>إن توفّر خيار «حذف الحساب» داخل التطبيق لاحقاً، يمكنكم استخدامه من إعدادات الحساب بعد تسجيل الدخول.</li>
</ol>
<p><strong>ما الذي يُحذف:</strong> بيانات الملف الشخصي، بيانات الدخول، رموز الإشعارات، الوسائط المرفوعة المرتبطة بكم، وتفضيلات الإشعارات، بعد التحقق من هويتكم.</p>
<p><strong>ما قد يُحتفظ به لفترة محدودة:</strong> سجلات معاملات/فواتير/نقاط لازمة للامتثال المحاسبي أو القانوني أو لمنع الاحتيال، بشكل محدود وللمدة التي يقتضيها القانون أو تسوية النزاعات فقط.</p>
<p><strong>المدة:</strong> نكمل حذف الحساب أو نؤكد لكم الحالة خلال <strong>30 يوماً</strong> من استلام طلب واضح يمكن التحقق منه، ما لم يتطلب القانون أو نزاع قائم مدة أطول.</p>
<p>بعد الحذف لن تتمكنوا من الدخول بنفس الحساب، وقد تحتاجون لتسجيل جديد إذا رغبتم باستخدام الخدمة مجدداً.</p>

<h3>7) حقوقكم</h3>
<p>حسب القوانين المعمول بها، يمكنكم طلب الاطلاع على بياناتكم أو تصحيحها أو تقييد معالجتها أو حذفها، وسحب الموافقات الاختيارية (مثل الموقع أو الإشعارات) من إعدادات الجهاز أو التطبيق.</p>

<h3>8) الأطفال</h3>
<p>خدمات MG موجّهة للبالغين والمهنيين. لا نجمع عن قصد بيانات أطفال دون 16 عاماً.</p>

<h3>9) الروابط الخارجية</h3>
<p>قد يحتوي الموقع أو التطبيق على روابط لمواقع خارجية. لسنا مسؤولين عن سياسات الخصوصية لتلك المواقع.</p>

<h3>10) تحديث السياسة</h3>
<p>قد نحدّث هذه السياسة من وقت لآخر. سننشر النسخة المحدّثة على هذه الصفحة مع تاريخ «آخر تحديث». استمرار استخدام الخدمة بعد التحديث يعني اطلاعكم على النسخة السارية.</p>

<p>للاستفسارات المتعلقة بالخصوصية أو حذف الحساب: <a href="mailto:info@mg-plastic.ly">info@mg-plastic.ly</a>.</p>
HTML;
    }

    private static function privacyEn(): string
    {
        return <<<'HTML'
<p><strong>Last updated:</strong> 4 December 2026</p>
<p>MG Plastic (“we”, “us”, “the Company”) respects your privacy. This Policy explains how we collect, use, and protect personal data through <strong>mg-plastic.com</strong>, the MG mobile apps (plumber, retail trader, and wholesale distributor), and related services in Libya.</p>

<h3>1) Who we are</h3>
<p>Data controller: <strong>MG Plastic</strong>.</p>
<ul>
<li>Website: <a href="https://mg-plastic.com">https://mg-plastic.com</a></li>
<li>Email: <a href="mailto:info@mg-plastic.ly">info@mg-plastic.ly</a></li>
<li>WhatsApp / support phone: via the <a href="/contact">Contact</a> page</li>
</ul>

<h3>2) Data we collect</h3>
<ul>
<li><strong>Account data:</strong> name, phone number, email (if provided), account type (plumber / trader / distributor), city, and business details when you register.</li>
<li><strong>Service data:</strong> orders, invoices, points, wallet activity, withdrawal requests, and network records between distributors, traders, and plumbers.</li>
<li><strong>Device data:</strong> device identifiers, OS, push tokens (FCM), and IP address for security and support.</li>
<li><strong>Approximate location:</strong> only with your in-app permission (for example finding nearby plumbers or distributors).</li>
<li><strong>Optional media:</strong> profile photo, store logo, or work photos you upload.</li>
<li><strong>Communications:</strong> messages you send via forms, WhatsApp, or email.</li>
</ul>
<p>We do not collect card payment details in the app; cash or bank transfers happen outside the platform between the parties.</p>

<h3>3) How we use data</h3>
<ul>
<li>To create accounts and operate the MG network (orders, invoices, points, wallet).</li>
<li>To verify identity and prevent fraud or abuse.</li>
<li>To send operational notifications (order status, points, security alerts) when enabled.</li>
<li>To improve the service, provide support, and run internal aggregated analytics.</li>
<li>To comply with applicable Libyan legal requirements.</li>
</ul>

<h3>4) Sharing</h3>
<p>We do not sell personal data. We may share limited data with:</p>
<ul>
<li>Other network users linked to your account (for example a store name shown on an order).</li>
<li>Infrastructure providers (hosting, push notifications, storage) under confidentiality obligations.</li>
<li>Competent authorities when required by law or to protect rights and safety.</li>
</ul>

<h3>5) Retention and security</h3>
<p>We keep data while your account is active, or as needed to provide the service, settle points/transactions, and meet legal obligations. We apply reasonable technical and organizational safeguards; no electronic transmission or storage is 100% secure.</p>

<h3 id="account-deletion">6) Account and data deletion (app store requirement)</h3>
<p>You may request deletion of your MG account and associated personal data at any time.</p>
<p><strong>How to request deletion:</strong></p>
<ol>
<li>Email <a href="mailto:info@mg-plastic.ly?subject=MG%20Account%20Deletion%20Request">info@mg-plastic.ly</a> with the subject “MG Account Deletion Request”, including your registered phone number and account type (plumber / trader / distributor).</li>
<li>Or use the <a href="/contact">Contact</a> page and clearly state that you want your account deleted.</li>
<li>If an in-app “Delete account” option is available later, you may use it from account settings while signed in.</li>
</ol>
<p><strong>What we delete:</strong> profile data, login credentials/tokens, push tokens, media you uploaded, and notification preferences, after we verify your identity.</p>
<p><strong>What we may retain for a limited period:</strong> transaction, invoice, or points records required for accounting, legal compliance, or fraud prevention, only as long as necessary.</p>
<p><strong>Timeline:</strong> we complete deletion or confirm status within <strong>30 days</strong> of receiving a clear, verifiable request, unless law or an active dispute requires longer.</p>
<p>After deletion you will not be able to sign in with that account. A new registration would be required to use the service again.</p>

<h3>7) Your rights</h3>
<p>Subject to applicable law, you may request access, correction, restriction, or deletion of your data, and withdraw optional consents (location, notifications) in device or app settings.</p>

<h3>8) Children</h3>
<p>MG services are intended for adults and professionals. We do not knowingly collect data from children under 16.</p>

<h3>9) Third-party links</h3>
<p>Our site or apps may link to third-party sites. Their privacy practices are their own responsibility.</p>

<h3>10) Changes</h3>
<p>We may update this Policy from time to time. The updated version will be posted on this page with a new “Last updated” date. Continued use of the service after an update means you have had the chance to review the current Policy.</p>

<p>Privacy or deletion questions: <a href="mailto:info@mg-plastic.ly">info@mg-plastic.ly</a>.</p>
HTML;
    }

    private static function termsAr(): string
    {
        return <<<'HTML'
<p><strong>آخر تحديث:</strong> 4 ديسمبر 2026</p>
<p>تحكم هذه الشروط والأحكام («الشروط») استخدامكم لموقع <strong>mg-plastic.com</strong> وتطبيقات وخدمات MG Plastic. باستخدام الخدمة فإنكم توافقون على هذه الشروط وعلى <a href="/privacy">سياسة الخصوصية</a>.</p>

<h3>1) الخدمة</h3>
<p>توفر MG منصة تربط المصنع/الشركة بموزعي الجملة وتجّار التجزئة والسبّاكين، وتشمل طلبات المنتجات، الفواتير، نقاط الولاء، المحفظة، وخدمات مرتبطة. قد تختلف الميزات حسب نوع الحساب وموافقة الإدارة.</p>

<h3>2) الأهلية والحساب</h3>
<ul>
<li>يجب أن تكونوا مخوّلين قانوناً لاستخدام الخدمة وللتعاقد.</li>
<li>تقدّمون معلومات صحيحة وتحدّثونها عند التغيير.</li>
<li>أنتم مسؤولون عن حماية بيانات الدخول وعن النشاط الذي يتم عبر حسابكم.</li>
<li>قد نخضع بعض الحسابات لمراجعة وموافقة قبل التفعيل.</li>
</ul>

<h3>3) الاستخدام المقبول</h3>
<p>يُحظر استخدام الخدمة لأي غرض غير مشروع، أو انتحال الهوية، أو التلاعب بالنقاط/الفواتير، أو إعاقة عمل المنصة، أو إساءة استخدام بيانات مستخدمين آخرين.</p>

<h3>4) المنتجات والنقاط والمدفوعات</h3>
<p>تفاصيل المنتجات والأسعار والنقاط المعروضة لأغراض تشغيل الشبكة وقد تتغيّر. التسليم والدفع بين الأطراف التجارية يتم وفق الاتفاق بينهم ما لم يُنص على خلاف ذلك كتابياً من MG. النقاط والمكافآت تخضع لقواعد البرنامج السارية وقد تُعدَّل مع إشعار معقول.</p>

<h3>5) المحتوى والملكية الفكرية</h3>
<p>العلامات التجارية والشعارات والمحتوى البرمجي وتصاميم MG مملوكة للشركة أو لمرخّصيها. لا يجوز نسخها أو إعادة استخدامها دون إذن مكتوب. تحتفظون بحقوق المحتوى الذي ترفعونه وتمنحون MG ترخيصاً محدوداً لاستخدامه لتشغيل الخدمة.</p>

<h3>6) إخلاء المسؤولية</h3>
<p>تُقدَّم الخدمة «كما هي» في حدود ما يسمح به القانون. لا نضمن عدم الانقطاع أو الخلو التام من الأخطاء. MG ليست طرفاً في كل علاقة تعاقدية بين الموزع والتاجر والسبّاك إلا حيث يُنص صراحة.</p>

<h3>7) تعليق أو إنهاء الحساب</h3>
<p>يجوز لنا تعليق أو إنهاء الحساب عند مخالفة الشروط أو إساءة الاستخدام أو لأسباب أمنية/قانونية. يمكنكم طلب إغلاق الحساب وفق قسم حذف الحساب في <a href="/privacy#account-deletion">سياسة الخصوصية</a>.</p>

<h3>8) القانون والنزاعات</h3>
<p>تخضع هذه الشروط لقوانين دولة ليبيا، وتكون المحاكم المختصة في ليبيا هي صاحبة الولاية بالقدر الذي يسمح به القانون.</p>

<h3>9) التعديلات</h3>
<p>قد نحدّث الشروط من وقت لآخر بنشر النسخة الجديدة على هذه الصفحة. استمرار الاستخدام بعد النشر يُعدّ قبولاً للتحديثات.</p>

<p>للاستفسارات: <a href="mailto:info@mg-plastic.ly">info@mg-plastic.ly</a> — أو عبر <a href="/contact">التواصل</a>.</p>
HTML;
    }

    private static function termsEn(): string
    {
        return <<<'HTML'
<p><strong>Last updated:</strong> 4 December 2026</p>
<p>These Terms and Conditions (“Terms”) govern your use of <strong>mg-plastic.com</strong> and MG Plastic apps and services. By using the service you agree to these Terms and to the <a href="/privacy">Privacy Policy</a>.</p>

<h3>1) The service</h3>
<p>MG provides a platform connecting the company/factory with wholesale distributors, retail traders, and plumbers, including product orders, invoices, loyalty points, wallet features, and related tools. Features may vary by account type and admin approval.</p>

<h3>2) Eligibility and accounts</h3>
<ul>
<li>You must be legally able to use the service and enter into these Terms.</li>
<li>You provide accurate information and keep it up to date.</li>
<li>You are responsible for safeguarding credentials and for activity on your account.</li>
<li>Some accounts may require review and approval before activation.</li>
</ul>

<h3>3) Acceptable use</h3>
<p>You may not use the service for unlawful purposes, impersonation, manipulating points/invoices, disrupting the platform, or misusing other users’ data.</p>

<h3>4) Products, points, and payments</h3>
<p>Product, price, and points information supports network operations and may change. Delivery and payment between commercial parties follow their agreements unless MG states otherwise in writing. Points and rewards follow the program rules then in force and may be updated with reasonable notice.</p>

<h3>5) Intellectual property</h3>
<p>MG trademarks, logos, software, and designs belong to the Company or its licensors. You may not copy or reuse them without written permission. You keep rights to content you upload and grant MG a limited license to use it to operate the service.</p>

<h3>6) Disclaimer</h3>
<p>The service is provided “as is” to the extent permitted by law. We do not guarantee uninterrupted or error-free operation. MG is not a party to every contract between distributors, traders, and plumbers unless expressly stated.</p>

<h3>7) Suspension and termination</h3>
<p>We may suspend or terminate accounts for Terms violations, abuse, or security/legal reasons. You may request account closure as described in the <a href="/privacy#account-deletion">Privacy Policy account-deletion section</a>.</p>

<h3>8) Governing law</h3>
<p>These Terms are governed by the laws of the State of Libya, and Libyan courts have jurisdiction to the extent permitted by law.</p>

<h3>9) Changes</h3>
<p>We may update these Terms by posting a new version on this page. Continued use after posting constitutes acceptance of the updates.</p>

<p>Questions: <a href="mailto:info@mg-plastic.ly">info@mg-plastic.ly</a> — or via <a href="/contact">Contact</a>.</p>
HTML;
    }
}
