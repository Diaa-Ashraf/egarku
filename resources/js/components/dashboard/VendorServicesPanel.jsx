import React, { useEffect, useState } from 'react';
import { Sparkles } from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';

const SERVICE_LABELS = {
    feature_ad: 'تمييز إعلان في المقدمة',
    feature_company: 'تمييز حساب الشركة / المعلن',
    add_banner: 'إضافة بانر إعلاني',
};

function formatPaymentInstructions(res) {
    const data = res?.data || {};
    const parts = [];
    if (data.message) parts.push(data.message);
    if (data.reference_number) parts.push(`رقم المرجع (فوري): ${data.reference_number}`);
    if (data.payment_details?.vodafone_cash) parts.push(`فودافون كاش: ${data.payment_details.vodafone_cash}`);
    if (data.payment_details?.instapay) parts.push(`إنستا باي: ${data.payment_details.instapay}`);
    return parts.join(' — ') || res?.message || 'تم إنشاء طلب خدمة التمييز بنجاح.';
}

export default function VendorServicesPanel({ myAds = [], onMsg }) {
    const { paymobEnabled, fawryEnabled } = useAppConfig();
    const [prices, setPrices] = useState([]);
    const [selectedAdId, setSelectedAdId] = useState('');
    const [method, setMethod] = useState(() => (paymobEnabled ? 'paymob' : 'instapay'));
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [paymentInfo, setPaymentInfo] = useState('');

    useEffect(() => {
        if (!selectedAdId && myAds[0]) {
            setSelectedAdId(String(myAds[0].id));
        }
    }, [myAds, selectedAdId]);

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError('');
        publicApi
            .getPricing()
            .then((res) => {
                if (!active) return;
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

    const handlePurchase = async (priceItem) => {
        if (priceItem.service_type === 'feature_ad' && !selectedAdId) {
            onMsg?.('يرجى اختيار الإعلان المراد تمييزه أولاً.');
            return;
        }
        setPaymentInfo('');
        try {
            const payload = {
                service_type: priceItem.service_type,
                service_price_id: priceItem.id,
                method,
            };
            if (priceItem.service_type === 'feature_ad') {
                payload.ad_id = Number(selectedAdId);
            }
            const res = await dashboardApi.purchaseService(payload);
            const paymentUrl = res?.data?.payment_url || res?.data?.checkout_url || res?.data?.checkout?.checkout_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            }
            const infoMsg = formatPaymentInstructions(res);
            setPaymentInfo(infoMsg);
            onMsg?.(infoMsg);
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            onMsg?.(firstErr || err?.response?.data?.message || 'تعذر تنفيذ طلب الخدمة.');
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
                        onChange={(e) => setMethod(e.target.value)}
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold"
                    >
                        {paymobEnabled && <option value="paymob">بطاقة بنكية / Paymob</option>}
                        <option value="instapay">إنستا باي</option>
                        <option value="vodafone_cash">فودافون كاش</option>
                        {fawryEnabled && <option value="fawry">فوري</option>}
                    </select>
                </div>
            </div>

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
                                onClick={() => handlePurchase(item)}
                                className="mt-4 h-11 rounded-xl bg-[#19326A] text-xs font-bold text-white transition hover:bg-[#122550]"
                            >
                                تفعيل الخدمة الآن
                            </button>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
