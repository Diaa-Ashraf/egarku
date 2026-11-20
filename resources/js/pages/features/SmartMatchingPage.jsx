import React, { useEffect, useState } from 'react';
import { Sparkles, Wand2 } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAuth } from '../../contexts/AuthContext';
import AdCard from '../../components/ui/AdCard';

export default function SmartMatchingPage() {
    const { user } = useAuth();
    const [prompt, setPrompt] = useState('');
    const [profiles, setProfiles] = useState([]);
    const [matches, setMatches] = useState([]);
    const [loading, setLoading] = useState(false);
    const [message, setMessage] = useState('');

    useEffect(() => {
        if (!user) return;
        featuresApi
            .getMatchProfiles()
            .then((res) => {
                const list = res?.data || [];
                setProfiles(list);
                if (list[0]) {
                    featuresApi.getProfileMatches(list[0].id).then((m) => setMatches(m?.data || []));
                }
            })
            .catch(() => {});
    }, [user]);

    const handleParseAndCreate = async (e) => {
        e.preventDefault();
        if (!prompt.trim() || !user) return;
        setLoading(true);
        setMessage('');
        try {
            const parsed = await featuresApi.parsePrompt(prompt.trim());
            const filters = parsed?.data || {};
            const created = await featuresApi.createMatchProfile({
                title: prompt.trim().slice(0, 60),
                ...filters,
                instant_alerts: true,
            });
            const profileId = created?.data?.id;
            if (profileId) {
                const m = await featuresApi.getProfileMatches(profileId);
                setMatches(m?.data || []);
                setProfiles((prev) => [created.data, ...prev]);
                setMessage('تم إنشاء ملف التطابق وتفعيل التنبيهات الفورية وعرض أنسب الوحدات.');
            }
        } catch (err) {
            setMessage(err?.response?.data?.message || 'تعذر تحليل الطلب.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="rounded-2xl bg-[#0F5132] p-6 text-white sm:p-8">
                <h1 className="flex items-center gap-2 text-2xl font-extrabold sm:text-3xl">
                    <Sparkles className="h-6 w-6 text-[#FDE68A]" />
                    محرك التطابق الذكي
                </h1>
                <p className="mt-1 text-sm text-emerald-100">
                    قول أنت عايز إيه بالعربي، وهنوريّك أنسب 10 شقق بنسبة التطابق % ونبعتلك تنبيه أول ما ينزل إعلان جديد مطابق.
                </p>

                <form onSubmit={handleParseAndCreate} className="mt-5 flex flex-col gap-2.5 sm:flex-row">
                    <input
                        type="text"
                        value={prompt}
                        onChange={(e) => setPrompt(e.target.value)}
                        placeholder="مثال: عايز شقة مفروشة في التجمع ميزانية 15 ألف مع موقف..."
                        className="h-12 flex-1 rounded-xl bg-white px-4 text-sm text-[#18181B] outline-none"
                    />
                    <button
                        type="submit"
                        disabled={loading || !user}
                        className="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-[#D97706] px-6 text-sm font-bold text-white transition hover:bg-[#B45309] disabled:opacity-60"
                    >
                        <Wand2 className="h-4 w-4" />
                        <span>{loading ? 'جاري التحليل...' : 'طابق الآن'}</span>
                    </button>
                </form>
                {!user && <p className="mt-2 text-xs text-[#FDE68A]">سجل الدخول لحفظ ملفات التطابق وتلقي التنبيهات.</p>}
            </div>

            {message && (
                <div className="mt-4 rounded-xl bg-[#E8F5EE] px-4 py-3 text-sm font-bold text-[#0F5132]">
                    {message}
                </div>
            )}

            {profiles.length > 0 && (
                <div className="mt-6 flex flex-wrap gap-2">
                    {profiles.map((p) => (
                        <button
                            key={p.id}
                            type="button"
                            onClick={() => featuresApi.getProfileMatches(p.id).then((m) => setMatches(m?.data || []))}
                            className="rounded-xl border border-[#E5E7EB] bg-white px-4 py-2 text-xs font-bold text-zinc-700 hover:border-[#0F5132] hover:text-[#0F5132]"
                        >
                            {p.title}
                        </button>
                    ))}
                </div>
            )}

            <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                {matches.map((item, idx) => (
                    <div key={item.id || idx} className="relative">
                        {item.match_score !== undefined && (
                            <span className="absolute start-3 top-3 z-10 rounded-full bg-[#D97706] px-2.5 py-1 text-xs font-extrabold text-white shadow">
                                تطابق {item.match_score}%
                            </span>
                        )}
                        <AdCard ad={item.ad || item} index={idx} />
                    </div>
                ))}
            </div>
        </div>
    );
}
