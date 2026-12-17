import React, { useEffect, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import {
    ArrowLeft,
    BadgeCheck,
    Bath,
    BedDouble,
    Check,
    Compass,
    Copy,
    ExternalLink,
    Eye,
    Flag,
    Images,
    MapPin,
    Maximize2,
    MessageCircle,
    Phone,
    ShieldCheck,
} from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { adsApi } from '../../api/modules/adsApi';
import { useAuth } from '../../contexts/AuthContext';

const UNIT_LABELS = {
    daily: 'يوم',
    weekly: 'أسبوع',
    monthly: 'شهر',
    yearly: 'سنة',
};

const AVAILABILITY_LABELS = {
    available: { label: 'متاحة الآن', cls: 'bg-emerald-50 text-emerald-700' },
    reserved: { label: 'محجوزة حالياً', cls: 'bg-[#FDF3E7] text-[#C9731C]' },
    rented: { label: 'تم التأجير', cls: 'bg-rose-50 text-rose-700' },
};

export default function PublicUnitSharePage() {
    const { shareSlug } = useParams();
    const [searchParams] = useSearchParams();
    const src = searchParams.get('src') || searchParams.get('utm_source') || '';
    const { user } = useAuth();
    const reduceMotion = useReducedMotion();
    const [payload, setPayload] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [activeImgIndex, setActiveImgIndex] = useState(0);
    const [mediaTab, setMediaTab] = useState('photos');
    const [copiedLink, setCopiedLink] = useState(false);
    const [reportOpen, setReportOpen] = useState(false);
    const [reportReason, setReportReason] = useState('');
    const [reportDetails, setReportDetails] = useState('');
    const [reportStatus, setReportStatus] = useState('');
    const [reportModalError, setReportModalError] = useState('');

    useEffect(() => {
        if (!reportOpen) return undefined;
        const onKeyDown = (event) => {
            if (event.key === 'Escape') {
                setReportOpen(false);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [reportOpen]);

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError('');
        setActiveImgIndex(0);

        publicApi
            .getPublicUnit(shareSlug, src ? { src } : {})
            .then((res) => {
                if (!active) return;
                const data = res?.data || null;
                setPayload(data);
                const imgs = data?.ad?.images || data?.images || [];
                const idx = Array.isArray(imgs) ? imgs.findIndex((img) => img.is_main) : -1;
                setActiveImgIndex(idx >= 0 ? idx : 0);
            })
            .catch((err) => {
                if (!active) return;
                setError(err?.response?.data?.message || 'الوحدة المطلوبة غير موجودة أو لم تعد متاحة.');
                setPayload(null);
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
        };
    }, [shareSlug, src]);

    const unit = payload?.ad || (payload?.id ? payload : null);

    if (loading) {
        return (
            <div className="w-full px-4 py-16 text-center text-sm font-bold text-zinc-500">
                جاري تحميل بطاقة الوحدة...
            </div>
        );
    }

    if (error || !unit) {
        return (
            <div className="mx-auto max-w-xl px-4 py-16 text-center">
                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 shadow-xs">
                    <h1 className="text-lg font-extrabold text-[#19326A]">الوحدة غير متاحة</h1>
                    <p className="mt-2 text-sm text-zinc-500">{error || 'تعذر العثور على رابط الوحدة المطلوب.'}</p>
                    <Link
                        to="/"
                        className="mt-5 inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                    >
                        تصفح جميع الإعلانات
                    </Link>
                </div>
            </div>
        );
    }

    const images = Array.isArray(unit.images) ? unit.images : [];
    const mainIdx = images.findIndex((img) => img.is_main);
    const defaultImgIdx = mainIdx >= 0 ? mainIdx : 0;
    const resolvedIdx = activeImgIndex < images.length ? activeImgIndex : defaultImgIdx;
    const activeImgObj = images[resolvedIdx] || images[defaultImgIdx] || null;
    const imageSrc = activeImgObj?.url || activeImgObj?.path || unit.main_image || '/images/placeholder-unit.jpg';

    const availabilityKey = payload?.availability?.status || unit.availability_status || 'available';
    const availability = AVAILABILITY_LABELS[availabilityKey] || AVAILABILITY_LABELS.available;
    const contact = payload?.owner_contact || {};
    const vendor = unit.vendor || unit.vendor_profile || {};
    const displayName = contact.display_name || contact.name || vendor.display_name || unit.vendor_name || unit.user?.name || 'معلن إيجاركو';
    const isVerified = Boolean(contact.is_verified ?? vendor.is_verified);
    const isDirectOwner = Boolean(
        contact.is_direct_owner_verified ?? contact.is_direct_owner ?? unit.ownership_verified ?? vendor.is_direct_owner_verified
    );
    const otherOwnerAds = Array.isArray(payload?.other_owner_ads) ? payload.other_owner_ads : [];

    const handleCopyLink = () => {
        const shareUrl = payload?.share_url || window.location.href;
        if (!navigator.clipboard?.writeText) return;
        navigator.clipboard
            .writeText(shareUrl)
            .then(() => {
                setCopiedLink(true);
                setTimeout(() => setCopiedLink(false), 2000);
            })
            .catch(() => {});
    };
    const contactPhone = contact.phone || vendor.work_phone || unit.user?.phone || '';
    const rawWhatsapp = contact.whatsapp || vendor.whatsapp || contactPhone;
    const cleanWa = String(rawWhatsapp || '').replace(/[^\d]/g, '');
    const waDigits = /^01\d{9}$/.test(cleanWa) ? `2${cleanWa}` : cleanWa;
    const waText = `مرحباً، أستفسر عن إعلان "${unit.title}" عبر منصة إيجاركو:\n${window.location.href}`;
    const whatsappHref = waDigits
        ? `https://wa.me/${waDigits}?text=${encodeURIComponent(waText)}`
        : null;

    const trackShareContact = (type) => {
        if (user && unit?.id) {
            adsApi.contact(unit.id, { type }).catch(() => {});
        }
    };

    const handleReportSubmit = async (e) => {
        e.preventDefault();
        setReportModalError('');
        if (!user) {
            setReportModalError('يرجى تسجيل الدخول أولاً لإرسال بلاغ.');
            return;
        }
        if (!reportReason) {
            setReportModalError('يرجى اختيار سبب البلاغ.');
            return;
        }
        try {
            await adsApi.report(unit.id, { reason: reportReason, details: reportDetails });
            setReportStatus('تم إرسال البلاغ بنجاح وسيتم مراجعته من الإدارة.');
            setReportReason('');
            setReportDetails('');
            setReportOpen(false);
        } catch (err) {
            setReportModalError(err?.response?.data?.message || 'تعذر إرسال البلاغ.');
        }
    };

    const safeVirtualTourUrl =
        typeof unit?.virtual_tour_url === 'string' && unit.virtual_tour_url.trim().startsWith('https://')
            ? unit.virtual_tour_url.trim()
            : '';

    return (
        <div className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
                className="overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-sm"
            >
                {safeVirtualTourUrl && (
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 bg-[#F8F9FC] px-4 py-2.5">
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
                                <span>معرض الصور</span>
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
                                className="inline-flex items-center gap-1 text-xs font-bold text-[#19326A] hover:text-[#E68A2E]"
                            >
                                <ExternalLink className="h-3.5 w-3.5" />
                                <span>فتح في نافذة جديدة</span>
                            </a>
                        )}
                    </div>
                )}

                {mediaTab === 'tour' && safeVirtualTourUrl ? (
                    <div className="relative aspect-[16/9] w-full bg-[#122550]">
                        <iframe
                            src={safeVirtualTourUrl}
                            title={`جولة 360° — ${unit.title}`}
                            sandbox="allow-scripts allow-same-origin allow-popups"
                            allow="fullscreen; xr-spatial-tracking"
                            loading="lazy"
                            className="h-full w-full border-0"
                        />
                    </div>
                ) : (
                    <>
                        <div className="relative aspect-[16/9] w-full bg-zinc-100">
                            <img
                                src={imageSrc}
                                alt={unit.title}
                                decoding="async"
                                fetchPriority="high"
                                onError={(e) => {
                                    e.currentTarget.onerror = null;
                                    e.currentTarget.src = '/images/placeholder-unit.jpg';
                                }}
                                className="h-full w-full object-cover"
                            />
                            <span className={`absolute start-4 top-4 rounded-full px-3 py-1 text-xs font-extrabold ${availability.cls}`}>
                                {availability.label}
                            </span>
                        </div>

                        {images.length > 1 && (
                            <div className="grid grid-cols-4 gap-2 border-b border-zinc-100 bg-[#F8F9FC] p-3 sm:grid-cols-6">
                                {images.slice(0, 6).map((img, idx) => {
                                    const thumbUrl = img.url || img.path;
                                    const isActive = idx === resolvedIdx;
                                    return (
                                        <button
                                            key={img.id || idx}
                                            type="button"
                                            aria-label={`عرض صورة ${idx + 1}`}
                                            aria-pressed={isActive}
                                            onClick={() => setActiveImgIndex(idx)}
                                            className={`aspect-square overflow-hidden rounded-lg border-2 transition ${
                                                isActive ? 'border-[#19326A]' : 'border-transparent opacity-80 hover:opacity-100'
                                            }`}
                                        >
                                            <img
                                                src={thumbUrl}
                                                alt={unit.title}
                                                loading="lazy"
                                                decoding="async"
                                                onError={(e) => {
                                                    e.currentTarget.onerror = null;
                                                    e.currentTarget.src = '/images/placeholder-unit.jpg';
                                                }}
                                                className="h-full w-full object-cover"
                                            />
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </>
                )}

                <div className="p-5 sm:p-8">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="min-w-0">
                            <h1 className="break-words text-xl font-extrabold text-[#18181B] sm:text-2xl">{unit.title}</h1>
                            <p className="mt-1.5 flex items-center gap-1.5 text-sm font-semibold text-zinc-500">
                                <MapPin className="h-4 w-4 shrink-0 text-[#E68A2E]" />
                                <span>
                                    {[unit.area?.name || unit.area_name, unit.area?.city?.name || unit.city?.name || unit.city_name]
                                        .filter(Boolean)
                                        .join('، ') || 'مصر'}
                                </span>
                            </p>
                        </div>
                        <div className="text-start sm:text-end">
                            <p className="text-2xl font-black text-[#19326A] tabular-nums">
                                {Number(unit.price || 0).toLocaleString('ar-EG')} ج.م
                            </p>
                            <p className="text-xs font-bold text-zinc-500">
                                / {UNIT_LABELS[unit.price_unit] || unit.price_unit || 'شهر'}
                            </p>
                        </div>
                    </div>

                    <div className="mt-5 flex flex-wrap gap-3 border-y border-zinc-100 py-4 text-xs font-bold text-zinc-700">
                        {unit.bedrooms_count ? (
                            <span className="inline-flex items-center gap-1.5 rounded-xl bg-[#F8F9FC] px-3 py-2">
                                <BedDouble className="h-4 w-4 text-[#19326A]" />
                                {unit.bedrooms_count} غرف
                            </span>
                        ) : null}
                        {unit.bathrooms_count ? (
                            <span className="inline-flex items-center gap-1.5 rounded-xl bg-[#F8F9FC] px-3 py-2">
                                <Bath className="h-4 w-4 text-[#19326A]" />
                                {unit.bathrooms_count} حمام
                            </span>
                        ) : null}
                        {unit.area_sqm ? (
                            <span className="inline-flex items-center gap-1.5 rounded-xl bg-[#F8F9FC] px-3 py-2">
                                <Maximize2 className="h-4 w-4 text-[#19326A]" />
                                {unit.area_sqm} م²
                            </span>
                        ) : null}
                        {isDirectOwner && (
                            <span className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-emerald-700">
                                <ShieldCheck className="h-4 w-4" />
                                مالك مباشر موثق
                            </span>
                        )}
                        {Boolean(unit.is_verified_listing) && (
                            <span className="inline-flex items-center gap-1.5 rounded-xl bg-[#EEF2FA] px-3 py-2 text-[#19326A]">
                                <BadgeCheck className="h-4 w-4" />
                                إعلان موثّق
                            </span>
                        )}
                        {(unit.availability_updated_at || unit.last_availability_confirmed_at || unit.updated_at || unit.created_at) && (
                            <span className="inline-flex items-center rounded-xl bg-[#F8F9FC] px-3 py-2 tabular-nums">
                                آخر تحديث: {String(unit.availability_updated_at || unit.last_availability_confirmed_at || unit.updated_at || unit.created_at).slice(0, 10)}
                            </span>
                        )}
                        {unit.is_furnished && (
                            <span className="inline-flex items-center rounded-xl bg-[#EEF2FA] px-3 py-2 text-[#19326A]">
                                مفروشة
                            </span>
                        )}
                        {unit.has_parking && (
                            <span className="inline-flex items-center rounded-xl bg-[#EEF2FA] px-3 py-2 text-[#19326A]">
                                موقف سيارة
                            </span>
                        )}
                        {unit.pets_allowed && (
                            <span className="inline-flex items-center rounded-xl bg-[#EEF2FA] px-3 py-2 text-[#19326A]">
                                الحيوانات مسموحة
                            </span>
                        )}
                        {unit.min_rental_months ? (
                            <span className="inline-flex items-center rounded-xl bg-[#F8F9FC] px-3 py-2">
                                أقل مدة إيجار: {unit.min_rental_months} شهور
                            </span>
                        ) : null}
                        {unit.views_count !== undefined && (
                            <span className="inline-flex items-center gap-1 rounded-xl bg-[#F8F9FC] px-3 py-2 tabular-nums">
                                <Eye className="h-3.5 w-3.5 text-zinc-500" />
                                {Number(unit.views_count || 0).toLocaleString('ar-EG')} مشاهدة
                            </span>
                        )}
                    </div>

                    {unit.description && (
                        <p className="mt-5 whitespace-pre-line break-words text-sm leading-relaxed text-zinc-600">
                            {unit.description}
                        </p>
                    )}

                    <div className="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#F8F9FC] p-4">
                        <div className="flex items-center gap-2">
                            <span className="text-sm font-extrabold text-[#19326A]">{displayName}</span>
                            {isVerified && <BadgeCheck className="h-4 w-4 text-[#19326A]" />}
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {contactPhone && (
                                <a
                                    href={`tel:${contactPhone}`}
                                    onClick={() => trackShareContact('phone')}
                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-4 py-2.5 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                                >
                                    <Phone className="h-3.5 w-3.5" />
                                    <span>اتصال</span>
                                </a>
                            )}
                            {whatsappHref && (
                                <a
                                    href={whatsappHref}
                                    onClick={() => trackShareContact('whatsapp')}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700"
                                >
                                    <MessageCircle className="h-3.5 w-3.5" />
                                    <span>واتساب</span>
                                </a>
                            )}
                            <button
                                type="button"
                                onClick={handleCopyLink}
                                className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-4 py-2.5 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                            >
                                {copiedLink ? <Check className="h-3.5 w-3.5 text-emerald-600" /> : <Copy className="h-3.5 w-3.5" />}
                                <span>{copiedLink ? 'تم النسخ' : 'نسخ الرابط'}</span>
                            </button>
                            {unit.id && (
                                <Link
                                    to={`/ads/${unit.id}`}
                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[#19326A] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                                >
                                    <span>عرض التفاصيل الكاملة</span>
                                    <ArrowLeft className="h-3.5 w-3.5" />
                                </Link>
                            )}
                            {unit.id && (
                                <button
                                    type="button"
                                    onClick={() => setReportOpen(true)}
                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-xs font-bold text-rose-600 transition hover:bg-rose-50"
                                >
                                    <Flag className="h-3.5 w-3.5" />
                                    <span>بلّغ عن الإعلان</span>
                                </button>
                            )}
                        </div>
                    </div>
                    {reportStatus && (
                        <p role="status" className="mt-3 rounded-xl bg-[#EEF2FA] px-3 py-2 text-xs font-bold text-[#19326A]">
                            {reportStatus}
                        </p>
                    )}
                </div>
            </motion.div>

            <AnimatePresence>
                {reportOpen && (
                    <motion.div
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        transition={{ duration: 0.18 }}
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="share-report-title"
                        className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                        onClick={() => setReportOpen(false)}
                    >
                        <motion.form
                            initial={reduceMotion ? false : { opacity: 0, scale: 0.96, y: 8 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, scale: 0.96, y: 8 }}
                            transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                            onSubmit={handleReportSubmit}
                            onClick={(e) => e.stopPropagation()}
                            className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"
                        >
                            <h3 id="share-report-title" className="text-lg font-extrabold text-[#18181B]">إبلاغ عن إعلان</h3>
                            {reportModalError && (
                                <div role="alert" className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">
                                    <span>{reportModalError} </span>
                                    {!user && (
                                        <Link to="/login" className="underline text-[#19326A]">
                                            تسجيل الدخول
                                        </Link>
                                    )}
                                </div>
                            )}
                            <select
                                required
                                aria-label="سبب البلاغ"
                                value={reportReason}
                                onChange={(e) => setReportReason(e.target.value)}
                                className="mt-4 h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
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
                                required
                                value={reportDetails}
                                onChange={(e) => setReportDetails(e.target.value)}
                                placeholder="اشرح تفاصيل البلاغ..."
                                className="mt-3 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-sm"
                            />
                            <div className="mt-4 flex gap-2">
                                <button type="submit" className="min-h-[40px] flex-1 rounded-xl bg-rose-600 py-2 text-sm font-bold text-white">
                                    إرسال البلاغ
                                </button>
                                <button type="button" onClick={() => setReportOpen(false)} className="min-h-[40px] rounded-xl border border-[#E5E7EB] px-4 py-2 text-sm font-bold">
                                    إلغاء
                                </button>
                            </div>
                        </motion.form>
                    </motion.div>
                )}
            </AnimatePresence>

            {otherOwnerAds.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-base font-extrabold text-[#19326A]">وحدات أخرى متاحة للمالك</h2>
                    <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5">
                        {otherOwnerAds.map((other) => (
                            <Link
                                key={other.id}
                                to={other.share_slug ? `/u/${other.share_slug}` : `/ads/${other.id}`}
                                className="overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white transition hover:border-[#19326A]"
                            >
                                <div className="aspect-[4/3] w-full bg-zinc-100">
                                    <img
                                        src={other.main_image || '/images/placeholder-unit.jpg'}
                                        alt={other.title}
                                        loading="lazy"
                                        decoding="async"
                                        className="h-full w-full object-cover"
                                    />
                                </div>
                                <div className="p-3">
                                    <p className="truncate text-xs font-extrabold text-[#18181B]">{other.title}</p>
                                    <p className="mt-1 truncate text-[11px] font-semibold text-zinc-500">
                                        {[other.city_name, other.area_name].filter(Boolean).join(' - ')}
                                    </p>
                                    <p className="mt-1.5 text-sm font-black text-[#19326A] tabular-nums">
                                        {Number(other.price || 0).toLocaleString('ar-EG')} ج.م
                                    </p>
                                </div>
                            </Link>
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}
