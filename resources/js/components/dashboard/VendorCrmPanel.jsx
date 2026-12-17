import React, { useCallback, useEffect, useState } from 'react';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { AlertTriangle, Calendar, CheckCircle2, Clock, MessageCircle, Phone, Search, Send, ShieldCheck, Users } from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';
import TenantTrustModal from './TenantTrustModal';

const LEAD_STAGES = [
    { value: 'all', label: 'الكل', badge: 'bg-zinc-100 text-zinc-700' },
    { value: 'new', label: 'عميل جديد', badge: 'bg-[#EEF2FA] text-[#19326A]' },
    { value: 'contacted', label: 'تم التواصل', badge: 'bg-sky-50 text-sky-700' },
    { value: 'viewing_scheduled', label: 'معاينة مجدولة', badge: 'bg-[#FDF3E7] text-[#C9731C]' },
    { value: 'negotiating', label: 'قيد التفاوض', badge: 'bg-amber-50 text-amber-800' },
    { value: 'closed_won', label: 'تم التعاقد', badge: 'bg-emerald-50 text-emerald-700' },
    { value: 'closed_lost', label: 'ملغي', badge: 'bg-rose-50 text-rose-700' },
];

const STAGE_LABEL_MAP = Object.fromEntries(LEAD_STAGES.map((s) => [s.value, s]));

