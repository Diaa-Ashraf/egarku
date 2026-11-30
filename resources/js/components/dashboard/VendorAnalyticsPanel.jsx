import React, { useEffect, useState } from 'react';
import { motion, useReducedMotion } from 'motion/react';
import { BarChart3, Eye, MessageCircle, MessageSquare, Phone, TrendingUp } from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';

const CONTACT_TYPE_LABELS = {
    phone: 'كشف رقم الهاتف',
    whatsapp: 'تواصل واتساب',
    inquiry: 'استفسارات ورسائل',
};

const AD_STATUS_LABELS = {
    active: 'نشط',
    pending: 'قيد المراجعة',
    rejected: 'مرفوض',
    expired: 'منتهي',
};

export default function VendorAnalyticsPanel() {
    const reduceMotion = useReducedMotion();
    const [data, setData] = useState({ ads_performance: [], contacts_by_type: [], views_last_7days: [] });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError('');
        dashboardApi
            .getAnalytics()
            .then((res) => {
                if (!active) return;
                const payload = res?.data || {};
                setData({
                    ads_performance: Array.isArray(payload.ads_performance) ? payload.ads_performance : [],
                    contacts_by_type: Array.isArray(payload.contacts_by_type) ? payload.contacts_by_type : [],
                    views_last_7days: Array.isArray(payload.views_last_7days) ? payload.views_last_7days : [],
                });
            })
            .catch(() => {
                if (active) setError('تعذر تحميل التحليلات التفصيلية.');
            })
            .finally(() => {
                if (active) setLoading(false);
            });
        return () => {
            active = false;
        };
    }, []);

    if (loading) {
        return (
            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold text-zinc-500">
                جاري تحميل التحليلات التفصيلية...
            </div>
        );
    }

    if (error) {
        return (
            <div role="alert" className="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center text-xs font-bold text-rose-700">
                {error}
            </div>
        );
    }

    const maxViews7d = Math.max(1, ...data.views_last_7days.map((d) => Number(d.views || 0)));

    return (
        <div className="space-y-6">
            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#19326A]">
                    <BarChart3 className="h-5 w-5 text-[#E68A2E]" />
                    <span>توزيع التواصل حسب القناة</span>
                </h2>
                <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    {['whatsapp', 'phone', 'inquiry'].map((channel, idx) => {
                        const found = data.contacts_by_type.find((item) => item.contact_type === channel);
                        return (
                            <motion.div
                                key={channel}
                                initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                                animate={{ opacity: 1, y: 0 }}
                                transition={{ duration: 0.2, delay: reduceMotion ? 0 : idx * 0.04 }}
                                className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-4"
                            >
                                <p className="text-xs font-bold text-zinc-500">
                                    {CONTACT_TYPE_LABELS[channel] || channel}
                                </p>
                                <p className="mt-1.5 text-2xl font-extrabold text-[#19326A] tabular-nums">{found?.count ?? 0}</p>
                            </motion.div>
                        );
                    })}
                </div>
            </div>

            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                <h3 className="flex items-center gap-2 text-base font-extrabold text-[#19326A]">
                    <TrendingUp className="h-4 w-4 text-[#E68A2E]" />
                    <span>المشاهدات خلال آخر 7 أيام</span>
                </h3>
                {data.views_last_7days.length === 0 ? (
                    <p className="mt-3 text-xs font-semibold text-zinc-500">لا توجد مشاهدات مسجلة في آخر 7 أيام.</p>
                ) : (
                    <div className="mt-4 space-y-2.5">
                        {data.views_last_7days.map((row) => {
                            const count = Number(row.views || 0);
                            const pct = Math.max(6, Math.round((count / maxViews7d) * 100));
                            return (
                                <div key={row.date} className="flex items-center gap-3 text-xs">
                                    <span className="w-24 shrink-0 font-bold text-zinc-600 tabular-nums" dir="ltr">
                                        {row.date}
                                    </span>
                                    <div className="h-3 flex-1 overflow-hidden rounded-full bg-[#EEF2FA]">
                                        <div className="h-full rounded-full bg-[#19326A]" style={{ width: `${pct}%` }} />
                                    </div>
                                    <span className="w-12 shrink-0 text-end font-extrabold text-[#19326A] tabular-nums">
                                        {count}
                                    </span>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>

            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                <h3 className="text-base font-extrabold text-[#19326A]">أداء أفضل الإعلانات</h3>
                {data.ads_performance.length === 0 ? (
                    <p className="mt-3 text-xs font-semibold text-zinc-500">لم تنشر إعلانات بعد لعرض أدائها.</p>
                ) : (
                    <div className="mt-4 space-y-2.5">
                        {data.ads_performance.map((ad) => (
                            <div
                                key={ad.id}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-100 bg-[#F8F9FC] p-3.5"
                            >
                                <div className="flex min-w-0 items-center gap-3">
                                    <img
                                        src={ad.main_image || '/images/placeholder-unit.jpg'}
                                        alt={ad.title}
                                        onError={(e) => {
                                            e.currentTarget.onerror = null;
                                            e.currentTarget.src = '/images/placeholder-unit.jpg';
                                        }}
                                        className="h-12 w-12 shrink-0 rounded-xl object-cover"
                                    />
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-bold text-[#18181B]">{ad.title}</p>
                                        <span className="inline-block rounded-full bg-[#EEF2FA] px-2 py-0.5 text-[10px] font-bold text-[#19326A]">
                                            {AD_STATUS_LABELS[ad.status] || ad.status}
                                        </span>
                                    </div>
                                </div>
                                <div className="flex flex-wrap items-center gap-3 text-xs font-bold text-zinc-600 tabular-nums">
                                    <span className="inline-flex items-center gap-1">
                                        <Eye className="h-3.5 w-3.5 text-[#E68A2E]" />
                                        {ad.views_count ?? 0} مشاهدة
                                    </span>
                                    <span className="inline-flex items-center gap-1">
                                        <MessageSquare className="h-3.5 w-3.5 text-[#19326A]" />
                                        {ad.contacts_count ?? 0} تواصل
                                    </span>
                                    <span className="inline-flex items-center gap-1 text-emerald-700">
                                        <MessageCircle className="h-3.5 w-3.5" />
                                        {ad.whatsapp_clicks ?? 0} واتساب
                                    </span>
                                    <span className="inline-flex items-center gap-1 text-[#19326A]">
                                        <Phone className="h-3.5 w-3.5" />
                                        {ad.phone_clicks ?? 0} هاتف
                                    </span>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}
