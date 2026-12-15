import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { publicApi } from '../api/modules/publicApi';

const AppContext = createContext(null);

function readBootstrap() {
    if (typeof window === 'undefined') return null;
    return window.__EJARKU_BOOTSTRAP__ || null;
}

export function AppProvider({ children }) {
    const [bootstrap] = useState(() => readBootstrap());
    const [marketplaces, setMarketplaces] = useState(() => bootstrap?.marketplaces || []);
    const [features, setFeatures] = useState(() => bootstrap?.features || {});
    const [cities, setCities] = useState(() => bootstrap?.cities || []);
    const [siteSettings] = useState(() => bootstrap?.site_settings || {});
    const [googleOauthEnabled] = useState(() => Boolean(bootstrap?.google_oauth_enabled));
    const [paymobEnabled] = useState(() => Boolean(bootstrap?.paymob_enabled));
    const [fawryEnabled] = useState(() => Boolean(bootstrap?.fawry_enabled));
    const [initialHome] = useState(() => bootstrap?.home || null);
    const [ready, setReady] = useState(() => Boolean(bootstrap));

    useEffect(() => {
        if (bootstrap) {
            return undefined;
        }

        let mounted = true;
        Promise.allSettled([
            publicApi.getMarketplaces(),
            publicApi.getFeaturesConfig(),
            publicApi.getCities(),
        ]).then(([mpRes, featRes, cityRes]) => {
            if (!mounted) return;
            if (mpRes.status === 'fulfilled') {
                setMarketplaces(mpRes.value?.data || []);
            }
            if (featRes.status === 'fulfilled') {
                setFeatures(featRes.value?.data || {});
            }
            if (cityRes.status === 'fulfilled') {
                setCities(cityRes.value?.data || []);
            }
            setReady(true);
        });
        return () => {
            mounted = false;
        };
    }, [bootstrap]);

    const isFeatureLive = useCallback(
        (key) => {
            const status = features?.[key]?.status;
            return status === 'live' || status === 'pilot';
        },
        [features]
    );

    return (
        <AppContext.Provider
            value={{
                marketplaces,
                features,
                cities,
                siteSettings,
                googleOauthEnabled,
                paymobEnabled,
                fawryEnabled,
                initialHome,
                ready,
                isFeatureLive,
            }}
        >
            {children}
        </AppContext.Provider>
    );
}

export function useAppConfig() {
    const ctx = useContext(AppContext);
    if (!ctx) {
        throw new Error('useAppConfig must be used inside AppProvider');
    }
    return ctx;
}
