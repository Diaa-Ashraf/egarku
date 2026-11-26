import React, { useEffect, useState } from 'react';
import { Star } from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';

export default function VendorReviewsPanel() {
    const [reviews, setReviews] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError('');
        dashboardApi
            .getReviews()
            .then((res) => {
                if (!active) return;
                setReviews(Array.isArray(res?.data) ? res.data : []);
            })
            .catch(() => {
                if (active) {
                    setReviews([]);
                    setError('تعذر تحميل تقييمات العملاء.');
                }
            })
            .finally(() => {
                if (active) setLoading(false);
            });
        return () => {
            active = false;
        };
    }, []);

    if (loading) {
        return (
            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold text-zinc-500">
                جاري تحميل التقييمات...
            </div>
        );
    }

    if (error) {
        return (
            <div role="alert" className="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center text-xs font-bold text-rose-700">
                {error}
            </div>
        );
    }

    return (
        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#19326A]">
                <Star className="h-5 w-5 fill-[#E68A2E] text-[#E68A2E]" />
                <span>تقييمات العملاء</span>
            </h2>

            {reviews.length === 0 ? (
                <p className="mt-4 rounded-xl border border-dashed border-[#E5E7EB] bg-[#F8F9FC] p-8 text-center text-xs font-semibold text-zinc-500">
                    لا توجد تقييمات معتمدة على حسابك حتى الآن.
                </p>
            ) : (
                <div className="mt-4 space-y-3">
                    {reviews.map((rev) => (
                        <div key={rev.id} className="rounded-xl border border-zinc-100 bg-[#F8F9FC] p-4">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2.5">
                                    <div className="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#19326A] text-xs font-extrabold text-white">
                                        {rev.reviewer_avatar ? (
                                            <img src={rev.reviewer_avatar} alt={rev.reviewer_name} className="h-full w-full object-cover" />
                                        ) : (
                                            <span>{rev.reviewer_name?.charAt(0) || 'ع'}</span>
                                        )}
                                    </div>
                                    <div>
                                        <p className="text-sm font-extrabold text-[#18181B]">{rev.reviewer_name || 'عميل إيجاركو'}</p>
                                        {rev.ad_title && <p className="text-[11px] font-semibold text-zinc-500">{rev.ad_title}</p>}
                                    </div>
                                </div>
                                <div className="flex items-center gap-1 rounded-full bg-[#FDF3E7] px-2.5 py-1 text-xs font-extrabold text-[#C9731C] tabular-nums">
                                    <Star className="h-3.5 w-3.5 fill-[#E68A2E] text-[#E68A2E]" />
                                    <span>{rev.rating}/5</span>
                                </div>
                            </div>
                            {rev.comment && <p className="mt-2.5 text-sm leading-relaxed text-zinc-700">{rev.comment}</p>}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
