import React, { useCallback, useEffect, useState } from 'react';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import {
    Award,
    Check,
    Clock,
    Copy,
    CreditCard,
    Receipt,
    ShieldCheck,
    Upload,
    X,
} from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';

const PAYMENT_METHODS = [
    { value: 'vodafone_cash', label: 'فودافون كاش', manual: true },
    { value: 'instapay', label: 'إنستا باي', manual: true },
    { value: 'paymob', label: 'بطاقة بنكية / Paymob', manual: false },
    { value: 'fawry', label: 'فوري', manual: false },
];

const METHOD_LABELS = Object.fromEntries(PAYMENT_METHODS.map((m) => [m.value, m.label]));

const AUDIENCE_LABELS = {
    all: 'جميع المعلنين',
    owner: 'مالك مباشر',
    broker: 'وسيط عقاري',
    company: 'شركات ومطورين',
    room_host: 'مضيف غرف',
};

const TX_TYPE_LABELS = {
    subscription: 'اشتراك باقة',
    feature_ad: 'تمييز إعلان',
    feature_company: 'تمييز شركة',
    add_banner: 'إضافة بانر',
    marketing_order: 'باقة تسويق وحدة',
};

const TX_STATUS_LABELS = {
    pending: 'قيد المراجعة',
    paid: 'مدفوع',
    completed: 'مكتمل',
    failed: 'فشل الدفع',
    refunded: 'مسترد',
};

function formatSubscribeMessage(res) {
    const data = res?.data || {};
    const parts = [];
    if (data.message) parts.push(data.message);
    if (data.reference_number) parts.push(`رقم المرجع (فوري): ${data.reference_number}`);
    if (data.reference) parts.push(`مرجع التحويل: ${data.reference}`);
    return parts.join(' — ') || res?.message || 'تم إنشاء طلب الاشتراك بنجاح.';
}

