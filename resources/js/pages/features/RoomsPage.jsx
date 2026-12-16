import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { BedDouble, Check, CheckCircle2, Copy, CreditCard, MapPin, MessageCircle, Phone, ShieldCheck, Upload, Users, X } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAppConfig } from '../../contexts/AppContext';
import { useAuth } from '../../contexts/AuthContext';
import SkeletonCard from '../../components/ui/SkeletonCard';

const ROOM_TYPE_LABELS = {
    private_room: 'غرفة خاصة',
    shared_room: 'غرفة مشتركة',
    master_suite: 'غرفة ماستر بحمام خاص',
    studio_partition: 'بارتشن / استوديو مقسم',
};

const APP_STATUS_LABELS = {
    pending: 'قيد المراجعة',
    accepted: 'مقبول — جاهز للتواصل والمعاينة',
    rejected: 'مرفوض',
    withdrawn: 'ملغي من المتقدم',
    contracted: 'تم إصدار العقد',
    cancelled: 'ملغي',
};

const PAYMENT_METHODS = [
    { value: 'instapay', label: 'إنستا باي (InstaPay)' },
    { value: 'vodafone_cash', label: 'فودافون كاش' },
    { value: 'paymob', label: 'بطاقة بنكية (Paymob)' },
    { value: 'fawry', label: 'فوري (Fawry)' },
];

function formatCairoDate(value) {
    if (!value) return '';
    const raw = String(value).trim();
    const dateOnly = /^(\d{4})-(\d{2})-(\d{2})$/.exec(raw);
    if (dateOnly) {
        const [, y, m, d] = dateOnly;
        return new Intl.DateTimeFormat('ar-EG', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            timeZone: 'UTC',
        }).format(new Date(Date.UTC(Number(y), Number(m) - 1, Number(d))));
    }
    const date = new Date(raw);
    if (Number.isNaN(date.getTime())) return raw.slice(0, 10);
    return new Intl.DateTimeFormat('ar-EG', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        timeZone: 'Africa/Cairo',
    }).format(date);
}

function formatArabicMonths(value) {
    const n = Number(value || 0);
    if (n === 1) return 'شهر واحد';
    if (n === 2) return 'شهران';
    if (n >= 3 && n <= 10) return `${n} أشهر`;
    return `${n} شهراً`;
}

