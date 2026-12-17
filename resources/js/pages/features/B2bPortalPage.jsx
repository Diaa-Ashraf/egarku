import React, { useCallback, useEffect, useState } from 'react';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { Building2, Clock, CreditCard, Eye, FileText, PlusCircle, Send, X } from 'lucide-react';
import { Link } from 'react-router-dom';
import { featuresApi } from '../../api/modules/featuresApi';
import { publicApi } from '../../api/modules/publicApi';
import { useAuth } from '../../contexts/AuthContext';
import { useAppConfig } from '../../contexts/AppContext';

const REQUEST_STATUS_LABELS = {
    submitted: 'تم الإرسال',
    under_review: 'قيد المراجعة',
    active: 'نشط / مخصص',
    completed: 'مكتمل',
    cancelled: 'ملغي',
};

const ACCOUNT_STATUS_LABELS = {
    pending_verification: 'قيد المراجعة',
    active: 'نشط وموثق',
    suspended: 'موقوف',
};

const INVOICE_STATUS_LABELS = {
    draft: 'مسودة',
    issued: 'صادرة',
    pending: 'بانتظار السداد',
    paid: 'مدفوعة',
    overdue: 'متأخرة',
    cancelled: 'ملغية',
};

export default function B2bPortalPage() {
    const { user } = useAuth();
    const { cities, isFeatureLive } = useAppConfig();
    const b2bLive = isFeatureLive('b2b_housing');
    const reduceMotion = useReducedMotion();
    const [waitlistForm, setWaitlistForm] = useState({
        name: user?.name || '',
        phone: user?.phone || '',
        email: user?.email || '',
        city_id: '',
        notes: '',
    });
    const [waitlistSubmitting, setWaitlistSubmitting] = useState(false);
    const [waitlistDone, setWaitlistDone] = useState(false);
    const [waitlistErrors, setWaitlistErrors] = useState({});
    const [waitlistErrorMsg, setWaitlistErrorMsg] = useState('');
    const [accounts, setAccounts] = useState([]);
    const [housingRequests, setHousingRequests] = useState([]);
    const [invoices, setInvoices] = useState([]);
    const [selectedInvoice, setSelectedInvoice] = useState(null);
    const [form, setForm] = useState({
        company_name: '',
        contact_person: '',
        contact_phone: '',
        contact_email: '',
        payment_terms_days: 15,
    });
    const [reqForm, setReqForm] = useState({
        corporate_account_id: '',
        title: '',
        city_id: '',
        units_needed: 1,
        billing_cycle: 'monthly',
        duration_months: 6,
        move_in_date: new Date(Date.now() + 86400000 * 7).toISOString().slice(0, 10),
        budget_per_unit: '',
    });
    const [msg, setMsg] = useState('');

    const loadAccountDetails = useCallback(async (accountId) => {
        if (!accountId) return;
        const [reqRes, invRes] = await Promise.allSettled([
            featuresApi.getB2bRequests(accountId),
            featuresApi.getB2bInvoices(accountId),
        ]);
        setHousingRequests(reqRes.status === 'fulfilled' && Array.isArray(reqRes.value?.data) ? reqRes.value.data : []);
        setInvoices(invRes.status === 'fulfilled' && Array.isArray(invRes.value?.data) ? invRes.value.data : []);
    }, []);

    const load = useCallback(() => {
        if (!user || !b2bLive) return;
        featuresApi
            .getB2bAccounts()
            .then((res) => {
                const list = res?.data || [];
                setAccounts(list);
                if (list[0]) {
                    setReqForm((p) => ({ ...p, corporate_account_id: p.corporate_account_id || list[0].id }));
                }
            })
            .catch(() => {});
    }, [user]);

    useEffect(() => {
        load();
    }, [load]);

    useEffect(() => {
        if (b2bLive && reqForm.corporate_account_id) {
            loadAccountDetails(reqForm.corporate_account_id);
        }
    }, [b2bLive, reqForm.corporate_account_id, loadAccountDetails]);

    const handleJoinB2bWaitlist = async (e) => {
        e.preventDefault();
        setMsg('');
        setWaitlistErrorMsg('');

        const errors = {};
        if (!waitlistForm.name.trim()) {
            errors.name = 'يرجى إدخال اسم الشركة أو المسؤول.';
        }
        if (!waitlistForm.phone.trim()) {
            errors.phone = 'يرجى إدخال رقم الهاتف للتواصل.';
        }
        if (Object.keys(errors).length > 0) {
            setWaitlistErrors(errors);
            setWaitlistErrorMsg('يرجى استكمال الحقول المطلوبة قبل الإرسال.');
            return;
        }

        setWaitlistErrors({});
        setWaitlistSubmitting(true);
        try {
            await publicApi.joinWaitlist({
                feature_key: 'b2b_housing',
                role_type: 'company',
                name: waitlistForm.name.trim(),
                phone: waitlistForm.phone.trim(),
                ...(waitlistForm.email.trim() ? { email: waitlistForm.email.trim() } : {}),
                ...(waitlistForm.city_id ? { city_id: Number(waitlistForm.city_id) } : {}),
                ...(waitlistForm.notes.trim() ? { notes: waitlistForm.notes.trim() } : {}),
            });
            setWaitlistDone(true);
            setWaitlistForm({ name: '', phone: '', email: '', city_id: '', notes: '' });
            setMsg('تم تسجيل شركتك في قائمة انتظار سكن الشركات (B2B) بنجاح.');
        } catch (err) {
            const apiErrors = err?.response?.data?.errors || {};
            if (Object.keys(apiErrors).length > 0) {
                setWaitlistErrors({
                    name: apiErrors.name?.[0],
                    phone: apiErrors.phone?.[0],
                });
            }
            const firstErr = Object.keys(apiErrors).length > 0
                ? Object.values(apiErrors).flat()[0]
                : null;
            const errText = firstErr || err?.response?.data?.message || 'تعذر تسجيل الطلب في قائمة الانتظار.';
            setWaitlistErrorMsg(errText);
            setMsg(errText);
        } finally {
            setWaitlistSubmitting(false);
        }
    };

    useEffect(() => {
        if (!selectedInvoice) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') setSelectedInvoice(null);
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [selectedInvoice]);

    const handleRegister = async (e) => {
        e.preventDefault();
        try {
            await featuresApi.registerB2bAccount(form);
            setMsg('تم تسجيل حساب الشركة بنجاح وهو قيد المراجعة والتوثيق.');
            load();
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر تسجيل الشركة.');
        }
    };

    const handleHousingRequest = async (e) => {
        e.preventDefault();
        try {
            await featuresApi.createB2bRequest(reqForm);
            setMsg('تم إرسال طلب السكن للشركة بنجاح.');
            setReqForm((p) => ({ ...p, title: '' }));
            loadAccountDetails(reqForm.corporate_account_id);
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر إرسال طلب السكن.');
        }
    };

    const handlePayInvoice = async (invoiceId) => {
        try {
            const res = await featuresApi.payB2bInvoice(invoiceId, 'paymob');
            const paymentUrl = res?.data?.payment_url || res?.data?.checkout?.checkout_url || res?.data?.checkout_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            } else {
                setMsg(res?.message || 'تم إنشاء طلب سداد الفاتورة بنجاح.');
            }
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر بدء سداد الفاتورة.');
        }
    };

    const openInvoiceDetails = async (invoiceId) => {
        try {
            const res = await featuresApi.getB2bInvoice(invoiceId);
            setSelectedInvoice(res?.data || null);
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر تحميل تفاصيل الفاتورة.');
        }
    };

    return (
        <div className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
            <div className="rounded-2xl bg-[#19326A] p-6 text-white sm:p-8">
                <h1 className="flex items-center gap-2 text-2xl font-extrabold sm:text-3xl">
                    <Building2 className="h-6 w-6 text-[#E68A2E]" />
                    بوابة سكن الشركات B2B
                </h1>
                <p className="mt-1 text-sm text-slate-200">
                    سكن موظفين وفرق مشاريع بنظام أسبوعي أو شهري (3–12 شهر) مع فاتورة شهرية موحدة.
                </p>
            </div>

            {msg && (
                <div role="status" aria-live="polite" className="mt-4 rounded-xl bg-[#EEF2FA] px-4 py-3 text-sm font-bold text-[#19326A]">
                    {msg}
                </div>
            )}

            {!b2bLive ? (
                <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs lg:col-span-6">
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-[#E68A2E]/40 bg-[#FFF4E5] px-3 py-1 text-xs font-bold text-[#9A3412]">
                            <Clock className="h-3.5 w-3.5 text-[#E68A2E]" />
                            <span>قريباً في إيجاركو — ضمن المرحلة القادمة</span>
                        </span>
                        <h2 className="mt-4 text-xl font-extrabold text-[#19326A]">
                            بوابة سكن الشركات والموظفين (B2B) قيد التجهيز للإطلاق
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-zinc-600">
                            هذه الخدمة مخصصة للشركات وفرق المشاريع لتوفير وحدات سكنية موثقة بعقود موحدة وفوترة شهرية، وستُفتح للتسجيل المباشر قريباً. سجّل بيانات شركتك الآن لتكون من أوائل المستفيدين عند الإطلاق.
                        </p>
                        <div className="mt-5 flex flex-wrap gap-2">
                            <Link
                                to="/coming-soon"
                                className="inline-flex min-h-[42px] items-center rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-4 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                            >
                                استعراض كل خدمات المرحلة القادمة
                            </Link>
                        </div>
                    </div>

                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs lg:col-span-6">
                        <h3 className="text-lg font-extrabold text-[#19326A]">سجّل شركتك في قائمة الانتظار</h3>
                        {waitlistDone ? (
                            <div className="mt-4 rounded-xl border border-emerald-200 bg-[#ECFDF5] p-4 text-xs font-bold text-[#0F766E]">
                                تم تسجيل اهتمامك بنجاح! سيتواصل معك فريق إيجاركو فور تفعيل بوابة الشركات.
                            </div>
                        ) : (
                            <form onSubmit={handleJoinB2bWaitlist} noValidate className="mt-4 space-y-3">
                                {waitlistErrorMsg && (
                                    <div
                                        role="alert"
                                        className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700"
                                    >
                                        {waitlistErrorMsg}
                                    </div>
                                )}
                                <div>
                                    <label htmlFor="b2b-waitlist-name" className="mb-1 block text-xs font-bold text-zinc-700">
                                        اسم الشركة أو المسؤول *
                                    </label>
                                    <input
                                        id="b2b-waitlist-name"
                                        type="text"
                                        aria-invalid={Boolean(waitlistErrors.name)}
                                        value={waitlistForm.name}
                                        onChange={(e) => {
                                            setWaitlistForm({ ...waitlistForm, name: e.target.value });
                                            if (waitlistErrors.name) {
                                                setWaitlistErrors((prev) => ({ ...prev, name: undefined }));
                                            }
                                        }}
                                        placeholder="مثال: شركة النيل للهندسة"
                                        className={`h-10 w-full rounded-xl border bg-[#F8F9FC] px-3 text-sm ${
                                            waitlistErrors.name ? 'border-rose-400' : 'border-[#E5E7EB]'
                                        }`}
                                    />
                                    {waitlistErrors.name && (
                                        <p className="mt-1 text-xs font-bold text-rose-600">{waitlistErrors.name}</p>
                                    )}
                                </div>
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label htmlFor="b2b-waitlist-phone" className="mb-1 block text-xs font-bold text-zinc-700">
                                            رقم الهاتف *
                                        </label>
                                        <input
                                            id="b2b-waitlist-phone"
                                            type="tel"
                                            dir="ltr"
                                            aria-invalid={Boolean(waitlistErrors.phone)}
                                            value={waitlistForm.phone}
                                            onChange={(e) => {
                                                setWaitlistForm({ ...waitlistForm, phone: e.target.value });
                                                if (waitlistErrors.phone) {
                                                    setWaitlistErrors((prev) => ({ ...prev, phone: undefined }));
                                                }
                                            }}
                                            placeholder="010xxxxxxxx"
                                            className={`h-10 w-full rounded-xl border bg-[#F8F9FC] px-3 text-sm ${
                                                waitlistErrors.phone ? 'border-rose-400' : 'border-[#E5E7EB]'
                                            }`}
                                        />
                                        {waitlistErrors.phone && (
                                            <p className="mt-1 text-xs font-bold text-rose-600">{waitlistErrors.phone}</p>
                                        )}
                                    </div>
                                    <div>
                                        <label htmlFor="b2b-waitlist-city" className="mb-1 block text-xs font-bold text-zinc-700">
                                            المحافظة المطلوبة
                                        </label>
                                        <select
                                            id="b2b-waitlist-city"
                                            value={waitlistForm.city_id}
                                            onChange={(e) => setWaitlistForm({ ...waitlistForm, city_id: e.target.value })}
                                            className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                        >
                                            <option value="">كل المحافظات</option>
                                            {cities.map((c) => (
                                                <option key={c.id} value={c.id}>{c.name}</option>
                                            ))}
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label htmlFor="b2b-waitlist-email" className="mb-1 block text-xs font-bold text-zinc-700">
                                        البريد الإلكتروني (اختياري)
                                    </label>
                                    <input
                                        id="b2b-waitlist-email"
                                        type="email"
                                        dir="ltr"
                                        value={waitlistForm.email}
                                        onChange={(e) => setWaitlistForm({ ...waitlistForm, email: e.target.value })}
                                        placeholder="company@example.com"
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="b2b-waitlist-notes" className="mb-1 block text-xs font-bold text-zinc-700">
                                        عدد الوحدات المتوقع أو ملاحظات (اختياري)
                                    </label>
                                    <textarea
                                        id="b2b-waitlist-notes"
                                        rows={2}
                                        value={waitlistForm.notes}
                                        onChange={(e) => setWaitlistForm({ ...waitlistForm, notes: e.target.value })}
                                        placeholder="مثال: 5 شقق للمهندسين لمدة 6 شهور..."
                                        className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-sm"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    disabled={waitlistSubmitting}
                                    className="h-11 w-full rounded-xl bg-[#19326A] text-sm font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                >
                                    {waitlistSubmitting ? 'جاري التسجيل...' : 'سجّل في قائمة الانتظار'}
                                </button>
                            </form>
                        )}
                    </div>
                </div>
            ) : !user ? (
                <div className="mt-6 rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold">
                    سجل الدخول لإدارة حساب شركتك وفواتيرها.
                </div>
            ) : (
                <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="space-y-6 lg:col-span-5">
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="flex items-center gap-2 text-lg font-extrabold">
                                <PlusCircle className="h-5 w-5 text-[#19326A]" />
                                تسجيل حساب شركة
                            </h2>
                            <form onSubmit={handleRegister} className="mt-4 space-y-3">
                                <input type="text" required aria-label="اسم الشركة" placeholder="اسم الشركة" value={form.company_name} onChange={(e) => setForm({ ...form, company_name: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                <input type="text" required aria-label="اسم المسؤول" placeholder="اسم المسؤول" value={form.contact_person} onChange={(e) => setForm({ ...form, contact_person: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                <input type="tel" dir="ltr" required aria-label="رقم الهاتف" placeholder="رقم الهاتف" value={form.contact_phone} onChange={(e) => setForm({ ...form, contact_phone: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                <input type="email" dir="ltr" required aria-label="البريد الإلكتروني للشركة" placeholder="البريد الإلكتروني للشركة" value={form.contact_email} onChange={(e) => setForm({ ...form, contact_email: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                <button type="submit" className="h-10 w-full rounded-xl bg-[#19326A] text-sm font-bold text-white hover:bg-[#122550]">
                                    تسجيل الشركة
                                </button>
                            </form>
                        </div>

                        {accounts.length > 0 && (
                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <h2 className="flex items-center gap-2 text-lg font-extrabold">
                                    <Send className="h-5 w-5 text-[#E68A2E]" />
                                    طلب سكن موظفين / مشروع
                                </h2>
                                <form onSubmit={handleHousingRequest} className="mt-4 space-y-3">
                                    <select aria-label="اختيار الشركة" value={reqForm.corporate_account_id} onChange={(e) => setReqForm({ ...reqForm, corporate_account_id: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm">
                                        {accounts.map((a) => <option key={a.id} value={a.id}>{a.company_name}</option>)}
                                    </select>
                                    <input type="text" required aria-label="عنوان الطلب" placeholder="عنوان الطلب (مثال: سكن فريق هندسي)" value={reqForm.title} onChange={(e) => setReqForm({ ...reqForm, title: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        <select aria-label="المدينة" value={reqForm.city_id} onChange={(e) => setReqForm({ ...reqForm, city_id: e.target.value })} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm">
                                            <option value="">المدينة</option>
                                            {cities.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                                        </select>
                                        <select aria-label="دورة الفوترة" value={reqForm.billing_cycle} onChange={(e) => setReqForm({ ...reqForm, billing_cycle: e.target.value })} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm">
                                            <option value="weekly">فوترة أسبوعية</option>
                                            <option value="monthly">فوترة شهرية</option>
                                        </select>
                                    </div>
                                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        <input type="number" min={1} required aria-label="عدد الوحدات" placeholder="عدد الوحدات" value={reqForm.units_needed} onChange={(e) => setReqForm({ ...reqForm, units_needed: Number(e.target.value) })} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                        <input type="date" required aria-label="تاريخ الدخول المطلوب" value={reqForm.move_in_date} onChange={(e) => setReqForm({ ...reqForm, move_in_date: e.target.value })} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                    </div>
                                    <button type="submit" className="h-10 w-full rounded-xl bg-[#E68A2E] text-sm font-bold text-white hover:bg-[#C9731C]">
                                        إرسال طلب السكن
                                    </button>
                                </form>
                            </div>
                        )}
                    </div>

                    <div className="space-y-4 lg:col-span-7">
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">شركاتي المسجلة ({accounts.length})</h2>
                            <div className="mt-3 space-y-2">
                                {accounts.map((acc) => (
                                    <div key={acc.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F8F9FC] p-3 text-sm">
                                        <div>
                                            <p className="font-bold">{acc.company_name}</p>
                                            <p className="text-xs text-zinc-500">{acc.contact_email}</p>
                                        </div>
                                        <span className="rounded-lg bg-[#EEF2FA] px-2.5 py-1 text-xs font-bold text-[#19326A]">
                                            {ACCOUNT_STATUS_LABELS[acc.status] || acc.status}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">طلبات السكن المرسلة ({housingRequests.length})</h2>
                            <div className="mt-3 space-y-2">
                                {housingRequests.length === 0 ? (
                                    <p className="text-xs text-zinc-500">لا توجد طلبات سكن مرسلة لهذه الشركة حالياً.</p>
                                ) : (
                                    housingRequests.map((req) => (
                                        <div key={req.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F8F9FC] p-3.5 text-xs">
                                            <div>
                                                <p className="text-sm font-bold text-[#18181B]">{req.title}</p>
                                                <p className="text-zinc-500 tabular-nums">
                                                    {req.units_needed} وحدة • {req.city?.name || 'مصر'} • البدء {String(req.move_in_date || '').slice(0, 10)}
                                                </p>
                                            </div>
                                            <span className="rounded-full bg-[#EEF2FA] px-2.5 py-1 font-bold text-[#19326A]">
                                                {REQUEST_STATUS_LABELS[req.status] || req.status}
                                            </span>
                                        </div>
                                    ))
                                )}
                            </div>
                        </div>

                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="flex items-center gap-2 text-lg font-extrabold">
                                <FileText className="h-5 w-5 text-[#E68A2E]" />
                                الفواتير الشهرية الموحدة
                            </h2>
                            <div className="mt-3 space-y-2">
                                {invoices.length === 0 ? (
                                    <p className="text-xs text-zinc-500">لا توجد فواتير صادرة حالياً.</p>
                                ) : (
                                    invoices.map((inv) => (
                                        <div key={inv.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-100 p-3.5 text-sm">
                                            <div>
                                                <p className="font-bold tabular-nums">{inv.invoice_number}</p>
                                                <p className="text-xs text-zinc-500">الاستحقاق: {inv.due_date}</p>
                                            </div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <div className="text-end">
                                                    <p className="font-extrabold text-[#19326A] tabular-nums">{Number(inv.total_amount).toLocaleString('ar-EG')} ج.م</p>
                                                    <span className="text-xs text-zinc-500">{INVOICE_STATUS_LABELS[inv.status] || inv.status}</span>
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() => openInvoiceDetails(inv.id)}
                                                    className="inline-flex h-10 items-center gap-1 rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs font-bold text-[#19326A]"
                                                >
                                                    <Eye className="h-3.5 w-3.5" />
                                                    <span>التفاصيل</span>
                                                </button>
                                                {inv.status !== 'paid' && (
                                                    <button
                                                        type="button"
                                                        onClick={() => handlePayInvoice(inv.id)}
                                                        className="inline-flex h-10 items-center gap-1 rounded-xl bg-[#19326A] px-3 text-xs font-bold text-white"
                                                    >
                                                        <CreditCard className="h-3.5 w-3.5" />
                                                        سداد
                                                    </button>
                                                )}
                                            </div>
                                        </div>
                                    ))
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            )}

            <AnimatePresence>
                {selectedInvoice && (
                    <motion.div
                        role="dialog"
                        aria-modal="true"
                        aria-label="تفاصيل الفاتورة"
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        onClick={() => setSelectedInvoice(null)}
                        className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                    >
                        <motion.div
                            initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, y: 8 }}
                            transition={{ duration: 0.2 }}
                            onClick={(e) => e.stopPropagation()}
                            className="max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"
                        >
                            <div className="flex items-center justify-between border-b border-zinc-100 pb-3">
                                <h3 className="text-base font-extrabold text-[#19326A] tabular-nums">
                                    فاتورة {selectedInvoice.invoice_number}
                                </h3>
                                <button type="button" aria-label="إغلاق" onClick={() => setSelectedInvoice(null)} className="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100">
                                    <X className="h-4 w-4" />
                                </button>
                            </div>
                            <div className="mt-4 space-y-2 text-xs">
                                {(selectedInvoice.items || []).map((item) => (
                                    <div key={item.id} className="flex items-center justify-between rounded-xl bg-[#F8F9FC] p-3">
                                        <span className="font-bold text-[#18181B]">{item.description || item.ad?.title || 'بند سكن'}</span>
                                        <span className="font-extrabold text-[#19326A] tabular-nums">{Number(item.line_total ?? item.total_price ?? item.amount ?? 0).toLocaleString('ar-EG')} ج.م</span>
                                    </div>
                                ))}
                                <div className="flex items-center justify-between border-t border-zinc-100 pt-3 text-sm font-extrabold text-[#19326A]">
                                    <span>الإجمالي</span>
                                    <span className="tabular-nums">{Number(selectedInvoice.total_amount || 0).toLocaleString('ar-EG')} ج.م</span>
                                </div>
                            </div>
                            {selectedInvoice.status !== 'paid' && (
                                <button
                                    type="button"
                                    onClick={() => handlePayInvoice(selectedInvoice.id)}
                                    className="mt-4 h-10 w-full rounded-xl bg-[#19326A] text-xs font-bold text-white"
                                >
                                    سداد الفاتورة الآن
                                </button>
                            )}
                        </motion.div>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
