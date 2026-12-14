import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import {
    Camera,
    CheckCircle2,
    ClipboardCheck,
    Copy,
    ExternalLink,
    FileCheck2,
    Film,
    KeyRound,
    PlusCircle,
    ShieldCheck,
    Trash2,
    Upload,
    X,
} from 'lucide-react';
import { handoverApi } from '../../api/modules/handoverApi';
import { dashboardApi } from '../../api/modules/dashboardApi';
import { useAuth } from '../../contexts/AuthContext';

const DEFAULT_CHECKLIST = [
    { room: 'الريسبشن والصالة', status: 'good', notes: '' },
    { room: 'المطبخ', status: 'good', notes: '' },
    { room: 'الحمام', status: 'good', notes: '' },
    { room: 'غرفة النوم الرئيسية', status: 'good', notes: '' },
    { room: 'الأجهزة والتكييفات', status: 'good', notes: '' },
];

const STATUS_META = {
    pending_counterparty: {
        label: 'بانتظار اعتماد الطرف الآخر',
        cls: 'bg-[#FFF4E5] text-[#B45309] border border-[#E68A2E]/30',
    },
    locked: {
        label: 'معتمد ومجمّد نهائياً',
        cls: 'bg-emerald-50 text-[#0F766E] border border-emerald-200',
    },
    disputed: {
        label: 'معلّق بملاحظة خلاف',
        cls: 'bg-rose-50 text-rose-700 border border-rose-200',
    },
};

const TYPE_LABELS = {
    checkin: 'محضر استلام (دخول)',
    checkout: 'محضر تسليم (خروج)',
};

