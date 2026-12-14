import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import {
    Building2,
    CheckCircle2,
    ChevronDown,
    FileText,
    HelpCircle,
    Mail,
    MapPin,
    MessageCircle,
    Phone,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import { useAppConfig } from '../../contexts/AppContext';

const FAQ_ITEMS = [
    {
        q: 'كيف أضيف إعلان وحدة للإيجار على إيجاركو؟',
        a: 'سجّل الدخول أو أنشئ حساب معلن جديد، ثم ادخل إلى لوحة المعلن واضغط على "إضافة إعلان جديد". يمكنك تحديد السعر الشهري أو اليومي، والمواصفات، وإرفاق الصور أو رابط جولة افتراضية ليتم نشر الوحدة للمستأجرين الجادين.',
    },
    {
        q: 'ما الفرق بين المالك المباشر والمكتب العقاري على المنصة؟',
        a: 'تحصل الإعلانات الموثقة لمالكها الحقيقي على شارة "مالك مباشر" بعد مراجعة مستند الملكية أو التفويض، مما يتيح للمستأجرين تصفيتها والتواصل بدون عمولة سمسرة إضافية.',
    },
    {
        q: 'كيف يعمل التطابق الذكي بين المستأجر والمالك؟',
        a: 'يسجّل المستأجر متطلباته (المحافظة، الميزانية، عدد الغرف، مدة العقد، وتاريخ الانتقال) في ملف تطابق ذكي، فتقارن المنصة وحدات المعلنين تلقائياً بنسبة توافق وتُرسل للمستأجر إشعاراً فور توفر وحدة مناسبة.',
    },
    {
        q: 'ما فائدة محضر الاستلام والفحص قبل التعاقد؟',
        a: 'يوثق محضر الاستلام حالة الشقة والعفش والأجهزة بالصور والفيديو قبل استلام المفاتيح مع بصمة رقمية وتأكيد الطرفين، لحفظ حقوق المالك والمستأجر ومنع الخلافات عند انتهاء الإيجار.',
    },
    {
        q: 'كيف يتم تفعيل الباقات المدفوعة للمعلنين؟',
        a: 'من تبويب "الباقات والترقية" في لوحة المعلن اختر الباقة المناسبة، وقم بالتحويل عبر فودافون كاش أو إنستا باي ثم ارفع صورة الإيصال ورقم العملية. يراجع فريق الإدارة الطلب ويتم تفعيل الباقة وإرسال إشعار فوري لك.',
    },
    {
        q: 'هل خدمة إيجار الغرف مجانية حالياً؟',
        a: 'نعم، تصفح الغرف المستقلة والمشتركة والتقديم عليها مجاني بالكامل خلال المرحلة الحالية، بدون أي عمولة منصة إضافية.',
    },
];

const STATIC_CONTENT = {
    about: {
        badge: 'عن المنصة',
        title: 'إيجاركو — المنصة المصرية المتخصصة في الإيجار الذكي الآمن',
        subtitle:
            'نعيد بناء تجربة الإيجار في مصر بعيداً عن الإعلانات الوهمية والسمسرة العشوائية، بأدوات عملية تحفظ وقت وحقوق المالك والمستأجر.',
        sections: [
            {
                title: 'تخصص كامل في الإيجار فقط',
                body: 'على عكس مواقع الإعلانات المبوبة العامة، صُممت إيجاركو بالكامل لدورة الإيجار المصرية: سكني طويل المدة، مفروش، سكن مغتربين وطلبة، إيجار بالغرفة، مصايف، ومقرات إدارية وتجارية.',
            },
            {
                title: 'تحقق من التوفر وجودة الإعلان',
                body: 'نفرض بيانات واضحة قبل النشر، ونوفر للمعلن تأكيد التوفر بضغطة زر وإيقاف استقبال المكالمات فور تأجير الوحدة، مع إمكانية مشاركة رابط مستقل للوحدة على واتساب وفيسبوك.',
            },
            {
                title: 'منظومة ثقة متكاملة للطرفين',
                body: 'نوفر التطابق الذكي بناءً على الميزانية والمواصفات، ومحضر استلام موثق بالصور والفيديو، ودليل انتقال الإيجار القديم لتسعير الوحدات بدقة والوصول لأقرب بديل مناسب.',
            },
        ],
    },
    terms: {
        badge: 'الشروط والأحكام',
        title: 'شروط وأحكام استخدام منصة إيجاركو',
        subtitle:
            'باستخدامك موقع أو خدمات إيجاركو فإنك توافق على الالتزام بهذه البنود المنظمة للعلاقة بين المنصة والمعلنين والمستأجرين.',
        sections: [
            {
                title: '1. صحة البيانات والإعلانات',
                body: 'يتعهد المعلن بأن جميع الصور، الأسعار، المساحات، وتوفر الوحدة حقيقية ومحدثة، وبأن له الصفة القانونية لتأجير الوحدة (مالك مباشر أو مفوض رسمياً). يحق لإدارة إيجاركو إيقاف أي إعلان مضلل أو مكرر أو منتهي الصلاحية.',
            },
            {
                title: '2. التعاملات والمدفوعات المباشرة',
                body: 'تعمل إيجاركو كوسيط تقني يربط المعلنين بالمستأجرين ويوفر أدوات توثيق وفحص. يظل فحص المستندات القانونية والوحدة على أرض الواقع مسؤولية الطرفين قبل دفع أي عربون أو تأمين.',
            },
            {
                title: '3. الباقات وخدمات التمييز',
                body: 'تُفعّل الباقات المدفوعة وخدمات التمييز بعد مراجعة إيصال التحويل من الإدارة وفق المدة وعدد الإعلانات المحددين في كل باقة. لا تُسترد قيمة الباقات بعد استهلاك رصيد الإعلانات أو التمييز.',
            },
            {
                title: '4. البلاغات والسلوك المقبول',
                body: 'يُمنع نشر أي محتوى مخالف للقانون أو بيانات تواصل احتيالية. الإعلانات التي تتلقى بلاغات موثقة تخضع للمراجعة وقد تتوقف تلقائياً لحماية المستخدمين.',
            },
        ],
    },
    privacy: {
        badge: 'سياسة الخصوصية',
        title: 'حماية بياناتك وخصوصيتك في إيجاركو',
        subtitle:
            'نحترم خصوصية زوارنا ومستخدمينا، ونجمع فقط الحد الأدنى من البيانات اللازم لتشغيل خدمات الإيجار والتطابق والتوثيق بأمان.',
        sections: [
            {
                title: '1. البيانات التي نجمعها',
                body: 'عند التسجيل نجمع الاسم، البريد الإلكتروني، ورقم الهاتف، بالإضافة إلى بيانات الإعلانات أو طلبات التطابق التي تدخلها طواعية. عند طلب توثيق المالك المباشر تُراجع المستندات من فريق الصلاحيات المختص فقط.',
            },
            {
                title: '2. كيف نستخدم بياناتك',
                body: 'تُستخدم بياناتك لتمكين التواصل بين المالك والمستأجر، وإرسال تنبيهات التطابق وتأكيد الباقات، وتحسين جودة نتائج البحث. لا نبيع ولا نشارك أرقام الهواتف أو البريد الإلكتروني مع جهات تسويقية خارجية.',
            },
            {
                title: '3. روابط المشاركة العامة',
                body: 'تخفي صفحات مشاركة محضر الاستلام العامة أرقام هواتف الأطراف افتراضياً وتظهر الأسماء وحالة التوثيق فقط حفاظاً على الخصوصية.',
            },
            {
                title: '4. التحكم في الحساب وحذف البيانات',
                body: 'يمكنك تعديل بياناتك، تغيير كلمة المرور، أو حذف حسابك نهائياً في أي وقت من صفحة الملف الشخصي في حسابك.',
            },
        ],
    },
    faq: {
        badge: 'مركز المساعدة',
        title: 'الأسئلة الشائعة حول إيجاركو',
        subtitle:
            'إجابات واضحة وسريعة على أكثر الأسئلة تكراراً من الملاك والمكاتب العقارية والمستأجرين.',
    },
    contact: {
        badge: 'قنوات الدعم الرسمية',
        title: 'تواصل مع فريق إيجاركو',
        subtitle:
            'فريقنا جاهز للرد على استفسارات المعلنين، مراجعة طلبات التوثيق، ومساعدتك في اختيار الباقة أو حل أي مشكلة تقنية.',
    },
};

export default function StaticInfoPage({ page = 'about' }) {
    const prefersReducedMotion = useReducedMotion();
    const { siteSettings } = useAppConfig();
    const [openFaqIndex, setOpenFaqIndex] = useState(0);

    const content = STATIC_CONTENT[page] || STATIC_CONTENT.about;
    const phone = siteSettings?.site_phone || '';
    const whatsapp = siteSettings?.whatsapp_number || phone;
    const email = siteSettings?.site_email || '';
    const address = siteSettings?.site_address || '';

    const normalizedWa = whatsapp.replace(/[^\d]/g, '');
    const waHref = normalizedWa
        ? `https://wa.me/${normalizedWa.startsWith('0') ? `2${normalizedWa}` : normalizedWa}`
        : null;

    const motionProps = prefersReducedMotion
        ? {}
        : {
              initial: { opacity: 0, y: 12 },
              animate: { opacity: 1, y: 0 },
              transition: { duration: 0.28, ease: 'easeOut' },
          };

    const cardMotionProps = (index) =>
        prefersReducedMotion
            ? {}
            : {
                  initial: { opacity: 0, y: 12 },
                  animate: { opacity: 1, y: 0 },
                  transition: { duration: 0.25, delay: Math.min(index * 0.05, 0.25), ease: 'easeOut' },
              };

    const sectionGridCols =
        content.sections?.length === 4 ? 'md:grid-cols-2 lg:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-3';

    return (
        <div className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
            <motion.section
                key={page}
                {...motionProps}
                className="relative overflow-hidden rounded-3xl border border-[#19326A]/10 bg-[#19326A] px-6 py-10 text-white shadow-sm sm:px-10 sm:py-12"
            >
                <div className="max-w-3xl">
                    <span className="inline-flex items-center gap-1.5 rounded-full border border-[#E68A2E]/40 bg-[#E68A2E]/20 px-3.5 py-1 text-xs font-bold text-[#FFF4E5]">
                        {page === 'terms' && <FileText className="h-3.5 w-3.5 text-[#E68A2E]" />}
                        {page === 'privacy' && <ShieldCheck className="h-3.5 w-3.5 text-[#E68A2E]" />}
                        {page === 'faq' && <HelpCircle className="h-3.5 w-3.5 text-[#E68A2E]" />}
                        {page === 'contact' && <MessageCircle className="h-3.5 w-3.5 text-[#E68A2E]" />}
                        {page === 'about' && <Building2 className="h-3.5 w-3.5 text-[#E68A2E]" />}
                        <span>{content.badge}</span>
                    </span>
                    <h1 className="mt-4 text-2xl font-extrabold leading-tight sm:text-3xl lg:text-4xl">
                        {content.title}
                    </h1>
                    <p className="mt-3 text-sm leading-relaxed text-slate-200 sm:text-base">
                        {content.subtitle}
                    </p>
                </div>
            </motion.section>

            {page === 'faq' && (
                <section className="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div className="space-y-3 lg:col-span-8">
                        {FAQ_ITEMS.map((item, idx) => {
                            const isOpen = openFaqIndex === idx;
                            return (
                                <div
                                    key={item.q}
                                    className="overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-xs transition"
                                >
                                    <button
                                        type="button"
                                        aria-expanded={isOpen}
                                        onClick={() => setOpenFaqIndex(isOpen ? -1 : idx)}
                                        className="flex w-full items-center justify-between gap-4 px-5 py-4 text-start text-sm font-extrabold text-[#19326A] transition hover:bg-[#F8F9FC]"
                                    >
                                        <span>{item.q}</span>
                                        <ChevronDown
                                            className={`h-4 w-4 shrink-0 text-[#E68A2E] transition-transform duration-200 ${
                                                isOpen ? 'rotate-180' : ''
                                            }`}
                                        />
                                    </button>
                                    {isOpen && (
                                        <div className="border-t border-[#E5E7EB] bg-[#F8F9FC]/60 px-5 py-4 text-sm leading-relaxed text-zinc-700">
                                            {item.a}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                    <aside className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs lg:col-span-4 lg:self-start">
                        <h2 className="text-base font-extrabold text-[#19326A]">لم تجد إجابتك؟</h2>
                        <p className="mt-2 text-xs leading-relaxed text-zinc-600">
                            تصفح أدوات إيجاركو المتقدمة أو تواصل مباشرة مع فريق الدعم عبر صفحة التواصل الرسمية.
                        </p>
                        <div className="mt-5 flex flex-col gap-2.5">
                            <Link
                                to="/contact"
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-[#19326A] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                            >
                                <MessageCircle className="h-4 w-4" />
                                تواصل معنا الآن
                            </Link>
                            <Link
                                to="/search"
                                className="inline-flex items-center justify-center gap-2 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-4 py-2.5 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                            >
                                <Sparkles className="h-4 w-4 text-[#E68A2E]" />
                                ابدأ البحث عن وحدة
                            </Link>
                        </div>
                    </aside>
                </section>
            )}

            {page === 'contact' && (
                <section className="mt-8 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
                    <motion.div {...cardMotionProps(0)} className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs">
                        <div className="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A]">
                            <Phone className="h-5 w-5" />
                        </div>
                        <h2 className="mt-4 text-sm font-extrabold text-[#19326A]">الهاتف الرسمي</h2>
                        <p className="mt-1.5 text-sm font-bold text-zinc-700 tabular-nums" dir="ltr">
                            {phone || 'سيتم التحديث قريباً من إعدادات المنصة'}
                        </p>
                    </motion.div>

                    <motion.div {...cardMotionProps(1)} className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs">
                        <div className="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#0F766E]">
                            <MessageCircle className="h-5 w-5" />
                        </div>
                        <h2 className="mt-4 text-sm font-extrabold text-[#19326A]">واتساب الدعم</h2>
                        <p className="mt-1.5 text-sm font-bold text-zinc-700 tabular-nums" dir="ltr">
                            {whatsapp || 'غير مضاف حالياً'}
                        </p>
                        {waHref && (
                            <a
                                href={waHref}
                                target="_blank"
                                rel="noreferrer"
                                className="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-[#0F766E] px-3.5 py-2 text-xs font-bold text-white transition hover:opacity-90"
                            >
                                مراسلة عبر واتساب
                            </a>
                        )}
                    </motion.div>

                    <motion.div {...cardMotionProps(2)} className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs">
                        <div className="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#FFF4E5] text-[#C9731C]">
                            <Mail className="h-5 w-5" />
                        </div>
                        <h2 className="mt-4 text-sm font-extrabold text-[#19326A]">البريد الإلكتروني</h2>
                        <p className="mt-1.5 break-all text-sm font-bold text-zinc-700" dir="ltr">
                            {email || 'support@ejarku.com'}
                        </p>
                    </motion.div>

                    <motion.div {...cardMotionProps(3)} className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs">
                        <div className="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A]">
                            <MapPin className="h-5 w-5" />
                        </div>
                        <h2 className="mt-4 text-sm font-extrabold text-[#19326A]">المقر الرئيسي</h2>
                        <p className="mt-1.5 text-sm font-semibold text-zinc-700">
                            {address || 'القاهرة، جمهورية مصر العربية'}
                        </p>
                    </motion.div>
                </section>
            )}

            {(page === 'about' || page === 'terms' || page === 'privacy') && (
                <section className={`mt-8 grid grid-cols-1 gap-5 ${sectionGridCols}`}>
                    {content.sections.map((section, idx) => (
                        <motion.article
                            key={section.title}
                            {...cardMotionProps(idx)}
                            className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs"
                        >
                            <div className="inline-flex items-center gap-2 text-[#0F766E]">
                                <CheckCircle2 className="h-4 w-4 shrink-0" />
                                <h2 className="text-base font-extrabold text-[#19326A]">{section.title}</h2>
                            </div>
                            <p className="mt-3 text-sm leading-relaxed text-zinc-700">{section.body}</p>
                        </motion.article>
                    ))}
                </section>
            )}

            <section className="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E5E7EB] bg-white px-6 py-5 shadow-xs">
                <div>
                    <h2 className="text-sm font-extrabold text-[#19326A]">روابط مفيدة في إيجاركو</h2>
                    <p className="mt-0.5 text-xs text-zinc-600">
                        استكشف صفحات الثقة والدعم أو عد لتصفح الوحدات المتاحة.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Link
                        to="/about"
                        className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 py-2 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                    >
                        عن إيجاركو
                    </Link>
                    <Link
                        to="/faq"
                        className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 py-2 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                    >
                        الأسئلة الشائعة
                    </Link>
                    <Link
                        to="/terms"
                        className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 py-2 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                    >
                        الشروط والأحكام
                    </Link>
                    <Link
                        to="/privacy"
                        className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 py-2 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                    >
                        سياسة الخصوصية
                    </Link>
                    <Link
                        to="/contact"
                        className="rounded-xl bg-[#19326A] px-3.5 py-2 text-xs font-bold text-white transition hover:bg-[#122550]"
                    >
                        تواصل معنا
                    </Link>
                </div>
            </section>
        </div>
    );
}
