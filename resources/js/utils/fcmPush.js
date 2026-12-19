import { initializeApp, getApps } from 'firebase/app';
import { getMessaging, getToken, deleteToken, isSupported, onMessage } from 'firebase/messaging';

const LOCAL_TOKEN_KEY = 'ejarku_fcm_token';

function getFirebaseWebConfig() {
    const cfg = window.__EJARKU_BOOTSTRAP__?.firebase_web_config;
    if (!cfg || !cfg.apiKey || !cfg.projectId || !cfg.messagingSenderId || !cfg.appId || !cfg.vapidKey) {
        return null;
    }
    return cfg;
}

export function isIosDevice() {
    if (typeof navigator === 'undefined') return false;
    return /iphone|ipad|ipod/i.test(navigator.userAgent || '')
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
}

export function isStandalonePwa() {
    if (typeof window === 'undefined') return false;
    return window.matchMedia?.('(display-mode: standalone)').matches || window.navigator?.standalone === true;
}

export function getSavedFcmToken() {
    try {
        return window.localStorage.getItem(LOCAL_TOKEN_KEY) || '';
    } catch {
        return '';
    }
}

function saveLocalFcmToken(token) {
    try {
        if (token) {
            window.localStorage.setItem(LOCAL_TOKEN_KEY, token);
        } else {
            window.localStorage.removeItem(LOCAL_TOKEN_KEY);
        }
    } catch {
        // Ignore storage errors in private browsing mode
    }
}

export async function getPushSupportState() {
    if (typeof window === 'undefined') {
        return { supported: false, reason: 'ssr' };
    }

    const config = getFirebaseWebConfig();
    if (!config) {
        return { supported: false, reason: 'not_configured' };
    }

    if (isIosDevice() && !isStandalonePwa()) {
        return { supported: false, reason: 'ios_requires_install' };
    }

    if (!('Notification' in window) || !('serviceWorker' in navigator)) {
        return { supported: false, reason: 'unsupported_browser' };
    }

    try {
        const supported = await isSupported();
        if (!supported) {
            return { supported: false, reason: 'unsupported_browser' };
        }
    } catch {
        return { supported: false, reason: 'unsupported_browser' };
    }

    return {
        supported: true,
        permission: Notification.permission,
        enabled: Notification.permission === 'granted' && Boolean(getSavedFcmToken()),
    };
}

function getOrInitApp(config) {
    const existing = getApps();
    if (existing.length > 0) {
        return existing[0];
    }
    return initializeApp({
        apiKey: config.apiKey,
        authDomain: config.authDomain,
        projectId: config.projectId,
        storageBucket: config.storageBucket,
        messagingSenderId: config.messagingSenderId,
        appId: config.appId,
        measurementId: config.measurementId,
    });
}

function getDeviceLabel() {
    const ua = String(navigator.userAgent || '');
    if (/iphone/i.test(ua)) return 'iPhone Web';
    if (/ipad/i.test(ua)) return 'iPad Web';
    if (/android/i.test(ua)) return 'Android Chrome';
    if (/windows/i.test(ua)) return 'Windows Browser';
    if (/macintosh/i.test(ua)) return 'Mac Browser';
    return 'Web Browser';
}

export async function enableFcmPush(saveTokenFn) {
    const config = getFirebaseWebConfig();
    if (!config) {
        throw new Error('إعدادات إشعارات Firebase غير متاحة حالياً.');
    }

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        throw new Error('لم يتم السماح بالإشعارات من المتصفح. يمكنك تفعيلها من إعدادات الموقع.');
    }

    await navigator.serviceWorker.register('/firebase-messaging-sw.js');
    const registration = await navigator.serviceWorker.ready;
    const app = getOrInitApp(config);
    const messaging = getMessaging(app);

    const token = await getToken(messaging, {
        vapidKey: config.vapidKey,
        serviceWorkerRegistration: registration,
    });

    if (!token) {
        throw new Error('تعذر استخراج رمز الجهاز من Firebase. حاول مرة أخرى.');
    }

    await saveTokenFn({
        token,
        platform: 'web',
        device_label: getDeviceLabel(),
    });

    saveLocalFcmToken(token);

    return token;
}

export async function disableFcmPush(deleteTokenFn) {
    const savedToken = getSavedFcmToken();
    const config = getFirebaseWebConfig();

    if (savedToken) {
        try {
            await deleteTokenFn(savedToken);
        } catch {
            // Still clear local token even if server deletion fails
        }
    }

    if (config) {
        try {
            const supported = await isSupported();
            if (supported) {
                const app = getOrInitApp(config);
                const messaging = getMessaging(app);
                await deleteToken(messaging);
            }
        } catch {
            // Ignore client SDK token cleanup failures
        }
    }

    saveLocalFcmToken('');
}

export async function subscribeForegroundMessages(handler) {
    const config = getFirebaseWebConfig();
    if (!config || typeof window === 'undefined') {
        return () => {};
    }

    try {
        const supported = await isSupported();
        if (!supported) return () => {};
        const app = getOrInitApp(config);
        const messaging = getMessaging(app);
        return onMessage(messaging, handler);
    } catch {
        return () => {};
    }
}
