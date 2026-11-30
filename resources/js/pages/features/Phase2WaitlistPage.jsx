import React, { useEffect, useState } from 'react';
import { motion, useReducedMotion } from 'framer-motion';
import { Clock, ShieldCheck } from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';

const STATUS_LABELS = {
    waitlist: 'قائمة الانتظار',
    coming_soon: 'قريباً',
    pilot: 'تجريبي',
    live: 'متاح الآن',
    off: 'غير مفعل',
};

export default function Phase2WaitlistPage() {
    const { features } = useAppConfig();
    const reduceMotion = useReducedMotion();
    const phase2List = Object.values(features).filter((f) => Number(f.phase) === 2);
    const [selectedKey, setSelectedKey] = useState(() => phase2List[0]?.key || 'guaranteed_rent');
    const [form, setForm] = useState({ role_type: '', name: '', phone: '', email: '' });
    const [feedback, setFeedback] = useState({ type: '', text: '' });
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        if (phase2List.length > 0 && !phase2List.some((item) => item.key === selectedKey)) {
            setSelectedKey(phase2List[0].key);
        }
    }, [phase2List, selectedKey]);

    const handleJoin = async (e) => {
        e.preventDefault();
        setFeedback({ type: '', text: '' });

        if (!form.role_type) {
            setFeedback({ type: 'error', text: 'يرجى تحديد صفة المستخدم (مالك / مستأجر / شركة).' });
            return;
        }

        setSubmitting(true);
        try {
            await publicApi.joinWaitlist({ feature_key: selectedKey, ...form });
            setFeedback({ type: 'success', text: 'تم تسجيلك في قائمة الانتظار بنجاح! سنبلغك فور التفعيل.' });
            setForm({ role_type: '', name: '', phone: '', email: '' });
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setFeedback({
                type: 'error',
                text: firstErr || err?.response?.data?.message || 'تعذر التسجيل، تأكد من صحة البيانات.',
            });
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <motion.div
            initial={reduceMotion ? false : { opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
            className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8"
        >
            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs sm:p-8">
                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#FFF4E5] px-3 py-1 text-xs font-bold text-[#B45309]">
                    <Clock className="h-3.5 w-3.5" />
                    المرحلة الثانية من إيجاركو
                </span>
                <h1 className="mt-2 text-2xl font-extrabold text-[#18181B] sm:text-3xl">منتجات قادمة قريباً</h1>
                <p className="mt-1 text-sm text-[#52525B]">سجل اهتمامك الآن لتحصل على أولوية التفعيل فور الإطلاق.</p>
            </div>

            <div className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                {phase2List.map((item) => (
                    <div
                        key={item.key}
                        onClick={() => setSelectedKey(item.key)}
                        role="button"
                        tabIndex={0}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                setSelectedKey(item.key);
                            }
                        }}
                        className={`cursor-pointer rounded-2xl border p-5 transition ${
                            selectedKey === item.key
                                ? 'border-[#E68A2E] border-s-4 border-s-[#E68A2E] bg-[#FFFBF5] shadow-sm'
                                : 'border-[#E5E7EB] bg-white hover:border-zinc-300'
                        }`}
                    >
                        <div className="flex items-center justify-between">
                            <ShieldCheck className="h-5 w-5 text-[#E68A2E]" />
                            <span className="rounded-full bg-[#FFF4E5] px-2.5 py-0.5 text-xs font-bold text-[#B45309]">
                                {STATUS_LABELS[item.status] || 'قريباً'}
                            </span>
                        </div>
                        <h3 className="mt-3 text-base font-extrabold text-[#18181B]">{item.name_ar}</h3>
                        <p className="mt-1.5 text-xs leading-relaxed text-zinc-600">{item.description_ar}</p>
                    </div>
                ))}
            </div>

            <form onSubmit={handleJoin} className="mx-auto mt-8 max-w-lg space-y-3 rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs">
                <h2 className="text-lg font-extrabold text-[#18181B]">
                    انضم لقائمة الانتظار ({features[selectedKey]?.name_ar || selectedKey})
                </h2>

                {feedback.text && (
                    <div
                        role={feedback.type === 'error' ? 'alert' : 'status'}
                        aria-live="polite"
                        className={`rounded-xl px-3.5 py-2.5 text-xs font-bold ${
                            feedback.type === 'error'
                                ? 'border border-rose-200 bg-rose-50 text-rose-700'
                                : 'border border-emerald-200 bg-emerald-50 text-[#0F766E]'
                        }`}
                    >
                        {feedback.text}
                    </div>
                )}

                <select
                    required
                    aria-label="صفة المستخدم"
                    value={form.role_type}
                    onChange={(e) => setForm({ ...form, role_type: e.target.value })}
                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold text-[#18181B] focus:border-[#E68A2E] focus:bg-white focus:outline-none"
                >
                    <option value="">اختر صفتك (مالك / مستأجر / شركة)</option>
                    <option value="landlord">مالك عقار / مؤجر</option>
                    <option value="tenant">مستأجر / باحث عن سكن</option>
                    <option value="company">شركة / جهة عمل</option>
                </select>

                <input
                    type="text"
                    required
                    placeholder="الاسم الكامل"
                    value={form.name}
                    onChange={(e) => setForm({ ...form, name: e.target.value })}
                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm focus:border-[#E68A2E] focus:bg-white focus:outline-none"
                />
                <input
                    type="tel"
                    required
                    placeholder="رقم الهاتف (مثال: 01012345678)"
                    value={form.phone}
                    onChange={(e) => setForm({ ...form, phone: e.target.value })}
                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm focus:border-[#E68A2E] focus:bg-white focus:outline-none"
                />
                <input
                    type="email"
                    placeholder="البريد الإلكتروني (اختياري)"
                    value={form.email}
                    onChange={(e) => setForm({ ...form, email: e.target.value })}
                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm focus:border-[#E68A2E] focus:bg-white focus:outline-none"
                />
                <button
                    type="submit"
                    disabled={submitting}
                    className="min-h-[44px] w-full rounded-xl bg-[#E68A2E] py-2.5 text-sm font-bold text-white transition hover:bg-[#C9731C] disabled:opacity-60"
                >
                    {submitting ? 'جاري التسجيل...' : 'تسجيل في قائمة الانتظار'}
                </button>
            </form>
        </motion.div>
    );
}
