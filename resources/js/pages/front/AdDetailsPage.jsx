import React, { useEffect, useState } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import {
    Armchair,
    BadgeCheck,
    Bath,
    BedDouble,
    Building2,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Compass,
    ExternalLink,
    Flag,
    Heart,
    Images,
    MapPin,
    Maximize2,
    MessageSquare,
    Phone,
    Share2,
    ShieldAlert,
    ShieldCheck,
    Star,
    X,
} from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';
import { useAuth } from '../../contexts/AuthContext';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';

const FINISHING_LABELS = {
    super_lux: 'سوبر لوكس',
    lux: 'لوكس',
    semi_finished: 'نصف تشطيب',
    core_shell: 'على الطوب الأحمر',
    furnished: 'مفروش بالكامل',
    furnished_modern: 'مفروش مودرن',
    furnished_classic: 'مفروش كلاسيك',
};

const UNIT_LABELS = {
    daily: 'يوم',
    weekly: 'أسبوع',
    monthly: 'شهر',
    yearly: 'سنة',
};

export default function AdDetailsPage() {
    const { id } = useParams();
    const { hash } = useLocation();
    const { user, isAdSaved, setAdSavedState } = useAuth();
    const reduceMotion = useReducedMotion();
    const [ad, setAd] = useState(null);
    const [similar, setSimilar] = useState([]);
    const [isSaved, setIsSaved] = useState(false);
    const [loading, setLoading] = useState(true);
    const [activeImg, setActiveImg] = useState(0);
    const [mediaTab, setMediaTab] = useState('photos');
    const [lightboxOpen, setLightboxOpen] = useState(false);
    const [phoneShown, setPhoneShown] = useState(false);
    const [contactData, setContactData] = useState({ phone: '', whatsapp: '' });
    const [contactMsg, setContactMsg] = useState('');
    const [wantWhatsapp, setWantWhatsapp] = useState(true);
    const [feedback, setFeedback] = useState('');
    const [avatarError, setAvatarError] = useState(false);

    const [reportOpen, setReportOpen] = useState(false);
    const [reportReason, setReportReason] = useState('');
    const [reportDetails, setReportDetails] = useState('');
    const [reportError, setReportError] = useState('');

    useEffect(() => {
        if (hash === '#report') {
            setReportError('');
            setReportOpen(true);
        }
    }, [hash]);

    useEffect(() => {
        if (!reportOpen && !lightboxOpen) return undefined;
        const onKeyDown = (event) => {
            if (event.key === 'Escape') {
                setReportOpen(false);
                setLightboxOpen(false);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [reportOpen, lightboxOpen]);

    useEffect(() => {
        if (!feedback) return undefined;
        const timer = window.setTimeout(() => setFeedback(''), 6000);
        return () => window.clearTimeout(timer);
    }, [feedback]);

    useEffect(() => {
        let mounted = true;
        setLoading(true);
        setActiveImg(0);
        setMediaTab('photos');
        setPhoneShown(false);
        setFeedback('');
        setAvatarError(false);
        setContactData({ phone: '', whatsapp: '' });

        adsApi
            .show(id)
            .then((res) => {
                if (!mounted) return;
                const payload = res?.data || {};
                const adItem = payload?.ad || (payload?.id ? payload : null);
                setAd(adItem);
                setSimilar(Array.isArray(payload?.similar) ? payload.similar : []);
                const savedFromServer = Boolean(payload?.is_saved);
                setIsSaved(savedFromServer || isAdSaved(adItem?.id ?? id));
            })
            .catch(() => {
                if (mounted) {
                    setAd(null);
                    setSimilar([]);
                }
            })
            .finally(() => {
                if (mounted) setLoading(false);
            });

        return () => {
            mounted = false;
        };
    }, [id]);

    const handleSave = async () => {
        if (!user) {
            setFeedback('يرجى تسجيل الدخول لحفظ الإعلان في المفضلة.');
            return;
        }
        try {
            const res = await adsApi.toggleSave(id);
            const nextSaved = Boolean(res?.data?.saved ?? !isSaved);
            setIsSaved(nextSaved);
            setAdSavedState(Number(ad?.id ?? id), nextSaved);
        } catch {
            setFeedback('تعذر تحديث حالة المفضلة.');
        }
    };

    const handleContact = async (type) => {
        if (type === 'message' && !user) {
            setFeedback('يرجى تسجيل الدخول أولاً لإرسال استفسار خاص للمعلن.');
            return;
        }
        if (type === 'message' && !contactMsg.trim()) {
            setFeedback('يرجى كتابة نص الاستفسار أولاً.');
            return;
        }
        try {
            const res = await adsApi.contact(id, {
                type: type === 'call' ? 'phone' : 'inquiry',
                message: type === 'message' ? contactMsg.trim() : undefined,
                wants_whatsapp_reply: wantWhatsapp,
            });
            const info = res?.data || {};
            setContactData({
                phone: info.phone || '',
                whatsapp: info.whatsapp || '',
            });
            if (type === 'call') setPhoneShown(true);
            setFeedback(type === 'message' ? 'تم إرسال استفسارك للمعلن بنجاح.' : 'تم إظهار بيانات التواصل بنجاح.');
            if (type === 'message') setContactMsg('');
        } catch (err) {
            setFeedback(err?.response?.data?.message || 'تعذر إرسال التواصل.');
        }
    };

    const handleShare = async () => {
        const shareUrl = ad?.share_slug ? `${window.location.origin}/u/${ad.share_slug}` : window.location.href;
        try {
            if (!navigator.clipboard?.writeText) {
                throw new Error('Clipboard unavailable');
            }
            await navigator.clipboard.writeText(shareUrl);
            setFeedback('تم نسخ رابط المشاركة الاحترافي بنجاح.');
        } catch {
            setFeedback('تعذر نسخ الرابط تلقائياً، يمكنك نسخه من شريط المتصفح.');
        }
    };

    const handleReport = async (e) => {
        e.preventDefault();
        setReportError('');
        if (!user) {
            setReportError('يرجى تسجيل الدخول لإرسال بلاغ.');
            return;
        }
        if (!reportReason) {
            setReportError('يرجى اختيار سبب البلاغ.');
            return;
        }
        if (!reportDetails.trim()) {
            setReportError('يرجى كتابة تفاصيل البلاغ قبل الإرسال.');
            return;
        }
        try {
            await adsApi.report(id, { reason: reportReason, details: reportDetails.trim() });
            setReportOpen(false);
            setReportReason('');
            setReportDetails('');
            setFeedback('شكراً لك، تم استلام بلاغك وسيتم مراجعته فوراً.');
        } catch (err) {
            setReportError(err?.response?.data?.message || 'تعذر إرسال البلاغ.');
        }
    };

    if (loading) {
        return (
            <div className="w-full px-4 py-10 sm:px-6 lg:px-8 2xl:px-10">
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="lg:col-span-8">
                        <SkeletonCard />
                    </div>
                    <div className="lg:col-span-4">
                        <SkeletonCard />
                    </div>
                </div>
            </div>
        );
    }

    if (!ad) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-16 text-center">
                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-10 shadow-xs">
                    <Building2 className="mx-auto h-12 w-12 text-[#E68A2E]" />
                    <h1 className="mt-3 text-xl font-extrabold text-[#18181B]">الإعلان غير موجود أو تم حذفه</h1>
                    <p className="mt-1 text-sm text-zinc-500">ربما انتهت صلاحية هذا الإعلان أو تم تأجير الوحدة.</p>
                    <Link
                        to="/"
                        className="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#122550]"
                    >
                        العودة للرئيسية
                    </Link>
                </div>
            </div>
        );
    }

    const vendor = ad.vendor_profile || ad.vendor || null;
    const rawImages = ad.images?.length ? ad.images.map((i) => i.url || i.path).filter(Boolean) : [];
    const images = rawImages.length > 0 ? rawImages : [ad.main_image || '/images/placeholder-unit.jpg'];
    const isDirectOwner = Boolean(ad.ownership_verified || vendor?.is_direct_owner_verified);
    const ownerName = vendor?.display_name || ad.user?.name || 'معلن إيجاركو';
    const ownerAvatar = vendor?.logo_url || ad.user?.avatar_url;
    const reviews = ad.reviews || [];
    const amenities = ad.amenities || [];
    const priceFormatted = Number(ad.price || 0).toLocaleString('en-US');
    const unitLabel = UNIT_LABELS[ad.price_unit] || 'شهر';

    const handleImgError = (e) => {
        e.currentTarget.onerror = null;
        e.currentTarget.src = '/images/placeholder-unit.jpg';
    };

    const safeVirtualTourUrl =
        typeof ad.virtual_tour_url === 'string' && ad.virtual_tour_url.trim().startsWith('https://')
            ? ad.virtual_tour_url.trim()
            : '';

    const shareUrl = ad?.share_slug ? `${window.location.origin}/u/${ad.share_slug}` : window.location.href;
    const waText = `مرحباً، أستفسر عن إعلان "${ad.title}" عبر منصة إيجاركو:\n${shareUrl}`;
    const whatsappHref = contactData.whatsapp
        ? `https://wa.me/${String(contactData.whatsapp).replace(/\D+/g, '').replace(/^01/, '201')}?text=${encodeURIComponent(waText)}`
        : null;

    const handleWhatsappClick = () => {
        if (user) {
            adsApi.contact(id, { type: 'whatsapp' }).catch(() => {});
        }
    };

    return (
        <div className="w-full px-4 py-6 sm:px-6 lg:px-8 2xl:px-10">
            <AnimatePresence>
                {feedback && (
                    <motion.div
                        key="ad-feedback-toast"
                        role="status"
                        aria-live="polite"
                        initial={reduceMotion ? false : { opacity: 0, y: -10 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, y: -10 }}
                        transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                        className="fixed inset-x-4 top-20 z-[60] mx-auto flex max-w-md items-center justify-between gap-3 rounded-2xl border border-[#19326A]/20 bg-white px-4 py-3 text-xs font-extrabold text-[#19326A] shadow-2xl"
                    >
                        <div className="flex min-w-0 items-center gap-2.5">
                            <CheckCircle2 className="h-4 w-4 shrink-0 text-[#0F766E]" />
                            <div className="min-w-0">
                                <span>{feedback} </span>
                                {!user && feedback.includes('تسجيل الدخول') && (
                                    <Link to="/login" className="underline text-[#E68A2E]">
                                        تسجيل الدخول الآن
                                    </Link>
                                )}
                            </div>
                        </div>
                        <button
                            type="button"
                            aria-label="إغلاق التنبيه"
                            onClick={() => setFeedback('')}
                            className="shrink-0 rounded-lg p-1 text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-700"
                        >
                            <X className="h-4 w-4" />
                        </button>
                    </motion.div>
                )}
            </AnimatePresence>

            <div className="mb-4 flex flex-wrap items-center justify-between gap-3 text-xs text-zinc-500">
                <nav className="flex flex-wrap items-center gap-1.5 font-semibold">
                    <Link to="/" className="hover:text-[#19326A]">الرئيسية</Link>
                    {ad.marketplace?.slug && (
                        <>
                            <ChevronLeft className="h-3.5 w-3.5" />
                            <Link to={`/m/${ad.marketplace.slug}`} className="hover:text-[#19326A]">
                                {ad.marketplace.name}
                            </Link>
                        </>
                    )}
                    {ad.category?.name && (
                        <>
                            <ChevronLeft className="h-3.5 w-3.5" />
                            <span>{ad.category.name}</span>
                        </>
                    )}
                    {ad.area?.name && (
                        <>
                            <ChevronLeft className="h-3.5 w-3.5" />
                            <span className="font-bold text-[#19326A]">{ad.area.name}</span>
                        </>
                    )}
                </nav>

                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        onClick={handleSave}
                        className={`inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 font-bold transition ${
                            isSaved
                                ? 'border-rose-200 bg-rose-50 text-rose-600'
                                : 'border-[#E5E7EB] bg-white text-zinc-700 hover:border-[#19326A] hover:text-[#19326A]'
                        }`}
                    >
                        <Heart className={`h-3.5 w-3.5 ${isSaved ? 'fill-current' : ''}`} />
                        <span>{isSaved ? 'محفوظ' : 'حفظ'}</span>
                    </button>

                    <button
                        type="button"
                        onClick={handleShare}
                        className="inline-flex items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-3 py-1.5 font-bold text-zinc-700 transition hover:border-[#19326A] hover:text-[#19326A]"
                    >
                        <Share2 className="h-3.5 w-3.5" />
                        <span>مشاركة</span>
                    </button>
                </div>
            </div>

            <div className="grid grid-cols-1 gap-8 lg:grid-cols-12">
                <div className="min-w-0 space-y-6 lg:col-span-8">
                    <div className="overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white p-3 shadow-[0_12px_32px_-16px_rgba(25,50,106,0.16)]">
                        {safeVirtualTourUrl && (
                            <div className="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-1.5">
                                <div className="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        onClick={() => setMediaTab('photos')}
                                        className={`inline-flex min-h-[36px] items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-extrabold transition ${
                                            mediaTab === 'photos'
                                                ? 'bg-[#19326A] text-white shadow-xs'
                                                : 'text-zinc-700 hover:bg-white'
                                        }`}
                                    >
                                        <Images className="h-3.5 w-3.5" />
                                        <span>معرض الصور ({images.length})</span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setMediaTab('tour')}
                                        className={`inline-flex min-h-[36px] items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-extrabold transition ${
                                            mediaTab === 'tour'
                                                ? 'bg-[#E68A2E] text-white shadow-xs'
                                                : 'text-[#19326A] hover:bg-white'
                                        }`}
                                    >
                                        <Compass className="h-3.5 w-3.5" />
                                        <span>جولة افتراضية 360°</span>
                                    </button>
                                </div>
                                {mediaTab === 'tour' && (
                                    <a
                                        href={safeVirtualTourUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center gap-1 px-2 text-xs font-bold text-[#19326A] hover:text-[#E68A2E]"
                                    >
                                        <ExternalLink className="h-3.5 w-3.5" />
                                        <span>فتح في نافذة جديدة</span>
                                    </a>
                                )}
                            </div>
                        )}

                        {mediaTab === 'tour' && safeVirtualTourUrl ? (
                            <div className="relative aspect-[16/10] overflow-hidden rounded-xl bg-[#122550]">
                                <iframe
                                    src={safeVirtualTourUrl}
                                    title={`جولة 360° — ${ad.title}`}
                                    sandbox="allow-scripts allow-same-origin allow-popups"
                                    allow="fullscreen; xr-spatial-tracking"
                                    loading="lazy"
                                    className="h-full w-full border-0"
                                />
                            </div>
                        ) : (
                            <>
                                <div className="relative aspect-[16/10] overflow-hidden rounded-xl bg-zinc-100">
                                    <img
                                        src={images[activeImg]}
                                        alt={ad.title}
                                        onError={handleImgError}
                                        className="h-full w-full object-cover"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setLightboxOpen(true)}
                                        className="absolute bottom-3 start-3 inline-flex items-center gap-1.5 rounded-xl bg-white/95 px-3.5 py-2 text-xs font-bold text-[#18181B] shadow-md transition hover:bg-white"
                                    >
                                        <Images className="h-4 w-4 text-[#19326A]" />
                                        شاهد جميع الصور ({images.length})
                                    </button>
                                </div>

                                {images.length > 1 && (
                                    <div className="mt-3 flex gap-2 overflow-x-auto pb-1">
                                        {images.map((img, idx) => (
                                            <button
                                                key={idx}
                                                type="button"
                                                onClick={() => setActiveImg(idx)}
                                                className={`h-16 w-24 shrink-0 overflow-hidden rounded-xl border-2 transition ${
                                                    idx === activeImg ? 'border-[#19326A]' : 'border-transparent opacity-70 hover:opacity-100'
                                                }`}
                                            >
                                                <img src={img} alt="" onError={handleImgError} className="h-full w-full object-cover" />
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </>
                        )}
                    </div>

                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs">
                        <div className="flex flex-wrap items-center gap-2">
                            {Boolean(ad.is_featured) && (
                                <span className="rounded-full bg-[#FFF4E5] px-3 py-1 text-xs font-bold text-[#C9731C]">مميز</span>
                            )}
                            {isDirectOwner && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-[#E8F5EE] px-3 py-1 text-xs font-bold text-[#0F5132]">
                                    <ShieldCheck className="h-3.5 w-3.5" />
                                    مالك مباشر (بدون وسيط)
                                </span>
                            )}
                            {Boolean(ad.is_verified_listing) && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                    <BadgeCheck className="h-3.5 w-3.5" />
                                    إعلان موثّق
                                </span>
                            )}
                            {Boolean(vendor?.is_verified) && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-[#EEF2FA] px-3 py-1 text-xs font-bold text-[#19326A]">
                                    <BadgeCheck className="h-3.5 w-3.5" />
                                    حساب موثق
                                </span>
                            )}
                            {vendor?.avg_response_minutes !== null && vendor?.avg_response_minutes !== undefined && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-[#FFF4E5] px-3 py-1 text-xs font-bold text-[#C9731C] tabular-nums">
                                    {Number(vendor.avg_response_minutes) <= 60
                                        ? 'سريع الرد (خلال ساعة)'
                                        : Number(vendor.avg_response_minutes) <= 360
                                          ? 'يرد في نفس اليوم'
                                          : `متوسط الرد: ${Math.round(Number(vendor.avg_response_minutes) / 60)} ساعة`}
                                </span>
                            )}
                            {Boolean(ad.is_for_expats) && (
                                <span className="rounded-full border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-1 text-xs font-bold text-zinc-700">مناسب للمغتربين</span>
                            )}
                            {Boolean(ad.is_for_students) && (
                                <span className="rounded-full border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-1 text-xs font-bold text-zinc-700">سكن للطلبة</span>
                            )}
                        </div>

                        <div className="mt-3 flex flex-wrap items-baseline justify-between gap-4">
                            <h1 className="text-2xl font-extrabold text-[#18181B]">{ad.title}</h1>
                            <div className="text-2xl font-extrabold text-[#19326A] tabular-nums">
                                {priceFormatted}{' '}
                                <span className="text-sm font-semibold text-zinc-500">ج.م / {unitLabel}</span>
                            </div>
                        </div>

                        <div className="mt-2 flex flex-wrap items-center gap-3 text-sm text-zinc-500">
                            <p className="flex items-center gap-1.5">
                                <MapPin className="h-4 w-4 text-[#E68A2E]" />
                                {[ad.area?.name, ad.area?.city?.name].filter(Boolean).join('، ') || 'مصر'}
                            </p>
                            <span className="text-xs font-semibold text-zinc-400 tabular-nums">
                                آخر تحديث: {String(ad.availability_updated_at || ad.last_availability_confirmed_at || ad.updated_at || ad.created_at || '').slice(0, 10) || 'حديثاً'}
                            </span>
                        </div>

                        <div className="mt-5 grid grid-cols-2 gap-3 border-t border-zinc-100 pt-5 sm:grid-cols-3">
                            {ad.bedrooms_count > 0 && (
                                <div className="flex items-center gap-2 rounded-xl bg-[#F8F9FC] p-3 text-xs font-bold">
                                    <BedDouble className="h-4 w-4 text-[#E68A2E]" />
                                    <span>{ad.bedrooms_count} غرف</span>
                                </div>
                            )}
                            {ad.bathrooms_count > 0 && (
                                <div className="flex items-center gap-2 rounded-xl bg-[#F8F9FC] p-3 text-xs font-bold">
                                    <Bath className="h-4 w-4 text-[#E68A2E]" />
                                    <span>{ad.bathrooms_count} حمام</span>
                                </div>
                            )}
                            {ad.area_sqm > 0 && (
                                <div className="flex items-center gap-2 rounded-xl bg-[#F8F9FC] p-3 text-xs font-bold tabular-nums">
                                    <Maximize2 className="h-4 w-4 text-[#E68A2E]" />
                                    <span>{ad.area_sqm} م²</span>
                                </div>
                            )}
                            {(ad.is_furnished !== null && ad.is_furnished !== undefined ||
                                ['furnished', 'furnished_modern', 'furnished_classic'].includes(ad.finishing_type)) && (
                                <div className="flex items-center gap-2 rounded-xl bg-[#F8F9FC] p-3 text-xs font-bold">
                                    <Armchair className="h-4 w-4 text-[#E68A2E]" />
                                    <span>
                                        {Boolean(ad.is_furnished) ||
                                        ['furnished', 'furnished_modern', 'furnished_classic'].includes(ad.finishing_type)
                                            ? 'مفروش'
                                            : 'غير مفروش'}
                                    </span>
                                </div>
                            )}
                            {ad.finishing_type && (
                                <div className="rounded-xl bg-[#F8F9FC] p-3 text-xs">
                                    <span className="text-zinc-500">التشطيب: </span>
                                    <span className="font-bold text-[#18181B]">
                                        {FINISHING_LABELS[ad.finishing_type] || ad.finishing_type}
                                    </span>
                                </div>
                            )}
                            {(ad.field_values || []).map((fv, idx) => (
                                <div key={idx} className="rounded-xl bg-[#F8F9FC] p-3 text-xs">
                                    <span className="text-zinc-500">{fv.field?.name || fv.field?.label || fv.key}: </span>
                                    <span className="font-bold text-[#18181B]">{fv.value}</span>
                                </div>
                            ))}
                        </div>

                        {ad.description && (
                            <div className="mt-6 border-t border-zinc-100 pt-5">
                                <h2 className="text-base font-extrabold text-[#18181B]">الوصف والتفاصيل</h2>
                                <p className="mt-2 whitespace-pre-line text-sm leading-relaxed text-zinc-600">{ad.description}</p>
                            </div>
                        )}

                        {amenities.length > 0 && (
                            <div className="mt-6 border-t border-zinc-100 pt-5">
                                <h2 className="text-base font-extrabold text-[#18181B]">المرافق والمميزات</h2>
                                <div className="mt-3 flex flex-wrap gap-2">
                                    {amenities.map((am) => (
                                        <span
                                            key={am.id}
                                            className="inline-flex items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-1.5 text-xs font-bold text-zinc-700"
                                        >
                                            <CheckCircle2 className="h-3.5 w-3.5 text-[#0F766E]" />
                                            {am.name}
                                        </span>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>

                    {reviews.length > 0 && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs">
                            <h2 className="text-lg font-extrabold text-[#18181B]">التقييمات الموثقة</h2>
                            <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                {reviews.map((rev) => (
                                    <div key={rev.id} className="rounded-xl bg-[#F8F9FC] p-4 text-sm">
                                        <div className="flex items-center justify-between">
                                            <span className="font-bold">{rev.reviewer?.name || 'مستخدم'}</span>
                                            <span className="flex items-center gap-1 text-xs font-extrabold text-[#E68A2E] tabular-nums">
                                                <Star className="h-3.5 w-3.5 fill-current" />
                                                {rev.rating}
                                            </span>
                                        </div>
                                        <p className="mt-2 text-xs leading-relaxed text-zinc-600">{rev.comment}</p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}
                </div>

                <aside id="contact" className="min-w-0 space-y-4 lg:col-span-4">
                    <div className="sticky top-20 space-y-4">
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-xs">
                            <div className="flex items-center gap-3">
                                <div className="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#EEF2FA] text-lg font-extrabold text-[#19326A]">
                                    {ownerAvatar && !avatarError ? (
                                        <img
                                            src={ownerAvatar}
                                            alt={ownerName}
                                            onError={() => setAvatarError(true)}
                                            className="h-full w-full object-cover"
                                        />
                                    ) : (
                                        <span>{ownerName[0]}</span>
                                    )}
                                </div>
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-extrabold text-[#18181B]">{ownerName}</p>
                                    {vendor?.id && (
                                        <Link to={`/vendors/${vendor.id}`} className="text-xs font-bold text-[#19326A] hover:underline">
                                            عرض ملف المعلن
                                        </Link>
                                    )}
                                </div>
                            </div>

                            {feedback && (
                                <div className="mt-4 rounded-xl bg-[#EEF2FA] px-3 py-2 text-xs font-bold text-[#19326A]">
                                    <span>{feedback} </span>
                                    {!user && feedback.includes('تسجيل الدخول') && (
                                        <Link to="/login" className="underline text-[#E68A2E]">
                                            تسجيل الدخول الآن
                                        </Link>
                                    )}
                                </div>
                            )}

                            <div className="mt-5 space-y-2.5">
                                {phoneShown && contactData.phone ? (
                                    <a
                                        href={`tel:${contactData.phone}`}
                                        dir="ltr"
                                        className="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#0F766E] text-sm font-bold text-white transition hover:bg-[#0D655E] tabular-nums"
                                    >
                                        <Phone className="h-4 w-4" />
                                        <span>{contactData.phone}</span>
                                    </a>
                                ) : (
                                    <button
                                        type="button"
                                        onClick={() => handleContact('call')}
                                        className="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#19326A] text-sm font-bold text-white transition hover:bg-[#122550]"
                                    >
                                        <Phone className="h-4 w-4" />
                                        <span>{phoneShown ? 'غير متوفر رقم هاتف' : 'إظهار رقم الهاتف'}</span>
                                    </button>
                                )}

                                {whatsappHref && (
                                    <a
                                        href={whatsappHref}
                                        onClick={handleWhatsappClick}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="flex h-10 w-full items-center justify-center gap-2 rounded-xl border border-[#0F766E] text-xs font-bold text-[#0F766E] transition hover:bg-[#0F766E]/10"
                                    >
                                        تواصل عبر واتساب
                                    </a>
                                )}

                                <textarea
                                    rows={3}
                                    value={contactMsg}
                                    onChange={(e) => setContactMsg(e.target.value)}
                                    placeholder="اكتب استفسارك للمعلن (هل السعر قابل للتفاوض؟ متى متاح للمعاينة؟)..."
                                    className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-xs outline-none focus:border-[#19326A]"
                                />

                                <label className="flex items-center gap-2 text-xs font-semibold text-zinc-600">
                                    <input
                                        type="checkbox"
                                        checked={wantWhatsapp}
                                        onChange={(e) => setWantWhatsapp(e.target.checked)}
                                        className="accent-[#19326A]"
                                    />
                                    أرغب باستلام الرد عبر الواتساب
                                </label>

                                <button
                                    type="button"
                                    onClick={() => handleContact('message')}
                                    className="flex h-10 w-full items-center justify-center gap-2 rounded-xl border border-[#19326A] text-xs font-bold text-[#19326A] transition hover:bg-[#EEF2FA]"
                                >
                                    <MessageSquare className="h-4 w-4" />
                                    إرسال الاستفسار
                                </button>
                            </div>

                            <div className="mt-4 flex items-center justify-between border-t border-zinc-100 pt-4 text-xs">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setReportError('');
                                        setReportOpen(true);
                                    }}
                                    className="inline-flex min-h-[40px] items-center gap-1 rounded-lg px-2 font-bold text-rose-600 hover:underline"
                                >
                                    <Flag className="h-3.5 w-3.5" />
                                    بلّغ عن الإعلان
                                </button>
                                <span className="text-zinc-400 tabular-nums">رمز الإعلان #{ad.id}</span>
                            </div>
                        </div>

                        <div className="flex items-start gap-2.5 rounded-2xl border border-[#E5E7EB] bg-[#FFF4E5]/40 p-4 text-xs leading-relaxed text-zinc-700">
                            <ShieldAlert className="h-5 w-5 shrink-0 text-[#E68A2E]" />
                            <div>
                                <p className="font-extrabold text-[#18181B]">نصيحة أمان</p>
                                <p className="mt-0.5">لا تقم بتحويل أي مبالغ مالية قبل معاينة الوحدة على الواقع والتأكد من المستندات القانونية أو عبر عقد إيجاركو الموثق.</p>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            {similar.length > 0 && (
                <section className="mt-12">
                    <h2 className="text-xl font-extrabold text-[#19326A]">إعلانات مشابهة في نفس الفئة</h2>
                    <div className="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5">
                        {similar.slice(0, 5).map((item, idx) => (
                            <AdCard key={item.id} ad={item} index={idx} />
                        ))}
                    </div>
                </section>
            )}

            {lightboxOpen && (
                <div role="dialog" aria-modal="true" aria-label="معرض صور الإعلان" className="fixed inset-0 z-50 flex flex-col items-center justify-center bg-black/90 p-4">
                    <div className="mb-4 flex w-full max-w-4xl items-center justify-between text-white">
                        <span className="rounded-full bg-white/10 px-3 py-1 text-xs font-bold tabular-nums">
                            {activeImg + 1} / {images.length}
                        </span>
                        <button
                            type="button"
                            onClick={() => setLightboxOpen(false)}
                            aria-label="إغلاق"
                            className="rounded-full bg-white/10 p-2 text-white hover:bg-white/20"
                        >
                            <X className="h-6 w-6" />
                        </button>
                    </div>
                    <div className="relative flex w-full max-w-4xl items-center justify-center">
                        {images.length > 1 && (
                            <button
                                type="button"
                                aria-label="الصورة السابقة"
                                onClick={() => setActiveImg((prev) => (prev - 1 + images.length) % images.length)}
                                className="absolute start-2 rounded-full bg-white/15 p-2.5 text-white backdrop-blur-xs transition hover:bg-white/25"
                            >
                                <ChevronRight className="h-5 w-5" />
                            </button>
                        )}
                        <img src={images[activeImg]} alt={ad.title} onError={handleImgError} className="max-h-[72vh] max-w-full rounded-2xl object-contain" />
                        {images.length > 1 && (
                            <button
                                type="button"
                                aria-label="الصورة التالية"
                                onClick={() => setActiveImg((prev) => (prev + 1) % images.length)}
                                className="absolute end-2 rounded-full bg-white/15 p-2.5 text-white backdrop-blur-xs transition hover:bg-white/25"
                            >
                                <ChevronLeft className="h-5 w-5" />
                            </button>
                        )}
                    </div>
                    <div className="mt-4 flex w-full max-w-4xl gap-2 overflow-x-auto pb-1 sm:justify-center">
                        {images.map((img, idx) => (
                            <button
                                key={idx}
                                type="button"
                                onClick={() => setActiveImg(idx)}
                                className={`h-14 w-20 shrink-0 overflow-hidden rounded-xl border-2 transition ${
                                    idx === activeImg ? 'border-[#E68A2E]' : 'border-transparent opacity-60 hover:opacity-100'
                                }`}
                            >
                                <img src={img} alt="" onError={handleImgError} className="h-full w-full object-cover" />
                            </button>
                        ))}
                    </div>
                </div>
            )}

            <AnimatePresence>
                {reportOpen && (
                    <motion.div
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        transition={{ duration: 0.18 }}
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="ad-report-title"
                        className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                        onClick={() => setReportOpen(false)}
                    >
                        <motion.form
                            noValidate
                            initial={reduceMotion ? false : { opacity: 0, scale: 0.96, y: 8 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, scale: 0.96, y: 8 }}
                            transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                            onSubmit={handleReport}
                            onClick={(e) => e.stopPropagation()}
                            className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"
                        >
                            <h3 id="ad-report-title" className="text-lg font-extrabold text-[#18181B]">إبلاغ عن مخالفة</h3>
                            {!user && (
                                <div role="alert" className="mt-3 rounded-xl border border-amber-200 bg-[#FFF4E5] px-3.5 py-2.5 text-xs font-bold text-[#9A3412]">
                                    <span>يرجى تسجيل الدخول أولاً لتتمكن من إرسال بلاغ عن هذا الإعلان. </span>
                                    <Link to="/login" className="underline text-[#19326A]">
                                        تسجيل الدخول الآن
                                    </Link>
                                </div>
                            )}
                            {user && reportError && (
                                <div role="alert" className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">
                                    <span>{reportError}</span>
                                </div>
                            )}
                            <select
                                disabled={!user}
                                aria-label="سبب البلاغ"
                                value={reportReason}
                                onChange={(e) => {
                                    setReportReason(e.target.value);
                                    if (reportError) setReportError('');
                                }}
                                className="mt-4 h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <option value="">اختر سبب البلاغ</option>
                                <option value="fake_listing">إعلان وهمي</option>
                                <option value="broker_posing_as_owner">وسيط ينتحل صفة مالك</option>
                                <option value="wrong_price">سعر غير حقيقي</option>
                                <option value="already_rented">الوحدة مؤجرة بالفعل</option>
                                <option value="scam_suspected">اشتباه احتيال</option>
                                <option value="unreachable">المعلن لا يرد</option>
                            </select>
                            <textarea
                                rows={3}
                                disabled={!user}
                                value={reportDetails}
                                onChange={(e) => {
                                    setReportDetails(e.target.value);
                                    if (reportError) setReportError('');
                                }}
                                placeholder="اشرح تفاصيل البلاغ..."
                                className="mt-3 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-sm disabled:cursor-not-allowed disabled:opacity-60"
                            />
                            <div className="mt-4 flex gap-2">
                                <button
                                    type="submit"
                                    disabled={!user}
                                    className="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-bold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    إرسال البلاغ
                                </button>
                                <button type="button" onClick={() => setReportOpen(false)} className="rounded-xl border border-[#E5E7EB] px-4 py-2.5 text-sm font-bold">
                                    إلغاء
                                </button>
                            </div>
                        </motion.form>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
