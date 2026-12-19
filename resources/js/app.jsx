import React, { Component, Suspense, lazy, useLayoutEffect, useRef } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Link, Navigate, Route, Routes, useLocation } from 'react-router-dom';
import { AuthProvider } from './contexts/AuthContext';
import { AppProvider } from './contexts/AppContext';
import MainLayout from './layouts/MainLayout';
import HomePage from './pages/front/HomePage';

const CHUNK_RELOAD_KEY = 'ejarku_chunk_reload_at';

function shouldAutoReloadOnChunkError() {
    if (typeof window === 'undefined') {
        return false;
    }
    try {
        const last = Number(window.sessionStorage.getItem(CHUNK_RELOAD_KEY) || 0);
        return !last || Date.now() - last > 15000;
    } catch {
        return false;
    }
}

function triggerChunkReload() {
    if (!shouldAutoReloadOnChunkError()) {
        return false;
    }
    try {
        window.sessionStorage.setItem(CHUNK_RELOAD_KEY, String(Date.now()));
    } catch {
        // Ignore storage restriction errors
    }
    window.location.reload();
    return true;
}

if (typeof window !== 'undefined') {
    window.addEventListener('vite:preloadError', (event) => {
        if (triggerChunkReload()) {
            event.preventDefault();
        }
    });
}

function lazyWithRetry(importer) {
    return lazy(() =>
        importer().catch((err) => {
            if (triggerChunkReload()) {
                return new Promise(() => {});
            }
            throw err;
        })
    );
}

const MarketplacePage = lazyWithRetry(() => import('./pages/front/MarketplacePage'));
const SearchPage = lazyWithRetry(() => import('./pages/front/SearchPage'));
const StaticInfoPage = lazyWithRetry(() => import('./pages/front/StaticInfoPage'));
const AdDetailsPage = lazyWithRetry(() => import('./pages/front/AdDetailsPage'));
const PublicUnitSharePage = lazyWithRetry(() => import('./pages/front/PublicUnitSharePage'));
const VendorProfilePage = lazyWithRetry(() => import('./pages/front/VendorProfilePage'));
const LoginPage = lazyWithRetry(() => import('./pages/auth/LoginPage'));
const RegisterPage = lazyWithRetry(() => import('./pages/auth/RegisterPage'));
const ResetPasswordPage = lazyWithRetry(() => import('./pages/auth/ResetPasswordPage'));
const GoogleCallbackPage = lazyWithRetry(() => import('./pages/auth/GoogleCallbackPage'));
const RoomsPage = lazyWithRetry(() => import('./pages/features/RoomsPage'));
const SmartMatchingPage = lazyWithRetry(() => import('./pages/features/SmartMatchingPage'));
const CreditScorePage = lazyWithRetry(() => import('./pages/features/CreditScorePage'));
const OldRentHubPage = lazyWithRetry(() => import('./pages/features/OldRentHubPage'));
const HandoverInspectionsPage = lazyWithRetry(() => import('./pages/features/HandoverInspectionsPage'));
const HandoverReportViewPage = lazyWithRetry(() => import('./pages/features/HandoverReportViewPage'));
const B2bPortalPage = lazyWithRetry(() => import('./pages/features/B2bPortalPage'));
const ContractsPage = lazyWithRetry(() => import('./pages/features/ContractsPage'));
const Phase2WaitlistPage = lazyWithRetry(() => import('./pages/features/Phase2WaitlistPage'));
const ClientProfilePage = lazyWithRetry(() => import('./pages/profile/ClientProfilePage'));
const NotificationsPage = lazyWithRetry(() => import('./pages/profile/NotificationsPage'));
const VendorDashboardPage = lazyWithRetry(() => import('./pages/dashboard/VendorDashboardPage'));

class RouteErrorBoundary extends Component {
    constructor(props) {
        super(props);
        this.state = { hasError: false };
    }

    static getDerivedStateFromError() {
        return { hasError: true };
    }

    componentDidUpdate(prevProps) {
        if (this.state.hasError && prevProps.resetKey !== this.props.resetKey) {
            this.setState({ hasError: false });
        }
    }

