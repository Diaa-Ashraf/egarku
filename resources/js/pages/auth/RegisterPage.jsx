import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import { Eye, EyeOff, Lock, Mail, Phone, User, UserPlus } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import GoogleLoginButton from '../../components/auth/GoogleLoginButton';

export default function RegisterPage() {
    const navigate = useNavigate();
    const { register } = useAuth();
    const reduceMotion = useReducedMotion();
    const [form, setForm] = useState({
        name: '',
        phone: '',
        email: '',
        password: '',
        password_confirmation: '',
    });
    const [showPassword, setShowPassword] = useState(false);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setLoading(true);
        try {
            await register(form);
            navigate('/');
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
        <div className="mx-auto flex min-h-[75vh] max-w-md items-center px-4 py-12">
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
                    <p className="mt-1 text-sm text-zinc-500">ابدأ البحث أو أعلن عن وحداتك بسهولة</p>
                </div>

                {error && (
                    <div className="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                        {error}
                    </div>
                )}

                <div className="space-y-4">
                    <GoogleLoginButton label="إنشاء حساب بواسطة Google" onError={setError} />

                    <div className="relative flex items-center justify-center py-1">
                        <div className="w-full border-t border-zinc-200" />
                        <span className="absolute bg-white px-3 text-[11px] font-bold text-zinc-400">
                            أو عبر البيانات الشخصية
                        </span>
                    </div>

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
