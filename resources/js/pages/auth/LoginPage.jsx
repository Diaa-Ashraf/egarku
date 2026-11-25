import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import { Eye, EyeOff, KeyRound, Lock, LogIn, Mail } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import GoogleLoginButton from '../../components/auth/GoogleLoginButton';

export default function LoginPage() {
    const navigate = useNavigate();
    const { login } = useAuth();
    const reduceMotion = useReducedMotion();
    const [loginValue, setLoginValue] = useState('');
    const [password, setPassword] = useState('');
    const [showPassword, setShowPassword] = useState(false);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setLoading(true);
        try {
            await login({ login: loginValue.trim(), password });
            navigate('/');
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setError(firstErr || err?.response?.data?.message || 'بيانات الدخول غير صحيحة.');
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
                        <KeyRound className="h-6 w-6" />
                    </span>
                    <h1 className="mt-3 text-2xl font-extrabold text-[#18181B]">تسجيل الدخول</h1>
                    <p className="mt-1 text-sm text-zinc-500">مرحباً بعودتك إلى منصة إيجاركو</p>
                </div>

                {error && (
                    <div className="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                        {error}
                    </div>
                )}

                <div className="space-y-4">
                    <GoogleLoginButton label="تسجيل الدخول بواسطة Google" onError={setError} />

                    <div className="relative flex items-center justify-center py-1">
                        <div className="w-full border-t border-zinc-200" />
                        <span className="absolute bg-white px-3 text-[11px] font-bold text-zinc-400">
                            أو عبر البريد الإلكتروني أو الهاتف
                        </span>
                    </div>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <label className="mb-1.5 block text-xs font-bold text-zinc-700">
                                البريد الإلكتروني أو رقم الهاتف
                            </label>
                            <div className="relative">
                                <Mail className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    type="text"
                                    required
                                    value={loginValue}
                                    onChange={(e) => setLoginValue(e.target.value)}
                                    placeholder="name@example.com أو 01012345678"
                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-3.5 ps-10 text-sm outline-none transition focus:border-[#19326A]"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="mb-1.5 block text-xs font-bold text-zinc-700">كلمة المرور</label>
                            <div className="relative">
                                <Lock className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    required
                                    value={password}
                                    onChange={(e) => setPassword(e.target.value)}
                                    placeholder="أدخل كلمة المرور"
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
                        </div>

                        <button
                            type="submit"
                            disabled={loading}
                            className="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#19326A] text-sm font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                        >
                            <LogIn className="h-4 w-4" />
                            <span>{loading ? 'جاري الدخول...' : 'دخول'}</span>
                        </button>
                    </form>
                </div>

                <p className="mt-5 text-center text-xs text-zinc-500">
                    ليس لديك حساب؟{' '}
                    <Link to="/register" className="font-bold text-[#19326A] hover:underline">
                        إنشاء حساب جديد
                    </Link>
                </p>
            </motion.div>
        </div>
    );
}
