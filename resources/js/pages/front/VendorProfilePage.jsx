import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { BadgeCheck, Building2, Globe, Phone, ShieldCheck, Star } from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import AdCard from '../../components/ui/AdCard';
import Pagination from '../../components/ui/Pagination';
import SkeletonCard from '../../components/ui/SkeletonCard';

export default function VendorProfilePage() {
    const { id } = useParams();
    const [data, setData] = useState(null);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [logoError, setLogoError] = useState(false);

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
            <div className="mx-auto grid max-w-7xl grid-cols-1 gap-5 px-4 py-10 sm:grid-cols-3 sm:px-6 lg:px-8">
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
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs">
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
                        <div>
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
                            <p className="text-xs text-zinc-500">إعلان نشط</p>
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
            </div>

            <h2 className="mt-8 text-xl font-extrabold text-[#18181B]">إعلانات المعلن</h2>
            {ads.length === 0 ? (
                <div className="mt-4 rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold text-zinc-500">
                    لا توجد إعلانات نشطة حالياً لهذا المعلن.
                </div>
            ) : (
                <>
                    <div className="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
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

            {reviews.length > 0 && (
                <section className="mt-10">
                    <h2 className="text-xl font-extrabold text-[#18181B]">التقييمات الموثقة</h2>
                    <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        {reviews.map((rev) => (
                            <div key={rev.id} className="rounded-2xl border border-[#E5E7EB] bg-white p-4 text-sm shadow-xs">
                                <div className="flex items-center justify-between">
                                    <span className="font-bold text-[#18181B]">{rev.reviewer?.name || 'مستخدم إيجاركو'}</span>
                                    <span className="inline-flex items-center gap-1 text-xs font-extrabold text-[#E68A2E] tabular-nums">
                                        <Star className="h-3.5 w-3.5 fill-current" />
                                        {rev.rating}
                                    </span>
                                </div>
                                <p className="mt-2 text-xs leading-relaxed text-zinc-600">{rev.comment}</p>
                            </div>
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}
