import React, { useCallback, useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Link } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { CheckCircle2, CreditCard, FileSignature, Star, X } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAppConfig } from '../../contexts/AppContext';
import { useAuth } from '../../contexts/AuthContext';
import RoomPaymentModal from '../../components/features/RoomPaymentModal';

const CONTRACT_STATUS_LABELS = {
    draft: 'مسودة',
    pending_signatures: 'بانتظار التوقيع',
    pending_payment: 'بانتظار السداد',
    active: 'نشط',
    completed: 'مكتمل',
    terminated: 'منتهي',
};

const PAYMENT_TYPE_LABELS = {
    fee: 'رسوم المنصة',
    rent: 'دفعة الإيجار',
    deposit: 'مبلغ التأمين',
};

function formatCalendarDate(value) {
    if (!value) return '';
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value).trim());
    if (match) {
        const [, y, m, d] = match;
        return new Intl.DateTimeFormat('ar-EG', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            timeZone: 'UTC',
        }).format(new Date(Date.UTC(Number(y), Number(m) - 1, Number(d))));
    }
    const parsed = new Date(value);
    return Number.isNaN(parsed.getTime())
        ? String(value).slice(0, 10)
        : new Intl.DateTimeFormat('ar-EG', {
              year: 'numeric',
              month: 'short',
              day: 'numeric',
              timeZone: 'Africa/Cairo',
          }).format(parsed);
}

