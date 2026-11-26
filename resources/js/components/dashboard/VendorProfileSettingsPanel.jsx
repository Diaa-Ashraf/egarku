import React, { useEffect, useState } from 'react';
import { CheckCircle2, Save, Store } from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';
import { useAuth } from '../../contexts/AuthContext';

export default function VendorProfileSettingsPanel() {
    const { user, refreshMe } = useAuth();
    const vp = user?.vendor_profile || {};

    const [form, setForm] = useState({
        display_name: vp.display_name || '',
        company_name: vp.company_name || '',
        work_phone: vp.work_phone || '',
        whatsapp: vp.whatsapp || '',
        website: vp.website || '',
        bio: vp.bio || '',
    });
    const [saving, setSaving] = useState(false);
    const [feedback, setFeedback] = useState('');
    const [error, setError] = useState('');

    useEffect(() => {
        const current = user?.vendor_profile;
        if (!current) return;
        setForm({
            display_name: current.display_name || '',
            company_name: current.company_name || '',
            work_phone: current.work_phone || '',
            whatsapp: current.whatsapp || '',
            website: current.website || '',
            bio: current.bio || '',
        });
    }, [user]);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setSaving(true);
        setFeedback('');
        setError('');
        try {
            await dashboardApi.updateVendorProfile({
                display_name: form.display_name.trim(),
                company_name: form.company_name.trim() || null,
                work_phone: form.work_phone.trim() || null,
                whatsapp: form.whatsapp.trim() || null,
                website: form.website.trim() || null,
                bio: form.bio.trim() || null,
            });
            await refreshMe();
            setFeedback('تم تحديث بيانات ملف المعلن بنجاح.');
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setError(firstErr || err?.response?.data?.message || 'تعذر تحديث بيانات ملف المعلن.');
        } finally {
            setSaving(false);
        }
    };

    return (
        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#19326A]">
                <Store className="h-5 w-5 text-[#E68A2E]" />
                <span>إعدادات ملف المعلن</span>
            </h2>
            <p className="mt-1 text-xs text-zinc-500">
                تظهر هذه البيانات في صفحتك العامة وعلى جميع إعلاناتك للمستأجرين.
            </p>

            {feedback && (
                <div role="status" aria-live="polite" className="mt-4 flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-700">
                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                    <span>{feedback}</span>
                </div>
            )}

            {error && (
                <div role="alert" className="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-bold text-rose-700">
                    {error}
                </div>
            )}

            <form onSubmit={handleSubmit} className="mt-5 space-y-4">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label htmlFor="vp-display-name" className="mb-1 block text-xs font-bold text-zinc-700">
                            الاسم التجاري / اسم المعلن
                        </label>
                        <input
                            id="vp-display-name"
                            type="text"
                            required
                            maxLength={100}
                            value={form.display_name}
                            onChange={(e) => setForm({ ...form, display_name: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                        />
                    </div>
                    <div>
                        <label htmlFor="vp-company-name" className="mb-1 block text-xs font-bold text-zinc-700">
                            اسم الشركة (اختياري)
                        </label>
                        <input
                            id="vp-company-name"
                            type="text"
                            maxLength={100}
                            value={form.company_name}
                            onChange={(e) => setForm({ ...form, company_name: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                        />
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label htmlFor="vp-work-phone" className="mb-1 block text-xs font-bold text-zinc-700">
                            هاتف العمل للتواصل
                        </label>
                        <input
                            id="vp-work-phone"
                            type="tel"
                            dir="ltr"
                            maxLength={20}
                            value={form.work_phone}
                            onChange={(e) => setForm({ ...form, work_phone: e.target.value })}
                            placeholder="01012345678"
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                        />
                    </div>
                    <div>
                        <label htmlFor="vp-whatsapp" className="mb-1 block text-xs font-bold text-zinc-700">
                            رقم الواتساب
                        </label>
                        <input
                            id="vp-whatsapp"
                            type="tel"
                            dir="ltr"
                            maxLength={20}
                            value={form.whatsapp}
                            onChange={(e) => setForm({ ...form, whatsapp: e.target.value })}
                            placeholder="01012345678"
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                        />
                    </div>
                </div>

                <div>
                    <label htmlFor="vp-website" className="mb-1 block text-xs font-bold text-zinc-700">
                        الموقع الإلكتروني (اختياري)
                    </label>
                    <input
                        id="vp-website"
                        type="url"
                        dir="ltr"
                        value={form.website}
                        onChange={(e) => setForm({ ...form, website: e.target.value })}
                        placeholder="https://example.com"
                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                    />
                </div>

                <div>
                    <label htmlFor="vp-bio" className="mb-1 block text-xs font-bold text-zinc-700">
                        نبذة تعريفية عنك أو عن المكتب
                    </label>
                    <textarea
                        id="vp-bio"
                        rows={4}
                        maxLength={1000}
                        value={form.bio}
                        onChange={(e) => setForm({ ...form, bio: e.target.value })}
                        placeholder="اكتب نبذة مختصرة عن خبرتك والوحدات التي تقدمها..."
                        className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3.5 text-sm outline-none focus:border-[#19326A]"
                    />
                </div>

                <button
                    type="submit"
                    disabled={saving}
                    className="inline-flex h-11 items-center gap-2 rounded-xl bg-[#19326A] px-6 text-sm font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                >
                    <Save className="h-4 w-4" />
                    <span>{saving ? 'جاري الحفظ...' : 'حفظ بيانات المعلن'}</span>
                </button>
            </form>
        </div>
    );
}
