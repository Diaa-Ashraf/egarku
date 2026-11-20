import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { getAuthToken, setAuthToken } from '../api/client';
import { authApi } from '../api/modules/authApi';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(Boolean(getAuthToken()));

    const refreshMe = useCallback(async () => {
        if (!getAuthToken()) {
            setUser(null);
            setLoading(false);
            return null;
        }
        try {
            const res = await authApi.me();
            setUser(res?.data || null);
            return res?.data || null;
        } catch {
            setAuthToken(null);
            setUser(null);
            return null;
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        refreshMe();
        const onUnauthorized = () => {
            setUser(null);
        };
        window.addEventListener('ejarku:unauthorized', onUnauthorized);
        return () => window.removeEventListener('ejarku:unauthorized', onUnauthorized);
    }, [refreshMe]);

    const login = async (payload) => {
        const res = await authApi.login(payload);
        setUser(res?.data?.user || null);
        return res;
    };

    const register = async (payload) => {
        const res = await authApi.register(payload);
        setUser(res?.data?.user || null);
        return res;
    };

    const logout = async () => {
        await authApi.logout();
        setUser(null);
    };

    return (
        <AuthContext.Provider value={{ user, loading, login, register, logout, refreshMe }}>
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
