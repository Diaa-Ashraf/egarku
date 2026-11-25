import React, { useEffect, useState } from 'react';
import { Link, useLocation, useSearchParams } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { adsApi } from '../../api/modules/adsApi';
import { authApi } from '../../api/modules/authApi';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';
import { User, Heart, LogOut, Shield } from 'lucide-react';
import { ADVERTISER_ROLE_LABELS } from '../../constants/advertiserRoles';

export default function ClientProfilePage({ defaultTab = 'account' }) {
    const { user, refreshMe, logout, savedIds, isVendor, advertiserRole, vendorMarketplace } = useAuth();
    const location = useLocation();
    const [searchParams, setSearchParams] = useSearchParams();
    const initialTab = location.pathname === '/saved' || searchParams.get('tab') === 'saved' ? 'saved' : defaultTab;

    const [tab, setTab] = useState(initialTab);
    const [name, setName] = useState('');
    const [phone, setPhone] = useState('');
    const [savedAds, setSavedAds] = useState([]);
    const [savedLoading, setSavedLoading] = useState(false);
    const [savedPage, setSavedPage] = useState(1);
    const [savedMeta, setSavedMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [msg, setMsg] = useState('');

    useEffect(() => {
        const nextTab = location.pathname === '/saved' || searchParams.get('tab') === 'saved' ? 'saved' : defaultTab;
        setTab(nextTab);
    }, [location.pathname, searchParams, defaultTab]);

    useEffect(() => {
        if (user) {
            setName(user.name || '');
            setPhone(user.phone || '');
        }
    }, [user]);

    useEffect(() => {
        if (tab !== 'saved' || !user) return;
        let active = true;
        setSavedLoading(true);
        adsApi
            .savedAds({ page: savedPage })
            .then((res) => {
                if (!active) return;
                setSavedAds(Array.isArray(res?.data) ? res.data : []);
                setSavedMeta({
                    current_page: Number(res?.meta?.current_page || 1),
                    last_page: Number(res?.meta?.last_page || 1),
                    total: Number(res?.meta?.total ?? (Array.isArray(res?.data) ? res.data.length : 0)),
                });
            })
            .catch(() => {
                if (active) {
                    setSavedAds([]);
                }
            })
            .finally(() => {
                if (active) setSavedLoading(false);
            });

        return () => {
            active = false;
        };
    }, [tab, user, savedPage]);

    const handleTabChange = (nextTab) => {
        setTab(nextTab);
        if (location.pathname === '/profile') {
            if (nextTab === 'saved') {
                setSearchParams({ tab: 'saved' });
            } else {
                setSearchParams({});
            }
        }
    };

    const handleToggleSave = (adId, isSaved) => {
        if (!isSaved) {
            const remaining = savedAds.filter((item) => Number(item.id) !== Number(adId));
            setSavedAds(remaining);
            setSavedMeta((prev) => ({
                ...prev,
                total: Math.max(0, prev.total - 1),
            }));
            if (remaining.length === 0 && savedPage > 1) {
                setSavedPage((p) => Math.max(1, p - 1));
            }
        }
    };

    const handleUpdate = async (e) => {
        e.preventDefault();
        setMsg('');
        try {
            await authApi.updateProfile({ name, phone });
            await refreshMe();
            setMsg('تم تحديث بياناتك بنجاح.');
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر التحديث');
        }
    };

    if (!user) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-16 text-center">
                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-10 shadow-xs">
                    <Heart className="mx-auto h-10 w-10 text-rose-500" />
                    <h1 className="mt-3 text-lg font-extrabold text-[#19326A]">سجّل دخولك للوصول إلى مفضلتك وحسابك</h1>
                    <p className="mt-1 text-xs font-semibold text-zinc-500">
                        احفظ الإعلانات التي تعجبك وارجع إليها في أي وقت من أي جهاز.
                    </p>
                    <Link
                        to="/login"
                        className="mt-5 inline-flex rounded-xl bg-[#19326A] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                    >
                        تسجيل الدخول
                    </Link>
                </div>
            </div>
        );
    }

    const totalSavedCount = savedMeta.total > 0 ? savedMeta.total : savedIds.length;

    return (
        <div className="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
            <div className="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E5E7EB] bg-white p-6">
                <div className="flex items-center gap-4">
                    <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#19326A] text-xl font-extrabold text-white">
                        {user.name?.charAt(0)}
                    </div>
                    <div className="min-w-0">
                        <h1 className="text-lg font-extrabold text-[#19326A]">{user.name}</h1>
                        <p className="break-all text-xs text-zinc-500">{user.email}</p>
                        <div className="mt-2 flex flex-wrap gap-1.5">
                            <span className="rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-bold text-[#19326A]">
                                {isVendor ? 'حساب معلن' : 'باحث عن سكن / فرد'}
                            </span>
                            {isVendor && vendorMarketplace?.name && (
                                <span className="rounded-full bg-[#FDF3E7] px-2.5 py-0.5 text-[11px] font-bold text-[#C9731C]">
                                    {vendorMarketplace.name}
                                    {advertiserRole ? ` • ${ADVERTISER_ROLE_LABELS[advertiserRole] || advertiserRole}` : ''}
                                </span>
                            )}
                            {!isVendor && user.city?.name && (
                                <span className="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[11px] font-bold text-zinc-700">
                                    {user.city.name}
                                </span>
                            )}
                            {!isVendor && user.is_expat && (
                                <span className="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                    مغترب / طالب
                                </span>
                            )}
                        </div>
                    </div>
                </div>
                <button
                    type="button"
                    onClick={logout}
                    className="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50"
                >
                    <LogOut className="h-4 w-4" />
                    <span>تسجيل الخروج</span>
                </button>
            </div>

            <div className="mb-6 flex gap-2 border-b border-[#E5E7EB] pb-2">
                <button
                    type="button"
                    onClick={() => handleTabChange('account')}
                    className={`inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold transition ${
                        tab === 'account' ? 'bg-[#19326A] text-white' : 'text-zinc-600 hover:bg-zinc-100'
                    }`}
                >
                    <User className="h-4 w-4" />
                    <span>البيانات الشخصية</span>
                </button>
                <button
                    type="button"
                    onClick={() => handleTabChange('saved')}
                    className={`inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold transition ${
                        tab === 'saved' ? 'bg-[#19326A] text-white' : 'text-zinc-600 hover:bg-zinc-100'
                    }`}
                >
                    <Heart className="h-4 w-4" />
                    <span>الإعلانات المحفوظة</span>
                    {totalSavedCount > 0 && (
                        <span
                            className={`rounded-full px-1.5 py-0.5 text-[10px] font-extrabold tabular-nums ${
                                tab === 'saved' ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-600'
                            }`}
                        >
                            {totalSavedCount}
                        </span>
                    )}
                </button>
            </div>

            {tab === 'account' && (
                <form onSubmit={handleUpdate} className="max-w-lg space-y-4 rounded-2xl border border-[#E5E7EB] bg-white p-6">
                    {msg && <div className="rounded-xl bg-emerald-50 p-3 text-xs font-bold text-emerald-700">{msg}</div>}
                    <div>
                        <label className="mb-1 block text-xs font-bold text-zinc-700">الاسم</label>
                        <input
                            type="text"
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                            className="w-full rounded-xl border border-[#E5E7EB] px-3 py-2 text-sm outline-none focus:border-[#19326A]"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-bold text-zinc-700">رقم الهاتف</label>
                        <input
                            type="text"
                            value={phone}
                            onChange={(e) => setPhone(e.target.value)}
                            className="w-full rounded-xl border border-[#E5E7EB] px-3 py-2 text-sm outline-none focus:border-[#19326A]"
                        />
                    </div>
                    <button
                        type="submit"
                        className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                    >
                        <Shield className="h-4 w-4" />
                        <span>حفظ التغييرات</span>
                    </button>
                </form>
            )}

            {tab === 'saved' && (
                <div className="space-y-6">
                    {savedLoading ? (
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {Array.from({ length: 6 }).map((_, idx) => (
                                <SkeletonCard key={idx} />
                            ))}
                        </div>
                    ) : savedAds.length === 0 ? (
                        <div className="rounded-2xl border border-dashed border-[#E5E7EB] bg-white p-12 text-center">
                            <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-500">
                                <Heart className="h-6 w-6" />
                            </span>
                            <h2 className="mt-4 text-base font-extrabold text-[#19326A]">لا توجد إعلانات محفوظة بعد</h2>
                            <p className="mt-1 text-xs font-semibold text-zinc-500">
                                اضغط على أيقونة القلب في أي إعلان يعجبك لحفظه هنا والرجوع إليه بسهولة لاحقاً.
                            </p>
                            <Link
                                to="/m/real-estate"
                                className="mt-5 inline-flex rounded-xl bg-[#19326A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                            >
                                تصفح الإعلانات المتاحة
                            </Link>
                        </div>
                    ) : (
                        <>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {savedAds.map((ad, idx) => (
                                    <AdCard key={ad.id} ad={ad} index={idx} onToggleSave={handleToggleSave} />
                                ))}
                            </div>

                            {savedMeta.last_page > 1 && (
                                <div className="flex items-center justify-center gap-2 pt-2">
                                    <button
                                        type="button"
                                        disabled={savedPage <= 1}
                                        onClick={() => setSavedPage((p) => Math.max(1, p - 1))}
                                        className="rounded-xl border border-[#E5E7EB] bg-white px-4 py-2 text-xs font-bold text-zinc-700 transition hover:border-[#19326A] disabled:opacity-40"
                                    >
                                        السابق
                                    </button>
                                    <span className="px-3 text-xs font-bold text-zinc-600 tabular-nums">
                                        صفحة {savedMeta.current_page} من {savedMeta.last_page}
                                    </span>
                                    <button
                                        type="button"
                                        disabled={savedPage >= savedMeta.last_page}
                                        onClick={() => setSavedPage((p) => Math.min(savedMeta.last_page, p + 1))}
                                        className="rounded-xl border border-[#E5E7EB] bg-white px-4 py-2 text-xs font-bold text-zinc-700 transition hover:border-[#19326A] disabled:opacity-40"
                                    >
                                        التالي
                                    </button>
                                </div>
                            )}
                        </>
                    )}
                </div>
            )}
        </div>
    );
}
