import React, { useEffect, useState } from 'react';
import { Award, CheckCircle2, ShieldCheck, TrendingUp } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAuth } from '../../contexts/AuthContext';

export default function CreditScorePage() {
    const { user } = useAuth();
    const [profile, setProfile] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        if (!user) {
            setLoading(false);
            return;
        }
        featuresApi
            .getMyCreditScore()
            .then((res) => setProfile(res?.data || null))
            .catch(() => setProfile(null))
            .finally(() => setLoading(false));
    }, [user]);

    if (!user) {
        return (
            <div className="mx-auto max-w-3xl px-4 py-16 text-center">
                <p className="text-lg font-bold">سجل الدخول لعرض تقييمك الائتماني الإيجاري (300–850)</p>
            </div>
        );
    }

    if (loading) {
        return <div className="mx-auto max-w-4xl px-4 py-12 text-center text-sm text-zinc-500">جاري التحميل...</div>;
    }

    const score = profile?.score ?? 600;
    const pct = Math.min(100, Math.max(0, Math.round(((score - 300) / 550) * 100)));

    return (
        <div className="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 sm:p-8">
                <div className="flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-center">
                    <div>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-[#E8F5EE] px-3 py-1 text-xs font-bold text-[#0F5132]">
                            <Award className="h-4 w-4" />
                            الفئة: {profile?.tier_label || 'فضي'}
                        </span>
                        <h1 className="mt-2 text-2xl font-extrabold text-[#18181B]">التقييم الائتماني الإيجاري</h1>
                        <p className="mt-1 text-sm text-zinc-500">كل عقد ناجح وسداد في الموعد يرفع نقاطك ويمنحك خصومات ومزايا.</p>
                    </div>
                    <div className="text-center">
                        <div className="text-4xl font-extrabold text-[#0F5132] tabular-nums">{score}</div>
                        <div className="text-xs font-bold text-zinc-400 tabular-nums">من 850 نقطة</div>
                    </div>
                </div>

                <div className="mt-6 h-3 w-full overflow-hidden rounded-full bg-zinc-100">
                    <div className="h-full rounded-full bg-[#0F5132] transition-all duration-500" style={{ width: `${pct}%` }} />
                </div>

                <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div className="rounded-xl bg-[#FAF9F6] p-4">
                        <p className="text-xs text-zinc-500">خصم رسوم المنصة</p>
                        <p className="mt-1 text-xl font-extrabold text-[#0F5132] tabular-nums">{profile?.fee_discount_pct ?? 0}%</p>
                    </div>
                    <div className="rounded-xl bg-[#FAF9F6] p-4">
                        <p className="text-xs text-zinc-500">تقسيط التأمين</p>
                        <p className="mt-1 flex items-center gap-1.5 text-sm font-extrabold text-[#18181B]">
                            <CheckCircle2 className={`h-4 w-4 ${profile?.deposit_installments_eligible ? 'text-[#0F5132]' : 'text-zinc-300'}`} />
                            {profile?.deposit_installments_eligible ? 'مؤهل (الفئة البلاتينية)' : 'يتاح عند 780 نقطة'}
                        </p>
                    </div>
                    <div className="rounded-xl bg-[#FAF9F6] p-4">
                        <p className="text-xs text-zinc-500">الدفعات المنتظمة</p>
                        <p className="mt-1 text-xl font-extrabold text-[#D97706] tabular-nums">
                            {profile?.stats?.on_time_payments_count ?? 0}
                        </p>
                    </div>
                </div>
            </div>

            <div className="mt-6 rounded-2xl border border-[#E5E7EB] bg-white p-6">
                <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#18181B]">
                    <TrendingUp className="h-5 w-5 text-[#0F5132]" />
                    سجل النقاط الأخير
                </h2>
                <div className="mt-4 divide-y divide-zinc-100">
                    {(profile?.recent_events || []).map((ev) => (
                        <div key={ev.id} className="flex items-center justify-between py-3 text-sm">
                            <div>
                                <p className="font-bold text-[#18181B]">{ev.reason || ev.event_label}</p>
                                <p className="text-xs text-zinc-400">{ev.created_at?.slice(0, 10)}</p>
                            </div>
                            <span className={`font-extrabold tabular-nums ${ev.delta >= 0 ? 'text-[#0F5132]' : 'text-rose-600'}`}>
                                {ev.delta >= 0 ? `+${ev.delta}` : ev.delta}
                            </span>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}
