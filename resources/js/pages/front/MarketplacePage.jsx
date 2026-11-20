import React, { useCallback, useEffect, useState } from 'react';
import { useParams, useSearchParams } from 'react-router-dom';
import { Filter, LayoutGrid, List, ShieldCheck, SlidersHorizontal, X } from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';
import Pagination from '../../components/ui/Pagination';

export default function MarketplacePage() {
    const { slug } = useParams();
    const [searchParams, setSearchParams] = useSearchParams();
    const { cities } = useAppConfig();

    const [metaData, setMetaData] = useState(null);
    const [ads, setAds] = useState([]);
    const [pagination, setPagination] = useState(null);
    const [loading, setLoading] = useState(true);
    const [areas, setAreas] = useState([]);
    const [viewMode, setViewMode] = useState('grid');
    const [mobileFilters, setMobileFilters] = useState(false);

    const [filters, setFilters] = useState({
        q: searchParams.get('q') || '',
        city_id: searchParams.get('city_id') || '',
        area_id: searchParams.get('area_id') || '',
        category_id: searchParams.get('category_id') || '',
        price_min: searchParams.get('price_min') || '',
        price_max: searchParams.get('price_max') || '',
        price_unit: searchParams.get('price_unit') || '',
        rooms_count: searchParams.get('rooms_count') || '',
        finishing_type: searchParams.get('finishing_type') || '',
        direct_owner_only: searchParams.get('direct_owner_only') === '1',
        sort: searchParams.get('sort') || 'latest',
        page: Number(searchParams.get('page') || 1),
    });

    useEffect(() => {
        let mounted = true;
        publicApi.getMarketplace(slug).then((res) => {
            if (mounted) setMetaData(res?.data || null);
        }).catch(() => {});
        return () => {
            mounted = false;
        };
    }, [slug]);

    useEffect(() => {
        if (!filters.city_id) {
            setAreas([]);
            return;
        }
        publicApi.getAreas(filters.city_id).then((res) => {
            setAreas(res?.data || []);
        }).catch(() => setAreas([]));
    }, [filters.city_id]);

    const fetchAds = useCallback(async () => {
        setLoading(true);
        try {
            const cleanParams = {};
            Object.entries(filters).forEach(([k, v]) => {
                if (v !== '' && v !== false && v !== null) {
                    cleanParams[k] = v === true ? 1 : v;
                }
            });
            const res = await publicApi.getMarketplaceAds(slug, cleanParams);
            setAds(res?.data || []);
            setPagination(res?.meta || null);
        } catch {
            setAds([]);
        } finally {
            setLoading(false);
        }
    }, [slug, filters]);

    useEffect(() => {
        fetchAds();
    }, [fetchAds]);

    const updateFilter = (key, value) => {
        setFilters((prev) => ({
            ...prev,
            [key]: value,
            page: key === 'page' ? value : 1,
        }));
    };

    const resetFilters = () => {
        setFilters({
            q: '',
            city_id: '',
            area_id: '',
            category_id: '',
            price_min: '',
            price_max: '',
            price_unit: '',
            rooms_count: '',
            finishing_type: '',
            direct_owner_only: false,
            sort: 'latest',
            page: 1,
        });
        setSearchParams({});
    };

    const marketplace = metaData?.marketplace;
    const categories = metaData?.categories || [];

    const FilterPanel = (
        <div className="space-y-5 rounded-2xl border border-[#E5E7EB] bg-white p-5">
            <div className="flex items-center justify-between">
                <h3 className="flex items-center gap-2 text-base font-extrabold text-[#18181B]">
                    <SlidersHorizontal className="h-4 w-4 text-[#0F5132]" />
                    تصفية النتائج
                </h3>
                <button type="button" onClick={resetFilters} className="text-xs font-bold text-[#D97706] hover:underline">
                    مسح الكل
                </button>
            </div>

            <div>
                <label className="mb-1.5 block text-xs font-bold text-zinc-700">نطاق السعر (ج.م)</label>
                <div className="grid grid-cols-2 gap-2">
                    <input
                        type="number"
                        placeholder="من"
                        value={filters.price_min}
                        onChange={(e) => updateFilter('price_min', e.target.value)}
                        className="h-10 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-xs outline-none focus:border-[#0F5132]"
                    />
                    <input
                        type="number"
                        placeholder="إلى"
                        value={filters.price_max}
                        onChange={(e) => updateFilter('price_max', e.target.value)}
                        className="h-10 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-xs outline-none focus:border-[#0F5132]"
                    />
                </div>
            </div>

            <div>
                <label className="mb-1.5 block text-xs font-bold text-zinc-700">المدينة</label>
                <select
                    value={filters.city_id}
                    onChange={(e) => {
                        updateFilter('city_id', e.target.value);
                        updateFilter('area_id', '');
                    }}
                    className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-xs font-semibold outline-none focus:border-[#0F5132]"
                >
                    <option value="">كل المدن</option>
                    {cities.map((c) => (
                        <option key={c.id} value={c.id}>
                            {c.name}
                        </option>
                    ))}
                </select>
            </div>

            {areas.length > 0 && (
                <div>
                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">المنطقة</label>
                    <select
                        value={filters.area_id}
                        onChange={(e) => updateFilter('area_id', e.target.value)}
                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-xs font-semibold outline-none focus:border-[#0F5132]"
                    >
                        <option value="">كل المناطق</option>
                        {areas.map((a) => (
                            <option key={a.id} value={a.id}>
                                {a.name}
                            </option>
                        ))}
                    </select>
                </div>
            )}

            {categories.length > 0 && (
                <div>
                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">التصنيف</label>
                    <select
                        value={filters.category_id}
                        onChange={(e) => updateFilter('category_id', e.target.value)}
                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-xs font-semibold outline-none focus:border-[#0F5132]"
                    >
                        <option value="">كل التصنيفات</option>
                        {categories.map((cat) => (
                            <option key={cat.id} value={cat.id}>
                                {cat.name}
                            </option>
                        ))}
                    </select>
                </div>
            )}

            <div>
                <label className="mb-1.5 block text-xs font-bold text-zinc-700">نظام الإيجار</label>
                <div className="grid grid-cols-3 gap-1.5">
                    {[
                        { value: 'daily', label: 'يومي' },
                        { value: 'monthly', label: 'شهري' },
                        { value: 'yearly', label: 'سنوي' },
                    ].map((item) => (
                        <button
                            key={item.value}
                            type="button"
                            onClick={() => updateFilter('price_unit', filters.price_unit === item.value ? '' : item.value)}
                            className={`rounded-xl py-2 text-xs font-bold transition ${
                                filters.price_unit === item.value
                                    ? 'bg-[#0F5132] text-white'
                                    : 'border border-[#E5E7EB] bg-[#FAF9F6] text-zinc-700'
                            }`}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>
            </div>

            <label className="flex cursor-pointer items-center justify-between rounded-xl border border-[#E5E7EB] bg-[#E8F5EE]/50 p-3">
                <span className="flex items-center gap-1.5 text-xs font-bold text-[#0F5132]">
                    <ShieldCheck className="h-4 w-4" />
                    مالك مباشر فقط (بدون وسيط)
                </span>
                <input
                    type="checkbox"
                    checked={filters.direct_owner_only}
                    onChange={(e) => updateFilter('direct_owner_only', e.target.checked)}
                    className="h-4 w-4 accent-[#0F5132]"
                />
            </label>
        </div>
    );

    return (
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="mb-6 flex flex-col justify-between gap-4 rounded-2xl bg-[#0F5132] p-6 text-white sm:flex-row sm:items-center">
                <div>
                    <h1 className="text-2xl font-extrabold sm:text-3xl">{marketplace?.name || slug}</h1>
                    {marketplace?.description && (
                        <p className="mt-1 text-sm text-emerald-100">{marketplace.description}</p>
                    )}
                </div>
                <span className="inline-flex w-fit items-center rounded-xl bg-white/15 px-3.5 py-1.5 text-xs font-bold tabular-nums">
                    {pagination?.total ?? ads.length} إعلان متاح
                </span>
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <aside className="hidden lg:col-span-3 lg:block">{FilterPanel}</aside>

                <div className="lg:col-span-9">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E5E7EB] bg-white px-4 py-3">
                        <button
                            type="button"
                            onClick={() => setMobileFilters(true)}
                            className="inline-flex items-center gap-1.5 rounded-xl border border-[#E5E7EB] px-3 py-1.5 text-xs font-bold lg:hidden"
                        >
                            <Filter className="h-4 w-4" />
                            تصفية
                        </button>

                        <div className="flex items-center gap-2">
                            <span className="text-xs font-semibold text-zinc-500">الترتيب:</span>
                            <select
                                value={filters.sort}
                                onChange={(e) => updateFilter('sort', e.target.value)}
                                className="rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 py-1.5 text-xs font-bold outline-none"
                            >
                                <option value="latest">الأحدث</option>
                                <option value="price_asc">الأقل سعراً</option>
                                <option value="price_desc">الأعلى سعراً</option>
                            </select>
                        </div>

                        <div className="hidden items-center gap-1 sm:flex">
                            <button
                                type="button"
                                onClick={() => setViewMode('grid')}
                                className={`rounded-lg p-1.5 ${viewMode === 'grid' ? 'bg-[#0F5132] text-white' : 'text-zinc-500'}`}
                            >
                                <LayoutGrid className="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewMode('list')}
                                className={`rounded-lg p-1.5 ${viewMode === 'list' ? 'bg-[#0F5132] text-white' : 'text-zinc-500'}`}
                            >
                                <List className="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    {loading ? (
                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            {Array.from({ length: 6 }).map((_, i) => (
                                <SkeletonCard key={i} />
                            ))}
                        </div>
                    ) : ads.length === 0 ? (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-12 text-center">
                            <p className="text-base font-bold text-zinc-700">لا توجد إعلانات مطابقة لخيارات البحث الحالية</p>
                            <button
                                type="button"
                                onClick={resetFilters}
                                className="mt-4 rounded-xl bg-[#0F5132] px-5 py-2 text-sm font-bold text-white"
                            >
                                إعادة ضبط الفلاتر
                            </button>
                        </div>
                    ) : (
                        <div className={viewMode === 'grid' ? 'grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3' : 'space-y-4'}>
                            {ads.map((ad, idx) => (
                                <AdCard key={ad.id} ad={ad} index={idx} />
                            ))}
                        </div>
                    )}

                    <Pagination meta={pagination} onPageChange={(p) => updateFilter('page', p)} />
                </div>
            </div>

            {mobileFilters && (
                <div className="fixed inset-0 z-50 flex justify-end bg-black/40 lg:hidden">
                    <div className="h-full w-80 max-w-full overflow-y-auto bg-[#FAF9F6] p-4">
                        <div className="mb-3 flex items-center justify-between">
                            <span className="font-bold">تصفية النتائج</span>
                            <button type="button" onClick={() => setMobileFilters(false)}>
                                <X className="h-5 w-5" />
                            </button>
                        </div>
                        {FilterPanel}
                    </div>
                </div>
            )}
        </div>
    );
}
