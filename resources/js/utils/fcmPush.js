let firebaseAppModulePromise = null;
let firebaseMessagingModulePromise = null;

function loadFirebaseApp() {
    if (!firebaseAppModulePromise) {
        firebaseAppModulePromise = import('firebase/app').catch((err) => {
            firebaseAppModulePromise = null;
            throw err;
        });
    }
    return firebaseAppModulePromise;
}

function loadFirebaseMessaging() {
    if (!firebaseMessagingModulePromise) {
        firebaseMessagingModulePromise = import('firebase/messaging').catch((err) => {
            firebaseMessagingModulePromise = null;
            throw err;
        });
    }
    return firebaseMessagingModulePromise;
}

export function getArabicPushError(err, fallback = 'تعذر تفعيل الإشعارات الآن. حاول مرة أخرى.') {
    const apiMessage = err?.response?.data?.message;
    if (typeof apiMessage === 'string' && apiMessage.trim() && /[\u0600-\u06FF]/.test(apiMessage)) {
        return apiMessage.trim();
    }
    const rawMessage = err?.message;
    if (typeof rawMessage === 'string' && /[\u0600-\u06FF]/.test(rawMessage)) {
        return rawMessage.trim();
    }
    return fallback;
}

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
    const ua = navigator.userAgent || '';
    if (/android/i.test(ua)) return false;
    if (/iphone|ipad|ipod/i.test(ua)) return true;
    const isMacTouch = navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1;
    const isDesktopSafari = /safari/i.test(ua) && !/chrome|crios|fxios|edg|opr|brave/i.test(ua);
    return isMacTouch && isDesktopSafari;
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

export function getQuickPushSupportState() {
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

    return {
        supported: true,
        permission: Notification.permission,
        enabled: Notification.permission === 'granted' && Boolean(getSavedFcmToken()),
    };
}

export async function getPushSupportState() {
    const quick = getQuickPushSupportState();
    if (!quick.supported) {
        return quick;
    }

    try {
        const { isSupported } = await loadFirebaseMessaging();
        const supported = await isSupported();
        if (!supported) {
            return { supported: false, reason: 'unsupported_browser' };
        }
    } catch {
        return { supported: false, reason: 'unsupported_browser' };
    }

    return quick;
}

async function getOrInitApp(config) {
    const { initializeApp, getApps } = await loadFirebaseApp();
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

    if (!('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
        throw new Error('متصفحك الحالي أو وضع التصفح الخفي لا يدعم إشعارات الخلفية. جرّب Chrome أو فعّل الإشعارات من إعدادات المتصفح.');
    }

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        throw new Error('لم يتم السماح بالإشعارات من المتصفح. يمكنك تفعيلها من إعدادات الموقع.');
    }

    const { isSupported, getMessaging, getToken } = await loadFirebaseMessaging();
    const supported = await isSupported().catch(() => false);
    if (!supported) {
        throw new Error('متصفحك الحالي أو وضع التصفح الخفي يمنع إشعارات الخلفية. جرّب Chrome أو أوقف التصفح الخفي.');
    }

    await navigator.serviceWorker.register('/firebase-messaging-sw.js');
    const registration = await navigator.serviceWorker.ready;
    const app = await getOrInitApp(config);
    const messaging = getMessaging(app);

    let token = '';
    try {
        token = await getToken(messaging, {
            vapidKey: config.vapidKey,
            serviceWorkerRegistration: registration,
        });
    } catch {
        throw new Error('تعذر ربط خدمة الإشعارات. إذا كنت تستخدم Brave أو التصفح الخفي، فعّل خدمة Google Push من إعدادات المتصفح أو جرّب Chrome.');
    }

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
            const { isSupported, getMessaging, deleteToken } = await loadFirebaseMessaging();
            const supported = await isSupported();
            if (supported) {
                const app = await getOrInitApp(config);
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
        const { isSupported, getMessaging, onMessage } = await loadFirebaseMessaging();
        const supported = await isSupported();
        if (!supported) return () => {};
        const app = await getOrInitApp(config);
        const messaging = getMessaging(app);
        return onMessage(messaging, handler);
    } catch {
        return () => {};
    }
}
