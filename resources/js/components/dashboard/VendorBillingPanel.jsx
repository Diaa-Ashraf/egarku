import React, { useEffect, useState } from 'react';
import { Award, CreditCard, Receipt } from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';

const PAYMENT_METHODS = [
    { value: 'paymob', label: 'بطاقة بنكية / Paymob' },
    { value: 'vodafone_cash', label: 'فودافون كاش' },
    { value: 'instapay', label: 'إنستا باي' },
    { value: 'fawry', label: 'فوري' },
];

const METHOD_LABELS = Object.fromEntries(PAYMENT_METHODS.map((m) => [m.value, m.label]));

const TX_TYPE_LABELS = {
    subscription: 'اشتراك باقة',
    feature_ad: 'تمييز إعلان',
    feature_company: 'تمييز شركة',
    add_banner: 'إضافة بانر',
    marketing_order: 'باقة تسويق وحدة',
};

const TX_STATUS_LABELS = {
    pending: 'قيد الانتظار',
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
    if (data.payment_details?.vodafone_cash) parts.push(`فودافون كاش: ${data.payment_details.vodafone_cash}`);
    if (data.payment_details?.instapay) parts.push(`إنستا باي: ${data.payment_details.instapay}`);
    return parts.join(' — ') || res?.message || 'تم إنشاء طلب الاشتراك بنجاح.';
}

export default function VendorBillingPanel({ plans = [], onMsg }) {
    const [subscription, setSubscription] = useState(null);
    const [usage, setUsage] = useState(null);
    const [transactions, setTransactions] = useState([]);
    const [method, setMethod] = useState('paymob');
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [paymentInfo, setPaymentInfo] = useState('');

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError('');
        Promise.all([dashboardApi.getSubscription(), dashboardApi.getTransactions()])
            .then(([subRes, txRes]) => {
                if (!active) return;
                setSubscription(subRes?.data?.subscription || null);
                setUsage(subRes?.data?.usage || null);
                setTransactions(Array.isArray(txRes?.data) ? txRes.data : []);
            })
            .catch(() => {
                if (active) setError('تعذر تحميل بيانات الباقة والمدفوعات.');
            })
            .finally(() => {
                if (active) setLoading(false);
            });
        return () => {
            active = false;
        };
    }, []);

    const handleSubscribe = async (planId) => {
        setPaymentInfo('');
        try {
            const res = await dashboardApi.subscribe({ plan_id: planId, method });
            const paymentUrl = res?.data?.payment_url || res?.data?.checkout_url || res?.data?.checkout?.checkout_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            }
            const infoMsg = formatSubscribeMessage(res);
            setPaymentInfo(infoMsg);
            onMsg?.(infoMsg);
        } catch (err) {
            onMsg?.(err?.response?.data?.message || 'تعذر بدء الاشتراك في الباقة.');
        }
    };

    return (
        <div className="space-y-6">
            {error && (
                <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs font-bold text-rose-700">
                    {error}
                </div>
            )}

            {paymentInfo && (
                <div role="status" className="rounded-xl bg-emerald-50 p-4 text-xs font-bold text-emerald-800">
                    {paymentInfo}
                </div>
            )}

            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#19326A]">
                    <Award className="h-5 w-5 text-[#E68A2E]" />
                    <span>باقتي الحالية والاستهلاك</span>
                </h2>
                {loading ? (
                    <p className="mt-3 text-xs font-semibold text-zinc-500">جاري تحميل بيانات الباقة...</p>
                ) : subscription ? (
                    <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div className="rounded-xl bg-[#EEF2FA] p-4">
                            <p className="text-xs font-bold text-zinc-600">الباقة النشطة</p>
                            <p className="mt-1 text-base font-extrabold text-[#19326A]">{subscription.plan?.name || 'باقة نشطة'}</p>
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
                                {usage?.featured_count ?? 0} / {subscription.plan?.featured_limit ?? 0}
                            </p>
                        </div>
                    </div>
                ) : (
                    <p className="mt-3 rounded-xl bg-[#F8F9FC] p-4 text-xs font-semibold text-zinc-600">
                        أنت تستخدم الخطة المجانية الافتراضية حالياً. يمكنك الترقية من الباقات أدناه.
                    </p>
                )}
            </div>

            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h3 className="flex items-center gap-2 text-base font-extrabold text-[#19326A]">
                        <CreditCard className="h-4 w-4 text-[#E68A2E]" />
                        <span>باقات المعلنين المتاحة</span>
                    </h3>
                    <select
                        aria-label="وسيلة الدفع للاشتراك"
                        value={method}
                        onChange={(e) => setMethod(e.target.value)}
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold outline-none focus:border-[#19326A]"
                    >
                        {PAYMENT_METHODS.map((m) => (
                            <option key={m.value} value={m.value}>
                                {m.label}
                            </option>
                        ))}
                    </select>
                </div>

                <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {plans.map((p) => (
                        <div key={p.id} className="flex flex-col justify-between rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-5">
                            <div>
                                <span className="rounded-full bg-[#FFF4E5] px-2.5 py-0.5 text-[11px] font-bold text-[#C9731C]">
                                    {p.target_audience || 'عام'}
                                </span>
                                <h4 className="mt-2 text-lg font-extrabold text-[#18181B]">{p.name}</h4>
                                <p className="mt-1 text-2xl font-extrabold text-[#19326A] tabular-nums">{p.price} ج.م</p>
                                <p className="mt-1 text-xs text-zinc-500">
                                    حتى {p.ad_limit} إعلان / {p.duration_days} يوم
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => handleSubscribe(p.id)}
                                className="mt-4 h-11 rounded-xl bg-[#19326A] text-xs font-bold text-white transition hover:bg-[#122550]"
                            >
                                اشتراك الآن
                            </button>
                        </div>
                    ))}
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
                                    <p className="text-zinc-500">
                                        {METHOD_LABELS[tx.method] || tx.method} • {String(tx.created_at || '').slice(0, 10)}
                                    </p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span className="font-extrabold text-[#19326A] tabular-nums">{tx.amount} ج.م</span>
                                    <span className="rounded-full bg-[#EEF2FA] px-2.5 py-0.5 font-bold text-[#19326A]">
                                        {TX_STATUS_LABELS[tx.status] || tx.status}
                                    </span>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}
