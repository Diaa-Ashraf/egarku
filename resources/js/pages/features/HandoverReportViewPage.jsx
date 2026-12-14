import React, { useCallback, useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import {
    AlertTriangle,
    ArrowRight,
    CheckCircle2,
    Copy,
    Film,
    KeyRound,
    Lock,
    Printer,
    ShieldCheck,
    X,
} from 'lucide-react';
import { handoverApi } from '../../api/modules/handoverApi';
import { useAuth } from '../../contexts/AuthContext';

const TYPE_LABELS = {
    checkin: 'محضر استلام (دخول السكن)',
    checkout: 'محضر تسليم (خروج من السكن)',
};

const CHECKLIST_STATUS = {
    good: { label: 'سليم وبحالة ممتازة', cls: 'bg-emerald-50 text-[#0F766E]' },
    minor_issue: { label: 'ملاحظة بسيطة موجودة مسبقاً', cls: 'bg-[#FFF4E5] text-[#B45309]' },
    needs_repair: { label: 'يحتاج صيانة / إصلاح', cls: 'bg-rose-50 text-rose-700' },
};

const STATUS_META = {
    pending_counterparty: { label: 'بانتظار اعتماد الطرف الآخر', cls: 'bg-[#FFF4E5] text-[#B45309]' },
    locked: { label: 'معتمد ومجمّد نهائياً', cls: 'bg-emerald-50 text-[#0F766E]' },
    disputed: { label: 'معلّق بملاحظة خلاف', cls: 'bg-rose-50 text-rose-700' },
};

export default function HandoverReportViewPage() {
    const { token } = useParams();
    const { user } = useAuth();
    const reduceMotion = useReducedMotion();

    const [report, setReport] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [phoneInput, setPhoneInput] = useState('');
    const [notesInput, setNotesInput] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [actionMsg, setActionMsg] = useState({ type: '', text: '' });
    const [lightboxSrc, setLightboxSrc] = useState('');

    const fetchReport = useCallback(async () => {
        setLoading(true);
        setError('');
        try {
            const res = await handoverApi.getByToken(token);
            setReport(res?.data || null);
        } catch (err) {
            setError(err?.response?.data?.message || 'المحضر المطلوب غير موجود أو انتهى رابطه.');
            setReport(null);
        } finally {
            setLoading(false);
        }
    }, [token]);

    useEffect(() => {
        fetchReport();
    }, [fetchReport]);

    useEffect(() => {
        if (!lightboxSrc) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') setLightboxSrc('');
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [lightboxSrc]);

    const handleConfirm = async (decision) => {
        setActionMsg({ type: '', text: '' });
        if (decision === 'dispute' && !notesInput.trim()) {
            setActionMsg({ type: 'error', text: 'يرجى كتابة سبب الملاحظة أو التحفظ قبل الإرسال.' });
            return;
        }
        setSubmitting(true);
        try {
            const payload = {
                decision,
                ...(notesInput.trim() ? { notes: notesInput.trim() } : {}),
                ...(phoneInput.trim() ? { counterparty_phone: phoneInput.trim() } : {}),
            };
            const res = await handoverApi.confirmByToken(token, payload);
            setReport(res?.data || report);
            setActionMsg({ type: 'success', text: res?.message || 'تم تحديث حالة المحضر بنجاح.' });
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setActionMsg({
                type: 'error',
                text: firstErr || err?.response?.data?.message || 'تعذر تنفيذ الإجراء.',
            });
        } finally {
            setSubmitting(false);
        }
    };

    const handleCopyLink = () => {
        if (!navigator.clipboard?.writeText) return;
        navigator.clipboard.writeText(window.location.href).then(
            () => setActionMsg({ type: 'success', text: 'تم نسخ رابط المحضر بنجاح.' }),
            () => {}
        );
    };

    if (loading) {
        return <div className="w-full px-4 py-16 text-center text-sm font-bold text-zinc-500">جاري تحميل المحضر المصوّر...</div>;
    }

    if (error || !report) {
        return (
            <div className="mx-auto max-w-xl px-4 py-16 text-center">
                <div className="rounded-3xl border border-[#E5E7EB] bg-white p-8">
                    <h1 className="text-lg font-extrabold text-[#19326A]">تعذر عرض المحضر</h1>
                    <p className="mt-2 text-sm text-zinc-500">{error}</p>
                    <Link
                        to="/inspections"
                        className="mt-5 inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-5 text-xs font-bold text-white"
                    >
                        العودة إلى محاضر الاستلام
                    </Link>
                </div>
            </div>
        );
    }

    const mediaList = Array.isArray(report.media) ? report.media : [];
    const photos = mediaList.filter((m) => m.media_type === 'photo');
    const videos = mediaList.filter((m) => m.media_type === 'video');
    const checklist = Array.isArray(report.room_checklist) ? report.room_checklist : [];
    const meters = report.meter_readings || {};
    const statusInfo = STATUS_META[report.status] || STATUS_META.pending_counterparty;
    const isCreator = user && Number(user.id) === Number(report.creator_id);
    const isLinkedCounterparty = user && Number(user.id) === Number(report.counterparty_id);
    const canConfirm = report.status !== 'locked' && !isCreator;

    return (
        <motion.div
            initial={reduceMotion ? false : { opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.2 }}
            className="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6"
        >
            {/* Action Bar */}
            <div className="mb-4 flex flex-wrap items-center justify-between gap-2 print:hidden">
                <Link
                    to="/inspections"
                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-4 text-xs font-bold text-[#19326A] hover:border-[#19326A]"
                >
                    <ArrowRight className="h-4 w-4" />
                    <span>كل المحاضر</span>
                </Link>
                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        onClick={handleCopyLink}
                        className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-4 text-xs font-bold text-[#19326A] hover:border-[#19326A]"
                    >
                        <Copy className="h-3.5 w-3.5" />
                        <span>نسخ الرابط</span>
                    </button>
                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[#19326A] px-4 text-xs font-bold text-white hover:bg-[#122550]"
                    >
                        <Printer className="h-3.5 w-3.5" />
                        <span>طباعة / حفظ كملف PDF</span>
                    </button>
                </div>
            </div>

            {actionMsg.text && (
                <div
                    role={actionMsg.type === 'error' ? 'alert' : 'status'}
                    className={`mb-4 rounded-2xl px-4 py-3 text-sm font-bold print:hidden ${
                        actionMsg.type === 'error'
                            ? 'border border-rose-200 bg-rose-50 text-rose-700'
                            : 'border border-emerald-200 bg-emerald-50 text-[#0F766E]'
                    }`}
                >
                    {actionMsg.text}
                </div>
            )}

            {/* Official Report Sheet */}
            <div className="space-y-6 rounded-3xl border border-[#E5E7EB] bg-white p-6 shadow-xs sm:p-8">
                <div className="flex flex-wrap items-start justify-between gap-4 border-b border-[#E5E7EB] pb-5">
                    <div>
                        <p className="text-xs font-bold text-[#E68A2E]">{TYPE_LABELS[report.report_type] || 'محضر استلام'}</p>
                        <h1 className="mt-1 text-2xl font-extrabold text-[#19326A]">{report.property_title}</h1>
                        {report.property_address && (
                            <p className="mt-1 text-xs font-semibold text-zinc-500">{report.property_address}</p>
                        )}
                    </div>
                    <div className="text-start sm:text-end">
                        <p className="text-xs font-extrabold text-[#18181B] tabular-nums">{report.report_number}</p>
                        <span className={`mt-1.5 inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold ${statusInfo.cls}`}>
                            {report.status === 'locked' && <Lock className="h-3 w-3" />}
                            {statusInfo.label}
                        </span>
                    </div>
                </div>

                {/* Parties & Summary */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="rounded-2xl bg-[#F8F9FC] p-3.5 text-xs">
                        <p className="font-semibold text-zinc-500">الطرف المنشئ ({report.creator_role === 'landlord' ? 'المالك' : 'المستأجر'})</p>
                        <p className="mt-1 font-extrabold text-[#18181B]">{report.creator?.name || '-'}</p>
                    </div>
                    <div className="rounded-2xl bg-[#F8F9FC] p-3.5 text-xs">
                        <p className="font-semibold text-zinc-500">الطرف الآخر ({report.creator_role === 'landlord' ? 'المستأجر' : 'المالك'})</p>
                        <p className="mt-1 font-extrabold text-[#18181B]">{report.counterparty_name}</p>
                    </div>
                    <div className="rounded-2xl bg-[#F8F9FC] p-3.5 text-xs tabular-nums">
                        <p className="font-semibold text-zinc-500">تاريخ المعاينة</p>
                        <p className="mt-1 font-extrabold text-[#18181B]">
                            {report.inspection_date ? new Date(report.inspection_date).toLocaleDateString('ar-EG') : '-'}
                        </p>
                    </div>
                    <div className="rounded-2xl bg-[#F8F9FC] p-3.5 text-xs tabular-nums">
                        <p className="font-semibold text-zinc-500">المفاتيح المسلّمة</p>
                        <p className="mt-1 flex items-center gap-1 font-extrabold text-[#19326A]">
                            <KeyRound className="h-3.5 w-3.5" />
                            <span>{report.keys_count ?? 0} مفاتيح</span>
                        </p>
                    </div>
                </div>

                {/* Meters */}
                {(meters.electricity || meters.water || meters.gas) && (
                    <div className="rounded-2xl border border-[#E5E7EB] p-4">
                        <h2 className="text-sm font-extrabold text-[#19326A]">قراءات العدادات المسجلة</h2>
                        <div className="mt-2.5 grid grid-cols-1 gap-3 text-xs sm:grid-cols-3">
                            <div className="rounded-xl bg-[#F8F9FC] p-3">
                                <span className="text-zinc-500">الكهرباء:</span>{' '}
                                <strong className="text-[#18181B]">{meters.electricity || 'غير مسجل'}</strong>
                            </div>
                            <div className="rounded-xl bg-[#F8F9FC] p-3">
                                <span className="text-zinc-500">المياه:</span>{' '}
                                <strong className="text-[#18181B]">{meters.water || 'غير مسجل'}</strong>
                            </div>
                            <div className="rounded-xl bg-[#F8F9FC] p-3">
                                <span className="text-zinc-500">الغاز:</span>{' '}
                                <strong className="text-[#18181B]">{meters.gas || 'غير مسجل'}</strong>
                            </div>
                        </div>
                    </div>
                )}

                {/* Room Checklist */}
                {checklist.length > 0 && (
                    <div>
                        <h2 className="mb-3 text-sm font-extrabold text-[#19326A]">فحص حالة الغرف والتجهيزات</h2>
                        <div className="space-y-2">
                            {checklist.map((row, idx) => {
                                const badge = CHECKLIST_STATUS[row.status] || CHECKLIST_STATUS.good;
                                return (
                                    <div key={idx} className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-4 py-2.5 text-xs">
                                        <div>
                                            <p className="font-extrabold text-[#18181B]">{row.room}</p>
                                            {row.notes && <p className="mt-0.5 text-zinc-600">{row.notes}</p>}
                                        </div>
                                        <span className={`rounded-full px-3 py-1 font-bold ${badge.cls}`}>{badge.label}</span>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                )}

                {/* Video Evidence */}
                {videos.length > 0 && (
                    <div>
                        <h2 className="mb-3 flex items-center gap-1.5 text-sm font-extrabold text-[#19326A]">
                            <Film className="h-4 w-4 text-[#E68A2E]" />
                            <span>فيديو توثيق الحالة ({videos.length})</span>
                        </h2>
                        <div className="space-y-3">
                            {videos.map((v) => (
                                <video
                                    key={v.id}
                                    controls
                                    preload="metadata"
                                    src={v.file_url}
                                    className="max-h-[420px] w-full rounded-2xl border border-[#E5E7EB] bg-black"
                                />
                            ))}
                        </div>
                    </div>
                )}

                {/* Photo Gallery */}
                {photos.length > 0 && (
                    <div>
                        <h2 className="mb-3 text-sm font-extrabold text-[#19326A]">الصور الموثقة ({photos.length})</h2>
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                            {photos.map((p) => (
                                <button
                                    key={p.id}
                                    type="button"
                                    onClick={() => setLightboxSrc(p.file_url)}
                                    className="group overflow-hidden rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] focus:outline-none focus:ring-2 focus:ring-[#19326A]"
                                >
                                    <img
                                        src={p.file_url}
                                        alt={p.room_label || report.property_title}
                                        className="h-36 w-full object-cover transition group-hover:scale-105"
                                    />
                                </button>
                            ))}
                        </div>
                    </div>
                )}

                {report.general_notes && (
                    <div className="rounded-2xl bg-[#F8F9FC] p-4 text-xs leading-relaxed text-zinc-700">
                        <strong className="text-[#19326A]">ملاحظات عامة:</strong> {report.general_notes}
                    </div>
                )}

                {report.counterparty_notes && (
                    <div className="rounded-2xl border border-[#E68A2E]/30 bg-[#FFFBF5] p-4 text-xs leading-relaxed text-[#18181B]">
                        <strong className="text-[#B45309]">ملاحظة الطرف الآخر:</strong> {report.counterparty_notes}
                    </div>
                )}

                {/* Lock & Verification Stamp */}
                {report.status === 'locked' && (
                    <div className="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-[#0F766E]">
                        <div className="flex items-center gap-2 font-extrabold">
                            <ShieldCheck className="h-4 w-4" />
                            <span>تم اعتماد المحضر من الطرفين وتجميده نهائياً</span>
                        </div>
                        <p className="mt-1 tabular-nums">
                            تاريخ اعتماد الطرف الآخر:{' '}
                            {report.counterparty_confirmed_at
                                ? new Date(report.counterparty_confirmed_at).toLocaleString('ar-EG')
                                : '-'}
                        </p>
                        {report.verification_hash && (
                            <p dir="ltr" className="mt-1 truncate font-mono text-[11px]">
                                SHA-256: {report.verification_hash}
                            </p>
                        )}
                    </div>
                )}

                {/* Counterparty Confirmation Panel */}
                {canConfirm && (
                    <div className="rounded-2xl border border-[#19326A]/25 bg-[#EEF2FA]/60 p-5 print:hidden">
                        <h2 className="text-base font-extrabold text-[#19326A]">اعتماد الطرف الآخر ({report.counterparty_name})</h2>
                        <p className="mt-1 text-xs text-zinc-600">
                            راجع الصور والفيديو وقراءات العدادات أعلاه ثم اضغط اعتماد لتجميد المحضر نهائياً، أو سجّل ملاحظة إذا كان هناك تعديل مطلوب.
                        </p>

                        <div className="mt-4 space-y-3">
                            {!isLinkedCounterparty && (
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-zinc-700">
                                        أدخل رقم موبايلك المسجل في المحضر للتحقق من هويتك *
                                    </label>
                                    <input
                                        type="tel"
                                        dir="ltr"
                                        placeholder="01012345678"
                                        value={phoneInput}
                                        onChange={(e) => setPhoneInput(e.target.value)}
                                        className="h-11 w-full max-w-xs rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm tabular-nums"
                                    />
                                </div>
                            )}

                            <div>
                                <label className="mb-1 block text-xs font-bold text-zinc-700">
                                    ملاحظات (اختيارية عند الاعتماد، إلزامية عند تسجيل خلاف)
                                </label>
                                <textarea
                                    rows={2}
                                    value={notesInput}
                                    onChange={(e) => setNotesInput(e.target.value)}
                                    placeholder="اكتب ملاحظتك هنا..."
                                    className="w-full rounded-xl border border-[#E5E7EB] bg-white p-3 text-xs"
                                />
                            </div>

                            <div className="flex flex-wrap gap-3">
                                <button
                                    type="button"
                                    disabled={submitting}
                                    onClick={() => handleConfirm('approve')}
                                    className="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[#0F766E] px-6 text-sm font-bold text-white transition hover:bg-[#0D625B] disabled:opacity-60"
                                >
                                    <CheckCircle2 className="h-4 w-4" />
                                    <span>{submitting ? 'جاري التجميد...' : 'أوافق وأعتمد المحضر نهائياً'}</span>
                                </button>
                                <button
                                    type="button"
                                    disabled={submitting}
                                    onClick={() => handleConfirm('dispute')}
                                    className="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-rose-300 bg-white px-5 text-xs font-bold text-rose-700 transition hover:bg-rose-50 disabled:opacity-60"
                                >
                                    <AlertTriangle className="h-4 w-4" />
                                    <span>تسجيل ملاحظة / عدم مطابقة</span>
                                </button>
                            </div>
                        </div>
                    </div>
                )}

                {report.parent_report && (
                    <div className="rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-4 text-xs print:hidden">
                        <span>مرتبط بمحضر الاستلام الأصلي رقم </span>
                        <Link
                            to={`/inspections/share/${report.parent_report.share_token}`}
                            className="font-extrabold text-[#19326A] underline tabular-nums"
                        >
                            {report.parent_report.report_number}
                        </Link>
                    </div>
                )}
            </div>

            {lightboxSrc && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label="معاينة الصورة"
                    onClick={() => setLightboxSrc('')}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 print:hidden"
                >
                    <button
                        type="button"
                        aria-label="إغلاق المعاينة"
                        onClick={() => setLightboxSrc('')}
                        className="absolute end-4 top-4 rounded-xl bg-white/15 p-2 text-white transition hover:bg-white/25"
                    >
                        <X className="h-5 w-5" />
                    </button>
                    <img
                        src={lightboxSrc}
                        alt="معاينة الصورة"
                        onClick={(e) => e.stopPropagation()}
                        className="max-h-[90vh] max-w-full rounded-2xl object-contain"
                    />
                </div>
            )}
        </motion.div>
    );
}
