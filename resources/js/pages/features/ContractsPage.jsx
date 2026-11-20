import React, { useEffect, useState } from 'react';
import { CheckCircle2, FileSignature, Star } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAuth } from '../../contexts/AuthContext';

export default function ContractsPage() {
    const { user } = useAuth();
    const [contracts, setContracts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [reviewModal, setReviewModal] = useState(null);
    const [rating, setRating] = useState(5);
    const [comment, setComment] = useState('');
    const [msg, setMsg] = useState('');

    const loadContracts = () => {
        if (!user) {
            setLoading(false);
            return;
        }
        setLoading(true);
        featuresApi
            .getContracts()
            .then((res) => setContracts(res?.data || []))
            .catch(() => setContracts([]))
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        loadContracts();
    }, [user]);

    const handleSign = async (id) => {
        try {
            await featuresApi.signContract(id);
            setMsg('تم توقيع العقد بنجاح.');
            loadContracts();
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر توقيع العقد.');
        }
    };

    const handleComplete = async (id) => {
        try {
            await featuresApi.completeContract(id);
            setMsg('تم إتمام العقد بنجاح وتحديث سجل النقاط.');
            loadContracts();
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر إتمام العقد.');
        }
    };

    const handleReviewSubmit = async (e) => {
        e.preventDefault();
        if (!reviewModal) return;
        try {
            const res = await featuresApi.submitContractReview(reviewModal.id, { rating, comment });
            setMsg(res?.message || 'تم إرسال التقييم بنجاح.');
            setReviewModal(null);
            setComment('');
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر إرسال التقييم.');
        }
    };

    if (!user) {
        return <div className="mx-auto max-w-4xl px-4 py-16 text-center font-bold">سجل الدخول لعرض عقودك.</div>;
    }

    return (
        <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="rounded-2xl bg-[#0F5132] p-6 text-white">
                <h1 className="flex items-center gap-2 text-2xl font-extrabold">
                    <FileSignature className="h-6 w-6 text-[#FDE68A]" />
                    عقود الإيجار والتقييم المتبادل
                </h1>
                <p className="mt-1 text-sm text-emerald-100">
                    متابعة العقود، التوقيع الإلكتروني، الدفعات المجدولة، والتقييم المتبادل الموثق بعد الصفقة.
                </p>
            </div>

            {msg && (
                <div className="mt-4 flex items-center gap-2 rounded-xl bg-[#E8F5EE] px-4 py-3 text-sm font-bold text-[#0F5132]">
                    <CheckCircle2 className="h-4 w-4" />
                    {msg}
                </div>
            )}

            {loading ? (
                <div className="py-12 text-center text-sm text-zinc-500">جاري تحميل العقود...</div>
            ) : contracts.length === 0 ? (
                <div className="mt-6 rounded-2xl border border-[#E5E7EB] bg-white p-10 text-center text-sm font-bold text-zinc-600">
                    لا توجد عقود مسجلة حتى الآن.
                </div>
            ) : (
                <div className="mt-6 space-y-4">
                    {contracts.map((c) => (
                        <div key={c.id} className="rounded-2xl border border-[#E5E7EB] bg-white p-5">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span className="text-xs font-bold text-[#D97706] tabular-nums">{c.contract_number}</span>
                                    <h3 className="text-base font-extrabold text-[#18181B]">
                                        {c.ad?.title || 'عقد إيجار'}
                                    </h3>
                                    <p className="text-xs text-zinc-500 tabular-nums">
                                        الإيجار: {Number(c.rent_amount || 0).toLocaleString('ar-EG')} ج.م | من {c.start_date?.slice(0, 10)} إلى {c.end_date?.slice(0, 10)}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="rounded-xl bg-[#E8F5EE] px-3 py-1 text-xs font-bold text-[#0F5132]">
                                        {c.status}
                                    </span>
                                    {c.status === 'pending_signatures' && (
                                        <button
                                            type="button"
                                            onClick={() => handleSign(c.id)}
                                            className="rounded-xl bg-[#0F5132] px-3.5 py-1.5 text-xs font-bold text-white"
                                        >
                                            توقيع العقد
                                        </button>
                                    )}
                                    {c.status === 'active' && (
                                        <button
                                            type="button"
                                            onClick={() => handleComplete(c.id)}
                                            className="rounded-xl border border-[#0F5132] px-3.5 py-1.5 text-xs font-bold text-[#0F5132]"
                                        >
                                            إتمام العقد
                                        </button>
                                    )}
                                    {(c.status === 'active' || c.status === 'completed') && (
                                        <button
                                            type="button"
                                            onClick={() => setReviewModal(c)}
                                            className="inline-flex items-center gap-1 rounded-xl bg-[#FEF3C7] px-3.5 py-1.5 text-xs font-bold text-[#B45309]"
                                        >
                                            <Star className="h-3.5 w-3.5" />
                                            تقييم الطرف الآخر
                                        </button>
                                    )}
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            )}

            {reviewModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <form onSubmit={handleReviewSubmit} className="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
                        <h3 className="text-lg font-extrabold">تقييم العقد {reviewModal.contract_number}</h3>
                        <p className="text-xs text-zinc-500">ينشر التقييمان معاً بعد تقييم الطرفين أو تلقائياً بعد 14 يوماً.</p>
                        <div className="flex gap-2">
                            {[1, 2, 3, 4, 5].map((n) => (
                                <button
                                    key={n}
                                    type="button"
                                    onClick={() => setRating(n)}
                                    className={`flex h-10 w-10 items-center justify-center rounded-xl border font-bold ${
                                        rating >= n ? 'border-[#D97706] bg-[#FEF3C7] text-[#B45309]' : 'border-[#E5E7EB]'
                                    }`}
                                >
                                    {n}
                                </button>
                            ))}
                        </div>
                        <textarea
                            rows={3}
                            required
                            value={comment}
                            onChange={(e) => setComment(e.target.value)}
                            placeholder="اكتب تقييمك الموضوعي..."
                            className="w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] p-3 text-sm"
                        />
                        <div className="flex gap-2">
                            <button type="submit" className="flex-1 rounded-xl bg-[#0F5132] py-2.5 text-sm font-bold text-white">
                                إرسال التقييم
                            </button>
                            <button type="button" onClick={() => setReviewModal(null)} className="rounded-xl border border-[#E5E7EB] px-4 py-2.5 text-sm font-bold">
                                إلغاء
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </div>
    );
}
