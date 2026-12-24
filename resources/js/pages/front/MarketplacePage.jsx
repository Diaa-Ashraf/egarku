import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import {
    ArrowLeft,
    Building2,
    CheckCircle2,
    ChevronLeft,
    Filter,
    LayoutGrid,
    List,
    MapPin,
    RotateCcw,
    Search,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    X,
} from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';
import AdCard from '../../components/ui/AdCard';
import PartnerMarquee from '../../components/ui/PartnerMarquee';
import SkeletonCard from '../../components/ui/SkeletonCard';
import Pagination from '../../components/ui/Pagination';
import MarketplaceHeroShowcase3D from '../../components/ui/MarketplaceHeroShowcase3D';

export default function MarketplacePage() {
    const { slug } = useParams();
    const [searchParams, setSearchParams] = useSearchParams();
    const { cities, marketplaces } = useAppConfig();

    const [metaData, setMetaData] = useState(null);
    const [notFound, setNotFound] = useState(false);
    const [ads, setAds] = useState([]);
    const [pagination, setPagination] = useState(null);
    const [loading, setLoading] = useState(true);
    const [areas, setAreas] = useState([]);
    const [viewMode, setViewMode] = useState('grid');
    const [mobileFilters, setMobileFilters] = useState(false);
    const [bannerHidden, setBannerHidden] = useState(false);

    const parseFiltersFromParams = useCallback(
        (params) => ({
            q: params.get('q') || '',
            city_id: params.get('city_id') || '',
            area_id: params.get('area_id') || '',
            category_id: params.get('category_id') || '',
            price_min: params.get('price_min') || '',
            price_max: params.get('price_max') || '',
            price_unit: params.get('price_unit') || '',
            bedrooms: params.get('bedrooms') || '',
            finishing_type: params.get('finishing_type') || '',
            direct_owner_only: params.get('direct_owner_only') === '1',
            is_for_expats: params.get('is_for_expats') === '1',
            is_for_students: params.get('is_for_students') === '1',
            is_b2b_ready: params.get('is_b2b_ready') === '1',
            pets_allowed: params.get('pets_allowed') === '1',
            has_parking: params.get('has_parking') === '1',
            sort: params.get('sort') || 'latest',
            page: Number(params.get('page') || 1),
        }),
        []
    );

    const [filters, setFilters] = useState(() => parseFiltersFromParams(searchParams));

    const [customFields, setCustomFields] = useState({});
    const skipInitialFetchRef = React.useRef(false);

    // Sync filters when navigating across marketplaces or query params
    useEffect(() => {
        setFilters(parseFiltersFromParams(searchParams));
        setCustomFields({});
        setBannerHidden(false);
    }, [slug, searchParams, parseFiltersFromParams]);

    // 1. Scroll to top whenever page mounts or slug changes (prevents opening at footer)
    useEffect(() => {
        window.scrollTo({ top: 0, behavior: 'instant' });
    }, [slug]);

    const buildCleanParams = useCallback(() => {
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
        return cleanParams;
    }, [filters, customFields]);

    // Fetch static marketplace metadata only when slug changes
    useEffect(() => {
        let mounted = true;
        const initialFilters = parseFiltersFromParams(searchParams);
        const hasQueryFilters = Object.entries(initialFilters).some(([k, v]) => {
            if (k === 'sort') return v !== 'latest';
            if (k === 'page') return Number(v) !== 1;
            return v !== '' && v !== false && v !== null;
        });

        setNotFound(false);
        setLoading(true);
        skipInitialFetchRef.current = !hasQueryFilters;

        publicApi
            .getMarketplace(slug)
            .then((pageRes) => {
                if (!mounted) return;
                const pageData = pageRes?.data || null;
                setMetaData(pageData);

                if (!hasQueryFilters && Array.isArray(pageData?.ads)) {
                    setAds(pageData.ads);
                    setPagination(pageData.meta || null);
                    setLoading(false);
                }
            })
            .catch(() => {
                if (!mounted) return;
                skipInitialFetchRef.current = false;
                setNotFound(true);
                setMetaData(null);
                setAds([]);
                setLoading(false);
            });

        return () => {
            mounted = false;
        };
    }, [slug]);

    const hasInvalidPriceRange = Boolean(
        filters.price_min !== '' &&
            filters.price_max !== '' &&
            Number(filters.price_min) > Number(filters.price_max)
    );

    // Fetch filtered ads with debounce to eliminate per-keystroke floods
    const fetchFilteredAds = useCallback(() => {
        if (notFound) return undefined;
        if (hasInvalidPriceRange) {
            setAds([]);
            setPagination(null);
            setLoading(false);
            return undefined;
        }

        const cleanParams = buildCleanParams();
        const isDefaultState =
            Object.keys(cleanParams).length <= 2 &&
            (cleanParams.sort === undefined || cleanParams.sort === 'latest') &&
            (cleanParams.page === undefined || Number(cleanParams.page) === 1);

        if (isDefaultState && skipInitialFetchRef.current) {
            skipInitialFetchRef.current = false;
            return undefined;
        }

        let mounted = true;
        const timer = setTimeout(() => {
            setLoading(true);
            publicApi
                .getMarketplaceAds(slug, cleanParams)
                .then((adsRes) => {
                    if (!mounted) return;
                    setAds(adsRes?.data || []);
                    setPagination(adsRes?.meta || null);
                })
                .catch(() => {
                    if (mounted) setAds([]);
                })
                .finally(() => {
                    if (mounted) setLoading(false);
                });
        }, 250);

        return () => {
            mounted = false;
            clearTimeout(timer);
        };
    }, [slug, notFound, buildCleanParams, hasInvalidPriceRange]);

    useEffect(() => {
        return fetchFilteredAds();
    }, [fetchFilteredAds]);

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
            bedrooms: '',
            finishing_type: '',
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
    const matchedMarketplace = marketplaces.find((m) => m.slug === slug);
    const marketplaceDisplayName = marketplace?.name || matchedMarketplace?.name || '';
    const categories = metaData?.categories || [];
    const dynamicFields = metaData?.fields || [];
    const topBanner = metaData?.top_banners?.[0];
    const isMetaCurrent = metaData?.marketplace?.slug === slug;
    const showcaseAds = useMemo(() => {
        if (!isMetaCurrent && loading) {
            return [];
        }
        const combined = [
            ...(Array.isArray(metaData?.featured_ads) ? metaData.featured_ads : []),
            ...(Array.isArray(metaData?.ads) ? metaData.ads : []),
        ];
        const seen = new Set();
        return combined.filter((ad) => {
            if (!ad || ad.id == null || seen.has(ad.id)) return false;
            seen.add(ad.id);
            return true;
        });
    }, [metaData, isMetaCurrent, loading]);
    const totalMarketplaceAds = Number(
        (isMetaCurrent ? metaData?.meta?.total : null) ?? showcaseAds.length ?? 0
    );
    const categoriesCount = categories.length;
    const citiesCount = cities.length;

    // Filter out redundant custom fields (e.g. text input for "شقق" / rooms) that already have dedicated native filters
    const filterableDynamicFields = useMemo(() => {
        const excludedKeys = ['rooms', 'bedrooms', 'bathrooms', 'price', 'area'];
        return dynamicFields.filter((f) => {
            const key = (f.key || '').toLowerCase();
            const name = (f.name || f.label || '').trim();
            if (excludedKeys.includes(key)) return false;
            if (name === 'شقق' || name === 'غرف') return false;
            return true;
        });
    }, [dynamicFields]);

    // Fast filter pills below the Hero
    const quickFeaturePills = [
        { key: 'direct_owner_only', label: 'مالك مباشر فقط' },
        { key: 'is_for_expats', label: 'سكن للمغتربين' },
        { key: 'is_for_students', label: 'سكن للطلبة' },
        { key: 'is_b2b_ready', label: 'جاهز للشركات B2B' },
        { key: 'has_parking', label: 'موقف سيارات' },
    ];

    const FilterPanel = (
        <div className="space-y-5 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-xs">
            <div className="flex items-center justify-between border-b border-zinc-100 pb-3">
                <h3 className="flex items-center gap-2 text-sm font-extrabold text-[#19326A]">
                    <SlidersHorizontal className="h-4 w-4 text-[#19326A]" />
                    تصفية النتائج
                </h3>
                <button
                    type="button"
                    onClick={resetFilters}
                    className="flex items-center gap-1 text-xs font-bold text-[#E68A2E] hover:underline"
                >
                    <RotateCcw className="h-3 w-3" />
                    مسح الكل
                </button>
            </div>

            {/* Price Range */}
            <div>
                <label className="mb-1.5 block text-xs font-bold text-zinc-700">نطاق السعر (ج.م)</label>
                <div className="grid grid-cols-2 gap-2">
                    <input
                        type="number"
                        placeholder="من"
                        value={filters.price_min}
                        onChange={(e) => updateFilter('price_min', e.target.value)}
                        className="h-10 w-full min-w-0 rounded-xl border border-zinc-200 bg-[#F8F9FC] px-3 text-xs outline-none transition focus:border-[#19326A]"
                    />
                    <input
                        type="number"
                        placeholder="إلى"
                        value={filters.price_max}
                        onChange={(e) => updateFilter('price_max', e.target.value)}
                        className="h-10 w-full min-w-0 rounded-xl border border-zinc-200 bg-[#F8F9FC] px-3 text-xs outline-none transition focus:border-[#19326A]"
                    />
                </div>
                {hasInvalidPriceRange && (
                    <p role="alert" className="mt-1.5 text-[11px] font-bold text-rose-600">
                        الحد الأدنى للسعر أكبر من الحد الأقصى.
                    </p>
                )}
            </div>

            {/* Location */}
            <div>
                <label className="mb-1.5 block text-xs font-bold text-zinc-700">المحافظة / المدينة</label>
                <select
                    value={filters.city_id}
                    onChange={(e) => {
                        updateFilter('city_id', e.target.value);
                        updateFilter('area_id', '');
                    }}
                    className="h-10 w-full rounded-xl border border-zinc-200 bg-[#F8F9FC] px-3 text-xs font-semibold outline-none transition focus:border-[#19326A]"
                >
                    <option value="">كل المدن والمحافظات</option>
                    {cities.map((c) => (
                        <option key={c.id} value={c.id}>
                            {c.name}
                        </option>
                    ))}
                </select>
            </div>

            {areas.length > 0 && (
                <div>
                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">المنطقة / الحي</label>
                    <select
                        value={filters.area_id}
                        onChange={(e) => updateFilter('area_id', e.target.value)}
                        className="h-10 w-full rounded-xl border border-zinc-200 bg-[#F8F9FC] px-3 text-xs font-semibold outline-none transition focus:border-[#19326A]"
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

            {/* Rental Duration / Unit */}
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
                                    ? 'bg-[#19326A] text-white shadow-xs'
                                    : 'border border-zinc-200 bg-[#F8F9FC] text-zinc-700 hover:bg-zinc-100'
                            }`}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>
            </div>

            {/* Bedrooms count */}
            <div className="grid grid-cols-2 gap-2">
                <div>
                    <label className="mb-1 block text-xs font-bold text-zinc-700">عدد الغرف</label>
                    <select
                        value={filters.bedrooms}
                        onChange={(e) => updateFilter('bedrooms', e.target.value)}
                        className="h-10 w-full rounded-xl border border-zinc-200 bg-[#F8F9FC] px-2.5 text-xs outline-none transition focus:border-[#19326A]"
                    >
                        <option value="">الكل</option>
                        <option value="1">1 غرفة</option>
                        <option value="2">غرفتان</option>
                        <option value="3">3 غرف</option>
                        <option value="4">+4 غرف</option>
                    </select>
                </div>
                <div>
                    <label className="mb-1 block text-xs font-bold text-zinc-700">نوع التشطيب</label>
                    <select
                        value={filters.finishing_type}
                        onChange={(e) => updateFilter('finishing_type', e.target.value)}
                        className="h-10 w-full rounded-xl border border-zinc-200 bg-[#F8F9FC] px-2.5 text-xs outline-none transition focus:border-[#19326A]"
                    >
                        <option value="">الكل</option>
                        <option value="super_lux">سوبر لوكس</option>
                        <option value="lux">لوكس</option>
                        <option value="semi_finished">نصف تشطيب</option>
                        <option value="core_shell">على الطوب الأحمر</option>
                        <option value="furnished">مفروش بالكامل</option>
                        <option value="furnished_modern">مفروش مودرن</option>
                        <option value="furnished_classic">مفروش كلاسيك</option>
                    </select>
                </div>
            </div>

            {/* Dynamic Marketplace Custom Fields */}
            {filterableDynamicFields.map((field) => (
                <div key={field.key}>
                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">{field.name || field.label}</label>
                    {Array.isArray(field.options) && field.options.length > 0 ? (
                        <select
                            value={customFields[field.key] || ''}
                            onChange={(e) => {
                                setCustomFields((prev) => ({ ...prev, [field.key]: e.target.value }));
                                updateFilter('page', 1);
                            }}
                            className="h-10 w-full rounded-xl border border-zinc-200 bg-[#F8F9FC] px-3 text-xs outline-none transition focus:border-[#19326A]"
                        >
                            <option value="">الكل</option>
                            {field.options.map((opt) => (
                                <option key={opt} value={opt}>
                                    {opt}
                                </option>
                            ))}
                        </select>
                    ) : (
                        <input
                            type="text"
                            value={customFields[field.key] || ''}
                            onChange={(e) => {
                                setCustomFields((prev) => ({ ...prev, [field.key]: e.target.value }));
                                updateFilter('page', 1);
                            }}
                            className="h-10 w-full rounded-xl border border-zinc-200 bg-[#F8F9FC] px-3 text-xs outline-none transition focus:border-[#19326A]"
                        />
                    )}
                </div>
            ))}

            {/* Checkbox Toggles */}
            <div className="space-y-2 border-t border-zinc-100 pt-3">
                {[
                    { key: 'direct_owner_only', label: 'مالك مباشر فقط (بدون وسيط)' },
                    { key: 'is_for_expats', label: 'سكن للمغتربين' },
                    { key: 'is_for_students', label: 'سكن للطلبة' },
                    { key: 'is_b2b_ready', label: 'جاهز للشركات B2B' },
                    { key: 'pets_allowed', label: 'مسموح بالحيوانات الأليفة' },
                    { key: 'has_parking', label: 'يوجد موقف سيارة' },
                ].map((toggle) => (
                    <label
                        key={toggle.key}
                        className={`flex cursor-pointer items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition ${
                            filters[toggle.key] ? 'border border-[#19326A]/20 bg-[#EEF2FA] text-[#19326A]' : 'bg-[#F8F9FC] text-zinc-700 hover:bg-zinc-100'
                        }`}
                    >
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

    if (notFound) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-16 text-center">
                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-10 shadow-xs">
                    <Building2 className="mx-auto h-12 w-12 text-[#E68A2E]" />
                    <h1 className="mt-3 text-xl font-extrabold text-[#19326A]">السوق غير متاح حالياً</h1>
                    <p className="mt-1 text-sm text-zinc-500">
                        قد يكون هذا السوق قيد التجهيز أو تم نقل إعلاناته، يمكنك استكشاف كافة الوحدات عبر البحث الشامل.
                    </p>
                    <div className="mt-6 flex flex-wrap justify-center gap-3">
                        <Link
                            to="/search"
                            className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                        >
                            <Search className="h-4 w-4" />
                            <span>البحث الشامل</span>
                        </Link>
                        <Link
                            to="/"
                            className="inline-flex items-center gap-2 rounded-xl border border-[#E5E7EB] bg-white px-6 py-2.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-50"
                        >
                            العودة للرئيسية
                        </Link>
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="min-h-screen bg-[#F8F9FC]">
            {/* 1. COMPACT ARCHITECTURAL 3D COVERFLOW HERO */}
            <section className="relative overflow-hidden bg-[#122550] py-5 text-white sm:py-7">
                <img
                    src={marketplace?.image || '/images/hero-bg.webp'}
                    alt=""
                    aria-hidden="true"
                    fetchPriority="high"
                    className="pointer-events-none absolute inset-0 h-full w-full select-none object-cover object-center"
                />
                <div className="absolute inset-0 bg-gradient-to-b from-[#122550]/90 via-[#19326A]/85 to-[#122550]/95" />

                <div className="relative w-full px-4 sm:px-6 lg:px-8 2xl:px-10">
                    {/* Breadcrumbs */}
                    <nav aria-label="مسار التنقل" className="mb-2.5 flex flex-wrap items-center gap-1.5 text-xs font-semibold text-white/70">
                        <Link to="/" className="transition hover:text-white">
                            الرئيسية
                        </Link>
                        <ChevronLeft className="h-3.5 w-3.5 text-white/40" />
                        <span>الأسواق</span>
                        <ChevronLeft className="h-3.5 w-3.5 text-white/40" />
                        <span className="font-bold text-[#E68A2E]">{marketplaceDisplayName || '...'}</span>
                    </nav>

                    <div className="grid grid-cols-1 items-center gap-5 lg:grid-cols-12 lg:gap-8">
                        {/* Start Column: Identity, Inline Stats, Search & Quick Filters */}
                        <div className="text-start lg:col-span-7">
                            <span className="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3.5 py-0.5 text-[11px] font-extrabold text-white shadow-xs backdrop-blur-xs">
                                <Sparkles className="h-3 w-3 text-[#E68A2E]" />
                                المنصة الأولى الموثقة للإيجارات
                            </span>

                            <h1 className="mt-2 text-2xl font-black text-white sm:text-3xl lg:leading-tight">
                                {marketplaceDisplayName || (
                                    <span className="inline-block h-8 w-44 animate-pulse rounded-xl bg-white/15 align-middle" />
                                )}
                            </h1>
                            <p className="mt-1.5 max-w-2xl text-xs font-medium leading-relaxed text-white/80 sm:text-sm">
                                تصفح مئات الوحدات والخيارات المتاحة للإيجار المباشر بضمان منصة إيجاركو المعتمدة
                            </p>

                            {/* Sleek Inline Marketplace Stats */}
                            <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-bold text-white/85 tabular-nums">
                                <span>
                                    <strong className="font-black text-white">{totalMarketplaceAds.toLocaleString('en-US')}</strong>{' '}
                                    <span className="text-white/70">إعلان متاح</span>
                                </span>
                                <span aria-hidden="true" className="h-3.5 w-px bg-white/20" />
                                <span>
                                    <strong className="font-black text-[#F5B056]">{categoriesCount.toLocaleString('en-US')}</strong>{' '}
                                    <span className="text-white/70">فئة متخصصة</span>
                                </span>
                                <span aria-hidden="true" className="h-3.5 w-px bg-white/20" />
                                <span>
                                    <strong className="font-black text-white">{citiesCount.toLocaleString('en-US')}</strong>{' '}
                                    <span className="text-white/70">مدينة مغطاة</span>
                                </span>
                            </div>

                            {/* Integrated Search Box */}
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    const nextParams = new URLSearchParams(searchParams);
                                    const trimmedQ = filters.q.trim();
                                    if (trimmedQ) {
                                        nextParams.set('q', trimmedQ);
                                    } else {
                                        nextParams.delete('q');
                                    }
                                    if (filters.city_id) {
                                        nextParams.set('city_id', String(filters.city_id));
                                    } else {
                                        nextParams.delete('city_id');
                                    }
                                    nextParams.delete('page');
                                    setSearchParams(nextParams);
                                    updateFilter('page', 1);
                                }}
                                className="mt-4 max-w-2xl rounded-2xl border border-white/20 bg-white/95 p-1.5 shadow-xl backdrop-blur-md"
                            >
                                <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <div className="relative flex-1">
                                        <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                        <input
                                            type="text"
                                            value={filters.q}
                                            onChange={(e) => updateFilter('q', e.target.value)}
                                            aria-label="ابحث في السوق بالمنطقة أو اسم الكمبوند أو نوع الوحدة"
                                            placeholder="ابحث بالمنطقة، اسم الكمبوند، أو نوع الوحدة..."
                                            className="h-10 w-full rounded-xl bg-transparent pe-3 ps-9 text-xs font-bold text-zinc-900 outline-none placeholder:text-zinc-400"
                                        />
                                    </div>

                                    <div className="hidden h-6 w-px bg-zinc-200 sm:block" />

                                    <div className="flex items-center gap-2 sm:w-44">
                                        <MapPin className="h-4 w-4 shrink-0 text-zinc-400" />
                                        <select
                                            value={filters.city_id}
                                            onChange={(e) => {
                                                updateFilter('city_id', e.target.value);
                                                updateFilter('area_id', '');
                                            }}
                                            aria-label="اختر المدينة"
                                            className="h-10 w-full rounded-xl bg-transparent px-2 text-xs font-bold text-zinc-800 outline-none"
                                        >
                                            <option value="">كل المدن</option>
                                            {cities.map((c) => (
                                                <option key={c.id} value={c.id}>
                                                    {c.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <button
                                        type="submit"
                                        className="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-[#19326A] px-5 text-xs font-extrabold text-white transition hover:bg-[#122550]"
                                    >
                                        <Search className="h-3.5 w-3.5" />
                                        <span>بحث</span>
                                    </button>
                                </div>
                            </form>

                            {/* Quick Feature Pills */}
                            <div className="mt-3 flex flex-wrap items-center justify-start gap-1.5">
                                {quickFeaturePills.map((pill) => {
                                    const active = Boolean(filters[pill.key]);
                                    return (
                                        <button
                                            key={pill.key}
                                            type="button"
                                            onClick={() => updateFilter(pill.key, !active)}
                                            className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold transition ${
                                                active
                                                    ? 'bg-[#C9731C] text-white shadow-xs'
                                                    : 'border border-white/20 bg-white/10 text-white/90 hover:bg-white/20'
                                            }`}
                                        >
                                            {active && <CheckCircle2 className="h-3 w-3" />}
                                            <span>{pill.label}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        {/* End Column: Auto-Orbiting 3D Coverflow Showcase */}
                        <div className="flex justify-center lg:col-span-5 lg:justify-end">
                            <MarketplaceHeroShowcase3D
                                ads={showcaseAds}
                                marketplaceName={marketplaceDisplayName}
                                loading={loading && !isMetaCurrent}
                            />
                        </div>
                    </div>
                </div>
            </section>

            {/* 2. CATEGORY PILLS BAR (Quick Filters) */}
            {categories.length > 0 && (
                <div className="border-b border-zinc-200/70 bg-white py-3 shadow-2xs">
                    <div className="w-full px-4 sm:px-6 lg:px-8 2xl:px-10">
                        <div className="flex items-center gap-2 overflow-x-auto pb-1 text-xs font-bold scrollbar-none">
                            <button
                                type="button"
                                onClick={() => updateFilter('category_id', '')}
                                className={`shrink-0 rounded-xl px-4 py-2 transition ${
                                    !filters.category_id
                                        ? 'bg-[#19326A] text-white shadow-xs'
                                        : 'border border-zinc-200 bg-[#F8F9FC] text-zinc-700 hover:border-zinc-300 hover:bg-zinc-100'
                                }`}
                            >
                                كل الفئات
                            </button>
                            {categories.map((cat) => (
                                <button
                                    key={cat.id}
                                    type="button"
                                    onClick={() => updateFilter('category_id', String(cat.id) === String(filters.category_id) ? '' : cat.id)}
                                    className={`shrink-0 rounded-xl px-4 py-2 transition ${
                                        String(filters.category_id) === String(cat.id)
                                            ? 'bg-[#19326A] text-white shadow-xs'
                                            : 'border border-zinc-200 bg-[#F8F9FC] text-zinc-700 hover:border-zinc-300 hover:bg-zinc-100'
                                    }`}
                                >
                                    {cat.name}
                                </button>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            {/* 3. SEAMLESS DUAL-TRACK INFINITE MARQUEE PARTNERS (DB ONLY) */}
            {Array.isArray(metaData?.featured_partners) && metaData.featured_partners.length > 0 && (
                <section className="border-b border-zinc-200/60 bg-[#FAF8F2] py-7">
                    <div className="mb-4 w-full px-4 text-center sm:px-6 lg:px-8 2xl:px-10">
                        <h2 className="text-lg font-black text-[#19326A] sm:text-xl">
                            <span className="text-[#E68A2E]">شركاؤنا</span> المميزون
                        </h2>
                        <p className="mt-0.5 text-xs font-semibold text-zinc-500">
                            نعتز بشراكتنا مع كبرى شركات التطوير العقاري وإدارة الأصول في مصر
                        </p>
                    </div>

                    <PartnerMarquee apiPartners={metaData.featured_partners} compact keyPrefix="mp" />
                </section>
            )}

            {/* 4. MAIN ADS EXPLORER (Sidebar Filters + Results Grid) */}
            <main className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
                {/* Top Promo Banner if available */}
                {topBanner && !bannerHidden && (
                    <div className="mb-8 overflow-hidden rounded-2xl shadow-sm">
                        <Link to={topBanner.link || '#'} className="block aspect-[16/5] w-full overflow-hidden sm:aspect-[21/6]">
                            <img
                                src={topBanner.image}
                                alt="بانر ترويجي"
                                onError={() => setBannerHidden(true)}
                                className="h-full w-full object-cover transition hover:scale-[1.01]"
                            />
                        </Link>
                    </div>
                )}

                {/* Grid Layout: Sidebar on Right (start), Results on Left (end) */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    {/* Desktop Sidebar (Sticky while scrolling) */}
                    <aside className="hidden lg:col-span-3 lg:block sticky top-24 self-start max-h-[calc(100vh-7rem)] overflow-y-auto scrollbar-none">{FilterPanel}</aside>

                    {/* Main Results Container */}
                    <section className="lg:col-span-9">
                        {/* Results Toolbar */}
                        <div className="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-zinc-200/80 bg-white px-4 py-3 shadow-xs">
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => setMobileFilters(true)}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-zinc-200 bg-[#F8F9FC] px-3.5 py-1.5 text-xs font-bold text-zinc-700 lg:hidden"
                                >
                                    <Filter className="h-4 w-4" />
                                    <span>تصفية النتائج</span>
                                </button>

                                <span className="text-sm font-extrabold text-[#19326A] tabular-nums">
                                    {loading ? 'جاري تحميل الإعلانات...' : `${pagination?.total ?? ads.length} إعلان متاح`}
                                </span>
                            </div>

                            <div className="flex items-center gap-3">
                                <select
                                    value={filters.sort}
                                    onChange={(e) => updateFilter('sort', e.target.value)}
                                    className="rounded-xl border border-zinc-200 bg-[#F8F9FC] px-3 py-1.5 text-xs font-bold text-zinc-800 outline-none"
                                >
                                    <option value="latest">الترتيب: الأحدث</option>
                                    <option value="price_asc">الأقل سعراً</option>
                                    <option value="price_desc">الأعلى سعراً</option>
                                </select>

                                <div className="hidden items-center gap-1 sm:flex">
                                    <button
                                        type="button"
                                        onClick={() => setViewMode('grid')}
                                        aria-label="عرض شبكي"
                                        className={`rounded-lg p-1.5 transition ${
                                            viewMode === 'grid' ? 'bg-[#19326A] text-white shadow-xs' : 'text-zinc-400 hover:text-zinc-700'
                                        }`}
                                    >
                                        <LayoutGrid className="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setViewMode('list')}
                                        aria-label="عرض قائمة"
                                        className={`rounded-lg p-1.5 transition ${
                                            viewMode === 'list' ? 'bg-[#19326A] text-white shadow-xs' : 'text-zinc-400 hover:text-zinc-700'
                                        }`}
                                    >
                                        <List className="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* Ads Content Area */}
                        {loading ? (
                            <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                                {Array.from({ length: 8 }).map((_, i) => (
                                    <SkeletonCard key={i} />
                                ))}
                            </div>
                        ) : ads.length === 0 ? (
                            <div className="rounded-2xl border border-zinc-200/80 bg-white p-12 text-center shadow-xs">
                                <div className="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-[#FAF8F2] text-[#E68A2E]">
                                    <Building2 className="h-7 w-7" />
                                </div>
                                <h3 className="text-base font-extrabold text-[#19326A]">لا توجد إعلانات مطابقة لخيارات البحث الحالية</h3>
                                <p className="mt-1 text-xs text-zinc-500">جرب تعديل خيارات التصفية أو مسح الفلاتر لعرض كافة الوحدات</p>
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                                >
                                    <RotateCcw className="h-3.5 w-3.5" />
                                    <span>إعادة ضبط الفلاتر</span>
                                </button>
                            </div>
                        ) : (
                            <div className={viewMode === 'grid' ? 'grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4' : 'space-y-4'}>
                                {ads.map((ad, idx) => (
                                    <AdCard
                                        key={ad.id}
                                        ad={{
                                            ...ad,
                                            marketplace_name: marketplaceDisplayName,
                                            marketplace_slug: slug,
                                        }}
                                        index={idx}
                                        viewMode={viewMode}
                                    />
                                ))}
                            </div>
                        )}

                        {/* Pagination */}
                        <div className="mt-8">
                            <Pagination meta={pagination} onPageChange={(p) => updateFilter('page', p)} />
                        </div>
                    </section>
                </div>
            </main>

            {/* Mobile Filters Drawer */}
            {mobileFilters && (
                <div className="fixed inset-0 z-50 flex justify-start bg-black/40 backdrop-blur-2xs lg:hidden">
                    <div className="h-full w-80 max-w-[90vw] overflow-y-auto bg-[#F8F9FC] p-4 shadow-xl">
                        <div className="mb-4 flex items-center justify-between border-b border-zinc-200 pb-3">
                            <span className="text-sm font-extrabold text-[#19326A]">تصفية النتائج</span>
                            <button
                                type="button"
                                onClick={() => setMobileFilters(false)}
                                className="flex h-8 w-8 items-center justify-center rounded-lg bg-zinc-200/60 text-zinc-600"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        {FilterPanel}
                        <button
                            type="button"
                            onClick={() => setMobileFilters(false)}
                            className="mt-4 w-full rounded-xl bg-[#19326A] py-3 text-xs font-bold text-white shadow-xs"
                        >
                            تطبيق النتائج
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
