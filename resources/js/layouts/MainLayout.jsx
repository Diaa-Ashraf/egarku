import React, { Suspense, lazy, useEffect, useState } from 'react';
import { Link, NavLink, Outlet } from 'react-router-dom';
import {
    Bell,
    Building2,
    ChevronDown,
    Heart,
    LayoutDashboard,
    LogIn,
    Mail,
    MapPin,
    Menu,
    Phone,
    PlusCircle,
    Sparkles,
    User,
    X,
} from 'lucide-react';
import { useAppConfig } from '../contexts/AppContext';
import { useAuth } from '../contexts/AuthContext';
import NotificationsBell from '../components/layout/NotificationsBell';

const AiChatWidget = lazy(() => import('../components/ai/AiChatWidget'));
const PushPromptModal = lazy(() => import('../components/layout/PushPromptModal').catch(() => ({ default: () => null })));

export default function MainLayout() {
    const { marketplaces, siteSettings, isFeatureLive } = useAppConfig();
    const { user, logout, savedIds, isVendor } = useAuth();
    const [mobileOpen, setMobileOpen] = useState(false);
    const [marketsOpen, setMarketsOpen] = useState(false);
    const [toolsOpen, setToolsOpen] = useState(false);
    const [mountAiWidget, setMountAiWidget] = useState(false);

    useEffect(() => {
        const timer = window.setTimeout(() => setMountAiWidget(true), 1200);
        return () => window.clearTimeout(timer);
    }, []);

    useEffect(() => {
        if (!mobileOpen && !marketsOpen && !toolsOpen) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                setMobileOpen(false);
                setMarketsOpen(false);
                setToolsOpen(false);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [mobileOpen, marketsOpen, toolsOpen]);

    const footerServices = [
        { to: '/rooms', label: 'سوق إيجار بالغرفة', visible: isFeatureLive('room_rental') },
        { to: '/matching', label: 'محرك التطابق الذكي', visible: isFeatureLive('smart_matching') },
        { to: '/old-rent', label: 'مسار الإيجار القديم', visible: true },
        { to: '/inspections', label: 'محضر الاستلام المصوّر', visible: true },
        { to: '/b2b', label: 'سكن الشركات B2B', visible: isFeatureLive('b2b_housing') },
        { to: '/credit-score', label: 'التقييم الائتماني الإيجاري', visible: isFeatureLive('credit_score') },
        { to: '/contracts', label: 'عقودي والتقييم المتبادل', visible: isFeatureLive('electronic_contracts') },
    ].filter((item) => item.visible);

    const hasContactDetails = Boolean(
        siteSettings?.site_address || siteSettings?.site_phone || siteSettings?.site_email
    );
    const logoSrc = siteSettings?.site_logo || '/images/logo.webp';

    return (
        <div className="flex min-h-screen flex-col bg-[#F8F9FC] text-[#18181B]">
            <header className="sticky top-0 z-40 border-b border-[#E5E7EB]/90 bg-white/95 shadow-[0_6px_24px_-16px_rgba(25,50,106,0.16)] backdrop-blur-md">
                <div className="flex min-h-16 w-full items-center justify-between gap-3 px-4 sm:px-6 lg:px-8 2xl:px-10">
                    <div className="flex min-w-0 items-center gap-4">
                        <Link to="/" className="flex shrink-0 items-center">
                            <img
                                src={logoSrc}
                                alt="إيجاركو"
                                className="h-10 w-auto object-contain sm:h-11"
                            />
                        </Link>

                        <nav className="hidden items-center gap-1 xl:flex">
                            <NavLink
                                to="/"
                                className={({ isActive }) =>
                                    `inline-flex min-h-[40px] shrink-0 items-center whitespace-nowrap rounded-xl px-2.5 py-2 text-[13px] font-semibold transition ${
                                        isActive ? 'bg-[#EEF2FA] text-[#19326A]' : 'text-zinc-700 hover:bg-zinc-100'
                                    }`
                                }
                            >
                                الرئيسية
                            </NavLink>

                            {marketplaces.length > 0 && (
                                <div
                                    className="relative shrink-0"
                                    onMouseEnter={() => {
                                        setToolsOpen(false);
                                        setMarketsOpen(true);
                                    }}
                                    onMouseLeave={() => setMarketsOpen(false)}
                                >
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setToolsOpen(false);
                                            setMarketsOpen((v) => !v);
                                        }}
                                        className="inline-flex min-h-[40px] shrink-0 items-center gap-1 whitespace-nowrap rounded-xl px-2.5 py-2 text-[13px] font-semibold text-zinc-700 transition hover:bg-zinc-100"
                                    >
                                        <span>الفئات الشائعة</span>
                                        <ChevronDown className="h-4 w-4 shrink-0" />
                                    </button>

                                    {marketsOpen && (
                                        <div className="absolute start-0 top-full w-64 rounded-2xl border border-[#E5E7EB] bg-white p-2 shadow-xl transition duration-150">
                                            {marketplaces.map((mp) => (
                                                <Link
                                                    key={mp.id}
                                                    to={`/m/${mp.slug}`}
                                                    onClick={() => setMarketsOpen(false)}
                                                    className="flex min-h-[40px] items-center justify-between rounded-xl px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-[#EEF2FA] hover:text-[#19326A]"
                                                >
                                                    <span>{mp.name}</span>
                                                    {mp.ads_count !== undefined && (
                                                        <span className="text-xs text-zinc-400 tabular-nums">{mp.ads_count}</span>
                                                    )}
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}

                            {isFeatureLive('room_rental') && (
                                <NavLink
                                    to="/rooms"
                                    className={({ isActive }) =>
                                        `inline-flex min-h-[40px] shrink-0 items-center whitespace-nowrap rounded-xl px-2.5 py-2 text-[13px] font-semibold transition ${
                                            isActive ? 'bg-[#EEF2FA] text-[#19326A]' : 'text-zinc-700 hover:bg-zinc-100'
                                        }`
                                    }
                                >
                                    إيجار بالغرفة
                                </NavLink>
                            )}

                            <div
                                className="relative shrink-0"
                                onMouseEnter={() => {
                                    setMarketsOpen(false);
                                    setToolsOpen(true);
                                }}
                                onMouseLeave={() => setToolsOpen(false)}
                            >
                                <button
                                    type="button"
                                    onClick={() => {
                                        setMarketsOpen(false);
                                        setToolsOpen((v) => !v);
                                    }}
                                    className="inline-flex min-h-[40px] shrink-0 items-center gap-1 whitespace-nowrap rounded-xl px-2.5 py-2 text-[13px] font-semibold text-zinc-700 transition hover:bg-zinc-100"
                                >
                                    <Sparkles className="h-3.5 w-3.5 shrink-0 text-[#E68A2E]" />
                                    <span>أدوات إيجاركو</span>
                                    <ChevronDown className="h-4 w-4 shrink-0" />
                                </button>

                                {toolsOpen && (
                                    <div className="absolute start-0 top-full w-64 rounded-2xl border border-[#E5E7EB] bg-white p-2 shadow-xl transition duration-150">
                                        {isFeatureLive('smart_matching') && (
                                            <Link
                                                to="/matching"
                                                onClick={() => setToolsOpen(false)}
                                                className="flex min-h-[40px] items-center justify-between rounded-xl px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-[#EEF2FA] hover:text-[#19326A]"
                                            >
                                                <span>التطابق الذكي</span>
                                            </Link>
                                        )}
                                        <Link
                                            to="/inspections"
                                            onClick={() => setToolsOpen(false)}
                                            className="flex min-h-[40px] items-center justify-between rounded-xl px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-[#EEF2FA] hover:text-[#19326A]"
                                        >
                                            <span>محضر الاستلام المصوّر</span>
                                        </Link>
                                        <Link
                                            to="/old-rent"
                                            onClick={() => setToolsOpen(false)}
                                            className="flex min-h-[40px] items-center justify-between rounded-xl px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-[#EEF2FA] hover:text-[#19326A]"
                                        >
                                            <span>مسار الإيجار القديم</span>
                                        </Link>
                                        {isFeatureLive('b2b_housing') && (
                                            <Link
                                                to="/b2b"
                                                onClick={() => setToolsOpen(false)}
                                                className="flex min-h-[40px] items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-[#EEF2FA] hover:text-[#19326A]"
                                            >
                                                <Building2 className="h-4 w-4 shrink-0 text-[#19326A]" />
                                                <span>سكن الشركات B2B</span>
                                            </Link>
                                        )}
                                    </div>
                                )}
                            </div>

                            <NavLink
                                to="/coming-soon"
                                className={({ isActive }) =>
                                    `inline-flex min-h-[40px] shrink-0 items-center whitespace-nowrap rounded-xl px-2.5 py-2 text-[13px] font-semibold transition ${
                                        isActive ? 'bg-[#FFF4E5] text-[#C9731C]' : 'text-zinc-700 hover:bg-zinc-100'
                                    }`
                                }
                            >
                                قريباً
                            </NavLink>
                        </nav>
                    </div>

                    <div className="flex shrink-0 items-center gap-2">
                        {(!user || isVendor) && (
                            <Link
                                to={user ? '/dashboard' : '/register'}
                                className="hidden min-h-[40px] shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#19326A] px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#122550] md:inline-flex"
                            >
                                <PlusCircle className="h-4 w-4 shrink-0" />
                                <span>أضف إعلانك</span>
                            </Link>
                        )}

                        {user ? (
                            <div className="hidden shrink-0 items-center gap-2 md:flex">
                                <NotificationsBell />
                                <Link
                                    to="/saved"
                                    aria-label="المفضلة"
                                    className="relative inline-flex min-h-[40px] shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-[#E5E7EB] bg-white px-3.5 py-2 text-xs font-bold text-zinc-700 transition hover:border-rose-300 hover:text-rose-600"
                                >
                                    <Heart className={`h-3.5 w-3.5 shrink-0 ${savedIds.length > 0 ? 'fill-rose-500 text-rose-500' : ''}`} />
                                    <span>المفضلة</span>
                                    {savedIds.length > 0 && (
                                        <span className="inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-extrabold text-white tabular-nums">
                                            {savedIds.length}
                                        </span>
                                    )}
                                </Link>
                                {isVendor && (
                                    <Link
                                        to="/dashboard"
                                        className="inline-flex min-h-[40px] shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-[#E5E7EB] bg-white px-3.5 py-2 text-xs font-bold text-zinc-700 transition hover:border-[#19326A] hover:text-[#19326A]"
                                    >
                                        <LayoutDashboard className="h-3.5 w-3.5 shrink-0" />
                                        <span>لوحة المعلن</span>
                                    </Link>
                                )}
                                <Link
                                    to="/profile"
                                    className="inline-flex min-h-[40px] shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-[#E5E7EB] bg-[#EEF2FA] px-3.5 py-2 text-xs font-bold text-[#19326A]"
                                >
                                    <User className="h-3.5 w-3.5 shrink-0" />
                                    <span className="max-w-[96px] truncate">{user.name?.split(' ')[0]}</span>
                                </Link>
                            </div>
                        ) : (
                            <Link
                                to="/login"
                                className="hidden min-h-[40px] shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-[#E5E7EB] bg-white px-3.5 py-2 text-xs font-bold text-zinc-700 transition hover:border-[#19326A] hover:text-[#19326A] md:inline-flex"
                            >
                                <LogIn className="h-3.5 w-3.5" />
                                <span>تسجيل الدخول</span>
                            </Link>
                        )}

                        {user && (
                            <div className="md:hidden">
                                <NotificationsBell />
                            </div>
                        )}

                        <button
                            type="button"
                            onClick={() => setMobileOpen((v) => !v)}
                            aria-label="القائمة"
                            aria-expanded={mobileOpen}
                            className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#E5E7EB] text-zinc-700 xl:hidden"
                        >
                            {mobileOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                        </button>
                    </div>
                </div>

                {mobileOpen && (
                    <div className="max-h-[calc(100vh-4rem)] overflow-y-auto border-t border-[#E5E7EB] bg-white px-4 py-4 xl:hidden">
                        <div className="space-y-1">
                            <Link to="/" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                الرئيسية
                            </Link>
                            {marketplaces.map((mp) => (
                                <Link
                                    key={mp.id}
                                    to={`/m/${mp.slug}`}
                                    onClick={() => setMobileOpen(false)}
                                    className="flex min-h-[40px] items-center rounded-xl px-3 py-2 text-sm font-semibold text-zinc-700 hover:bg-[#EEF2FA] hover:text-[#19326A]"
                                >
                                    {mp.name}
                                </Link>
                            ))}
                            {isFeatureLive('room_rental') && (
                                <Link to="/rooms" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                    إيجار بالغرفة
                                </Link>
                            )}
                            {isFeatureLive('smart_matching') && (
                                <Link to="/matching" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                    التطابق الذكي
                                </Link>
                            )}
                            {isFeatureLive('b2b_housing') && (
                                <Link to="/b2b" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                    سكن الشركات B2B
                                </Link>
                            )}
                            <Link to="/old-rent" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                مسار الإيجار القديم
                            </Link>
                            <Link to="/inspections" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                محضر الاستلام المصوّر
                            </Link>
                            {isFeatureLive('electronic_contracts') && (
                                <Link to="/contracts" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                    عقودي والتقييم المتبادل
                                </Link>
                            )}
                            <Link to="/coming-soon" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center rounded-xl px-3 py-2 text-sm font-semibold text-[#C9731C] hover:bg-[#FFF4E5]">
                                قريباً
                            </Link>
                            <div className="mt-3 flex flex-col gap-2 border-t border-zinc-100 pt-3">
                                {(!user || isVendor) && (
                                    <Link to={user ? '/dashboard' : '/register'} onClick={() => setMobileOpen(false)} className="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl bg-[#19326A] px-4 py-2 text-sm font-bold text-white">
                                        <PlusCircle className="h-4 w-4 shrink-0" />
                                        <span>أضف إعلانك</span>
                                    </Link>
                                )}
                                {user ? (
                                    <>
                                        {isVendor && (
                                            <Link to="/dashboard" onClick={() => setMobileOpen(false)} className="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-[#19326A] px-4 py-2 text-sm font-bold text-[#19326A]">
                                                لوحة المعلن
                                            </Link>
                                        )}
                                        <Link to="/saved" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center justify-center gap-2 rounded-xl border border-[#E5E7EB] px-4 py-2 text-sm font-semibold text-zinc-700">
                                            <Heart className={`h-4 w-4 ${savedIds.length > 0 ? 'fill-rose-500 text-rose-500' : ''}`} />
                                            <span>المفضلة</span>
                                            {savedIds.length > 0 && (
                                                <span className="rounded-full bg-rose-500 px-2 py-0.5 text-xs font-bold text-white tabular-nums">
                                                    {savedIds.length}
                                                </span>
                                            )}
                                        </Link>
                                        <Link to="/notifications" onClick={() => setMobileOpen(false)} className="flex min-h-[40px] items-center justify-center gap-2 rounded-xl border border-[#E5E7EB] px-4 py-2 text-sm font-semibold text-zinc-700">
                                            <Bell aria-hidden="true" className="h-4 w-4 text-[#E68A2E]" />
                                            <span>الإشعارات</span>
                                        </Link>
                                        <Link to="/profile" onClick={() => setMobileOpen(false)} className="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-[#E5E7EB] px-4 py-2 text-sm font-semibold">
                                            حسابي ({user.name})
                                        </Link>
                                        <button type="button" onClick={() => { logout(); setMobileOpen(false); }} className="inline-flex min-h-[40px] items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold text-rose-600">
                                            تسجيل الخروج
                                        </button>
                                    </>
                                ) : (
                                    <Link to="/login" onClick={() => setMobileOpen(false)} className="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-[#19326A] px-4 py-2 text-sm font-bold text-white">
                                        تسجيل الدخول / حساب جديد
                                    </Link>
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </header>

            <main className="flex-1">
                <Outlet />
            </main>

            <footer className="mt-16 bg-[#122550] pb-20 text-slate-300 sm:pb-0">
                <div className="grid w-full grid-cols-1 gap-8 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8 2xl:px-10">
                    <div>
                        <Link to="/" className="inline-flex items-center rounded-xl bg-white px-3 py-1.5 shadow-xs">
                            <img
                                src={logoSrc}
                                alt="إيجاركو"
                                className="h-9 w-auto object-contain"
                            />
                        </Link>
                        {siteSettings?.site_tagline && (
                            <p className="mt-3 text-xs leading-relaxed text-slate-400">
                                {siteSettings.site_tagline}
                            </p>
                        )}
                    </div>

                    {footerServices.length > 0 && (
                        <div>
                            <h4 className="text-sm font-bold text-white">خدمات إيجاركو</h4>
                            <ul className="mt-3 space-y-2 text-xs">
                                {footerServices.map((srv) => (
                                    <li key={srv.to}>
                                        <Link to={srv.to} className="hover:text-white">
                                            {srv.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {marketplaces.length > 0 && (
                        <div>
                            <h4 className="text-sm font-bold text-white">الفئات والأسواق</h4>
                            <ul className="mt-3 space-y-2 text-xs">
                                {marketplaces.slice(0, 6).map((mp) => (
                                    <li key={mp.id}>
                                        <Link to={`/m/${mp.slug}`} className="transition hover:text-white">
                                            {mp.name}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {hasContactDetails && (
                        <div>
                            <h4 className="text-sm font-bold text-white">تواصل معنا</h4>
                            <ul className="mt-3 space-y-2.5 text-xs">
                                {siteSettings?.site_address && (
                                    <li className="flex items-center gap-2">
                                        <MapPin className="h-4 w-4 text-[#E68A2E]" />
                                        <span>{siteSettings.site_address}</span>
                                    </li>
                                )}
                                {siteSettings?.site_phone && (
                                    <li className="flex items-center gap-2" dir="ltr">
                                        <Phone className="h-4 w-4 text-[#E68A2E]" />
                                        <span>{siteSettings.site_phone}</span>
                                    </li>
                                )}
                                {siteSettings?.site_email && (
                                    <li className="flex items-center gap-2" dir="ltr">
                                        <Mail className="h-4 w-4 text-[#E68A2E]" />
                                        <span>{siteSettings.site_email}</span>
                                    </li>
                                )}
                            </ul>
                        </div>
                    )}
                </div>
                <div className="border-t border-white/10 px-4 py-4 sm:px-6 lg:px-8 2xl:px-10">
                    <div className="flex flex-col items-center justify-between gap-3 text-xs text-slate-400 sm:flex-row">
                        <p>© {new Date().getFullYear()} إيجاركو. جميع الحقوق محفوظة.</p>
                        <nav aria-label="روابط قانونية ومعلوماتية" className="flex flex-wrap items-center justify-center gap-4">
                            <Link to="/about" className="transition hover:text-white">
                                عن إيجاركو
                            </Link>
                            <Link to="/faq" className="transition hover:text-white">
                                الأسئلة الشائعة
                            </Link>
                            <Link to="/terms" className="transition hover:text-white">
                                الشروط والأحكام
                            </Link>
                            <Link to="/privacy" className="transition hover:text-white">
                                سياسة الخصوصية
                            </Link>
                            <Link to="/contact" className="transition hover:text-white">
                                تواصل معنا
                            </Link>
                        </nav>
                    </div>
                </div>
            </footer>

            {mountAiWidget && (
                <Suspense fallback={null}>
                    <AiChatWidget />
                </Suspense>
            )}
            {user && (
                <Suspense fallback={null}>
                    <PushPromptModal />
                </Suspense>
            )}
        </div>
    );
}
