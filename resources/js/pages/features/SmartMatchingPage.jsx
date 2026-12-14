import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import {
    AlertCircle,
    ArrowUpLeft,
    BellRing,
    Building2,
    CalendarCheck2,
    Check,
    CheckCircle2,
    MapPin,
    RefreshCw,
    Search,
    SlidersHorizontal,
    Trash2,
    XCircle,
} from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';
import { useAuth } from '../../contexts/AuthContext';
import AdCard from '../../components/ui/AdCard';

const EXAMPLE_PROMPTS = [
    'شقة مفروشة 2 غرفة حد أقصى 12 ألف',
    'غرفة طلاب قريبة من الخدمات',
    'شقة مالك مباشر مع موقف سيارة',
];

const BEDROOM_OPTIONS = [
    { value: '', label: 'أي عدد' },
    { value: '1', label: '1+' },
    { value: '2', label: '2+' },
    { value: '3', label: '3+' },
    { value: '4', label: '4+' },
];

const INVITATION_STATUS_LABELS = {
    sent: { label: 'بانتظار ردك', tone: 'bg-[#FEF3E2] text-[#9A3412]' },
    viewed: { label: 'تمت المشاهدة', tone: 'bg-[#FEF3E2] text-[#9A3412]' },
    accepted: { label: 'مقبولة', tone: 'bg-[#ECFDF5] text-[#0F766E]' },
    declined: { label: 'معتذر عنها', tone: 'bg-zinc-100 text-zinc-600' },
};

function extractProfiles(res) {
    if (Array.isArray(res?.data)) return res.data;
    if (Array.isArray(res?.data?.data)) return res.data.data;
    return [];
}

function extractMatches(res) {
    if (Array.isArray(res?.data?.matches)) return res.data.matches;
    if (Array.isArray(res?.data)) return res.data;
    return [];
}

function extractInvitations(res) {
    if (Array.isArray(res?.data)) return res.data;
    if (Array.isArray(res?.data?.data)) return res.data.data;
    return [];
}

function formatPrice(value) {
    const num = Number(value);
    if (!Number.isFinite(num) || num <= 0) return null;
    return `${num.toLocaleString('en-US')} ج.م`;
}

function buildFallbackTitle(filters, cities) {
    const parts = [];
    const cityName = cities.find((c) => String(c.id) === String(filters.city_id))?.name;
    if (cityName) parts.push(`وحدة في ${cityName}`);
    if (filters.bedrooms_min) parts.push(`${filters.bedrooms_min}+ غرف`);
    if (filters.budget_max) parts.push(`حتى ${Number(filters.budget_max).toLocaleString('en-US')} ج.م`);
    if (filters.is_furnished) parts.push('مفروشة');
    if (filters.is_for_students) parts.push('سكن طلاب');
    if (filters.is_for_expats) parts.push('مغتربين');
    return parts.length > 0 ? parts.join(' - ').slice(0, 60) : 'طلب بحث مخصص';
}

function formatCriteriaChips(profile) {
    if (!profile) return [];
    const chips = [];
    if (profile.city?.name) chips.push(profile.city.name);
    if (profile.budget_max) {
        chips.push(`حتى ${Number(profile.budget_max).toLocaleString('en-US')} ج.م`);
    }
    if (profile.bedrooms_min) chips.push(`${profile.bedrooms_min}+ غرف`);
    if (profile.is_furnished === true) chips.push('مفروشة');
    if (profile.parking_required) chips.push('موقف سيارة');
    if (profile.direct_owner_only) chips.push('مالك مباشر');
    if (profile.is_for_students) chips.push('سكن طلاب');
    if (profile.is_for_expats) chips.push('مغتربين');
    return chips;
}

function getScoreBadgeClass(score) {
    if (score >= 80) return 'bg-[#0F766E] text-white';
    if (score >= 60) return 'bg-[#E68A2E] text-white';
    return 'bg-zinc-200 text-[#18181B]';
}

