import React, { useEffect, useState } from 'react';
import { motion, useReducedMotion } from 'motion/react';
import { Award, ShieldCheck, Star, X } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';

export default function TenantTrustModal({ userId, userName, onClose }) {
    const reduceMotion = useReducedMotion();
    const [profile, setProfile] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        if (!userId) return undefined;
        let active = true;
        setLoading(true);
        setError('');
        featuresApi
            .getTenantTrustProfile(userId)
            .then((res) => {
                if (!active) return;
                setProfile(res?.data || null);
            })
            .catch((err) => {
                if (!active) return;
                setError(err?.response?.data?.message || 'تعذر تحميل ملف ثقة المستأجر.');
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        const onKeyDown = (e) => {
            if (e.key === 'Escape') onClose();
        };
        window.addEventListener('keydown', onKeyDown);
        return () => {
            active = false;
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [userId, onClose]);

    const credit = profile?.credit_profile || {};
    const stats = credit?.stats || {};
    const score = credit.score ?? 0;
    const tier = credit.tier_label || credit.tier || 'جديد';
    const avgRating = stats.average_rating ?? 0;
    const reviewsCount = stats.reviews_count ?? 0;
    const completedContracts = stats.completed_contracts_count ?? 0;

    return (
        <motion.div
            role="dialog"
            aria-modal="true"
            aria-label="ملف ثقة المستأجر"
            initial={reduceMotion ? false : { opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={reduceMotion ? undefined : { opacity: 0 }}
            onClick={onClose}
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        >
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                exit={reduceMotion ? undefined : { opacity: 0, y: 8 }}
                transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                onClick={(e) => e.stopPropagation()}
                className="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl sm:p-6"
            >
                <div className="flex items-center justify-between border-b border-zinc-100 pb-3">
                    <h3 className="flex items-center gap-2 text-base font-extrabold text-[#19326A]">
                        <ShieldCheck className="h-5 w-5 text-[#E68A2E]" />
                        <span>ملف الثقة: {userName || profile?.user?.name || 'المستأجر'}</span>
                    </h3>
                    <button
                        type="button"
                        aria-label="إغلاق"
                        onClick={onClose}
                        className="rounded-lg p-2.5 text-zinc-500 transition hover:bg-zinc-100"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                {loading ? (
                    <p className="py-8 text-center text-xs font-bold text-zinc-500">جاري تحميل ملف الثقة...</p>
                ) : error ? (
                    <div role="alert" className="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs font-bold text-rose-700">
                        {error}
                    </div>
                ) : (
                    <div className="mt-4 space-y-4">
                        <div className="grid grid-cols-2 gap-3">
                            <div className="rounded-xl bg-[#EEF2FA] p-4 text-center">
                                <p className="text-[11px] font-bold text-zinc-600">درجة الثقة الإيجارية</p>
                                <p className="mt-1 text-2xl font-black text-[#19326A] tabular-nums">{score}</p>
                            </div>
                            <div className="rounded-xl bg-[#FDF3E7] p-4 text-center">
                                <p className="text-[11px] font-bold text-zinc-600">المستوى</p>
                                <p className="mt-1 inline-flex items-center gap-1 text-base font-extrabold text-[#C9731C]">
                                    <Award className="h-4 w-4" />
                                    <span>{tier}</span>
                                </p>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3 text-xs">
                            <div className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3">
                                <span className="text-zinc-500">التقييم العام</span>
                                <p className="mt-1 flex items-center gap-1 font-extrabold text-[#18181B] tabular-nums">
                                    <Star className="h-3.5 w-3.5 fill-[#E68A2E] text-[#E68A2E]" />
                                    <span>{avgRating} / 5 ({reviewsCount})</span>
                                </p>
                            </div>
                            <div className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3">
                                <span className="text-zinc-500">العقود المكتملة</span>
                                <p className="mt-1 font-extrabold text-[#18181B] tabular-nums">{completedContracts}</p>
                            </div>
                        </div>
                    </div>
                )}

                <button
                    type="button"
                    onClick={onClose}
                    className="mt-5 h-10 w-full rounded-xl border border-[#E5E7EB] text-xs font-bold text-zinc-700 transition hover:bg-zinc-50"
                >
                    إغلاق
                </button>
            </motion.div>
        </motion.div>
    );
}
