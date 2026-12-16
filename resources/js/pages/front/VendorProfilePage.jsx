import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import { BadgeCheck, Building2, Clock, Globe, Phone, ShieldCheck, Star } from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAuth } from '../../contexts/AuthContext';
import AdCard from '../../components/ui/AdCard';
import Pagination from '../../components/ui/Pagination';
import SkeletonCard from '../../components/ui/SkeletonCard';

export default function VendorProfilePage() {
    const { id } = useParams();
    const { user } = useAuth();
    const reduceMotion = useReducedMotion();
    const [data, setData] = useState(null);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [logoError, setLogoError] = useState(false);
    const [revRating, setRevRating] = useState(0);
    const [revComment, setRevComment] = useState('');
    const [revSubmitting, setRevSubmitting] = useState(false);
    const [revMsg, setRevMsg] = useState('');
    const [revError, setRevError] = useState('');

    const handleSubmitReview = async (e) => {
        e.preventDefault();
        setRevMsg('');
        setRevError('');

        if (revRating < 1 || revRating > 5) {
            setRevError('يرجى اختيار عدد النجوم للتقييم (من 1 إلى 5 نجوم).');
            return;
        }

        setRevSubmitting(true);
        try {
            const res = await publicApi.submitVendorReview(id, {
                rating: Number(revRating),
                comment: revComment.trim(),
            });
            setRevMsg(res?.message || 'تم إضافة تقييمك الموثّق بنجاح.');
            setRevRating(0);
            setRevComment('');
            const updated = await publicApi.getVendor(id, { page });
            if (updated?.data) setData(updated.data);
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setRevError(firstErr || err?.response?.data?.message || 'تعذر إرسال التقييم.');
        } finally {
            setRevSubmitting(false);
        }
    };

    useEffect(() => {
        setPage(1);
        setLogoError(false);
    }, [id]);

    useEffect(() => {
        let mounted = true;
        setLoading(true);
        publicApi
            .getVendor(id, { page })
            .then((res) => {
                if (mounted) setData(res?.data || null);
            })
            .catch(() => {
                if (mounted) setData(null);
            })
            .finally(() => {
                if (mounted) setLoading(false);
            });
        return () => {
            mounted = false;
        };
    }, [id, page]);

    if (loading) {
        return (
            <div className="grid w-full grid-cols-1 gap-5 px-4 py-10 sm:grid-cols-3 sm:px-6 lg:px-8 2xl:px-10">
                <SkeletonCard />
                <SkeletonCard />
                <SkeletonCard />
            </div>
        );
    }

    const vendor = data?.vendor || (data?.id ? data : null);

    if (!vendor) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-16 text-center">
                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-10 shadow-xs">
                    <Building2 className="mx-auto h-12 w-12 text-[#E68A2E]" />
                    <h1 className="mt-3 text-xl font-extrabold text-[#18181B]">ملف المعلن غير موجود</h1>
                    <Link
                        to="/"
                        className="mt-5 inline-flex rounded-xl bg-[#19326A] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#122550]"
                    >
                        العودة للرئيسية
                    </Link>
                </div>
            </div>
        );
    }

    const ads = data?.ads?.data || (Array.isArray(data?.ads) ? data.ads : []);
    const totalAds = data?.ads?.total ?? ads.length;
    const reviews = data?.reviews?.data || (Array.isArray(data?.reviews) ? data.reviews : []);
    const safeWebsite = /^https?:\/\//i.test(vendor?.website || '') ? vendor.website : null;

    return (
        <div className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
                className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs"
            >
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-start gap-4">
                        <div className="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-[#EEF2FA] text-2xl font-extrabold text-[#19326A]">
                            {vendor.logo_url && !logoError ? (
                                <img
                                    src={vendor.logo_url}
                                    alt={vendor.display_name || vendor.company_name || 'شعار المعلن'}
                                    onError={() => setLogoError(true)}
                                    className="h-full w-full object-cover"
                                />
                            ) : (
                                <span>{(vendor.display_name || 'م')[0]}</span>
                            )}
                        </div>
                        <div className="min-w-0 flex-1">
                            <div className="flex items-center gap-2">
                                <h1 className="text-2xl font-extrabold text-[#18181B]">
                                    {vendor.display_name || vendor.company_name || 'ملف المعلن'}
                                </h1>
                                {Boolean(vendor.is_verified) && <BadgeCheck className="h-5 w-5 text-[#0F766E]" />}
                            </div>
                            {vendor.bio && (
                                <p className="mt-1 max-w-2xl text-sm text-zinc-600">{vendor.bio}</p>
                            )}
                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                {Boolean(vendor.is_direct_owner_verified) && (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-[#E8F5EE] px-3 py-1 text-xs font-bold text-[#0F5132]">
                                        <ShieldCheck className="h-3.5 w-3.5" />
                                        مالك مباشر موثق
                                    </span>
                                )}
                                {vendor.avg_response_minutes !== null && vendor.avg_response_minutes !== undefined && (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-[#FFF4E5] px-3 py-1 text-xs font-bold text-[#C9731C] tabular-nums">
                                        <Clock className="h-3.5 w-3.5" />
                                        {Number(vendor.avg_response_minutes) <= 60
                                            ? 'سريع الرد (خلال ساعة)'
                                            : Number(vendor.avg_response_minutes) <= 360
                                              ? 'يرد في نفس اليوم'
                                              : `متوسط الرد: ${Math.round(Number(vendor.avg_response_minutes) / 60)} ساعة`}
                                    </span>
                                )}
                                {vendor.work_phone && (
                                    <a
                                        href={`tel:${vendor.work_phone}`}
                                        dir="ltr"
                                        className="inline-flex items-center gap-1 rounded-full bg-[#F8F9FC] px-3 py-1 text-xs font-bold text-[#19326A] tabular-nums hover:bg-[#EEF2FA]"
                                    >
                                        <Phone className="h-3.5 w-3.5" />
                                        {vendor.work_phone}
                                    </a>
                                )}
                                {safeWebsite && (
                                    <a
                                        href={safeWebsite}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center gap-1 rounded-full bg-[#F8F9FC] px-3 py-1 text-xs font-bold text-zinc-700 hover:bg-zinc-100"
                                    >
                                        <Globe className="h-3.5 w-3.5 text-[#E68A2E]" />
                                        الموقع الإلكتروني
                                    </a>
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="flex gap-3 text-center tabular-nums">
                        <div className="rounded-xl bg-[#F8F9FC] px-4 py-2.5">
                            <p className="text-lg font-extrabold text-[#19326A]">{totalAds}</p>
                            <p className="text-xs text-zinc-500">إعلان متاح</p>
                        </div>
                        <div className="rounded-xl bg-[#F8F9FC] px-4 py-2.5">
                            <p className="flex items-center justify-center gap-1 text-lg font-extrabold text-[#E68A2E]">
                                <Star className="h-4 w-4 fill-current" />
                                {Number(vendor.avg_rating || 0) > 0 ? Number(vendor.avg_rating).toFixed(1) : 'جديد'}
                            </p>
                            <p className="text-xs text-zinc-500">
                                {vendor.reviews_count ? `${vendor.reviews_count} تقييم` : 'التقييم'}
                            </p>
                        </div>
                    </div>
                </div>
            </motion.div>

            <h2 className="mt-8 text-xl font-extrabold text-[#18181B]">إعلانات المعلن</h2>
            {ads.length === 0 ? (
                <div className="mt-4 rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold text-zinc-500">
                    لا توجد إعلانات متاحة حالياً لهذا المعلن.
                </div>
            ) : (
                <>
                    <div className="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5">
                        {ads.map((ad, idx) => (
                            <AdCard
                                key={ad.id}
                                ad={{
                                    ...ad,
                                    vendor_name: vendor.display_name,
                                    vendor_is_verified: vendor.is_verified,
                                    is_direct_owner_verified: vendor.is_direct_owner_verified,
                                }}
                                index={idx}
                            />
                        ))}
                    </div>
                    <Pagination meta={data?.ads} onPageChange={setPage} />
                </>
            )}

            <section className="mt-10 space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-xl font-extrabold text-[#18181B]">التقييمات الموثقة</h2>
                    <span className="text-xs font-semibold text-zinc-500">
                        تُقبل التقييمات فقط لمن تواصل أو تعاقد فعلياً مع المعلن
                    </span>
                </div>

                {reviews.length === 0 ? (
                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 text-center text-xs font-semibold text-zinc-500">
                        لا توجد تقييمات موثقة لهذا المعلن بعد.
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        {reviews.map((rev) => (
                            <div key={rev.id} className="rounded-2xl border border-[#E5E7EB] bg-white p-4 text-sm shadow-xs">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-bold text-[#18181B]">{rev.reviewer?.name || 'مستخدم إيجاركو'}</span>
                                        {Boolean(rev.is_verified_deal) ? (
                                            <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">
                                                <ShieldCheck className="h-3 w-3" />
                                                عقد موثّق
                                            </span>
                                        ) : Boolean(rev.is_verified_interaction) ? (
                                            <span className="inline-flex items-center gap-1 rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[10px] font-bold text-[#19326A]">
                                                <BadgeCheck className="h-3 w-3" />
                                                تواصل عبر المنصة (بدون عقد)
                                            </span>
                                        ) : null}
                                    </div>
                                    <span className="inline-flex items-center gap-1 text-xs font-extrabold text-[#E68A2E] tabular-nums">
                                        <Star className="h-3.5 w-3.5 fill-current" />
                                        {rev.rating}
                                    </span>
                                </div>
                                <p className="mt-2 text-xs leading-relaxed text-zinc-600">{rev.comment}</p>
                            </div>
                        ))}
                    </div>
                )}

                {user && Number(user.id) !== Number(vendor.user_id) && (
                    <form onSubmit={handleSubmitReview} className="max-w-xl rounded-2xl border border-[#E5E7EB] bg-white p-5">
                        <h3 className="text-base font-extrabold text-[#19326A]">أضف تقييمك الموثّق</h3>
                        <p className="mt-1 text-xs text-zinc-500">شارك تجربتك الحقيقية مع هذا المعلن لمساعدة الباحثين الآخرين.</p>

                        {revMsg && (
                            <div role="status" className="mt-3 rounded-xl bg-emerald-50 p-3 text-xs font-bold text-emerald-700">
                                {revMsg}
                            </div>
                        )}
                        {revError && (
                            <div role="alert" className="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-700">
                                {revError}
                            </div>
                        )}

                        <div className="mt-4 flex flex-wrap items-center gap-2">
                            <span className="text-xs font-bold text-zinc-700">التقييم:</span>
                            {[1, 2, 3, 4, 5].map((num) => (
                                <button
                                    key={num}
                                    type="button"
                                    onClick={() => setRevRating(num)}
                                    aria-label={`تقييم ${num} نجوم`}
                                    className={`inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-xl border px-2.5 text-xs font-bold transition ${
                                        revRating >= num
                                            ? 'border-[#E68A2E] bg-[#FFF4E5] text-[#C9731C]'
                                            : 'border-[#E5E7EB] bg-[#F8F9FC] text-zinc-400'
                                    }`}
                                >
                                    <Star className={`h-4 w-4 ${revRating >= num ? 'fill-current' : ''}`} />
                                </button>
                            ))}
                        </div>

                        <textarea
                            rows={3}
                            required
                            minLength={10}
                            value={revComment}
                            onChange={(e) => setRevComment(e.target.value)}
                            placeholder="اكتب تجربتك في التعامل أو المعاينة (10 أحرف على الأقل)..."
                            className="mt-3 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-xs outline-none focus:border-[#19326A]"
                        />

                        <button
                            type="submit"
                            disabled={revSubmitting}
                            className="mt-3 inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-5 py-2 text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                        >
                            {revSubmitting ? 'جاري الإرسال...' : 'نشر التقييم الموثّق'}
                        </button>
                    </form>
                )}
            </section>
        </div>
    );
}
