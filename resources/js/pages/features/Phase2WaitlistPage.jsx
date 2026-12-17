import React, { useEffect, useMemo, useState } from 'react';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import {
    ArrowLeft,
    Banknote,
    Building2,
    CheckCircle2,
    Clock,
    FileCheck2,
    HelpCircle,
    KeyRound,
    ListChecks,
    Repeat2,
    ShieldCheck,
    Sparkles,
    X,
    Zap,
} from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';

const STATUS_LABELS = {
    waitlist: 'قائمة الانتظار',
    coming_soon: 'قريباً',
    pilot: 'تجريبي',
    live: 'متاح الآن',
    off: 'غير مفعل',
};

const CATEGORY_FILTERS = [
    { id: 'all', label: 'كل الخدمات' },
    { id: 'tenant', label: 'للمستأجر' },
    { id: 'landlord', label: 'للمالك والمضيف' },
    { id: 'company', label: 'للشركات' },
];

const AUDIENCE_BADGE_LABELS = {
    tenant: 'للمستأجر',
    landlord: 'للمالك',
    company: 'للشركات',
    both: 'للمالك والمستأجر',
};

const FEATURE_DETAILS = {
    deposit_escrow: {
        category: 'both',
        icon: ShieldCheck,
        tagline: 'تأمينك محفوظ في أمان، ومحضر استلام وتسليم موثق بالفيديو والصور.',
        pricingPreview: '1% - 3% رسوم حماية مرة واحدة من قيمة التأمين',
        defaultRole: 'tenant',
        why: 'أكبر خلاف بيحصل وقت نهاية عقد الإيجار هو خصم التأمين بحجة وجود تلفيات بدون أي إثبات لحالة الشقة يوم الاستلام. الخدمة دي بتحفظ مبلغ التأمين لدى شريك دفع محايد وتوثق الشقة يوم الدخول ويوم الخروج.',
        howSteps: [
            'يودع المستأجر مبلغ التأمين إلكترونياً ليُحفظ كأمانة محايدة حتى نهاية مدة العقد.',
            'يوم استلام المفتاح يرفع الطرفان فيديو وصور واضحة لكل غرفة والعدادات والأجهزة مع موافقة الطرفين داخل المنصة.',
            'طول فترة العقد يظل السجل المصوّر محفوظاً بالتاريخ كمرجع غير قابل للتلاعب.',
            'يوم الخروج يُرفع فيديو وصور التسليم؛ إن كانت الوحدة سليمة يرجع التأمين كاملاً فوراً، وإن وجدت تلفيات حقيقية تُقيّم وتُحسم بالعدل.',
        ],
        benefitsTenant: [
            'ضمان رجوع التأمين بدون حجج أو خصومات عشوائية.',
            'إثبات رسمي مصوّر لأي عيب قديم في الشقة قبل السكن.',
        ],
        benefitsLandlord: [
            'ضمان وجود مبلغ تأمين حقيقي ومودع لحماية الوحدة والأجهزة.',
            'توثيق كامل لحالة الشقة والفرش قبل تسليم المفتاح.',
        ],
    },
    b2b_housing: {
        category: 'company',
        icon: Building2,
        tagline: 'توفير سكن موثق لموظفي الشركات وفرق المشاريع بفاتورة شهرية موحدة.',
        pricingPreview: 'تعاقد مرن أسبوعي أو 3–12 شهر بفاتورة ضريبية واحدة',
        defaultRole: 'company',
        why: 'الشركات والمقاولين لما يحتاجوا 5 أو 10 شقق لموظفينهم أو مهندسي المشاريع بيضيعوا وقت ضخم مع سماسرة وفواتير متفرقة وكاش يومي. إيجاركو بتجهز السكن الموثق كله تحت حساب شركة واحد.',
        howSteps: [
            'تسجل الشركة حساب أعمال وترفع السجل التجاري والبطاقة الضريبية لاعتماده.',
            'يرسل مسؤول الموارد البشرية طلباً واحداً بعدد الوحدات والمناطق والمدة (أسبوعي أو شهري).',
            'تخصص المنصة وحدات جاهزة وموثقة من ملاك المنصة وتسكن الفريق بسهولة.',
            'في نهاية كل شهر تصدر فاتورة موحدة واحدة للشركة تسددها بتحويل بنكي بمهلة سداد متفق عليها.',
        ],
        benefitsTenant: [
            'شقق نظيفة ومفحوصة قريبة من مواقع العمل أو المقر الإداري.',
            'فاتورة رسمية واحدة بدل التعامل مع عشرات العقود المتفرقة.',
        ],
        benefitsLandlord: [
            'مستأجرون بعقود شركات منتظمة واستقرار أطول في الإشغال.',
            'تحصيل مضمون وانتظام شهري بدون ملاحقة.',
        ],
    },
    electronic_contracts: {
        category: 'both',
        icon: FileCheck2,
        tagline: 'عقد إيجار واضح وموقع من الطرفين مع متابعة مجدولة للدفعات الشهرية.',
        pricingPreview: 'مشترك مع خدمات الأمان وحماية التأمين عند تفعيلها',
        defaultRole: 'landlord',
        why: 'ضيعان نسخ العقود أو نسيان مواعيد الدفع والتجديد يسبب مشاكل ومشاحنات بين المالك والمستأجر. العقد الإلكتروني يحفظ الشروط والدفعات والتقييم المتبادل في مكان واحد بعد ما تبني المنصة ثقة الطرفين.',
        howSteps: [
            'بعد المعاينة والاتفاق تُفرغ بنود العقد الأساسية (القيمة، المدة، التأمين، ومواعيد السداد).',
            'يراجع المالك والمستأجر البنود من حسابيهما ويتم التوقيع الإلكتروني بالترتيب.',
            'تنشئ المنصة جدول دفعات شهرياً مع تنبيهات تلقائية قبل موعد كل إيجار.',
            'الالتزام بالسداد يرفع التقييم الائتماني الإيجاري للطرفين ويفتح مزايا مستقبلية.',
        ],
        benefitsTenant: [
            'نسخة موثقة محفوظة في حسابك توضح كل جنيه دفعته ومواعيده.',
            'رفع نقاطك الائتمانية مع كل إيجار تدفعه في ميعاده.',
        ],
        benefitsLandlord: [
            'توثيق مواعيد السداد والالتزامات وتنبيهات تلقائية قبل الاستحقاق.',
            'ربط مباشر مع خدمة حماية التأمين ونقل العقد لاحقاً.',
        ],
    },
    guaranteed_rent: {
        category: 'landlord',
        icon: Banknote,
        tagline: 'إيجارك الشهري بيوصل حسابك في ميعاده، وإحنا بنتولى المستأجر والتحصيل.',
        pricingPreview: 'دخل ثابت 90%–95% من القيمة السوقية (8%–12% رسوم إدارة)',
        defaultRole: 'landlord',
        why: 'ملاك كتير — خصوصاً المصريين بالخارج — بيسيبوا شققهم مقفولة سنين خوفاً من تأخر الدفع أو مشاكل المستأجرين وصعوبة المتابعة. الإيجار المضمون بيحوّل الشقة لدخل ثابت بدون وجع دماغ.',
        howSteps: [
            'يرسل المالك بيانات الشقة والمبلغ المتوقع فيطلب معاينة وتقييم سوقي من المنصة.',
            'نقدم للمالك عرض إيجار شهري مضمون واضح بنسبة 90% إلى 95% من القيمة السوقية.',
            'عند الموافقة وتوقيع عقد الإدارة تتسلم المنصة الوحدة بمحضر مصوّر وتدير تسويقها وتسكين مستأجرين موثقين.',
            'يحصل المالك على مستحقاته الشهرية في الميعاد المحدد سواء كانت الوحدة مشغولة أو في مرحلة تبديل مستأجر.',
        ],
        benefitsTenant: [
            'تسكين احترافي سريع وإدارة واضحة للصيانة والطلبات.',
            'التعامل مع منصة منظمة تضمن الحقوق والمواعيد.',
        ],
        benefitsLandlord: [
            'دخل شهري ثابت ومنتظم بدون مكالمات صيانة أو مطاردة تحصيل.',
            'مثالي للشقق المقفولة والملاك المقيمين خارج مصر.',
        ],
    },
    lease_transfer: {
        category: 'tenant',
        icon: Repeat2,
        tagline: 'اضطريت تمشي قبل نهاية عقدك؟ سلّم باقي المدة لمستأجر بديل واسترد تأمينك.',
        pricingPreview: '5% - 10% رسوم إتمام النقل (حد أدنى 500 - 2000 ج.م)',
        defaultRole: 'tenant',
        why: 'لما ظروف الشغل أو الدراسة تجبر المستأجر ينقل قبل نهاية عقد السنة، غالباً بيخسر شهر أو اتنين تأمين أو يفضل محبوس في الشقة. الخدمة دي بتحلها بشكل قانوني يرضي المالك والمستأجر.',
        howSteps: [
            'ينشر المستأجر الحالي عرض نقل العقد بباقي الشهور المتبقية ونفس شروط التعاقد.',
            'يتقدم مستأجر بديل موثق ومطابق لمواصفات الوحدة ويوافق على استكمال المدة.',
            'يراجع المالك بيانات المستأجر البديل وتقييمه الائتماني ويعتمد النقل إلكترونياً.',
            'يُوثق محضر تسليم للشقة وينتقل التأمين والعقد للمستأجر الجديد دون انقطاع إيجار المالك.',
        ],
        benefitsTenant: [
            'تخرج من عقدك بأمان وتسترد قيمة التأمين بدون شرط جزائي خاسر.',
            'مستأجر بديل يلاقي شقة جاهزة بعقد وسعر واضحين.',
        ],
        benefitsLandlord: [
            'لا يوم واحد فاضي أو خسارة في الإيجار الشهري.',
            'انت لا تقبل أي بديل غير بعد مراجعتك وموافقتك الكاملة.',
        ],
    },
    rent_in_7_days: {
        category: 'landlord',
        icon: Zap,
        tagline: 'ما تدفعش مليم مقدم؛ تسويق مكثف ومعاينات مفلترة لحد توقيع العقد في 7 أيام.',
        pricingPreview: '0 ج.م مقدم — 50% إلى 100% من إيجار أول شهر عند النجاح فقط',
        defaultRole: 'landlord',
        why: 'أكتر حاجة بتخنق المالك هي دفع فلوس تسويق من غير نتيجة، أو استقبال عشرات المعاينات من ناس غير جادة. هنا المخاطرة على المنصة: ما بتدفعش غير لما يتم التأجير فعلاً.',
        howSteps: [
            'تختار الشقة وتحدد شروطك ومواعيد المعاينة المناسبة.',
            'فريق التشغيل يجهز العرض ويربطه بأعلى المستأجرين تطابقاً في قاعدة المنصة.',
            'نفلتر الطلبات ونرتب لك 2 إلى 3 معاينات حقيقية لناس ميزانيتها وشروطها مطابقة 100%.',
            'عند توقيع العقد خلال 7 أيام تُسدد رسوم النجاح، ولو لم تتأجر لا تدفع شيئاً.',
        ],
        benefitsTenant: [
            'الوصول الفوري لأفضل الشقق الجاهزة فور طرحها قبل غيرك.',
            'جدول معاينات منظم ومواعيد مؤكدة بدون إضاعة وقت.',
        ],
        benefitsLandlord: [
            'صفر تكلفة مقدمة؛ الدفع مرتبط بالنتيجة الفعلية فقط.',
            'توفير وقتك من المكالمات غير الجادة وتأجير أسرع.',
        ],
    },
    managed_furnished: {
        category: 'landlord',
        icon: KeyRound,
        tagline: 'سلّمنا الشقة المفروشة وإحنا ندير التسعير والحجوزات والنظافة والصيانة.',
        pricingPreview: '15% - 25% عمولة إدارة من إجمالي الإيراد الشهري فقط',
        defaultRole: 'landlord',
        why: 'الإيجار المفروش بيحقق عائد أعلى بكتير من العادي، لكنه مرهق في متابعة النزلاء وتنظيف الشقة بعد كل خروج وإصلاح الأعطال وتسعير المواسم. الخدمة دي بتشيل الشغل اليومي كله عن المالك.',
        howSteps: [
            'فحص الشقة المفروشة وتجهيزها بالتصوير الاحترافي وقائمة الجرد الكاملة.',
            'إطلاق التسعير الذكي حسب الموسم والطلب وإدارة كل الحجوزات واستلام وتسليم النزلاء.',
            'تنظيم فرق النظافة والفحص والصيانة الدورية بعد كل خروج للحفاظ على قيمة الفرش.',
            'تقرير شهري واضح بالإيرادات والمصروفات وتحويل صافي العائد لحسابك.',
        ],
        benefitsTenant: [
            'تجربة سكن مفروش موثوقة ونظيفة بمستوى فندقي واضح ومواصفات حقيقية.',
            'دعم وصيانة سريعة طوال مدة الإقامة.',
        ],
        benefitsLandlord: [
            'أعلى عائد ممكن للشقة المفروشة من غير ما تتابع نزيل أو عامل صيانة.',
            'لوحة وتقرير مالي شهري يوضح كل إيراد ومصروف.',
        ],
    },
};

