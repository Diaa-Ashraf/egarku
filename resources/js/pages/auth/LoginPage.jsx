import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { KeyRound, LogIn } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import GoogleLoginButton from '../../components/auth/GoogleLoginButton';

export default function LoginPage() {
    const navigate = useNavigate();
    const { login } = useAuth();
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setLoading(true);
        try {
            await login({ email, password });
            navigate('/');
        } catch (err) {
            setError(err?.response?.data?.message || 'بيانات الدخول غير صحيحة.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="mx-auto flex min-h-[75vh] max-w-md items-center px-4 py-12">
            <div className="w-full rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-sm sm:p-8">
                <div className="mb-6 text-center">
                    <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EEF2FA] text-[#19326A]">
                        <KeyRound className="h-6 w-6" />
                    </span>
                    <h1 className="mt-3 text-2xl font-extrabold text-[#18181B]">تسجيل الدخول</h1>
                    <p className="mt-1 text-sm text-zinc-500">مرحباً بعودتك إلى منصة إيجاركو</p>
                </div>

                {error && (
                    <div className="mb-4 rounded-xl bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                        {error}
                    </div>
                )}

                <div className="space-y-4">
                    {/* Google OAuth Login Button */}
                    <GoogleLoginButton label="تسجيل الدخول بواسطة Google" onError={setError} />

                    <div className="relative flex items-center justify-center py-1">
                        <div className="w-full border-t border-zinc-200" />
                        <span className="absolute bg-white px-3 text-[11px] font-bold text-zinc-400">
                            أو عبر البريد الإلكتروني
                        </span>
                    </div>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <label className="mb-1.5 block text-xs font-bold text-zinc-700">البريد الإلكتروني</label>
                            <input
                                type="email"
                                required
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                            />
                        </div>
                        <div>
                            <label className="mb-1.5 block text-xs font-bold text-zinc-700">كلمة المرور</label>
                            <input
                                type="password"
                                required
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                            />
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
            </div>
        </div>
    );
}
