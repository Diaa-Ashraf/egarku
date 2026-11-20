import React, { useEffect, useState } from 'react';
import { Building2, CreditCard, FileText, PlusCircle, Send } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAuth } from '../../contexts/AuthContext';
import { useAppConfig } from '../../contexts/AppContext';

export default function B2bPortalPage() {
    const { user } = useAuth();
    const { cities } = useAppConfig();
    const [accounts, setAccounts] = useState([]);
    const [invoices, setInvoices] = useState([]);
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

    const load = () => {
        if (!user) return;
        featuresApi
            .getB2bAccounts()
            .then((res) => {
                const list = res?.data || [];
                setAccounts(list);
                if (list[0]) {
                    setReqForm((p) => ({ ...p, corporate_account_id: list[0].id }));
                    featuresApi.getB2bInvoices(list[0].id).then((inv) => setInvoices(inv?.data || []));
                }
            })
            .catch(() => {});
    };

    useEffect(() => {
        load();
    }, [user]);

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
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر إرسال طلب السكن.');
        }
    };

    const handlePayInvoice = async (invoiceId) => {
        try {
            const res = await featuresApi.payB2bInvoice(invoiceId, 'paymob');
            const checkoutUrl = res?.data?.checkout?.checkout_url;
            if (checkoutUrl) {
                window.open(checkoutUrl, '_blank', 'noopener');
            } else {
                setMsg('تم إنشاء طلب سداد الفاتورة بنجاح.');
            }
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر بدء سداد الفاتورة.');
        }
    };

    return (
        <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="rounded-2xl bg-[#19326A] p-6 text-white sm:p-8">
                <h1 className="flex items-center gap-2 text-2xl font-extrabold sm:text-3xl">
                    <Building2 className="h-6 w-6 text-[#E68A2E]" />
                    بوابة سكن الشركات B2B
                </h1>
                <p className="mt-1 text-sm text-slate-200">
                    سكن موظفين وفرق مشاريع بنظام أسبوعي أو شهري (3–12 شهر) مع فاتورة شهرية موحدة.
                </p>
            </div>

            {msg && <div className="mt-4 rounded-xl bg-[#EEF2FA] px-4 py-3 text-sm font-bold text-[#19326A]">{msg}</div>}

            {!user ? (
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
                                <input type="text" required placeholder="اسم الشركة" value={form.company_name} onChange={(e) => setForm({ ...form, company_name: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                <input type="text" required placeholder="اسم المسؤول" value={form.contact_person} onChange={(e) => setForm({ ...form, contact_person: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                <input type="tel" required placeholder="رقم الهاتف" value={form.contact_phone} onChange={(e) => setForm({ ...form, contact_phone: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                <input type="email" required placeholder="البريد الإلكتروني للشركة" value={form.contact_email} onChange={(e) => setForm({ ...form, contact_email: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                <button type="submit" className="w-full rounded-xl bg-[#19326A] py-2.5 text-sm font-bold text-white hover:bg-[#122550]">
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
                                    <select value={reqForm.corporate_account_id} onChange={(e) => setReqForm({ ...reqForm, corporate_account_id: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm">
                                        {accounts.map((a) => <option key={a.id} value={a.id}>{a.company_name}</option>)}
                                    </select>
                                    <input type="text" required placeholder="عنوان الطلب (مثال: سكن فريق هندسي)" value={reqForm.title} onChange={(e) => setReqForm({ ...reqForm, title: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                    <div className="grid grid-cols-2 gap-2">
                                        <select value={reqForm.city_id} onChange={(e) => setReqForm({ ...reqForm, city_id: e.target.value })} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm">
                                            <option value="">المدينة</option>
                                            {cities.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                                        </select>
                                        <select value={reqForm.billing_cycle} onChange={(e) => setReqForm({ ...reqForm, billing_cycle: e.target.value })} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm">
                                            <option value="weekly">فوترة أسبوعية</option>
                                            <option value="monthly">فوترة شهرية</option>
                                        </select>
                                    </div>
                                    <div className="grid grid-cols-2 gap-2">
                                        <input type="number" min={1} required placeholder="عدد الوحدات" value={reqForm.units_needed} onChange={(e) => setReqForm({ ...reqForm, units_needed: Number(e.target.value) })} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                        <input type="date" required value={reqForm.move_in_date} onChange={(e) => setReqForm({ ...reqForm, move_in_date: e.target.value })} className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm" />
                                    </div>
                                    <button type="submit" className="w-full rounded-xl bg-[#E68A2E] py-2.5 text-sm font-bold text-white hover:bg-[#C9731C]">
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
                                    <div key={acc.id} className="flex items-center justify-between rounded-xl bg-[#F8F9FC] p-3 text-sm">
                                        <div>
                                            <p className="font-bold">{acc.company_name}</p>
                                            <p className="text-xs text-zinc-500">{acc.contact_email}</p>
                                        </div>
                                        <span className="rounded-lg bg-[#EEF2FA] px-2.5 py-1 text-xs font-bold text-[#19326A]">{acc.status}</span>
                                    </div>
                                ))}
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
                                            <div className="flex items-center gap-3">
                                                <div className="text-end">
                                                    <p className="font-extrabold text-[#19326A] tabular-nums">{Number(inv.total_amount).toLocaleString('ar-EG')} ج.م</p>
                                                    <span className="text-xs text-zinc-500">{inv.status}</span>
                                                </div>
                                                {inv.status !== 'paid' && (
                                                    <button
                                                        type="button"
                                                        onClick={() => handlePayInvoice(inv.id)}
                                                        className="inline-flex items-center gap-1 rounded-xl bg-[#19326A] px-3 py-1.5 text-xs font-bold text-white"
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
        </div>
    );
}
