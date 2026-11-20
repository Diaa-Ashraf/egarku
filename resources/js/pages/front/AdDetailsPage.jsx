import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import {
    BadgeCheck,
    BedDouble,
    Flag,
    Heart,
    MapPin,
    MessageSquare,
    Phone,
    Share2,
    ShieldCheck,
    Star,
} from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';
import { useAuth } from '../../contexts/AuthContext';
import SkeletonCard from '../../components/ui/SkeletonCard';

export default function AdDetailsPage() {
    const { id } = useParams();
    const { user } = useAuth();
    const [ad, setAd] = useState(null);
    const [loading, setLoading] = useState(true);
    const [activeImg, setActiveImg] = useState(0);
    const [phoneShown, setPhoneShown] = useState(false);
    const [contactMsg, setContactMsg] = useState('');
    const [feedback, setFeedback] = useState('');

    const [reportOpen, setReportOpen] = useState(false);
    const [reportReason, setReportReason] = useState('fake_listing');
    const [reportDetails, setReportDetails] = useState('');

    useEffect(() => {
        setLoading(true);
        adsApi
            .show(id)
            .then((res) => setAd(res?.data || null))
            .catch(() => setAd(null))
            .finally(() => setLoading(false));
    }, [id]);

    const handleContact = async (type) => {
        if (!user) {
            setFeedback('يرجى تسجيل الدخول أولاً للتواصل مع المعلن.');
            return;
        }
        try {
            await adsApi.contact(id, {
                contact_type: type,
                message: contactMsg || undefined,
            });
            if (type === 'call') setPhoneShown(true);
            setFeedback(type === 'message' ? 'تم إرسال استفسارك للمعلن بنجاح.' : 'تم تسجيل التواصل.');
            setContactMsg('');
        } catch (err) {
            setFeedback(err?.response?.data?.message || 'تعذر إرسال التواصل.');
        }
    };

    const handleReport = async (e) => {
        e.preventDefault();
        if (!user) return;
        try {
            await adsApi.report(id, { reason: reportReason, details: reportDetails });
            setReportOpen(false);
            setReportDetails('');
            setFeedback('شكراً لك، تم استلام بلاغك وسيتم مراجعته فوراً.');
        } catch (err) {
            setFeedback(err?.response?.data?.message || 'تعذر إرسال البلاغ.');
        }
    };

    if (loading) {
        return (
            <div className="mx-auto max-w-6xl px-4 py-10">
                <SkeletonCard />
            </div>
        );
    }

    if (!ad) {
        return (
            <div className="mx-auto max-w-3xl px-4 py-16 text-center">
                <p className="text-lg font-bold text-zinc-700">الإعلان غير موجود أو تم حذفه</p>
                <Link to="/" className="mt-4 inline-block rounded-xl bg-[#0F5132] px-5 py-2.5 text-sm font-bold text-white">
                    العودة للرئيسية
                </Link>
            </div>
        );
    }

    const images = ad.images?.length ? ad.images.map((i) => i.url || i.path) : [ad.main_image || '/images/placeholder-unit.jpg'];
    const isDirectOwner = Boolean(ad.ownership_verified || ad.vendor?.is_direct_owner_verified);

    return (
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="grid grid-cols-1 gap-8 lg:grid-cols-12">
                <div className="space-y-6 lg:col-span-8">
                    <div className="overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white p-3">
                        <div className="aspect-[16/10] overflow-hidden rounded-xl bg-zinc-100">
                            <img src={images[activeImg]} alt={ad.title} className="h-full w-full object-cover" />
                        </div>
                        {images.length > 1 && (
                            <div className="mt-3 flex gap-2 overflow-x-auto pb-1">
                                {images.map((img, idx) => (
                                    <button
                                        key={idx}
                                        type="button"
                                        onClick={() => setActiveImg(idx)}
                                        className={`h-16 w-24 shrink-0 overflow-hidden rounded-xl border-2 ${
                                            idx === activeImg ? 'border-[#0F5132]' : 'border-transparent opacity-70'
                                        }`}
                                    >
                                        <img src={img} alt="" className="h-full w-full object-cover" />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                        <div className="flex flex-wrap items-center gap-2">
                            {isDirectOwner && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-[#E8F5EE] px-3 py-1 text-xs font-bold text-[#0F5132]">
                                    <ShieldCheck className="h-3.5 w-3.5" />
                                    مالك مباشر (بدون وسيط)
                                </span>
                            )}
                            {ad.vendor?.is_verified && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-[#FEF3C7] px-3 py-1 text-xs font-bold text-[#B45309]">
                                    <BadgeCheck className="h-3.5 w-3.5" />
                                    معلن موثق
                                </span>
                            )}
                        </div>

                        <div className="mt-3 flex flex-wrap items-baseline justify-between gap-4">
                            <h1 className="text-2xl font-extrabold text-[#18181B]">{ad.title}</h1>
                            <div className="text-2xl font-extrabold text-[#0F5132] tabular-nums">
                                {Number(ad.price || 0).toLocaleString('ar-EG')} <span className="text-sm font-semibold text-zinc-500">ج.م</span>
                            </div>
                        </div>

                        <p className="mt-2 flex items-center gap-1.5 text-sm text-zinc-500">
                            <MapPin className="h-4 w-4 text-[#D97706]" />
                            {[ad.area?.name, ad.city?.name].filter(Boolean).join('، ') || 'مصر'}
                        </p>

                        <div className="mt-6 border-t border-zinc-100 pt-5">
                            <h2 className="text-base font-extrabold text-[#18181B]">الوصف والمواصفات</h2>
                            <p className="mt-2 whitespace-pre-line text-sm leading-relaxed text-zinc-600">{ad.description}</p>
                        </div>

                        {ad.rooms_count && (
                            <div className="mt-4 flex flex-wrap gap-3 text-xs font-bold text-zinc-700">
                                <span className="inline-flex items-center gap-1.5 rounded-xl bg-[#FAF9F6] px-3 py-2">
                                    <BedDouble className="h-4 w-4 text-[#0F5132]" />
                                    {ad.rooms_count} غرف
                                </span>
                            </div>
                        )}
                    </div>
                </div>

                <aside id="contact" className="space-y-4 lg:col-span-4">
                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5">
                        <div className="flex items-center gap-3">
                            <div className="flex h-12 w-12 items-center justify-center rounded-full bg-[#E8F5EE] text-lg font-extrabold text-[#0F5132]">
                                {(ad.user?.name || ad.vendor?.display_name || 'م')[0]}
                            </div>
                            <div>
                                <p className="text-sm font-extrabold text-[#18181B]">
                                    {ad.vendor?.display_name || ad.user?.name || 'معلن إيجاركو'}
                                </p>
                                {ad.vendor?.id && (
                                    <Link to={`/vendors/${ad.vendor.id}`} className="text-xs font-bold text-[#0F5132] hover:underline">
                                        عرض كل إعلانات المعلن
                                    </Link>
                                )}
                            </div>
                        </div>

                        {feedback && (
                            <div className="mt-4 rounded-xl bg-[#E8F5EE] px-3 py-2 text-xs font-bold text-[#0F5132]">
                                {feedback}
                            </div>
                        )}

                        <div className="mt-5 space-y-2.5">
                            <button
                                type="button"
                                onClick={() => handleContact('call')}
                                className="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#0F5132] text-sm font-bold text-white transition hover:bg-[#0B3E26]"
                            >
                                <Phone className="h-4 w-4" />
                                <span>{phoneShown ? ad.user?.phone || '01000000000' : 'إظهار رقم الهاتف'}</span>
                            </button>

                            <textarea
                                rows={3}
                                value={contactMsg}
                                onChange={(e) => setContactMsg(e.target.value)}
                                placeholder="اكتب استفسارك للمعلن..."
                                className="w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] p-3 text-xs outline-none focus:border-[#0F5132]"
                            />

                            <button
                                type="button"
                                onClick={() => handleContact('message')}
                                className="flex h-10 w-full items-center justify-center gap-2 rounded-xl border border-[#0F5132] text-xs font-bold text-[#0F5132] transition hover:bg-[#E8F5EE]"
                            >
                                <MessageSquare className="h-4 w-4" />
                                إرسال استفسار
                            </button>
                        </div>

                        <div className="mt-4 flex items-center justify-between border-t border-zinc-100 pt-4 text-xs">
                            <button
                                type="button"
                                onClick={() => setReportOpen(true)}
                                className="inline-flex items-center gap-1 font-bold text-rose-600 hover:underline"
                            >
                                <Flag className="h-3.5 w-3.5" />
                                إبلاغ عن إعلان وهمي
                            </button>
                            <span className="text-zinc-400 tabular-nums">رقم #{ad.id}</span>
                        </div>
                    </div>
                </aside>
            </div>

            {reportOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <form onSubmit={handleReport} className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                        <h3 className="text-lg font-extrabold text-[#18181B]">إبلاغ عن مخالفة</h3>
                        <select
                            value={reportReason}
                            onChange={(e) => setReportReason(e.target.value)}
                            className="mt-4 h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm"
                        >
                            <option value="fake_listing">إعلان وهمي أو غير موجود</option>
                            <option value="broker_posing_as_owner">وسيط ينتحل صفة مالك مباشر</option>
                            <option value="wrong_price">سعر مضلل</option>
                            <option value="scam">اشتباه احتيال</option>
                        </select>
                        <textarea
                            rows={3}
                            required
                            value={reportDetails}
                            onChange={(e) => setReportDetails(e.target.value)}
                            placeholder="اشرح تفاصيل البلاغ..."
                            className="mt-3 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] p-3 text-sm"
                        />
                        <div className="mt-4 flex gap-2">
                            <button type="submit" className="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-bold text-white">
                                إرسال البلاغ
                            </button>
                            <button type="button" onClick={() => setReportOpen(false)} className="rounded-xl border border-[#E5E7EB] px-4 py-2.5 text-sm font-bold">
                                إلغاء
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </div>
    );
}