export default function SmartMatchingPage() {
    const { user } = useAuth();
    const { cities = [] } = useAppConfig();
    const shouldReduceMotion = useReducedMotion();

    const [activeTab, setActiveTab] = useState('matches');
    const [prompt, setPrompt] = useState('');
    const [cityId, setCityId] = useState('');
    const [budgetMax, setBudgetMax] = useState('');
    const [bedroomsMin, setBedroomsMin] = useState('');
    const [isFurnished, setIsFurnished] = useState(false);
    const [parkingRequired, setParkingRequired] = useState(false);
    const [directOwnerOnly, setDirectOwnerOnly] = useState(false);
    const [isForStudents, setIsForStudents] = useState(false);
    const [isForExpats, setIsForExpats] = useState(false);

    const [profiles, setProfiles] = useState([]);
    const [activeProfileId, setActiveProfileId] = useState(null);
    const [matches, setMatches] = useState([]);
    const [invitations, setInvitations] = useState([]);

    const [initialLoading, setInitialLoading] = useState(false);
    const [matchesLoading, setMatchesLoading] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [respondingId, setRespondingId] = useState(null);
    const [deletingId, setDeletingId] = useState(null);
    const [feedback, setFeedback] = useState({ type: '', text: '' });

    const latestMatchReqRef = useRef(0);

    const activeProfile = useMemo(
        () => profiles.find((p) => p.id === activeProfileId) || null,
        [profiles, activeProfileId]
    );

    const activeProfileChips = useMemo(
        () => formatCriteriaChips(activeProfile),
        [activeProfile]
    );

    const pendingInvitationsCount = useMemo(
        () => invitations.filter((inv) => inv.status === 'sent' || inv.status === 'viewed').length,
        [invitations]
    );

    const loadProfileMatches = useCallback(async (profileId) => {
        const reqId = ++latestMatchReqRef.current;

        if (!profileId) {
            setMatches([]);
            setMatchesLoading(false);
            return;
        }

        setMatchesLoading(true);
        try {
            const res = await featuresApi.getProfileMatches(profileId);
            if (latestMatchReqRef.current !== reqId) return;
            setMatches(extractMatches(res));
        } catch (err) {
            if (latestMatchReqRef.current !== reqId) return;
            setMatches([]);
            setFeedback({
                type: 'error',
                text: err?.response?.data?.message || 'تعذر تحميل نتائج التطابق لهذا الطلب.',
            });
        } finally {
            if (latestMatchReqRef.current === reqId) {
                setMatchesLoading(false);
            }
        }
    }, []);

    useEffect(() => {
        if (!user) {
            setProfiles([]);
            setActiveProfileId(null);
            setMatches([]);
            setInvitations([]);
            return;
        }

        let mounted = true;
        setInitialLoading(true);

        Promise.allSettled([featuresApi.getMatchProfiles(), featuresApi.getInvitations()])
            .then(async ([profilesRes, invitationsRes]) => {
                if (!mounted) return;

                if (invitationsRes.status === 'fulfilled') {
                    setInvitations(extractInvitations(invitationsRes.value));
                }

                if (profilesRes.status === 'fulfilled') {
                    const list = extractProfiles(profilesRes.value);
                    setProfiles(list);
                    if (list[0]?.id) {
                        setActiveProfileId(list[0].id);
                        await loadProfileMatches(list[0].id);
                    } else {
                        setActiveProfileId(null);
                        setMatches([]);
                    }
                }
            })
            .finally(() => {
                if (mounted) setInitialLoading(false);
            });

        return () => {
            mounted = false;
        };
    }, [user, loadProfileMatches]);

    const handleSelectProfile = (profileId) => {
        setActiveProfileId(profileId);
        setActiveTab('matches');
        setFeedback({ type: '', text: '' });
        loadProfileMatches(profileId);
    };

    const handleCreateProfile = async (e) => {
        e.preventDefault();

        const trimmedPrompt = prompt.trim();
        const hasManualCriteria = Boolean(
            cityId ||
                budgetMax ||
                bedroomsMin ||
                isFurnished ||
                parkingRequired ||
                directOwnerOnly ||
                isForStudents ||
                isForExpats
        );

        if (!trimmedPrompt && !hasManualCriteria) {
            setFeedback({
                type: 'error',
                text: 'اكتب مواصفات الوحدة أو اختر فلتراً واحداً على الأقل لبدء المطابقة.',
            });
            return;
        }

        if (trimmedPrompt.length > 0 && trimmedPrompt.length < 5 && !hasManualCriteria) {
            setFeedback({
                type: 'error',
                text: 'يرجى كتابة 5 أحرف على الأقل في الوصف، أو اختيار فلتر من الأسفل.',
            });
            return;
        }

        setSubmitting(true);
        setFeedback({ type: '', text: '' });

        // Guests can run instant matching search directly via public /api/search without saving alerts
        if (!user) {
            try {
                const params = { per_page: 20 };
                if (trimmedPrompt.length >= 2) params.q = trimmedPrompt;
                if (cityId) params.city_id = cityId;
                if (budgetMax) params.price_max = budgetMax;
                if (bedroomsMin) params.bedrooms_min = bedroomsMin;
                if (isFurnished) params.is_furnished = 1;
                if (parkingRequired) params.has_parking = 1;
                if (directOwnerOnly) params.direct_owner_only = 1;
                if (isForStudents) params.is_for_students = 1;
                if (isForExpats) params.is_for_expats = 1;

                const searchRes = await publicApi.search(params);
                const payload = searchRes?.data || {};
                const foundAds = Array.isArray(payload.ads) ? payload.ads : [];
                setMatches(
                    foundAds.map((ad) => ({
                        ad,
                        match_score: 85,
                        matched_reasons: ['مطابق لمعايير البحث المختارة'],
                        unmatched_reasons: [],
                    }))
                );
                setActiveTab('matches');
                setFeedback({
                    type: 'success',
                    text:
                        foundAds.length > 0
                            ? `تم العثور على ${foundAds.length} وحدة مطابقة. سجل الدخول إذا أردت حفظ الطلب واستقبال التنبيهات الفورية.`
                            : 'لا توجد وحدات متاحة مطابقة تماماً لهذه الشروط حالياً، جرب توسيع الميزانية أو تغيير الفلاتر.',
                });
            } catch (err) {
                setMatches([]);
                setFeedback({
                    type: 'error',
                    text: err?.response?.data?.message || 'تعذر تنفيذ البحث عن الوحدات المطابقة.',
                });
            } finally {
                setSubmitting(false);
            }
            return;
        }

        try {
            let parsedCriteria = {};
            if (trimmedPrompt.length >= 5) {
                const parsedRes = await featuresApi.parsePrompt(trimmedPrompt);
                parsedCriteria = parsedRes?.data?.parsed_criteria || {};
            }

            const manualFilterState = {
                city_id: cityId ? Number(cityId) : null,
                budget_max: budgetMax ? Number(budgetMax) : null,
                bedrooms_min: bedroomsMin ? Number(bedroomsMin) : null,
                is_furnished: isFurnished ? true : null,
                parking_required: parkingRequired ? true : null,
                direct_owner_only: directOwnerOnly,
                is_for_students: isForStudents,
                is_for_expats: isForExpats,
            };

            const resolvedCityId = manualFilterState.city_id ?? parsedCriteria.city_id ?? null;
            const cityOverridden =
                manualFilterState.city_id !== null &&
                String(manualFilterState.city_id) !== String(parsedCriteria.city_id ?? '');

            const resolvedBudgetMax = manualFilterState.budget_max ?? parsedCriteria.budget_max ?? null;
            const resolvedBudgetMin =
                manualFilterState.budget_max !== null &&
                parsedCriteria.budget_min != null &&
                Number(parsedCriteria.budget_min) > manualFilterState.budget_max
                    ? null
                    : (parsedCriteria.budget_min ?? null);

            const resolvedBedroomsMin = manualFilterState.bedrooms_min ?? parsedCriteria.bedrooms_min ?? null;
            const resolvedBedroomsMax =
                manualFilterState.bedrooms_min !== null ? null : (parsedCriteria.bedrooms_max ?? null);

            const payload = {
                ...parsedCriteria,
                title: trimmedPrompt
                    ? trimmedPrompt.slice(0, 60)
                    : buildFallbackTitle(manualFilterState, cities),
                city_id: resolvedCityId,
                preferred_area_ids: cityOverridden ? [] : (parsedCriteria.preferred_area_ids ?? []),
                budget_min: resolvedBudgetMin,
                budget_max: resolvedBudgetMax,
                bedrooms_min: resolvedBedroomsMin,
                bedrooms_max: resolvedBedroomsMax,
                is_furnished: isFurnished ? true : parsedCriteria.is_furnished ?? null,
                parking_required: parkingRequired ? true : parsedCriteria.parking_required ?? null,
                direct_owner_only: directOwnerOnly || Boolean(parsedCriteria.direct_owner_only),
                is_for_students: isForStudents || Boolean(parsedCriteria.is_for_students),
                is_for_expats: isForExpats || Boolean(parsedCriteria.is_for_expats),
                notify_instant: true,
            };

            const createdRes = await featuresApi.createMatchProfile(payload);
            const createdProfile = createdRes?.data;

            if (createdProfile?.id) {
                setProfiles((prev) => [createdProfile, ...prev]);
                setActiveProfileId(createdProfile.id);
                setActiveTab('matches');
                await loadProfileMatches(createdProfile.id);
                setPrompt('');
                setFeedback({
                    type: 'success',
                    text: 'تم حفظ طلب التطابق وتفعيل التنبيهات الفورية، وعرض أنسب الوحدات المتاحة.',
                });
            }
        } catch (err) {
            setFeedback({
                type: 'error',
                text: err?.response?.data?.message || 'تعذر حفظ طلب التطابق، يرجى المحاولة مرة أخرى.',
            });
        } finally {
            setSubmitting(false);
        }
    };

    const handleDeleteProfile = async (e, profileId) => {
        e.stopPropagation();
        if (deletingId) return;

        setDeletingId(profileId);
        setFeedback({ type: '', text: '' });

        try {
            await featuresApi.deleteMatchProfile(profileId);
            const remaining = profiles.filter((p) => p.id !== profileId);
            setProfiles(remaining);

            if (activeProfileId === profileId) {
                const nextId = remaining[0]?.id || null;
                setActiveProfileId(nextId);
                if (nextId) {
                    await loadProfileMatches(nextId);
                } else {
                    setMatches([]);
                }
            }
            setFeedback({ type: 'success', text: 'تم حذف ملف التطابق بنجاح.' });
        } catch (err) {
            setFeedback({
                type: 'error',
                text: err?.response?.data?.message || 'تعذر حذف ملف التطابق.',
            });
        } finally {
            setDeletingId(null);
        }
    };

    const handleRespondInvitation = async (invitationId, status) => {
        setRespondingId(invitationId);
        setFeedback({ type: '', text: '' });
        try {
            const res = await featuresApi.respondInvitation(invitationId, status);
            const updated = res?.data;
            setInvitations((prev) =>
                prev.map((inv) =>
                    inv.id === invitationId ? { ...inv, status: updated?.status || status } : inv
                )
            );
            setFeedback({
                type: 'success',
                text:
                    status === 'accepted'
                        ? 'تم قبول دعوة المعاينة بنجاح، يمكنك متابعة التفاصيل مع المعلن.'
                        : 'تم تسجيل اعتذارك عن دعوة المعاينة.',
            });
        } catch (err) {
            setFeedback({
                type: 'error',
                text: err?.response?.data?.message || 'تعذر تسجيل الرد على الدعوة.',
            });
        } finally {
            setRespondingId(null);
        }
    };

    return (
        <div className="min-h-screen bg-[#F8F9FC] pb-14">
            <section className="border-b border-[#E5E7EB] bg-white">
                <div className="flex w-full flex-col gap-5 px-4 py-6 sm:px-6 lg:flex-row lg:items-end lg:justify-between lg:px-8 2xl:px-10">
                    <div className="min-w-0">
                        <div className="inline-flex items-center gap-2 rounded-full border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-1 text-xs font-bold text-[#18181B]">
                            <BellRing className="h-3.5 w-3.5 text-[#E68A2E]" />
                            <span>المطابقة العقارية والتنبيهات الفورية</span>
                        </div>
                        <h1 className="mt-3 text-2xl font-extrabold tracking-tight text-[#18181B] sm:text-3xl">
                            ابحث بمواصفاتك الدقيقة واحفظ تنبيهاتك
                        </h1>
                        <p className="mt-1.5 max-w-2xl text-sm leading-relaxed text-[#52525B]">
                            حدد متطلباتك بالعربي أو بالفلاتر المباشرة، وسنرتب لك الوحدات المتاحة حسب نسبة التطابق مع تنبيه فوري عند نزول أي وحدة مطابقة.
                        </p>
                    </div>

                    <div className="grid w-full grid-cols-2 gap-1.5 rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-1 sm:flex sm:w-auto sm:shrink-0 sm:gap-2">
                        <button
                            type="button"
                            onClick={() => setActiveTab('matches')}
                            className={`inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl px-2.5 py-2 text-xs font-bold transition sm:px-4 sm:text-sm ${
                                activeTab === 'matches'
                                    ? 'bg-white text-[#18181B] shadow-xs'
                                    : 'text-[#52525B] hover:text-[#18181B]'
                            }`}
                        >
                            <SlidersHorizontal className="h-4 w-4 shrink-0 text-[#E68A2E]" />
                            <span className="truncate">نتائج التطابق</span>
                            <span className="rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-extrabold text-[#18181B] tabular-nums">
                                {matches.length}
                            </span>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('invitations')}
                            className={`inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl px-2.5 py-2 text-xs font-bold transition sm:px-4 sm:text-sm ${
                                activeTab === 'invitations'
                                    ? 'bg-white text-[#18181B] shadow-xs'
                                    : 'text-[#52525B] hover:text-[#18181B]'
                            }`}
                        >
                            <CalendarCheck2 className="h-4 w-4 shrink-0 text-[#0F766E]" />
                            <span className="truncate">دعوات المعاينة</span>
                            {pendingInvitationsCount > 0 && (
                                <span className="rounded-full bg-[#E68A2E] px-2 py-0.5 text-[11px] font-extrabold text-white tabular-nums">
                                    {pendingInvitationsCount}
                                </span>
                            )}
                        </button>
                    </div>
                </div>
            </section>

            <div className="w-full px-4 pt-6 sm:px-6 lg:px-8 2xl:px-10">
                {feedback.text && (
                    <div
                        className={`mb-5 flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 text-sm font-semibold ${
                            feedback.type === 'error'
                                ? 'border-rose-200 bg-rose-50 text-rose-800'
                                : 'border-emerald-200 bg-emerald-50 text-[#0F766E]'
                        }`}
                    >
                        <div className="flex items-center gap-2">
                            {feedback.type === 'error' ? (
                                <AlertCircle className="h-4 w-4 shrink-0" />
                            ) : (
                                <CheckCircle2 className="h-4 w-4 shrink-0" />
                            )}
                            <span>{feedback.text}</span>
                        </div>
                        <button
                            type="button"
                            onClick={() => setFeedback({ type: '', text: '' })}
                            className="inline-flex min-h-[40px] min-w-[40px] shrink-0 items-center justify-center rounded-lg px-2.5 text-xs font-bold opacity-80 hover:opacity-100"
                        >
                            إغلاق
                        </button>
                    </div>
                )}

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <aside className="min-w-0 space-y-5 lg:col-span-4">
                        <form
                            onSubmit={handleCreateProfile}
                            className="rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-xs"
                        >
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-base font-extrabold text-[#18181B]">
                                    طلب تطابق جديد
                                </h2>
                                {user ? (
                                    <span className="text-[11px] font-bold text-[#0F766E]">
                                        تنبيه فوري مفعل
                                    </span>
                                ) : (
                                    <span className="text-[11px] font-semibold text-zinc-500">
                                        التنبيهات بعد تسجيل الدخول
                                    </span>
                                )}
                            </div>

                            <div className="mt-4">
                                <label
                                    htmlFor="matching-prompt"
                                    className="block text-xs font-bold text-[#52525B]"
                                >
                                    صف ما تبحث عنه (اختياري مع الفلاتر)
                                </label>
                                <textarea
                                    id="matching-prompt"
                                    rows={3}
                                    maxLength={500}
                                    value={prompt}
                                    onChange={(e) => setPrompt(e.target.value)}
                                    placeholder="مثال: شقة مفروشة 2 غرفة في القاهرة الجديدة بحد أقصى 15 ألف مع جراج..."
                                    className="mt-1.5 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-sm text-[#18181B] placeholder:text-zinc-400 focus:border-[#E68A2E] focus:bg-white focus:outline-none"
                                />

                                <div className="mt-2 flex flex-wrap gap-1.5">
                                    {EXAMPLE_PROMPTS.map((example) => (
                                        <button
                                            key={example}
                                            type="button"
                                            onClick={() => setPrompt(example)}
                                            className="inline-flex min-h-[40px] items-center rounded-lg border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-1.5 text-[11px] font-semibold text-[#52525B] transition hover:border-[#E68A2E] hover:text-[#18181B]"
                                        >
                                            {example}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="mt-4 grid grid-cols-1 gap-3 border-t border-[#E5E7EB] pt-4 sm:grid-cols-2 lg:grid-cols-1">
                                <div>
                                    <label
                                        htmlFor="matching-city"
                                        className="block text-xs font-bold text-[#52525B]"
                                    >
                                        المحافظة
                                    </label>
                                    <select
                                        id="matching-city"
                                        value={cityId}
                                        onChange={(e) => setCityId(e.target.value)}
                                        className="mt-1.5 min-h-[44px] w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm font-semibold text-[#18181B] focus:border-[#E68A2E] focus:outline-none"
                                    >
                                        <option value="">كل المحافظات</option>
                                        {cities.map((city) => (
                                            <option key={city.id} value={city.id}>
                                                {city.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label
                                        htmlFor="matching-budget"
                                        className="block text-xs font-bold text-[#52525B]"
                                    >
                                        الحد الأقصى للميزانية (ج.م / شهر)
                                    </label>
                                    <input
                                        id="matching-budget"
                                        type="number"
                                        min="0"
                                        step="500"
                                        value={budgetMax}
                                        onChange={(e) => setBudgetMax(e.target.value)}
                                        placeholder="مثال: 15000"
                                        className="mt-1.5 min-h-[44px] w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm font-semibold text-[#18181B] tabular-nums placeholder:text-zinc-400 focus:border-[#E68A2E] focus:outline-none"
                                    />
                                </div>
                            </div>

                            <div className="mt-3">
                                <span className="block text-xs font-bold text-[#52525B]">
                                    عدد الغرف المطلوب
                                </span>
                                <div className="mt-1.5 grid grid-cols-5 gap-1.5">
                                    {BEDROOM_OPTIONS.map((opt) => (
                                        <button
                                            key={opt.label}
                                            type="button"
                                            onClick={() => setBedroomsMin(opt.value)}
                                            className={`min-h-[40px] rounded-xl border text-xs font-bold tabular-nums transition ${
                                                bedroomsMin === opt.value
                                                    ? 'border-[#18181B] bg-[#18181B] text-white'
                                                    : 'border-[#E5E7EB] bg-[#F8F9FC] text-[#52525B] hover:border-zinc-300'
                                            }`}
                                        >
                                            {opt.label}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="mt-4">
                                <span className="block text-xs font-bold text-[#52525B]">
                                    شروط إضافية
                                </span>
                                <div className="mt-1.5 flex flex-wrap gap-2">
                                    {[
                                        { label: 'مفروشة', checked: isFurnished, toggle: () => setIsFurnished((v) => !v) },
                                        { label: 'موقف سيارة', checked: parkingRequired, toggle: () => setParkingRequired((v) => !v) },
                                        { label: 'مالك مباشر فقط', checked: directOwnerOnly, toggle: () => setDirectOwnerOnly((v) => !v) },
                                        { label: 'سكن طلاب', checked: isForStudents, toggle: () => setIsForStudents((v) => !v) },
                                        { label: 'مغتربين', checked: isForExpats, toggle: () => setIsForExpats((v) => !v) },
                                    ].map((item) => (
                                        <button
                                            key={item.label}
                                            type="button"
                                            onClick={item.toggle}
                                            className={`inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-bold transition ${
                                                item.checked
                                                    ? 'border-[#0F766E] bg-[#ECFDF5] text-[#0F766E]'
                                                    : 'border-[#E5E7EB] bg-white text-[#52525B] hover:border-zinc-300'
                                            }`}
                                        >
                                            {item.checked && <Check className="h-3.5 w-3.5" />}
                                            <span>{item.label}</span>
                                        </button>
                                    ))}
                                </div>
                            </div>

                            {user ? (
                                <button
                                    type="submit"
                                    disabled={submitting}
                                    className="mt-5 inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-xl bg-[#E68A2E] px-5 text-sm font-extrabold text-white shadow-xs transition hover:bg-[#C9731C] disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <Search className="h-4 w-4" />
                                    <span>{submitting ? 'جاري تحليل وحفظ الطلب...' : 'حفظ الطلب وعرض النتائج'}</span>
                                </button>
                            ) : (
                                <div className="mt-5 space-y-2.5">
                                    <button
                                        type="submit"
                                        disabled={submitting}
                                        className="inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-xl bg-[#19326A] px-5 text-sm font-extrabold text-white shadow-xs transition hover:bg-[#122550] disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <Search className="h-4 w-4" />
                                        <span>{submitting ? 'جاري البحث عن المطابقات...' : 'ابحث عن الوحدات المطابقة الآن'}</span>
                                    </button>
                                    <div className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-center">
                                        <p className="text-xs font-semibold text-[#52525B]">
                                            لحفظ طلبك واستقبال التنبيهات الفورية عند نشر وحدات جديدة:
                                        </p>
                                        <Link
                                            to="/login"
                                            className="mt-2 inline-flex min-h-[40px] w-full items-center justify-center gap-1.5 rounded-xl bg-[#E68A2E] px-4 text-xs font-extrabold text-white transition hover:bg-[#C9731C]"
                                        >
                                            <span>تسجيل الدخول لحفظ الطلب والتنبيهات</span>
                                            <ArrowUpLeft className="h-4 w-4" />
                                        </Link>
                                    </div>
                                </div>
                            )}
                        </form>

                        {user && (
                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-xs">
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="text-sm font-extrabold text-[#18181B]">
                                        ملفات التطابق المحفوظة
                                    </h2>
                                    <span className="rounded-md bg-[#F4F4F5] px-2 py-0.5 text-xs font-bold text-[#52525B] tabular-nums">
                                        {profiles.length}
                                    </span>
                                </div>

                                {initialLoading ? (
                                    <div className="mt-3 space-y-2.5">
                                        {[1, 2].map((i) => (
                                            <div key={i} className="h-16 animate-pulse rounded-xl bg-zinc-100 motion-reduce:animate-none" />
                                        ))}
                                    </div>
                                ) : profiles.length === 0 ? (
                                    <p className="mt-3 rounded-xl bg-[#F8F9FC] p-3 text-xs leading-relaxed text-[#52525B]">
                                        لا توجد ملفات تطابق محفوظة حتى الآن. أنشئ طلبك الأول من النموذج بالأعلى.
                                    </p>
                                ) : (
                                    <div className="mt-3 space-y-2.5">
                                        {profiles.map((profile) => {
                                            const isActive = profile.id === activeProfileId;
                                            const chips = formatCriteriaChips(profile);
                                            return (
                                                <div
                                                    key={profile.id}
                                                    onClick={() => handleSelectProfile(profile.id)}
                                                    role="button"
                                                    tabIndex={0}
                                                    onKeyDown={(e) => {
                                                        if (e.key === 'Enter' || e.key === ' ') {
                                                            e.preventDefault();
                                                            handleSelectProfile(profile.id);
                                                        }
                                                    }}
                                                    className={`group cursor-pointer rounded-xl border p-3 transition ${
                                                        isActive
                                                            ? 'border-[#E68A2E] border-s-4 border-s-[#E68A2E] bg-[#FFFBF5]'
                                                            : 'border-[#E5E7EB] bg-white hover:border-zinc-300'
                                                    }`}
                                                >
                                                    <div className="flex items-start justify-between gap-2">
                                                        <p className="line-clamp-2 text-xs font-extrabold text-[#18181B]">
                                                            {profile.title || 'طلب تطابق عقاري'}
                                                        </p>
                                                        <button
                                                            type="button"
                                                            onClick={(e) => handleDeleteProfile(e, profile.id)}
                                                            disabled={deletingId === profile.id}
                                                            aria-label="حذف ملف التطابق"
                                                            className="inline-flex min-h-[40px] min-w-[40px] shrink-0 items-center justify-center rounded-lg text-zinc-400 transition hover:bg-rose-50 hover:text-rose-600"
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                        </button>
                                                    </div>

                                                    {chips.length > 0 && (
                                                        <div className="mt-2 flex flex-wrap gap-1">
                                                            {chips.slice(0, 4).map((chip) => (
                                                                <span
                                                                    key={chip}
                                                                    className="rounded-md bg-[#F4F4F5] px-2 py-0.5 text-[11px] font-semibold text-[#52525B]"
                                                                >
                                                                    {chip}
                                                                </span>
                                                            ))}
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>
                        )}
                    </aside>

                    <main className="min-w-0 lg:col-span-8">
                        {activeTab === 'matches' ? (
                            <div className="space-y-5">
                                {activeProfile && (
                                    <div className="flex flex-col gap-3 rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between">
                                        <div className="min-w-0">
                                            <p className="text-[11px] font-bold text-[#52525B]">
                                                النتائج المطابقة لطلبك الحالي
                                            </p>
                                            <h2 className="truncate text-base font-extrabold text-[#18181B]">
                                                {activeProfile.title}
                                            </h2>
                                            {activeProfileChips.length > 0 && (
                                                <div className="mt-2 flex flex-wrap gap-1.5">
                                                    {activeProfileChips.map((chip) => (
                                                        <span
                                                            key={chip}
                                                            className="rounded-lg bg-[#F8F9FC] px-2.5 py-1 text-xs font-semibold text-[#52525B]"
                                                        >
                                                            {chip}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </div>

                                        <button
                                            type="button"
                                            onClick={() => loadProfileMatches(activeProfile.id)}
                                            disabled={matchesLoading}
                                            className="inline-flex min-h-[40px] shrink-0 items-center justify-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-3.5 text-xs font-bold text-[#18181B] transition hover:border-zinc-300"
                                        >
                                            <RefreshCw className={`h-3.5 w-3.5 ${matchesLoading ? 'animate-spin motion-reduce:animate-none' : ''}`} />
                                            <span>تحديث النتائج</span>
                                        </button>
                                    </div>
                                )}

                                {matchesLoading || initialLoading ? (
                                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                        {[1, 2, 3, 4].map((skeleton) => (
                                            <div
                                                key={skeleton}
                                                className="h-96 animate-pulse rounded-2xl border border-[#E5E7EB] bg-white p-4 motion-reduce:animate-none"
                                            >
                                                <div className="h-44 rounded-xl bg-zinc-100" />
                                                <div className="mt-4 h-4 w-2/3 rounded bg-zinc-100" />
                                                <div className="mt-2 h-3 w-1/2 rounded bg-zinc-100" />
                                                <div className="mt-6 h-10 rounded-xl bg-zinc-100" />
                                            </div>
                                        ))}
                                    </div>
                                ) : matches.length === 0 ? (
                                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-10 text-center shadow-xs">
                                        <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#F8F9FC] text-[#E68A2E]">
                                            <Building2 className="h-6 w-6" />
                                        </div>
                                        <h3 className="mt-4 text-lg font-extrabold text-[#18181B]">
                                            {activeProfile
                                                ? 'لا توجد وحدات متاحة مطابقة تماماً حالياً'
                                                : 'ابدأ بإنشاء ملف تطابق لعرض أنسب الوحدات'}
                                        </h3>
                                        <p className="mx-auto mt-1.5 max-w-md text-sm text-[#52525B]">
                                            {activeProfile
                                                ? 'سيصلك تنبيه فوري بمجرد نشر وحدة جديدة تطابق شروطك، أو يمكنك توسيع الميزانية والبحث في كل الوحدات.'
                                                : 'اختر المحافظة والميزانية أو اكتب مواصفاتك في القائمة الجانبية لترتيب أفضل الوحدات المتاحة فوراً.'}
                                        </p>
                                        <Link
                                            to="/search"
                                            className="mt-5 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-5 text-sm font-bold text-[#18181B] transition hover:border-[#E68A2E]"
                                        >
                                            <span>تصفح كل الوحدات المتاحة</span>
                                            <ArrowUpLeft className="h-4 w-4" />
                                        </Link>
                                    </div>
                                ) : (
                                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                        {matches.map((item, idx) => {
                                            const ad = item?.ad ?? (item?.id ? item : null);
                                            if (!ad) return null;

                                            const score = Number(item?.match_score ?? 0);
                                            const matchedReasons = Array.isArray(item?.matched_reasons)
                                                ? item.matched_reasons.slice(0, 3)
                                                : [];
                                            const unmatchedReasons = Array.isArray(item?.unmatched_reasons)
                                                ? item.unmatched_reasons.slice(0, 1)
                                                : [];

                                            return (
                                                <motion.div
                                                    key={ad.id || idx}
                                                    initial={shouldReduceMotion ? false : { opacity: 0, y: 12 }}
                                                    animate={{ opacity: 1, y: 0 }}
                                                    transition={{
                                                        duration: 0.28,
                                                        delay: shouldReduceMotion ? 0 : Math.min(idx, 6) * 0.04,
                                                        ease: [0.22, 1, 0.36, 1],
                                                    }}
                                                    className="flex flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-xs"
                                                >
                                                    <div className="flex items-center justify-between gap-3 border-b border-[#E5E7EB] bg-[#F8F9FC] px-4 py-2.5">
                                                        <span
                                                            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-extrabold tabular-nums ${getScoreBadgeClass(score)}`}
                                                        >
                                                            تطابق {score}%
                                                        </span>
                                                        <div className="h-1.5 flex-1 overflow-hidden rounded-full bg-zinc-200">
                                                            <div
                                                                className={`h-full rounded-full ${score >= 80 ? 'bg-[#0F766E]' : 'bg-[#E68A2E]'}`}
                                                                style={{ width: `${Math.min(100, Math.max(8, score))}%` }}
                                                            />
                                                        </div>
                                                    </div>

                                                    <div className="flex-1 p-2">
                                                        <AdCard ad={ad} index={idx} />
                                                    </div>

                                                    {(matchedReasons.length > 0 || unmatchedReasons.length > 0) && (
                                                        <div className="space-y-1.5 border-t border-[#E5E7EB] bg-[#F8F9FC] px-4 py-3">
                                                            {matchedReasons.map((reason) => (
                                                                <div
                                                                    key={reason}
                                                                    className="flex items-center gap-1.5 text-xs font-semibold text-[#0F766E]"
                                                                >
                                                                    <CheckCircle2 className="h-3.5 w-3.5 shrink-0" />
                                                                    <span className="truncate">{reason}</span>
                                                                </div>
                                                            ))}
                                                            {unmatchedReasons.map((reason) => (
                                                                <div
                                                                    key={reason}
                                                                    className="flex items-center gap-1.5 text-xs font-medium text-[#52525B]"
                                                                >
                                                                    <XCircle className="h-3.5 w-3.5 shrink-0 text-zinc-400" />
                                                                    <span className="truncate">{reason}</span>
                                                                </div>
                                                            ))}
                                                        </div>
                                                    )}
                                                </motion.div>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>
                        ) : (
                            <div className="space-y-4">
                                {invitations.length === 0 ? (
                                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-10 text-center shadow-xs">
                                        <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#F8F9FC] text-[#0F766E]">
                                            <CalendarCheck2 className="h-6 w-6" />
                                        </div>
                                        <h3 className="mt-4 text-lg font-extrabold text-[#18181B]">
                                            لا توجد دعوات معاينة حالياً
                                        </h3>
                                        <p className="mx-auto mt-1.5 max-w-md text-sm text-[#52525B]">
                                            عندما يطابق ملفك وحدة مناسبة، يمكن للمالك إرسال دعوة معاينة مباشرة لك هنا.
                                        </p>
                                    </div>
                                ) : (
                                    invitations.map((inv) => {
                                        const statusMeta =
                                            INVITATION_STATUS_LABELS[inv.status] || INVITATION_STATUS_LABELS.sent;
                                        const canRespond = inv.status === 'sent' || inv.status === 'viewed';
                                        const locationText = [inv.ad?.area?.city?.name, inv.ad?.area?.name]
                                            .filter(Boolean)
                                            .join(' - ');
                                        const formattedPrice = formatPrice(inv.ad?.price);

                                        return (
                                            <div
                                                key={inv.id}
                                                className="rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-xs"
                                            >
                                                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                                    <div className="min-w-0">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <span
                                                                className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${statusMeta.tone}`}
                                                            >
                                                                {statusMeta.label}
                                                            </span>
                                                            <span className="rounded-full bg-[#F8F9FC] px-2.5 py-0.5 text-xs font-extrabold text-[#18181B] tabular-nums">
                                                                تطابق {inv.match_score ?? 0}%
                                                            </span>
                                                        </div>

                                                        <h3 className="mt-2 text-base font-extrabold text-[#18181B]">
                                                            {inv.ad?.title || 'دعوة معاينة وحدة'}
                                                        </h3>

                                                        <div className="mt-1 flex flex-wrap items-center gap-3 text-xs text-[#52525B]">
                                                            {locationText && (
                                                                <span className="inline-flex items-center gap-1">
                                                                    <MapPin className="h-3.5 w-3.5 text-[#E68A2E]" />
                                                                    <span>{locationText}</span>
                                                                </span>
                                                            )}
                                                            {formattedPrice && (
                                                                <span className="font-bold text-[#18181B] tabular-nums">
                                                                    {formattedPrice}
                                                                </span>
                                                            )}
                                                        </div>

                                                        {inv.message && (
                                                            <p className="mt-3 rounded-xl bg-[#F8F9FC] p-3 text-xs leading-relaxed text-[#52525B]">
                                                                {inv.message}
                                                            </p>
                                                        )}
                                                    </div>

                                                    <div className="flex shrink-0 flex-wrap items-center gap-2">
                                                        {inv.ad?.id && (
                                                            <Link
                                                                to={`/ads/${inv.ad.id}`}
                                                                className="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-[#E5E7EB] bg-white px-3.5 text-xs font-bold text-[#18181B] transition hover:border-zinc-300"
                                                            >
                                                                عرض الوحدة
                                                            </Link>
                                                        )}
                                                        {canRespond && (
                                                            <>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleRespondInvitation(inv.id, 'accepted')}
                                                                    disabled={respondingId === inv.id}
                                                                    className="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-[#0F766E] px-4 text-xs font-bold text-white transition hover:bg-[#0D5F59] disabled:opacity-60"
                                                                >
                                                                    قبول المعاينة
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleRespondInvitation(inv.id, 'declined')}
                                                                    disabled={respondingId === inv.id}
                                                                    className="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-xs font-bold text-[#52525B] transition hover:bg-zinc-200 disabled:opacity-60"
                                                                >
                                                                    اعتذار
                                                                </button>
                                                            </>
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    })
                                )}
                            </div>
                        )}
                    </main>
                </div>
            </div>
        </div>
    );
}
