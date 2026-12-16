import React, { useEffect, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { ArrowLeft, MapPin, RotateCcw, Search, Sparkles } from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAppConfig } from '../../contexts/AppContext';
import { useAuth } from '../../contexts/AuthContext';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';
import Pagination from '../../components/ui/Pagination';

export default function SearchPage() {
    const [searchParams, setSearchParams] = useSearchParams();
    const navigate = useNavigate();
    const { cities, marketplaces } = useAppConfig();
    const { user } = useAuth();

    const [q, setQ] = useState(searchParams.get('q') || '');
    const [cityId, setCityId] = useState(searchParams.get('city_id') || '');
    const [areaId, setAreaId] = useState(searchParams.get('area_id') || '');
    const [areas, setAreas] = useState([]);
    const [areasLoading, setAreasLoading] = useState(false);
    const [marketplaceId, setMarketplaceId] = useState(searchParams.get('marketplace_id') || '');
    const [priceMin, setPriceMin] = useState(searchParams.get('price_min') || '');
    const [priceMax, setPriceMax] = useState(searchParams.get('price_max') || '');
    const [priceUnit, setPriceUnit] = useState(searchParams.get('price_unit') || '');
    const [bedrooms, setBedrooms] = useState(searchParams.get('bedrooms') || '');
    const [finishingType, setFinishingType] = useState(searchParams.get('finishing_type') || '');
    const [moveInDate, setMoveInDate] = useState(searchParams.get('move_in_date') || '');
    const [rentalDurationMonths, setRentalDurationMonths] = useState(
        searchParams.get('rental_duration_months') || searchParams.get('min_rental_months') || ''
    );
    const [isForExpats, setIsForExpats] = useState(searchParams.get('is_for_expats') === '1');
    const [isForStudents, setIsForStudents] = useState(searchParams.get('is_for_students') === '1');
    const [isFurnished, setIsFurnished] = useState(searchParams.get('is_furnished') === '1');
    const [directOwnerOnly, setDirectOwnerOnly] = useState(searchParams.get('direct_owner_only') === '1');
    const [petsAllowed, setPetsAllowed] = useState(searchParams.get('pets_allowed') === '1');
    const [hasParking, setHasParking] = useState(searchParams.get('has_parking') === '1');
    const [page, setPage] = useState(Number(searchParams.get('page') || 1));

    const [ads, setAds] = useState([]);
    const [meta, setMeta] = useState(null);
    const [suggestedMarketplace, setSuggestedMarketplace] = useState(null);
    const [detectedCity, setDetectedCity] = useState(null);
    const [loading, setLoading] = useState(true);
    const [savedMsg, setSavedMsg] = useState('');

    // Sync state when navigating here with new URL query params
    useEffect(() => {
        setQ(searchParams.get('q') || '');
        setCityId(searchParams.get('city_id') || '');
        setAreaId(searchParams.get('area_id') || '');
        setMarketplaceId(searchParams.get('marketplace_id') || '');
        setPriceMin(searchParams.get('price_min') || '');
        setPriceMax(searchParams.get('price_max') || '');
        setPriceUnit(searchParams.get('price_unit') || '');
        setBedrooms(searchParams.get('bedrooms') || '');
        setFinishingType(searchParams.get('finishing_type') || '');
        setMoveInDate(searchParams.get('move_in_date') || '');
        setRentalDurationMonths(
            searchParams.get('rental_duration_months') || searchParams.get('min_rental_months') || ''
        );
        setIsForExpats(searchParams.get('is_for_expats') === '1');
        setIsForStudents(searchParams.get('is_for_students') === '1');
        setIsFurnished(searchParams.get('is_furnished') === '1');
        setDirectOwnerOnly(searchParams.get('direct_owner_only') === '1');
        setPetsAllowed(searchParams.get('pets_allowed') === '1');
        setHasParking(searchParams.get('has_parking') === '1');
        setPage(Number(searchParams.get('page') || 1));
    }, [searchParams]);

    // Load areas dynamically when selected city changes
    useEffect(() => {
        if (!cityId) {
            setAreas([]);
            setAreaId('');
            setAreasLoading(false);
            return undefined;
        }

        let mounted = true;
        setAreasLoading(true);
        publicApi
            .getAreas(cityId)
            .then((res) => {
                if (!mounted) return;
                const list = Array.isArray(res?.data) ? res.data : [];
                setAreas(list);
            })
            .catch(() => {
                if (mounted) setAreas([]);
            })
            .finally(() => {
                if (mounted) setAreasLoading(false);
            });

        return () => {
            mounted = false;
        };
    }, [cityId]);

    const hasInvalidPriceRange = Boolean(
        priceMin !== '' && priceMax !== '' && Number(priceMin) > Number(priceMax)
    );

    // Debounced API fetch to avoid flooding backend on keystrokes
    useEffect(() => {
        if (hasInvalidPriceRange) {
            setAds([]);
            setMeta(null);
            setLoading(false);
            return undefined;
        }

        let mounted = true;
        const timer = setTimeout(() => {
            setLoading(true);
            const params = { page };
            const trimmedQ = q.trim();
            if (trimmedQ.length >= 2) params.q = trimmedQ;
            if (cityId) params.city_id = cityId;
            if (areaId) params.area_id = areaId;
            if (marketplaceId) params.marketplace_id = marketplaceId;
            if (priceMin) params.price_min = priceMin;
            if (priceMax) params.price_max = priceMax;
            if (priceUnit) params.price_unit = priceUnit;
            if (bedrooms) params.bedrooms = bedrooms;
            if (finishingType) params.finishing_type = finishingType;
            if (moveInDate) params.move_in_date = moveInDate;
            if (rentalDurationMonths) params.rental_duration_months = rentalDurationMonths;
            if (isForExpats) params.is_for_expats = 1;
            if (isForStudents) params.is_for_students = 1;
            if (isFurnished) params.is_furnished = 1;
            if (directOwnerOnly) params.direct_owner_only = 1;
            if (petsAllowed) params.pets_allowed = 1;
            if (hasParking) params.has_parking = 1;

            publicApi
                .search(params)
                .then((res) => {
                    if (!mounted) return;
                    const payload = res?.data || {};
                    const list = Array.isArray(payload.ads)
                        ? payload.ads
                        : Array.isArray(res?.data)
                          ? res.data
                          : [];
                    setAds(list);
                    setMeta(payload.meta || res?.meta || null);
                    setSuggestedMarketplace(payload.suggested_marketplace || null);
                    setDetectedCity(payload.detected_city || null);
                })
                .catch(() => {
                    if (!mounted) return;
                    setAds([]);
                    setMeta(null);
                })
                .finally(() => {
                    if (mounted) setLoading(false);
                });
        }, 250);

        return () => {
            mounted = false;
            clearTimeout(timer);
        };
    }, [q, cityId, areaId, marketplaceId, priceMin, priceMax, priceUnit, bedrooms, finishingType, moveInDate, rentalDurationMonths, isForExpats, isForStudents, isFurnished, directOwnerOnly, petsAllowed, hasParking, page]);

    const handleSubmit = (e) => {
        e.preventDefault();
        setPage(1);
        const next = {};
        if (q.trim()) next.q = q.trim();
        if (cityId) next.city_id = cityId;
        if (areaId) next.area_id = areaId;
        if (marketplaceId) next.marketplace_id = marketplaceId;
        if (priceMin) next.price_min = priceMin;
        if (priceMax) next.price_max = priceMax;
        if (priceUnit) next.price_unit = priceUnit;
        if (bedrooms) next.bedrooms = bedrooms;
        if (finishingType) next.finishing_type = finishingType;
        if (moveInDate) next.move_in_date = moveInDate;
        if (rentalDurationMonths) next.rental_duration_months = rentalDurationMonths;
        if (isForExpats) next.is_for_expats = '1';
        if (isForStudents) next.is_for_students = '1';
        if (isFurnished) next.is_furnished = '1';
        if (directOwnerOnly) next.direct_owner_only = '1';
        if (petsAllowed) next.pets_allowed = '1';
        if (hasParking) next.has_parking = '1';
        setSearchParams(next);
    };

    const resetSearch = () => {
        setQ('');
        setCityId('');
        setAreaId('');
        setAreas([]);
        setMarketplaceId('');
        setPriceMin('');
        setPriceMax('');
        setPriceUnit('');
        setBedrooms('');
        setFinishingType('');
        setMoveInDate('');
        setRentalDurationMonths('');
        setIsForExpats(false);
        setIsForStudents(false);
        setIsFurnished(false);
        setDirectOwnerOnly(false);
        setPetsAllowed(false);
        setHasParking(false);
        setPage(1);
        setSearchParams({});
    };

    const saveAsMatchProfile = async () => {
        if (!user) {
            navigate('/login');
            return;
        }
        try {
            await featuresApi.createMatchProfile({
                title: q.trim() || 'تنبيه بحث ذكي مخصص',
                city_id: cityId ? Number(cityId) : null,
                area_id: areaId ? Number(areaId) : null,
                budget_min: priceMin ? Number(priceMin) : null,
                budget_max: priceMax ? Number(priceMax) : null,
                bedrooms: bedrooms ? Number(bedrooms) : null,
                finishing_type: finishingType || null,
                move_in_date: moveInDate || null,
                rental_duration_months: rentalDurationMonths ? Number(rentalDurationMonths) : null,
                pets_allowed: petsAllowed,
                has_parking: hasParking,
                instant_alerts: true,
            });
            setSavedMsg('تم حفظ البحث كملف تطابق ذكي مع تفعيل التنبيهات الفورية.');
        } catch {
            setSavedMsg('تعذر حفظ ملف التطابق.');
        }
    };

    return (
        <div className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
            <form onSubmit={handleSubmit} className="space-y-4 rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-xs">
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-6 lg:grid-cols-12">
                    <input
                        type="text"
                        value={q}
                        onChange={(e) => {
                            setQ(e.target.value);
                            setPage(1);
                        }}
                        placeholder="ابحث بالكلمات المفتاحية أو المنطقة..."
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A] sm:col-span-6 lg:col-span-4"
                    />
                    <select
                        value={marketplaceId}
                        onChange={(e) => {
                            setMarketplaceId(e.target.value);
                            setPage(1);
                        }}
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold outline-none sm:col-span-3 lg:col-span-4"
                    >
                        <option value="">كل الأسواق</option>
                        {marketplaces.map((m) => (
                            <option key={m.id} value={m.id}>{m.name}</option>
                        ))}
                    </select>
                    <select
                        value={cityId}
                        onChange={(e) => {
                            setCityId(e.target.value);
                            setAreaId('');
                            setPage(1);
                        }}
                        aria-label="المحافظة"
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold outline-none sm:col-span-3 lg:col-span-4"
                    >
                        <option value="">كل المدن</option>
                        {cities.map((c) => (
                            <option key={c.id} value={c.id}>{c.name}</option>
                        ))}
                    </select>
                    <select
                        value={areaId}
                        disabled={!cityId || areasLoading}
                        onChange={(e) => {
                            setAreaId(e.target.value);
                            setPage(1);
                        }}
                        aria-label="المنطقة"
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold outline-none disabled:cursor-not-allowed disabled:opacity-60 sm:col-span-2 lg:col-span-4"
                    >
                        <option value="">
                            {!cityId ? 'اختر المحافظة أولاً' : areasLoading ? 'جاري التحميل...' : 'كل المناطق'}
                        </option>
                        {areas.map((area) => (
                            <option key={area.id} value={area.id}>{area.name}</option>
                        ))}
                    </select>
                    <input
                        type="number"
                        value={priceMin}
                        onChange={(e) => {
                            setPriceMin(e.target.value);
                            setPage(1);
                        }}
                        placeholder="السعر من"
                        className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none sm:col-span-2 lg:col-span-3"
                    />
                    <input
                        type="number"
                        value={priceMax}
                        onChange={(e) => {
                            setPriceMax(e.target.value);
                            setPage(1);
                        }}
                        placeholder="السعر إلى"
                        className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none sm:col-span-2 lg:col-span-3"
                    />
                    <button
                        type="submit"
                        aria-label="بحث"
                        className="flex h-11 items-center justify-center gap-1.5 rounded-xl bg-[#19326A] px-4 text-sm font-bold text-white transition hover:bg-[#122550] sm:col-span-6 lg:col-span-2"
                    >
                        <Search className="h-4 w-4" />
                        <span>بحث</span>
                    </button>
                </div>

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-4 2xl:grid-cols-8">
                    <select
                        value={priceUnit}
                        onChange={(e) => {
                            setPriceUnit(e.target.value);
                            setPage(1);
                        }}
                        aria-label="وحدة السعر"
                        className="h-10 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold"
                    >
                        <option value="">كل وحدات السعر (مقارنة شهرية)</option>
                        <option value="monthly">إيجار شهري فقط</option>
                        <option value="daily">إيجار يومي فقط</option>
                        <option value="weekly">إيجار أسبوعي فقط</option>
                        <option value="yearly">إيجار سنوي فقط</option>
                    </select>
                    <select
                        value={rentalDurationMonths}
                        onChange={(e) => {
                            setRentalDurationMonths(e.target.value);
                            setPage(1);
                        }}
                        aria-label="مدة العقد"
                        className="h-10 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold"
                    >
                        <option value="">أي مدة عقد</option>
                        <option value="1">شهري / مرن (شهر فأكثر)</option>
                        <option value="3">3 شهور فأكثر</option>
                        <option value="6">6 شهور فأكثر</option>
                        <option value="12">سنة فأكثر</option>
                    </select>
                    <select
                        value={bedrooms}
                        onChange={(e) => {
                            setBedrooms(e.target.value);
                            setPage(1);
                        }}
                        className="h-10 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold"
                    >
                        <option value="">عدد الغرف</option>
                        <option value="1">1 غرفة</option>
                        <option value="2">2 غرف</option>
                        <option value="3">3 غرف</option>
                        <option value="4">+4 غرف</option>
                    </select>
                    <select
                        value={finishingType}
                        onChange={(e) => {
                            setFinishingType(e.target.value);
                            setPage(1);
                        }}
                        className="h-10 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold"
                    >
                        <option value="">التشطيب</option>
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
                        aria-label="تاريخ الانتقال"
                        title="تاريخ الانتقال"
                        value={moveInDate}
                        onChange={(e) => {
                            setMoveInDate(e.target.value);
                            setPage(1);
                        }}
                        className="h-10 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs"
                    />
                    <label className="flex cursor-pointer items-center gap-2 rounded-xl bg-[#F8F9FC] px-3 py-2 text-xs font-bold">
                        <input
                            type="checkbox"
                            checked={isForExpats}
                            onChange={(e) => {
                                setIsForExpats(e.target.checked);
                                setPage(1);
                            }}
                            className="accent-[#19326A]"
                        />
                        سكن للمغتربين
                    </label>
                    <label className="flex cursor-pointer items-center gap-2 rounded-xl bg-[#F8F9FC] px-3 py-2 text-xs font-bold">
                        <input
                            type="checkbox"
                            checked={isForStudents}
                            onChange={(e) => {
                                setIsForStudents(e.target.checked);
                                setPage(1);
                            }}
                            className="accent-[#19326A]"
                        />
                        سكن للطلبة
                    </label>
                    <label className="flex cursor-pointer items-center gap-2 rounded-xl bg-[#F8F9FC] px-3 py-2 text-xs font-bold">
                        <input
                            type="checkbox"
                            checked={directOwnerOnly}
                            onChange={(e) => {
                                setDirectOwnerOnly(e.target.checked);
                                setPage(1);
                            }}
                            className="accent-[#19326A]"
                        />
                        مالك مباشر
                    </label>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-3 text-xs font-bold">
                    <div className="flex flex-wrap items-center gap-4">
                        <label className="flex cursor-pointer items-center gap-1.5">
                            <input
                                type="checkbox"
                                checked={isFurnished}
                                onChange={(e) => {
                                    setIsFurnished(e.target.checked);
                                    setPage(1);
                                }}
                                className="accent-[#19326A]"
                            />
                            مفروش
                        </label>
                        <label className="flex cursor-pointer items-center gap-1.5">
                            <input
                                type="checkbox"
                                checked={petsAllowed}
                                onChange={(e) => {
                                    setPetsAllowed(e.target.checked);
                                    setPage(1);
                                }}
                                className="accent-[#19326A]"
                            />
                            الحيوانات مسموحة
                        </label>
                        <label className="flex cursor-pointer items-center gap-1.5">
                            <input
                                type="checkbox"
                                checked={hasParking}
                                onChange={(e) => {
                                    setHasParking(e.target.checked);
                                    setPage(1);
                                }}
                                className="accent-[#19326A]"
                            />
                            موقف سيارة
                        </label>
                        {q.trim().length === 1 && (
                            <span className="text-[11px] font-semibold text-zinc-500">اكتب حرفين على الأقل للبحث النصي</span>
                        )}
                        {(priceMin !== '' || priceMax !== '') && !priceUnit && (
                            <span className="text-[11px] font-semibold text-[#19326A]">
                                يتم مقارنة الإيجارات اليومية والأسبوعية بمكافئها الشهري تلقائياً، أو اختر وحدة سعر محددة من الفلتر أعلاه.
                            </span>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={resetSearch}
                        className="inline-flex items-center gap-1 text-xs font-bold text-[#E68A2E] hover:underline"
                    >
                        <RotateCcw className="h-3.5 w-3.5" />
                        إعادة ضبط البحث
                    </button>
                </div>
            </form>

            {hasInvalidPriceRange && (
                <div role="alert" className="mt-4 rounded-2xl border border-amber-200 bg-[#FFF4E5] px-4 py-3 text-xs font-bold text-[#9A3412]">
                    الحد الأدنى للسعر أكبر من الحد الأقصى، يرجى تعديل النطاق السعري لعرض النتائج.
                </div>
            )}

            {(detectedCity || suggestedMarketplace) && (
                <div className="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#19326A]/15 bg-[#EEF2FA] px-4 py-3 text-xs">
                    <div className="flex flex-wrap items-center gap-3 font-bold text-[#19326A]">
                        {detectedCity && (
                            <span className="inline-flex items-center gap-1">
                                <MapPin className="h-3.5 w-3.5 text-[#E68A2E]" />
                                المدينة المكتشفة: {detectedCity.name}
                            </span>
                        )}
                        {suggestedMarketplace && (
                            <span>السوق المقترح: {suggestedMarketplace.name}</span>
                        )}
                    </div>
                    {suggestedMarketplace?.slug && (
                        <Link
                            to={`/m/${suggestedMarketplace.slug}`}
                            className="inline-flex items-center gap-1 rounded-xl bg-[#19326A] px-3 py-1.5 font-bold text-white transition hover:bg-[#122550]"
                        >
                            <span>تصفح سوق {suggestedMarketplace.name}</span>
                            <ArrowLeft className="h-3.5 w-3.5" />
                        </Link>
                    )}
                </div>
            )}

            <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm font-extrabold text-[#19326A] tabular-nums">
                    {loading ? 'جاري البحث عن الوحدات...' : `النتائج: ${meta?.total ?? ads.length} إعلان`}
                </p>
                <button
                    type="button"
                    onClick={saveAsMatchProfile}
                    className="inline-flex items-center gap-1.5 rounded-xl border border-[#E68A2E] bg-[#FFF4E5] px-3.5 py-2 text-xs font-bold text-[#C9731C] transition hover:bg-[#FDE68A]"
                >
                    <Sparkles className="h-4 w-4" />
                    حفظ البحث وتفعيل تنبيهات النزول
                </button>
            </div>

            {savedMsg && (
                <div className="mt-3 rounded-xl bg-[#EEF2FA] px-4 py-2.5 text-xs font-bold text-[#19326A]">
                    {savedMsg}
                </div>
            )}

            {loading ? (
                <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5">
                    {Array.from({ length: 10 }).map((_, i) => (
                        <SkeletonCard key={i} />
                    ))}
                </div>
            ) : ads.length === 0 ? (
                <div className="mt-6 rounded-2xl border border-[#E5E7EB] bg-white p-12 text-center shadow-xs">
                    <Search className="mx-auto h-10 w-10 text-[#E68A2E]" />
                    <h2 className="mt-3 text-base font-extrabold text-[#19326A]">لا توجد إعلانات مطابقة لخيارات البحث الحالية</h2>
                    <p className="mt-1 text-xs text-zinc-500">جرب تغيير الكلمات المفتاحية أو تخفيف الفلاتر لعرض جميع الوحدات المتاحة.</p>
                    <button
                        type="button"
                        onClick={resetSearch}
                        className="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-[#19326A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                    >
                        <RotateCcw className="h-3.5 w-3.5" />
                        عرض كل الإعلانات
                    </button>
                </div>
            ) : (
                <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5">
                    {ads.map((ad, idx) => (
                        <AdCard key={ad.id} ad={ad} index={idx} />
                    ))}
                </div>
            )}

            <Pagination meta={meta} onPageChange={setPage} />
        </div>
    );
}
