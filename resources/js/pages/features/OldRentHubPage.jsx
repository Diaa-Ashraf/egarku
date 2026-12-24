import React, { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import {
    ArrowLeft,
    BellRing,
    Calculator,
    CheckCircle2,
    Compass,
    Home,
    KeyRound,
    MapPin,
    Scale,
    Search,
    ShieldCheck,
    TrendingUp,
} from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';

const PROPERTY_TYPE_OPTIONS = [
    { value: '', label: 'كل الأنواع' },
    { value: 'apartment', label: 'شقة سكنية' },
    { value: 'studio', label: 'استوديو' },
    { value: 'duplex', label: 'دوبلكس' },
    { value: 'villa', label: 'فيلا / توين هاوس' },
    { value: 'office', label: 'مكتب إداري' },
    { value: 'shop', label: 'محل تجاري' },
];

export default function OldRentHubPage() {
    const navigate = useNavigate();
    const reduceMotion = useReducedMotion();
    const { cities = [] } = useAppConfig();

    const [activeSide, setActiveSide] = useState('tenant');

    // Tenant quick transition search state
    const [tenantForm, setTenantForm] = useState({
        city_id: '',
        max_price: '',
        bedrooms_count: '',
        direct_owner_only: false,
    });

    // Landlord real-market rent estimator state
    const [estimatorForm, setEstimatorForm] = useState({
        city_id: '',
        area_id: '',
        property_type: 'apartment',
        bedrooms_count: '2',
        is_furnished: '0',
    });
    const [areas, setAreas] = useState([]);
    const [estimateLoading, setEstimateLoading] = useState(false);
    const [estimateResult, setEstimateResult] = useState(null);
    const [estimateError, setEstimateError] = useState('');

    useEffect(() => {
        if (!estimatorForm.city_id) {
            setAreas([]);
            setEstimatorForm((prev) => ({ ...prev, area_id: '' }));
            return;
        }
        publicApi
            .getAreas(estimatorForm.city_id)
            .then((r) => setAreas(Array.isArray(r?.data) ? r.data : []))
            .catch(() => setAreas([]));
    }, [estimatorForm.city_id]);

    const handleTenantSearch = (e) => {
        e.preventDefault();
        const params = new URLSearchParams();
        if (tenantForm.city_id) params.set('city_id', tenantForm.city_id);
        if (tenantForm.max_price) params.set('price_max', tenantForm.max_price);
        if (tenantForm.bedrooms_count) params.set('bedrooms', tenantForm.bedrooms_count);
        if (tenantForm.direct_owner_only) params.set('direct_owner_only', '1');
        navigate(`/search?${params.toString()}`);
    };

    const handleEstimateSubmit = async (e) => {
        e.preventDefault();
        setEstimateError('');
        setEstimateLoading(true);
        try {
            const payload = {};
            if (estimatorForm.city_id) payload.city_id = estimatorForm.city_id;
            if (estimatorForm.area_id) payload.area_id = estimatorForm.area_id;
            if (estimatorForm.property_type) payload.property_type = estimatorForm.property_type;
            if (estimatorForm.bedrooms_count !== '') payload.bedrooms_count = estimatorForm.bedrooms_count;
            if (estimatorForm.is_furnished !== '') payload.is_furnished = estimatorForm.is_furnished;
            const res = await publicApi.estimateOldRent(payload);
            setEstimateResult(res?.data || null);
        } catch (err) {
            setEstimateError(err?.response?.data?.message || 'تعذر حساب متوسط الإيجار حالياً.');
            setEstimateResult(null);
        } finally {
            setEstimateLoading(false);
        }
    };

    return (
        <motion.div
            initial={reduceMotion ? false : { opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
            className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10"
        >
            {/* Hero */}
            <div className="rounded-3xl bg-[#19326A] p-6 text-white shadow-sm sm:p-8">
                <div className="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                    <div className="max-w-3xl">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-bold text-[#FBBF24]">
                            <Scale className="h-3.5 w-3.5" />
                            مسار الانتقال العملي لتعديلات الإيجار القديم
                        </span>
                        <h1 className="mt-3 text-2xl font-extrabold sm:text-3xl">
                            حلول سكن وتسعير حقيقية لطرفي الإيجار القديم بدون تعقيد أو سمسرة
                        </h1>
                        <p className="mt-2 text-sm leading-relaxed text-slate-200">
                            دور إيجاركو هنا عملي بالكامل: مساعدة المستأجر في إيجاد أقرب بديل مناسب لميزانيته من ملاك مباشرين، ومساعدة المالك في معرفة سعر الإيجار الفعلي في منطقته وطرح وحدته لمستأجرين موثقين.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <button
                            type="button"
                            onClick={() => setActiveSide('tenant')}
                            className={`inline-flex min-h-[44px] items-center gap-2 rounded-xl px-4 text-xs font-extrabold transition ${
                                activeSide === 'tenant'
                                    ? 'bg-[#E68A2E] text-white'
                                    : 'bg-white/15 text-white hover:bg-white/25'
                            }`}
                        >
                            <Home className="h-4 w-4 shrink-0" />
                            <span>أنا مستأجر أبحث عن بديل</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveSide('landlord')}
                            className={`inline-flex min-h-[44px] items-center gap-2 rounded-xl px-4 text-xs font-extrabold transition ${
                                activeSide === 'landlord'
                                    ? 'bg-[#E68A2E] text-white'
                                    : 'bg-white/15 text-white hover:bg-white/25'
                            }`}
                        >
                            <Calculator className="h-4 w-4 shrink-0" />
                            <span>أنا مالك وأريد تسعير وتأجير شقتي</span>
                        </button>
                    </div>
                </div>
            </div>

            <AnimatePresence mode="wait">
                {activeSide === 'tenant' ? (
                    <motion.div
                        key="tenant-side"
                        initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, y: -4 }}
                        transition={{ duration: 0.2 }}
                        className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12"
                    >
                        <form
                            onSubmit={handleTenantSearch}
                            className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs lg:col-span-7"
                        >
                            <h2 className="text-lg font-extrabold text-[#18181B]">
                                اعثر على بديل قانون جديد يناسب ميزانيتك ومنطقتك
                            </h2>
                            <p className="mt-1 text-xs leading-relaxed text-[#52525B]">
                                حدد محافظتك وأقصى إيجار شهري يناسبك للوصول المباشر لشقق حقيقية موثقة بعيداً عن الإعلانات الوهمية.
                            </p>

                            <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">المحافظة</label>
                                    <select
                                        value={tenantForm.city_id}
                                        onChange={(e) => setTenantForm({ ...tenantForm, city_id: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold focus:border-[#19326A] focus:bg-white focus:outline-none"
                                    >
                                        <option value="">كل المحافظات</option>
                                        {cities.map((c) => (
                                            <option key={c.id} value={c.id}>{c.name}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">أقصى ميزانية شهرية (ج.م)</label>
                                    <input
                                        type="number"
                                        min="500"
                                        step="100"
                                        placeholder="مثال: 6000"
                                        value={tenantForm.max_price}
                                        onChange={(e) => setTenantForm({ ...tenantForm, max_price: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm tabular-nums focus:border-[#19326A] focus:bg-white focus:outline-none"
                                    />
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">الحد الأدنى لعدد الغرف</label>
                                    <select
                                        value={tenantForm.bedrooms_count}
                                        onChange={(e) => setTenantForm({ ...tenantForm, bedrooms_count: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold focus:border-[#19326A] focus:bg-white focus:outline-none"
                                    >
                                        <option value="">أي عدد</option>
                                        <option value="1">غرفة واحدة فأكثر</option>
                                        <option value="2">غرفتان فأكثر</option>
                                        <option value="3">3 غرف فأكثر</option>
                                        <option value="4">4 غرف فأكثر</option>
                                    </select>
                                </div>

                                <div className="flex items-end">
                                    <label className="flex min-h-[44px] w-full cursor-pointer items-center gap-2 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-xs font-bold text-[#19326A]">
                                        <input
                                            type="checkbox"
                                            checked={tenantForm.direct_owner_only}
                                            onChange={(e) => setTenantForm({ ...tenantForm, direct_owner_only: e.target.checked })}
                                            className="h-4 w-4 shrink-0 accent-[#19326A]"
                                        />
                                        <span>عرض المالك المباشر فقط (بدون عمولة سمسار)</span>
                                    </label>
                                </div>
                            </div>

                            <div className="mt-6 flex flex-wrap gap-3">
                                <button
                                    type="submit"
                                    className="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[#19326A] px-6 text-sm font-bold text-white transition hover:bg-[#122550]"
                                >
                                    <Search className="h-4 w-4" />
                                    <span>ابحث عن أقرب بدائل الآن</span>
                                </button>
                                <Link
                                    to="/matching"
                                    className="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-[#E68A2E] bg-[#FFF4E5] px-5 text-xs font-extrabold text-[#B45309] transition hover:bg-[#FCE8CC]"
                                >
                                    <BellRing className="h-4 w-4" />
                                    <span>سجّل طلب تنبيه تطابق ذكي</span>
                                </Link>
                            </div>
                        </form>

                        <div className="space-y-4 rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs lg:col-span-5">
                            <h3 className="text-base font-extrabold text-[#19326A]">كيف تساعدك إيجاركو في الانتقال؟</h3>
                            <ul className="space-y-3 text-xs leading-relaxed text-[#52525B]">
                                <li className="flex items-start gap-2.5 rounded-xl bg-[#F8F9FC] p-3">
                                    <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0 text-[#0F766E]" />
                                    <span>تصفية بشارة "مالك مباشر" المعتمدة لتوفير عمولة السمسرة أثناء الانتقال.</span>
                                </li>
                                <li className="flex items-start gap-2.5 rounded-xl bg-[#F8F9FC] p-3">
                                    <BellRing className="mt-0.5 h-4 w-4 shrink-0 text-[#E68A2E]" />
                                    <span>تنبيهات التطابق الذكي ترسل لك الشقق الجديدة المطابقة لميزانيتك قبل نفادها.</span>
                                </li>
                                <li className="flex items-start gap-2.5 rounded-xl bg-[#F8F9FC] p-3">
                                    <Compass className="mt-0.5 h-4 w-4 shrink-0 text-[#19326A]" />
                                    <span>إمكانية تصفح الغرف المستقلة والمشتركة بدون أي عمولة منصة في المرحلة الأولى.</span>
                                </li>
                            </ul>
                        </div>
                    </motion.div>
                ) : (
                    <motion.div
                        key="landlord-side"
                        initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, y: -4 }}
                        transition={{ duration: 0.2 }}
                        className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12"
                    >
                        <form
                            onSubmit={handleEstimateSubmit}
                            className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs lg:col-span-6"
                        >
                            <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#18181B]">
                                <TrendingUp className="h-5 w-5 text-[#E68A2E]" />
                                <span>حاسبة متوسط الإيجار السوقي الحقيقي لوحدتك</span>
                            </h2>
                            <p className="mt-1 text-xs leading-relaxed text-[#52525B]">
                                إذا استرددت وحدتك بعد سنوات وتريد تسعيرها بسعر السوق العادل اليوم، اختر المواصفات لحساب متوسط الأسعار من الإعلانات النشطة على المنصة.
                            </p>

                            {estimateError && (
                                <div role="alert" className="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700">
                                    {estimateError}
                                </div>
                            )}

                            <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">المحافظة</label>
                                    <select
                                        value={estimatorForm.city_id}
                                        onChange={(e) => setEstimatorForm({ ...estimatorForm, city_id: e.target.value, area_id: '' })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold focus:border-[#19326A] focus:bg-white focus:outline-none"
                                    >
                                        <option value="">كل المحافظات</option>
                                        {cities.map((c) => (
                                            <option key={c.id} value={c.id}>{c.name}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">المنطقة / الحي</label>
                                    <select
                                        disabled={!estimatorForm.city_id}
                                        value={estimatorForm.area_id}
                                        onChange={(e) => setEstimatorForm({ ...estimatorForm, area_id: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold focus:border-[#19326A] focus:bg-white focus:outline-none disabled:opacity-60"
                                    >
                                        <option value="">كل المناطق بالمحافظة</option>
                                        {areas.map((a) => (
                                            <option key={a.id} value={a.id}>{a.name}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">نوع العقار</label>
                                    <select
                                        value={estimatorForm.property_type}
                                        onChange={(e) => setEstimatorForm({ ...estimatorForm, property_type: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold focus:border-[#19326A] focus:bg-white focus:outline-none"
                                    >
                                        {PROPERTY_TYPE_OPTIONS.map((opt) => (
                                            <option key={opt.value} value={opt.value}>{opt.label}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">عدد الغرف</label>
                                    <select
                                        value={estimatorForm.bedrooms_count}
                                        onChange={(e) => setEstimatorForm({ ...estimatorForm, bedrooms_count: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold focus:border-[#19326A] focus:bg-white focus:outline-none"
                                    >
                                        <option value="">أي عدد</option>
                                        <option value="1">غرفة واحدة</option>
                                        <option value="2">غرفتان</option>
                                        <option value="3">3 غرف</option>
                                        <option value="4">4 غرف</option>
                                        <option value="5">5 غرف</option>
                                    </select>
                                </div>

                                <div className="sm:col-span-2">
                                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">حالة الفرش</label>
                                    <select
                                        value={estimatorForm.is_furnished}
                                        onChange={(e) => setEstimatorForm({ ...estimatorForm, is_furnished: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold focus:border-[#19326A] focus:bg-white focus:outline-none"
                                    >
                                        <option value="0">غير مفروشة (قانون جديد خالي)</option>
                                        <option value="1">مفروشة</option>
                                        <option value="">الكل</option>
                                    </select>
                                </div>
                            </div>

                            <button
                                type="submit"
                                disabled={estimateLoading}
                                className="mt-5 inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-[#19326A] px-6 text-sm font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                            >
                                <Calculator className="h-4 w-4" />
                                <span>{estimateLoading ? 'جاري تحليل أسعار السوق...' : 'احسب القيمة الإيجارية المتوقعة'}</span>
                            </button>
                        </form>

                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs lg:col-span-6">
                            {estimateResult ? (
                                <div>
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h3 className="text-base font-extrabold text-[#19326A]">تقدير الإيجار الشهري من السوق الفعلي</h3>
                                        <span className="rounded-full bg-[#EEF2FA] px-3 py-1 text-[11px] font-bold text-[#19326A] tabular-nums">
                                            {estimateResult.scope_label} ({estimateResult.sample_count} وحدة مرجعية)
                                        </span>
                                    </div>

                                    {estimatorForm.area_id && (estimateResult.scope_level === 'city' || estimateResult.scope_level === 'market') && (
                                        <div role="status" className="mt-3 rounded-xl border border-amber-200 bg-[#FFF4E5] px-3.5 py-2.5 text-xs font-bold text-[#9A3412]">
                                            لا توجد وحدات كافية حالياً في الحي المحدد، لذلك تم توسيع نطاق التقدير إلى{' '}
                                            {estimateResult.scope_level === 'city' ? 'مستوى المحافظة' : 'مستوى السوق الكلي'}.
                                        </div>
                                    )}

                                    {estimateResult.sample_count > 0 ? (
                                        <>
                                            <div className="mt-4 rounded-2xl border border-[#E68A2E]/30 bg-[#FFFBF5] p-5 text-center">
                                                <p className="text-xs font-bold text-[#B45309]">النطاق السعري المقترح للوحدة شهرياً</p>
                                                <p className="mt-1 text-2xl font-black text-[#19326A] tabular-nums sm:text-3xl">
                                                    {Number(estimateResult.recommended_min || 0).toLocaleString('ar-EG')} –{' '}
                                                    {Number(estimateResult.recommended_max || 0).toLocaleString('ar-EG')} ج.م
                                                </p>
                                            </div>

                                            <div className="mt-4 grid grid-cols-3 gap-2.5 text-center tabular-nums">
                                                <div className="rounded-xl bg-[#F8F9FC] p-3">
                                                    <p className="text-[11px] font-semibold text-zinc-500">الأدنى بالسوق</p>
                                                    <p className="mt-1 text-sm font-extrabold text-[#18181B]">
                                                        {Number(estimateResult.min_rent || 0).toLocaleString('ar-EG')} ج.م
                                                    </p>
                                                </div>
                                                <div className="rounded-xl bg-[#EEF2FA] p-3">
                                                    <p className="text-[11px] font-semibold text-[#19326A]">المتوسط الفعلي</p>
                                                    <p className="mt-1 text-sm font-extrabold text-[#19326A]">
                                                        {Number(estimateResult.avg_rent || 0).toLocaleString('ar-EG')} ج.م
                                                    </p>
                                                </div>
                                                <div className="rounded-xl bg-[#F8F9FC] p-3">
                                                    <p className="text-[11px] font-semibold text-zinc-500">الأعلى بالسوق</p>
                                                    <p className="mt-1 text-sm font-extrabold text-[#18181B]">
                                                        {Number(estimateResult.max_rent || 0).toLocaleString('ar-EG')} ج.م
                                                    </p>
                                                </div>
                                            </div>

                                            {Array.isArray(estimateResult.sample_ads) && estimateResult.sample_ads.length > 0 && (
                                                <div className="mt-4 space-y-2">
                                                    <p className="text-xs font-extrabold text-[#18181B]">نماذج وحدات مشابهة منشورة حالياً:</p>
                                                    {estimateResult.sample_ads.map((ad) => (
                                                        <Link
                                                            key={ad.id}
                                                            to={`/ads/${ad.id}`}
                                                            className="flex items-center justify-between gap-2 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 py-2.5 text-xs transition hover:border-[#19326A]"
                                                        >
                                                            <div className="min-w-0">
                                                                <p className="truncate font-bold text-[#18181B]">{ad.title}</p>
                                                                <p className="flex items-center gap-1 text-[11px] text-zinc-500">
                                                                    <MapPin className="h-3 w-3 shrink-0 text-[#E68A2E]" />
                                                                    <span>
                                                                        {ad.city_name || ''} {ad.area_name ? `- ${ad.area_name}` : ''}
                                                                    </span>
                                                                </p>
                                                            </div>
                                                            <span className="shrink-0 font-extrabold text-[#19326A] tabular-nums">
                                                                {Number(ad.price || 0).toLocaleString('ar-EG')} ج.م
                                                            </span>
                                                        </Link>
                                                    ))}
                                                </div>
                                            )}
                                        </>
                                    ) : (
                                        <p className="mt-4 rounded-xl bg-[#F8F9FC] p-4 text-xs text-zinc-600">
                                            لا توجد وحدات مرجعية كافية حالياً لحساب النطاق السعري.
                                        </p>
                                    )}

                                    <div className="mt-5 flex flex-wrap gap-2.5 border-t border-[#E5E7EB] pt-4">
                                        <Link
                                            to="/dashboard?tab=create"
                                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[#19326A] px-4 text-xs font-bold text-white transition hover:bg-[#122550]"
                                        >
                                            <KeyRound className="h-3.5 w-3.5" />
                                            <span>اعرض وحدتك بهذا السعر</span>
                                        </Link>
                                        <Link
                                            to="/dashboard?tab=marketing"
                                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E68A2E] bg-[#FFF4E5] px-4 text-xs font-bold text-[#B45309] transition hover:bg-[#FCE8CC]"
                                        >
                                            <ArrowLeft className="h-3.5 w-3.5" />
                                            <span>اطلب باقة تسويق الوحدة الفاضية</span>
                                        </Link>
                                    </div>
                                </div>
                            ) : (
                                <div className="flex h-full flex-col justify-center space-y-3 rounded-2xl bg-[#F8F9FC] p-6">
                                    <h3 className="text-base font-extrabold text-[#19326A]">خطوات آمنة لتأجير وحدتك لأول مرة بالسعر العادل</h3>
                                    <ul className="space-y-2.5 text-xs leading-relaxed text-[#52525B]">
                                        <li className="flex items-start gap-2">
                                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#0F766E]" />
                                            <span>احسب القيمة الإيجارية المتوقعة من أسعار السوق الحقيقية قبل نشر الإعلان.</span>
                                        </li>
                                        <li className="flex items-start gap-2">
                                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#0F766E]" />
                                            <span>وثّق شارة "مالك مباشر" وارفع صور واضحة للوحدة لجذب مستأجرين جادين بدون سماسرة.</span>
                                        </li>
                                        <li className="flex items-start gap-2">
                                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#0F766E]" />
                                            <span>راجع طلبات "المستأجرون المطابقون" أو اطلب باقة تسويق الوحدة الفاضية لتسريع التسكين.</span>
                                        </li>
                                    </ul>
                                </div>
                            )}
                        </div>
                    </motion.div>
                )}
            </AnimatePresence>
        </motion.div>
    );
}
