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
        finishing_type: ad?.finishing_type || '',
        is_furnished: Boolean(ad?.is_furnished),
        is_for_students: Boolean(ad?.is_for_students),
        is_for_expats: Boolean(ad?.is_for_expats),
        is_b2b_ready: Boolean(ad?.is_b2b_ready),
        is_room_rental: ad?.room_listing !== undefined ? Boolean(ad.room_listing?.is_active) : Boolean(ad?.is_room_rental),
        room_type: ad?.room_listing?.room_type || ad?.room_type || 'private_room',
        room_monthly_rent: ad?.room_listing?.monthly_rent ?? ad?.room_monthly_rent ?? '',
        bed_count: ad?.room_listing?.bed_count ?? ad?.bed_count ?? 1,
        gender_preference: ad?.room_listing?.gender_preference || ad?.gender_preference || 'any',
        utilities_included: ad?.room_listing !== undefined
            ? Boolean(ad.room_listing?.utilities_included ?? true)
            : Boolean(ad?.utilities_included ?? true),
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
        if (String(form.title || '').trim().length < 5) {
            setError('يرجى كتابة عنوان واضح للإعلان (5 أحرف على الأقل).');
            return;
        }
        if (!(Number(form.price) > 0)) {
            setError('يرجى إدخال سعر صحيح أكبر من صفر.');
            return;
        }
        if (form.area_sqm !== '' && Number(form.area_sqm) < 1) {
            setError('المساحة يجب أن تكون 1 متر مربع على الأقل.');
            return;
        }
        if (form.is_room_rental && form.room_monthly_rent !== '' && !(Number(form.room_monthly_rent) > 0)) {
            setError('سعر الغرفة الشهري يجب أن يكون أكبر من صفر.');
            return;
        }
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
                finishing_type: form.finishing_type || null,
                is_furnished: Boolean(form.is_furnished)
                    || ['furnished', 'furnished_modern', 'furnished_classic'].includes(form.finishing_type),
                is_for_students: Boolean(form.is_for_students),
                is_for_expats: Boolean(form.is_for_expats),
                is_b2b_ready: Boolean(form.is_b2b_ready),
                is_room_rental: Boolean(form.is_room_rental),
                ...(form.is_room_rental
                    ? {
                          room_type: form.room_type,
                          ...(form.room_monthly_rent !== '' ? { room_monthly_rent: Number(form.room_monthly_rent) } : {}),
                          bed_count: Number(form.bed_count || 1),
                          gender_preference: form.gender_preference,
                          utilities_included: Boolean(form.utilities_included),
                      }
                    : {}),
            };
            if (form.description.trim()) payload.description = form.description.trim();
            if (form.bedrooms_count !== '') payload.bedrooms_count = Number(form.bedrooms_count);
            if (form.bathrooms_count !== '') payload.bathrooms_count = Number(form.bathrooms_count);
            if (form.area_sqm !== '') payload.area_sqm = Number(form.area_sqm);
            payload.virtual_tour_url = form.virtual_tour_url.trim() || null;

            const res = await adsApi.update(ad.id, payload);
            const serverAd = res?.data;
            const merged = serverAd
                ? {
                      ...serverAd,
                      is_room_rental:
                          serverAd.room_listing !== undefined
                              ? Boolean(serverAd.room_listing?.is_active)
                              : payload.is_room_rental,
                      room_type: serverAd.room_listing?.room_type || payload.room_type || ad?.room_type,
                      room_monthly_rent:
                          serverAd.room_listing?.monthly_rent ?? payload.room_monthly_rent ?? ad?.room_monthly_rent,
                      bed_count: serverAd.room_listing?.bed_count ?? payload.bed_count ?? ad?.bed_count,
                      gender_preference:
                          serverAd.room_listing?.gender_preference || payload.gender_preference || ad?.gender_preference,
                      utilities_included:
                          serverAd.room_listing !== undefined
                              ? Boolean(serverAd.room_listing?.utilities_included ?? true)
                              : (payload.utilities_included ?? ad?.utilities_included),
                  }
                : { ...ad, ...payload };
            onSaved(merged, res?.message);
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
                    <div role="alert" className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">
                        {error}
                    </div>
                )}

                <form onSubmit={handleSubmit} noValidate className="mt-4 space-y-3.5">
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

                    <div>
                        <label htmlFor="edit-ad-finishing" className="mb-1 block text-xs font-bold text-zinc-700">
                            التشطيب (اختياري)
                        </label>
                        <select
                            id="edit-ad-finishing"
                            value={form.finishing_type}
                            onChange={(e) => {
                                const nextFinishing = e.target.value;
                                const impliesFurnished = ['furnished', 'furnished_modern', 'furnished_classic'].includes(nextFinishing);
                                setForm({
                                    ...form,
                                    finishing_type: nextFinishing,
                                    ...(impliesFurnished ? { is_furnished: true } : {}),
                                });
                            }}
                            className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-bold outline-none focus:border-[#19326A]"
                        >
                            <option value="">غير محدد</option>
                            <option value="super_lux">سوبر لوكس</option>
                            <option value="lux">لوكس</option>
                            <option value="semi_finished">نصف تشطيب</option>
                            <option value="core_shell">على الطوب الأحمر</option>
                            <option value="furnished">مفروش بالكامل</option>
                            <option value="furnished_modern">مفروش مودرن</option>
                            <option value="furnished_classic">مفروش كلاسيك</option>
                        </select>
                    </div>

                    <div className="grid grid-cols-2 gap-2 text-xs font-bold text-zinc-700">
                        {[
                            ['is_furnished', 'الوحدة مفروشة'],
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

                    <div className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3.5 space-y-3">
                        <label className="flex cursor-pointer items-center gap-2 text-xs font-extrabold text-[#19326A]">
                            <input
                                type="checkbox"
                                checked={form.is_room_rental}
                                onChange={(e) => setForm({ ...form, is_room_rental: e.target.checked })}
                                className="h-4 w-4 accent-[#19326A]"
                            />
                            <span>نشر كإيجار بالغرفة (يظهر في سوق الغرف)</span>
                        </label>
                        {form.is_room_rental && (
                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div>
                                    <label htmlFor="edit-room-type" className="mb-1 block text-[11px] font-bold text-zinc-600">
                                        نوع الغرفة
                                    </label>
                                    <select
                                        id="edit-room-type"
                                        value={form.room_type}
                                        onChange={(e) => setForm({ ...form, room_type: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-2.5 text-xs font-bold"
                                    >
                                        <option value="private_room">غرفة خاصة</option>
                                        <option value="shared_room">غرفة مشتركة</option>
                                        <option value="master_suite">غرفة ماستر بحمام خاص</option>
                                        <option value="studio_partition">بارتشن / استوديو مقسم</option>
                                    </select>
                                </div>
                                <div>
                                    <label htmlFor="edit-room-beds" className="mb-1 block text-[11px] font-bold text-zinc-600">
                                        عدد الأسرّة
                                    </label>
                                    <input
                                        id="edit-room-beds"
                                        type="number"
                                        min="1"
                                        max="10"
                                        value={form.bed_count}
                                        onChange={(e) => setForm({ ...form, bed_count: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-2.5 text-xs font-bold"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="edit-room-rent" className="mb-1 block text-[11px] font-bold text-zinc-600">
                                        سعر الغرفة الشهري (اختياري)
                                    </label>
                                    <input
                                        id="edit-room-rent"
                                        type="number"
                                        min="1"
                                        placeholder="سعر الغرفة/السرير"
                                        value={form.room_monthly_rent}
                                        onChange={(e) => setForm({ ...form, room_monthly_rent: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-2.5 text-xs font-bold"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="edit-room-gender" className="mb-1 block text-[11px] font-bold text-zinc-600">
                                        تفضيل السكن
                                    </label>
                                    <select
                                        id="edit-room-gender"
                                        value={form.gender_preference}
                                        onChange={(e) => setForm({ ...form, gender_preference: e.target.value })}
                                        className="h-10 w-full rounded-xl border border-[#E5E7EB] bg-white px-2.5 text-xs font-bold"
                                    >
                                        <option value="any">مناسب للجميع</option>
                                        <option value="male_only">شباب فقط</option>
                                        <option value="female_only">بنات فقط</option>
                                    </select>
                                </div>
                                <label className="flex cursor-pointer items-center gap-2 self-end rounded-xl border border-[#E5E7EB] bg-white px-3 py-2.5 text-xs font-bold text-zinc-700">
                                    <input
                                        type="checkbox"
                                        checked={form.utilities_included}
                                        onChange={(e) => setForm({ ...form, utilities_included: e.target.checked })}
                                        className="h-4 w-4 accent-[#19326A]"
                                    />
                                    <span>شامل المرافق والإنترنت</span>
                                </label>
                            </div>
                        )}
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
