import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { Bell, BellRing, CheckCheck, Trash2 } from 'lucide-react';
import { authApi } from '../../api/modules/authApi';
import { enableFcmPush, getArabicPushError, getPushSupportState } from '../../utils/fcmPush';
import { resolveNotificationRoute } from '../../utils/notifications';

export default function NotificationsBell() {
    const navigate = useNavigate();
    const reduceMotion = useReducedMotion();
    const containerRef = useRef(null);
    const triggerRef = useRef(null);
    const [open, setOpen] = useState(false);
    const [unreadCount, setUnreadCount] = useState(0);
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(false);
    const [canQuickEnablePush, setCanQuickEnablePush] = useState(false);
    const [pushBusy, setPushBusy] = useState(false);
    const [pushError, setPushError] = useState('');

    const fetchUnread = useCallback(async () => {
        try {
            const res = await authApi.getUnreadCount();
            const count = Number(res?.data?.unread_count ?? res?.data?.count ?? 0);
            setUnreadCount(Number.isFinite(count) ? count : 0);
        } catch {
            // Keep silent on transient error
        }
    }, []);

    const fetchNotifications = useCallback(async () => {
        setLoading(true);
        try {
            const res = await authApi.getNotifications({ per_page: 12 });
            setItems(Array.isArray(res?.data) ? res.data : []);
            const nextUnread = Number(res?.unread_count ?? res?.data?.unread_count);
            if (Number.isFinite(nextUnread)) {
                setUnreadCount(nextUnread);
            }
        } catch {
            setItems([]);
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        fetchUnread();
        const intervalId = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                fetchUnread();
            }
        }, 45000);
        const onVisibilityChange = () => {
            if (document.visibilityState === 'visible') {
                fetchUnread();
            }
        };
        document.addEventListener('visibilitychange', onVisibilityChange);
        return () => {
            window.clearInterval(intervalId);
            document.removeEventListener('visibilitychange', onVisibilityChange);
        };
    }, [fetchUnread]);

    useEffect(() => {
        if (!open) return undefined;
        fetchNotifications();
        setPushError('');

        let active = true;
        let syncId = 0;
        const refreshPushBanner = () => {
            const currentSync = ++syncId;
            getPushSupportState().then((state) => {
                if (!active || currentSync !== syncId) return;
                setCanQuickEnablePush(Boolean(state.supported && !state.enabled && state.permission !== 'denied'));
            });
        };

        refreshPushBanner();

        const onPushUpdated = (e) => {
            if (typeof e?.detail?.enabled === 'boolean') {
                syncId += 1;
                if (e.detail.enabled || e.detail.permission === 'denied') {
                    setCanQuickEnablePush(false);
                } else {
                    refreshPushBanner();
                }
                return;
            }
            refreshPushBanner();
        };
        const onOutsideClick = (e) => {
            if (containerRef.current && !containerRef.current.contains(e.target)) {
                setOpen(false);
            }
        };
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                const focusInside = containerRef.current?.contains(document.activeElement);
                setOpen(false);
                if (focusInside) {
                    triggerRef.current?.focus();
                }
            }
        };

        window.addEventListener('ejarku:push-updated', onPushUpdated);
        document.addEventListener('pointerdown', onOutsideClick);
        window.addEventListener('keydown', onKeyDown);
        return () => {
            active = false;
            window.removeEventListener('ejarku:push-updated', onPushUpdated);
            document.removeEventListener('pointerdown', onOutsideClick);
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [open, fetchNotifications]);

    const handleQuickEnablePush = async () => {
        setPushBusy(true);
        setPushError('');
        try {
            await enableFcmPush(authApi.saveDeviceToken);
            setCanQuickEnablePush(false);
            window.dispatchEvent(new CustomEvent('ejarku:push-updated', { detail: { enabled: true, permission: 'granted' } }));
        } catch (err) {
            const nextPermission = typeof Notification !== 'undefined' ? Notification.permission : 'default';
            if (nextPermission === 'denied') {
                setCanQuickEnablePush(false);
                window.dispatchEvent(new CustomEvent('ejarku:push-updated', { detail: { enabled: false, permission: 'denied' } }));
            }
            setPushError(getArabicPushError(err, 'تعذر تفعيل الإشعارات.'));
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
            // Ignore transient error
        }
    };

    const handleNotificationClick = (item, isUnread) => {
        if (isUnread) {
            handleMarkRead(item.id);
        }
        const target = resolveNotificationRoute(item);
        if (target) {
            setOpen(false);
            navigate(target);
        }
    };

    const handleMarkAllRead = async () => {
        try {
            await authApi.markAllRead();
            setItems((prev) => prev.map((item) => ({ ...item, is_read: true, read_at: item.read_at || new Date().toISOString() })));
            setUnreadCount(0);
        } catch {
            // Ignore transient error
        }
    };

    const handleDelete = async (id, wasUnread) => {
        try {
            await authApi.deleteNotification(id);
            setItems((prev) => prev.filter((item) => item.id !== id));
            if (wasUnread) setUnreadCount((c) => Math.max(0, c - 1));
        } catch {
            // Ignore transient error
        }
    };

    return (
        <div ref={containerRef} className="relative shrink-0">
            <button
                ref={triggerRef}
                type="button"
                aria-label="الإشعارات"
                aria-expanded={open}
                onClick={() => setOpen((v) => !v)}
                className="relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-[#E5E7EB] bg-white text-zinc-700 transition hover:border-[#19326A] hover:text-[#19326A]"
            >
                <Bell aria-hidden="true" className="h-4 w-4" />
                {unreadCount > 0 && (
                    <span className="absolute -end-1 -top-1 inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#E68A2E] px-1 text-[10px] font-extrabold text-white tabular-nums">
                        {unreadCount > 99 ? '99+' : unreadCount}
                    </span>
                )}
            </button>

            <AnimatePresence>
                {open && (
                    <motion.div
                        role="region"
                        aria-label="قائمة الإشعارات"
                        initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, y: 4 }}
                        transition={{ duration: 0.18, ease: [0.22, 1, 0.36, 1] }}
                        className="fixed inset-x-4 top-[4.25rem] z-50 flex max-h-[calc(100dvh-5.5rem)] flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white p-3 shadow-xl sm:absolute sm:inset-x-auto sm:end-0 sm:top-11 sm:w-80 sm:max-w-[90vw]"
                    >
                        <div className="mb-2 flex shrink-0 items-center justify-between border-b border-zinc-100 pb-2">
                            <span className="text-xs font-extrabold text-[#19326A]">الإشعارات</span>
                            {unreadCount > 0 && (
                                <button
                                    type="button"
                                    onClick={handleMarkAllRead}
                                    className="inline-flex items-center gap-1 text-[11px] font-bold text-[#E68A2E] hover:underline"
                                >
                                    <CheckCheck aria-hidden="true" className="h-3.5 w-3.5" />
                                    <span>تعليم الكل كمقروء</span>
                                </button>
                            )}
                        </div>

                        {canQuickEnablePush && (
                            <div className="mb-2 flex shrink-0 items-center justify-between gap-2 rounded-xl border border-[#E68A2E]/30 bg-[#FFF4E5] px-2.5 py-2">
                                <span className="flex min-w-0 items-center gap-1.5 text-[11px] font-bold text-[#9A530B]">
                                    <BellRing aria-hidden="true" className="h-3.5 w-3.5 shrink-0 text-[#E68A2E]" />
                                    <span className="truncate">فعّل إشعارات الموبايل</span>
                                </span>
                                <button
                                    type="button"
                                    disabled={pushBusy}
                                    onClick={handleQuickEnablePush}
                                    className="inline-flex min-h-[40px] shrink-0 items-center rounded-lg bg-[#E68A2E] px-3 py-1.5 text-[11px] font-extrabold text-white transition hover:bg-[#C9731C] disabled:opacity-50"
                                >
                                    {pushBusy ? 'جاري...' : 'تفعيل'}
                                </button>
                            </div>
                        )}
                        {pushError && (
                            <p role="alert" className="mb-2 shrink-0 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700">
                                {pushError}
                            </p>
                        )}

                        {loading ? (
                            <p className="py-6 text-center text-xs font-semibold text-zinc-500">جاري تحميل الإشعارات...</p>
                        ) : items.length === 0 ? (
                            <p className="py-6 text-center text-xs font-semibold text-zinc-500">لا توجد إشعارات حالياً.</p>
                        ) : (
                            <div className="min-h-0 flex-1 space-y-1.5 overflow-y-auto">
                                {items.map((item) => {
                                    const isUnread = !(item.is_read || item.read_at);
                                    return (
                                        <div
                                            key={item.id}
                                            className={`flex items-start justify-between gap-2 rounded-xl p-2.5 text-xs transition ${
                                                isUnread ? 'bg-[#EEF2FA]/70' : 'bg-[#F8F9FC]'
                                            }`}
                                        >
                                            <button
                                                type="button"
                                                onClick={() => handleNotificationClick(item, isUnread)}
                                                className="min-w-0 flex-1 text-start"
                                            >
                                                <p className="font-extrabold text-[#18181B]">{item.title || 'إشعار جديد'}</p>
                                                {item.body && <p className="mt-0.5 text-[11px] leading-relaxed text-zinc-600">{item.body}</p>}
                                            </button>
                                            <button
                                                type="button"
                                                aria-label="حذف الإشعار"
                                                onClick={() => handleDelete(item.id, isUnread)}
                                                className="shrink-0 rounded-lg p-2 text-zinc-400 transition hover:bg-rose-50 hover:text-rose-600"
                                            >
                                                <Trash2 aria-hidden="true" className="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        <div className="mt-2 shrink-0 border-t border-zinc-100 pt-2">
                            <Link
                                to="/notifications"
                                onClick={() => setOpen(false)}
                                className="flex min-h-[40px] w-full items-center justify-center rounded-xl bg-[#F8F9FC] px-3 py-2 text-center text-xs font-extrabold text-[#19326A] transition hover:bg-[#EEF2FA]"
                            >
                                عرض كل الإشعارات وإعدادات الموبايل
                            </Link>
                        </div>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
