import React, { useCallback, useEffect, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import { ChevronLeft, Filter, LayoutGrid, List, ShieldCheck, SlidersHorizontal, X } from 'lucide-react';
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
        property_type: searchParams.get('property_type') || '',
        bedrooms: searchParams.get('bedrooms') || '',
        finishing_type: searchParams.get('finishing_type') || '',
        is_furnished: searchParams.get('is_furnished') || '',
        move_in_date: searchParams.get('move_in_date') || '',
        rental_duration_months: searchParams.get('rental_duration_months') || '',
        direct_owner_only: searchParams.get('direct_owner_only') === '1',
        is_for_expats: searchParams.get('is_for_expats') === '1',
        is_for_students: searchParams.get('is_for_students') === '1',
        is_b2b_ready: searchParams.get('is_b2b_ready') === '1',
        pets_allowed: searchParams.get('pets_allowed') === '1',
        has_parking: searchParams.get('has_parking') === '1',
        sort: searchParams.get('sort') || 'latest',
        page: Number(searchParams.get('page') || 1),
    });

    const [customFields, setCustomFields] = useState({});

    useEffect(() => {
        let mounted = true;
        publicApi
            .getMarketplace(slug)
            .then((res) => {
                if (mounted) setMetaData(res?.data || null);
            })
            .catch(() => {});
        return () => {
            mounted = false;
        };
    }, [slug]);

    useEffect(() => {
        if (!filters.city_id) {
            setAreas([]);
            return;
        }
        publicApi
            .getAreas(filters.city_id)
            .then((res) => setAreas(res?.data || []))
            .catch(() => setAreas([]));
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
            Object.entries(customFields).forEach(([k, v]) => {
                if (v !== '' && v !== null) {
                    cleanParams[`fields[${k}]`] = v;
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
    }, [slug, filters, customFields]);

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
            property_type: '',
            bedrooms: '',
            finishing_type: '',
            is_furnished: '',
            move_in_date: '',
            rental_duration_months: '',
            direct_owner_only: false,
            is_for_expats: false,
            is_for_students: false,
            is_b2b_ready: false,
            pets_allowed: false,
            has_parking: false,
            sort: 'latest',
            page: 1,
        });
        setCustomFields({});
        setSearchParams({});
    };

    const marketplace = metaData?.marketplace;
    const categories = metaData?.categories || [];
    const dynamicFields = metaData?.fields || [];
    const partners = metaData?.featured_partners || [];
    const topBanner = metaData?.top_banners?.[0];

    const FilterPanel = (
        <div className="space-y-4 rounded-2xl border border-[#E5E7EB] bg-white p-5">
            <div className="flex items-center justify-between border-b border-zinc-100 pb-3">
                <h3 className="flex items-center gap-2 text-base font-extrabold text-[#18181B]">
                    <SlidersHorizontal className="h-4 w-4 text-[#19326A]" />
                    تصفية ذكية
                </h3>
                <button type="button" onClick={resetFilters} className="text-xs font-bold text-[#E68A2E] hover:underline">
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
                        className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs outline-none focus:border-[#19326A]"
                    />
                    <input
                        type="number"
                        placeholder="إلى"
                        value={filters.price_max}
                        onChange={(e) => updateFilter('price_max', e.target.value)}
                        className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs outline-none focus:border-[#19326A]"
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
                    className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold outline-none focus:border-[#19326A]"
                >
                    <option value="">كل المدن</option>
                    {cities.map((c) => (
                        <option key={c.id} value={c.id}>{c.name}</option>
                    ))}
                </select>
            </div>

            {areas.length > 0 && (
                <div>
                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">المنطقة</label>
                    <select
                        value={filters.area_id}
                        onChange={(e) => updateFilter('area_id', e.target.value)}
                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold outline-none focus:border-[#19326A]"
                    >
                        <option value="">كل المناطق</option>
                        {areas.map((a) => (
                            <option key={a.id} value={a.id}>{a.name}</option>
                        ))}
                    </select>
                </div>
            )}

            <div>
                <label className="mb-1.5 block text-xs font-bold text-zinc-700">نظام الإيجار</label>
                <div className="grid grid-cols-4 gap-1">
                    {[
                        { value: 'daily', label: 'يومي' },
                        { value: 'weekly', label: 'أسبوعي' },
                        { value: 'monthly', label: 'شهري' },
                        { value: 'yearly', label: 'سنوي' },
                    ].map((item) => (
                        <button
                            key={item.value}
                            type="button"
                            onClick={() => updateFilter('price_unit', filters.price_unit === item.value ? '' : item.value)}
                            className={`rounded-xl py-2 text-[11px] font-bold transition ${
                                filters.price_unit === item.value
                                    ? 'bg-[#19326A] text-white'
                                    : 'border border-[#E5E7EB] bg-[#F8F9FC] text-zinc-700'
                            }`}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>
            </div>

            <div className="grid grid-cols-2 gap-2">
                <div>
                    <label className="mb-1 block text-xs font-bold text-zinc-700">عدد الغرف</label>
                    <select
                        value={filters.bedrooms}
                        onChange={(e) => updateFilter('bedrooms', e.target.value)}
                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-2.5 text-xs outline-none"
                    >
                        <option value="">الكل</option>
                        <option value="1">1 غرفة</option>
                        <option value="2">2 غرف</option>
                        <option value="3">3 غرف</option>
                        <option value="4">4 غرف</option>
                    </select>
                </div>
                <div>
                    <label className="mb-1 block text-xs font-bold text-zinc-700">التشطيب</label>
                    <select
                        value={filters.finishing_type}
                        onChange={(e) => updateFilter('finishing_type', e.target.value)}
                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-2.5 text-xs outline-none"
                    >
                        <option value="">الكل</option>
                        <option value="super_lux">سوبر لوكس</option>
                        <option value="lux">لوكس</option>
                        <option value="semi_finished">نصف تشطيب</option>
                        <option value="furnished">مفروش بالكامل</option>
                    </select>
                </div>
            </div>

            <div className="grid grid-cols-2 gap-2">
                <div>
                    <label className="mb-1 block text-xs font-bold text-zinc-700">تاريخ السكن</label>
                    <input
                        type="date"
                        value={filters.move_in_date}
                        onChange={(e) => updateFilter('move_in_date', e.target.value)}
                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-2 text-xs outline-none"
                    />
                </div>
                <div>
                    <label className="mb-1 block text-xs font-bold text-zinc-700">مدة الإيجار (شهور)</label>
                    <input
                        type="number"
                        min={1}
                        placeholder="مثلاً 6"
                        value={filters.rental_duration_months}
                        onChange={(e) => updateFilter('rental_duration_months', e.target.value)}
                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-2.5 text-xs outline-none"
                    />
                </div>
            </div>

            {categories.length > 0 && (
                <div>
                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">النوع / التصنيف</label>
                    <div className="space-y-1.5">
                        {categories.map((cat) => (
                            <label key={cat.id} className="flex cursor-pointer items-center gap-2 text-xs font-semibold text-zinc-700">
                                <input
                                    type="radio"
                                    name="category_id"
                                    checked={String(filters.category_id) === String(cat.id)}
                                    onChange={() => updateFilter('category_id', String(cat.id))}
                                    className="accent-[#19326A]"
                                />
                                <span>{cat.name}</span>
                            </label>
                        ))}
                    </div>
                </div>
            )}

            {dynamicFields.map((field) => (
                <div key={field.key}>
                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">{field.name || field.label}</label>
                    {Array.isArray(field.options) && field.options.length > 0 ? (
                        <select
                            value={customFields[field.key] || ''}
                            onChange={(e) => setCustomFields((prev) => ({ ...prev, [field.key]: e.target.value }))}
                            className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs outline-none"
                        >
                            <option value="">الكل</option>
                            {field.options.map((opt) => (
                                <option key={opt} value={opt}>{opt}</option>
                            ))}
                        </select>
                    ) : (
                        <input
                            type="text"
                            value={customFields[field.key] || ''}
                            onChange={(e) => setCustomFields((prev) => ({ ...prev, [field.key]: e.target.value }))}
                            className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs outline-none"
                        />
                    )}
                </div>
            ))}

            <div className="space-y-2 border-t border-zinc-100 pt-3">
                {[
                    { key: 'direct_owner_only', label: 'مالك مباشر فقط (بدون وسيط)' },
                    { key: 'is_for_expats', label: 'مناسب للمغتربين' },
                    { key: 'is_for_students', label: 'مناسب للطلبة' },
                    { key: 'is_b2b_ready', label: 'جاهز للشركات B2B' },
                    { key: 'pets_allowed', label: 'مسموح بالحيوانات الأليفة' },
                    { key: 'has_parking', label: 'يوجد موقف سيارة' },
                ].map((toggle) => (
                    <label key={toggle.key} className="flex cursor-pointer items-center justify-between rounded-xl bg-[#F8F9FC] px-3 py-2 text-xs font-bold text-zinc-700">
                        <span>{toggle.label}</span>
                        <input
                            type="checkbox"
                            checked={Boolean(filters[toggle.key])}
                            onChange={(e) => updateFilter(toggle.key, e.target.checked)}
                            className="h-4 w-4 accent-[#19326A]"
                        />
                    </label>
                ))}
            </div>
        </div>
    );

    return (
        <div>
            <div className="relative h-52 overflow-hidden bg-[#19326A] text-white sm:h-64">
                <img
                    src={topBanner?.image || '/images/hero-villa.jpg'}
                    alt={marketplace?.name || slug}
                    className="h-full w-full object-cover opacity-55"
                />
                <div className="absolute inset-0 bg-gradient-to-t from-[#0E1B3D]/90 via-[#0E1B3D]/40 to-transparent" />
                <div className="absolute inset-0 mx-auto flex max-w-7xl flex-col justify-end px-4 pb-8 sm:px-6 lg:px-8">
                    <h1 className="text-3xl font-extrabold sm:text-4xl">{marketplace?.name || slug}</h1>
                    {marketplace?.description && (
                        <p className="mt-1 max-w-2xl text-sm text-slate-200">{marketplace.description}</p>
                    )}
                </div>
            </div>

            {partners.length > 0 && (
                <section className="border-b border-[#E5E7EB] bg-white py-6">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <h2 className="text-center text-lg font-extrabold text-[#18181B]">
                            شركاؤنا <span className="text-[#E68A2E]">المميزون</span>
                        </h2>
                        <div className="mt-4 flex flex-wrap items-center justify-center gap-4">
                            {partners.map((p) => (
                                <Link
                                    key={p.id}
                                    to={p.vendor_profile_id ? `/vendors/${p.vendor_profile_id}` : '#'}
                                    className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-4 py-2 text-xs font-bold text-[#19326A]"
                                >
                                    {p.name}
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div className="mb-4 flex items-center gap-1.5 text-xs font-semibold text-zinc-500">
                    <Link to="/" className="hover:text-[#19326A]">الرئيسية</Link>
                    <ChevronLeft className="h-3.5 w-3.5" />
                    <span className="text-[#19326A]">{marketplace?.name || slug}</span>
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <aside className="hidden lg:col-span-3 lg:block">{FilterPanel}</aside>

                    <div className="lg:col-span-9">
                        <div className="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E5E7EB] bg-white px-4 py-3">
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => setMobileFilters(true)}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-[#E5E7EB] px-3 py-1.5 text-xs font-bold lg:hidden"
                                >
                                    <Filter className="h-4 w-4" />
                                    تصفية
                                </button>
                                <span className="text-sm font-extrabold text-[#19326A] tabular-nums">
                                    {pagination?.total ?? ads.length} إعلان متاح
                                </span>
                            </div>

                            <div className="flex items-center gap-3">
                                <select
                                    value={filters.sort}
                                    onChange={(e) => updateFilter('sort', e.target.value)}
                                    className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-1.5 text-xs font-bold outline-none"
                                >
                                    <option value="latest">الترتيب: الأحدث</option>
                                    <option value="price_asc">الأقل سعراً</option>
                                    <option value="price_desc">الأعلى سعراً</option>
                                </select>

                                <div className="hidden items-center gap-1 sm:flex">
                                    <button
                                        type="button"
                                        onClick={() => setViewMode('grid')}
                                        className={`rounded-lg p-1.5 ${viewMode === 'grid' ? 'bg-[#19326A] text-white' : 'text-zinc-500'}`}
                                    >
                                        <LayoutGrid className="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setViewMode('list')}
                                        className={`rounded-lg p-1.5 ${viewMode === 'list' ? 'bg-[#19326A] text-white' : 'text-zinc-500'}`}
                                    >
                                        <List className="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        {loading ? (
                            <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                                {Array.from({ length: 6 }).map((_, i) => <SkeletonCard key={i} />)}
                            </div>
                        ) : ads.length === 0 ? (
                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-12 text-center">
                                <p className="text-base font-bold text-zinc-700">لا توجد إعلانات مطابقة لخيارات البحث الحالية</p>
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className="mt-4 rounded-full bg-[#19326A] px-6 py-2 text-sm font-bold text-white"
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
            </div>

            {mobileFilters && (
                <div className="fixed inset-0 z-50 flex justify-end bg-black/40 lg:hidden">
                    <div className="h-full w-80 max-w-full overflow-y-auto bg-[#F8F9FC] p-4">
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