export default function Phase2WaitlistPage() {
    const { features } = useAppConfig();
    const reduceMotion = useReducedMotion();

    const phase2List = useMemo(
        () => Object.values(features || {}).filter((f) => Number(f.phase) === 2),
        [features],
    );

    const [activeCategory, setActiveCategory] = useState('all');
    const [activeFeatureKey, setActiveFeatureKey] = useState(null);
    const [form, setForm] = useState({ role_type: '', name: '', phone: '', email: '' });
    const [formErrors, setFormErrors] = useState({});
    const [formResetKey, setFormResetKey] = useState(0);
    const [feedback, setFeedback] = useState({ type: '', text: '' });
    const [submitting, setSubmitting] = useState(false);

    const filteredList = useMemo(() => {
        if (activeCategory === 'all') {
            return phase2List;
        }
        return phase2List.filter((item) => {
            const meta = FEATURE_DETAILS[item.key];
            if (!meta) {
                return true;
            }
            if (activeCategory === 'tenant') {
                return meta.category === 'tenant' || meta.category === 'both';
            }
            if (activeCategory === 'landlord') {
                return meta.category === 'landlord' || meta.category === 'both';
            }
            return meta.category === activeCategory;
        });
    }, [phase2List, activeCategory]);

    useEffect(() => {
        if (!activeFeatureKey) {
            return undefined;
        }
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                setActiveFeatureKey(null);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [activeFeatureKey]);

    const openFeatureModal = (featureKey) => {
        const meta = FEATURE_DETAILS[featureKey];
        setActiveFeatureKey(featureKey);
        setFormErrors({});
        setFeedback({ type: '', text: '' });
        setForm((prev) => ({
            ...prev,
            role_type: meta?.defaultRole || prev.role_type || '',
        }));
    };

    const handleJoin = async (e) => {
        e.preventDefault();
        if (!activeFeatureKey) {
            return;
        }

        setFeedback({ type: '', text: '' });

        const errors = {};
        if (!form.role_type) {
            errors.role_type = 'يرجى تحديد صفتك (مالك / مستأجر / شركة).';
        }
        if (!form.name.trim()) {
            errors.name = 'يرجى إدخال الاسم الكامل.';
        }
        if (!form.phone.trim()) {
            errors.phone = 'يرجى إدخال رقم الموبايل للتواصل.';
        }

        if (Object.keys(errors).length > 0) {
            setFormErrors(errors);
            setFeedback({ type: 'error', text: 'يرجى استكمال الحقول المطلوبة قبل الإرسال.' });
            return;
        }

        setFormErrors({});
        setSubmitting(true);
        try {
            await publicApi.joinWaitlist({
                feature_key: activeFeatureKey,
                role_type: form.role_type,
                name: form.name.trim(),
                phone: form.phone.trim(),
                ...(form.email.trim() ? { email: form.email.trim() } : {}),
            });
            setFeedback({
                type: 'success',
                text: 'تم تسجيلك في قائمة الانتظار بنجاح! سنبلغك فور فتح هذه الميزة وتفعيل أولويتك.',
            });
            setForm({ role_type: '', name: '', phone: '', email: '' });
            setFormResetKey((prev) => prev + 1);
        } catch (err) {
            const apiErrors = err?.response?.data?.errors || {};
            if (Object.keys(apiErrors).length > 0) {
                setFormErrors({
                    role_type: apiErrors.role_type?.[0],
                    name: apiErrors.name?.[0],
                    phone: apiErrors.phone?.[0],
                });
            }
            const firstErr = Object.keys(apiErrors).length > 0
                ? Object.values(apiErrors).flat()[0]
                : null;
            setFeedback({
                type: 'error',
                text: firstErr || err?.response?.data?.message || 'تعذر التسجيل، تأكد من صحة البيانات.',
            });
        } finally {
            setSubmitting(false);
        }
    };

    const activeFeature = activeFeatureKey ? features?.[activeFeatureKey] : null;
    const activeMeta = activeFeatureKey ? FEATURE_DETAILS[activeFeatureKey] : null;
    const ActiveIcon = activeMeta?.icon || ShieldCheck;

    return (
        <motion.div
            initial={reduceMotion ? false : { opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
            className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10"
        >
            {/* Header Section */}
            <div className="rounded-3xl border border-[#E5E7EB] bg-white p-6 shadow-xs sm:p-8">
                <div className="flex flex-col justify-between gap-5 lg:flex-row lg:items-end">
                    <div className="max-w-3xl">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-[#FFF4E5] px-3 py-1 text-xs font-bold text-[#B45309]">
                            <Clock className="h-3.5 w-3.5" />
                            خارطة طريق إيجاركو — المرحلة القادمة
                        </span>
                        <h1 className="mt-3 text-2xl font-extrabold text-[#18181B] sm:text-3xl">
                            خدمات قادمة لبناء إيجار مضمون وآمن في مصر
                        </h1>
                        <p className="mt-2 text-sm leading-relaxed text-[#52525B]">
                            اضغط على أي خدمة من البطاقات بالأسفل لفتح الشرح التفصيلي: لازمتها إيه، وإزاي هتشتغل خطوة بخطوة لما تتفعل، وإزاي هتستفيد منها سواء كنت مستأجر أو مالك أو شركة — وسجّل في قائمة الانتظار بأولوية الإطلاق.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {CATEGORY_FILTERS.map((cat) => (
                            <button
                                key={cat.id}
                                type="button"
                                onClick={() => setActiveCategory(cat.id)}
                                className={`min-h-[40px] rounded-xl px-4 text-xs font-bold transition ${
                                    activeCategory === cat.id
                                        ? 'bg-[#19326A] text-white shadow-xs'
                                        : 'border border-[#E5E7EB] bg-[#F8F9FC] text-zinc-700 hover:bg-[#EEF2FA] hover:text-[#19326A]'
                                }`}
                            >
                                {cat.label}
                            </button>
                        ))}
                    </div>
                </div>
            </div>

            {/* Cards Grid */}
            <div className="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                {filteredList.map((item, idx) => {
                    const meta = FEATURE_DETAILS[item.key] || {};
                    const Icon = meta.icon || ShieldCheck;
                    const audienceLabel = AUDIENCE_BADGE_LABELS[meta.category] || 'للمنصة';

                    return (
                        <motion.article
                            key={item.key}
                            initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                            animate={{ opacity: 1, y: 0 }}
                            transition={{ duration: 0.22, delay: reduceMotion ? 0 : Math.min(idx * 0.04, 0.24) }}
                            onClick={() => openFeatureModal(item.key)}
                            role="button"
                            tabIndex={0}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter' || e.key === ' ') {
                                    e.preventDefault();
                                    openFeatureModal(item.key);
                                }
                            }}
                            className="group flex cursor-pointer flex-col justify-between rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs transition hover:border-[#19326A]/40 hover:shadow-md"
                        >
                            <div>
                                <div className="flex items-start justify-between gap-3">
                                    <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#EEF2FA] text-[#19326A] transition group-hover:bg-[#19326A] group-hover:text-white">
                                        <Icon className="h-5 w-5" />
                                    </div>
                                    <div className="flex flex-wrap items-center justify-end gap-1.5">
                                        <span className="rounded-full bg-[#F8F9FC] px-2.5 py-1 text-[11px] font-bold text-[#19326A]">
                                            {audienceLabel}
                                        </span>
                                        <span className="rounded-full bg-[#FFF4E5] px-2.5 py-1 text-[11px] font-bold text-[#B45309]">
                                            {STATUS_LABELS[item.status] || 'قريباً'}
                                        </span>
                                    </div>
                                </div>

                                <h2 className="mt-4 text-lg font-extrabold text-[#18181B] group-hover:text-[#19326A]">
                                    {item.name_ar}
                                </h2>
                                <p className="mt-1.5 text-sm leading-relaxed text-[#52525B]">
                                    {meta.tagline || item.description_ar}
                                </p>

                                {meta.pricingPreview && (
                                    <div className="mt-4 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-2 text-xs font-bold text-[#19326A] tabular-nums">
                                        {meta.pricingPreview}
                                    </div>
                                )}
                            </div>

                            <div className="mt-5 flex items-center justify-between border-t border-[#E5E7EB] pt-4 text-xs font-extrabold text-[#E68A2E] group-hover:text-[#C9731C]">
                                <span>افتح التفاصيل: لازمتها إيه وإزاي هتشتغل</span>
                                <ArrowLeft className="h-4 w-4 transition-transform group-hover:-translate-x-1" />
                            </div>
                        </motion.article>
                    );
                })}
            </div>

            {filteredList.length === 0 && (
                <div className="mt-6 rounded-2xl border border-dashed border-[#E5E7EB] bg-white p-10 text-center text-sm text-[#52525B]">
                    لا توجد خدمات قادمة في هذا التصنيف حالياً.
                </div>
            )}

            {/* Feature Details + Integrated Waitlist Modal */}
            <AnimatePresence>
                {activeFeatureKey && (
                    <motion.div
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        transition={{ duration: 0.18 }}
                        onClick={() => setActiveFeatureKey(null)}
                        className="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs"
                    >
                        <motion.div
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="waitlist-modal-title"
                            initial={reduceMotion ? false : { opacity: 0, scale: 0.97, y: 14 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, scale: 0.97, y: 10 }}
                            transition={{ duration: 0.22, ease: [0.22, 1, 0.36, 1] }}
                            onClick={(e) => e.stopPropagation()}
                            className="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-3xl border border-[#E5E7EB] bg-white p-5 shadow-2xl sm:p-7"
                        >
                            {/* Modal Header */}
                            <div className="flex items-start justify-between gap-4 border-b border-[#E5E7EB] pb-4">
                                <div className="flex items-start gap-3">
                                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#19326A] text-white">
                                        <ActiveIcon className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="rounded-full bg-[#FFF4E5] px-2.5 py-0.5 text-[11px] font-bold text-[#B45309]">
                                                {STATUS_LABELS[activeFeature?.status] || 'قائمة الانتظار'}
                                            </span>
                                            {activeMeta?.pricingPreview && (
                                                <span className="rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-bold text-[#19326A] tabular-nums">
                                                    {activeMeta.pricingPreview}
                                                </span>
                                            )}
                                        </div>
                                        <h2 id="waitlist-modal-title" className="mt-1.5 text-xl font-extrabold text-[#18181B]">
                                            {activeFeature?.name_ar || activeFeatureKey}
                                        </h2>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    aria-label="إغلاق النافذة"
                                    onClick={() => setActiveFeatureKey(null)}
                                    className="rounded-xl p-2 text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-700"
                                >
                                    <X className="h-5 w-5" />
                                </button>
                            </div>

                            {/* Box 1: Why (لازمتها إيه؟) */}
                            <div className="mt-5 rounded-2xl border border-[#E68A2E]/25 bg-[#FFFBF5] p-4 sm:p-5">
                                <div className="flex items-center gap-2 text-sm font-extrabold text-[#C9731C]">
                                    <HelpCircle className="h-4 w-4 shrink-0" />
                                    <span>لازمتها إيه؟ (المشكلة اللي بتحلها لك)</span>
                                </div>
                                <p className="mt-2 text-sm leading-relaxed text-[#18181B]">
                                    {activeMeta?.why || activeFeature?.description_ar}
                                </p>
                            </div>

                            {/* Box 2: How it will work step-by-step */}
                            {activeMeta?.howSteps?.length > 0 && (
                                <div className="mt-5 rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-4 sm:p-5">
                                    <div className="flex items-center gap-2 text-sm font-extrabold text-[#19326A]">
                                        <ListChecks className="h-4 w-4 shrink-0" />
                                        <span>إزاي هتشتغل خطوة بخطوة لما تنزل؟</span>
                                    </div>
                                    <ol className="mt-3 space-y-2.5">
                                        {activeMeta.howSteps.map((stepText, idx) => (
                                            <li
                                                key={idx}
                                                className="flex items-start gap-3 rounded-xl border border-[#E5E7EB] bg-white p-3 text-sm text-[#18181B]"
                                            >
                                                <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#19326A] text-xs font-extrabold text-white tabular-nums">
                                                    {idx + 1}
                                                </span>
                                                <span className="leading-relaxed">{stepText}</span>
                                            </li>
                                        ))}
                                    </ol>
                                </div>
                            )}

                            {/* Box 3: Benefits for each party */}
                            {(activeMeta?.benefitsTenant?.length > 0 || activeMeta?.benefitsLandlord?.length > 0) && (
                                <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-4">
                                        <div className="flex items-center gap-2 text-xs font-extrabold text-[#0F766E]">
                                            <Sparkles className="h-4 w-4 shrink-0" />
                                            <span>
                                                {activeFeatureKey === 'b2b_housing' ? 'فايدتها للشركة والموظف' : 'فايدتها للمستأجر'}
                                            </span>
                                        </div>
                                        <ul className="mt-2.5 space-y-2">
                                            {(activeMeta.benefitsTenant || []).map((b, i) => (
                                                <li key={i} className="flex items-start gap-2 text-xs leading-relaxed text-[#52525B]">
                                                    <CheckCircle2 className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#0F766E]" />
                                                    <span>{b}</span>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>

                                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-4">
                                        <div className="flex items-center gap-2 text-xs font-extrabold text-[#19326A]">
                                            <ShieldCheck className="h-4 w-4 shrink-0" />
                                            <span>فايدتها للمالك والمعلن</span>
                                        </div>
                                        <ul className="mt-2.5 space-y-2">
                                            {(activeMeta.benefitsLandlord || []).map((b, i) => (
                                                <li key={i} className="flex items-start gap-2 text-xs leading-relaxed text-[#52525B]">
                                                    <CheckCircle2 className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#19326A]" />
                                                    <span>{b}</span>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                </div>
                            )}

                            {/* Box 4: Integrated Waitlist Signup Form */}
                            <form
                                key={formResetKey}
                                onSubmit={handleJoin}
                                noValidate
                                className="mt-6 rounded-2xl border border-[#19326A]/20 bg-[#EEF2FA]/55 p-4 sm:p-5"
                            >
                                <h3 className="text-base font-extrabold text-[#19326A]">
                                    احجز دورك في قائمة الانتظار لهذه الخدمة
                                </h3>
                                <p className="mt-0.5 text-xs text-[#52525B]">
                                    سجّل بياناتك ليصلك إشعار فور التفعيل وأولوية الاستخدام قبل الإطلاق العام.
                                </p>

                                {feedback.text && (
                                    <div
                                        role={feedback.type === 'error' ? 'alert' : 'status'}
                                        aria-live="polite"
                                        className={`mt-3 rounded-xl px-3.5 py-2.5 text-xs font-bold ${
                                            feedback.type === 'error'
                                                ? 'border border-rose-200 bg-rose-50 text-rose-700'
                                                : 'border border-emerald-200 bg-emerald-50 text-[#0F766E]'
                                        }`}
                                    >
                                        {feedback.text}
                                    </div>
                                )}

                                <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <select
                                            aria-label="صفة المستخدم"
                                            aria-invalid={Boolean(formErrors.role_type)}
                                            value={form.role_type}
                                            onChange={(e) => {
                                                setForm({ ...form, role_type: e.target.value });
                                                if (formErrors.role_type) {
                                                    setFormErrors((prev) => ({ ...prev, role_type: undefined }));
                                                }
                                            }}
                                            className={`h-11 w-full rounded-xl border bg-white px-3 text-sm font-semibold text-[#18181B] focus:border-[#E68A2E] focus:outline-none ${
                                                formErrors.role_type ? 'border-rose-400' : 'border-[#E5E7EB]'
                                            }`}
                                        >
                                            <option value="">اختر صفتك (مالك / مستأجر / شركة)</option>
                                            <option value="landlord">مالك عقار / مؤجر</option>
                                            <option value="tenant">مستأجر / باحث عن سكن</option>
                                            <option value="company">شركة / جهة عمل</option>
                                        </select>
                                        {formErrors.role_type && (
                                            <p className="mt-1 text-xs font-bold text-rose-600">{formErrors.role_type}</p>
                                        )}
                                    </div>

                                    <div>
                                        <input
                                            type="text"
                                            aria-label="الاسم الكامل"
                                            aria-invalid={Boolean(formErrors.name)}
                                            placeholder="الاسم الكامل"
                                            value={form.name}
                                            onChange={(e) => {
                                                setForm({ ...form, name: e.target.value });
                                                if (formErrors.name) {
                                                    setFormErrors((prev) => ({ ...prev, name: undefined }));
                                                }
                                            }}
                                            className={`h-11 w-full rounded-xl border bg-white px-3 text-sm focus:border-[#E68A2E] focus:outline-none ${
                                                formErrors.name ? 'border-rose-400' : 'border-[#E5E7EB]'
                                            }`}
                                        />
                                        {formErrors.name && (
                                            <p className="mt-1 text-xs font-bold text-rose-600">{formErrors.name}</p>
                                        )}
                                    </div>

                                    <div>
                                        <input
                                            type="tel"
                                            dir="ltr"
                                            aria-label="رقم الموبايل"
                                            aria-invalid={Boolean(formErrors.phone)}
                                            placeholder="رقم الموبايل (مثال: 01012345678)"
                                            value={form.phone}
                                            onChange={(e) => {
                                                setForm({ ...form, phone: e.target.value });
                                                if (formErrors.phone) {
                                                    setFormErrors((prev) => ({ ...prev, phone: undefined }));
                                                }
                                            }}
                                            className={`h-11 w-full rounded-xl border bg-white px-3 text-sm tabular-nums focus:border-[#E68A2E] focus:outline-none ${
                                                formErrors.phone ? 'border-rose-400' : 'border-[#E5E7EB]'
                                            }`}
                                        />
                                        {formErrors.phone && (
                                            <p className="mt-1 text-xs font-bold text-rose-600">{formErrors.phone}</p>
                                        )}
                                    </div>

                                    <div>
                                        <input
                                            type="email"
                                            dir="ltr"
                                            aria-label="البريد الإلكتروني (اختياري)"
                                            placeholder="البريد الإلكتروني (اختياري)"
                                            value={form.email}
                                            onChange={(e) => setForm({ ...form, email: e.target.value })}
                                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm focus:border-[#E68A2E] focus:outline-none"
                                        />
                                    </div>
                                </div>

                                <div className="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                                    <button
                                        type="button"
                                        onClick={() => setActiveFeatureKey(null)}
                                        className="min-h-[44px] rounded-xl border border-[#E5E7EB] bg-white px-5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-50"
                                    >
                                        إغلاق
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={submitting}
                                        className="min-h-[44px] rounded-xl bg-[#E68A2E] px-6 text-sm font-bold text-white transition hover:bg-[#C9731C] disabled:opacity-60"
                                    >
                                        {submitting ? 'جاري التسجيل...' : 'سجلني في قائمة الانتظار'}
                                    </button>
                                </div>
                            </form>
                        </motion.div>
                    </motion.div>
                )}
            </AnimatePresence>
        </motion.div>
    );
}