export default function HandoverInspectionsPage() {
    const { user, isVendor } = useAuth();
    const reduceMotion = useReducedMotion();

    const [view, setView] = useState('list');
    const [reports, setReports] = useState([]);
    const [loading, setLoading] = useState(true);
    const [myAds, setMyAds] = useState([]);
    const [feedback, setFeedback] = useState({ type: '', text: '' });
    const [createdReport, setCreatedReport] = useState(null);
    const [copyMsg, setCopyMsg] = useState('');

    const [form, setForm] = useState({
        creator_role: isVendor ? 'landlord' : 'tenant',
        report_type: 'checkin',
        ad_id: '',
        parent_report_id: '',
        property_title: '',
        property_address: '',
        counterparty_name: '',
        counterparty_phone: '',
        inspection_date: new Date().toISOString().slice(0, 10),
        keys_count: 2,
        meter_electricity: '',
        meter_water: '',
        meter_gas: '',
        general_notes: '',
    });
    const [checklist, setChecklist] = useState(DEFAULT_CHECKLIST);
    const [photos, setPhotos] = useState([]);
    const [videoFile, setVideoFile] = useState(null);
    const [submitting, setSubmitting] = useState(false);

    const fetchReports = useCallback(async () => {
        if (!user) {
            setLoading(false);
            return;
        }
        setLoading(true);
        try {
            const res = await handoverApi.list({ per_page: 20 });
            const items = Array.isArray(res?.data) ? res.data : Array.isArray(res?.data?.data) ? res.data.data : [];
            setReports(items);
        } catch {
            setReports([]);
        } finally {
            setLoading(false);
        }
    }, [user]);

    useEffect(() => {
        fetchReports();
    }, [fetchReports]);

    useEffect(() => {
        if (!user || !isVendor) {
            return;
        }
        dashboardApi
            .getMyAds()
            .then((r) => setMyAds(Array.isArray(r?.data) ? r.data : []))
            .catch(() => setMyAds([]));
    }, [user, isVendor]);

    useEffect(() => {
        setForm((prev) => ({
            ...prev,
            creator_role: isVendor ? 'landlord' : 'tenant',
        }));
    }, [isVendor]);

    const handleChecklistChange = (idx, field, value) => {
        setChecklist((prev) => prev.map((row, i) => (i === idx ? { ...row, [field]: value } : row)));
    };

    const handleAddRoomRow = () => {
        if (checklist.length >= 20) return;
        setChecklist((prev) => [...prev, { room: 'غرفة إضافية', status: 'good', notes: '' }]);
    };

    const handleRemoveRoomRow = (idx) => {
        if (checklist.length <= 1) return;
        setChecklist((prev) => prev.filter((_, i) => i !== idx));
    };

    const handleCopyShareLink = (report) => {
        const shareUrl = `${window.location.origin}/inspections/share/${report.share_token}`;
        const shareText = `محضر ${TYPE_LABELS[report.report_type] || 'استلام'} مصوّر (${report.report_number}) للوحدة: ${report.property_title}\nراجع الصور والفيديو واعتمد المحضر عبر الرابط:\n${shareUrl}`;

        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(shareText).then(
                () => setCopyMsg(`تم نسخ رابط ورسالة مشاركة المحضر ${report.report_number}.`),
                () => setCopyMsg('تعذر النسخ التلقائي، انسخ الرابط يدوياً.')
            );
        }
    };

    const handleCreateSubmit = async (e) => {
        e.preventDefault();
        setFeedback({ type: '', text: '' });

        if (photos.length === 0 && !videoFile) {
            setFeedback({ type: 'error', text: 'يجب إرفاق صورة واحدة أو فيديو واحد على الأقل لتوثيق حالة الوحدة.' });
            return;
        }

        if (videoFile && videoFile.size > 30 * 1024 * 1024) {
            setFeedback({ type: 'error', text: 'الحد الأقصى لحجم الفيديو هو 30 ميجابايت.' });
            return;
        }

        setSubmitting(true);
        try {
            const fd = new FormData();
            fd.append('creator_role', form.creator_role);
            fd.append('report_type', form.report_type);
            if (form.ad_id) fd.append('ad_id', form.ad_id);
            if (form.report_type === 'checkout' && form.parent_report_id) {
                fd.append('parent_report_id', form.parent_report_id);
            }
            fd.append('property_title', form.property_title);
            if (form.property_address) fd.append('property_address', form.property_address);
            fd.append('counterparty_name', form.counterparty_name);
            fd.append('counterparty_phone', form.counterparty_phone);
            if (form.inspection_date) fd.append('inspection_date', form.inspection_date);
            fd.append('keys_count', String(form.keys_count ?? 1));
            fd.append(
                'meter_readings',
                JSON.stringify({
                    electricity: form.meter_electricity || '',
                    water: form.meter_water || '',
                    gas: form.meter_gas || '',
                })
            );
            fd.append(
                'room_checklist',
                JSON.stringify(checklist.filter((row) => String(row.room || '').trim() !== ''))
            );
            if (form.general_notes) fd.append('general_notes', form.general_notes);

            photos.forEach((file) => fd.append('photos[]', file));
            if (videoFile) fd.append('video', videoFile);

            const res = await handoverApi.create(fd);
            const report = res?.data || null;
            setCreatedReport(report);
            setFeedback({ type: 'success', text: res?.message || 'تم إنشاء المحضر المصوّر وحفظه بنجاح.' });
            setPhotos([]);
            setVideoFile(null);
            setChecklist(DEFAULT_CHECKLIST);
            setForm((prev) => ({
                ...prev,
                property_title: '',
                property_address: '',
                counterparty_name: '',
                counterparty_phone: '',
                meter_electricity: '',
                meter_water: '',
                meter_gas: '',
                general_notes: '',
            }));
            fetchReports();
            setView('list');
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setFeedback({
                type: 'error',
                text: firstErr || err?.response?.data?.message || 'تعذر حفظ المحضر، راجع البيانات المرفقة.',
            });
        } finally {
            setSubmitting(false);
        }
    };

    if (!user) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-16 text-center">
                <div className="rounded-3xl border border-[#E5E7EB] bg-white p-8 shadow-xs">
                    <ClipboardCheck className="mx-auto h-12 w-12 text-[#E68A2E]" />
                    <h1 className="mt-3 text-xl font-extrabold text-[#19326A]">محضر الاستلام والتسليم المصوّر (فيديو وصور)</h1>
                    <p className="mt-2 text-sm leading-relaxed text-[#52525B]">
                        وثّق حالة الشقة وقراءات العدادات بالفيديو والصور يوم استلام المفتاح حتى يضمن المالك والمستأجر حقهما بالكامل وتنتهي خلافات خصم التأمين.
                    </p>
                    <Link
                        to="/login"
                        className="mt-6 inline-flex min-h-[44px] items-center rounded-xl bg-[#19326A] px-6 text-sm font-bold text-white transition hover:bg-[#122550]"
                    >
                        سجّل دخولك لإنشاء أو مراجعة محاضر الاستلام
                    </Link>
                </div>
            </div>
        );
    }

    const checkinReports = reports.filter((r) => r.report_type === 'checkin');

    return (
        <motion.div
            initial={reduceMotion ? false : { opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
            className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10"
        >
            {/* Hero Banner */}
            <div className="rounded-3xl bg-[#19326A] p-6 text-white shadow-sm sm:p-8">
                <div className="flex flex-col justify-between gap-5 lg:flex-row lg:items-end">
                    <div className="max-w-3xl">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-bold text-[#FBBF24]">
                            <ShieldCheck className="h-3.5 w-3.5" />
                            أداة توثيق مجانية لحفظ حق الطرفين يوم الاستلام والخروج
                        </span>
                        <h1 className="mt-3 text-2xl font-extrabold sm:text-3xl">
                            محضر الاستلام والتسليم المصوّر (فيديو وصور)
                        </h1>
                        <p className="mt-1.5 text-sm leading-relaxed text-slate-200">
                            ارفع فيديو وصور كل غرفة وقراءات العدادات وعدد المفاتيح، وشارك رابط المحضر مع الطرف الآخر للاعتماد والتجميد النهائي ببصمة تحقق غير قابلة للتعديل.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <button
                            type="button"
                            onClick={() => {
                                setFeedback({ type: '', text: '' });
                                setView('list');
                            }}
                            className={`inline-flex min-h-[44px] items-center gap-2 rounded-xl px-4 text-xs font-extrabold transition ${
                                view === 'list' ? 'bg-white text-[#19326A]' : 'bg-white/15 text-white hover:bg-white/25'
                            }`}
                        >
                            <FileCheck2 className="h-4 w-4" />
                            <span>محاضري ({reports.length})</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                setFeedback({ type: '', text: '' });
                                setView('create');
                            }}
                            className={`inline-flex min-h-[44px] items-center gap-2 rounded-xl px-4 text-xs font-extrabold transition ${
                                view === 'create' ? 'bg-[#E68A2E] text-white' : 'bg-[#E68A2E]/90 text-white hover:bg-[#C9731C]'
                            }`}
                        >
                            <PlusCircle className="h-4 w-4" />
                            <span>إنشاء محضر استلام جديد</span>
                        </button>
                    </div>
                </div>
            </div>

            {feedback.text && (
                <div
                    role={feedback.type === 'error' ? 'alert' : 'status'}
                    aria-live="polite"
                    className={`mt-5 rounded-2xl px-4 py-3 text-sm font-bold ${
                        feedback.type === 'error'
                            ? 'border border-rose-200 bg-rose-50 text-rose-700'
                            : 'border border-emerald-200 bg-emerald-50 text-[#0F766E]'
                    }`}
                >
                    {feedback.text}
                </div>
            )}

            {createdReport && (
                <div className="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#19326A]/25 bg-[#EEF2FA] p-4 text-xs font-bold text-[#19326A]">
                    <span>
                        تم إصدار المحضر رقم <strong className="tabular-nums">{createdReport.report_number}</strong> وجاهز لمشاركته مع{' '}
                        {createdReport.counterparty_name}.
                    </span>
                    <div className="flex flex-wrap gap-2">
                        <button
                            type="button"
                            onClick={() => handleCopyShareLink(createdReport)}
                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[#19326A] px-3.5 text-white transition hover:bg-[#122550]"
                        >
                            <Copy className="h-3.5 w-3.5" />
                            <span>نسخ رسالة المشاركة للواتساب</span>
                        </button>
                        <Link
                            to={`/inspections/share/${createdReport.share_token}`}
                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#19326A] bg-white px-3.5 text-[#19326A]"
                        >
                            <ExternalLink className="h-3.5 w-3.5" />
                            <span>فتح المحضر</span>
                        </Link>
                    </div>
                </div>
            )}

            {copyMsg && (
                <div role="status" aria-live="polite" className="mt-3 rounded-xl bg-emerald-50 px-4 py-2 text-xs font-bold text-[#0F766E]">
                    {copyMsg}
                </div>
            )}

            <AnimatePresence mode="wait">
                {view === 'list' ? (
                    <motion.div
                        key="inspections-list"
                        initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, y: -4 }}
                        transition={{ duration: 0.2 }}
                        className="mt-6"
                    >
                        {loading ? (
                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold text-zinc-500">
                                جاري تحميل محاضر الاستلام والتسليم...
                            </div>
                        ) : reports.length === 0 ? (
                            <div className="rounded-3xl border border-dashed border-[#E5E7EB] bg-white p-10 text-center">
                                <ClipboardCheck className="mx-auto h-10 w-10 text-[#E68A2E]" />
                                <h2 className="mt-3 text-lg font-extrabold text-[#18181B]">لا توجد محاضر مسجلة في حسابك حتى الآن</h2>
                                <p className="mt-1 text-xs text-zinc-500">
                                    أنشئ أول محضر استلام مصوّر يوم توقيع العقد واستلام المفتاح لتوثيق حالة الشقة بالكامل.
                                </p>
                                <button
                                    type="button"
                                    onClick={() => setView('create')}
                                    className="mt-5 inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[#E68A2E] px-5 text-xs font-extrabold text-white transition hover:bg-[#C9731C]"
                                >
                                    <PlusCircle className="h-4 w-4" />
                                    <span>ابدأ بإنشاء أول محضر الآن</span>
                                </button>
                            </div>
                        ) : (
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                                {reports.map((report) => {
                                    const statusInfo = STATUS_META[report.status] || STATUS_META.pending_counterparty;
                                    const mediaList = Array.isArray(report.media) ? report.media : [];
                                    const photosCount = mediaList.filter((m) => m.media_type === 'photo').length;
                                    const videosCount = mediaList.filter((m) => m.media_type === 'video').length;

                                    return (
                                        <div
                                            key={report.id}
                                            className="flex flex-col justify-between rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-xs"
                                        >
                                            <div>
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <span className="rounded-lg bg-[#F8F9FC] px-2.5 py-1 text-[11px] font-extrabold text-[#19326A] tabular-nums">
                                                        {report.report_number}
                                                    </span>
                                                    <span className={`rounded-full px-2.5 py-0.5 text-[11px] font-bold ${statusInfo.cls}`}>
                                                        {statusInfo.label}
                                                    </span>
                                                </div>

                                                <h3 className="mt-3 text-base font-extrabold text-[#18181B]">
                                                    {report.property_title}
                                                </h3>
                                                <p className="mt-1 text-xs font-bold text-[#E68A2E]">
                                                    {TYPE_LABELS[report.report_type] || report.report_type}
                                                </p>

                                                <div className="mt-3 space-y-1 text-xs text-zinc-600 tabular-nums">
                                                    <p>الطرف الآخر: {report.counterparty_name} ({report.counterparty_phone})</p>
                                                    <p>
                                                        تاريخ المعاينة:{' '}
                                                        {report.inspection_date
                                                            ? new Date(report.inspection_date).toLocaleDateString('ar-EG')
                                                            : '-'}
                                                    </p>
                                                    <p className="flex items-center gap-3 pt-1 font-bold text-[#19326A]">
                                                        <span className="inline-flex items-center gap-1">
                                                            <Camera className="h-3.5 w-3.5" />
                                                            {photosCount} صور
                                                        </span>
                                                        <span className="inline-flex items-center gap-1">
                                                            <Film className="h-3.5 w-3.5" />
                                                            {videosCount} فيديو
                                                        </span>
                                                        <span className="inline-flex items-center gap-1">
                                                            <KeyRound className="h-3.5 w-3.5" />
                                                            {report.keys_count ?? 0} مفاتيح
                                                        </span>
                                                    </p>
                                                </div>
                                            </div>

                                            <div className="mt-4 flex flex-wrap gap-2 border-t border-[#E5E7EB] pt-4">
                                                <Link
                                                    to={`/inspections/share/${report.share_token}`}
                                                    className="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#19326A] px-3 text-xs font-bold text-white transition hover:bg-[#122550]"
                                                >
                                                    <ExternalLink className="h-3.5 w-3.5" />
                                                    <span>عرض / اعتماد / طباعة</span>
                                                </Link>
                                                <button
                                                    type="button"
                                                    onClick={() => handleCopyShareLink(report)}
                                                    aria-label="نسخ رابط المشاركة"
                                                    className="inline-flex min-h-[40px] items-center justify-center gap-1 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                                                >
                                                    <Copy className="h-3.5 w-3.5" />
                                                    <span>مشاركة</span>
                                                </button>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </motion.div>
                ) : (
                    <motion.form
                        key="inspections-create"
                        onSubmit={handleCreateSubmit}
                        initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, y: -4 }}
                        transition={{ duration: 0.2 }}
                        className="mt-6 space-y-6 rounded-3xl border border-[#E5E7EB] bg-white p-6 shadow-xs sm:p-8"
                    >
                        <h2 className="text-lg font-extrabold text-[#19326A]">بيانات المحضر الأساسية</h2>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label className="mb-1 block text-xs font-bold text-zinc-700">صفتك في هذا المحضر *</label>
                                <select
                                    value={form.creator_role}
                                    onChange={(e) => setForm({ ...form, creator_role: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-bold"
                                >
                                    <option value="landlord">أنا المالك / المؤجر</option>
                                    <option value="tenant">أنا المستأجر</option>
                                </select>
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-bold text-zinc-700">نوع المحضر *</label>
                                <select
                                    value={form.report_type}
                                    onChange={(e) => setForm({ ...form, report_type: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-bold"
                                >
                                    <option value="checkin">محضر استلام (دخول السكن)</option>
                                    <option value="checkout">محضر تسليم (خروج من السكن)</option>
                                </select>
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-bold text-zinc-700">تاريخ المعاينة *</label>
                                <input
                                    type="date"
                                    required
                                    value={form.inspection_date}
                                    onChange={(e) => setForm({ ...form, inspection_date: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm tabular-nums"
                                />
                            </div>

                            {form.report_type === 'checkout' && checkinReports.length > 0 && (
                                <div className="sm:col-span-2 lg:col-span-3">
                                    <label className="mb-1 block text-xs font-bold text-zinc-700">
                                        ربط بمحضر الاستلام الأصلي للمقارنة (اختياري)
                                    </label>
                                    <select
                                        value={form.parent_report_id}
                                        onChange={(e) => setForm({ ...form, parent_report_id: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold"
                                    >
                                        <option value="">بدون ربط بمحضر سابق</option>
                                        {checkinReports.map((r) => (
                                            <option key={r.id} value={r.id}>
                                                {r.report_number} — {r.property_title}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            {isVendor && myAds.length > 0 && (
                                <div className="sm:col-span-2 lg:col-span-3">
                                    <label className="mb-1 block text-xs font-bold text-zinc-700">ربط بإعلان من إعلاناتك (اختياري)</label>
                                    <select
                                        value={form.ad_id}
                                        onChange={(e) => {
                                            const adId = e.target.value;
                                            const matched = myAds.find((a) => String(a.id) === String(adId));
                                            setForm((prev) => ({
                                                ...prev,
                                                ad_id: adId,
                                                property_title: matched && !prev.property_title ? matched.title : prev.property_title,
                                            }));
                                        }}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold"
                                    >
                                        <option value="">وحدة خارجية / بدون ربط بإعلان</option>
                                        {myAds.map((a) => (
                                            <option key={a.id} value={a.id}>{a.title}</option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            <div className="sm:col-span-2">
                                <label className="mb-1 block text-xs font-bold text-zinc-700">اسم / وصف الوحدة *</label>
                                <input
                                    type="text"
                                    required
                                    placeholder="مثال: شقة 120م بالدور الثالث - شارع عباس العقاد"
                                    value={form.property_title}
                                    onChange={(e) => setForm({ ...form, property_title: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                />
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-bold text-zinc-700">عدد نسخ المفاتيح المسلمة</label>
                                <input
                                    type="number"
                                    min="0"
                                    max="50"
                                    value={form.keys_count}
                                    onChange={(e) => setForm({ ...form, keys_count: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm tabular-nums"
                                />
                            </div>

                            <div className="sm:col-span-2 lg:col-span-1">
                                <label className="mb-1 block text-xs font-bold text-zinc-700">العنوان التفصيلي (اختياري)</label>
                                <input
                                    type="text"
                                    placeholder="الحي / الشارع / رقم الشقة"
                                    value={form.property_address}
                                    onChange={(e) => setForm({ ...form, property_address: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                />
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-bold text-zinc-700">اسم الطرف الآخر *</label>
                                <input
                                    type="text"
                                    required
                                    placeholder={form.creator_role === 'landlord' ? 'اسم المستأجر بالكامل' : 'اسم المالك بالكامل'}
                                    value={form.counterparty_name}
                                    onChange={(e) => setForm({ ...form, counterparty_name: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                />
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-bold text-zinc-700">موبايل الطرف الآخر (للتحقق والاعتماد) *</label>
                                <input
                                    type="tel"
                                    required
                                    dir="ltr"
                                    placeholder="01012345678"
                                    value={form.counterparty_phone}
                                    onChange={(e) => setForm({ ...form, counterparty_phone: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm tabular-nums"
                                />
                            </div>
                        </div>

                        {/* Meter Readings */}
                        <div className="border-t border-[#E5E7EB] pt-5">
                            <h3 className="text-base font-extrabold text-[#19326A]">قراءات العدادات وقت التسليم (اختياري)</h3>
                            <div className="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <input
                                    type="text"
                                    placeholder="عداد الكهرباء (مثال: 4520 ك.و أو كارت 120 ج)"
                                    value={form.meter_electricity}
                                    onChange={(e) => setForm({ ...form, meter_electricity: e.target.value })}
                                    className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                />
                                <input
                                    type="text"
                                    placeholder="عداد المياه"
                                    value={form.meter_water}
                                    onChange={(e) => setForm({ ...form, meter_water: e.target.value })}
                                    className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                />
                                <input
                                    type="text"
                                    placeholder="عداد الغاز"
                                    value={form.meter_gas}
                                    onChange={(e) => setForm({ ...form, meter_gas: e.target.value })}
                                    className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                />
                            </div>
                        </div>

                        {/* Room-by-Room Checklist */}
                        <div className="border-t border-[#E5E7EB] pt-5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h3 className="text-base font-extrabold text-[#19326A]">قائمة فحص الغرف والمحتويات</h3>
                                <button
                                    type="button"
                                    onClick={handleAddRoomRow}
                                    className="inline-flex min-h-[36px] items-center gap-1 rounded-xl border border-[#19326A]/30 bg-[#EEF2FA] px-3 text-xs font-bold text-[#19326A]"
                                >
                                    <PlusCircle className="h-3.5 w-3.5" />
                                    <span>إضافة بند فحص</span>
                                </button>
                            </div>
                            <div className="mt-3 space-y-2.5">
                                {checklist.map((row, idx) => (
                                    <div key={idx} className="grid grid-cols-1 gap-2 rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 sm:grid-cols-12">
                                        <input
                                            type="text"
                                            value={row.room}
                                            onChange={(e) => handleChecklistChange(idx, 'room', e.target.value)}
                                            placeholder="اسم الغرفة أو البند"
                                            className="h-10 rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs font-bold sm:col-span-4"
                                        />
                                        <select
                                            value={row.status}
                                            onChange={(e) => handleChecklistChange(idx, 'status', e.target.value)}
                                            className="h-10 rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs font-bold sm:col-span-3"
                                        >
                                            <option value="good">سليم وبحالة ممتازة</option>
                                            <option value="minor_issue">ملاحظة بسيطة موجودة مسبقاً</option>
                                            <option value="needs_repair">يحتاج صيانة / إصلاح</option>
                                        </select>
                                        <input
                                            type="text"
                                            value={row.notes}
                                            onChange={(e) => handleChecklistChange(idx, 'notes', e.target.value)}
                                            placeholder="ملاحظة تفصيلية إن وجدت..."
                                            className="h-10 rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs sm:col-span-4"
                                        />
                                        <button
                                            type="button"
                                            aria-label="حذف البند"
                                            disabled={checklist.length <= 1}
                                            onClick={() => handleRemoveRoomRow(idx)}
                                            className="inline-flex h-10 items-center justify-center rounded-xl border border-rose-200 bg-white text-rose-600 transition hover:bg-rose-50 disabled:opacity-40 sm:col-span-1"
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Video & Photos Uploader */}
                        <div className="border-t border-[#E5E7EB] pt-5">
                            <h3 className="text-base font-extrabold text-[#19326A]">توثيق الفيديو والصور *</h3>
                            <p className="mt-0.5 text-xs text-zinc-500">
                                ارفع فيديو جولة كاملة للشقة (حتى 30 ميجا) و/أو حتى 15 صورة للغرف والعدادات والأجهزة.
                            </p>

                            <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <label className="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-[#19326A]/35 bg-[#EEF2FA]/40 p-6 text-center hover:bg-[#EEF2FA]/70">
                                    <Camera className="h-7 w-7 text-[#19326A]" />
                                    <span className="mt-2 text-xs font-extrabold text-[#19326A]">
                                        إرفاق صور الغرف والعدادات ({photos.length}/15)
                                    </span>
                                    <span className="mt-0.5 text-[11px] text-zinc-500">PNG / JPG / WebP — بحد أقصى 5 ميجا للصورة</span>
                                    <input
                                        type="file"
                                        multiple
                                        accept="image/jpeg,image/png,image/webp"
                                        className="sr-only"
                                        onChange={(e) => {
                                            const picked = Array.from(e.target.files || []);
                                            if (picked.length > 0) {
                                                setPhotos((prev) => [...prev, ...picked].slice(0, 15));
                                            }
                                            e.target.value = '';
                                        }}
                                    />
                                </label>

                                <label className="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-[#E68A2E]/50 bg-[#FFF4E5]/40 p-6 text-center hover:bg-[#FFF4E5]/70">
                                    <Film className="h-7 w-7 text-[#E68A2E]" />
                                    <span className="mt-2 text-xs font-extrabold text-[#B45309]">
                                        {videoFile ? `تم اختيار فيديو: ${videoFile.name}` : 'إرفاق فيديو جولة شاملة للوحدة'}
                                    </span>
                                    <span className="mt-0.5 text-[11px] text-zinc-500">MP4 / WebM / MOV — بحد أقصى 30 ميجا</span>
                                    <input
                                        type="file"
                                        accept="video/mp4,video/webm,video/quicktime"
                                        className="sr-only"
                                        onChange={(e) => {
                                            const f = e.target.files?.[0] || null;
                                            setVideoFile(f);
                                            e.target.value = '';
                                        }}
                                    />
                                </label>
                            </div>

                            {photos.length > 0 && (
                                <div className="mt-3 flex flex-wrap gap-2">
                                    {photos.map((file, i) => (
                                        <span
                                            key={`${file.name}-${i}`}
                                            className="inline-flex items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-1.5 text-xs font-semibold"
                                        >
                                            <span className="max-w-[150px] truncate">{file.name}</span>
                                            <button
                                                type="button"
                                                onClick={() => setPhotos((prev) => prev.filter((_, idx) => idx !== i))}
                                                className="rounded-full p-0.5 text-zinc-400 hover:text-rose-600"
                                            >
                                                <X className="h-3.5 w-3.5" />
                                            </button>
                                        </span>
                                    ))}
                                </div>
                            )}

                            {videoFile && (
                                <div className="mt-2 flex items-center justify-between gap-2 rounded-xl border border-[#E68A2E]/30 bg-[#FFFBF5] px-3.5 py-2 text-xs font-bold text-[#B45309]">
                                    <span className="min-w-0 truncate">
                                        الفيديو المرفق: {videoFile.name} ({(videoFile.size / (1024 * 1024)).toFixed(1)} MB)
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() => setVideoFile(null)}
                                        className="shrink-0 rounded-lg px-2 py-1 text-rose-600 hover:bg-rose-50"
                                    >
                                        إزالة
                                    </button>
                                </div>
                            )}
                        </div>

                        <div>
                            <label className="mb-1 block text-xs font-bold text-zinc-700">ملاحظات إضافية عامة (اختياري)</label>
                            <textarea
                                rows={2}
                                value={form.general_notes}
                                onChange={(e) => setForm({ ...form, general_notes: e.target.value })}
                                placeholder="أي اتفاقيات خاصة عن الدهان أو الصيانة أو تسليم الأجهزة..."
                                className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-sm"
                            />
                        </div>

                        <div className="flex flex-wrap justify-end gap-3 border-t border-[#E5E7EB] pt-4">
                            <button
                                type="button"
                                onClick={() => setView('list')}
                                className="min-h-[44px] rounded-xl border border-[#E5E7EB] px-5 text-xs font-bold text-zinc-700"
                            >
                                إلغاء
                            </button>
                            <button
                                type="submit"
                                disabled={submitting}
                                className="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[#19326A] px-6 text-sm font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                            >
                                <Upload className="h-4 w-4" />
                                <span>{submitting ? 'جاري رفع الوسائط وحفظ المحضر...' : 'حفظ وإصدار رابط الاعتماد'}</span>
                            </button>
                        </div>
                    </motion.form>
                )}
            </AnimatePresence>
        </motion.div>
    );
}
