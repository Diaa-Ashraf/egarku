import React, { Suspense, lazy, useEffect } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Route, Routes, useLocation } from 'react-router-dom';
import { AuthProvider } from './contexts/AuthContext';
import { AppProvider } from './contexts/AppContext';
import MainLayout from './layouts/MainLayout';

const HomePage = lazy(() => import('./pages/front/HomePage'));
const MarketplacePage = lazy(() => import('./pages/front/MarketplacePage'));
const SearchPage = lazy(() => import('./pages/front/SearchPage'));
const AdDetailsPage = lazy(() => import('./pages/front/AdDetailsPage'));
const VendorProfilePage = lazy(() => import('./pages/front/VendorProfilePage'));
const LoginPage = lazy(() => import('./pages/auth/LoginPage'));
const RegisterPage = lazy(() => import('./pages/auth/RegisterPage'));
const GoogleCallbackPage = lazy(() => import('./pages/auth/GoogleCallbackPage'));
const RoomsPage = lazy(() => import('./pages/features/RoomsPage'));
const SmartMatchingPage = lazy(() => import('./pages/features/SmartMatchingPage'));
const CreditScorePage = lazy(() => import('./pages/features/CreditScorePage'));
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
        <div className="mx-auto max-w-7xl px-4 py-16 text-center text-sm font-bold text-zinc-500">
            جاري تحميل الصفحة...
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
                            <Route element={<MainLayout />}>
                                <Route path="/" element={<HomePage />} />
                                <Route path="/m/:slug" element={<MarketplacePage />} />
                                <Route path="/search" element={<SearchPage />} />
                                <Route path="/ads/:id" element={<AdDetailsPage />} />
                                <Route path="/vendors/:id" element={<VendorProfilePage />} />
                                <Route path="/rooms" element={<RoomsPage />} />
                                <Route path="/matching" element={<SmartMatchingPage />} />
                                <Route path="/credit-score" element={<CreditScorePage />} />
                                <Route path="/b2b" element={<B2bPortalPage />} />
                                <Route path="/contracts" element={<ContractsPage />} />
                                <Route path="/coming-soon" element={<Phase2WaitlistPage />} />
                                <Route path="/profile" element={<ClientProfilePage />} />
                                <Route path="/dashboard/*" element={<VendorDashboardPage />} />
                                <Route path="/login" element={<LoginPage />} />
                                <Route path="/register" element={<RegisterPage />} />
                                <Route path="/auth/callback" element={<GoogleCallbackPage />} />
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
