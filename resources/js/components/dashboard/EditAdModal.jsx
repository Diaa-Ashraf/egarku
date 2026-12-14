import React, { useEffect, useState } from 'react';
import { motion, useReducedMotion } from 'motion/react';
import { Save, X } from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';

export default function EditAdModal({ ad, onClose, onSaved }) {
    const reduceMotion = useReducedMotion();
    const [form, setForm] = useState({
        title: ad?.title || '',
        description: ad?.description || '',
        price: ad?.price ?? '',
        price_unit: ad?.price_unit || 'monthly',
        bedrooms_count: ad?.bedrooms_count ?? '',
        bathrooms_count: ad?.bathrooms_count ?? '',
        area_sqm: ad?.area_sqm ?? '',
        is_furnished: Boolean(ad?.is_furnished),
        is_for_students: Boolean(ad?.is_for_students),
        is_for_expats: Boolean(ad?.is_for_expats),
        is_b2b_ready: Boolean(ad?.is_b2b_ready),
        virtual_tour_url: ad?.virtual_tour_url || '',
    });
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        const onKeyDown = (e) => {
            if (e.key === 'Escape') onClose();
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [onClose]);

    const handleSubmit = async (e) => {
        e.preventDefault();
        const trimmedTour = form.virtual_tour_url.trim();
        if (trimmedTour && !trimmedTour.startsWith('https://')) {
            setError('رابط الجولة الافتراضية يجب أن يبدأ بـ https:// ويكون صحيحاً.');
            return;
        }
        setSaving(true);
        setError('');
        try {
            const payload = {
                title: form.title.trim(),
                price: Number(form.price),
                price_unit: form.price_unit,
                is_furnished: Boolean(form.is_furnished),
                is_for_students: Boolean(form.is_for_students),
                is_for_expats: Boolean(form.is_for_expats),
                is_b2b_ready: Boolean(form.is_b2b_ready),
            };
            if (form.description.trim()) payload.description = form.description.trim();
            if (form.bedrooms_count !== '') payload.bedrooms_count = Number(form.bedrooms_count);
            if (form.bathrooms_count !== '') payload.bathrooms_count = Number(form.bathrooms_count);
            if (form.area_sqm !== '') payload.area_sqm = Number(form.area_sqm);
            payload.virtual_tour_url = form.virtual_tour_url.trim() || null;

            const res = await adsApi.update(ad.id, payload);
            onSaved(res?.data || { ...ad, ...payload }, res?.message);
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setError(firstErr || err?.response?.data?.message || 'تعذر حفظ تعديلات الإعلان.');
        } finally {
            setSaving(false);
        }
    };

    return (
        <motion.div
            role="dialog"
            aria-modal="true"
            aria-label="تعديل الإعلان"
            initial={reduceMotion ? false : { opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={reduceMotion ? undefined : { opacity: 0 }}
            onClick={onClose}
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        >
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                exit={reduceMotion ? undefined : { opacity: 0, y: 8 }}
                transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                onClick={(e) => e.stopPropagation()}
                className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-5 shadow-xl sm:p-6"
            >
                <div className="flex items-center justify-between border-b border-zinc-100 pb-3">
                    <h3 className="text-base font-extrabold text-[#19326A]">تعديل بيانات الإعلان</h3>
                    <button
                        type="button"
                        aria-label="إغلاق"
                        onClick={onClose}
                        className="rounded-lg p-2.5 text-zinc-500 transition hover:bg-zinc-100"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                {error && (
                    <div className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">
                        {error}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="mt-4 space-y-3.5">
                    <div>
                        <label htmlFor="edit-ad-title" className="mb-1 block text-xs font-bold text-zinc-700">
                            عنوان الإعلان
                        </label>
                        <input
                            id="edit-ad-title"
                            type="text"
                            required
                            value={form.title}
                            onChange={(e) => setForm({ ...form, title: e.target.value })}
                            className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                        />
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label htmlFor="edit-ad-price" className="mb-1 block text-xs font-bold text-zinc-700">
                                السعر (ج.م)
                            </label>
                            <input
                                id="edit-ad-price"
                                type="number"
                                min="0"
                                required
                                value={form.price}
                                onChange={(e) => setForm({ ...form, price: e.target.value })}
                                className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                            />
                        </div>
                        <div>
                            <label htmlFor="edit-ad-unit" className="mb-1 block text-xs font-bold text-zinc-700">
                                نظام الإيجار
                            </label>
                            <select
                                id="edit-ad-unit"
                                value={form.price_unit}
                                onChange={(e) => setForm({ ...form, price_unit: e.target.value })}
                                className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-bold outline-none focus:border-[#19326A]"
                            >
                                <option value="daily">يومي</option>
                                <option value="weekly">أسبوعي</option>
                                <option value="monthly">شهري</option>
                                <option value="yearly">سنوي</option>
                            </select>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                        <div>
                            <label htmlFor="edit-ad-beds" className="mb-1 block text-xs font-bold text-zinc-700">
                                الغرف
                            </label>
                            <input
                                id="edit-ad-beds"
                                type="number"
                                min="0"
                                step="1"
                                value={form.bedrooms_count}
                                onChange={(e) => setForm({ ...form, bedrooms_count: e.target.value })}
                                className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                            />
                        </div>
                        <div>
                            <label htmlFor="edit-ad-baths" className="mb-1 block text-xs font-bold text-zinc-700">
                                الحمامات
                            </label>
                            <input
                                id="edit-ad-baths"
                                type="number"
                                min="0"
                                step="1"
                                value={form.bathrooms_count}
                                onChange={(e) => setForm({ ...form, bathrooms_count: e.target.value })}
                                className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                            />
                        </div>
                        <div>
                            <label htmlFor="edit-ad-area" className="mb-1 block text-xs font-bold text-zinc-700">
                                المساحة (م²)
                            </label>
                            <input
                                id="edit-ad-area"
                                type="number"
                                min="1"
                                step="1"
                                value={form.area_sqm}
                                onChange={(e) => setForm({ ...form, area_sqm: e.target.value })}
                                className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                            />
                        </div>
                    </div>

                    <div>
                        <label htmlFor="edit-ad-desc" className="mb-1 block text-xs font-bold text-zinc-700">
                            الوصف (اختياري)
                        </label>
                        <textarea
                            id="edit-ad-desc"
                            rows={3}
                            value={form.description}
                            onChange={(e) => setForm({ ...form, description: e.target.value })}
                            placeholder="أضف أو حدّث وصف الوحدة..."
                            className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-sm outline-none focus:border-[#19326A]"
                        />
                    </div>

                    <div>
                        <label htmlFor="edit-ad-virtual-tour" className="mb-1 block text-xs font-bold text-zinc-700">
                            رابط الجولة الافتراضية 360° (اختياري)
                        </label>
                        <input
                            id="edit-ad-virtual-tour"
                            type="url"
                            dir="ltr"
                            value={form.virtual_tour_url}
                            onChange={(e) => setForm({ ...form, virtual_tour_url: e.target.value })}
                            placeholder="https://my.matterport.com/show/..."
                            className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm outline-none focus:border-[#19326A]"
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-2 text-xs font-bold text-zinc-700">
                        {[
                            ['is_furnished', 'مفروش بالكامل'],
                            ['is_for_students', 'مناسب للطلبة'],
                            ['is_for_expats', 'مناسب للمغتربين'],
                            ['is_b2b_ready', 'جاهز للشركات B2B'],
                        ].map(([key, label]) => (
                            <label key={key} className="flex cursor-pointer items-center gap-2 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-2">
                                <input
                                    type="checkbox"
                                    checked={form[key]}
                                    onChange={(e) => setForm({ ...form, [key]: e.target.checked })}
                                    className="h-4 w-4 accent-[#19326A]"
                                />
                                <span>{label}</span>
                            </label>
                        ))}
                    </div>

                    <div className="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className="h-10 rounded-xl border border-[#E5E7EB] px-4 text-xs font-bold text-zinc-700"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            disabled={saving}
                            className="inline-flex h-10 items-center gap-1.5 rounded-xl bg-[#19326A] px-5 text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                        >
                            <Save className="h-4 w-4" />
                            <span>{saving ? 'جاري الحفظ...' : 'حفظ التعديلات'}</span>
                        </button>
                    </div>
                </form>
            </motion.div>
        </motion.div>
    );
}
