import axios from 'axios';

const TOKEN_KEY = 'ejarku_token';

const memoryCache = new Map();
const inflightRequests = new Map();

export const apiClient = axios.create({
    baseURL: '/api',
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

apiClient.interceptors.request.use((config) => {
    const token = localStorage.getItem(TOKEN_KEY);
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

apiClient.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error?.response?.status === 401) {
            localStorage.removeItem(TOKEN_KEY);
            window.dispatchEvent(new CustomEvent('ejarku:unauthorized'));
        }
        return Promise.reject(error);
    }
);

export function getAuthToken() {
    return localStorage.getItem(TOKEN_KEY);
}

export function setAuthToken(token) {
    if (token) {
        localStorage.setItem(TOKEN_KEY, token);
    } else {
        localStorage.removeItem(TOKEN_KEY);
    }
}

export async function cachedGet(url, params = {}, ttlMs = 60000) {
    const cacheKey = `${url}:${JSON.stringify(params)}`;
    const now = Date.now();
    const cached = memoryCache.get(cacheKey);

    if (cached && cached.expiresAt > now) {
        return cached.data;
    }

    if (inflightRequests.has(cacheKey)) {
        return inflightRequests.get(cacheKey);
    }

    const promise = apiClient
        .get(url, { params })
        .then((res) => {
            memoryCache.set(cacheKey, {
                data: res.data,
                expiresAt: Date.now() + ttlMs,
            });
            inflightRequests.delete(cacheKey);
            return res.data;
        })
        .catch((err) => {
            inflightRequests.delete(cacheKey);
            throw err;
        });

    inflightRequests.set(cacheKey, promise);
    return promise;
}

export function invalidateCache(prefix = '') {
    if (!prefix) {
        memoryCache.clear();
        return;
    }
    for (const key of memoryCache.keys()) {
        if (key.startsWith(prefix)) {
            memoryCache.delete(key);
        }
    }
}
