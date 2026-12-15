import React, { Suspense, lazy, useEffect } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Link, Navigate, Route, Routes, useLocation } from 'react-router-dom';
import { AuthProvider } from './contexts/AuthContext';
import { AppProvider } from './contexts/AppContext';
import MainLayout from './layouts/MainLayout';
import HomePage from './pages/front/HomePage';

const MarketplacePage = lazy(() => import('./pages/front/MarketplacePage'));
const SearchPage = lazy(() => import('./pages/front/SearchPage'));
const StaticInfoPage = lazy(() => import('./pages/front/StaticInfoPage'));
const AdDetailsPage = lazy(() => import('./pages/front/AdDetailsPage'));
const PublicUnitSharePage = lazy(() => import('./pages/front/PublicUnitSharePage'));
const VendorProfilePage = lazy(() => import('./pages/front/VendorProfilePage'));
const LoginPage = lazy(() => import('./pages/auth/LoginPage'));
const RegisterPage = lazy(() => import('./pages/auth/RegisterPage'));
const ResetPasswordPage = lazy(() => import('./pages/auth/ResetPasswordPage'));
const GoogleCallbackPage = lazy(() => import('./pages/auth/GoogleCallbackPage'));
const RoomsPage = lazy(() => import('./pages/features/RoomsPage'));
const SmartMatchingPage = lazy(() => import('./pages/features/SmartMatchingPage'));
const CreditScorePage = lazy(() => import('./pages/features/CreditScorePage'));
const OldRentHubPage = lazy(() => import('./pages/features/OldRentHubPage'));
const HandoverInspectionsPage = lazy(() => import('./pages/features/HandoverInspectionsPage'));
const HandoverReportViewPage = lazy(() => import('./pages/features/HandoverReportViewPage'));
const B2bPortalPage = lazy(() => import('./pages/features/B2bPortalPage'));
const ContractsPage = lazy(() => import('./pages/features/ContractsPage'));
const Phase2WaitlistPage = lazy(() => import('./pages/features/Phase2WaitlistPage'));
const ClientProfilePage = lazy(() => import('./pages/profile/ClientProfilePage'));
const VendorDashboardPage = lazy(() => import('./pages/dashboard/VendorDashboardPage'));

function ScrollToTop() {
    const { pathname, search } = useLocation();

    useEffect(() => {
        window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
    }, [pathname, search]);

    return null;
}

function PageFallback() {
    return (
        <div
            aria-label="جاري تحميل الصفحة"
            className="w-full space-y-6 px-4 py-10 sm:px-6 lg:px-8 2xl:px-10"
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
                                <Route path="/saved" element={<ClientProfilePage defaultTab="saved" />} />
                                <Route path="/dashboard/*" element={<VendorDashboardPage />} />
                                <Route path="/login" element={<LoginPage />} />
                                <Route path="/register" element={<RegisterPage />} />
                                <Route path="/reset-password/:token" element={<ResetPasswordPage />} />
                                <Route path="/auth/callback" element={<GoogleCallbackPage />} />
                                <Route path="*" element={<NotFoundFallback />} />
                            </Route>
                        </Routes>
                    </Suspense>
                </AppProvider>
            </AuthProvider>
        </BrowserRouter>
    );
}

const rootEl = document.getElementById('app');
if (rootEl) {
    createRoot(rootEl).render(<App />);
}