export default function VendorCrmPanel({ myAds = [] }) {
    const reduceMotion = useReducedMotion();
    const [leads, setLeads] = useState([]);
    const [summary, setSummary] = useState({
        all: 0,
        new: 0,
        contacted: 0,
        viewing_scheduled: 0,
        negotiating: 0,
        closed_won: 0,
        closed_lost: 0,
    });
    const [statusFilter, setStatusFilter] = useState('all');
    const [adFilter, setAdFilter] = useState('');
    const [searchQuery, setSearchQuery] = useState('');
    const [loading, setLoading] = useState(true);
    const [drafts, setDrafts] = useState({});
    const [replyDrafts, setReplyDrafts] = useState({});
    const [replyingId, setReplyingId] = useState(null);
    const [savingId, setSavingId] = useState(null);
    const [feedback, setFeedback] = useState('');
    const [trustTarget, setTrustTarget] = useState(null);
    const [responseReport, setResponseReport] = useState(null);

    const fetchLeads = useCallback(async () => {
        setLoading(true);
        try {
            const res = await dashboardApi.getCrmLeads({
                status: statusFilter,
                ad_id: adFilter || undefined,
                q: searchQuery.trim() || undefined,
            });
            const data = res?.data || {};
            const items = Array.isArray(data.items) ? data.items : [];
            setLeads(items);
            if (data.summary) setSummary(data.summary);
            if (data.response_report) setResponseReport(data.response_report);

            const nextDrafts = {};
            items.forEach((item) => {
                nextDrafts[item.id] = {
                    lead_status: item.lead_status || 'new',
                    vendor_notes: item.vendor_notes || '',
                    next_follow_up_at: item.next_follow_up_at ? String(item.next_follow_up_at).slice(0, 10) : '',
                };
            });
            setDrafts(nextDrafts);
        } catch {
            setLeads([]);
        } finally {
            setLoading(false);
        }
    }, [statusFilter, adFilter, searchQuery]);

    useEffect(() => {
        fetchLeads();
    }, [fetchLeads]);

    const updateDraft = (leadId, patch) => {
        setDrafts((prev) => ({
            ...prev,
            [leadId]: { ...(prev[leadId] || {}), ...patch },
        }));
    };

    const handleSaveLead = async (leadId) => {
        const draft = drafts[leadId];
        if (!draft) return;
        setSavingId(leadId);
        setFeedback('');
        try {
            await dashboardApi.updateCrmLead(leadId, {
                lead_status: draft.lead_status,
                vendor_notes: draft.vendor_notes || null,
                next_follow_up_at: draft.next_follow_up_at || null,
            });
            setFeedback('تم تحديث حالة العميل وملاحظات المتابعة بنجاح.');
            await fetchLeads();
        } catch (err) {
            setFeedback(err?.response?.data?.message || 'تعذر حفظ التعديلات.');
        } finally {
            setSavingId(null);
        }
    };

    const handleSendReply = async (leadId) => {
        const text = String(replyDrafts[leadId] || '').trim();
        if (text.length < 2) {
            setFeedback('يرجى كتابة نص الرد أولاً (حرفان على الأقل).');
            return;
        }
        setReplyingId(leadId);
        setFeedback('');
        try {
            const res = await dashboardApi.replyCrmLead(leadId, text);
            setReplyDrafts((prev) => ({ ...prev, [leadId]: '' }));
            setFeedback(res?.message || 'تم إرسال ردك للعميل بنجاح.');
            await fetchLeads();
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setFeedback(firstErr || err?.response?.data?.message || 'تعذر إرسال الرد.');
        } finally {
            setReplyingId(null);
        }
    };

    return (
        <div className="space-y-5">
            {responseReport && (
                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-2.5">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A]">
                                <Clock className="h-5 w-5" />
                            </span>
                            <div>
                                <p className="text-sm font-extrabold text-[#19326A]">
                                    درجة سرعة الرد: {responseReport.label}
                                </p>
                                <p className="text-xs text-zinc-500 tabular-nums">
                                    نسبة الاستجابة: {responseReport.response_rate ?? 0}%
                                    {responseReport.avg_response_minutes !== null && responseReport.avg_response_minutes !== undefined
                                        ? ` • متوسط الرد: ${responseReport.avg_response_minutes} دقيقة`
                                        : ''}
                                </p>
                            </div>
                        </div>
                        <span className="rounded-full bg-[#EEF2FA] px-3 py-1 text-xs font-extrabold text-[#19326A] tabular-nums">
                            إجمالي المتفاعلين: {responseReport.total_leads ?? 0}
                        </span>
                    </div>

                    {Number(responseReport.delayed_unanswered_count || 0) > 0 && (
                        <div
                            role="alert"
                            className="mt-3 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-[#FFF4E5] p-3.5 text-xs font-bold text-[#92400E]"
                        >
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-[#E68A2E]" />
                            <span>
                                تنبيه: لديك {responseReport.delayed_unanswered_count} عملاء ينتظرون رداً منذ أكثر من ساعتين. التأخر في الرد يجعلك تخسر العملاء لمعلنين أسرع استجابة — حدّث حالة العميل الآن.
                            </span>
                        </div>
                    )}
                </div>
            )}

            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#19326A]">
                            <Users className="h-5 w-5 text-[#E68A2E]" />
                            <span>إدارة العملاء والمهتمين (CRM)</span>
                        </h2>
                        <p className="mt-1 text-sm text-zinc-500">
                            تابع كل عميل تواصل معك، حدد مرحلته، وسجّل ملاحظاتك ومواعيد المعاينة.
                        </p>
                    </div>
                    <span className="rounded-full bg-[#EEF2FA] px-3 py-1 text-xs font-extrabold text-[#19326A] tabular-nums">
                        إجمالي العملاء: {summary.all ?? 0}
                    </span>
                </div>

                <div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                    {LEAD_STAGES.map((stage) => {
                        const active = statusFilter === stage.value;
                        return (
                            <button
                                key={stage.value}
                                type="button"
                                onClick={() => setStatusFilter(stage.value)}
                                className={`rounded-xl border p-2.5 text-start transition ${
                                    active
                                        ? 'border-[#19326A] bg-[#EEF2FA] ring-1 ring-[#19326A]/20'
                                        : 'border-[#E5E7EB] bg-[#F8F9FC] hover:border-zinc-300'
                                }`}
                            >
                                <p className="text-[11px] font-bold text-zinc-600">{stage.label}</p>
                                <p className="mt-1 text-lg font-extrabold text-[#19326A] tabular-nums">
                                    {summary[stage.value] ?? 0}
                                </p>
                            </button>
                        );
                    })}
                </div>

                <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div className="relative sm:col-span-2">
                        <Search className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                        <input
                            type="text"
                            aria-label="بحث عن عميل أو إعلان"
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            placeholder="ابحث باسم العميل أو رقم الهاتف أو عنوان الإعلان..."
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-3 ps-10 text-sm font-semibold outline-none focus:border-[#19326A]"
                        />
                    </div>
                    <select
                        aria-label="تصفية حسب الإعلان"
                        value={adFilter}
                        onChange={(e) => setAdFilter(e.target.value)}
                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-bold outline-none focus:border-[#19326A]"
                    >
                        <option value="">كل الإعلانات</option>
                        {myAds.map((ad) => (
                            <option key={ad.id} value={ad.id}>
                                {ad.title}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            {feedback && (
                <motion.div
                    role="status"
                    aria-live="polite"
                    initial={reduceMotion ? false : { opacity: 0, y: -6 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                    className="flex items-center gap-2 rounded-xl bg-[#EEF2FA] px-4 py-2.5 text-xs font-bold text-[#19326A]"
                >
                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                    <span>{feedback}</span>
                </motion.div>
            )}

            {loading ? (
                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold text-zinc-500">
                    جاري تحميل سجل العملاء...
                </div>
            ) : leads.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-[#E5E7EB] bg-white p-10 text-center">
                    <Users className="mx-auto h-10 w-10 text-zinc-300" />
                    <p className="mt-3 text-sm font-extrabold text-[#19326A]">لا يوجد عملاء في هذه المرحلة حالياً</p>
                    <p className="mt-1 text-xs text-zinc-500">
                        عند تواصل أي عميل مع إعلاناتك بالاتصال أو الاستفسار سيظهر هنا تلقائياً لمتابعته.
                    </p>
                </div>
            ) : (
                <div className="space-y-3">
                    {leads.map((lead, idx) => {
                        const draft = drafts[lead.id] || {
                            lead_status: lead.lead_status || 'new',
                            vendor_notes: lead.vendor_notes || '',
                            next_follow_up_at: '',
                        };
                        const stageMeta = STAGE_LABEL_MAP[lead.lead_status] || STAGE_LABEL_MAP.new;
                        const cleanPhone = String(lead.user_phone || '').replace(/[^\d]/g, '');
                        const statusId = `lead-status-${lead.id}`;
                        const followUpId = `lead-followup-${lead.id}`;
                        const notesId = `lead-notes-${lead.id}`;

                        return (
                            <motion.div
                                key={lead.id}
                                initial={reduceMotion ? false : { opacity: 0, y: 10 }}
                                animate={{ opacity: 1, y: 0 }}
                                transition={{ duration: 0.22, delay: reduceMotion ? 0 : Math.min(idx * 0.03, 0.2), ease: [0.22, 1, 0.36, 1] }}
                                className="rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-xs sm:p-5"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h3 className="text-sm font-extrabold text-[#18181B]">
                                                {lead.user_name || 'عميل مهتم'}
                                            </h3>
                                            <span className={`rounded-full px-2.5 py-0.5 text-[11px] font-bold ${stageMeta.badge}`}>
                                                {stageMeta.label}
                                            </span>
                                            {lead.wants_whatsapp_reply && (
                                                <span className="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                                    يفضل الرد واتساب
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-1 text-xs font-semibold text-zinc-500">
                                            الإعلان: <span className="font-bold text-[#19326A]">{lead.ad_title}</span>
                                        </p>
                                        {lead.message && (
                                            <p className="mt-2 rounded-xl bg-[#F8F9FC] px-3 py-2 text-sm text-zinc-700">
                                                {lead.message}
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        {lead.user_id && (
                                            <button
                                                type="button"
                                                onClick={() => setTrustTarget({ id: lead.user_id, name: lead.user_name })}
                                                className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#EEF2FA]/60 px-3 py-1.5 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                                            >
                                                <ShieldCheck className="h-3.5 w-3.5 text-[#E68A2E]" />
                                                <span>ملف الثقة</span>
                                            </button>
                                        )}
                                        {lead.user_phone && (
                                            <a
                                                href={`tel:${lead.user_phone}`}
                                                dir="ltr"
                                                className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-3 py-1.5 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                                            >
                                                <Phone className="h-3.5 w-3.5" />
                                                <span>{lead.user_phone}</span>
                                            </a>
                                        )}
                                        {cleanPhone && (
                                            <a
                                                href={`https://wa.me/${cleanPhone.startsWith('0') ? `2${cleanPhone}` : cleanPhone}`}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700"
                                            >
                                                <MessageCircle className="h-3.5 w-3.5" />
                                                <span>واتساب</span>
                                            </a>
                                        )}
                                    </div>
                                </div>

                                <div className="mt-4 grid grid-cols-1 gap-3 border-t border-zinc-100 pt-3 sm:grid-cols-2 lg:grid-cols-12">
                                    <div className="lg:col-span-3">
                                        <label htmlFor={statusId} className="mb-1 block text-[11px] font-bold text-zinc-500">
                                            مرحلة العميل
                                        </label>
                                        <select
                                            id={statusId}
                                            value={draft.lead_status}
                                            onChange={(e) => updateDraft(lead.id, { lead_status: e.target.value })}
                                            className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-2.5 text-sm font-bold outline-none focus:border-[#19326A]"
                                        >
                                            {LEAD_STAGES.filter((s) => s.value !== 'all').map((s) => (
                                                <option key={s.value} value={s.value}>
                                                    {s.label}
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div className="lg:col-span-3">
                                        <label htmlFor={followUpId} className="mb-1 flex items-center gap-1 text-[11px] font-bold text-zinc-500">
                                            <Calendar className="h-3 w-3" />
                                            <span>موعد المتابعة</span>
                                        </label>
                                        <input
                                            id={followUpId}
                                            type="date"
                                            value={draft.next_follow_up_at}
                                            onChange={(e) => updateDraft(lead.id, { next_follow_up_at: e.target.value })}
                                            className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-2.5 text-sm font-semibold outline-none focus:border-[#19326A]"
                                        />
                                    </div>

                                    <div className="lg:col-span-4">
                                        <label htmlFor={notesId} className="mb-1 block text-[11px] font-bold text-zinc-500">
                                            ملاحظات المتابعة
                                        </label>
                                        <input
                                            id={notesId}
                                            type="text"
                                            value={draft.vendor_notes}
                                            onChange={(e) => updateDraft(lead.id, { vendor_notes: e.target.value })}
                                            placeholder="اكتب ملخص المكالمة أو موعد المعاينة..."
                                            className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                                        />
                                    </div>

                                    <div className="flex items-end lg:col-span-2">
                                        <button
                                            type="button"
                                            disabled={savingId === lead.id}
                                            onClick={() => handleSaveLead(lead.id)}
                                            className="h-10 w-full rounded-xl bg-[#19326A] text-sm font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                        >
                                            {savingId === lead.id ? 'جاري الحفظ...' : 'حفظ'}
                                        </button>
                                    </div>
                                </div>

                                <div className="mt-3 flex flex-col gap-2 border-t border-zinc-100 pt-3 sm:flex-row sm:items-center">
                                    <input
                                        type="text"
                                        aria-label="الرد على العميل داخل المنصة"
                                        value={replyDrafts[lead.id] || ''}
                                        onChange={(e) =>
                                            setReplyDrafts((prev) => ({ ...prev, [lead.id]: e.target.value }))
                                        }
                                        placeholder="اكتب رداً مباشراً للعميل (سيصل إشعاراً فورياً لحسابه على المنصة)..."
                                        className="h-10 flex-1 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold outline-none focus:border-[#19326A]"
                                    />
                                    <button
                                        type="button"
                                        disabled={replyingId === lead.id}
                                        onClick={() => handleSendReply(lead.id)}
                                        className="inline-flex h-10 shrink-0 items-center justify-center gap-1.5 rounded-xl bg-[#E68A2E] px-4 text-xs font-extrabold text-white transition hover:bg-[#C9731C] disabled:opacity-60"
                                    >
                                        <Send className="h-3.5 w-3.5" />
                                        <span>{replyingId === lead.id ? 'جاري الإرسال...' : 'إرسال رد للعميل'}</span>
                                    </button>
                                </div>
                            </motion.div>
                        );
                    })}
                </div>
            )}

            <AnimatePresence>
                {trustTarget && (
                    <TenantTrustModal
                        userId={trustTarget.id}
                        userName={trustTarget.name}
                        onClose={() => setTrustTarget(null)}
                    />
                )}
            </AnimatePresence>
        </div>
    );
}
