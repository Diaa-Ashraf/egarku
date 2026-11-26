import React, { useEffect, useState } from 'react';
import { Link, NavLink, Outlet } from 'react-router-dom';
import {
    Building2,
    ChevronDown,
    Heart,
    KeyRound,
    LayoutDashboard,
    LogIn,
    Mail,
    MapPin,
    Menu,
    Phone,
    PlusCircle,
    ShieldCheck,
    Sparkles,
    User,
    X,
} from 'lucide-react';
import { useAppConfig } from '../contexts/AppContext';
import { useAuth } from '../contexts/AuthContext';
import AiChatWidget from '../components/ai/AiChatWidget';
import NotificationsBell from '../components/layout/NotificationsBell';

export default function MainLayout() {
    const { marketplaces, isFeatureLive } = useAppConfig();
    const { user, logout, savedIds, isVendor } = useAuth();
    const [mobileOpen, setMobileOpen] = useState(false);
    const [marketsOpen, setMarketsOpen] = useState(false);

    useEffect(() => {
        if (!mobileOpen && !marketsOpen) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                setMobileOpen(false);
                setMarketsOpen(false);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [mobileOpen, marketsOpen]);

    return (
        <div className="flex min-h-screen flex-col bg-[#F8F9FC] text-[#18181B]">
            <header className="sticky top-0 z-40 border-b border-[#E5E7EB] bg-white/95 backdrop-blur-md">
                <div className="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <div className="flex min-w-0 items-center gap-5">
                        <Link to="/" className="flex shrink-0 items-center gap-2">
                            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#19326A] text-white shadow-xs">
                                <KeyRound className="h-5 w-5" />
                            </span>
                            <span className="text-xl font-extrabold tracking-tight text-[#19326A]">إيجاركو</span>
                        </Link>

                        <nav className="hidden items-center gap-1 xl:flex">
                            <NavLink
                                to="/"
                                className={({ isActive }) =>
                                    `rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                        isActive ? 'bg-[#EEF2FA] text-[#19326A]' : 'text-zinc-700 hover:bg-zinc-100'
                                    }`
                                }
                            >
                                الرئيسية
                            </NavLink>

                            <div
                                className="relative"
                                onMouseEnter={() => setMarketsOpen(true)}
                                onMouseLeave={() => setMarketsOpen(false)}
                            >
                                <button
                                    type="button"
                                    onClick={() => setMarketsOpen((v) => !v)}
                                    className="flex items-center gap-1 rounded-xl px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100"
                                >
                                    <span>الفئات الشائعة</span>
                                    <ChevronDown className="h-4 w-4" />
                                </button>

                                {marketsOpen && marketplaces.length > 0 && (
                                    <div className="absolute start-0 top-full w-64 rounded-2xl border border-[#E5E7EB] bg-white p-2 shadow-xl">
                                        {marketplaces.map((mp) => (
                                            <Link
                                                key={mp.id}
                                                to={`/m/${mp.slug}`}
                                                onClick={() => setMarketsOpen(false)}
                                                className="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-[#EEF2FA] hover:text-[#19326A]"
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

                            {isFeatureLive('room_rental') && (
                                <NavLink
                                    to="/rooms"
                                    className={({ isActive }) =>
                                        `rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                            isActive ? 'bg-[#EEF2FA] text-[#19326A]' : 'text-zinc-700 hover:bg-zinc-100'
                                        }`
                                    }
                                >
                                    إيجار بالغرفة
                                </NavLink>
                            )}

                            {isFeatureLive('smart_matching') && (
                                <NavLink
                                    to="/matching"
                                    className={({ isActive }) =>
                                        `flex items-center gap-1 rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                            isActive ? 'bg-[#EEF2FA] text-[#19326A]' : 'text-zinc-700 hover:bg-zinc-100'
                                        }`
                                    }
                                >
                                    <Sparkles className="h-3.5 w-3.5 text-[#E68A2E]" />
                                    <span>التطابق الذكي</span>
                                </NavLink>
                            )}

                            {isFeatureLive('b2b_housing') && (
                                <NavLink
                                    to="/b2b"
                                    className={({ isActive }) =>
                                        `flex items-center gap-1 rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                            isActive ? 'bg-[#EEF2FA] text-[#19326A]' : 'text-zinc-700 hover:bg-zinc-100'
                                        }`
                                    }
                                >
                                    <Building2 className="h-3.5 w-3.5 text-[#19326A]" />
                                    <span>سكن الشركات</span>
                                </NavLink>
                            )}

                            <NavLink
                                to="/coming-soon"
                                className={({ isActive }) =>
                                    `rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                        isActive ? 'bg-[#FFF4E5] text-[#C9731C]' : 'text-zinc-700 hover:bg-zinc-100'
                                    }`
                                }
                            >
                                قريباً
                            </NavLink>
                        </nav>
                    </div>

                    <div className="flex shrink-0 items-center gap-2.5">
                        <a
                            href="tel:+201234567890"
                            className="hidden shrink-0 items-center gap-1.5 whitespace-nowrap text-xs font-bold text-zinc-600 hover:text-[#19326A] 2xl:inline-flex"
                            dir="ltr"
                        >
                            <Phone className="h-3.5 w-3.5 shrink-0 text-[#19326A]" />
                            <span>+20 123 456 7890</span>
                        </a>

                        {(!user || isVendor) && (
                            <Link
                                to={user ? '/dashboard' : '/register'}
                                className="hidden shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#19326A] px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#122550] sm:inline-flex"
                            >
                                <PlusCircle className="h-4 w-4 shrink-0" />
                                <span>أضف إعلانك</span>
                            </Link>
                        )}

                        {user ? (
                            <div className="hidden shrink-0 items-center gap-2 sm:flex">
                                <NotificationsBell />
                                <Link
                                    to="/saved"
                                    aria-label="المفضلة"
                                    className="relative inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-[#E5E7EB] bg-white px-3 py-1.5 text-xs font-bold text-zinc-700 transition hover:border-rose-300 hover:text-rose-600"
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
                                        className="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-[#E5E7EB] bg-white px-3 py-1.5 text-xs font-bold text-zinc-700 transition hover:border-[#19326A] hover:text-[#19326A]"
                                    >
                                        <LayoutDashboard className="h-3.5 w-3.5 shrink-0" />
                                        <span>لوحة المعلن</span>
                                    </Link>
                                )}
                                <Link
                                    to="/profile"
                                    className="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-[#E5E7EB] bg-[#EEF2FA] px-3 py-1.5 text-xs font-bold text-[#19326A]"
                                >
                                    <User className="h-3.5 w-3.5 shrink-0" />
                                    <span className="max-w-[96px] truncate">{user.name?.split(' ')[0]}</span>
                                </Link>
                            </div>
                        ) : (
                            <Link
                                to="/login"
                                className="hidden shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-[#E5E7EB] bg-white px-3.5 py-2 text-xs font-bold text-zinc-700 transition hover:border-[#19326A] hover:text-[#19326A] sm:inline-flex"
                            >
                                <LogIn className="h-3.5 w-3.5" />
                                <span>تسجيل الدخول</span>
                            </Link>
                        )}

                        {user && (
                            <div className="sm:hidden">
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
                            <Link to="/" onClick={() => setMobileOpen(false)} className="block rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                الرئيسية
                            </Link>
                            {marketplaces.map((mp) => (
                                <Link
                                    key={mp.id}
                                    to={`/m/${mp.slug}`}
                                    onClick={() => setMobileOpen(false)}
                                    className="block rounded-xl px-3 py-2 text-sm font-semibold text-zinc-700 hover:bg-[#EEF2FA] hover:text-[#19326A]"
                                >
                                    {mp.name}
                                </Link>
                            ))}
                            <Link to="/rooms" onClick={() => setMobileOpen(false)} className="block rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                إيجار بالغرفة
                            </Link>
                            <Link to="/matching" onClick={() => setMobileOpen(false)} className="block rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                التطابق الذكي
                            </Link>
                            <Link to="/b2b" onClick={() => setMobileOpen(false)} className="block rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                سكن الشركات B2B
                            </Link>
                            <Link to="/contracts" onClick={() => setMobileOpen(false)} className="block rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                عقودي والتقييم المتبادل
                            </Link>
                            <div className="mt-3 flex flex-col gap-2 border-t border-zinc-100 pt-3">
                                {user ? (
                                    <>
                                        {isVendor && (
                                            <Link to="/dashboard" onClick={() => setMobileOpen(false)} className="rounded-xl bg-[#19326A] px-4 py-2.5 text-center text-sm font-bold text-white">
                                                لوحة المعلن
                                            </Link>
                                        )}
                                        <Link to="/saved" onClick={() => setMobileOpen(false)} className="flex items-center justify-center gap-2 rounded-xl border border-[#E5E7EB] px-4 py-2.5 text-sm font-semibold text-zinc-700">
                                            <Heart className={`h-4 w-4 ${savedIds.length > 0 ? 'fill-rose-500 text-rose-500' : ''}`} />
                                            <span>المفضلة</span>
                                            {savedIds.length > 0 && (
                                                <span className="rounded-full bg-rose-500 px-2 py-0.5 text-xs font-bold text-white tabular-nums">
                                                    {savedIds.length}
                                                </span>
                                            )}
                                        </Link>
                                        <Link to="/profile" onClick={() => setMobileOpen(false)} className="rounded-xl border border-[#E5E7EB] px-4 py-2.5 text-center text-sm font-semibold">
                                            حسابي ({user.name})
                                        </Link>
                                        <button type="button" onClick={() => { logout(); setMobileOpen(false); }} className="rounded-xl px-4 py-2 text-sm font-semibold text-rose-600">
                                            تسجيل الخروج
                                        </button>
                                    </>
                                ) : (
                                    <Link to="/login" onClick={() => setMobileOpen(false)} className="rounded-xl bg-[#19326A] px-4 py-2.5 text-center text-sm font-bold text-white">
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

            <footer className="mt-16 bg-[#122550] text-slate-300">
                <div className="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
                    <div>
                        <div className="flex items-center gap-2 text-white">
                            <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-[#122550]">
                                <KeyRound className="h-4 w-4" />
                            </span>
                            <span className="text-lg font-extrabold">إيجاركو</span>
                        </div>
                        <p className="mt-3 text-xs leading-relaxed text-slate-400">
                            منصة متخصصة في الإيجارات فقط: عقارات، فنادق، سيارات، سكن للمغتربين، غرف بضمان، وسكن شركات.
                        </p>
                    </div>

                    <div>
                        <h4 className="text-sm font-bold text-white">خدمات إيجاركو</h4>
                        <ul className="mt-3 space-y-2 text-xs">
                            <li><Link to="/rooms" className="hover:text-white">سوق إيجار بالغرفة</Link></li>
                            <li><Link to="/matching" className="hover:text-white">محرك التطابق الذكي</Link></li>
                            <li><Link to="/b2b" className="hover:text-white">سكن الشركات B2B</Link></li>
                            <li><Link to="/credit-score" className="hover:text-white">التقييم الائتماني الإيجاري</Link></li>
                            <li><Link to="/contracts" className="hover:text-white">عقودي والتقييم المتبادل</Link></li>
                        </ul>
                    </div>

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

                    <div>
                        <h4 className="text-sm font-bold text-white">تواصل معنا</h4>
                        <ul className="mt-3 space-y-2.5 text-xs">
                            <li className="flex items-center gap-2">
                                <MapPin className="h-4 w-4 text-[#E68A2E]" />
                                <span>القاهرة، مصر</span>
                            </li>
                            <li className="flex items-center gap-2" dir="ltr">
                                <Phone className="h-4 w-4 text-[#E68A2E]" />
                                <span>+20 123 456 7890</span>
                            </li>
                            <li className="flex items-center gap-2" dir="ltr">
                                <Mail className="h-4 w-4 text-[#E68A2E]" />
                                <span>info@ejarku.com</span>
                            </li>
                        </ul>
                    </div>
                </div>
                <div className="border-t border-white/10 py-4 text-center text-xs text-slate-400">
                    © {new Date().getFullYear()} إيجاركو. جميع الحقوق محفوظة.
                </div>
            </footer>

            <AiChatWidget />
        </div>
    );
}
