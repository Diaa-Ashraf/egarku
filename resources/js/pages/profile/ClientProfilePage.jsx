import React, { useEffect, useState } from 'react';
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { useAuth } from '../../contexts/AuthContext';
import { useAppConfig } from '../../contexts/AppContext';
import { adsApi } from '../../api/modules/adsApi';
import { authApi } from '../../api/modules/authApi';
import { featuresApi } from '../../api/modules/featuresApi';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';
import { ArrowLeft, Bell, Building2, Camera, Flag, User, Heart, Lock, LogOut, Shield, Trash2 } from 'lucide-react';
import { ADVERTISER_ROLE_LABELS } from '../../constants/advertiserRoles';

export default function ClientProfilePage({ defaultTab = 'account' }) {
    const { user, refreshMe, logout, clearSession, savedIds, isVendor, advertiserRole, vendorMarketplace } = useAuth();
    const { isFeatureLive } = useAppConfig();
    const location = useLocation();
    const navigate = useNavigate();
    const reduceMotion = useReducedMotion();
    const [searchParams, setSearchParams] = useSearchParams();
    const urlTab = searchParams.get('tab');
    const initialTab =
        location.pathname === '/saved' || urlTab === 'saved'
            ? 'saved'
            : urlTab === 'security'
              ? 'security'
              : urlTab === 'reports'
                ? 'reports'
                : defaultTab;

    const [tab, setTab] = useState(initialTab);
    const [name, setName] = useState('');
    const [phone, setPhone] = useState('');
    const [avatarBusy, setAvatarBusy] = useState(false);
    const [savedAds, setSavedAds] = useState([]);
    const [savedLoading, setSavedLoading] = useState(false);
    const [savedPage, setSavedPage] = useState(1);
    const [savedMeta, setSavedMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [myReports, setMyReports] = useState([]);
    const [reportsLoading, setReportsLoading] = useState(false);
    const [reportsPage, setReportsPage] = useState(1);
    const [reportsMeta, setReportsMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [msg, setMsg] = useState('');
    const [profileError, setProfileError] = useState('');
    const [pwForm, setPwForm] = useState({ current_password: '', password: '', password_confirmation: '' });
    const [pwMsg, setPwMsg] = useState('');
    const [pwError, setPwError] = useState('');
    const [deletePassword, setDeletePassword] = useState('');
    const [deleteError, setDeleteError] = useState('');
    const [contractsCount, setContractsCount] = useState(0);

    useEffect(() => {
        const qTab = searchParams.get('tab');
        const nextTab =
            location.pathname === '/saved' || qTab === 'saved'
                ? 'saved'
                : qTab === 'security'
                  ? 'security'
                  : qTab === 'reports'
                    ? 'reports'
                    : defaultTab;
        setTab(nextTab);
    }, [location.pathname, searchParams, defaultTab]);

    useEffect(() => {
        if (user) {
            setName(user.name || '');
            setPhone(user.phone || '');
            if (isFeatureLive('electronic_contracts')) {
                featuresApi
                    .getContracts({ per_page: 1 })
                    .then((res) => {
                        const total = res?.meta?.total ?? res?.total ?? (Array.isArray(res?.data) ? res.data.length : 0);
                        setContractsCount(Number(total || 0));
                    })
                    .catch(() => setContractsCount(0));
            }
        }
    }, [user, isFeatureLive]);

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

    useEffect(() => {
        if (tab !== 'reports' || !user) return;
        let active = true;
        setReportsLoading(true);
        adsApi
            .myReports(reportsPage)
            .then((res) => {
                if (!active) return;
                const payload = res?.data || {};
                setMyReports(Array.isArray(payload.items) ? payload.items : []);
                setReportsMeta({
                    current_page: Number(payload?.meta?.current_page || 1),
                    last_page: Number(payload?.meta?.last_page || 1),
                    total: Number(payload?.meta?.total || 0),
                });
            })
            .catch(() => {
                if (active) setMyReports([]);
            })
            .finally(() => {
                if (active) setReportsLoading(false);
            });

        return () => {
            active = false;
        };
    }, [tab, user, reportsPage]);

    const handleTabChange = (nextTab) => {
        setTab(nextTab);
        setMsg('');
        setProfileError('');
        if (location.pathname === '/profile') {
            if (nextTab === 'saved' || nextTab === 'security' || nextTab === 'reports') {
                setSearchParams({ tab: nextTab });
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
        setProfileError('');
        try {
            await authApi.updateProfile({ name, phone });
            await refreshMe();
            setMsg('تم تحديث بياناتك بنجاح.');
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setProfileError(firstErr || err?.response?.data?.message || 'تعذر تحديث البيانات.');
        }
    };

    const handleAvatarChange = async (e) => {
        const inputEl = e.target;
        const file = inputEl.files?.[0];
        if (!file) return;
        setAvatarBusy(true);
        setMsg('');
        setProfileError('');
        try {
            const fd = new FormData();
            fd.append('avatar', file);
            await authApi.updateAvatar(fd);
            await refreshMe();
            setMsg('تم تحديث الصورة الشخصية بنجاح.');
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setProfileError(firstErr || err?.response?.data?.message || 'تعذر رفع الصورة الشخصية.');
        } finally {
            inputEl.value = '';
            setAvatarBusy(false);
        }
    };

    const handlePasswordUpdate = async (e) => {
        e.preventDefault();
        setPwMsg('');
        setPwError('');
        try {
            const res = await authApi.updatePassword(pwForm);
            setPwMsg(res?.message || 'تم تغيير كلمة المرور بنجاح.');
            setPwForm({ current_password: '', password: '', password_confirmation: '' });
            clearSession();
            navigate('/login');
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setPwError(firstErr || err?.response?.data?.message || 'تعذر تغيير كلمة المرور.');
        }
    };

    const handleDeleteAccount = async (e) => {
        e.preventDefault();
        setDeleteError('');
        if (!window.confirm('هل أنت متأكد من حذف حسابك نهائياً؟ لا يمكن التراجع عن هذا الإجراء.')) return;
        try {
            await authApi.deleteAccount(deletePassword);
            clearSession();
            navigate('/');
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setDeleteError(firstErr || err?.response?.data?.message || 'تعذر حذف الحساب. تأكد من كلمة المرور.');
        }
    };

    if (!user) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-16 text-center">
                <motion.div
                    initial={reduceMotion ? false : { opacity: 0, y: 10 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
                    className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs sm:p-10"
                >
                    <Heart className="mx-auto h-10 w-10 text-rose-500" />
                    <h1 className="mt-3 text-lg font-extrabold text-[#19326A]">سجّل دخولك للوصول إلى مفضلتك وحسابك</h1>
                    <p className="mt-1 text-xs font-semibold text-zinc-500">
                        احفظ الإعلانات التي تعجبك وارجع إليها في أي وقت من أي جهاز.
                    </p>
                    <Link
                        to="/login"
                        className="mt-5 inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                    >
                        تسجيل الدخول
                    </Link>
                </motion.div>
            </div>
        );
    }

    const totalSavedCount = savedMeta.total > 0 ? savedMeta.total : savedIds.length;

    return (
        <div className="w-full px-4 py-10 sm:px-6 lg:px-8 2xl:px-10">
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 10 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
                className="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6"
            >
                <div className="flex min-w-0 items-center gap-4">
                    <label className="group relative flex h-14 w-14 shrink-0 cursor-pointer items-center justify-center rounded-2xl bg-[#19326A] text-xl font-extrabold text-white focus-within:ring-2 focus-within:ring-[#E68A2E]">
                        {user.avatar_url ? (
                            <img src={user.avatar_url} alt={user.name} className="h-full w-full rounded-2xl object-cover" />
                        ) : (
                            <span>{user.name?.charAt(0)}</span>
                        )}
                        <span className="absolute -bottom-1 -end-1 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-[#E68A2E] text-white shadow-xs transition sm:opacity-0 sm:group-hover:opacity-100">
                            <Camera className="h-3 w-3" />
                        </span>
                        <input
                            type="file"
                            aria-label="تغيير الصورة الشخصية"
                            accept="image/jpeg,image/png,image/webp"
                            disabled={avatarBusy}
                            onChange={handleAvatarChange}
                            className="sr-only"
                        />
                    </label>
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
                <div className="flex flex-wrap items-center gap-2">
                    {isFeatureLive('credit_score') && (
                        <Link
                            to="/credit-score"
                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#19326A]/25 bg-[#EEF2FA] px-3.5 py-2 text-xs font-extrabold text-[#19326A] transition hover:border-[#19326A]"
                        >
                            <Shield className="h-4 w-4 text-[#E68A2E]" />
                            <span>التقييم الائتماني الإيجاري</span>
                        </Link>
                    )}
                    <Link
                        to="/notifications"
                        className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#19326A]/20 bg-white px-3.5 py-2 text-xs font-extrabold text-[#19326A] transition hover:border-[#19326A] hover:bg-[#EEF2FA]"
                    >
                        <Bell aria-hidden="true" className="h-4 w-4 text-[#E68A2E]" />
                        <span>الإشعارات</span>
                    </Link>
                    <Link
                        to="/inspections"
                        className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E68A2E]/35 bg-[#FFF4E5] px-3.5 py-2 text-xs font-extrabold text-[#B45309] transition hover:border-[#E68A2E]"
                    >
                        <Camera className="h-4 w-4 text-[#E68A2E]" />
                        <span>محاضر الاستلام المصوّرة</span>
                    </Link>
                    <button
                        type="button"
                        onClick={logout}
                        className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-rose-200 px-3.5 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50"
                    >
                        <LogOut className="h-4 w-4" />
                        <span>تسجيل الخروج</span>
                    </button>
                </div>
            </motion.div>

            {msg && (
                <div role="status" aria-live="polite" className="mb-4 rounded-xl bg-emerald-50 p-3 text-xs font-bold text-emerald-700">
                    {msg}
                </div>
            )}
            {profileError && (
                <div role="alert" className="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-700">
                    {profileError}
                </div>
            )}

            <div className="mb-6 flex flex-wrap gap-2 border-b border-[#E5E7EB] pb-2">
                <button
                    type="button"
                    onClick={() => handleTabChange('account')}
                    className={`inline-flex min-h-[40px] items-center gap-1.5 rounded-xl px-4 py-2.5 text-xs font-bold transition ${
                        tab === 'account' ? 'bg-[#19326A] text-white' : 'text-zinc-600 hover:bg-zinc-100'
                    }`}
                >
                    <User className="h-4 w-4" />
                    <span>البيانات الشخصية</span>
                </button>
                <button
                    type="button"
                    onClick={() => handleTabChange('saved')}
                    className={`inline-flex min-h-[40px] items-center gap-1.5 rounded-xl px-4 py-2.5 text-xs font-bold transition ${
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
                <button
                    type="button"
                    onClick={() => handleTabChange('security')}
                    className={`inline-flex min-h-[40px] items-center gap-1.5 rounded-xl px-4 py-2.5 text-xs font-bold transition ${
                        tab === 'security' ? 'bg-[#19326A] text-white' : 'text-zinc-600 hover:bg-zinc-100'
                    }`}
                >
                    <Lock className="h-4 w-4" />
                    <span>الأمان وكلمة المرور</span>
                </button>
                <button
                    type="button"
                    onClick={() => handleTabChange('reports')}
                    className={`inline-flex min-h-[40px] items-center gap-1.5 rounded-xl px-4 py-2.5 text-xs font-bold transition ${
                        tab === 'reports' ? 'bg-[#19326A] text-white' : 'text-zinc-600 hover:bg-zinc-100'
                    }`}
                >
                    <Flag className="h-4 w-4" />
                    <span>بلاغاتي</span>
                </button>
            </div>

            <AnimatePresence mode="wait">
                <motion.div
                    key={tab}
                    initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={reduceMotion ? undefined : { opacity: 0, y: -4 }}
                    transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                >
                    {tab === 'account' && (
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <form onSubmit={handleUpdate} className="space-y-4 rounded-2xl border border-[#E5E7EB] bg-white p-6 lg:col-span-7">
                                <div>
                                    <label htmlFor="profile-name" className="mb-1 block text-xs font-bold text-zinc-700">
                                        الاسم
                                    </label>
                                    <input
                                        id="profile-name"
                                        type="text"
                                        value={name}
                                        onChange={(e) => setName(e.target.value)}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] px-3 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="profile-phone" className="mb-1 block text-xs font-bold text-zinc-700">
                                        رقم الهاتف
                                    </label>
                                    <input
                                        id="profile-phone"
                                        type="tel"
                                        dir="ltr"
                                        value={phone}
                                        onChange={(e) => setPhone(e.target.value)}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] px-3 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    className="inline-flex min-h-[40px] items-center gap-2 rounded-xl bg-[#19326A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                                >
                                    <Shield className="h-4 w-4" />
                                    <span>حفظ التغييرات</span>
                                </button>
                            </form>

                            <div className="flex flex-col justify-between rounded-2xl border border-[#E5E7EB] bg-white p-6 lg:col-span-5">
                                <div>
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EEF2FA] px-3 py-1 text-[11px] font-bold text-[#19326A]">
                                        <Building2 className="h-3.5 w-3.5 text-[#E68A2E]" />
                                        <span>حسابات الشركات (B2B)</span>
                                    </span>
                                    <h2 className="mt-3 text-base font-extrabold text-[#19326A]">بوابة سكن الشركات والموظفين</h2>
                                    <p className="mt-1.5 text-xs leading-relaxed text-zinc-600">
                                        هل تستأجر لشركتك أو فريق عملك؟ سجل حساب الشركة وأرسل طلبات السكن الجماعي وتابع التخصيص والفواتير المجمعة.
                                    </p>
                                </div>
                                <div className="mt-5 flex flex-wrap gap-2">
                                    <Link
                                        to="/b2b"
                                        className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[#19326A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#122550]"
                                    >
                                        <span>الدخول لبوابة سكن الشركات</span>
                                        <ArrowLeft className="h-3.5 w-3.5" />
                                    </Link>
                                    {isFeatureLive('electronic_contracts') && (
                                        <Link
                                            to="/contracts"
                                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E5E7EB] px-4 py-2 text-xs font-bold text-zinc-700 transition hover:border-[#19326A]"
                                        >
                                            <span>عقودي</span>
                                            {contractsCount > 0 && (
                                                <span className="rounded-full bg-[#EEF2FA] px-2 py-0.5 text-[11px] font-extrabold text-[#19326A] tabular-nums">
                                                    {contractsCount}
                                                </span>
                                            )}
                                        </Link>
                                    )}
                                </div>
                            </div>
                        </div>
                    )}

                    {tab === 'security' && (
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                            <form onSubmit={handlePasswordUpdate} className="space-y-4 rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <h2 className="flex items-center gap-2 text-base font-extrabold text-[#19326A]">
                                    <Lock className="h-4 w-4 text-[#E68A2E]" />
                                    <span>تغيير كلمة المرور</span>
                                </h2>
                                {pwMsg && (
                                    <div role="status" className="rounded-xl bg-emerald-50 p-3 text-xs font-bold text-emerald-700">
                                        {pwMsg}
                                    </div>
                                )}
                                {pwError && (
                                    <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-700">
                                        {pwError}
                                    </div>
                                )}
                                <div>
                                    <label htmlFor="pw-current" className="mb-1 block text-xs font-bold text-zinc-700">
                                        كلمة المرور الحالية
                                    </label>
                                    <input
                                        id="pw-current"
                                        type="password"
                                        required
                                        value={pwForm.current_password}
                                        onChange={(e) => setPwForm({ ...pwForm, current_password: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="pw-new" className="mb-1 block text-xs font-bold text-zinc-700">
                                        كلمة المرور الجديدة (8 أحرف على الأقل)
                                    </label>
                                    <input
                                        id="pw-new"
                                        type="password"
                                        required
                                        minLength={8}
                                        value={pwForm.password}
                                        onChange={(e) => setPwForm({ ...pwForm, password: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="pw-confirm" className="mb-1 block text-xs font-bold text-zinc-700">
                                        تأكيد كلمة المرور الجديدة
                                    </label>
                                    <input
                                        id="pw-confirm"
                                        type="password"
                                        required
                                        minLength={8}
                                        value={pwForm.password_confirmation}
                                        onChange={(e) => setPwForm({ ...pwForm, password_confirmation: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    className="inline-flex h-10 items-center gap-2 rounded-xl bg-[#19326A] px-5 text-xs font-bold text-white transition hover:bg-[#122550]"
                                >
                                    <span>تحديث كلمة المرور</span>
                                </button>
                            </form>

                            <form onSubmit={handleDeleteAccount} className="space-y-4 rounded-2xl border border-rose-200 bg-white p-6">
                                <h2 className="flex items-center gap-2 text-base font-extrabold text-rose-700">
                                    <Trash2 className="h-4 w-4" />
                                    <span>حذف الحساب نهائياً</span>
                                </h2>
                                <p className="text-xs leading-relaxed text-zinc-600">
                                    سيتم حذف حسابك وإنهاء جميع جلسات الدخول بشكل دائم. يرجى إدخال كلمة المرور للتأكيد.
                                </p>
                                {deleteError && (
                                    <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-700">
                                        {deleteError}
                                    </div>
                                )}
                                <div>
                                    <label htmlFor="delete-pw" className="mb-1 block text-xs font-bold text-zinc-700">
                                        كلمة المرور للتأكيد
                                    </label>
                                    <input
                                        id="delete-pw"
                                        type="password"
                                        required
                                        value={deletePassword}
                                        onChange={(e) => setDeletePassword(e.target.value)}
                                        className="h-10 w-full rounded-xl border border-rose-200 bg-[#F8F9FC] px-3 text-sm outline-none focus:border-rose-500"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    className="inline-flex h-10 items-center gap-2 rounded-xl bg-rose-600 px-5 text-xs font-bold text-white transition hover:bg-rose-700"
                                >
                                    <Trash2 className="h-4 w-4" />
                                    <span>حذف الحساب</span>
                                </button>
                            </form>
                        </div>
                    )}

                    {tab === 'saved' && (
                        <div className="space-y-6">
                            {savedLoading ? (
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                    {Array.from({ length: 8 }).map((_, idx) => (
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
                                        to="/search"
                                        className="mt-5 inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                                    >
                                        تصفح الإعلانات المتاحة
                                    </Link>
                                </div>
                            ) : (
                                <>
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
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
                                                className="min-h-[40px] rounded-xl border border-[#E5E7EB] bg-white px-4 py-2 text-xs font-bold text-zinc-700 transition hover:border-[#19326A] disabled:opacity-40"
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
                                                className="min-h-[40px] rounded-xl border border-[#E5E7EB] bg-white px-4 py-2 text-xs font-bold text-zinc-700 transition hover:border-[#19326A] disabled:opacity-40"
                                            >
                                                التالي
                                            </button>
                                        </div>
                                    )}
                                </>
                            )}
                        </div>
                    )}

                    {tab === 'reports' && (
                        <div className="space-y-4">
                            {reportsLoading ? (
                                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <SkeletonCard />
                                    <SkeletonCard />
                                </div>
                            ) : myReports.length === 0 ? (
                                <div className="rounded-2xl border border-dashed border-[#E5E7EB] bg-white p-10 text-center">
                                    <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#FFF7ED] text-[#E68A2E]">
                                        <Flag className="h-5 w-5" />
                                    </span>
                                    <h2 className="mt-3 text-base font-extrabold text-[#18181B]">لا توجد بلاغات مسجلة بعد</h2>
                                    <p className="mt-1 text-xs font-semibold text-[#52525B]">
                                        عند إبلاغك عن أي إعلان مخالف، ستظهر هنا حالة البلاغ وقرار فريق الجودة.
                                    </p>
                                </div>
                            ) : (
                                <>
                                    <div className="space-y-3">
                                        {myReports.map((rep) => {
                                            const statusCls = {
                                                pending: 'bg-[#FFF7ED] text-[#B45309] border-[#E68A2E]/35',
                                                under_review: 'bg-[#F8F9FC] text-[#18181B] border-[#E5E7EB]',
                                                confirmed_violation: 'bg-[#ECFDF5] text-[#0F766E] border-[#0F766E]/30',
                                                dismissed: 'bg-zinc-100 text-[#52525B] border-[#E5E7EB]',
                                            }[rep.status] || 'bg-zinc-100 text-[#52525B] border-[#E5E7EB]';

                                            return (
                                                <div
                                                    key={rep.id}
                                                    className="rounded-2xl border border-[#E5E7EB] bg-white p-4 sm:p-5"
                                                >
                                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                                        <div>
                                                            <div className="flex flex-wrap items-center gap-2">
                                                                <span className="text-xs font-extrabold text-[#18181B] tabular-nums">
                                                                    بلاغ #{rep.id}
                                                                </span>
                                                                <span className={`rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${statusCls}`}>
                                                                    {rep.status_label}
                                                                </span>
                                                                {rep.action_taken && rep.action_taken !== 'none' && (
                                                                    <span className="rounded-full bg-[#18181B] px-2.5 py-0.5 text-[11px] font-bold text-white">
                                                                        القرار: {rep.action_label}
                                                                    </span>
                                                                )}
                                                            </div>
                                                            <p className="mt-1 text-xs font-bold text-[#B45309]">
                                                                السبب: {rep.reason_label}
                                                            </p>
                                                        </div>
                                                        {rep.ad?.id && (
                                                            <Link
                                                                to={`/ads/${rep.ad.id}`}
                                                                className="rounded-lg border border-[#E5E7EB] px-2.5 py-1 text-[11px] font-bold text-[#18181B] hover:border-[#E68A2E]"
                                                            >
                                                                {rep.ad.title}
                                                            </Link>
                                                        )}
                                                    </div>

                                                    <p className="mt-2.5 text-xs leading-relaxed text-[#18181B]">
                                                        {rep.details}
                                                    </p>

                                                    {rep.evidence_image_urls?.length > 0 && (
                                                        <div className="mt-3 flex flex-wrap gap-2">
                                                            {rep.evidence_image_urls.map((imgUrl, idx) => (
                                                                <a
                                                                    key={idx}
                                                                    href={imgUrl}
                                                                    target="_blank"
                                                                    rel="noopener noreferrer"
                                                                    className="h-14 w-14 overflow-hidden rounded-xl border border-[#E5E7EB]"
                                                                >
                                                                    <img
                                                                        src={imgUrl}
                                                                        alt={`إثبات ${idx + 1}`}
                                                                        className="h-full w-full object-cover"
                                                                    />
                                                                </a>
                                                            ))}
                                                        </div>
                                                    )}

                                                    {rep.resolution_note && (
                                                        <div className="mt-3 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-xs font-semibold text-[#18181B]">
                                                            رد الإدارة: {rep.resolution_note}
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })}
                                    </div>

                                    {reportsMeta.last_page > 1 && (
                                        <div className="flex items-center justify-center gap-2 pt-2">
                                            <button
                                                type="button"
                                                disabled={reportsPage <= 1}
                                                onClick={() => setReportsPage((p) => Math.max(1, p - 1))}
                                                className="min-h-[40px] rounded-xl border border-[#E5E7EB] bg-white px-4 py-2 text-xs font-bold text-[#18181B] disabled:opacity-40"
                                            >
                                                السابق
                                            </button>
                                            <span className="px-3 text-xs font-bold text-[#52525B] tabular-nums">
                                                صفحة {reportsMeta.current_page} من {reportsMeta.last_page}
                                            </span>
                                            <button
                                                type="button"
                                                disabled={reportsPage >= reportsMeta.last_page}
                                                onClick={() => setReportsPage((p) => Math.min(reportsMeta.last_page, p + 1))}
                                                className="min-h-[40px] rounded-xl border border-[#E5E7EB] bg-white px-4 py-2 text-xs font-bold text-[#18181B] disabled:opacity-40"
                                            >
                                                التالي
                                            </button>
                                        </div>
                                    )}
                                </>
                            )}
                        </div>
                    )}
                </motion.div>
            </AnimatePresence>
        </div>
    );
}
