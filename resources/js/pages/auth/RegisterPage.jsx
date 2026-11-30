import React, { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    CheckCircle2,
    Eye,
    EyeOff,
    Lock,
    Mail,
    MapPin,
    Phone,
    Search,
    Store,
    User,
    UserPlus,
} from 'lucide-react';
import { useAppConfig } from '../../contexts/AppContext';
import { useAuth } from '../../contexts/AuthContext';
import { ADVERTISER_ROLES } from '../../constants/advertiserRoles';
import GoogleLoginButton from '../../components/auth/GoogleLoginButton';

export default function RegisterPage() {
    const navigate = useNavigate();
    const { register } = useAuth();
    const { marketplaces, cities, googleOauthEnabled } = useAppConfig();
    const reduceMotion = useReducedMotion();

    const [step, setStep] = useState(1);
    const [accountTypeSelected, setAccountTypeSelected] = useState(null);
    const [form, setForm] = useState({
        is_vendor: false,
        city_id: '',
        is_expat: false,
        marketplace_id: '',
        vendor_type: 'individual',
        advertiser_role: 'owner',
        display_name: '',
        company_name: '',
        whatsapp: '',
        name: '',
        phone: '',
        email: '',
        password: '',
        password_confirmation: '',
    });
    const [showPassword, setShowPassword] = useState(false);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        if (!form.marketplace_id && marketplaces.length > 0) {
            setForm((prev) => ({ ...prev, marketplace_id: String(marketplaces[0].id) }));
        }
    }, [marketplaces, form.marketplace_id]);

    const selectedMarketplace = marketplaces.find((m) => String(m.id) === String(form.marketplace_id));
    const selectedCity = cities.find((c) => String(c.id) === String(form.city_id));
    const selectedRoleObj = ADVERTISER_ROLES.find((r) => r.value === form.advertiser_role);

    const handleNextStep = () => {
        setError('');
        if (!accountTypeSelected) {
            setError('يرجى اختيار نوع الحساب أولاً (باحث عن سكن أو معلن).');
            return;
        }
        if (form.is_vendor) {
            if (!form.marketplace_id) {
                setError('يرجى اختيار السوق الذي تنتمي إليه.');
                return;
            }
            if (!form.advertiser_role) {
                setError('يرجى تحديد صفة المعلن.');
                return;
            }
            if (!form.display_name.trim()) {
                setError('يرجى كتابة الاسم التجاري أو اسم المعلن الظاهر للعملاء.');
                return;
            }
        }
        setStep(2);
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setLoading(true);

        const payload = {
            name: form.name,
            phone: form.phone,
            email: form.email || null,
            password: form.password,
            password_confirmation: form.password_confirmation,
            is_vendor: Boolean(form.is_vendor),
            is_expat: Boolean(form.is_expat),
            city_id: form.city_id ? Number(form.city_id) : null,
        };

        if (form.is_vendor) {
            payload.marketplace_id = Number(form.marketplace_id);
            payload.vendor_type = form.vendor_type;
            payload.advertiser_role = form.advertiser_role;
            payload.display_name = form.display_name.trim();
            payload.whatsapp = form.whatsapp.trim() || null;
            payload.company_name = form.vendor_type === 'company' ? form.company_name.trim() || null : null;
        }

        try {
            const res = await register(payload);
            const registeredUser = res?.data?.user;
            if (registeredUser?.account_type === 'vendor' || form.is_vendor) {
                navigate('/dashboard');
            } else {
                navigate('/');
            }
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setError(firstErr || err?.response?.data?.message || 'تعذر إنشاء الحساب. تأكد من صحة البيانات.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="mx-auto flex min-h-[78vh] max-w-xl items-center px-4 py-10">
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
                className="w-full rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-sm sm:p-8"
            >
                <div className="mb-6 text-center">
                    <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EEF2FA] text-[#19326A]">
                        <UserPlus className="h-6 w-6" />
                    </span>
                    <h1 className="mt-3 text-2xl font-extrabold text-[#18181B]">حساب جديد في إيجاركو</h1>
                    <p className="mt-1 text-sm text-zinc-500">
                        {step === 1
                            ? 'حدد نوع حسابك واهتماماتك لنجهز لك تجربتك المناسبة'
                            : 'أكمل بياناتك الشخصية لإنشاء الحساب'}
                    </p>

                    <div className="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs font-bold">
                        <span
                            className={`rounded-full px-3 py-1 ${
                                step === 1 ? 'bg-[#19326A] text-white' : 'bg-[#EEF2FA] text-[#19326A]'
                            }`}
                        >
                            1. نوع الحساب والفلترة
                        </span>
                        <span className="text-zinc-300">/</span>
                        <span
                            className={`rounded-full px-3 py-1 ${
                                step === 2 ? 'bg-[#19326A] text-white' : 'bg-zinc-100 text-zinc-500'
                            }`}
                        >
                            2. البيانات الشخصية
                        </span>
                    </div>
                </div>

                {error && (
                    <div role="alert" className="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                        {error}
                    </div>
                )}

                {step === 1 ? (
                    <div className="space-y-5">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <button
                                type="button"
                                onClick={() => {
                                    setAccountTypeSelected('seeker');
                                    setForm((prev) => ({ ...prev, is_vendor: false }));
                                }}
                                className={`flex flex-col items-start rounded-2xl border p-4 text-start transition ${
                                    accountTypeSelected === 'seeker'
                                        ? 'border-[#19326A] bg-[#EEF2FA]/60 ring-2 ring-[#19326A]/20'
                                        : 'border-[#E5E7EB] bg-white hover:border-zinc-300'
                                }`}
                            >
                                <div className="flex w-full items-center justify-between">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-[#19326A] shadow-xs">
                                        <Search className="h-5 w-5" />
                                    </span>
                                    {accountTypeSelected === 'seeker' && <CheckCircle2 className="h-5 w-5 text-[#19326A]" />}
                                </div>
                                <span className="mt-3 text-sm font-extrabold text-[#18181B]">فرد / باحث عن سكن</span>
                                <span className="mt-1 text-xs leading-relaxed text-zinc-500">
                                    تصفح الإعلانات، احفظ المفضلة، وتواصل مع المعلنين مباشرة.
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => {
                                    setAccountTypeSelected('vendor');
                                    setForm((prev) => ({ ...prev, is_vendor: true }));
                                }}
                                className={`flex flex-col items-start rounded-2xl border p-4 text-start transition ${
                                    accountTypeSelected === 'vendor'
                                        ? 'border-[#19326A] bg-[#EEF2FA]/60 ring-2 ring-[#19326A]/20'
                                        : 'border-[#E5E7EB] bg-white hover:border-zinc-300'
                                }`}
                            >
                                <div className="flex w-full items-center justify-between">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-[#E68A2E] shadow-xs">
                                        <Store className="h-5 w-5" />
                                    </span>
                                    {accountTypeSelected === 'vendor' && <CheckCircle2 className="h-5 w-5 text-[#19326A]" />}
                                </div>
                                <span className="mt-3 text-sm font-extrabold text-[#18181B]">معلن / مالك / شركة</span>
                                <span className="mt-1 text-xs leading-relaxed text-zinc-500">
                                    انشر وحداتك في السوق المختص وأدر إعلاناتك وطلبات العملاء.
                                </span>
                            </button>
                        </div>

                        {accountTypeSelected && (!form.is_vendor ? (
                            <div className="space-y-4 rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-4">
                                <div>
                                    <label className="mb-1.5 flex items-center gap-1.5 text-xs font-bold text-zinc-700">
                                        <MapPin className="h-3.5 w-3.5 text-[#19326A]" />
                                        <span>المدينة المفضلة للبحث (اختياري)</span>
                                    </label>
                                    <select
                                        value={form.city_id}
                                        onChange={(e) => setForm({ ...form, city_id: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm outline-none transition focus:border-[#19326A]"
                                    >
                                        <option value="">كل المدن والمحافظات</option>
                                        {cities.map((city) => (
                                            <option key={city.id} value={city.id}>
                                                {city.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <label className="flex cursor-pointer items-center gap-2.5 rounded-xl border border-[#E5E7EB] bg-white px-3.5 py-3 text-xs font-bold text-zinc-700">
                                    <input
                                        type="checkbox"
                                        checked={form.is_expat}
                                        onChange={(e) => setForm({ ...form, is_expat: e.target.checked })}
                                        className="h-4 w-4 accent-[#19326A]"
                                    />
                                    <span>أنا مغترب أو طالب وأبحث عن سكن مخصص للمغتربين / الطلبة</span>
                                </label>
                            </div>
                        ) : (
                            <div className="space-y-3.5 rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-4">
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label className="mb-1 block text-xs font-bold text-zinc-700">السوق التابع له</label>
                                        <select
                                            value={form.marketplace_id}
                                            onChange={(e) => setForm({ ...form, marketplace_id: e.target.value })}
                                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm outline-none focus:border-[#19326A]"
                                        >
                                            <option value="">اختر السوق</option>
                                            {marketplaces.map((mp) => (
                                                <option key={mp.id} value={mp.id}>
                                                    {mp.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div>
                                        <label className="mb-1 block text-xs font-bold text-zinc-700">صفة المعلن</label>
                                        <select
                                            value={form.advertiser_role}
                                            onChange={(e) => setForm({ ...form, advertiser_role: e.target.value })}
                                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-white px-3 text-sm outline-none focus:border-[#19326A]"
                                        >
                                            {ADVERTISER_ROLES.map((role) => (
                                                <option key={role.value} value={role.value}>
                                                    {role.label}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-xs font-bold text-zinc-700">نوع الكيان</label>
                                    <div className="grid grid-cols-2 gap-2">
                                        {[
                                            { value: 'individual', label: 'فرد / مالك شخصي' },
                                            { value: 'company', label: 'شركة / مكتب عقاري' },
                                        ].map((item) => (
                                            <button
                                                key={item.value}
                                                type="button"
                                                onClick={() => setForm({ ...form, vendor_type: item.value })}
                                                className={`rounded-xl border px-3 py-2.5 text-xs font-bold transition ${
                                                    form.vendor_type === item.value
                                                        ? 'border-[#19326A] bg-[#19326A] text-white'
                                                        : 'border-[#E5E7EB] bg-white text-zinc-700 hover:border-zinc-300'
                                                }`}
                                            >
                                                {item.label}
                                            </button>
                                        ))}
                                    </div>
                                </div>

                                <div>
                                    <label className="mb-1 block text-xs font-bold text-zinc-700">
                                        الاسم التجاري / اسم المعلن الظاهر للعملاء
                                    </label>
                                    <input
                                        type="text"
                                        placeholder="مثال: مكتب النخبة العقاري أو أ. كريم"
                                        value={form.display_name}
                                        onChange={(e) => setForm({ ...form, display_name: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-white px-3.5 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>

                                {form.vendor_type === 'company' && (
                                    <div>
                                        <label className="mb-1 block text-xs font-bold text-zinc-700">اسم الشركة (اختياري)</label>
                                        <div className="relative">
                                            <Building2 className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                            <input
                                                type="text"
                                                placeholder="الاسم الرسمي للشركة"
                                                value={form.company_name}
                                                onChange={(e) => setForm({ ...form, company_name: e.target.value })}
                                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-white pe-3.5 ps-10 text-sm outline-none focus:border-[#19326A]"
                                            />
                                        </div>
                                    </div>
                                )}

                                <div>
                                    <label className="mb-1 block text-xs font-bold text-zinc-700">رقم الواتساب للتواصل (اختياري)</label>
                                    <input
                                        type="tel"
                                        placeholder="01012345678"
                                        value={form.whatsapp}
                                        onChange={(e) => setForm({ ...form, whatsapp: e.target.value })}
                                        className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-white px-3.5 text-sm outline-none focus:border-[#19326A]"
                                    />
                                </div>
                            </div>
                        ))}

                        <button
                            type="button"
                            onClick={handleNextStep}
                            className="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#19326A] text-sm font-bold text-white transition hover:bg-[#122550]"
                        >
                            <span>متابعة لإدخال بيانات الحساب</span>
                            <ArrowLeft className="h-4 w-4" />
                        </button>
                    </div>
                ) : (
                    <div className="space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E5E7EB] bg-[#EEF2FA]/60 px-3.5 py-2.5 text-xs">
                            <span className="font-bold text-[#19326A]">
                                {form.is_vendor
                                    ? `معلن • ${selectedMarketplace?.name || 'السوق المختار'} • ${selectedRoleObj?.label || ''}`
                                    : `باحث عن سكن${selectedCity ? ` • ${selectedCity.name}` : ''}${form.is_expat ? ' • مغترب / طالب' : ''}`}
                            </span>
                            <button
                                type="button"
                                onClick={() => setStep(1)}
                                className="inline-flex items-center gap-1 font-extrabold text-[#E68A2E] hover:underline"
                            >
                                <ArrowRight className="h-3.5 w-3.5" />
                                <span>تعديل الاختيار</span>
                            </button>
                        </div>

                        {googleOauthEnabled && (
                            <>
                                <GoogleLoginButton label="إنشاء حساب بواسطة Google" onError={setError} />

                                <div className="relative flex items-center justify-center py-1">
                                    <div className="w-full border-t border-zinc-200" />
                                    <span className="absolute bg-white px-3 text-[11px] font-bold text-zinc-400">
                                        أو عبر البيانات الشخصية
                                    </span>
                                </div>
                            </>
                        )}

                        <form onSubmit={handleSubmit} className="space-y-3.5">
                            <div className="relative">
                                <User className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    type="text"
                                    required
                                    placeholder="الاسم الكامل"
                                    value={form.name}
                                    onChange={(e) => setForm({ ...form, name: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-3.5 ps-10 text-sm outline-none transition focus:border-[#19326A]"
                                />
                            </div>

                            <div className="relative">
                                <Phone className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    type="tel"
                                    required
                                    placeholder="رقم الهاتف (مثال: 01012345678)"
                                    value={form.phone}
                                    onChange={(e) => setForm({ ...form, phone: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-3.5 ps-10 text-sm outline-none transition focus:border-[#19326A]"
                                />
                            </div>

                            <div className="relative">
                                <Mail className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    type="email"
                                    required
                                    placeholder="البريد الإلكتروني"
                                    value={form.email}
                                    onChange={(e) => setForm({ ...form, email: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-3.5 ps-10 text-sm outline-none transition focus:border-[#19326A]"
                                />
                            </div>

                            <div className="relative">
                                <Lock className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    required
                                    minLength={8}
                                    placeholder="كلمة المرور (8 أحرف على الأقل)"
                                    value={form.password}
                                    onChange={(e) => setForm({ ...form, password: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-10 ps-10 text-sm outline-none transition focus:border-[#19326A]"
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword((v) => !v)}
                                    aria-label={showPassword ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور'}
                                    className="absolute end-3 top-1/2 -translate-y-1/2 text-zinc-400 transition hover:text-zinc-700"
                                >
                                    {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                </button>
                            </div>

                            <div className="relative">
                                <Lock className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    required
                                    minLength={8}
                                    placeholder="تأكيد كلمة المرور"
                                    value={form.password_confirmation}
                                    onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })}
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-3.5 ps-10 text-sm outline-none transition focus:border-[#19326A]"
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={loading}
                                className="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#19326A] text-sm font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                            >
                                <UserPlus className="h-4 w-4" />
                                <span>{loading ? 'جاري التسجيل...' : 'إنشاء الحساب'}</span>
                            </button>
                        </form>
                    </div>
                )}

                <p className="mt-5 text-center text-xs text-zinc-500">
                    لديك حساب بالفعل؟{' '}
                    <Link to="/login" className="font-bold text-[#19326A] hover:underline">
                        تسجيل الدخول
                    </Link>
                </p>
            </motion.div>
        </div>
    );
}
