import React, { createContext, useContext, useEffect, useState } from 'react';
import { publicApi } from '../api/modules/publicApi';

const AppContext = createContext(null);

export function AppProvider({ children }) {
    const [marketplaces, setMarketplaces] = useState([]);
    const [features, setFeatures] = useState({});
    const [cities, setCities] = useState([]);
    const [ready, setReady] = useState(false);

    useEffect(() => {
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
    }, []);

    const isFeatureLive = (key) => {
        const status = features?.[key]?.status;
        return status === 'live' || status === 'pilot';
    };

    return (
        <AppContext.Provider value={{ marketplaces, features, cities, ready, isFeatureLive }}>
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
