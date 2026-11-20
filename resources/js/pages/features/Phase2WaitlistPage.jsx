import React, { useState } from 'react';
import { Clock, ShieldCheck } from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';

export default function Phase2WaitlistPage() {
    const { features } = useAppConfig();
    const [selectedKey, setSelectedKey] = useState('guaranteed_rent');
    const [form, setForm] = useState({ name: '', phone: '', email: '' });
    const [msg, setMsg] = useState('');

    const phase2List = Object.values(features).filter((f) => Number(f.phase) === 2);

    const handleJoin = async (e) => {
        e.preventDefault();
        try {
            await publicApi.joinWaitlist({ feature_key: selectedKey, ...form });
            setMsg('تم تسجيلك في قائمة الانتظار بنجاح! سنبلغك فور التفعيل.');
            setForm({ name: '', phone: '', email: '' });
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر التسجيل.');
        }
    };

    return (
        <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="rounded-2xl bg-[#0F5132] p-6 text-white sm:p-8">
                <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-bold text-[#FDE68A]">
                    <Clock className="h-3.5 w-3.5" />
                    المرحلة الثانية من إيجاركو
                </span>
                <h1 className="mt-2 text-2xl font-extrabold sm:text-3xl">منتجات قادمة قريباً</h1>
                <p className="mt-1 text-sm text-emerald-100">سجل اهتمامك الآن لتحصل على أولوية التفعيل فور الإطلاق.</p>
            </div>

            <div className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                {phase2List.map((item) => (
                    <div
                        key={item.key}
                        onClick={() => setSelectedKey(item.key)}
                        className={`cursor-pointer rounded-2xl border p-5 transition ${
                            selectedKey === item.key
                                ? 'border-[#0F5132] bg-[#E8F5EE]/50 shadow-sm'
                                : 'border-[#E5E7EB] bg-white hover:border-[#0F5132]'
                        }`}
                    >
                        <div className="flex items-center justify-between">
                            <ShieldCheck className="h-5 w-5 text-[#D97706]" />
                            <span className="rounded-full bg-[#FEF3C7] px-2.5 py-0.5 text-xs font-bold text-[#B45309]">
                                {item.status}
                            </span>
                        </div>
                        <h3 className="mt-3 text-base font-extrabold text-[#18181B]">{item.name_ar}</h3>
                        <p className="mt-1.5 text-xs leading-relaxed text-zinc-600">{item.description_ar}</p>
                    </div>
                ))}
            </div>

            <form onSubmit={handleJoin} className="mx-auto mt-8 max-w-lg space-y-3 rounded-2xl border border-[#E5E7EB] bg-white p-6">
                <h2 className="text-lg font-extrabold">انضم لقائمة الانتظار ({features[selectedKey]?.name_ar || selectedKey})</h2>
                {msg && <div className="rounded-xl bg-[#E8F5EE] px-3 py-2 text-xs font-bold text-[#0F5132]">{msg}</div>}
                <input type="text" required placeholder="الاسم" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                <input type="tel" required placeholder="رقم الهاتف" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                <input type="email" placeholder="البريد الإلكتروني (اختياري)" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                <button type="submit" className="w-full rounded-xl bg-[#0F5132] py-2.5 text-sm font-bold text-white hover:bg-[#0B3E26]">
                    تسجيل في قائمة الانتظار
                </button>
            </form>
        </div>
    );
}
