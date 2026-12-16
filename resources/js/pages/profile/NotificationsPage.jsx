import React, { useCallback, useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import { Bell, Check, CheckCheck, Trash2 } from 'lucide-react';
import { authApi } from '../../api/modules/authApi';
import { useAuth } from '../../contexts/AuthContext';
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

    const loadNotifications = useCallback(async () => {
        if (!user) {
            setLoading(false);
            return;
        }
        setLoading(true);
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
            setItems([]);
        } finally {
            setLoading(false);
        }
    }, [user]);

    useEffect(() => {
        loadNotifications();
    }, [loadNotifications]);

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
                    <Bell className="mx-auto h-10 w-10 text-[#E68A2E]" />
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
                        <Bell className="h-6 w-6 text-[#FBBF24]" />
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
                        <CheckCheck className="h-4 w-4" />
                        <span>تعليم الكل كمقروء ({unreadCount})</span>
                    </button>
                )}
            </motion.div>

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
                                            <Check className="h-4 w-4" />
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        aria-label="حذف الإشعار"
                                        onClick={() => handleDelete(item.id, isUnread)}
                                        className="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#E5E7EB] bg-white text-zinc-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <Trash2 className="h-4 w-4" />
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
