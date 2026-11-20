import React, { useState } from 'react';
import { Link, NavLink, Outlet } from 'react-router-dom';
import {
    Building2,
    ChevronDown,
    KeyRound,
    LayoutDashboard,
    LogIn,
    Menu,
    PlusCircle,
    ShieldCheck,
    Sparkles,
    User,
    X,
} from 'lucide-react';
import { useAppConfig } from '../contexts/AppContext';
import { useAuth } from '../contexts/AuthContext';
import AiChatWidget from '../components/ai/AiChatWidget';

export default function MainLayout() {
    const { marketplaces, isFeatureLive } = useAppConfig();
    const { user, logout } = useAuth();
    const [mobileOpen, setMobileOpen] = useState(false);
    const [marketsOpen, setMarketsOpen] = useState(false);

    return (
        <div className="flex min-h-screen flex-col bg-[#FAF9F6] text-[#18181B]">
            <header className="sticky top-0 z-40 border-b border-[#E5E7EB] bg-white/95 backdrop-blur-md">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-6">
                        <Link to="/" className="flex items-center gap-2.5">
                            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0F5132] text-white">
                                <KeyRound className="h-5 w-5" />
                            </span>
                            <span className="text-xl font-extrabold tracking-tight text-[#0F5132]">إيجاركو</span>
                        </Link>

                        <nav className="hidden items-center gap-1 lg:flex">
                            <NavLink
                                to="/"
                                className={({ isActive }) =>
                                    `rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                        isActive ? 'bg-[#E8F5EE] text-[#0F5132]' : 'text-zinc-700 hover:bg-zinc-100'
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
                                    <span>الأسواق والفئات</span>
                                    <ChevronDown className="h-4 w-4" />
                                </button>

                                {marketsOpen && marketplaces.length > 0 && (
                                    <div className="absolute start-0 top-full w-64 rounded-2xl border border-[#E5E7EB] bg-white p-2 shadow-xl">
                                        {marketplaces.map((mp) => (
                                            <Link
                                                key={mp.id}
                                                to={`/m/${mp.slug}`}
                                                onClick={() => setMarketsOpen(false)}
                                                className="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-[#E8F5EE] hover:text-[#0F5132]"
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
                                            isActive ? 'bg-[#E8F5EE] text-[#0F5132]' : 'text-zinc-700 hover:bg-zinc-100'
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
                                            isActive ? 'bg-[#E8F5EE] text-[#0F5132]' : 'text-zinc-700 hover:bg-zinc-100'
                                        }`
                                    }
                                >
                                    <Sparkles className="h-3.5 w-3.5 text-[#D97706]" />
                                    <span>التطابق الذكي</span>
                                </NavLink>
                            )}

                            {isFeatureLive('b2b_housing') && (
                                <NavLink
                                    to="/b2b"
                                    className={({ isActive }) =>
                                        `flex items-center gap-1 rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                            isActive ? 'bg-[#E8F5EE] text-[#0F5132]' : 'text-zinc-700 hover:bg-zinc-100'
                                        }`
                                    }
                                >
                                    <Building2 className="h-3.5 w-3.5 text-[#0F5132]" />
                                    <span>سكن الشركات</span>
                                </NavLink>
                            )}

                            <NavLink
                                to="/coming-soon"
                                className={({ isActive }) =>
                                    `rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                        isActive ? 'bg-[#FEF3C7] text-[#B45309]' : 'text-zinc-700 hover:bg-zinc-100'
                                    }`
                                }
                            >
                                قريباً
                            </NavLink>
                        </nav>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <Link
                            to={user ? '/dashboard/create-ad' : '/login'}
                            className="hidden items-center gap-1.5 rounded-xl bg-[#0F5132] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#0B3E26] sm:inline-flex"
                        >
                            <PlusCircle className="h-4 w-4" />
                            <span>أضف إعلانك</span>
                        </Link>

                        {user ? (
                            <div className="hidden items-center gap-2 sm:flex">
                                <Link
                                    to="/dashboard"
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:border-[#0F5132] hover:text-[#0F5132]"
                                >
                                    <LayoutDashboard className="h-4 w-4" />
                                    <span>لوحة المعلن</span>
                                </Link>
                                <Link
                                    to="/profile"
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:border-[#0F5132] hover:text-[#0F5132]"
                                >
                                    <User className="h-4 w-4" />
                                    <span>{user.name?.split(' ')[0]}</span>
                                </Link>
                            </div>
                        ) : (
                            <Link
                                to="/login"
                                className="hidden items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-3.5 py-2 text-sm font-semibold text-zinc-700 transition hover:border-[#0F5132] hover:text-[#0F5132] sm:inline-flex"
                            >
                                <LogIn className="h-4 w-4" />
                                <span>تسجيل الدخول</span>
                            </Link>
                        )}

                        <button
                            type="button"
                            onClick={() => setMobileOpen((v) => !v)}
                            aria-label="القائمة"
                            className="flex h-10 w-10 items-center justify-center rounded-xl border border-[#E5E7EB] text-zinc-700 lg:hidden"
                        >
                            {mobileOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                        </button>
                    </div>
                </div>

                {mobileOpen && (
                    <div className="border-t border-[#E5E7EB] bg-white px-4 py-4 lg:hidden">
                        <div className="space-y-1">
                            <Link to="/" onClick={() => setMobileOpen(false)} className="block rounded-xl px-3 py-2 text-sm font-semibold hover:bg-zinc-100">
                                الرئيسية
                            </Link>
                            {marketplaces.map((mp) => (
                                <Link
                                    key={mp.id}
                                    to={`/m/${mp.slug}`}
                                    onClick={() => setMobileOpen(false)}
                                    className="block rounded-xl px-3 py-2 text-sm font-semibold text-zinc-700 hover:bg-[#E8F5EE] hover:text-[#0F5132]"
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
                            <div className="mt-3 flex flex-col gap-2 border-t border-zinc-100 pt-3">
                                {user ? (
                                    <>
                                        <Link to="/dashboard" onClick={() => setMobileOpen(false)} className="rounded-xl bg-[#0F5132] px-4 py-2.5 text-center text-sm font-bold text-white">
                                            لوحة المعلن
                                        </Link>
                                        <Link to="/profile" onClick={() => setMobileOpen(false)} className="rounded-xl border border-[#E5E7EB] px-4 py-2.5 text-center text-sm font-semibold">
                                            حسابي ({user.name})
                                        </Link>
                                        <button type="button" onClick={() => { logout(); setMobileOpen(false); }} className="rounded-xl px-4 py-2 text-sm font-semibold text-rose-600">
                                            تسجيل الخروج
                                        </button>
                                    </>
                                ) : (
                                    <Link to="/login" onClick={() => setMobileOpen(false)} className="rounded-xl bg-[#0F5132] px-4 py-2.5 text-center text-sm font-bold text-white">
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

            <footer className="mt-16 border-t border-[#E5E7EB] bg-[#14201A] text-zinc-300">
                <div className="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
                    <div>
                        <div className="flex items-center gap-2 text-white">
                            <KeyRound className="h-5 w-5 text-[#F59E0B]" />
                            <span className="text-lg font-extrabold">إيجاركو</span>
                        </div>
                        <p className="mt-3 text-sm leading-relaxed text-zinc-400">
                            منصة متخصصة في الإيجارات فقط: عقارات، غرف، سكن شركات، سيارات، فنادق، ومشروعات، بتوثيق كامل وتقييم ائتماني.
                        </p>
                    </div>

                    <div>
                        <h4 className="text-sm font-bold text-white">الأسواق الرئيسية</h4>
                        <ul className="mt-3 space-y-2 text-sm">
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
                        <h4 className="text-sm font-bold text-white">خدمات إيجاركو الذكية</h4>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li><Link to="/rooms" className="hover:text-white">سوق إيجار بالغرفة</Link></li>
                            <li><Link to="/matching" className="hover:text-white">محرك التطابق الذكي</Link></li>
                            <li><Link to="/b2b" className="hover:text-white">سكن الشركات B2B</Link></li>
                            <li><Link to="/credit-score" className="hover:text-white">التقييم الائتماني الإيجاري</Link></li>
                            <li><Link to="/contracts" className="hover:text-white">عقودي والتقييم المتبادل</Link></li>
                            <li><Link to="/coming-soon" className="hover:text-white">المرحلة الثانية (قريباً)</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h4 className="text-sm font-bold text-white">الثقة والأمان</h4>
                        <div className="mt-3 flex items-start gap-2 rounded-xl border border-white/10 bg-white/5 p-3 text-xs leading-relaxed">
                            <ShieldCheck className="h-5 w-5 shrink-0 text-[#F59E0B]" />
                            <span>إعلانات موثقة بشارة المالك المباشر وعقود إلكترونية تحفظ حقوق الطرفين.</span>
                        </div>
                    </div>
                </div>
                <div className="border-t border-white/10 py-4 text-center text-xs text-zinc-500">
                    جميع الحقوق محفوظة لمنصة إيجاركو © {new Date().getFullYear()}
                </div>
            </footer>

            <AiChatWidget />
        </div>
    );
}
