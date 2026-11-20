import React, { useEffect, useState } from 'react';
import { Building2, FileText, PlusCircle } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAuth } from '../../contexts/AuthContext';

export default function B2bPortalPage() {
    const { user } = useAuth();
    const [accounts, setAccounts] = useState([]);
    const [invoices, setInvoices] = useState([]);
    const [form, setForm] = useState({
        company_name: '',
        contact_person: '',
        contact_phone: '',
        contact_email: '',
        payment_terms_days: 15,
    });
    const [msg, setMsg] = useState('');

    const load = () => {
        if (!user) return;
        featuresApi.getB2bAccounts().then((res) => {
            const list = res?.data || [];
            setAccounts(list);
            if (list[0]) {
                featuresApi.getB2bInvoices(list[0].id).then((inv) => setInvoices(inv?.data || []));
            }
        }).catch(() => {});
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

    return (
        <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="rounded-2xl bg-[#0F5132] p-6 text-white sm:p-8">
                <h1 className="flex items-center gap-2 text-2xl font-extrabold sm:text-3xl">
                    <Building2 className="h-6 w-6 text-[#FDE68A]" />
                    بوابة سكن الشركات B2B
                </h1>
                <p className="mt-1 text-sm text-emerald-100">
                    سكن موظفين وفرق مشاريع بنظام أسبوعي أو شهري (3–12 شهر) مع فاتورة شهرية موحدة.
                </p>
            </div>

            {msg && <div className="mt-4 rounded-xl bg-[#E8F5EE] px-4 py-3 text-sm font-bold text-[#0F5132]">{msg}</div>}

            {!user ? (
                <div className="mt-6 rounded-2xl border border-[#E5E7EB] bg-white p-8 text-center text-sm font-bold">
                    سجل الدخول لإدارة حساب شركتك وفواتيرها.
                </div>
            ) : (
                <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 lg:col-span-5">
                        <h2 className="flex items-center gap-2 text-lg font-extrabold">
                            <PlusCircle className="h-5 w-5 text-[#0F5132]" />
                            تسجيل حساب شركة
                        </h2>
                        <form onSubmit={handleRegister} className="mt-4 space-y-3">
                            <input type="text" required placeholder="اسم الشركة" value={form.company_name} onChange={(e) => setForm({ ...form, company_name: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                            <input type="text" required placeholder="اسم المسؤول" value={form.contact_person} onChange={(e) => setForm({ ...form, contact_person: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                            <input type="tel" required placeholder="رقم الهاتف" value={form.contact_phone} onChange={(e) => setForm({ ...form, contact_phone: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                            <input type="email" required placeholder="البريد الإلكتروني للشركة" value={form.contact_email} onChange={(e) => setForm({ ...form, contact_email: e.target.value })} className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                            <button type="submit" className="w-full rounded-xl bg-[#0F5132] py-2.5 text-sm font-bold text-white hover:bg-[#0B3E26]">
                                تسجيل الشركة
                            </button>
                        </form>
                    </div>

                    <div className="space-y-4 lg:col-span-7">
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">شركاتي المسجلة ({accounts.length})</h2>
                            <div className="mt-3 space-y-2">
                                {accounts.map((acc) => (
                                    <div key={acc.id} className="flex items-center justify-between rounded-xl bg-[#FAF9F6] p-3 text-sm">
                                        <div>
                                            <p className="font-bold">{acc.company_name}</p>
                                            <p className="text-xs text-zinc-500">{acc.contact_email}</p>
                                        </div>
                                        <span className="rounded-lg bg-[#E8F5EE] px-2.5 py-1 text-xs font-bold text-[#0F5132]">{acc.status}</span>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="flex items-center gap-2 text-lg font-extrabold">
                                <FileText className="h-5 w-5 text-[#D97706]" />
                                الفواتير الشهرية الموحدة
                            </h2>
                            <div className="mt-3 space-y-2">
                                {invoices.length === 0 ? (
                                    <p className="text-xs text-zinc-500">لا توجد فواتير صادرة حالياً.</p>
                                ) : (
                                    invoices.map((inv) => (
                                        <div key={inv.id} className="flex items-center justify-between rounded-xl border border-zinc-100 p-3 text-sm">
                                            <div>
                                                <p className="font-bold tabular-nums">{inv.invoice_number}</p>
                                                <p className="text-xs text-zinc-500">الاستحقاق: {inv.due_date}</p>
                                            </div>
                                            <div className="text-end">
                                                <p className="font-extrabold text-[#0F5132] tabular-nums">{Number(inv.total_amount).toLocaleString('ar-EG')} ج.م</p>
                                                <span className="text-xs text-zinc-500">{inv.status}</span>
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
