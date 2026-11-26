import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { getAuthToken, invalidateCache, setAuthToken } from '../api/client';
import { adsApi } from '../api/modules/adsApi';
import { authApi } from '../api/modules/authApi';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(Boolean(getAuthToken()));
    const [savedIds, setSavedIds] = useState([]);

    const refreshSavedIds = useCallback(async () => {
        if (!getAuthToken()) {
            setSavedIds([]);
            return [];
        }
        try {
            const res = await adsApi.savedIds();
            const ids = Array.isArray(res?.data?.ids) ? res.data.ids.map(Number) : [];
            setSavedIds(ids);
            return ids;
        } catch {
            setSavedIds([]);
            return [];
        }
    }, []);

    const refreshMe = useCallback(async () => {
        if (!getAuthToken()) {
            setUser(null);
            setSavedIds([]);
            setLoading(false);
            return null;
        }
        try {
            const res = await authApi.me();
            const currentUser = res?.data || null;
            setUser(currentUser);
            if (currentUser) {
                refreshSavedIds();
            } else {
                setSavedIds([]);
            }
            return currentUser;
        } catch {
            setAuthToken(null);
            setUser(null);
            setSavedIds([]);
            return null;
        } finally {
            setLoading(false);
        }
    }, [refreshSavedIds]);

    useEffect(() => {
        refreshMe();
        const onUnauthorized = () => {
            setUser(null);
            setSavedIds([]);
        };
        window.addEventListener('ejarku:unauthorized', onUnauthorized);
        return () => window.removeEventListener('ejarku:unauthorized', onUnauthorized);
    }, [refreshMe]);

    const login = async (payload) => {
        const res = await authApi.login(payload);
        const loggedUser = res?.data?.user || null;
        setUser(loggedUser);
        if (loggedUser) {
            refreshSavedIds();
        }
        return res;
    };

    const register = async (payload) => {
        const res = await authApi.register(payload);
        const registeredUser = res?.data?.user || null;
        setUser(registeredUser);
        if (registeredUser) {
            refreshSavedIds();
        }
        return res;
    };

    const clearSession = useCallback(() => {
        setAuthToken(null);
        invalidateCache();
        setUser(null);
        setSavedIds([]);
    }, []);

    const logout = async () => {
        await authApi.logout();
        setUser(null);
        setSavedIds([]);
    };

    const setAdSavedState = useCallback((adId, isSaved) => {
        const numericId = Number(adId);
        if (!Number.isFinite(numericId)) return;
        setSavedIds((prev) => {
            const exists = prev.includes(numericId);
            if (isSaved && !exists) return [numericId, ...prev];
            if (!isSaved && exists) return prev.filter((item) => item !== numericId);
            return prev;
        });
    }, []);

    const isAdSaved = useCallback(
        (adId) => {
            const numericId = Number(adId);
            return Number.isFinite(numericId) && savedIds.includes(numericId);
        },
        [savedIds]
    );

    const isVendor = Boolean(user?.vendor_profile || user?.account_type === 'vendor');
    const advertiserRole = user?.vendor_profile?.advertiser_role || null;
    const vendorMarketplace = user?.vendor_profile?.marketplace || null;

    return (
        <AuthContext.Provider
            value={{
                user,
                loading,
                login,
                register,
                logout,
                clearSession,
                refreshMe,
                isVendor,
                advertiserRole,
                vendorMarketplace,
                savedIds,
                isAdSaved,
                setAdSavedState,
                refreshSavedIds,
            }}
        >
            {children}
        </AuthContext.Provider>
    );
}

export function useAuth() {
    const ctx = useContext(AuthContext);
    if (!ctx) {
        throw new Error('useAuth must be used inside AuthProvider');
    }
    return ctx;
}
