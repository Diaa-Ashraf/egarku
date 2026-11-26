import React, { useEffect, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import {
    ArrowLeft,
    BadgeCheck,
    Bath,
    BedDouble,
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
    const { user } = useAuth();
    const reduceMotion = useReducedMotion();
    const [payload, setPayload] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError('');
        const src = searchParams.get('src') || searchParams.get('utm_source') || undefined;

        publicApi
            .getPublicUnit(shareSlug, src ? { src } : {})
            .then((res) => {
                if (!active) return;
                setPayload(res?.data || null);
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
    }, [shareSlug, searchParams]);

    const unit = payload?.ad || (payload?.id ? payload : null);

    if (loading) {
        return (
            <div className="mx-auto max-w-4xl px-4 py-16 text-center text-sm font-bold text-zinc-500">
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

    const mainImgObj = Array.isArray(unit.images) ? unit.images.find((img) => img.is_main) || unit.images[0] : null;
    const imageSrc = unit.main_image || mainImgObj?.url || mainImgObj?.path || '/images/placeholder-unit.jpg';

    const availabilityKey = payload?.availability?.status || unit.availability_status || 'available';
    const availability = AVAILABILITY_LABELS[availabilityKey] || AVAILABILITY_LABELS.available;
    const contact = payload?.owner_contact || {};
    const vendor = unit.vendor || unit.vendor_profile || {};
    const displayName = contact.name || vendor.display_name || unit.vendor_name || unit.user?.name || 'معلن إيجاركو';
    const isVerified = Boolean(contact.is_verified ?? vendor.is_verified);
    const isDirectOwner = Boolean(
        contact.is_direct_owner ?? unit.ownership_verified ?? vendor.is_direct_owner_verified
    );
    const contactPhone = contact.phone || vendor.work_phone || unit.user?.phone || '';
    const rawWhatsapp = contact.whatsapp || vendor.whatsapp || contactPhone;
    const cleanWa = String(rawWhatsapp || '').replace(/[^\d]/g, '');
    const waText = `مرحباً، أستفسر عن إعلان "${unit.title}" عبر منصة إيجاركو:\n${window.location.href}`;
    const whatsappHref = cleanWa
        ? `https://wa.me/${cleanWa.startsWith('0') ? `2${cleanWa}` : cleanWa}?text=${encodeURIComponent(waText)}`
        : null;

    const trackShareContact = (type) => {
        if (user && unit?.id) {
            adsApi.contact(unit.id, { type }).catch(() => {});
        }
    };

    return (
        <div className="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
                className="overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-sm"
            >
                <div className="relative aspect-[16/9] w-full bg-zinc-100">
                    <img
                        src={imageSrc}
                        alt={unit.title}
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

                <div className="p-5 sm:p-8">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="min-w-0">
                            <h1 className="text-xl font-extrabold text-[#18181B] sm:text-2xl">{unit.title}</h1>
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
                            {unit.id && (
                                <Link
                                    to={`/ads/${unit.id}`}
                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[#19326A] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                                >
                                    <span>عرض التفاصيل الكاملة</span>
                                    <ArrowLeft className="h-3.5 w-3.5" />
                                </Link>
                            )}
                        </div>
                    </div>
                </div>
            </motion.div>
        </div>
    );
}