export default function VendorBillingPanel({ plans = [], onMsg }) {
    const reduceMotion = useReducedMotion();
    const [subscription, setSubscription] = useState(null);
    const [pendingSubscription, setPendingSubscription] = useState(null);
    const [paymentChannels, setPaymentChannels] = useState({});
    const [usage, setUsage] = useState(null);
    const [transactions, setTransactions] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    // Checkout modal state
    const [selectedPlan, setSelectedPlan] = useState(null);
    const [method, setMethod] = useState('vodafone_cash');
    const [reference, setReference] = useState('');
    const [proofFile, setProofFile] = useState(null);
    const [notes, setNotes] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [modalError, setModalError] = useState('');
    const [copiedTarget, setCopiedTarget] = useState('');

    const loadBillingData = useCallback(() => {
        setLoading(true);
        setError('');
        return Promise.all([dashboardApi.getSubscription(), dashboardApi.getTransactions()])
            .then(([subRes, txRes]) => {
                setSubscription(subRes?.data?.subscription || null);
                setPendingSubscription(subRes?.data?.pending_subscription || null);
                setPaymentChannels(subRes?.data?.payment_channels || {});
                setUsage(subRes?.data?.usage || null);
                setTransactions(Array.isArray(txRes?.data) ? txRes.data : []);
            })
            .catch(() => {
                setError('تعذر تحميل بيانات الباقة والمدفوعات.');
            })
            .finally(() => {
                setLoading(false);
            });
    }, []);

    useEffect(() => {
        loadBillingData();
    }, [loadBillingData]);

    useEffect(() => {
        if (!selectedPlan) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape' && !submitting) {
                setSelectedPlan(null);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [selectedPlan, submitting]);

    const isMethodAvailable = (m) => {
        if (m === 'paymob') return Boolean(paymentChannels?.paymob_enabled);
        if (m === 'fawry') return Boolean(paymentChannels?.fawry_enabled);
        return true;
    };

    const openCheckoutModal = (plan) => {
        setSelectedPlan(plan);
        setMethod('vodafone_cash');
        setReference('');
        setProofFile(null);
        setNotes('');
        setModalError('');
        setCopiedTarget('');
    };

    const handleCopy = (value, key) => {
        if (!value || !navigator.clipboard?.writeText) return;
        navigator.clipboard.writeText(value).then(() => {
            setCopiedTarget(key);
            window.setTimeout(() => setCopiedTarget(''), 2000);
        });
    };

    const isManualMethod = method === 'vodafone_cash' || method === 'instapay';
    const activeTransferTarget =
        method === 'vodafone_cash' ? paymentChannels?.vodafone_cash : paymentChannels?.instapay;

    const handleCheckoutSubmit = async (e) => {
        e.preventDefault();
        if (!selectedPlan || submitting) return;
        setModalError('');

        if (isManualMethod) {
            if (reference.trim().length < 4) {
                setModalError('يرجى إدخال رقم العملية أو الرقم المحوّل منه (4 أحرف/أرقام على الأقل).');
                return;
            }
            if (!proofFile) {
                setModalError('يرجى إرفاق صورة إيصال التحويل لإتمام طلب الاشتراك.');
                return;
            }
        }

        setSubmitting(true);
        try {
            const fd = new FormData();
            fd.append('plan_id', String(selectedPlan.id));
            fd.append('method', method);
            if (reference.trim()) fd.append('reference', reference.trim());
            if (proofFile) fd.append('proof_image', proofFile);
            if (notes.trim()) fd.append('notes', notes.trim());

            const res = await dashboardApi.subscribe(fd);
            const paymentUrl =
                res?.data?.payment_url || res?.data?.checkout_url || res?.data?.checkout?.checkout_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            }
            const infoMsg = formatSubscribeMessage(res);
            setSelectedPlan(null);
            await loadBillingData();
            onMsg?.(infoMsg);
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setModalError(firstErr || err?.response?.data?.message || 'تعذر إرسال طلب الاشتراك.');
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <div className="space-y-6">
            {error && (
                <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs font-bold text-rose-700">
                    {error}
                </div>
            )}

            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#19326A]">
                    <Award className="h-5 w-5 text-[#E68A2E]" />
                    <span>باقتي الحالية والاستهلاك</span>
                </h2>
                {loading ? (
                    <p className="mt-3 text-xs font-semibold text-zinc-500">جاري تحميل بيانات الباقة...</p>
                ) : (
                    <div className="mt-4 space-y-4">
                        {subscription ? (
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div className="rounded-xl bg-[#EEF2FA] p-4">
                                    <p className="text-xs font-bold text-zinc-600">الباقة النشطة</p>
                                    <p className="mt-1 text-base font-extrabold text-[#19326A]">
                                        {subscription.plan?.name || 'باقة نشطة'}
                                    </p>
                                    <p className="mt-1 text-[11px] text-zinc-600 tabular-nums">
                                        تنتهي في {String(subscription.expires_at || '').slice(0, 10)}
                                    </p>
                                </div>
                                <div className="rounded-xl bg-[#F8F9FC] p-4">
                                    <p className="text-xs font-bold text-zinc-600">الإعلانات المستخدمة هذا الشهر</p>
                                    <p className="mt-1 text-2xl font-extrabold text-[#19326A] tabular-nums">
                                        {usage?.ads_count ?? 0} / {subscription.plan?.ad_limit ?? '∞'}
                                    </p>
                                </div>
                                <div className="rounded-xl bg-[#F8F9FC] p-4">
                                    <p className="text-xs font-bold text-zinc-600">الإعلانات المميزة</p>
                                    <p className="mt-1 text-2xl font-extrabold text-[#E68A2E] tabular-nums">
                                        {(() => {
                                            const count = Number(usage?.featured_count ?? 0);
                                            const limit = Number(subscription.plan?.featured_limit ?? 0);
                                            if (limit > 0) return `${count} / ${limit}`;
                                            return count > 0 ? `${count} نشط (شراء فردي)` : '0';
                                        })()}
                                    </p>
                                </div>
                            </div>
                        ) : (
                            <p className="rounded-xl bg-[#F8F9FC] p-4 text-xs font-semibold text-zinc-600">
                                أنت تستخدم الخطة المجانية الافتراضية حالياً. اختر إحدى الباقات أدناه لزيادة حدود إعلاناتك.
                            </p>
                        )}

                        {pendingSubscription && (
                            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E68A2E]/40 bg-[#FFF4E5] p-4 text-xs">
                                <div className="flex items-start gap-2.5">
                                    <Clock className="mt-0.5 h-4 w-4 shrink-0 text-[#C9731C]" />
                                    <div>
                                        <p className="font-extrabold text-[#18181B]">
                                            طلب اشتراك قيد المراجعة: {pendingSubscription.plan_name || 'باقة معلن'}
                                        </p>
                                        <p className="mt-0.5 font-semibold text-zinc-600 tabular-nums">
                                            {pendingSubscription.amount} ج.م • {METHOD_LABELS[pendingSubscription.method] || pendingSubscription.method}
                                            {pendingSubscription.reference ? ` • مرجع: ${pendingSubscription.reference}` : ''}
                                        </p>
                                    </div>
                                </div>
                                <span className="rounded-full bg-white px-3 py-1 font-extrabold text-[#C9731C] shadow-2xs">
                                    بانتظار تأكيد الإدارة
                                </span>
                            </div>
                        )}
                    </div>
                )}
            </div>

            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 className="flex items-center gap-2 text-base font-extrabold text-[#19326A]">
                            <CreditCard className="h-4 w-4 text-[#E68A2E]" />
                            <span>باقات المعلنين المتاحة</span>
                        </h3>
                        <p className="mt-0.5 text-xs text-zinc-500">
                            اختر الباقة المناسبة لاستعراض وسائل الدفع وإرسال إيصال التحويل للتفعيل.
                        </p>
                    </div>
                </div>

                <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {plans.map((p) => {
                        const isPendingThisPlan = Number(pendingSubscription?.plan_id) === Number(p.id);
                        const isCurrentPlan = Number(subscription?.plan_id) === Number(p.id);
                        return (
                            <div
                                key={p.id}
                                className="flex flex-col justify-between rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-5"
                            >
                                <div>
                                    <span className="inline-block rounded-full bg-[#FFF4E5] px-2.5 py-0.5 text-[11px] font-bold text-[#C9731C]">
                                        {AUDIENCE_LABELS[p.target_audience] || p.target_audience || 'جميع المعلنين'}
                                    </span>
                                    <h4 className="mt-2 text-lg font-extrabold text-[#18181B]">{p.name}</h4>
                                    <p className="mt-1 text-2xl font-black text-[#19326A] tabular-nums">
                                        {Number(p.price || 0).toLocaleString('ar-EG')} ج.م
                                    </p>
                                    <p className="mt-1 text-xs text-zinc-500 tabular-nums">
                                        حتى {p.ad_limit} إعلان / {p.duration_days} يوم
                                    </p>
                                    {Number(p.featured_limit || 0) > 0 && (
                                        <p className="mt-1 text-[11px] font-bold text-[#0F766E] tabular-nums">
                                            تشمل {p.featured_limit} إعلان مميز
                                        </p>
                                    )}
                                </div>

                                <button
                                    type="button"
                                    disabled={isPendingThisPlan}
                                    onClick={() => openCheckoutModal(p)}
                                    className={`mt-4 h-11 rounded-xl text-xs font-bold transition ${
                                        isPendingThisPlan
                                            ? 'cursor-not-allowed border border-[#E68A2E]/40 bg-[#FFF4E5] text-[#C9731C]'
                                            : 'bg-[#19326A] text-white hover:bg-[#122550]'
                                    }`}
                                >
                                    {isPendingThisPlan
                                        ? 'طلبك قيد المراجعة'
                                        : isCurrentPlan
                                          ? 'تجديد أو ترقية الباقة'
                                          : 'اشتراك الآن'}
                                </button>
                            </div>
                        );
                    })}
                </div>
            </div>

            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                <h3 className="flex items-center gap-2 text-base font-extrabold text-[#19326A]">
                    <Receipt className="h-4 w-4 text-[#E68A2E]" />
                    <span>سجل المدفوعات والمعاملات</span>
                </h3>
                {transactions.length === 0 ? (
                    <p className="mt-3 text-xs font-semibold text-zinc-500">لا توجد معاملات مالية مسجلة حتى الآن.</p>
                ) : (
                    <div className="mt-4 space-y-2.5">
                        {transactions.map((tx) => (
                            <div
                                key={tx.id}
                                className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-zinc-100 bg-[#F8F9FC] p-3.5 text-xs"
                            >
                                <div>
                                    <p className="font-extrabold text-[#18181B]">
                                        {tx.plan_name || TX_TYPE_LABELS[tx.type] || tx.type || 'دفعة خدمة'}
                                    </p>
                                    <p className="mt-0.5 text-zinc-500 tabular-nums">
                                        {METHOD_LABELS[tx.method] || tx.method} • {String(tx.created_at || '').slice(0, 10)}
                                        {tx.reference ? ` • مرجع: ${tx.reference}` : ''}
                                    </p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span className="font-extrabold text-[#19326A] tabular-nums">{tx.amount} ج.م</span>
                                    <span
                                        className={`rounded-full px-2.5 py-0.5 font-bold ${
                                            tx.status === 'pending'
                                                ? 'bg-[#FFF4E5] text-[#C9731C]'
                                                : tx.status === 'completed' || tx.status === 'paid'
                                                  ? 'bg-emerald-50 text-[#0F766E]'
                                                  : 'bg-[#EEF2FA] text-[#19326A]'
                                        }`}
                                    >
                                        {TX_STATUS_LABELS[tx.status] || tx.status}
                                    </span>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            <AnimatePresence>
                {selectedPlan && (
                    <motion.div
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        transition={{ duration: 0.18 }}
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="checkout-modal-title"
                        className="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4"
                        onClick={() => !submitting && setSelectedPlan(null)}
                    >
                        <motion.form
                            initial={reduceMotion ? false : { opacity: 0, scale: 0.96, y: 10 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, scale: 0.96, y: 10 }}
                            transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                            onSubmit={handleCheckoutSubmit}
                            onClick={(e) => e.stopPropagation()}
                            className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"
                        >
                            <div className="flex items-start justify-between gap-3 border-b border-zinc-100 pb-4">
                                <div>
                                    <span className="inline-flex items-center gap-1 rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-bold text-[#19326A]">
                                        <ShieldCheck className="h-3.5 w-3.5 text-[#E68A2E]" />
                                        إتمام طلب الاشتراك
                                    </span>
                                    <h3 id="checkout-modal-title" className="mt-1.5 text-lg font-extrabold text-[#18181B]">
                                        {selectedPlan.name}
                                    </h3>
                                    <p className="text-xs font-semibold text-zinc-500 tabular-nums">
                                        الإجمالي المطلوب:{' '}
                                        <span className="font-black text-[#19326A]">
                                            {Number(selectedPlan.price || 0).toLocaleString('ar-EG')} ج.م
                                        </span>{' '}
                                        • لمدة {selectedPlan.duration_days} يوم (حتى {selectedPlan.ad_limit} إعلان)
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    disabled={submitting}
                                    aria-label="إغلاق"
                                    onClick={() => setSelectedPlan(null)}
                                    className="rounded-xl p-2 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700"
                                >
                                    <X className="h-5 w-5" />
                                </button>
                            </div>

                            {modalError && (
                                <div role="alert" className="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700">
                                    {modalError}
                                </div>
                            )}

                            <div className="mt-4 space-y-4">
                                <div>
                                    <p className="mb-2 text-xs font-extrabold text-[#18181B]">اختر وسيلة الدفع</p>
                                    <div className="grid grid-cols-2 gap-2">
                                        {PAYMENT_METHODS.map((item) => {
                                            const available = isMethodAvailable(item.value);
                                            const active = method === item.value;
                                            return (
                                                <button
                                                    key={item.value}
                                                    type="button"
                                                    disabled={!available}
                                                    onClick={() => {
                                                        setMethod(item.value);
                                                        setModalError('');
                                                    }}
                                                    className={`flex min-h-[44px] flex-col items-start justify-center rounded-xl border px-3 py-2 text-start text-xs font-bold transition ${
                                                        !available
                                                            ? 'cursor-not-allowed border-zinc-100 bg-zinc-50 text-zinc-400'
                                                            : active
                                                              ? 'border-[#19326A] bg-[#EEF2FA] text-[#19326A]'
                                                              : 'border-[#E5E7EB] bg-white text-zinc-700 hover:border-zinc-300'
                                                    }`}
                                                >
                                                    <span>{item.label}</span>
                                                    {!available && (
                                                        <span className="text-[10px] font-semibold text-zinc-400">غير مفعل حالياً</span>
                                                    )}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>

                                {isManualMethod && (
                                    <div className="space-y-3 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-4">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <p className="text-[11px] font-bold text-zinc-500">
                                                    {method === 'vodafone_cash' ? 'رقم التحويل (فودافون كاش)' : 'حساب التحويل (إنستا باي)'}
                                                </p>
                                                <p dir="ltr" className="text-sm font-black text-[#19326A] tabular-nums">
                                                    {activeTransferTarget || 'تواصل مع الإدارة لتأكيد الحساب'}
                                                </p>
                                            </div>
                                            {activeTransferTarget && (
                                                <button
                                                    type="button"
                                                    onClick={() => handleCopy(activeTransferTarget, method)}
                                                    className="inline-flex h-8 items-center gap-1 rounded-lg border border-[#E5E7EB] bg-white px-2.5 text-[11px] font-bold text-[#19326A] hover:bg-[#EEF2FA]"
                                                >
                                                    {copiedTarget === method ? (
                                                        <>
                                                            <Check className="h-3.5 w-3.5 text-[#0F766E]" />
                                                            <span>تم النسخ</span>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <Copy className="h-3.5 w-3.5" />
                                                            <span>نسخ</span>
                                                        </>
                                                    )}
                                                </button>
                                            )}
                                        </div>

                                        {paymentChannels?.manual_payment_note && (
                                            <p className="text-[11px] font-semibold text-zinc-600">
                                                {paymentChannels.manual_payment_note}
                                            </p>
                                        )}

                                        <div>
                                            <label htmlFor="checkout-ref" className="mb-1 block text-xs font-bold text-zinc-700">
                                                رقم العملية / الرقم المحوّل منه *
                                            </label>
                                            <input
                                                id="checkout-ref"
                                                type="text"
                                                required
                                                value={reference}
                                                onChange={(e) => setReference(e.target.value)}
                                                placeholder={method === 'vodafone_cash' ? 'مثال: 01012345678 أو رقم العملية' : 'مثال: @username أو مرجع التحويل'}
                                                className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm outline-none focus:border-[#19326A]"
                                            />
                                        </div>

                                        <div>
                                            <label className="mb-1 block text-xs font-bold text-zinc-700">
                                                صورة إيصال التحويل (Screenshot) *
                                            </label>
                                            <label className="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-dashed border-[#19326A]/40 bg-white px-3.5 py-2.5 text-xs font-bold text-[#19326A] hover:bg-[#EEF2FA]/50">
                                                <span className="flex min-w-0 items-center gap-2">
                                                    <Upload className="h-4 w-4 shrink-0" />
                                                    <span className="truncate">
                                                        {proofFile ? proofFile.name : 'اختر صورة إيصال التحويل (PNG/JPG/WebP)'}
                                                    </span>
                                                </span>
                                                <input
                                                    type="file"
                                                    accept="image/*"
                                                    className="sr-only"
                                                    onChange={(e) => setProofFile(e.target.files?.[0] || null)}
                                                />
                                            </label>
                                        </div>

                                        <div>
                                            <label htmlFor="checkout-notes" className="mb-1 block text-xs font-bold text-zinc-700">
                                                ملاحظات إضافية (اختياري)
                                            </label>
                                            <input
                                                id="checkout-notes"
                                                type="text"
                                                value={notes}
                                                onChange={(e) => setNotes(e.target.value)}
                                                placeholder="أي تفاصيل تساعد الإدارة في سرعة المراجعة..."
                                                className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm outline-none focus:border-[#19326A]"
                                            />
                                        </div>
                                    </div>
                                )}
                            </div>

                            <div className="mt-5 flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    disabled={submitting}
                                    onClick={() => setSelectedPlan(null)}
                                    className="h-11 rounded-xl border border-[#E5E7EB] px-4 text-xs font-bold text-zinc-700"
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    disabled={submitting}
                                    className="h-11 flex-1 rounded-xl bg-[#19326A] px-6 text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                >
                                    {submitting
                                        ? 'جاري إرسال الطلب...'
                                        : isManualMethod
                                          ? 'تأكيد وإرسال إيصال التحويل'
                                          : 'متابعة للدفع الإلكتروني'}
                                </button>
                            </div>
                        </motion.form>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