    render() {
        if (this.state.hasError) {
            return (
                <div className="mx-auto max-w-xl px-4 py-16 text-center">
                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 shadow-xs">
                        <p className="text-xs font-extrabold text-[#C9731C]">تم تحديث المنصة أو تعذر الاتصال</p>
                        <h1 className="mt-2 text-xl font-black text-[#19326A]">تعذر تحميل الصفحة المطلوبة</h1>
                        <p className="mt-2 text-xs font-semibold leading-relaxed text-zinc-600">
                            حدث الصفحة لتحميل أحدث نسخة من المنصة ومتابعة التصفح بدون مشاكل.
                        </p>
                        <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
                            <button
                                type="button"
                                onClick={() => window.location.reload()}
                                className="min-h-11 rounded-xl bg-[#19326A] px-6 text-xs font-extrabold text-white transition hover:bg-[#122550]"
                            >
                                تحديث الصفحة
                            </button>
                            <a
                                href="/"
                                className="inline-flex min-h-11 items-center rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-6 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                            >
                                العودة للرئيسية
                            </a>
                        </div>
                    </div>
                </div>
            );
        }

        return this.props.children;
    }
}

function RouteErrorBoundaryWithLocation({ children }) {
    const { pathname } = useLocation();
    return <RouteErrorBoundary resetKey={pathname}>{children}</RouteErrorBoundary>;
}

