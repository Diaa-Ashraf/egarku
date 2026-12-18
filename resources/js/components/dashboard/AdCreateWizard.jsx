import React, { useEffect, useMemo, useState } from 'react';
import { motion, useReducedMotion } from 'motion/react';
import { AlertTriangle, CheckCircle2, ChevronLeft, ChevronRight, Sparkles, Tag, TrendingUp, Upload, X } from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';
import { useAuth } from '../../contexts/AuthContext';

const ALLOWED_IMAGE_MIMES = new Set(['image/jpeg', 'image/png', 'image/webp']);
const ALLOWED_IMAGE_EXT = /\.(jpe?g|png|webp)$/i;
const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
const MAX_IMAGES_COUNT = 10;

export default function AdCreateWizard({ onCreated, initialRoomMode = false }) {
    const { marketplaces, cities, isFeatureLive } = useAppConfig();
    const { user } = useAuth();
    const b2bLive = isFeatureLive('b2b_housing');
    const reduceMotion = useReducedMotion();
    const [step, setStep] = useState(1);
    const [areas, setAreas] = useState([]);
    const [categories, setCategories] = useState([]);
    const [dynamicFields, setDynamicFields] = useState([]);
    const [fieldValues, setFieldValues] = useState({});
    const [images, setImages] = useState([]);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState('');
    const [aiPrompt, setAiPrompt] = useState('');
    const [aiTone, setAiTone] = useState('practical');
    const [aiLoading, setAiLoading] = useState(false);
    const [aiError, setAiError] = useState('');
    const [aiInsights, setAiInsights] = useState(null);

    const [form, setForm] = useState({
        marketplace_id: '',
        category_id: '',
        city_id: '',
        area_id: '',
        title: '',
        description: '',
        price: '',
        weekly_price: '',
        price_unit: 'monthly',
        property_type: '',
        bedrooms_count: '',
        bathrooms_count: '',
        area_sqm: '',
        finishing_type: '',
        available_from: '',
        min_rental_months: '',
        is_furnished: false,
        is_for_students: false,
        is_for_expats: false,
        is_b2b_ready: false,
        pets_allowed: false,
        has_parking: false,
        virtual_tour_url: '',
        is_room_rental: Boolean(initialRoomMode),
        room_type: 'private_room',
        room_monthly_rent: '',
        bed_count: 1,
        gender_preference: 'any',
        utilities_included: true,
    });

    const sortedCities = useMemo(
        () => [...(cities || [])].sort((a, b) => String(a?.name || '').localeCompare(String(b?.name || ''), 'ar')),
        [cities]
    );

    useEffect(() => {
        const vendorMarketplaceId = user?.vendor_profile?.marketplace_id;
        const role = user?.vendor_profile?.advertiser_role;
        setForm((prev) => ({
            ...prev,
            marketplace_id: vendorMarketplaceId && !prev.marketplace_id ? String(vendorMarketplaceId) : prev.marketplace_id,
            is_b2b_ready: role === 'company' || role === 'developer' ? true : prev.is_b2b_ready,
            is_for_students: role === 'room_host' || initialRoomMode ? true : prev.is_for_students,
            is_room_rental: role === 'room_host' || initialRoomMode ? true : prev.is_room_rental,
        }));
    }, [user, initialRoomMode]);

    useEffect(() => {
        if (!form.marketplace_id) {
            setCategories([]);
            setDynamicFields([]);
            return;
        }
        const mp = marketplaces.find((m) => String(m.id) === String(form.marketplace_id));
        if (mp?.slug) {
            publicApi
                .getMarketplace(mp.slug)
                .then((r) => {
                    setCategories(r?.data?.categories || []);
                    setDynamicFields(r?.data?.fields || []);
                })
                .catch(() => {});
        }
    }, [form.marketplace_id, marketplaces]);

    useEffect(() => {
        if (!form.city_id) {
            setAreas([]);
            return;
        }
        publicApi.getAreas(form.city_id).then((r) => setAreas(r?.data || [])).catch(() => {});
    }, [form.city_id]);

    const hasValidPrice = Number(form.price) > 0;
    const hasLocation = Boolean(form.city_id && form.area_id);
    const hasGoodDescription = String(form.description || '').trim().length >= 30;
    const hasMinImages = (images?.length || 0) >= 3;
    const hasContactPhone = Boolean(
        user?.phone || user?.vendor_profile?.work_phone || user?.vendor_profile?.whatsapp
    );

    const qualityChecks = [
        { id: 'price', label: 'سعر إيجار واضح وصحيح (أكبر من صفر)', passed: hasValidPrice },
        { id: 'area', label: 'تحديد المدينة والمنطقة بدقة', passed: hasLocation },
        { id: 'desc', label: 'وصف تفصيلي لا يقل عن 30 حرفاً', passed: hasGoodDescription },
        { id: 'images', label: `3 صور حقيقية على الأقل (${images?.length || 0}/3)`, passed: hasMinImages },
        { id: 'phone', label: 'رقم هاتف أو واتساب مسجل للتواصل', passed: hasContactPhone },
    ];
    const allQualityPassed = qualityChecks.every((item) => item.passed);

    const validateStep = (currentStep) => {
        if (currentStep === 1) {
            if (!form.marketplace_id) return 'يرجى اختيار السوق أولاً.';
            if (categories.length > 0 && !form.category_id) return 'يرجى اختيار الفئة الفرعية.';
            if (String(form.title || '').trim().length < 5) return 'يرجى كتابة عنوان واضح للإعلان (5 أحرف على الأقل).';
            if (!(Number(form.price) > 0)) return 'يرجى إدخال سعر صحيح أكبر من صفر.';
            if (initialRoomMode) {
                if (form.room_monthly_rent !== '' && !(Number(form.room_monthly_rent) > 0)) {
                    return 'سعر الغرفة الشهري يجب أن يكون أكبر من صفر.';
                }
                const beds = Number(form.bed_count);
                if (!Number.isInteger(beds) || beds < 1 || beds > 10) {
                    return 'عدد الأسرة يجب أن يكون بين 1 و10.';
                }
            }
        }
        if (currentStep === 2) {
            if (!form.city_id) return 'يرجى اختيار المحافظة / المدينة.';
            if (!form.area_id) return 'يرجى اختيار المنطقة.';
        }
        if (currentStep === 3) {
            if (String(form.description || '').trim().length < 30) {
                return 'يرجى كتابة وصف تفصيلي للإعلان (30 حرفاً على الأقل).';
            }
            if (form.area_sqm !== '' && Number(form.area_sqm) < 1) {
                return 'المساحة يجب أن تكون 1 متر مربع على الأقل.';
            }
            if (form.bedrooms_count !== '' && Number(form.bedrooms_count) < 0) {
                return 'عدد الغرف لا يمكن أن يكون أقل من صفر.';
            }
            if (form.bathrooms_count !== '' && Number(form.bathrooms_count) < 0) {
                return 'عدد الحمامات لا يمكن أن يكون أقل من صفر.';
            }
            if (form.is_room_rental && form.room_monthly_rent !== '' && !(Number(form.room_monthly_rent) > 0)) {
                return 'سعر الغرفة الشهري يجب أن يكون أكبر من صفر.';
            }
            const tourUrl = String(form.virtual_tour_url || '').trim();
            if (tourUrl && !tourUrl.startsWith('https://')) {
                return 'رابط الجولة الافتراضية يجب أن يبدأ بـ https:// ويكون صحيحاً.';
            }
        }
        return '';
    };

    const errorBannerRef = React.useRef(null);

    const handleGenerateAiDraft = async () => {
        const cleanPrompt = aiPrompt.trim();
        if (cleanPrompt.length < 8) {
            setAiError('اكتب جملة مختصرة تصف الوحدة (8 أحرف على الأقل) ليقوم المساعد بتجهيز المسودة.');
            return;
        }
        setAiError('');
        setAiLoading(true);
        try {
            const res = await adsApi.generateAiDraft({
                prompt: cleanPrompt,
                tone: aiTone,
                marketplace_id: form.marketplace_id ? Number(form.marketplace_id) : undefined,
            });
            const payload = res?.data || {};
            const draft = payload?.draft || {};

            setForm((prev) => {
                const nextMarketplaceId = draft.marketplace_id || prev.marketplace_id;
                const marketplaceChanged = String(nextMarketplaceId || '') !== String(prev.marketplace_id || '');
                return {
                    ...prev,
                    marketplace_id: nextMarketplaceId,
                    category_id: draft.category_id ?? (marketplaceChanged ? '' : prev.category_id),
                    city_id: draft.city_id ?? '',
                    area_id: draft.area_id ?? '',
                    title: draft.title ?? '',
                    description: draft.description ?? '',
                    price: draft.price ?? '',
                    price_unit: draft.price_unit || 'monthly',
                    property_type: draft.property_type ?? '',
                    bedrooms_count: draft.bedrooms_count ?? '',
                    bathrooms_count: draft.bathrooms_count ?? '',
                    area_sqm: draft.area_sqm ?? '',
                    finishing_type: draft.finishing_type ?? '',
                    is_furnished: Boolean(draft.is_furnished),
                    is_for_students: Boolean(draft.is_for_students),
                    is_for_expats: Boolean(draft.is_for_expats),
                    pets_allowed: Boolean(draft.pets_allowed),
                    has_parking: Boolean(draft.has_parking),
                    is_room_rental: initialRoomMode || Boolean(draft.is_room_rental),
                };
            });

            setAiInsights({
                tags: Array.isArray(payload.tags) ? payload.tags : [],
                price_breakdown: payload.price_breakdown || null,
                market_comparison: payload.market_comparison || null,
                missing_checklist: Array.isArray(payload.missing_checklist) ? payload.missing_checklist : [],
                used_ai: Boolean(payload.used_ai),
            });
            setError('');
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setAiError(firstErr || err?.response?.data?.message || 'تعذر توليد مسودة الإعلان الآن.');
        } finally {
            setAiLoading(false);
        }
    };

    const handleNextStep = () => {
        const validationError = validateStep(step);
        if (validationError) {
            setError(validationError);
            errorBannerRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        setError('');
        setStep((s) => s + 1);
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (step < 4) {
            handleNextStep();
            return;
        }
        if (!allQualityPassed) {
            setError('يرجى استكمال قائمة فحص جودة الإعلان (السعر، المنطقة، الوصف 30 حرفاً، 3 صور، ورقم التواصل) قبل النشر.');
            errorBannerRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        setError('');
        setSubmitting(true);
        try {
            const fd = new FormData();
            const roomOnlyKeys = new Set([
                'room_type',
                'room_monthly_rent',
                'bed_count',
                'gender_preference',
                'utilities_included',
            ]);
            Object.entries(form).forEach(([k, v]) => {
                if (!form.is_room_rental && roomOnlyKeys.has(k)) {
                    return;
                }
                if (v !== '' && v !== null) {
                    fd.append(k, typeof v === 'boolean' ? (v ? '1' : '0') : v);
                }
            });
            Object.entries(fieldValues).forEach(([k, v]) => {
                if (v !== '' && v !== null) {
                    fd.append(`fields[${k}]`, v);
                }
            });
            Array.from(images).forEach((file) => fd.append('images[]', file));
            const res = await adsApi.store(fd);
            if (onCreated) onCreated(res?.data);
        } catch (err) {
            if (err?.response?.status === 413) {
                setError('حجم الصور المرفوعة كبير جداً. الحد الأقصى لحجم الصورة الواحدة 5 ميجابايت.');
            } else {
                const firstErr = err?.response?.data?.errors
                    ? Object.values(err.response.data.errors).flat()[0]
                    : null;
                setError(
                    firstErr ||
                        err?.response?.data?.message ||
                        'تعذر نشر الإعلان؛ تحقق من حجم الصور والبيانات المطلوبة وحاول مرة أخرى.'
                );
            }
            errorBannerRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 pb-4">
                <div>
                    <h2 className="text-lg font-extrabold text-[#18181B]">إضافة إعلان جديد</h2>
                    <p className="text-xs text-zinc-500">خطوة {step} من 4</p>
                </div>
                <div className="flex gap-1.5">
                    {[1, 2, 3, 4].map((n) => (
                        <span key={n} className={`h-2 w-6 rounded-full sm:w-8 ${step >= n ? 'bg-[#19326A]' : 'bg-zinc-200'}`} />
                    ))}
                </div>
            </div>

            <div ref={errorBannerRef}>
                {error && <div role="alert" className="mb-4 rounded-xl bg-rose-50 px-4 py-2.5 text-xs font-bold text-rose-700">{error}</div>}
            </div>

            <form onSubmit={handleSubmit} noValidate className="space-y-4">
                {step === 1 && (
                    <div className="space-y-3">
                        <div className="rounded-2xl border border-[#E68A2E]/35 bg-[#FFF7ED] p-4">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-[#18181B] text-[#E68A2E]">
                                        <Sparkles className="h-4 w-4" />
                                    </span>
                                    <div>
                                        <p className="text-xs font-extrabold text-[#18181B]">
                                            مولّد الإعلان بالذكاء الاصطناعي
                                        </p>
                                        <p className="text-[11px] text-[#52525B]">
                                            اكتب جملة واحدة عن وحدتك وسنملأ العنوان والوصف والتصنيف والسعر مقارنة بالسوق تلقائياً.
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setAiPrompt('شقة 3 غرف في سموحة، 12 ألف في الشهر، مفروشة بالكامل')
                                    }
                                    className="rounded-lg border border-[#E68A2E]/40 bg-white px-2.5 py-1 text-[11px] font-bold text-[#B45309] transition hover:border-[#E68A2E]"
                                >
                                    جرّب مثالاً جاهزاً
                                </button>
                            </div>

                            <div className="mt-3 flex flex-wrap gap-1.5">
                                {[
                                    { id: 'practical', label: 'أسلوب عملي ومباشر' },
                                    { id: 'luxury', label: 'أسلوب فاخر ومقنع' },
                                    { id: 'student', label: 'مناسب للطلبة والمغتربين' },
                                ].map((toneOption) => (
                                    <button
                                        key={toneOption.id}
                                        type="button"
                                        aria-pressed={aiTone === toneOption.id}
                                        onClick={() => setAiTone(toneOption.id)}
                                        className={`min-h-[34px] rounded-xl border px-3 text-xs font-bold transition ${
                                            aiTone === toneOption.id
                                                ? 'border-[#18181B] bg-[#18181B] text-white'
                                                : 'border-[#E5E7EB] bg-white text-[#52525B] hover:border-[#E68A2E]'
                                        }`}
                                    >
                                        {toneOption.label}
                                    </button>
                                ))}
                            </div>

                            <div className="mt-3 flex flex-col gap-2 sm:flex-row">
                                <input
                                    type="text"
                                    value={aiPrompt}
                                    onChange={(e) => {
                                        setAiPrompt(e.target.value);
                                        if (aiError) setAiError('');
                                    }}
                                    placeholder="مثال: شقة 3 غرف في سموحة، 12 ألف في الشهر، مفروشة"
                                    className="min-h-[42px] min-w-0 flex-1 rounded-xl border border-[#E5E7EB] bg-white px-3.5 text-sm text-[#18181B] outline-none focus:border-[#E68A2E]"
                                />
                                <button
                                    type="button"
                                    disabled={aiLoading}
                                    onClick={handleGenerateAiDraft}
                                    className="inline-flex min-h-[42px] shrink-0 items-center justify-center gap-1.5 rounded-xl bg-[#E68A2E] px-4 py-2 text-xs font-extrabold text-white transition hover:bg-[#B45309] disabled:opacity-60"
                                >
                                    <Sparkles className="h-3.5 w-3.5" />
                                    {aiLoading ? 'جاري التوليد...' : 'توليد مسودة الإعلان'}
                                </button>
                            </div>

                            {aiError && (
                                <p role="alert" className="mt-2 text-xs font-bold text-rose-700">
                                    {aiError}
                                </p>
                            )}

                            {aiInsights && (
                                <motion.div
                                    initial={reduceMotion ? false : { opacity: 0, y: 6 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    transition={{ duration: 0.2 }}
                                    className="mt-3 space-y-2.5 rounded-xl border border-[#E5E7EB] bg-white p-3.5"
                                >
                                    {aiInsights.market_comparison?.summary && (
                                        <div className="flex items-start gap-2 rounded-xl bg-[#F8F9FC] p-2.5 text-xs">
                                            <TrendingUp className="mt-0.5 h-4 w-4 shrink-0 text-[#0F766E]" />
                                            <div className="min-w-0 flex-1 space-y-1">
                                                <p className="font-extrabold text-[#18181B]">
                                                    السعر مقابل السوق: {aiInsights.market_comparison.summary}
                                                </p>
                                                {aiInsights.price_breakdown && (
                                                    <p className="text-[11px] font-semibold text-[#52525B] tabular-nums">
                                                        ما يعادل تقريباً:{' '}
                                                        {Number(aiInsights.price_breakdown.monthly || 0).toLocaleString('ar-EG')} ج.م / شهر
                                                        {' · '}
                                                        {Number(aiInsights.price_breakdown.yearly || 0).toLocaleString('ar-EG')} ج.م / سنة
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    )}

                                    {aiInsights.tags?.length > 0 && (
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <span className="inline-flex items-center gap-1 text-[11px] font-bold text-[#52525B]">
                                                <Tag className="h-3 w-3 text-[#E68A2E]" />
                                                الوسوم:
                                            </span>
                                            {aiInsights.tags.map((tag) => (
                                                <span
                                                    key={tag}
                                                    className="rounded-full border border-[#E5E7EB] bg-[#F8F9FC] px-2.5 py-0.5 text-[11px] font-bold text-[#18181B]"
                                                >
                                                    {tag}
                                                </span>
                                            ))}
                                        </div>
                                    )}

                                    {aiInsights.missing_checklist?.length > 0 && (
                                        <div className="border-t border-[#E5E7EB] pt-2">
                                            <p className="text-[11px] font-extrabold text-[#18181B]">قائمة «كمّل الناقص»:</p>
                                            <ul className="mt-1 grid grid-cols-1 gap-1 sm:grid-cols-2">
                                                {aiInsights.missing_checklist.map((item) => (
                                                    <li key={item.key} className="flex items-center gap-1.5 text-[11px] font-semibold">
                                                        {item.done ? (
                                                            <CheckCircle2 className="h-3.5 w-3.5 shrink-0 text-[#0F766E]" />
                                                        ) : (
                                                            <AlertTriangle className="h-3.5 w-3.5 shrink-0 text-[#E68A2E]" />
                                                        )}
                                                        <span className={item.done ? 'text-[#52525B]' : 'text-[#B45309]'}>
                                                            {item.label}
                                                        </span>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    )}
                                </motion.div>
                            )}
                        </div>
                        {initialRoomMode && (
                            <div className="rounded-xl border border-[#19326A]/20 bg-[#EEF2FA]/70 px-4 py-3 text-xs font-bold text-[#19326A]">
                                وضع إضافة غرفة / سرير لسوق الغرف: حدد بيانات الوحدة وسعر الغرفة الشهري وعدد الأسرة مباشرة.
                            </div>
                        )}
                        <select
                            required
                            value={form.marketplace_id}
                            onChange={(e) => setForm({ ...form, marketplace_id: e.target.value, category_id: '' })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold"
                        >
                            <option value="">اختر السوق (عقارات، غرف، سيارات، أتيليهات...)</option>
                            {marketplaces.map((m) => (
                                <option key={m.id} value={m.id}>{m.name}</option>
                            ))}
                        </select>

                        {categories.length > 0 && (
                            <select
                                required
                                value={form.category_id}
                                onChange={(e) => {
                                    const nextCatId = e.target.value;
                                    const selectedCat = categories.find((c) => String(c.id) === String(nextCatId));
                                    const isRoomCategory = selectedCat?.slug === 'rooms';
                                    setForm((prev) => ({
                                        ...prev,
                                        category_id: nextCatId,
                                        is_room_rental: isRoomCategory ? true : prev.is_room_rental,
                                        property_type: isRoomCategory ? 'room' : prev.property_type,
                                    }));
                                }}
                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold"
                            >
                                <option value="">اختر الفئة الفرعية</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                        )}

                        <div>
                            <label htmlFor="wizard-title" className="mb-1 block text-xs font-bold text-zinc-700">
                                عنوان الإعلان <span className="text-rose-600">*</span>
                            </label>
                            <input
                                id="wizard-title"
                                type="text"
                                required
                                placeholder="مثال: شقة 3 غرف مفروشة قريبة من الخدمات"
                                value={form.title}
                                onChange={(e) => setForm({ ...form, title: e.target.value })}
                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                            />
                        </div>

                        <div className={`grid grid-cols-1 gap-3 ${b2bLive ? 'sm:grid-cols-3' : 'sm:grid-cols-2'}`}>
                            <div>
                                <label htmlFor="wizard-price" className="mb-1 block text-xs font-bold text-zinc-700">
                                    السعر الأساسي (ج.م) <span className="text-rose-600">*</span>
                                </label>
                                <input
                                    id="wizard-price"
                                    type="number"
                                    required
                                    placeholder="مثال: 15000"
                                    value={form.price}
                                    onChange={(e) => setForm({ ...form, price: e.target.value })}
                                    className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                                />
                            </div>
                            {b2bLive && (
                                <div>
                                    <label htmlFor="wizard-weekly-price" className="mb-1 block text-xs font-bold text-zinc-700">
                                        سعر أسبوعي B2B (اختياري)
                                    </label>
                                    <input
                                        id="wizard-weekly-price"
                                        type="number"
                                        placeholder="سعر أسبوعي للشركات"
                                        value={form.weekly_price}
                                        onChange={(e) => setForm({ ...form, weekly_price: e.target.value })}
                                        className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>
                            )}
                            <div>
                                <label htmlFor="wizard-price-unit" className="mb-1 block text-xs font-bold text-zinc-700">
                                    وحدة السعر
                                </label>
                                <select
                                    id="wizard-price-unit"
                                    value={form.price_unit}
                                    onChange={(e) => setForm({ ...form, price_unit: e.target.value })}
                                    className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold outline-none focus:border-[#19326A]"
                                >
                                    <option value="daily">يومي</option>
                                    <option value="weekly">أسبوعي</option>
                                    <option value="monthly">شهري</option>
                                    <option value="yearly">سنوي</option>
                                </select>
                            </div>
                        </div>

                        {initialRoomMode && (
                            <div className="grid grid-cols-1 gap-3 rounded-2xl border border-[#19326A]/20 bg-[#EEF2FA]/45 p-3.5 sm:grid-cols-3">
                                <div>
                                    <label htmlFor="wizard-s1-room-type" className="mb-1 block text-xs font-bold text-[#19326A]">
                                        نوع الغرفة
                                    </label>
                                    <select
                                        id="wizard-s1-room-type"
                                        value={form.room_type}
                                        onChange={(e) => setForm({ ...form, room_type: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs font-bold"
                                    >
                                        <option value="private_room">غرفة خاصة</option>
                                        <option value="shared_room">غرفة مشتركة</option>
                                        <option value="master_suite">غرفة ماستر بحمام خاص</option>
                                        <option value="studio_partition">بارتشن / استوديو مقسم</option>
                                    </select>
                                </div>
                                <div>
                                    <label htmlFor="wizard-s1-room-rent" className="mb-1 block text-xs font-bold text-[#19326A]">
                                        سعر الغرفة / السرير الشهري (ج.م)
                                    </label>
                                    <input
                                        id="wizard-s1-room-rent"
                                        type="number"
                                        min={1}
                                        placeholder="اتركه فارغاً لاستخدام السعر الأساسي"
                                        value={form.room_monthly_rent}
                                        onChange={(e) => setForm({ ...form, room_monthly_rent: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="wizard-s1-bed-count" className="mb-1 block text-xs font-bold text-[#19326A]">
                                        عدد الأسرة
                                    </label>
                                    <input
                                        id="wizard-s1-bed-count"
                                        type="number"
                                        min={1}
                                        max={10}
                                        value={form.bed_count}
                                        onChange={(e) => setForm({ ...form, bed_count: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs"
                                    />
                                </div>
                            </div>
                        )}
                    </div>
                )}

                {step === 2 && (
                    <div className="space-y-3">
                        <select
                            required
                            value={form.city_id}
                            onChange={(e) => setForm({ ...form, city_id: e.target.value, area_id: '' })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold"
                        >
                            <option value="">اختر المدينة</option>
                            {sortedCities.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>
                        <select
                            required
                            value={form.area_id}
                            onChange={(e) => setForm({ ...form, area_id: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold"
                        >
                            <option value="">اختر المنطقة</option>
                            {areas.map((a) => (
                                <option key={a.id} value={a.id}>{a.name}</option>
                            ))}
                        </select>
                    </div>
                )}

                {step === 3 && (
                    <div className="space-y-3">
                        <textarea
                            rows={4}
                            required
                            placeholder="اكتب وصفاً تفصيلياً للإعلان..."
                            value={form.description}
                            onChange={(e) => setForm({ ...form, description: e.target.value })}
                            className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3.5 text-sm"
                        />
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <input
                                type="number"
                                placeholder="عدد الغرف"
                                value={form.bedrooms_count}
                                onChange={(e) => setForm({ ...form, bedrooms_count: e.target.value })}
                                className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                            />
                            <input
                                type="number"
                                placeholder="عدد الحمامات"
                                value={form.bathrooms_count}
                                onChange={(e) => setForm({ ...form, bathrooms_count: e.target.value })}
                                className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                            />
                            <input
                                type="number"
                                placeholder="المساحة م²"
                                value={form.area_sqm}
                                onChange={(e) => setForm({ ...form, area_sqm: e.target.value })}
                                className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                            />
                        </div>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <select
                                value={form.finishing_type}
                                onChange={(e) => {
                                    const nextFinishing = e.target.value;
                                    const impliesFurnished = ['furnished', 'furnished_modern', 'furnished_classic'].includes(nextFinishing);
                                    setForm({
                                        ...form,
                                        finishing_type: nextFinishing,
                                        ...(impliesFurnished ? { is_furnished: true } : {}),
                                    });
                                }}
                                className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                            >
                                <option value="">التشطيب (اختياري)</option>
                                <option value="super_lux">سوبر لوكس</option>
                                <option value="lux">لوكس</option>
                                <option value="semi_finished">نصف تشطيب</option>
                                <option value="core_shell">على الطوب الأحمر</option>
                                <option value="furnished">مفروش بالكامل</option>
                                <option value="furnished_modern">مفروش مودرن</option>
                                <option value="furnished_classic">مفروش كلاسيك</option>
                            </select>
                            <input
                                type="date"
                                value={form.available_from}
                                onChange={(e) => setForm({ ...form, available_from: e.target.value })}
                                className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                            />
                        </div>

                        <div>
                            <label htmlFor="wizard-virtual-tour" className="mb-1 block text-xs font-bold text-zinc-700">
                                رابط الجولة الافتراضية 360° (اختياري)
                            </label>
                            <input
                                id="wizard-virtual-tour"
                                type="url"
                                dir="ltr"
                                placeholder="https://my.matterport.com/show/..."
                                value={form.virtual_tour_url}
                                onChange={(e) => setForm({ ...form, virtual_tour_url: e.target.value })}
                                className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                            />
                            <p className="mt-1 text-[11px] text-zinc-500">
                                يدعم روابط HTTPS التفاعلية من Matterport أو Kuula لعرض جولة 3D داخل الإعلان.
                            </p>
                        </div>

                        {dynamicFields.map((field) => {
                            const fieldKey = String(field.id ?? field.key);

                            return (
                                <div key={fieldKey}>
                                    <label htmlFor={`wizard-field-${fieldKey}`} className="mb-1 block text-xs font-bold text-zinc-700">
                                        {field.name || field.key}
                                    </label>
                                    <input
                                        id={`wizard-field-${fieldKey}`}
                                        type="text"
                                        value={fieldValues[fieldKey] || ''}
                                        onChange={(e) => setFieldValues((prev) => ({ ...prev, [fieldKey]: e.target.value }))}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs"
                                    />
                                </div>
                            );
                        })}

                        <div className="flex flex-wrap gap-4 pt-2 text-xs font-bold">
                            <label className="flex items-center gap-1.5">
                                <input type="checkbox" checked={form.is_for_expats} onChange={(e) => setForm({ ...form, is_for_expats: e.target.checked })} />
                                سكن للمغتربين
                            </label>
                            <label className="flex items-center gap-1.5">
                                <input type="checkbox" checked={form.is_for_students} onChange={(e) => setForm({ ...form, is_for_students: e.target.checked })} />
                                سكن للطلبة
                            </label>
                            <label className="flex items-center gap-1.5">
                                <input type="checkbox" checked={form.is_furnished} onChange={(e) => setForm({ ...form, is_furnished: e.target.checked })} />
                                مفروش
                            </label>
                            {b2bLive && (
                                <label className="flex items-center gap-1.5">
                                    <input type="checkbox" checked={form.is_b2b_ready} onChange={(e) => setForm({ ...form, is_b2b_ready: e.target.checked })} />
                                    جاهز للشركات B2B
                                </label>
                            )}
                            <label className="flex items-center gap-1.5">
                                <input type="checkbox" checked={form.pets_allowed} onChange={(e) => setForm({ ...form, pets_allowed: e.target.checked })} />
                                الحيوانات مسموحة
                            </label>
                            <label className="flex items-center gap-1.5">
                                <input type="checkbox" checked={form.has_parking} onChange={(e) => setForm({ ...form, has_parking: e.target.checked })} />
                                موقف سيارة
                            </label>
                            <label className="flex items-center gap-1.5 text-[#19326A]">
                                <input
                                    type="checkbox"
                                    className="accent-[#19326A]"
                                    checked={form.is_room_rental}
                                    onChange={(e) =>
                                        setForm((prev) => ({
                                            ...prev,
                                            is_room_rental: e.target.checked,
                                            property_type: e.target.checked ? 'room' : prev.property_type,
                                            bed_count:
                                                e.target.checked && Number(prev.bed_count) <= 1 && Number(prev.bedrooms_count) > 1
                                                    ? Math.min(10, Number(prev.bedrooms_count))
                                                    : prev.bed_count,
                                        }))
                                    }
                                />
                                نشر كإيجار بالغرفة / السرير (يظهر في سوق الغرف)
                            </label>
                        </div>

                        {form.is_room_rental && (
                            <motion.div
                                initial={reduceMotion ? false : { opacity: 0, y: 6 }}
                                animate={{ opacity: 1, y: 0 }}
                                transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                                className="mt-3 rounded-2xl border border-[#19326A]/20 bg-[#EEF2FA]/50 p-4"
                            >
                                <p className="text-xs font-extrabold text-[#19326A]">بيانات سوق الغرف (تُنشر تلقائياً مع الإعلان)</p>
                                <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                                    <select
                                        aria-label="نوع الغرفة"
                                        value={form.room_type}
                                        onChange={(e) => setForm({ ...form, room_type: e.target.value })}
                                        className="h-10 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs font-bold"
                                    >
                                        <option value="private_room">غرفة خاصة</option>
                                        <option value="shared_room">غرفة مشتركة</option>
                                        <option value="master_suite">غرفة ماستر بحمام خاص</option>
                                        <option value="studio_partition">بارتشن / استوديو مقسم</option>
                                    </select>
                                    <input
                                        type="number"
                                        min={1}
                                        aria-label="سعر الغرفة / السرير الشهري"
                                        placeholder="سعر الغرفة شهرياً (اختياري)"
                                        value={form.room_monthly_rent}
                                        onChange={(e) => setForm({ ...form, room_monthly_rent: e.target.value })}
                                        className="h-10 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs"
                                    />
                                    <input
                                        type="number"
                                        min={1}
                                        max={10}
                                        aria-label="عدد الأسرة"
                                        placeholder="عدد الأسرة"
                                        value={form.bed_count}
                                        onChange={(e) => setForm({ ...form, bed_count: e.target.value })}
                                        className="h-10 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs"
                                    />
                                    <select
                                        aria-label="تفضيل الساكن"
                                        value={form.gender_preference}
                                        onChange={(e) => setForm({ ...form, gender_preference: e.target.value })}
                                        className="h-10 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs font-bold"
                                    >
                                        <option value="any">مفتوح للجميع</option>
                                        <option value="male_only">شباب فقط</option>
                                        <option value="female_only">بنات فقط</option>
                                    </select>
                                    <label className="flex min-h-[40px] cursor-pointer items-center gap-2 rounded-xl border border-[#E5E7EB] bg-white px-3 py-1.5 text-xs font-bold">
                                        <input
                                            type="checkbox"
                                            checked={form.utilities_included}
                                            onChange={(e) => setForm({ ...form, utilities_included: e.target.checked })}
                                            className="h-4 w-4 shrink-0 accent-[#19326A]"
                                        />
                                        <span>شامل المرافق والإنترنت</span>
                                    </label>
                                </div>
                            </motion.div>
                        )}
                    </div>
                )}

                {step === 4 && (
                    <div className="space-y-4">
                        <label className="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-[#19326A]/40 bg-[#EEF2FA]/40 p-8 text-center focus-within:ring-2 focus-within:ring-[#19326A]">
                            <Upload className="h-8 w-8 text-[#19326A]" />
                            <span className="mt-2 text-sm font-bold text-[#19326A]">
                                اختر صور الإعلان (من 3 إلى {MAX_IMAGES_COUNT} صور)
                            </span>
                            <span className="mt-1 text-xs text-zinc-500">
                                تم اختيار {images.length} / {MAX_IMAGES_COUNT} صور — الحد الأقصى 5 ميجابايت للصورة (JPG / PNG / WebP)
                            </span>
                            <input
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                className="sr-only"
                                onChange={(e) => {
                                    const picked = Array.from(e.target.files || []);
                                    if (picked.length > 0) {
                                        const rejectedType = [];
                                        const rejectedSize = [];
                                        const validFiles = [];

                                        picked.forEach((f) => {
                                            const validMime = f.type && ALLOWED_IMAGE_MIMES.has(f.type.toLowerCase());
                                            const validExt = ALLOWED_IMAGE_EXT.test(f.name || '');
                                            if (!validMime && !validExt) {
                                                rejectedType.push(f.name);
                                                return;
                                            }
                                            if (f.size > MAX_IMAGE_BYTES) {
                                                rejectedSize.push(f.name);
                                                return;
                                            }
                                            validFiles.push(f);
                                        });

                                        const warnings = [];
                                        if (rejectedType.length > 0) {
                                            warnings.push(`تم رفض ملفات غير صالحة (يجب أن تكون صور JPG/PNG/WebP فقط): ${rejectedType.join('، ')}.`);
                                        }
                                        if (rejectedSize.length > 0) {
                                            warnings.push(`تم رفض صور يتجاوز حجمها 5 ميجابايت: ${rejectedSize.join('، ')}.`);
                                        }

                                        if (validFiles.length > 0) {
                                            const map = new Map(
                                                Array.from(images || []).map((f) => [`${f.name}-${f.size}-${f.lastModified}`, f])
                                            );
                                            validFiles.forEach((f) => {
                                                map.set(`${f.name}-${f.size}-${f.lastModified}`, f);
                                            });
                                            const merged = Array.from(map.values());
                                            const overflowed = merged.length > MAX_IMAGES_COUNT;
                                            setImages(merged.slice(0, MAX_IMAGES_COUNT));
                                            if (overflowed) {
                                                warnings.push(`الحد الأقصى ${MAX_IMAGES_COUNT} صور لكل إعلان؛ تم الاحتفاظ بأول ${MAX_IMAGES_COUNT} صور.`);
                                            }
                                        }

                                        setError(warnings.join(' '));
                                    }
                                    e.target.value = '';
                                }}
                            />
                        </label>

                        {images.length > 0 && (
                            <div className="flex flex-wrap gap-2">
                                {Array.from(images).map((file, idx) => (
                                    <span
                                        key={`${file.name}-${file.size}-${file.lastModified}-${idx}`}
                                        className="inline-flex items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-3 py-1.5 text-xs font-semibold text-[#18181B]"
                                    >
                                        <span className="max-w-[160px] truncate">{file.name}</span>
                                        <button
                                            type="button"
                                            aria-label="إزالة الصورة"
                                            onClick={() => setImages((prev) => prev.filter((_, i) => i !== idx))}
                                            className="rounded-full p-0.5 text-zinc-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        >
                                            <X className="h-3.5 w-3.5" />
                                        </button>
                                    </span>
                                ))}
                            </div>
                        )}

                        <div className="rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-4">
                            <p className="text-xs font-extrabold text-[#19326A]">قائمة فحص جودة الإعلان قبل النشر</p>
                            <ul className="mt-2.5 space-y-2 text-xs">
                                {qualityChecks.map((check) => (
                                    <li key={check.id} className="flex items-center gap-2 font-semibold">
                                        {check.passed ? (
                                            <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                                        ) : (
                                            <AlertTriangle className="h-4 w-4 shrink-0 text-[#E68A2E]" />
                                        )}
                                        <span className={check.passed ? 'text-zinc-700' : 'text-[#C9731C]'}>
                                            {check.label}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>
                )}

                <div className="flex items-center justify-between pt-4">
                    {step > 1 ? (
                        <button
                            type="button"
                            onClick={() => {
                                setError('');
                                setStep((s) => s - 1);
                            }}
                            className="inline-flex min-h-[40px] items-center gap-1 rounded-xl border border-[#E5E7EB] px-4 py-2 text-sm font-bold"
                        >
                            <ChevronRight className="h-4 w-4" />
                            السابق
                        </button>
                    ) : <span />}

                    {step < 4 ? (
                        <button
                            type="button"
                            onClick={handleNextStep}
                            className="inline-flex min-h-[40px] items-center gap-1 rounded-xl bg-[#19326A] px-5 py-2 text-sm font-bold text-white"
                        >
                            التالي
                            <ChevronLeft className="h-4 w-4" />
                        </button>
                    ) : (
                        <button
                            type="submit"
                            disabled={submitting}
                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[#E68A2E] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#C9731C] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <CheckCircle2 className="h-4 w-4" />
                            {submitting ? 'جاري النشر...' : 'نشر الإعلان'}
                        </button>
                    )}
                </div>
            </form>
        </div>
    );
}
