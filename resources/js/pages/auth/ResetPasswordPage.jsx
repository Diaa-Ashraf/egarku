import React, { useState } from 'react';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import { Eye, EyeOff, KeyRound, Lock, Mail } from 'lucide-react';
import { authApi } from '../../api/modules/authApi';

export default function ResetPasswordPage() {
    const { token } = useParams();
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const reduceMotion = useReducedMotion();

    const [email, setEmail] = useState(() => searchParams.get('email') || '');
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [showPassword, setShowPassword] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [feedback, setFeedback] = useState({ type: '', text: '' });

    const handleSubmit = async (e) => {
        e.preventDefault();
        setFeedback({ type: '', text: '' });

        if (!email.trim()) {
            setFeedback({ type: 'error', text: 'يرجى إدخال البريد الإلكتروني.' });
            return;
        }
        if (password.length < 8) {
            setFeedback({ type: 'error', text: 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.' });
            return;
        }
        if (password !== passwordConfirmation) {
            setFeedback({ type: 'error', text: 'تأكيد كلمة المرور غير متطابق.' });
            return;
        }

        setSubmitting(true);
        try {
            const res = await authApi.resetPassword({
                token: token || '',
                email: email.trim(),
                password,
                password_confirmation: passwordConfirmation,
            });
            setFeedback({
                type: 'success',
                text: res?.message || 'تم تعيين كلمة المرور الجديدة بنجاح، جاري تحويلك لتسجيل الدخول...',
            });
            window.setTimeout(() => navigate('/login'), 1500);
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setFeedback({
                type: 'error',
                text: firstErr || err?.response?.data?.message || 'تعذر إعادة تعيين كلمة المرور.',
            });
        } finally {
            setSubmitting(false);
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
                    <h1 className="mt-3 text-2xl font-extrabold text-[#18181B]">إعادة تعيين كلمة المرور</h1>
                    <p className="mt-1 text-sm text-zinc-500">أدخل كلمة المرور الجديدة لحسابك</p>
                </div>

                {feedback.text && (
                    <div
                        role={feedback.type === 'error' ? 'alert' : 'status'}
                        className={`mb-4 rounded-xl border px-4 py-3 text-xs font-bold ${
                            feedback.type === 'error'
                                ? 'border-rose-200 bg-rose-50 text-rose-700'
                                : 'border-emerald-200 bg-emerald-50 text-[#0F766E]'
                        }`}
                    >
                        {feedback.text}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div>
                        <label className="mb-1.5 block text-xs font-bold text-zinc-700">البريد الإلكتروني</label>
                        <div className="relative">
                            <Mail className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                            <input
                                type="email"
                                required
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                placeholder="name@example.com"
                                className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-3.5 ps-10 text-sm outline-none transition focus:border-[#E68A2E] focus:bg-white"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="mb-1.5 block text-xs font-bold text-zinc-700">كلمة المرور الجديدة</label>
                        <div className="relative">
                            <Lock className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                            <input
                                type={showPassword ? 'text' : 'password'}
                                required
                                minLength={8}
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                placeholder="8 أحرف على الأقل"
                                className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-10 ps-10 text-sm outline-none transition focus:border-[#E68A2E] focus:bg-white"
                            />
                            <button
                                type="button"
                                onClick={() => setShowPassword((v) => !v)}
                                aria-label={showPassword ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور'}
                                className="absolute end-3 top-1/2 inline-flex min-h-[36px] min-w-[36px] -translate-y-1/2 items-center justify-center text-zinc-400 transition hover:text-zinc-700"
                            >
                                {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                            </button>
                        </div>
                    </div>

                    <div>
                        <label className="mb-1.5 block text-xs font-bold text-zinc-700">تأكيد كلمة المرور الجديدة</label>
                        <div className="relative">
                            <Lock className="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                            <input
                                type={showPassword ? 'text' : 'password'}
                                required
                                minLength={8}
                                value={passwordConfirmation}
                                onChange={(e) => setPasswordConfirmation(e.target.value)}
                                placeholder="أعد إدخال كلمة المرور"
                                className="h-11 w-full min-w-0 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] pe-3.5 ps-10 text-sm outline-none transition focus:border-[#E68A2E] focus:bg-white"
                            />
                        </div>
                    </div>

                    <button
                        type="submit"
                        disabled={submitting}
                        className="flex min-h-[44px] w-full items-center justify-center rounded-xl bg-[#E68A2E] text-sm font-bold text-white transition hover:bg-[#C9731C] disabled:opacity-60"
                    >
                        {submitting ? 'جاري التحديث...' : 'حفظ كلمة المرور الجديدة'}
                    </button>
                </form>

                <p className="mt-5 text-center text-xs text-zinc-500">
                    <Link to="/login" className="font-bold text-[#19326A] hover:underline">
                        العودة لتسجيل الدخول
                    </Link>
                </p>
            </motion.div>
        </div>
    );
}