const SCROLL_CANCEL_KEYS = new Set(['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' ']);

function instantScrollTo(left, top) {
    try {
        window.scrollTo({ top, left, behavior: 'instant' });
    } catch {
        const prev = document.documentElement.style.scrollBehavior;
        document.documentElement.style.scrollBehavior = 'auto';
        window.scrollTo(left, top);
        document.documentElement.style.scrollBehavior = prev;
    }
}

function instantScrollIntoView(el) {
    try {
        el.scrollIntoView({ behavior: 'instant', block: 'start' });
    } catch {
        const prev = document.documentElement.style.scrollBehavior;
        document.documentElement.style.scrollBehavior = 'auto';
        el.scrollIntoView({ block: 'start' });
        document.documentElement.style.scrollBehavior = prev;
    }
}

function ScrollToTop() {
    const { pathname, search, hash, key } = useLocation();
    const prevRouteRef = useRef({ pathname, search });

    useLayoutEffect(() => {
        if ('scrollRestoration' in window.history) {
            window.history.scrollRestoration = 'manual';
        }

        const routeChanged = prevRouteRef.current.pathname !== pathname || prevRouteRef.current.search !== search;
        prevRouteRef.current = { pathname, search };

        if (!hash) {
            instantScrollTo(0, 0);
            return undefined;
        }

        let targetId = hash.slice(1);
        try {
            targetId = decodeURIComponent(targetId);
        } catch {
            // Keep raw hash fragment if decoding fails
        }

        if (!targetId) {
            instantScrollTo(0, 0);
            return undefined;
        }

        const staleEl = routeChanged ? document.getElementById(targetId) : null;
        let cancelled = false;
        let observer = null;
        let timeoutId = null;

        const onKeyDown = (event) => {
            if (SCROLL_CANCEL_KEYS.has(event.key)) {
                cleanup();
            }
        };

        const cleanup = () => {
            cancelled = true;
            if (observer) {
                observer.disconnect();
                observer = null;
            }
            if (timeoutId !== null) {
                window.clearTimeout(timeoutId);
                timeoutId = null;
            }
            window.removeEventListener('wheel', cleanup);
            window.removeEventListener('touchmove', cleanup);
            window.removeEventListener('keydown', onKeyDown);
        };

        const scrollToTarget = () => {
            if (cancelled) return false;
            const el = document.getElementById(targetId);
            if (!el || (staleEl && el === staleEl)) return false;
            instantScrollIntoView(el);
            cleanup();
            return true;
        };

        if (scrollToTarget()) {
            return undefined;
        }

        instantScrollTo(0, 0);
        window.addEventListener('wheel', cleanup, { passive: true });
        window.addEventListener('touchmove', cleanup, { passive: true });
        window.addEventListener('keydown', onKeyDown);

        observer = new MutationObserver(() => {
            scrollToTarget();
        });
        observer.observe(document.body, { childList: true, subtree: true });
        timeoutId = window.setTimeout(cleanup, 4000);

        return cleanup;
    }, [pathname, search, hash, key]);

    return null;
}

function PageFallback() {
    return (
        <div
            aria-label="جاري تحميل الصفحة"
            className="min-h-[70vh] w-full space-y-6 px-4 py-10 sm:px-6 lg:px-8 2xl:px-10"
        >
            <div className="h-28 w-full animate-pulse rounded-3xl bg-zinc-200/80" />
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {[1, 2, 3, 4].map((idx) => (
                    <div key={idx} className="h-44 animate-pulse rounded-2xl bg-zinc-200/70" />
                ))}
            </div>
        </div>
    );
}

function StripLocalePrefix() {
    const { pathname, search, hash } = useLocation();
    const target = pathname.replace(/^\/ar(?=\/|$)/, '') || '/';

    return <Navigate to={`${target}${search}${hash}`} replace />;
}

function NotFoundFallback() {
    return (
        <div className="mx-auto max-w-2xl px-4 py-16 text-center">
            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-10 shadow-xs">
                <p className="text-4xl font-black text-[#E68A2E] tabular-nums">404</p>
                <h1 className="mt-2 text-xl font-extrabold text-[#19326A]">الصفحة المطلوبة غير موجودة</h1>
                <p className="mt-1 text-xs font-semibold text-zinc-500">
                    تأكد من صحة الرابط أو ارجع إلى الصفحة الرئيسية لتصفح كافة الإيجارات المتاحة.
                </p>
                <Link
                    to="/"
                    className="mt-6 inline-flex rounded-xl bg-[#19326A] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                >
                    العودة للرئيسية
                </Link>
            </div>
        </div>
    );
}

function App() {
    return (
        <BrowserRouter>
            <ScrollToTop />
            <AuthProvider>
                <AppProvider>
                    <RouteErrorBoundaryWithLocation>
                        <Suspense fallback={<PageFallback />}>
                            <Routes>
                            <Route path="/ar" element={<StripLocalePrefix />} />
                            <Route path="/ar/*" element={<StripLocalePrefix />} />
                            <Route element={<MainLayout />}>
                                <Route path="/" element={<HomePage />} />
                                <Route path="/m/:slug" element={<MarketplacePage />} />
                                <Route path="/search" element={<SearchPage />} />
                                <Route path="/ads/:id" element={<AdDetailsPage />} />
                                <Route path="/u/:shareSlug" element={<PublicUnitSharePage />} />
                                <Route path="/vendors/:id" element={<VendorProfilePage />} />
                                <Route path="/rooms" element={<RoomsPage />} />
                                <Route path="/matching" element={<SmartMatchingPage />} />
                                <Route path="/credit-score" element={<CreditScorePage />} />
                                <Route path="/old-rent" element={<OldRentHubPage />} />
                                <Route path="/inspections" element={<HandoverInspectionsPage />} />
                                <Route path="/inspections/share/:token" element={<HandoverReportViewPage />} />
                                <Route path="/b2b" element={<B2bPortalPage />} />
                                <Route path="/contracts" element={<ContractsPage />} />
                                <Route path="/coming-soon" element={<Phase2WaitlistPage />} />
                                <Route path="/about" element={<StaticInfoPage page="about" />} />
                                <Route path="/contact" element={<StaticInfoPage page="contact" />} />
                                <Route path="/terms" element={<StaticInfoPage page="terms" />} />
                                <Route path="/privacy" element={<StaticInfoPage page="privacy" />} />
                                <Route path="/faq" element={<StaticInfoPage page="faq" />} />
                                <Route path="/profile" element={<ClientProfilePage />} />
                                <Route path="/notifications" element={<NotificationsPage />} />
                                <Route path="/saved" element={<ClientProfilePage defaultTab="saved" />} />
                                <Route path="/favorites" element={<Navigate to="/saved" replace />} />
                                <Route path="/dashboard/*" element={<VendorDashboardPage />} />
                                <Route path="/login" element={<LoginPage />} />
                                <Route path="/register" element={<RegisterPage />} />
                                <Route path="/reset-password/:token" element={<ResetPasswordPage />} />
                                <Route path="/auth/callback" element={<GoogleCallbackPage />} />
                                <Route path="*" element={<NotFoundFallback />} />
                            </Route>
                            </Routes>
                        </Suspense>
                    </RouteErrorBoundaryWithLocation>
                </AppProvider>
            </AuthProvider>
        </BrowserRouter>
    );
}

const rootEl = document.getElementById('app');
if (rootEl) {
    createRoot(rootEl).render(<App />);
}
