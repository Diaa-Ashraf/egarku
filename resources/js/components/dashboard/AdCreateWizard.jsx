import React, { useEffect, useState } from 'react';
import { CheckCircle2, ChevronLeft, ChevronRight, Upload } from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';

export default function AdCreateWizard({ onCreated }) {
    const { marketplaces, cities } = useAppConfig();
    const [step, setStep] = useState(1);
    const [areas, setAreas] = useState([]);
    const [categories, setCategories] = useState([]);
    const [images, setImages] = useState([]);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState('');

    const [form, setForm] = useState({
        marketplace_id: '',
        category_id: '',
        city_id: '',
        area_id: '',
        title: '',
        description: '',
        price: '',
        price_unit: 'monthly',
        rooms_count: '',
        finishing_type: '',
        is_for_students: false,
        is_for_expats: false,
        pets_allowed: false,
        has_parking: false,
    });

    useEffect(() => {
        if (!form.marketplace_id) {
            setCategories([]);
            return;
        }
        const mp = marketplaces.find((m) => String(m.id) === String(form.marketplace_id));
        if (mp?.slug) {
            publicApi.getMarketplace(mp.slug).then((r) => setCategories(r?.data?.categories || [])).catch(() => {});
        }
    }, [form.marketplace_id, marketplaces]);

    useEffect(() => {
        if (!form.city_id) {
            setAreas([]);
            return;
        }
        publicApi.getAreas(form.city_id).then((r) => setAreas(r?.data || [])).catch(() => {});
    }, [form.city_id]);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setSubmitting(true);
        try {
            const fd = new FormData();
            Object.entries(form).forEach(([k, v]) => {
                if (v !== '' && v !== null) {
                    fd.append(k, typeof v === 'boolean' ? (v ? '1' : '0') : v);
                }
            });
            Array.from(images).forEach((file) => fd.append('images[]', file));
            const res = await adsApi.store(fd);
            if (onCreated) onCreated(res?.data);
        } catch (err) {
            setError(err?.response?.data?.message || 'تأكد من استكمال كافة البيانات المطلوبة.');
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
            <div className="mb-6 flex items-center justify-between border-b border-zinc-100 pb-4">
                <div>
                    <h2 className="text-lg font-extrabold text-[#18181B]">إضافة إعلان جديد</h2>
                    <p className="text-xs text-zinc-500">خطوة {step} من 4</p>
                </div>
                <div className="flex gap-1.5">
                    {[1, 2, 3, 4].map((n) => (
                        <span
                            key={n}
                            className={`h-2 w-8 rounded-full ${step >= n ? 'bg-[#0F5132]' : 'bg-zinc-200'}`}
                        />
                    ))}
                </div>
            </div>

            {error && <div className="mb-4 rounded-xl bg-rose-50 px-4 py-2.5 text-xs font-bold text-rose-700">{error}</div>}

            <form onSubmit={handleSubmit} className="space-y-4">
                {step === 1 && (
                    <div className="space-y-3">
                        <select
                            required
                            value={form.marketplace_id}
                            onChange={(e) => setForm({ ...form, marketplace_id: e.target.value, category_id: '' })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm font-semibold"
                        >
                            <option value="">اختر السوق (عقارات، غرف، سيارات، أتيليهات...)</option>
                            {marketplaces.map((m) => (
                                <option key={m.id} value={m.id}>{m.name}</option>
                            ))}
                        </select>

                        {categories.length > 0 && (
                            <select
                                required
                                value={form.category_id}
                                onChange={(e) => setForm({ ...form, category_id: e.target.value })}
                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm font-semibold"
                            >
                                <option value="">اختر الفئة الفرعية</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                        )}

                        <input
                            type="text"
                            required
                            placeholder="عنوان الإعلان"
                            value={form.title}
                            onChange={(e) => setForm({ ...form, title: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3.5 text-sm"
                        />

                        <div className="grid grid-cols-2 gap-3">
                            <input
                                type="number"
                                required
                                placeholder="السعر (ج.م)"
                                value={form.price}
                                onChange={(e) => setForm({ ...form, price: e.target.value })}
                                className="h-11 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3.5 text-sm"
                            />
                            <select
                                value={form.price_unit}
                                onChange={(e) => setForm({ ...form, price_unit: e.target.value })}
                                className="h-11 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm font-semibold"
                            >
                                <option value="daily">يومي</option>
                                <option value="weekly">أسبوعي</option>
                                <option value="monthly">شهري</option>
                                <option value="yearly">سنوي</option>
                            </select>
                        </div>
                    </div>
                )}

                {step === 2 && (
                    <div className="space-y-3">
                        <select
                            required
                            value={form.city_id}
                            onChange={(e) => setForm({ ...form, city_id: e.target.value, area_id: '' })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm font-semibold"
                        >
                            <option value="">اختر المدينة</option>
                            {cities.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>
                        <select
                            required
                            value={form.area_id}
                            onChange={(e) => setForm({ ...form, area_id: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm font-semibold"
                        >
                            <option value="">اختر المنطقة</option>
                            {areas.map((a) => (
                                <option key={a.id} value={a.id}>{a.name}</option>
                            ))}
                        </select>
                    </div>
                )}

                {step === 3 && (
                    <div className="space-y-3">
                        <textarea
                            rows={4}
                            required
                            placeholder="اكتب وصفاً تفصيلياً للإعلان..."
                            value={form.description}
                            onChange={(e) => setForm({ ...form, description: e.target.value })}
                            className="w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] p-3.5 text-sm"
                        />
                        <div className="grid grid-cols-2 gap-3">
                            <input
                                type="number"
                                placeholder="عدد الغرف (اختياري)"
                                value={form.rooms_count}
                                onChange={(e) => setForm({ ...form, rooms_count: e.target.value })}
                                className="h-11 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm"
                            />
                            <select
                                value={form.finishing_type}
                                onChange={(e) => setForm({ ...form, finishing_type: e.target.value })}
                                className="h-11 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm"
                            >
                                <option value="">التشطيب (اختياري)</option>
                                <option value="super_lux">سوبر لوكس</option>
                                <option value="lux">لوكس</option>
                                <option value="semi_finished">نصف تشطيب</option>
                            </select>
                        </div>
                        <div className="flex flex-wrap gap-4 pt-2 text-xs font-bold">
                            <label className="flex items-center gap-1.5">
                                <input type="checkbox" checked={form.pets_allowed} onChange={(e) => setForm({ ...form, pets_allowed: e.target.checked })} />
                                مسموح بالحيوانات
                            </label>
                            <label className="flex items-center gap-1.5">
                                <input type="checkbox" checked={form.has_parking} onChange={(e) => setForm({ ...form, has_parking: e.target.checked })} />
                                موقف سيارة
                            </label>
                            <label className="flex items-center gap-1.5">
                                <input type="checkbox" checked={form.is_for_students} onChange={(e) => setForm({ ...form, is_for_students: e.target.checked })} />
                                مناسب للطلبة
                            </label>
                        </div>
                    </div>
                )}

                {step === 4 && (
                    <div className="space-y-3">
                        <label className="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-[#0F5132]/40 bg-[#E8F5EE]/40 p-8 text-center">
                            <Upload className="h-8 w-8 text-[#0F5132]" />
                            <span className="mt-2 text-sm font-bold text-[#0F5132]">اختر صور الإعلان</span>
                            <span className="mt-1 text-xs text-zinc-500">تم اختيار {images.length} صورة</span>
                            <input
                                type="file"
                                multiple
                                accept="image/*"
                                className="hidden"
                                onChange={(e) => setImages(e.target.files)}
                            />
                        </label>
                    </div>
                )}

                <div className="flex items-center justify-between pt-4">
                    {step > 1 ? (
                        <button
                            type="button"
                            onClick={() => setStep((s) => s - 1)}
                            className="inline-flex items-center gap-1 rounded-xl border border-[#E5E7EB] px-4 py-2 text-sm font-bold"
                        >
                            <ChevronRight className="h-4 w-4" />
                            السابق
                        </button>
                    ) : <span />}

                    {step < 4 ? (
                        <button
                            type="button"
                            onClick={() => setStep((s) => s + 1)}
                            className="inline-flex items-center gap-1 rounded-xl bg-[#0F5132] px-5 py-2 text-sm font-bold text-white"
                        >
                            التالي
                            <ChevronLeft className="h-4 w-4" />
                        </button>
                    ) : (
                        <button
                            type="submit"
                            disabled={submitting}
                            className="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-6 py-2.5 text-sm font-bold text-white"
                        >
                            <CheckCircle2 className="h-4 w-4" />
                            {submitting ? 'جاري النشر...' : 'نشر الإعلان'}
                        </button>
                    )}
                </div>
            </form>
        </div>
    );
}
