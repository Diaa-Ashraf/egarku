import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { BedDouble, CheckCircle2, CreditCard, MapPin, ShieldCheck, Users } from 'lucide-react';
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
    accepted: 'مقبول',
    rejected: 'مرفوض',
    withdrawn: 'ملغي من المتقدم',
    contracted: 'تم إصدار العقد',
    cancelled: 'ملغي',
};

function formatCairoDate(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return String(value).slice(0, 10);
    return new Intl.DateTimeFormat('ar-EG', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        timeZone: 'Africa/Cairo',
    }).format(date);
}

export default function RoomsPage() {
    const { user, isVendor } = useAuth();
    const { features } = useAppConfig();
    const reduceMotion = useReducedMotion();
    const isRoomRentalFree = Number(features?.room_rental?.config?.platform_fee_pct ?? 0) === 0;
    const [view, setView] = useState('browse');
    const [rooms, setRooms] = useState([]);
    const [myApps, setMyApps] = useState([]);
    const [loading, setLoading] = useState(true);
    const [appsLoading, setAppsLoading] = useState(false);
    const [applying, setApplying] = useState(false);
    const [selectedRoom, setSelectedRoom] = useState(null);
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
        if (!selectedRoom) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') setSelectedRoom(null);
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [selectedRoom]);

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

    const handlePayRoomPayment = async (paymentId) => {
        setFeedback({ type: '', text: '' });
        try {
            const res = await featuresApi.payRoomPayment(paymentId, 'paymob');
            const paymentUrl = res?.data?.payment_url || res?.data?.checkout_url || res?.data?.checkout?.checkout_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            }
            setFeedback({ type: 'success', text: res?.message || 'تم إنشاء طلب سداد الدفعة بنجاح.' });
        } catch (err) {
            setFeedback({ type: 'error', text: err?.response?.data?.message || 'تعذر بدء سداد الدفعة.' });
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
                                                أقل مدة {room.min_stay_months} شهر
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
                                    return (
                                        <div key={app.id} className="rounded-2xl border border-[#E5E7EB] bg-white p-5">
                                            <div className="flex flex-wrap items-center justify-between gap-3">
                                                <div>
                                                    <h3 className="text-base font-extrabold text-[#18181B]">
                                                        {app.room_listing?.ad?.title || app.ad?.title || `طلب غرفة #${app.id}`}
                                                    </h3>
                                                    <p className="mt-1 text-xs text-zinc-500 tabular-nums">
                                                        تاريخ الدخول: {formatCairoDate(app.move_in_date)} • المدة: {app.stay_months} أشهر • التوافق: {app.compatibility_score ?? 100}%
                                                    </p>
                                                </div>
                                                <span className="rounded-full bg-[#EEF2FA] px-3 py-1 text-xs font-bold text-[#19326A]">
                                                    {APP_STATUS_LABELS[app.status] || app.status}
                                                </span>
                                            </div>
                                            {payments.length > 0 && (
                                                <div className="mt-3 space-y-2 border-t border-zinc-100 pt-3">
                                                    {payments.map((pmt) => (
                                                        <div key={pmt.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F8F9FC] px-3 py-2 text-xs">
                                                            <span className="font-bold tabular-nums">
                                                                دفعة: {Number(pmt.amount || 0).toLocaleString('ar-EG')} ج.م
                                                                {pmt.due_date ? ` (استحقاق: ${formatCairoDate(pmt.due_date)})` : ''}
                                                            </span>
                                                            {pmt.status === 'paid' ? (
                                                                <span className="font-bold text-emerald-700">مدفوعة</span>
                                                            ) : (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handlePayRoomPayment(pmt.id)}
                                                                    className="inline-flex h-10 items-center gap-1 rounded-lg bg-[#19326A] px-3 font-bold text-white"
                                                                >
                                                                    <CreditCard className="h-3.5 w-3.5" />
                                                                    <span>سداد الدفعة</span>
                                                                </button>
                                                            )}
                                                        </div>
                                                    ))}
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
        </div>
    );
}
