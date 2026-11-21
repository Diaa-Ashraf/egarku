import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { UserPlus } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import GoogleLoginButton from '../../components/auth/GoogleLoginButton';

export default function RegisterPage() {
    const navigate = useNavigate();
    const { register } = useAuth();
    const [form, setForm] = useState({
        name: '',
        phone: '',
        email: '',
        password: '',
        password_confirmation: '',
    });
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
            setError(err?.response?.data?.message || 'تعذر إنشاء الحساب. تأكد من صحة البيانات.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="mx-auto flex min-h-[75vh] max-w-md items-center px-4 py-12">
            <div className="w-full rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-sm sm:p-8">
                <div className="mb-6 text-center">
                    <h1 className="text-2xl font-extrabold text-[#18181B]">حساب جديد في إيجاركو</h1>
                    <p className="mt-1 text-sm text-zinc-500">ابدأ البحث أو أعلن عن وحداتك بسهولة</p>
                </div>

                {error && (
                    <div className="mb-4 rounded-xl bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                        {error}
                    </div>
                )}

                <div className="space-y-4">
                    {/* Google OAuth Register Button */}
                    <GoogleLoginButton label="إنشاء حساب بواسطة Google" onError={setError} />

                    <div className="relative flex items-center justify-center py-1">
                        <div className="w-full border-t border-zinc-200" />
                        <span className="absolute bg-white px-3 text-[11px] font-bold text-zinc-400">
                            أو عبر البيانات الشخصية
                        </span>
                    </div>

                    <form onSubmit={handleSubmit} className="space-y-3.5">
                        <input
                            type="text"
                            required
                            placeholder="الاسم الكامل"
                            value={form.name}
                            onChange={(e) => setForm({ ...form, name: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                        />
                        <input
                            type="tel"
                            required
                            placeholder="رقم الهاتف (مثال: 01012345678)"
                            value={form.phone}
                            onChange={(e) => setForm({ ...form, phone: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                        />
                        <input
                            type="email"
                            required
                            placeholder="البريد الإلكتروني"
                            value={form.email}
                            onChange={(e) => setForm({ ...form, email: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                        />
                        <input
                            type="password"
                            required
                            placeholder="كلمة المرور"
                            value={form.password}
                            onChange={(e) => setForm({ ...form, password: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                        />
                        <input
                            type="password"
                            required
                            placeholder="تأكيد كلمة المرور"
                            value={form.password_confirmation}
                            onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A]"
                        />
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
            </div>
        </div>
    );
}
