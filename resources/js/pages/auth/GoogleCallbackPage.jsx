import React, { useEffect, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { AlertCircle, CheckCircle2, KeyRound, Loader2 } from 'lucide-react';
import { setAuthToken } from '../../api/client';
import { useAuth } from '../../contexts/AuthContext';

export default function GoogleCallbackPage() {
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const { refreshMe } = useAuth();

    const [status, setStatus] = useState('processing'); // 'processing' | 'success' | 'error'
    const [errorMessage, setErrorMessage] = useState('');

    useEffect(() => {
        const token = searchParams.get('token');
        const error = searchParams.get('error');

        if (error) {
            setStatus('error');
            setErrorMessage(decodeURIComponent(error) || 'تعذر إتمام الدخول بواسطة جوجل.');
            return;
        }

        if (token) {
            setAuthToken(token);
            refreshMe()
                .then((user) => {
                    if (user) {
                        setStatus('success');
                        setTimeout(() => {
                            navigate('/', { replace: true });
                        }, 800);
                    } else {
                        setStatus('error');
                        setErrorMessage('حدث خطأ أثناء تحميل بيانات الحساب.');
                    }
                })
                .catch(() => {
                    setStatus('error');
                    setErrorMessage('حدث خطأ أثناء التحقق من التوكن.');
                });
        } else {
            setStatus('error');
            setErrorMessage('لم يتم استلام رمز التحقق من جوجل.');
        }
    }, [searchParams, refreshMe, navigate]);

    return (
        <div className="mx-auto flex min-h-[70vh] max-w-md items-center px-4 py-16">
            <div className="w-full rounded-2xl border border-zinc-200/80 bg-white p-8 text-center shadow-xs">
                {status === 'processing' && (
                    <div className="space-y-4">
                        <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EEF2FA] text-[#19326A]">
                            <Loader2 className="h-7 w-7 animate-spin text-[#19326A]" />
                        </div>
                        <h2 className="text-lg font-extrabold text-[#19326A]">جاري تسجيل الدخول عبر جوجل...</h2>
                        <p className="text-xs font-semibold text-zinc-500">
                            يرجى الانتظار لحظات جاري تهيئة حسابك وربط الجلسة
                        </p>
                    </div>
                )}

                {status === 'success' && (
                    <div className="space-y-4">
                        <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                            <CheckCircle2 className="h-7 w-7 text-emerald-600" />
                        </div>
                        <h2 className="text-lg font-extrabold text-[#19326A]">تم تسجيل الدخول بنجاح!</h2>
                        <p className="text-xs font-semibold text-zinc-500">
                            جاري تحويلك إلى الصفحة الرئيسية الآن...
                        </p>
                    </div>
                )}

                {status === 'error' && (
                    <div className="space-y-4">
                        <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                            <AlertCircle className="h-7 w-7 text-rose-600" />
                        </div>
                        <h2 className="text-lg font-extrabold text-[#19326A]">تعذر تسجيل الدخول</h2>
                        <div className="rounded-xl bg-rose-50/70 p-3 text-xs font-bold text-rose-700">
                            {errorMessage}
                        </div>
                        <div className="pt-2">
                            <Link
                                to="/login"
                                className="inline-flex h-11 w-full items-center justify-center rounded-xl bg-[#19326A] text-xs font-bold text-white transition hover:bg-[#122550]"
                            >
                                العودة إلى صفحة الدخول
                            </Link>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
