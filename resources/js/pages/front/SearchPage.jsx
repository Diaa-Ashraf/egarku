import React, { useEffect, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { Search, Sparkles } from 'lucide-react';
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
    const [marketplaceId, setMarketplaceId] = useState(searchParams.get('marketplace_id') || '');
    const [priceMin, setPriceMin] = useState(searchParams.get('price_min') || '');
    const [priceMax, setPriceMax] = useState(searchParams.get('price_max') || '');
    const [bedrooms, setBedrooms] = useState(searchParams.get('bedrooms') || '');
    const [finishingType, setFinishingType] = useState(searchParams.get('finishing_type') || '');
    const [moveInDate, setMoveInDate] = useState(searchParams.get('move_in_date') || '');
    const [isForExpats, setIsForExpats] = useState(searchParams.get('is_for_expats') === '1');
    const [isForStudents, setIsForStudents] = useState(searchParams.get('is_for_students') === '1');
    const [isFurnished, setIsFurnished] = useState(searchParams.get('is_furnished') === '1');
    const [directOwnerOnly, setDirectOwnerOnly] = useState(searchParams.get('direct_owner_only') === '1');
    const [petsAllowed, setPetsAllowed] = useState(searchParams.get('pets_allowed') === '1');
    const [hasParking, setHasParking] = useState(searchParams.get('has_parking') === '1');
    const [page, setPage] = useState(Number(searchParams.get('page') || 1));

    const [ads, setAds] = useState([]);
    const [meta, setMeta] = useState(null);
    const [loading, setLoading] = useState(true);
    const [savedMsg, setSavedMsg] = useState('');

    useEffect(() => {
        setLoading(true);
        const params = { page };
        if (q.trim()) params.q = q.trim();
        if (cityId) params.city_id = cityId;
        if (marketplaceId) params.marketplace_id = marketplaceId;
        if (priceMin) params.price_min = priceMin;
        if (priceMax) params.price_max = priceMax;
        if (bedrooms) params.bedrooms = bedrooms;
        if (finishingType) params.finishing_type = finishingType;
        if (moveInDate) params.move_in_date = moveInDate;
        if (isForExpats) params.is_for_expats = 1;
        if (isForStudents) params.is_for_students = 1;
        if (isFurnished) params.is_furnished = 1;
        if (directOwnerOnly) params.direct_owner_only = 1;
        if (petsAllowed) params.pets_allowed = 1;
        if (hasParking) params.has_parking = 1;

        publicApi
            .search(params)
            .then((res) => {
                setAds(res?.data || []);
                setMeta(res?.meta || null);
            })
            .catch(() => setAds([]))
            .finally(() => setLoading(false));
    }, [q, cityId, marketplaceId, priceMin, priceMax, bedrooms, finishingType, moveInDate, isForExpats, isForStudents, isFurnished, directOwnerOnly, petsAllowed, hasParking, page]);

    const handleSubmit = (e) => {
        e.preventDefault();
        setPage(1);
        const next = {};
        if (q.trim()) next.q = q.trim();
        if (cityId) next.city_id = cityId;
        if (marketplaceId) next.marketplace_id = marketplaceId;
        if (priceMin) next.price_min = priceMin;
        if (priceMax) next.price_max = priceMax;
        if (bedrooms) next.bedrooms = bedrooms;
        if (finishingType) next.finishing_type = finishingType;
        if (moveInDate) next.move_in_date = moveInDate;
        if (isForExpats) next.is_for_expats = '1';
        if (isForStudents) next.is_for_students = '1';
        if (isFurnished) next.is_furnished = '1';
        if (directOwnerOnly) next.direct_owner_only = '1';
        if (petsAllowed) next.pets_allowed = '1';
        if (hasParking) next.has_parking = '1';
        setSearchParams(next);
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
                budget_min: priceMin ? Number(priceMin) : null,
                budget_max: priceMax ? Number(priceMax) : null,
                bedrooms: bedrooms ? Number(bedrooms) : null,
                finishing_type: finishingType || null,
                move_in_date: moveInDate || null,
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
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <form onSubmit={handleSubmit} className="space-y-4 rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-xs">
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-12">
                    <input
                        type="text"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder="ابحث بالكلمات المفتاحية أو المنطقة..."
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A] sm:col-span-3"
                    />
                    <select
                        value={marketplaceId}
                        onChange={(e) => setMarketplaceId(e.target.value)}
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none sm:col-span-2"
                    >
                        <option value="">كل الأسواق</option>
                        {marketplaces.map((m) => (
                            <option key={m.id} value={m.id}>{m.name}</option>
                        ))}
                    </select>
                    <select
                        value={cityId}
                        onChange={(e) => setCityId(e.target.value)}
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none sm:col-span-2"
                    >
                        <option value="">كل المدن</option>
                        {cities.map((c) => (
                            <option key={c.id} value={c.id}>{c.name}</option>
                        ))}
                    </select>
                    <input
                        type="number"
                        value={priceMin}
                        onChange={(e) => setPriceMin(e.target.value)}
                        placeholder="السعر من"
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none sm:col-span-2"
                    />
                    <input
                        type="number"
                        value={priceMax}
                        onChange={(e) => setPriceMax(e.target.value)}
                        placeholder="السعر إلى"
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none sm:col-span-2"
                    />
                    <button
                        type="submit"
                        className="flex h-11 items-center justify-center gap-1.5 rounded-xl bg-[#19326A] px-4 text-sm font-bold text-white hover:bg-[#122550] sm:col-span-1"
                    >
                        <Search className="h-4 w-4" />
                    </button>
                </div>

                <div className="grid grid-cols-2 gap-3 sm:grid-cols-6">
                    <select value={bedrooms} onChange={(e) => setBedrooms(e.target.value)} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold">
                        <option value="">عدد الغرف</option>
                        <option value="1">1 غرفة</option>
                        <option value="2">2 غرف</option>
                        <option value="3">3 غرف</option>
                        <option value="4">4 غرف</option>
                    </select>
                    <select value={finishingType} onChange={(e) => setFinishingType(e.target.value)} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold">
                        <option value="">التشطيب</option>
                        <option value="super_lux">سوبر لوكس</option>
                        <option value="lux">لوكس</option>
                        <option value="semi_finished">نصف تشطيب</option>
                        <option value="furnished">مفروش</option>
                    </select>
                    <input type="date" value={moveInDate} onChange={(e) => setMoveInDate(e.target.value)} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs" />
                    <label className="flex items-center gap-2 rounded-xl bg-[#F8F9FC] px-3 text-xs font-bold">
                        <input type="checkbox" checked={isForExpats} onChange={(e) => setIsForExpats(e.target.checked)} className="accent-[#19326A]" />
                        سكن للمغتربين
                    </label>
                    <label className="flex items-center gap-2 rounded-xl bg-[#F8F9FC] px-3 text-xs font-bold">
                        <input type="checkbox" checked={isForStudents} onChange={(e) => setIsForStudents(e.target.checked)} className="accent-[#19326A]" />
                        سكن للطلبة
                    </label>
                    <label className="flex items-center gap-2 rounded-xl bg-[#F8F9FC] px-3 text-xs font-bold">
                        <input type="checkbox" checked={directOwnerOnly} onChange={(e) => setDirectOwnerOnly(e.target.checked)} className="accent-[#19326A]" />
                        مالك مباشر
                    </label>
                </div>

                <div className="flex flex-wrap gap-3 text-xs font-bold">
                    <label className="flex items-center gap-1.5">
                        <input type="checkbox" checked={isFurnished} onChange={(e) => setIsFurnished(e.target.checked)} className="accent-[#19326A]" />
                        مفروش
                    </label>
                    <label className="flex items-center gap-1.5">
                        <input type="checkbox" checked={petsAllowed} onChange={(e) => setPetsAllowed(e.target.checked)} className="accent-[#19326A]" />
                        الحيوانات مسموحة
                    </label>
                    <label className="flex items-center gap-1.5">
                        <input type="checkbox" checked={hasParking} onChange={(e) => setHasParking(e.target.checked)} className="accent-[#19326A]" />
                        موقف سيارة
                    </label>
                </div>
            </form>

            <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm font-bold text-zinc-700 tabular-nums">
                    النتائج: {meta?.total ?? ads.length} إعلان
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

            <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                {loading
                    ? Array.from({ length: 8 }).map((_, i) => <SkeletonCard key={i} />)
                    : ads.map((ad, idx) => <AdCard key={ad.id} ad={ad} index={idx} />)}
            </div>

            <Pagination meta={meta} onPageChange={setPage} />
        </div>
    );
}
