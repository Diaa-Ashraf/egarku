import React, { useCallback, useEffect, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { Bell, CheckCheck, Trash2 } from 'lucide-react';
import { authApi } from '../../api/modules/authApi';

function resolveNotificationRoute(item) {
    const targetUrl = item?.data?.target_url;
    if (typeof targetUrl === 'string' && targetUrl.startsWith('/') && !targetUrl.startsWith('//')) {
        return targetUrl;
    }

    const adId = item?.data?.ad_id || item?.related_id;

    switch (item?.type) {
        case 'availability_check':
        case 'ad_auto_hidden':
        case 'ad_approved':
        case 'ad_rejected':
            return '/dashboard?tab=ads';
        case 'new_contact':
            return '/dashboard?tab=crm';
        case 'new_review':
            return '/dashboard?tab=reviews';
        case 'weekly_digest':
            return '/dashboard';
        case 'verification_update':
            return '/dashboard?tab=verification';
        case 'subscription_expiring':
        case 'payment_confirmed':
        case 'payment_rejected':
            return '/dashboard?tab=plans';
        case 'b2b_invoice':
            return '/b2b';
        case 'room_application':
            return '/rooms';
        case 'contract_update':
        case 'review_request':
            return '/contracts';
        case 'property_match_alert':
            return '/matching';
        case 'report_update':
            return adId ? `/ads/${adId}` : '/dashboard';
        default:
            return null;
    }
}

export default function NotificationsBell() {
    const navigate = useNavigate();
    const reduceMotion = useReducedMotion();
    const containerRef = useRef(null);
    const [open, setOpen] = useState(false);
    const [unreadCount, setUnreadCount] = useState(0);
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(false);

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

        const onOutsideClick = (e) => {
            if (containerRef.current && !containerRef.current.contains(e.target)) {
                setOpen(false);
            }
        };
        const onKeyDown = (e) => {
            if (e.key === 'Escape') setOpen(false);
        };

        document.addEventListener('pointerdown', onOutsideClick);
        window.addEventListener('keydown', onKeyDown);
        return () => {
            document.removeEventListener('pointerdown', onOutsideClick);
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [open, fetchNotifications]);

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
                        className="fixed inset-x-4 top-[4.25rem] z-50 rounded-2xl border border-[#E5E7EB] bg-white p-3 shadow-xl sm:absolute sm:inset-x-auto sm:end-0 sm:top-11 sm:w-80 sm:max-w-[90vw]"
                    >
                        <div className="mb-2 flex items-center justify-between border-b border-zinc-100 pb-2">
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

                        {loading ? (
                            <p className="py-6 text-center text-xs font-semibold text-zinc-500">جاري تحميل الإشعارات...</p>
                        ) : items.length === 0 ? (
                            <p className="py-6 text-center text-xs font-semibold text-zinc-500">لا توجد إشعارات حالياً.</p>
                        ) : (
                            <div className="max-h-80 space-y-1.5 overflow-y-auto">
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
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
