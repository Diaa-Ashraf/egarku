import React, { useEffect, useState } from 'react';
import { Sparkles, Upload } from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';

const SERVICE_LABELS = {
    feature_ad: 'تمييز إعلان في المقدمة',
    feature_company: 'تمييز حساب الشركة / المعلن',
    add_banner: 'إضافة بانر إعلاني',
};

const TX_TYPE_LABELS = {
    featured: 'تمييز إعلان',
    featured_partner: 'تمييز حساب الشركة',
    banner: 'إضافة بانر إعلاني',
};

const TX_STATUS_BADGES = {
    pending: { label: 'بانتظار مراجعة الإدارة', cls: 'bg-[#FFF4E5] text-[#92400E]' },
    completed: { label: 'مكتمل ومفعل', cls: 'bg-emerald-50 text-[#0F766E]' },
    failed: { label: 'مرفوض / فشل', cls: 'bg-rose-50 text-rose-700' },
};

const TX_METHOD_LABELS = {
    instapay: 'إنستا باي',
    vodafone_cash: 'فودافون كاش',
    paymob: 'بطاقة بنكية',
    fawry: 'فوري',
};

function formatPaymentInstructions(res) {
    const data = res?.data || {};
    const parts = [];
    if (data.message) parts.push(data.message);
    if (data.reference_number) parts.push(`رقم المرجع (فوري): ${data.reference_number}`);
    if (
        (!data.method || data.method === 'vodafone_cash') &&
        data.payment_details?.vodafone_cash
    ) {
        parts.push(`فودافون كاش: ${data.payment_details.vodafone_cash}`);
    }
    if (
        (!data.method || data.method === 'instapay') &&
        data.payment_details?.instapay
    ) {
        parts.push(`إنستا باي: ${data.payment_details.instapay}`);
    }
    return parts.join(' — ') || res?.message || 'تم إنشاء طلب خدمة التمييز بنجاح.';
}

