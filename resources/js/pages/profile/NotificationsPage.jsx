import React, { useCallback, useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import { Bell, BellOff, BellRing, Check, CheckCheck, Trash2 } from 'lucide-react';
import { authApi } from '../../api/modules/authApi';
import { useAuth } from '../../contexts/AuthContext';
import {
    disableFcmPush,
    enableFcmPush,
    getArabicPushError,
    getPushSupportState,
    subscribeForegroundMessages,
} from '../../utils/fcmPush';
import { resolveNotificationRoute } from '../../utils/notifications';

function formatDateTime(iso) {
    if (!iso) return '';
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return '';
    return new Intl.DateTimeFormat('ar-EG', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Africa/Cairo',
    }).format(date);
}

export default function NotificationsPage() {
    const { user } = useAuth();
    const navigate = useNavigate();
    const reduceMotion = useReducedMotion();
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [unreadCount, setUnreadCount] = useState(0);
    const [pushState, setPushState] = useState({ loading: true, supported: false, enabled: false, permission: 'default', reason: '' });
    const [pushBusy, setPushBusy] = useState(false);
    const [pushFeedback, setPushFeedback] = useState({ type: '', text: '' });

    const loadNotifications = useCallback(async (silent = false) => {
        if (!user) {
            setLoading(false);
            return;
        }
        if (!silent) {
            setLoading(true);
        }
        try {
            const res = await authApi.getNotifications({ per_page: 30 });
            const list = Array.isArray(res?.data) ? res.data : [];
            setItems(list);
            const nextUnread = Number(res?.unread_count ?? res?.data?.unread_count);
            if (Number.isFinite(nextUnread)) {
                setUnreadCount(nextUnread);
            } else {
                setUnreadCount(list.filter((i) => !(i.is_read || i.read_at)).length);
            }
        } catch {
            if (!silent) {
                setItems([]);
            }
        } finally {
            if (!silent) {
                setLoading(false);
            }
        }
    }, [user]);

    useEffect(() => {
        loadNotifications();
    }, [loadNotifications]);

    const userId = user?.id;

    useEffect(() => {
        if (!userId) return undefined;
        let active = true;
        let syncId = 0;

        const refreshPushState = () => {
            const currentSync = ++syncId;
            getPushSupportState().then((state) => {
                if (active && currentSync === syncId) {
                    setPushState({ loading: false, ...state });
                }
            });
        };

        const onPushUpdated = (e) => {
            if (typeof e?.detail?.enabled === 'boolean') {
                syncId += 1;
                setPushState((prev) => ({
                    ...prev,
                    loading: false,
                    enabled: e.detail.enabled,
                    permission: e.detail.permission || prev.permission,
                }));
                return;
            }
            refreshPushState();
        };

        refreshPushState();
        window.addEventListener('ejarku:push-updated', onPushUpdated);

        return () => {
            active = false;
            window.removeEventListener('ejarku:push-updated', onPushUpdated);
        };
    }, [userId]);

    useEffect(() => {
        if (!userId || !pushState.enabled) return undefined;
        let active = true;
        let unsubscribe = () => {};

        subscribeForegroundMessages(() => {
            loadNotifications(true);
        }).then((unsub) => {
            if (active) {
                unsubscribe = unsub;
            } else if (typeof unsub === 'function') {
                unsub();
            }
        });

        return () => {
            active = false;
            if (typeof unsubscribe === 'function') unsubscribe();
        };
    }, [userId, pushState.enabled, loadNotifications]);

    const handleEnablePush = async () => {
        setPushBusy(true);
        setPushFeedback({ type: '', text: '' });
        try {
            await enableFcmPush(authApi.saveDeviceToken);
            setPushState((prev) => ({ ...prev, enabled: true, permission: 'granted' }));
            setPushFeedback({ type: 'success', text: 'تم تفعيل إشعارات الموبايل والمتصفح على هذا الجهاز بنجاح.' });
            window.dispatchEvent(new CustomEvent('ejarku:push-updated', { detail: { enabled: true, permission: 'granted' } }));
        } catch (err) {
            const nextPermission = typeof Notification !== 'undefined' ? Notification.permission : 'default';
            if (nextPermission === 'denied') {
                setPushState((prev) => ({ ...prev, permission: 'denied', enabled: false }));
                window.dispatchEvent(new CustomEvent('ejarku:push-updated', { detail: { enabled: false, permission: 'denied' } }));
            }
            setPushFeedback({
                type: 'error',
                text: getArabicPushError(err, 'تعذر تفعيل الإشعارات الآن.'),
            });
        } finally {
            setPushBusy(false);
        }
    };

    const handleDisablePush = async () => {
        setPushBusy(true);
        setPushFeedback({ type: '', text: '' });
        try {
            await disableFcmPush(authApi.deleteDeviceToken);
            setPushState((prev) => ({ ...prev, enabled: false }));
            setPushFeedback({ type: 'success', text: 'تم إيقاف إشعارات هذا الجهاز.' });
            window.dispatchEvent(new CustomEvent('ejarku:push-updated', { detail: { enabled: false } }));
        } catch {
            setPushFeedback({ type: 'error', text: 'تعذر إيقاف الإشعارات الآن.' });
        } finally {
            setPushBusy(false);
        }
    };

    const handleMarkRead = async (id) => {
        try {
            await authApi.markRead(id);
            setItems((prev) =>
                prev.map((item) => (item.id === id ? { ...item, is_read: true, read_at: item.read_at || new Date().toISOString() } : item))
            );
            setUnreadCount((c) => Math.max(0, c - 1));
        } catch {
            // Keep UI stable on transient error
        }
    };

    const handleMarkAllRead = async () => {
        try {
            await authApi.markAllRead();
            setItems((prev) => prev.map((item) => ({ ...item, is_read: true, read_at: item.read_at || new Date().toISOString() })));
            setUnreadCount(0);
        } catch {
            // Keep UI stable on transient error
        }
    };

    const handleDelete = async (id, wasUnread) => {
        try {
            await authApi.deleteNotification(id);
            setItems((prev) => prev.filter((item) => item.id !== id));
            if (wasUnread) setUnreadCount((c) => Math.max(0, c - 1));
        } catch {
            // Keep UI stable on transient error
        }
    };

    const handleOpenNotification = (item, isUnread) => {
        if (isUnread) {
            handleMarkRead(item.id);
        }
        const target = resolveNotificationRoute(item);
        if (target) {
            navigate(target);
        }
    };

    if (!user) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-16 text-center">
                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 shadow-xs">
                    <Bell aria-hidden="true" className="mx-auto h-10 w-10 text-[#E68A2E]" />
                    <h1 className="mt-3 text-lg font-extrabold text-[#19326A]">سجّل دخولك لمتابعة إشعاراتك</h1>
                    <p className="mt-1 text-xs font-semibold text-zinc-500">
                        تظهر هنا تنبيهات طلبات السكن، تحديثات الإعلانات، وتنبيهات التطابق الفوري.
                    </p>
                    <Link
                        to="/login"
                        className="mt-5 inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                    >
                        تسجيل الدخول
                    </Link>
                </div>
            </div>
        );
    }

    return (
        <div className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 10 }}
                animate={{ opacity: 1, y: 0 }}
                transition={reduceMotion ? { duration: 0 } : { duration: 0.22, ease: [0.22, 1, 0.36, 1] }}
                className="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#19326A] p-6 text-white"
            >
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-extrabold">
                        <Bell aria-hidden="true" className="h-6 w-6 text-[#FBBF24]" />
                        <span>مركز الإشعارات</span>
                    </h1>
                    <p className="mt-1 text-xs text-slate-200 sm:text-sm">
                        متابعة فورية لتحديثات الإعلانات، طلبات الغرف، واستفسارات العملاء.
                    </p>
                </div>
                {unreadCount > 0 && (
                    <button
                        type="button"
                        onClick={handleMarkAllRead}
                        className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-white/15 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/25"
                    >
                        <CheckCheck aria-hidden="true" className="h-4 w-4" />
                        <span>تعليم الكل كمقروء ({unreadCount})</span>
                    </button>
                )}
            </motion.div>

            {!pushState.loading && pushState.reason !== 'not_configured' && (
                <div className="mt-4 rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-xs">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex min-w-0 items-start gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FFF4E5] text-[#C9731C]">
                                {pushState.enabled ? <BellRing aria-hidden="true" className="h-5 w-5" /> : <BellOff aria-hidden="true" className="h-5 w-5" />}
                            </span>
                            <div className="min-w-0">
                                <h2 className="text-sm font-extrabold text-[#18181B]">إشعارات الموبايل والمتصفح (مجاناً)</h2>
                                {pushState.reason === 'ios_requires_install' ? (
                                    <p className="mt-0.5 text-xs leading-relaxed text-zinc-600 sm:text-sm">
                                        على الآيفون: اضغط زر المشاركة في Safari ثم اختر «إضافة إلى الشاشة الرئيسية» وافتح الموقع من الأيقونة لتفعيل الإشعارات.
                                    </p>
                                ) : pushState.reason === 'unsupported_browser' ? (
                                    <p className="mt-0.5 text-xs text-zinc-600 sm:text-sm">
                                        متصفحك الحالي لا يدعم إشعارات الخلفية؛ يمكنك المتابعة من داخل الموقع أو استخدام Chrome/Safari الحديث.
                                    </p>
                                ) : pushState.permission === 'denied' ? (
                                    <p className="mt-0.5 text-xs leading-relaxed text-rose-700 sm:text-sm">
                                        تم حظر الإشعارات من إعدادات المتصفح. لتفعيلها افتح إعدادات الموقع في المتصفح واسمح بالإشعارات ثم أعد تحميل الصفحة.
                                    </p>
                                ) : pushState.enabled ? (
                                    <p className="mt-0.5 text-xs text-emerald-700 sm:text-sm">
                                        مفعّلة على هذا الجهاز — ستصلك تنبيهات التطابق والاستفسارات والتحديثات فوراً.
                                    </p>
                                ) : (
                                    <p className="mt-0.5 text-xs text-zinc-600 sm:text-sm">
                                        فعّلها ليصلك تنبيه فوري عند نزول عقار مطابق أو وصول استفسار جديد حتى لو الموقع مغلق.
                                    </p>
                                )}
                            </div>
                        </div>

                        {pushState.supported && pushState.permission !== 'denied' && (
                            <button
                                type="button"
                                disabled={pushBusy}
                                onClick={pushState.enabled ? handleDisablePush : handleEnablePush}
                                className={`inline-flex min-h-[40px] w-full shrink-0 items-center justify-center gap-1.5 rounded-xl px-4 py-2 text-xs font-extrabold transition disabled:opacity-50 sm:w-auto ${
                                    pushState.enabled
                                        ? 'border border-[#E5E7EB] bg-white text-zinc-700 hover:bg-zinc-50'
                                        : 'bg-[#E68A2E] text-white hover:bg-[#C9731C]'
                                }`}
                            >
                                {pushBusy
                                    ? 'جاري التنفيذ...'
                                    : pushState.enabled
                                      ? 'إيقاف على هذا الجهاز'
                                      : 'تفعيل الإشعارات الفورية'}
                            </button>
                        )}
                    </div>
                    {pushFeedback.text && (
                        <p
                            role={pushFeedback.type === 'error' ? 'alert' : 'status'}
                            aria-live={pushFeedback.type === 'error' ? 'assertive' : 'polite'}
                            className={`mt-3 rounded-xl px-3 py-2 text-xs font-bold ${
                                pushFeedback.type === 'error'
                                    ? 'bg-rose-50 text-rose-700'
                                    : 'bg-emerald-50 text-emerald-700'
                            }`}
                        >
                            {pushFeedback.text}
                        </p>
                    )}
                </div>
            )}

            <div className="mt-6 space-y-3">
                {loading ? (
                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold text-zinc-500">
                        جاري تحميل الإشعارات...
                    </div>
                ) : items.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-[#E5E7EB] bg-white p-10 text-center text-xs font-bold text-zinc-500">
                        لا توجد إشعارات مسجلة حتى الآن.
                    </div>
                ) : (
                    items.map((item) => {
                        const isUnread = !(item.is_read || item.read_at);
                        return (
                            <div
                                key={item.id}
                                className={`flex flex-wrap items-start justify-between gap-3 rounded-2xl border p-4 transition ${
                                    isUnread ? 'border-[#19326A]/25 bg-[#EEF2FA]/60' : 'border-[#E5E7EB] bg-white'
                                }`}
                            >
                                <button
                                    type="button"
                                    onClick={() => handleOpenNotification(item, isUnread)}
                                    className="min-w-0 flex-1 text-start"
                                >
                                    <div className="flex flex-wrap items-center gap-2">
                                        <p className="text-sm font-extrabold text-[#18181B]">
                                            {item.title || 'إشعار جديد'}
                                        </p>
                                        {isUnread && (
                                            <span className="rounded-full bg-[#E68A2E] px-2 py-0.5 text-[10px] font-extrabold text-white">
                                                جديد
                                            </span>
                                        )}
                                    </div>
                                    {item.body && (
                                        <p className="mt-1 text-xs leading-relaxed text-zinc-600">{item.body}</p>
                                    )}
                                    {item.created_at && (
                                        <p className="mt-1.5 text-[11px] font-semibold text-zinc-400 tabular-nums">
                                            {formatDateTime(item.created_at)}
                                        </p>
                                    )}
                                </button>
                                <div className="flex shrink-0 items-center gap-1.5">
                                    {isUnread && (
                                        <button
                                            type="button"
                                            aria-label="تحديد كمقروء"
                                            onClick={() => handleMarkRead(item.id)}
                                            className="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#E5E7EB] bg-white text-[#19326A] transition hover:bg-[#EEF2FA]"
                                        >
                                            <Check aria-hidden="true" className="h-4 w-4" />
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        aria-label="حذف الإشعار"
                                        onClick={() => handleDelete(item.id, isUnread)}
                                        className="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#E5E7EB] bg-white text-zinc-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <Trash2 aria-hidden="true" className="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        );
                    })
                )}
            </div>
        </div>
    );
}
