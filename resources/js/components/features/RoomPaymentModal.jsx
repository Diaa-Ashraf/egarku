import React, { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { Check, Copy, ShieldCheck, Upload, X } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAppConfig } from '../../contexts/AppContext';

const PAYMENT_METHODS = [
    { value: 'instapay', label: 'إنستا باي (InstaPay)' },
    { value: 'vodafone_cash', label: 'فودافون كاش' },
    { value: 'paymob', label: 'بطاقة بنكية (Paymob)' },
    { value: 'fawry', label: 'فوري (Fawry)' },
];

function formatDueDate(value) {
    if (!value) return '';
    const raw = String(value).trim();
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(raw);
    if (match) {
        const [, y, m, d] = match;
        return new Intl.DateTimeFormat('ar-EG', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            timeZone: 'UTC',
        }).format(new Date(Date.UTC(Number(y), Number(m) - 1, Number(d))));
    }
    const parsed = new Date(raw);
    return Number.isNaN(parsed.getTime())
        ? raw.slice(0, 10)
        : new Intl.DateTimeFormat('ar-EG', {
              year: 'numeric',
              month: 'short',
              day: 'numeric',
              timeZone: 'Africa/Cairo',
          }).format(parsed);
}

export default function RoomPaymentModal({ payment, paymentChannels, onClose, onSuccess }) {
    const { paymobEnabled, fawryEnabled } = useAppConfig();
    const reduceMotion = useReducedMotion();
    const [payMethod, setPayMethod] = useState('instapay');
    const [payReference, setPayReference] = useState('');
    const [payNotes, setPayNotes] = useState('');
    const [payProofFile, setPayProofFile] = useState(null);
    const [paySubmitting, setPaySubmitting] = useState(false);
    const [payModalError, setPayModalError] = useState('');
    const [copiedTarget, setCopiedTarget] = useState('');

    useEffect(() => {
        if (!payment) return;
        setPayMethod('instapay');
        setPayReference('');
        setPayNotes('');
        setPayProofFile(null);
        setPayModalError('');
        setCopiedTarget('');
    }, [payment]);

    useEffect(() => {
        if (!payment) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape' && !paySubmitting) {
                onClose();
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [payment, paySubmitting, onClose]);

    const isPayMethodAvailable = (val) => {
        if (val === 'paymob') return paymobEnabled;
        if (val === 'fawry') return fawryEnabled;
        return true;
    };

    const handleCopyChannel = async (text, channelKey) => {
        if (!text || typeof navigator === 'undefined' || !navigator.clipboard) return;
        try {
            await navigator.clipboard.writeText(text);
            setCopiedTarget(channelKey);
            setTimeout(() => setCopiedTarget(''), 2000);
        } catch {
            // Clipboard permission optional
        }
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!payment || paySubmitting) return;
        setPayModalError('');

        const isManual = payMethod === 'instapay' || payMethod === 'vodafone_cash';
        if (isManual && !payReference.trim()) {
            setPayModalError('يرجى إدخال رقم العملية أو الرقم المحوّل منه.');
            return;
        }
        if (isManual && !payProofFile) {
            setPayModalError('يرجى إرفاق صورة إيصال التحويل لتأكيد السداد.');
            return;
        }

        setPaySubmitting(true);
        try {
            const fd = new FormData();
            fd.append('method', payMethod);
            if (payReference.trim()) fd.append('reference', payReference.trim());
            if (payNotes.trim()) fd.append('notes', payNotes.trim());
            if (payProofFile) fd.append('proof_image', payProofFile);

            const res = await featuresApi.payRoomPayment(payment.id, fd);
            const checkoutData = res?.data?.checkout || res?.data || {};
            const paymentUrl = checkoutData.payment_url || checkoutData.checkout_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            }
            const successMsg =
                checkoutData.message ||
                res?.message ||
                'تم استلام إيصال الدفع بنجاح، وسيتم تأكيد الدفعة من الإدارة قريباً.';
            await onSuccess?.(successMsg);
            onClose();
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setPayModalError(firstErr || err?.response?.data?.message || 'تعذر بدء سداد الدفعة.');
        } finally {
            setPaySubmitting(false);
        }
    };

    if (typeof document === 'undefined') return null;

    return createPortal(
        <AnimatePresence>
            {payment && (
                <motion.div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="room-pay-modal-title"
                    initial={reduceMotion ? false : { opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={reduceMotion ? undefined : { opacity: 0 }}
                    transition={reduceMotion ? { duration: 0 } : { duration: 0.16 }}
                    onClick={() => !paySubmitting && onClose()}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4"
                >
                    <motion.form
                        initial={reduceMotion ? false : { opacity: 0, scale: 0.96, y: 10 }}
                        animate={{ opacity: 1, scale: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, scale: 0.96, y: 8 }}
                        transition={reduceMotion ? { duration: 0 } : { duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                        onClick={(e) => e.stopPropagation()}
                        onSubmit={handleSubmit}
                        className="max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"
                    >
                        <div className="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3.5">
                            <div className="min-w-0">
                                <span className="inline-flex items-center gap-1 rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-bold text-[#19326A]">
                                    <ShieldCheck className="h-3.5 w-3.5 text-[#E68A2E]" />
                                    سداد دفعة عقد الغرفة
                                </span>
                                <h3 id="room-pay-modal-title" className="mt-1.5 truncate text-base font-extrabold text-[#18181B]">
                                    {payment.appTitle || 'دفعة عقد إيجار'}
                                </h3>
                                <p className="text-xs font-semibold text-zinc-500 tabular-nums">
                                    المبلغ المطلوب:{' '}
                                    <span className="font-black text-[#19326A]">
                                        {Number(payment.amount || 0).toLocaleString('ar-EG')} ج.م
                                    </span>
                                    {payment.due_date ? ` • استحقاق: ${formatDueDate(payment.due_date)}` : ''}
                                </p>
                            </div>
                            <button
                                type="button"
                                disabled={paySubmitting}
                                aria-label="إغلاق"
                                onClick={onClose}
                                className="rounded-xl p-2 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700"
                            >
                                <X className="h-5 w-5" />
                            </button>
                        </div>

                        {payModalError && (
                            <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700">
                                {payModalError}
                            </div>
                        )}

                        <div>
                            <p className="mb-2 text-xs font-extrabold text-[#18181B]">اختر وسيلة السداد</p>
                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                {PAYMENT_METHODS.map((item) => {
                                    const available = isPayMethodAvailable(item.value);
                                    const active = payMethod === item.value;
                                    return (
                                        <button
                                            key={item.value}
                                            type="button"
                                            disabled={!available}
                                            onClick={() => {
                                                setPayMethod(item.value);
                                                setPayModalError('');
                                            }}
                                            className={`flex min-h-[44px] flex-col items-start justify-center rounded-xl border px-3 py-2 text-start text-xs font-bold transition ${
                                                !available
                                                    ? 'cursor-not-allowed border-zinc-100 bg-zinc-50 text-zinc-400'
                                                    : active
                                                      ? 'border-[#19326A] bg-[#EEF2FA] text-[#19326A]'
                                                      : 'border-[#E5E7EB] bg-white text-zinc-700 hover:border-zinc-300'
                                            }`}
                                        >
                                            <span>{item.label}</span>
                                            {!available && (
                                                <span className="text-[10px] font-semibold text-zinc-400">غير متاح حالياً</span>
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        {(payMethod === 'instapay' || payMethod === 'vodafone_cash') && (
                            <div className="space-y-3 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-4">
                                {(() => {
                                    const target =
                                        payMethod === 'vodafone_cash'
                                            ? paymentChannels?.vodafone_cash
                                            : paymentChannels?.instapay;
                                    return (
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <p className="text-[11px] font-bold text-zinc-500">
                                                    {payMethod === 'vodafone_cash'
                                                        ? 'رقم التحويل (فودافون كاش)'
                                                        : 'حساب التحويل (إنستا باي)'}
                                                </p>
                                                <p dir="ltr" className="text-sm font-black text-[#19326A] tabular-nums">
                                                    {target || 'تواصل مع الإدارة لتأكيد الحساب'}
                                                </p>
                                            </div>
                                            {target && (
                                                <button
                                                    type="button"
                                                    onClick={() => handleCopyChannel(target, payMethod)}
                                                    className="inline-flex h-8 items-center gap-1 rounded-lg border border-[#E5E7EB] bg-white px-2.5 text-[11px] font-bold text-[#19326A] hover:bg-[#EEF2FA]"
                                                >
                                                    {copiedTarget === payMethod ? (
                                                        <>
                                                            <Check className="h-3.5 w-3.5 text-[#0F766E]" />
                                                            <span>تم النسخ</span>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <Copy className="h-3.5 w-3.5" />
                                                            <span>نسخ</span>
                                                        </>
                                                    )}
                                                </button>
                                            )}
                                        </div>
                                    );
                                })()}

                                {paymentChannels?.manual_payment_note && (
                                    <p className="text-[11px] font-semibold text-zinc-600">
                                        {paymentChannels.manual_payment_note}
                                    </p>
                                )}

                                <div>
                                    <label htmlFor="room-pay-ref" className="mb-1 block text-xs font-bold text-zinc-700">
                                        رقم العملية / الرقم المحوّل منه *
                                    </label>
                                    <input
                                        id="room-pay-ref"
                                        type="text"
                                        required
                                        value={payReference}
                                        onChange={(e) => setPayReference(e.target.value)}
                                        placeholder={
                                            payMethod === 'vodafone_cash'
                                                ? 'مثال: 01012345678 أو رقم العملية'
                                                : 'مثال: @username أو مرجع التحويل'
                                        }
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>

                                <div>
                                    <span className="mb-1 block text-xs font-bold text-zinc-700">
                                        صورة إيصال التحويل (Screenshot) *
                                    </span>
                                    <label className="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-dashed border-[#19326A]/40 bg-white px-3 py-2.5 text-xs font-bold text-[#19326A] focus-within:ring-2 focus-within:ring-[#19326A] hover:bg-[#EEF2FA]/50">
                                        <span className="flex min-w-0 items-center gap-2">
                                            <Upload className="h-4 w-4 shrink-0" />
                                            <span className="min-w-0 truncate">
                                                {payProofFile ? payProofFile.name : 'اختر صورة إيصال التحويل (PNG/JPG/WebP)'}
                                            </span>
                                        </span>
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            className="sr-only"
                                            onChange={(e) => setPayProofFile(e.target.files?.[0] || null)}
                                        />
                                    </label>
                                </div>

                                <div>
                                    <label htmlFor="room-pay-notes" className="mb-1 block text-xs font-bold text-zinc-700">
                                        ملاحظات إضافية (اختياري)
                                    </label>
                                    <input
                                        id="room-pay-notes"
                                        type="text"
                                        value={payNotes}
                                        onChange={(e) => setPayNotes(e.target.value)}
                                        placeholder="أي تفاصيل تساعد الإدارة في سرعة التأكيد..."
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>
                            </div>
                        )}

                        <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                disabled={paySubmitting}
                                onClick={onClose}
                                className="min-h-[42px] rounded-xl border border-[#E5E7EB] px-4 text-xs font-bold text-zinc-700 hover:bg-zinc-50"
                            >
                                إلغاء
                            </button>
                            <button
                                type="submit"
                                disabled={paySubmitting}
                                className="min-h-[42px] rounded-xl bg-[#19326A] px-5 text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                            >
                                {paySubmitting ? 'جاري الإرسال...' : 'تأكيد وإرسال طلب السداد'}
                            </button>
                        </div>
                    </motion.form>
                </motion.div>
            )}
        </AnimatePresence>,
        document.body
    );
}