export default function ContractsPage() {
    const { user } = useAuth();
    const { isFeatureLive } = useAppConfig();
    const contractsLive = isFeatureLive('electronic_contracts');
    const reduceMotion = useReducedMotion();
    const [contracts, setContracts] = useState([]);
    const [paymentChannels, setPaymentChannels] = useState({ vodafone_cash: '', instapay: '', manual_payment_note: '' });
    const [payingPayment, setPayingPayment] = useState(null);
    const [loading, setLoading] = useState(true);
    const [reviewModal, setReviewModal] = useState(null);
    const [rating, setRating] = useState(5);
    const [comment, setComment] = useState('');
    const [msg, setMsg] = useState('');
    const [pendingCompleteContract, setPendingCompleteContract] = useState(null);
    const [completing, setCompleting] = useState(false);
    const completeDialogRef = useRef(null);

    const loadContracts = useCallback(() => {
        if (!user || !contractsLive) {
            setLoading(false);
            return;
        }
        setLoading(true);
        featuresApi
            .getContracts()
            .then((res) => {
                setContracts(res?.data || []);
                if (res?.payment_channels) {
                    setPaymentChannels(res.payment_channels);
                }
            })
            .catch(() => setContracts([]))
            .finally(() => setLoading(false));
    }, [user, contractsLive]);

    useEffect(() => {
        loadContracts();
    }, [loadContracts]);

    useEffect(() => {
        if (!pendingCompleteContract) return undefined;
        completeDialogRef.current?.focus();
        const onKeyDown = (e) => {
            if (e.key === 'Escape' && !completing) {
                setPendingCompleteContract(null);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [pendingCompleteContract, completing]);

    const handleSign = async (id) => {
        try {
            await featuresApi.signContract(id);
            setMsg('تم توقيع العقد بنجاح.');
            loadContracts();
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر توقيع العقد.');
        }
    };

    const confirmComplete = async () => {
        if (!pendingCompleteContract || completing) return;
        setCompleting(true);
        try {
            await featuresApi.completeContract(pendingCompleteContract.id);
            setMsg('تم إتمام العقد بنجاح وتحديث سجل النقاط.');
            setPendingCompleteContract(null);
            loadContracts();
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر إتمام العقد.');
            setPendingCompleteContract(null);
        } finally {
            setCompleting(false);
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

    if (!contractsLive) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-16 text-center">
                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 shadow-xs sm:p-10">
                    <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EEF2FA] text-[#E68A2E]">
                        <FileSignature className="h-7 w-7" />
                    </div>
                    <h1 className="mt-4 text-xl font-extrabold text-[#19326A]">
                        العقود الإلكترونية قادمة في المرحلة الثانية
                    </h1>
                    <p className="mt-2 text-xs font-semibold leading-relaxed text-zinc-600 sm:text-sm">
                        في المرحلة الحالية يتم التواصل والاتفاق مباشرة بين المعلن والمستأجر بعد قبول الطلب أو الاستفسار بدون أي عقود إلزامية عبر المنصة.
                    </p>
                    <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <Link
                            to="/coming-soon"
                            className="inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                        >
                            الاطلاع على المرحلة الثانية
                        </Link>
                        <Link
                            to="/rooms"
                            className="inline-flex min-h-[40px] items-center rounded-xl border border-[#E5E7EB] px-5 py-2.5 text-xs font-bold text-zinc-700 transition hover:border-[#19326A]"
                        >
                            العودة لسوق الغرف
                        </Link>
                    </div>
                </div>
            </div>
        );
    }

    if (!user) {
        return <div className="mx-auto max-w-4xl px-4 py-16 text-center font-bold">سجل الدخول لعرض عقودك.</div>;
    }

    return (
        <div className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
            <div className="rounded-2xl bg-[#19326A] p-6 text-white">
                <h1 className="flex items-center gap-2 text-2xl font-extrabold">
                    <FileSignature className="h-6 w-6 text-[#FBBF24]" />
                    عقود الإيجار والتقييم المتبادل
                </h1>
                <p className="mt-1 text-sm text-slate-200">
                    متابعة العقود، التوقيع الإلكتروني، الدفعات المجدولة، والتقييم المتبادل الموثق بعد الصفقة.
                </p>
            </div>

            {msg && (
                <div className="mt-4 flex items-center gap-2 rounded-xl bg-[#EEF2FA] px-4 py-3 text-sm font-bold text-[#19326A]">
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
                                    <span className="text-xs font-bold text-[#E68A2E] tabular-nums">{c.contract_number}</span>
                                    <h3 className="text-base font-extrabold text-[#18181B]">
                                        {c.ad?.title || 'عقد إيجار'}
                                    </h3>
                                    <p className="text-xs text-zinc-500 tabular-nums">
                                        الإيجار: {Number(c.rent_amount || 0).toLocaleString('ar-EG')} ج.م | من{' '}
                                        {formatCalendarDate(c.start_date)} إلى {formatCalendarDate(c.end_date)}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="rounded-xl bg-[#EEF2FA] px-3 py-1 text-xs font-bold text-[#19326A]">
                                        {CONTRACT_STATUS_LABELS[c.status] || c.status}
                                    </span>
                                    {c.status === 'pending_signatures' && (
                                        <button
                                            type="button"
                                            onClick={() => handleSign(c.id)}
                                            className="rounded-xl bg-[#19326A] px-3.5 py-1.5 text-xs font-bold text-white"
                                        >
                                            توقيع العقد
                                        </button>
                                    )}
                                    {c.status === 'active' && (
                                        <button
                                            type="button"
                                            onClick={() => setPendingCompleteContract(c)}
                                            className="rounded-xl border border-[#19326A] px-3.5 py-1.5 text-xs font-bold text-[#19326A]"
                                        >
                                            إتمام العقد
                                        </button>
                                    )}
                                    {(c.status === 'active' || c.status === 'completed') && (
                                        <button
                                            type="button"
                                            onClick={() => setReviewModal(c)}
                                            className="inline-flex items-center gap-1 rounded-xl bg-[#FFF4E5] px-3.5 py-1.5 text-xs font-bold text-[#C9731C]"
                                        >
                                            <Star className="h-3.5 w-3.5" />
                                            تقييم الطرف الآخر
                                        </button>
                                    )}
                                </div>
                            </div>
                            {Array.isArray(c.payments) && c.payments.length > 0 && (
                                <div className="mt-4 space-y-2 border-t border-zinc-100 pt-3">
                                    {c.payments.map((pmt) => {
                                        const hasPendingProof = pmt.status !== 'paid' && pmt.transaction?.status === 'pending';
                                        const canTenantPay =
                                            pmt.status !== 'paid' &&
                                            !hasPendingProof &&
                                            Number(c.tenant_id) === Number(user.id) &&
                                            c.status !== 'terminated' &&
                                            c.status !== 'completed';
                                        return (
                                            <div
                                                key={pmt.id}
                                                className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F8F9FC] px-3.5 py-2.5 text-xs"
                                            >
                                                <div className="flex flex-wrap items-center gap-2 tabular-nums">
                                                    <span className="font-extrabold text-[#19326A]">
                                                        {PAYMENT_TYPE_LABELS[pmt.payment_type] || 'دفعة مستحقة'}:{' '}
                                                        {Number(pmt.amount || 0).toLocaleString('ar-EG')} ج.م
                                                    </span>
                                                    {pmt.due_date && (
                                                        <span className="text-zinc-500">
                                                            (استحقاق: {formatCalendarDate(pmt.due_date)})
                                                        </span>
                                                    )}
                                                </div>
                                                {pmt.status === 'paid' ? (
                                                    <span className="rounded-lg bg-emerald-50 px-2.5 py-1 font-bold text-[#0F766E]">
                                                        مدفوعة
                                                    </span>
                                                ) : hasPendingProof ? (
                                                    <span className="rounded-lg bg-[#FFF4E5] px-2.5 py-1 font-bold text-[#92400E]">
                                                        قيد مراجعة الإيصال
                                                    </span>
                                                ) : canTenantPay ? (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setPayingPayment({
                                                                ...pmt,
                                                                appTitle: c.ad?.title || c.contract_number || 'عقد إيجار',
                                                            })
                                                        }
                                                        className="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg bg-[#19326A] px-3 py-1.5 font-bold text-white transition hover:bg-[#122550]"
                                                    >
                                                        <CreditCard className="h-3.5 w-3.5" />
                                                        <span>سداد الدفعة</span>
                                                    </button>
                                                ) : (
                                                    <span className="rounded-lg bg-zinc-200/70 px-2.5 py-1 font-bold text-zinc-700">
                                                        بانتظار السداد
                                                    </span>
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </div>
                    ))}
                </div>
            )}

            <RoomPaymentModal
                payment={payingPayment}
                paymentChannels={paymentChannels}
                onClose={() => setPayingPayment(null)}
                onSuccess={async (message) => {
                    setMsg(message);
                    loadContracts();
                }}
            />

            {reviewModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <form
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="contract-review-modal-title"
                        onSubmit={handleReviewSubmit}
                        className="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl"
                    >
                        <h3 id="contract-review-modal-title" className="text-lg font-extrabold">
                            تقييم العقد {reviewModal.contract_number}
                        </h3>
                        <p className="text-xs text-zinc-500">ينشر التقييمان معاً بعد تقييم الطرفين أو تلقائياً بعد 14 يوماً.</p>
                        <div className="flex gap-2">
                            {[1, 2, 3, 4, 5].map((n) => (
                                <button
                                    key={n}
                                    type="button"
                                    onClick={() => setRating(n)}
                                    className={`flex h-10 w-10 items-center justify-center rounded-xl border font-bold ${
                                        rating >= n ? 'border-[#E68A2E] bg-[#FFF4E5] text-[#C9731C]' : 'border-[#E5E7EB]'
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
                            className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-sm"
                        />
                        <div className="flex gap-2">
                            <button type="submit" className="flex-1 rounded-xl bg-[#19326A] py-2.5 text-sm font-bold text-white">
                                إرسال التقييم
                            </button>
                            <button type="button" onClick={() => setReviewModal(null)} className="rounded-xl border border-[#E5E7EB] px-4 py-2.5 text-sm font-bold">
                                إلغاء
                            </button>
                        </div>
                    </form>
                </div>
            )}
            {typeof document !== 'undefined' &&
                createPortal(
                    <AnimatePresence>
                        {pendingCompleteContract && (
                            <motion.div
                                initial={reduceMotion ? false : { opacity: 0 }}
                                animate={{ opacity: 1 }}
                                exit={reduceMotion ? undefined : { opacity: 0 }}
                                transition={reduceMotion ? { duration: 0 } : { duration: 0.16 }}
                                onClick={() => !completing && setPendingCompleteContract(null)}
                                className="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs"
                            >
                                <motion.div
                                    ref={completeDialogRef}
                                    tabIndex={-1}
                                    role="alertdialog"
                                    aria-modal="true"
                                    aria-labelledby="complete-contract-modal-title"
                                    aria-describedby="complete-contract-modal-desc"
                                    onClick={(e) => e.stopPropagation()}
                                    initial={reduceMotion ? false : { opacity: 0, scale: 0.96, y: 8 }}
                                    animate={{ opacity: 1, scale: 1, y: 0 }}
                                    exit={reduceMotion ? undefined : { opacity: 0, scale: 0.96, y: 6 }}
                                    transition={reduceMotion ? { duration: 0 } : { duration: 0.18, ease: [0.22, 1, 0.36, 1] }}
                                    className="w-full max-w-md rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-2xl outline-none"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="flex items-center gap-2.5">
                                            <div className="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A]">
                                                <FileSignature className="h-5 w-5" />
                                            </div>
                                            <div>
                                                <h3 id="complete-contract-modal-title" className="text-base font-extrabold text-[#18181B]">
                                                    تأكيد إتمام العقد
                                                </h3>
                                                <p id="complete-contract-modal-desc" className="text-xs text-zinc-500">
                                                    سيتم إغلاق العقد كمكتمل وتحديث سجل النقاط للطرفين.
                                                </p>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            disabled={completing}
                                            aria-label="إغلاق"
                                            onClick={() => setPendingCompleteContract(null)}
                                            className="rounded-xl p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700"
                                        >
                                            <X className="h-4 w-4" />
                                        </button>
                                    </div>
                                    <p className="mt-4 rounded-xl bg-[#F8F9FC] px-3.5 py-2.5 text-xs font-bold text-[#19326A] tabular-nums">
                                        {pendingCompleteContract.contract_number} — {pendingCompleteContract.ad?.title || 'عقد إيجار'}
                                    </p>
                                    <div className="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                        <button
                                            type="button"
                                            disabled={completing}
                                            onClick={() => setPendingCompleteContract(null)}
                                            className="min-h-[42px] rounded-xl border border-[#E5E7EB] px-4 text-xs font-bold text-zinc-700 transition hover:bg-zinc-50"
                                        >
                                            إلغاء
                                        </button>
                                        <button
                                            type="button"
                                            disabled={completing}
                                            onClick={confirmComplete}
                                            className="min-h-[42px] rounded-xl bg-[#19326A] px-5 text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                        >
                                            {completing ? 'جاري الإتمام...' : 'تأكيد إتمام العقد'}
                                        </button>
                                    </div>
                                </motion.div>
                            </motion.div>
                        )}
                    </AnimatePresence>,
                    document.body
                )}
        </div>
    );
}
