import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { CheckCircle2, Flag, Upload, X } from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';

const ALLOWED_IMAGE_MIMES = new Set(['image/jpeg', 'image/png', 'image/webp']);
const ALLOWED_IMAGE_EXT = /\.(jpe?g|png|webp)$/i;
const MAX_EVIDENCE_IMAGES = 5;
const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

export default function AdReportModal({ open, adId, user, onClose, onSubmitted = undefined }) {
    const reduceMotion = useReducedMotion();
    const [reason, setReason] = useState('');
    const [details, setDetails] = useState('');
    const [evidenceImages, setEvidenceImages] = useState([]);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState('');
    const [submittedReport, setSubmittedReport] = useState(null);

    useEffect(() => {
        if (!open) return undefined;
        const onKeyDown = (event) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [open, onClose]);

    const handleClose = () => {
        setSubmittedReport(null);
        setError('');
        onClose();
    };

    const handleFilesChange = (e) => {
        const picked = Array.from(e.target.files || []);
        e.target.value = '';
        if (picked.length === 0) return;

        const valid = [];
        const rejected = [];
        picked.forEach((f) => {
            const okMime = f.type && ALLOWED_IMAGE_MIMES.has(f.type.toLowerCase());
            const okExt = ALLOWED_IMAGE_EXT.test(f.name || '');
            if ((!okMime && !okExt) || f.size > MAX_IMAGE_BYTES) {
                rejected.push(f.name);
                return;
            }
            valid.push(f);
        });

        if (rejected.length > 0) {
            setError(`تم استبعاد ملفات غير صالحة أو تتجاوز 5 ميجابايت: ${rejected.join('، ')}`);
        } else {
            setError('');
        }

        if (valid.length > 0) {
            setEvidenceImages((prev) => [...prev, ...valid].slice(0, MAX_EVIDENCE_IMAGES));
        }
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        if (!user) {
            setError('يرجى تسجيل الدخول أولاً لإرسال بلاغ.');
            return;
        }
        if (!reason) {
            setError('يرجى اختيار سبب البلاغ.');
            return;
        }
        const trimmedDetails = details.trim();
        if (trimmedDetails.length < 10) {
            setError('يرجى كتابة تفاصيل أوضح للبلاغ (10 أحرف على الأقل).');
            return;
        }

        setSubmitting(true);
        try {
            let res;
            if (evidenceImages.length > 0) {
                const fd = new FormData();
                fd.append('reason', reason);
                fd.append('details', trimmedDetails);
                evidenceImages.forEach((file) => fd.append('evidence_images[]', file));
                res = await adsApi.report(adId, fd);
            } else {
                res = await adsApi.report(adId, { reason, details: trimmedDetails });
            }

            const reportPayload = res?.data || {};
            setSubmittedReport(reportPayload);
            setReason('');
            setDetails('');
            setEvidenceImages([]);
            if (onSubmitted) {
                onSubmitted(reportPayload, res?.message || '');
            }
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setError(firstErr || err?.response?.data?.message || 'تعذر إرسال البلاغ.');
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <AnimatePresence>
            {open && (
                <motion.div
                    initial={reduceMotion ? false : { opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={reduceMotion ? undefined : { opacity: 0 }}
                    transition={{ duration: 0.18 }}
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="ad-report-title"
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                    onClick={handleClose}
                >
                    <motion.div
                        initial={reduceMotion ? false : { opacity: 0, scale: 0.96, y: 8 }}
                        animate={{ opacity: 1, scale: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, scale: 0.96, y: 8 }}
                        transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                        onClick={(e) => e.stopPropagation()}
                        className="max-h-[90dvh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"
                    >
                        {submittedReport ? (
                            <div className="space-y-4 text-center">
                                <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#ECFDF5] text-[#0F766E]">
                                    <CheckCircle2 className="h-6 w-6" />
                                </span>
                                <div>
                                    <h3 id="ad-report-title" className="text-lg font-extrabold text-[#18181B]">
                                        تم استلام بلاغك بنجاح
                                    </h3>
                                    <p className="mt-1 text-xs font-semibold text-[#52525B]">
                                        تم تسجيل الشكوى برقم مرجعي{' '}
                                        <span className="font-extrabold text-[#18181B] tabular-nums">
                                            #{submittedReport.id || ''}
                                        </span>{' '}
                                        بحالة «{submittedReport.status_label || 'جديد'}» وسيراجعها فريق الثقة والأمان.
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2 pt-2">
                                    <Link
                                        to="/profile?tab=reports"
                                        onClick={handleClose}
                                        className="inline-flex min-h-[40px] flex-1 items-center justify-center rounded-xl bg-[#18181B] px-4 py-2 text-xs font-extrabold text-white transition hover:bg-[#E68A2E]"
                                    >
                                        متابعة حالة بلاغاتي
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={handleClose}
                                        className="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-[#E5E7EB] px-4 py-2 text-xs font-bold text-[#18181B]"
                                    >
                                        إغلاق
                                    </button>
                                </div>
                            </div>
                        ) : (
                            <form noValidate onSubmit={handleSubmit} className="space-y-3.5">
                                <div className="flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                                            <Flag className="h-4 w-4" />
                                        </span>
                                        <h3 id="ad-report-title" className="text-base font-extrabold text-[#18181B]">
                                            إبلاغ عن مخالفة
                                        </h3>
                                    </div>
                                    <button
                                        type="button"
                                        aria-label="إغلاق"
                                        onClick={handleClose}
                                        className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#52525B] hover:bg-[#F8F9FC]"
                                    >
                                        <X className="h-4 w-4" />
                                    </button>
                                </div>

                                {!user && (
                                    <div role="alert" className="rounded-xl border border-[#E68A2E]/40 bg-[#FFF7ED] px-3.5 py-2.5 text-xs font-bold text-[#B45309]">
                                        <span>يرجى تسجيل الدخول أولاً لتتمكن من إرسال بلاغ ومتابعته. </span>
                                        <Link to="/login" className="underline text-[#18181B]">
                                            تسجيل الدخول الآن
                                        </Link>
                                    </div>
                                )}

                                {user && error && (
                                    <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">
                                        {error}
                                    </div>
                                )}

                                <select
                                    disabled={!user}
                                    aria-label="سبب البلاغ"
                                    value={reason}
                                    onChange={(e) => {
                                        setReason(e.target.value);
                                        if (error) setError('');
                                    }}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm text-[#18181B] disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <option value="">اختر سبب البلاغ</option>
                                    <option value="fake_listing">إعلان وهمي</option>
                                    <option value="broker_posing_as_owner">وسيط ينتحل صفة مالك</option>
                                    <option value="wrong_price">سعر غير حقيقي</option>
                                    <option value="already_rented">الوحدة مؤجرة بالفعل</option>
                                    <option value="scam_suspected">اشتباه احتيال</option>
                                    <option value="unreachable">المعلن لا يرد</option>
                                </select>

                                <textarea
                                    rows={3}
                                    disabled={!user}
                                    value={details}
                                    onChange={(e) => {
                                        setDetails(e.target.value);
                                        if (error) setError('');
                                    }}
                                    placeholder="اشرح تفاصيل المخالفة (10 أحرف على الأقل)..."
                                    className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-sm text-[#18181B] disabled:cursor-not-allowed disabled:opacity-60"
                                />

                                <div>
                                    <label
                                        className={`flex items-center justify-center gap-2 rounded-xl border border-dashed border-[#E5E7EB] bg-[#F8F9FC] px-3 py-2.5 text-xs font-bold text-[#52525B] focus-within:ring-2 focus-within:ring-[#19326A] ${
                                            user ? 'cursor-pointer hover:border-[#E68A2E] hover:text-[#B45309]' : 'opacity-60'
                                        }`}
                                    >
                                        <Upload className="h-4 w-4 text-[#E68A2E]" />
                                        <span>إرفاق صور إثبات اختيارية ({evidenceImages.length}/{MAX_EVIDENCE_IMAGES})</span>
                                        <input
                                            type="file"
                                            multiple
                                            disabled={!user}
                                            accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                            className="sr-only"
                                            onChange={handleFilesChange}
                                        />
                                    </label>
                                    {evidenceImages.length > 0 && (
                                        <div className="mt-2 flex flex-wrap gap-1.5">
                                            {evidenceImages.map((file, idx) => (
                                                <span
                                                    key={`${file.name}-${idx}`}
                                                    className="inline-flex items-center gap-1 rounded-lg border border-[#E5E7EB] bg-[#F8F9FC] px-2 py-1 text-[11px] font-semibold text-[#18181B]"
                                                >
                                                    <span className="max-w-[120px] truncate">{file.name}</span>
                                                    <button
                                                        type="button"
                                                        aria-label="إزالة صورة الإثبات"
                                                        onClick={() =>
                                                            setEvidenceImages((prev) => prev.filter((_, i) => i !== idx))
                                                        }
                                                        className="text-[#52525B] hover:text-rose-600"
                                                    >
                                                        <X className="h-3 w-3" />
                                                    </button>
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div className="flex gap-2 pt-1">
                                    <button
                                        type="submit"
                                        disabled={!user || submitting}
                                        className="min-h-[42px] flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-bold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {submitting ? 'جاري الإرسال...' : 'إرسال البلاغ'}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={handleClose}
                                        className="min-h-[42px] rounded-xl border border-[#E5E7EB] px-4 py-2.5 text-sm font-bold text-[#18181B]"
                                    >
                                        إلغاء
                                    </button>
                                </div>
                            </form>
                        )}
                    </motion.div>
                </motion.div>
            )}
        </AnimatePresence>
    );
}