export default function RoomsPage() {
    const { user, isVendor } = useAuth();
    const { features, paymobEnabled, fawryEnabled, isFeatureLive } = useAppConfig();
    const reduceMotion = useReducedMotion();
    const isRoomRentalFree = Number(features?.room_rental?.config?.platform_fee_pct ?? 0) === 0;
    const [view, setView] = useState('browse');
    const [rooms, setRooms] = useState([]);
    const [myApps, setMyApps] = useState([]);
    const [paymentChannels, setPaymentChannels] = useState({ vodafone_cash: '', instapay: '', manual_payment_note: '' });
    const [loading, setLoading] = useState(true);
    const [appsLoading, setAppsLoading] = useState(false);
    const [applying, setApplying] = useState(false);
    const [selectedRoom, setSelectedRoom] = useState(null);
    const [payingPayment, setPayingPayment] = useState(null);
    const [payMethod, setPayMethod] = useState('instapay');
    const [payReference, setPayReference] = useState('');
    const [payNotes, setPayNotes] = useState('');
    const [payProofFile, setPayProofFile] = useState(null);
    const [paySubmitting, setPaySubmitting] = useState(false);
    const [payModalError, setPayModalError] = useState('');
    const [copiedTarget, setCopiedTarget] = useState('');
    const [applyForm, setApplyForm] = useState({
        move_in_date: new Date(Date.now() + 86400000 * 3).toISOString().slice(0, 10),
        stay_months: 6,
        occupation: '',
        smoker: false,
        has_pets: false,
        gender: 'male',
        message: '',
    });
    const [feedback, setFeedback] = useState({ type: '', text: '' });

    const fetchRooms = useCallback(() => {
        setLoading(true);
        featuresApi
            .getRooms()
            .then((res) => setRooms(res?.data || []))
            .catch(() => setRooms([]))
            .finally(() => setLoading(false));
    }, []);

    useEffect(() => {
        fetchRooms();
    }, [fetchRooms]);

    const loadMyApplications = useCallback(async () => {
        if (!user) return;
        setAppsLoading(true);
        try {
            const res = await featuresApi.myRoomApplications();
            setMyApps(Array.isArray(res?.data) ? res.data : []);
            if (res?.payment_channels) {
                setPaymentChannels(res.payment_channels);
            }
        } catch {
            setMyApps([]);
        } finally {
            setAppsLoading(false);
        }
    }, [user]);

    useEffect(() => {
        if (view === 'my_applications' && user) {
            loadMyApplications();
        }
    }, [view, user, loadMyApplications]);

    useEffect(() => {
        if (!selectedRoom && !payingPayment) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                setSelectedRoom(null);
                if (!paySubmitting) setPayingPayment(null);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [selectedRoom, payingPayment, paySubmitting]);

    const todayIso = new Date().toISOString().slice(0, 10);

    const openApplyModal = (room) => {
        setApplyForm((prev) => ({
            ...prev,
            move_in_date: prev.move_in_date && prev.move_in_date >= todayIso ? prev.move_in_date : todayIso,
            stay_months: Math.max(1, Number(room?.min_stay_months || 1)),
        }));
        setSelectedRoom(room);
    };

    const handleApply = async (e) => {
        e.preventDefault();
        if (!user || !selectedRoom || applying) return;
        setApplying(true);
        setFeedback({ type: '', text: '' });
        try {
            const res = await featuresApi.applyToRoom(selectedRoom.id, applyForm);
            setFeedback({
                type: 'success',
                text: `تم إرسال طلبك بنجاح! نسبة التوافق: ${res?.data?.compatibility_score ?? 100}%`,
            });
            setSelectedRoom(null);
            if (view === 'my_applications') loadMyApplications();
        } catch (err) {
            setFeedback({
                type: 'error',
                text: err?.response?.data?.message || 'تعذر إرسال الطلب.',
            });
        } finally {
            setApplying(false);
        }
    };

    const openPayModal = (payment, appTitle) => {
        setPayingPayment({ ...payment, appTitle });
        setPayMethod('instapay');
        setPayReference('');
        setPayNotes('');
        setPayProofFile(null);
        setPayModalError('');
        setCopiedTarget('');
    };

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

    const handlePayRoomSubmit = async (e) => {
        e.preventDefault();
        if (!payingPayment || paySubmitting) return;
        setPayModalError('');
        setFeedback({ type: '', text: '' });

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

            const res = await featuresApi.payRoomPayment(payingPayment.id, fd);
            const checkoutData = res?.data?.checkout || res?.data || {};
            const paymentUrl = checkoutData.payment_url || checkoutData.checkout_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            }
            setFeedback({
                type: 'success',
                text:
                    checkoutData.message ||
                    res?.message ||
                    'تم استلام إيصال الدفع بنجاح، وسيتم تأكيد الدفعة من الإدارة قريباً.',
            });
            setPayingPayment(null);
            await loadMyApplications();
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setPayModalError(firstErr || err?.response?.data?.message || 'تعذر بدء سداد الدفعة.');
        } finally {
            setPaySubmitting(false);
        }
    };

    return (
        <div className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
            <div className="rounded-2xl bg-[#19326A] p-6 text-white">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-bold text-[#FBBF24]">
                        <ShieldCheck className="h-3.5 w-3.5" />
                        بضمان منصة إيجاركو
                    </span>
                    {isRoomRentalFree && (
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/40 bg-[#0F766E] px-3 py-1 text-xs font-bold text-white">
                            مجاني بالكامل في المرحلة الأولى — 0% عمولة منصة
                        </span>
                    )}
                </div>
                <h1 className="mt-2 text-2xl font-extrabold sm:text-3xl">سوق إيجار بالغرفة</h1>
                <p className="mt-1 text-sm text-slate-200">
                    غرف خاصة ومشتركة للطلبة والمغتربين مع حساب نسبة التوافق قبل التقديم.
                </p>

                {user && (
                    <div className="mt-4 flex flex-wrap gap-2">
                        <button
                            type="button"
                            onClick={() => {
                                setView('browse');
                                fetchRooms();
                            }}
                            className={`h-10 rounded-xl px-4 text-xs font-bold transition ${
                                view === 'browse' ? 'bg-white text-[#19326A]' : 'bg-white/15 text-white hover:bg-white/25'
                            }`}
                        >
                            تصفح الغرف المتاحة
                        </button>
                        <button
                            type="button"
                            onClick={() => setView('my_applications')}
                            className={`h-10 rounded-xl px-4 text-xs font-bold transition ${
                                view === 'my_applications' ? 'bg-white text-[#19326A]' : 'bg-white/15 text-white hover:bg-white/25'
                            }`}
                        >
                            طلباتي على الغرف
                        </button>
                    </div>
                )}
            </div>

            {feedback.text && (
                <div
                    role={feedback.type === 'error' ? 'alert' : 'status'}
                    aria-live="polite"
                    className={`mt-4 flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-bold ${
                        feedback.type === 'error'
                            ? 'border border-rose-200 bg-rose-50 text-rose-700'
                            : 'bg-[#EEF2FA] text-[#19326A]'
                    }`}
                >
                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                    <span>{feedback.text}</span>
                </div>
            )}

            <AnimatePresence mode="wait">
                <motion.div
                    key={view}
                    initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={reduceMotion ? undefined : { opacity: 0, y: -4 }}
                    transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                >
                    {view === 'browse' ? (
                        loading ? (
                            <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                {Array.from({ length: 8 }).map((_, i) => (
                                    <SkeletonCard key={i} />
                                ))}
                            </div>
                        ) : rooms.length === 0 ? (
                            <div className="mt-6 rounded-2xl border border-dashed border-[#E5E7EB] bg-white p-10 text-center">
                                <BedDouble className="mx-auto h-10 w-10 text-[#E68A2E]" />
                                <h2 className="mt-3 text-lg font-extrabold text-[#18181B]">لا توجد غرف متاحة حالياً</h2>
                                <p className="mt-1 text-xs text-zinc-500">
                                    يمكنك تصفح باقي الوحدات في البحث الشامل، أو إضافة غرفة جديدة إذا كنت معلناً.
                                </p>
                                <div className="mt-4 flex flex-wrap items-center justify-center gap-2.5">
                                    <Link
                                        to="/search"
                                        className="inline-flex min-h-[40px] items-center rounded-xl bg-[#18181B] px-5 text-xs font-bold text-white transition hover:bg-[#27272A]"
                                    >
                                        تصفح البحث الشامل
                                    </Link>
                                    {isVendor && (
                                        <Link
                                            to="/dashboard?tab=rooms"
                                            className="inline-flex min-h-[40px] items-center rounded-xl bg-[#E68A2E] px-5 text-xs font-bold text-white transition hover:bg-[#C9731C]"
                                        >
                                            أضف غرفتك الآن
                                        </Link>
                                    )}
                                </div>
                            </div>
                        ) : (
                            <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                {rooms.map((room) => (
                                    <div key={room.id} className="flex flex-col rounded-2xl border border-[#E5E7EB] bg-white p-5">
                                        <div className="flex items-start justify-between gap-2">
                                            <h3 className="text-base font-extrabold text-[#18181B]">
                                                {room.ad?.title || 'غرفة للإيجار'}
                                            </h3>
                                            <span className="shrink-0 rounded-lg bg-[#EEF2FA] px-2.5 py-1 text-xs font-bold text-[#19326A]">
                                                {ROOM_TYPE_LABELS[room.room_type] || room.room_type}
                                            </span>
                                        </div>
                                        <p className="mt-2 text-xl font-extrabold text-[#19326A] tabular-nums">
                                            {Number(room.monthly_rent || 0).toLocaleString('ar-EG')}{' '}
                                            <span className="text-xs font-semibold text-zinc-500">ج.م / شهر</span>
                                        </p>
                                        <div className="mt-3 flex flex-wrap gap-3 text-xs text-zinc-600">
                                            <span className="inline-flex items-center gap-1">
                                                <BedDouble className="h-3.5 w-3.5 text-[#E68A2E]" />
                                                {room.bed_count} سرير
                                            </span>
                                            <span className="inline-flex items-center gap-1">
                                                <Users className="h-3.5 w-3.5 text-[#E68A2E]" />
                                                أقل مدة {formatArabicMonths(room.min_stay_months)}
                                            </span>
                                            {room.ad?.area?.name && (
                                                <span className="inline-flex items-center gap-1">
                                                    <MapPin className="h-3.5 w-3.5 text-[#E68A2E]" />
                                                    {room.ad.area.name}
                                                </span>
                                            )}
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => openApplyModal(room)}
                                            className="mt-5 h-10 rounded-xl bg-[#19326A] text-sm font-bold text-white transition hover:bg-[#122550]"
                                        >
                                            تقديم طلب سكن
                                        </button>
                                    </div>
                                ))}
                            </div>
                        )
                    ) : (
                        <div className="mt-6 space-y-3">
                            {appsLoading ? (
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold text-zinc-500">
                                    جاري تحميل طلباتك...
                                </div>
                            ) : myApps.length === 0 ? (
                                <div className="rounded-2xl border border-dashed border-[#E5E7EB] bg-white p-10 text-center text-xs font-bold text-zinc-500">
                                    لم ترسل أي طلبات استئجار غرف حتى الآن.
                                </div>
                            ) : (
                                myApps.map((app) => {
                                    const payments = Array.isArray(app.contract?.payments) ? app.contract.payments : [];
                                    const host = app.room_listing?.host;
                                    const hostPhone = host?.vendor_profile?.work_phone || host?.phone || '';
                                    const hostWhatsapp = host?.vendor_profile?.whatsapp || hostPhone;
                                    const isApproved = app.status === 'accepted' || app.status === 'contracted';
                                    return (
                                        <div key={app.id} className="rounded-2xl border border-[#E5E7EB] bg-white p-5">
                                            <div className="flex flex-wrap items-center justify-between gap-3">
                                                <div>
                                                    <h3 className="text-base font-extrabold text-[#18181B]">
                                                        {app.room_listing?.ad?.title || app.ad?.title || `طلب غرفة #${app.id}`}
                                                    </h3>
                                                    <p className="mt-1 text-xs text-zinc-500 tabular-nums">
                                                        تاريخ الدخول: {formatCairoDate(app.move_in_date)} • المدة: {formatArabicMonths(app.stay_months)} • التوافق: {app.compatibility_score ?? 100}%
                                                    </p>
                                                </div>
                                                <span className="rounded-full bg-[#EEF2FA] px-3 py-1 text-xs font-bold text-[#19326A]">
                                                    {APP_STATUS_LABELS[app.status] || app.status}
                                                </span>
                                            </div>
                                            {isApproved && (hostPhone || hostWhatsapp) && (
                                                <div className="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#0F766E]/20 bg-[#F8F9FC] px-3.5 py-2.5 text-xs">
                                                    <span className="font-bold text-[#19326A]">
                                                        بيانات المضيف ({host?.vendor_profile?.display_name || host?.name || 'المضيف'}) لتحديد المعاينة:
                                                    </span>
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        {hostPhone && (
                                                            <a
                                                                href={`tel:${hostPhone}`}
                                                                dir="ltr"
                                                                className="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg bg-[#19326A] px-3 py-1.5 font-bold text-white tabular-nums transition hover:bg-[#122550]"
                                                            >
                                                                <Phone className="h-3.5 w-3.5" />
                                                                <span>{hostPhone}</span>
                                                            </a>
                                                        )}
                                                        {hostWhatsapp && (
                                                            <a
                                                                href={`https://wa.me/${String(hostWhatsapp).replace(/[^\d]/g, '').replace(/^00/, '').replace(/^0/, '20')}`}
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                className="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg bg-[#0F766E] px-3 py-1.5 font-bold text-white transition hover:opacity-90"
                                                            >
                                                                <MessageCircle className="h-3.5 w-3.5" />
                                                                <span>واتساب</span>
                                                            </a>
                                                        )}
                                                    </div>
                                                </div>
                                            )}
                                            {isFeatureLive('electronic_contracts') && payments.length > 0 && (
                                                <div className="mt-3 space-y-2 border-t border-zinc-100 pt-3">
                                                    {payments.map((pmt) => {
                                                        const hasPendingProof = pmt.status !== 'paid' && pmt.transaction?.status === 'pending';
                                                        const appTitle = app.room_listing?.ad?.title || app.ad?.title || `طلب غرفة #${app.id}`;
                                                        return (
                                                            <div key={pmt.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F8F9FC] px-3 py-2 text-xs">
                                                                <span className="font-bold tabular-nums">
                                                                    دفعة: {Number(pmt.amount || 0).toLocaleString('ar-EG')} ج.م
                                                                    {pmt.due_date ? ` (استحقاق: ${formatCairoDate(pmt.due_date)})` : ''}
                                                                </span>
                                                                {pmt.status === 'paid' ? (
                                                                    <span className="font-bold text-emerald-700">مدفوعة</span>
                                                                ) : hasPendingProof ? (
                                                                    <span className="rounded-lg bg-[#FFF4E5] px-2.5 py-1 text-[11px] font-bold text-[#92400E]">
                                                                        قيد مراجعة الإيصال
                                                                    </span>
                                                                ) : (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openPayModal(pmt, appTitle)}
                                                                        className="inline-flex h-10 items-center gap-1 rounded-lg bg-[#19326A] px-3 font-bold text-white transition hover:bg-[#122550]"
                                                                    >
                                                                        <CreditCard className="h-3.5 w-3.5" />
                                                                        <span>سداد الدفعة</span>
                                                                    </button>
                                                                )}
                                                            </div>
                                                        );
                                                    })}
                                                </div>
                                            )}
                                        </div>
                                    );
                                })
                            )}
                        </div>
                    )}
                </motion.div>
            </AnimatePresence>

            <AnimatePresence>
                {selectedRoom && (
                    <motion.div
                        role="dialog"
                        aria-modal="true"
                        aria-label="طلب استئجار غرفة"
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        onClick={() => setSelectedRoom(null)}
                        className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                    >
                        <motion.form
                            initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, y: 8 }}
                            transition={{ duration: 0.2 }}
                            onClick={(e) => e.stopPropagation()}
                            onSubmit={handleApply}
                            className="max-h-[85vh] w-full max-w-md space-y-3 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"
                        >
                            <h3 className="text-lg font-extrabold text-[#18181B]">طلب استئجار غرفة</h3>
                            <div>
                                <label htmlFor="room-apply-move-in" className="mb-1 block text-xs font-bold text-[#19326A]">
                                    تاريخ الدخول المتوقع
                                </label>
                                <input
                                    id="room-apply-move-in"
                                    type="date"
                                    required
                                    min={todayIso}
                                    value={applyForm.move_in_date}
                                    onChange={(e) => setApplyForm({ ...applyForm, move_in_date: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                                />
                            </div>
                            <div>
                                <label htmlFor="room-apply-stay-months" className="mb-1 block text-xs font-bold text-[#19326A]">
                                    مدة الإقامة (بالأشهر) — الحد الأدنى {Math.max(1, Number(selectedRoom.min_stay_months || 1))} شهر
                                </label>
                                <input
                                    id="room-apply-stay-months"
                                    type="number"
                                    min={Math.max(1, Number(selectedRoom.min_stay_months || 1))}
                                    required
                                    placeholder="مدة الإقامة بالأشهر"
                                    value={applyForm.stay_months}
                                    onChange={(e) => setApplyForm({ ...applyForm, stay_months: Number(e.target.value) })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                                />
                            </div>
                            <div>
                                <label htmlFor="room-apply-occupation" className="mb-1 block text-xs font-bold text-[#19326A]">
                                    المهنة أو الدراسة
                                </label>
                                <input
                                    id="room-apply-occupation"
                                    type="text"
                                    placeholder="مثال: مهندس / طالب جامعي"
                                    value={applyForm.occupation}
                                    onChange={(e) => setApplyForm({ ...applyForm, occupation: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                                />
                            </div>
                            <div className="flex gap-4 text-xs font-bold">
                                <label className="flex items-center gap-1.5">
                                    <input
                                        type="checkbox"
                                        checked={applyForm.smoker}
                                        onChange={(e) => setApplyForm({ ...applyForm, smoker: e.target.checked })}
                                    />
                                    مدخن
                                </label>
                                <label className="flex items-center gap-1.5">
                                    <input
                                        type="checkbox"
                                        checked={applyForm.has_pets}
                                        onChange={(e) => setApplyForm({ ...applyForm, has_pets: e.target.checked })}
                                    />
                                    لدي حيوان أليف
                                </label>
                            </div>
                            <div>
                                <label htmlFor="room-apply-message" className="mb-1 block text-xs font-bold text-[#19326A]">
                                    رسالة قصيرة للمضيف (اختياري)
                                </label>
                                <textarea
                                    id="room-apply-message"
                                    rows={2}
                                    placeholder="عرّف المضيف بنفسك أو بموعد المعاينة المناسب..."
                                    value={applyForm.message}
                                    onChange={(e) => setApplyForm({ ...applyForm, message: e.target.value })}
                                    className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-sm outline-none focus:border-[#19326A]"
                                />
                            </div>
                            <div className="flex gap-2 pt-2">
                                <button
                                    type="submit"
                                    disabled={applying}
                                    className="h-10 flex-1 rounded-xl bg-[#19326A] text-sm font-bold text-white disabled:opacity-60"
                                >
                                    {applying ? 'جاري الإرسال...' : 'إرسال الطلب'}
                                </button>
                                <button type="button" onClick={() => setSelectedRoom(null)} className="h-10 rounded-xl border border-[#E5E7EB] px-4 text-sm font-bold">
                                    إلغاء
                                </button>
                            </div>
                        </motion.form>
                    </motion.div>
                )}
            </AnimatePresence>
            <AnimatePresence>
                {payingPayment && (
                    <motion.div
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="room-pay-modal-title"
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        onClick={() => !paySubmitting && setPayingPayment(null)}
                        className="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4"
                    >
                        <motion.form
                            initial={reduceMotion ? false : { opacity: 0, scale: 0.96, y: 10 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, scale: 0.96, y: 8 }}
                            transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                            onClick={(e) => e.stopPropagation()}
                            onSubmit={handlePayRoomSubmit}
                            className="max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"
                        >
                            <div className="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3.5">
                                <div className="min-w-0">
                                    <span className="inline-flex items-center gap-1 rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-bold text-[#19326A]">
                                        <ShieldCheck className="h-3.5 w-3.5 text-[#E68A2E]" />
                                        سداد دفعة عقد الغرفة
                                    </span>
                                    <h3 id="room-pay-modal-title" className="mt-1.5 truncate text-base font-extrabold text-[#18181B]">
                                        {payingPayment.appTitle}
                                    </h3>
                                    <p className="text-xs font-semibold text-zinc-500 tabular-nums">
                                        المبلغ المطلوب:{' '}
                                        <span className="font-black text-[#19326A]">
                                            {Number(payingPayment.amount || 0).toLocaleString('ar-EG')} ج.م
                                        </span>
                                        {payingPayment.due_date ? ` • استحقاق: ${formatCairoDate(payingPayment.due_date)}` : ''}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    disabled={paySubmitting}
                                    aria-label="إغلاق"
                                    onClick={() => setPayingPayment(null)}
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
                                    onClick={() => setPayingPayment(null)}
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
            </AnimatePresence>
        </div>
    );
}