export default function VendorServicesPanel({ myAds = [], onMsg }) {
    const { paymobEnabled, fawryEnabled } = useAppConfig();
    const [prices, setPrices] = useState([]);
    const [selectedAdId, setSelectedAdId] = useState('');
    const [method, setMethod] = useState(() => (paymobEnabled ? 'paymob' : 'instapay'));
    const [paymentChannels, setPaymentChannels] = useState({});
    const [proofFile, setProofFile] = useState(null);
    const [submittingId, setSubmittingId] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [paymentInfo, setPaymentInfo] = useState('');
    const [serviceHistory, setServiceHistory] = useState([]);

    const loadServiceHistory = async () => {
        try {
            const txRes = await dashboardApi.getTransactions();
            const raw = txRes?.data?.data || txRes?.data || [];
            const list = Array.isArray(raw) ? raw : [];
            setServiceHistory(list.filter((t) => ['featured', 'featured_partner', 'banner'].includes(t.type)));
        } catch {
            // Keep existing list on silent refresh failure
        }
    };

    useEffect(() => {
        if (!selectedAdId && myAds[0]) {
            setSelectedAdId(String(myAds[0].id));
        }
    }, [myAds, selectedAdId]);

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError('');
        Promise.all([
            publicApi.getPricing(),
            dashboardApi.getSubscription().catch(() => null),
            dashboardApi.getTransactions().catch(() => null),
        ])
            .then(([res, subRes, txRes]) => {
                if (!active) return;
                if (subRes?.data?.payment_channels) {
                    setPaymentChannels(subRes.data.payment_channels);
                }
                const txRaw = txRes?.data?.data || txRes?.data || [];
                if (Array.isArray(txRaw)) {
                    setServiceHistory(txRaw.filter((t) => ['featured', 'featured_partner', 'banner'].includes(t.type)));
                }
                const payload = res?.data;
                let flat = [];
                if (Array.isArray(payload)) {
                    flat = payload.flatMap((group) =>
                        Array.isArray(group.options)
                            ? group.options.map((opt) => ({
                                  ...opt,
                                  service_type: group.service_type,
                                  label: group.label,
                              }))
                            : group.id
                              ? [group]
                              : []
                    );
                }
                setPrices(flat);
            })
            .catch(() => {
                if (active) {
                    setPrices([]);
                    setError('تعذر تحميل خطط التمييز حالياً.');
                }
            })
            .finally(() => {
                if (active) setLoading(false);
            });
        return () => {
            active = false;
        };
    }, []);

    const isManualMethod = method === 'instapay' || method === 'vodafone_cash';
    const activeTransferTarget =
        method === 'vodafone_cash' ? paymentChannels?.vodafone_cash : paymentChannels?.instapay;

    const handlePurchase = async (priceItem) => {
        if (priceItem.service_type === 'feature_ad' && !selectedAdId) {
            onMsg?.('يرجى اختيار الإعلان المراد تمييزه أولاً.');
            return;
        }
        if (isManualMethod && !proofFile) {
            setError('يرجى إرفاق صورة إيصال التحويل أولاً لتأكيد طلب التمييز.');
            onMsg?.('يرجى إرفاق صورة إيصال التحويل أولاً لتأكيد طلب التمييز.');
            return;
        }
        setError('');
        setPaymentInfo('');
        setSubmittingId(`${priceItem.service_type}-${priceItem.id}`);
        try {
            const fd = new FormData();
            fd.append('service_type', priceItem.service_type);
            fd.append('service_price_id', String(priceItem.id));
            fd.append('method', method);
            if (priceItem.service_type === 'feature_ad') {
                fd.append('ad_id', String(selectedAdId));
            }
            if (isManualMethod && proofFile) {
                fd.append('proof_image', proofFile);
            }
            const res = await dashboardApi.purchaseService(fd);
            const paymentUrl = res?.data?.payment_url || res?.data?.checkout_url || res?.data?.checkout?.checkout_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            }
            const infoMsg = formatPaymentInstructions(res);
            setPaymentInfo(infoMsg);
            setProofFile(null);
            onMsg?.(infoMsg);
            await loadServiceHistory();
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            const errMsg = firstErr || err?.response?.data?.message || 'تعذر تنفيذ طلب الخدمة.';
            setError(errMsg);
            onMsg?.(errMsg);
        } finally {
            setSubmittingId(null);
        }
    };

    const boostPrices = prices.filter((p) => p.service_type === 'feature_ad' || p.service_type === 'feature_company');

    return (
        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#19326A]">
                        <Sparkles className="h-5 w-5 text-[#E68A2E]" />
                        <span>خدمات تمييز الإعلانات والحساب</span>
                    </h2>
                    <p className="mt-1 text-xs text-zinc-500">
                        ضاعف مشاهدات إعلاناتك بالظهور في صدارة نتائج البحث والصفحة الرئيسية.
                    </p>
                </div>

                <div className="flex flex-wrap gap-2">
                    <select
                        aria-label="اختيار الإعلان للتمييز"
                        value={selectedAdId}
                        onChange={(e) => setSelectedAdId(e.target.value)}
                        className="h-11 w-full max-w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold sm:w-auto"
                    >
                        {myAds.length === 0 ? (
                            <option value="">لا توجد إعلانات</option>
                        ) : (
                            myAds.map((a) => (
                                <option key={a.id} value={a.id}>
                                    {a.title}
                                </option>
                            ))
                        )}
                    </select>
                    <select
                        aria-label="وسيلة الدفع للتمييز"
                        value={method}
                        onChange={(e) => {
                            setMethod(e.target.value);
                            setError('');
                        }}
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold"
                    >
                        {paymobEnabled && <option value="paymob">بطاقة بنكية / Paymob</option>}
                        <option value="instapay">إنستا باي</option>
                        <option value="vodafone_cash">فودافون كاش</option>
                        {fawryEnabled && <option value="fawry">فوري</option>}
                    </select>
                </div>
            </div>

            {isManualMethod && (
                <div className="mt-4 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p className="text-[11px] font-bold text-zinc-500">
                                {method === 'vodafone_cash' ? 'رقم التحويل (فودافون كاش)' : 'حساب التحويل (إنستا باي)'}
                            </p>
                            <p dir="ltr" className="text-sm font-black text-[#19326A] tabular-nums">
                                {activeTransferTarget || 'راجع أرقام التحويل في صفحة الباقات والمدفوعات'}
                            </p>
                        </div>
                        <span className="text-[11px] font-semibold text-zinc-500">
                            {paymentChannels?.manual_payment_note || 'يرجى إرفاق صورة إشعار التحويل لتأكيد الطلب وتفعيله فوراً'}
                        </span>
                    </div>

                    <label className="mt-3 flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-[#19326A]/40 bg-white px-4 py-3 text-xs font-bold text-[#19326A] transition hover:border-[#19326A] focus-within:ring-2 focus-within:ring-[#19326A]">
                        <Upload className="h-4 w-4 shrink-0" />
                        <span className="min-w-0 truncate">
                            {proofFile ? `تم اختيار: ${proofFile.name}` : 'إرفاق صورة إيصال التحويل (إجباري للتحويل اليدوي)'}
                        </span>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            className="sr-only"
                            onChange={(e) => {
                                setProofFile(e.target.files?.[0] || null);
                                setError('');
                            }}
                        />
                    </label>
                </div>
            )}

            {paymentInfo && (
                <div role="status" className="mt-4 rounded-xl bg-emerald-50 p-3.5 text-xs font-bold text-emerald-800">
                    {paymentInfo}
                </div>
            )}

            {error && (
                <div role="alert" className="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-bold text-rose-700">
                    {error}
                </div>
            )}

            {loading ? (
                <p className="mt-6 text-center text-xs font-bold text-zinc-500">جاري تحميل خطط التمييز...</p>
            ) : !error && boostPrices.length === 0 ? (
                <p className="mt-6 rounded-xl border border-dashed border-[#E5E7EB] bg-[#F8F9FC] p-8 text-center text-xs font-semibold text-zinc-500">
                    لا توجد خطط تمييز متاحة حالياً.
                </p>
            ) : (
                <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {boostPrices.map((item) => (
                        <div key={`${item.service_type}-${item.id}`} className="flex flex-col justify-between rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-4">
                            <div>
                                <span className="rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-bold text-[#19326A]">
                                    {item.label || SERVICE_LABELS[item.service_type] || item.service_type}
                                </span>
                                <h3 className="mt-2 text-base font-extrabold text-[#18181B]">
                                    لمدة {item.duration_days || 7} أيام
                                </h3>
                                <p className="mt-2 text-xl font-extrabold text-[#19326A] tabular-nums">{item.price} ج.م</p>
                            </div>
                            <button
                                type="button"
                                disabled={submittingId === `${item.service_type}-${item.id}`}
                                onClick={() => handlePurchase(item)}
                                className="mt-4 h-11 rounded-xl bg-[#19326A] text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                            >
                                {submittingId === `${item.service_type}-${item.id}` ? 'جاري إرسال الطلب...' : 'تفعيل الخدمة الآن'}
                            </button>
                        </div>
                    ))}
                </div>
            )}

            <div className="mt-8 border-t border-zinc-100 pt-5">
                <h3 className="text-sm font-extrabold text-[#19326A]">سجل طلبات التمييز الخاصة بك</h3>
                <p className="mt-0.5 text-xs text-zinc-500">
                    تظهر هنا جميع طلبات التمييز المرسلة مع حالتها حتى تأكيدها وتفعيلها من الإدارة.
                </p>
                {serviceHistory.length === 0 ? (
                    <p className="mt-3 rounded-xl border border-dashed border-[#E5E7EB] bg-[#F8F9FC] p-4 text-center text-xs font-semibold text-zinc-500">
                        لم تقم بإرسال أي طلبات تمييز بعد.
                    </p>
                ) : (
                    <div className="mt-3 space-y-2.5">
                        {serviceHistory.map((tx) => {
                            const badge = TX_STATUS_BADGES[tx.status] || {
                                label: tx.status || 'قيد المراجعة',
                                cls: 'bg-zinc-100 text-zinc-700',
                            };
                            return (
                                <div
                                    key={tx.id}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-4 py-3 text-xs"
                                >
                                    <div className="min-w-0">
                                        <p className="font-extrabold text-[#18181B]">
                                            {TX_TYPE_LABELS[tx.type] || tx.type} —{' '}
                                            <span className="tabular-nums text-[#19326A]">{Number(tx.amount || 0).toLocaleString('en-US')} ج.م</span>
                                        </p>
                                        <p className="mt-0.5 text-[11px] text-zinc-500 tabular-nums">
                                            رقم المعاملة #{tx.id} • {TX_METHOD_LABELS[tx.method] || tx.method} •{' '}
                                            {tx.created_at ? new Date(tx.created_at).toLocaleDateString('en-CA').replace(/-/g, '/') : ''}
                                        </p>
                                    </div>
                                    <span className={`rounded-full px-3 py-1 text-[11px] font-bold ${badge.cls}`}>
                                        {badge.label}
                                    </span>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>
        </div>
    );
}
