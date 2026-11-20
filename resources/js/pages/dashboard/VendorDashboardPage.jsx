import React, { useEffect, useState } from 'react';
import {
    BedDouble,
    Bot,
    CheckCircle2,
    Copy,
    LayoutDashboard,
    Megaphone,
    MessageSquare,
    Package,
    PlusCircle,
    Share2,
    ShieldCheck,
} from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAuth } from '../../contexts/AuthContext';
import AdCreateWizard from '../../components/dashboard/AdCreateWizard';

export default function VendorDashboardPage() {
    const { user } = useAuth();
    const [tab, setTab] = useState('overview');
    const [stats, setStats] = useState(null);
    const [myAds, setMyAds] = useState([]);
    const [interactions, setInteractions] = useState([]);
    const [verifications, setVerifications] = useState([]);
    const [roomApps, setRoomApps] = useState([]);
    const [marketingCatalog, setMarketingCatalog] = useState([]);
    const [shareKit, setShareKit] = useState(null);
    const [aiPrompt, setAiPrompt] = useState('');
    const [aiReply, setAiReply] = useState('');
    const [msg, setMsg] = useState('');

    useEffect(() => {
        if (!user) return;
        dashboardApi.getStats().then((r) => setStats(r?.data || null)).catch(() => {});
    }, [user]);

    useEffect(() => {
        if (!user) return;
        if (tab === 'ads') {
            dashboardApi.getMyAds().then((r) => setMyAds(r?.data || [])).catch(() => {});
        } else if (tab === 'interactions') {
            dashboardApi.getInteractions().then((r) => setInteractions(r?.data || [])).catch(() => {});
        } else if (tab === 'verification') {
            dashboardApi.getVerifications().then((r) => setVerifications(r?.data || [])).catch(() => {});
        } else if (tab === 'rooms') {
            featuresApi.hostRoomApplications().then((r) => setRoomApps(r?.data || [])).catch(() => {});
        } else if (tab === 'marketing') {
            dashboardApi.getMarketingCatalog().then((r) => setMarketingCatalog(r?.data || [])).catch(() => {});
        }
    }, [tab, user]);

    const handleAvailability = async (adId, status) => {
        try {
            await dashboardApi.updateAvailability(adId, status);
            setMyAds((prev) => prev.map((a) => (a.id === adId ? { ...a, availability_status: status } : a)));
            setMsg('تم تحديث حالة توفر الوحدة.');
        } catch {
            setMsg('تعذر تحديث الحالة.');
        }
    };

    const openShareKit = async (adId) => {
        try {
            const res = await dashboardApi.getShareKit(adId);
            setShareKit(res?.data || null);
        } catch {
            setMsg('تعذر تحميل أدوات المشاركة.');
        }
    };

    const handleRoomDecision = async (appId, accept) => {
        try {
            if (accept) {
                await featuresApi.acceptRoomApplication(appId);
                setMsg('تم قبول طلب الغرفة وإصدار العقد تلقائياً.');
            } else {
                await featuresApi.rejectRoomApplication(appId);
                setMsg('تم رفض الطلب.');
            }
            featuresApi.hostRoomApplications().then((r) => setRoomApps(r?.data || []));
        } catch {
            setMsg('تعذر تنفيذ الإجراء.');
        }
    };

    const askVendorAi = async (e) => {
        e.preventDefault();
        if (!aiPrompt.trim()) return;
        try {
            const res = await dashboardApi.chatVendor(aiPrompt.trim());
            setAiReply(res?.data?.reply || res?.data?.answer || 'تم التحليل.');
        } catch (err) {
            setAiReply(err?.response?.data?.message || 'خدمة مساعد المعلن غير متاحة لصلاحياتك الحالية.');
        }
    };

    if (!user) {
        return <div className="mx-auto max-w-4xl px-4 py-16 text-center font-bold">يرجى تسجيل الدخول للوصول إلى لوحة المعلن.</div>;
    }

    return (
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <aside className="rounded-2xl border border-[#E5E7EB] bg-white p-4 lg:col-span-3">
                    <div className="mb-4 border-b border-zinc-100 pb-4">
                        <p className="text-base font-extrabold text-[#0F5132]">لوحة تحكم المعلن</p>
                        <p className="text-xs text-zinc-500">{user.name}</p>
                    </div>
                    <nav className="space-y-1">
                        {[
                            { id: 'overview', label: 'نظرة عامة', icon: LayoutDashboard },
                            { id: 'create', label: 'إضافة إعلان جديد', icon: PlusCircle },
                            { id: 'ads', label: 'إعلاناتي وأدوات المشاركة', icon: Megaphone },
                            { id: 'interactions', label: 'طلبات التواصل', icon: MessageSquare },
                            { id: 'rooms', label: 'طلبات استئجار الغرف', icon: BedDouble },
                            { id: 'marketing', label: 'باقات تسويق الوحدة الفاضية', icon: Package },
                            { id: 'verification', label: 'التوثيق والمالك المباشر', icon: ShieldCheck },
                            { id: 'ai', label: 'مساعد المعلن بالـ AI', icon: Bot },
                        ].map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                onClick={() => { setTab(item.id); setMsg(''); }}
                                className={`flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-bold transition ${
                                    tab === item.id ? 'bg-[#E8F5EE] text-[#0F5132]' : 'text-zinc-600 hover:bg-zinc-50'
                                }`}
                            >
                                <item.icon className="h-4 w-4" />
                                {item.label}
                            </button>
                        ))}
                    </nav>
                </aside>

                <div className="space-y-6 lg:col-span-9">
                    {msg && (
                        <div className="flex items-center gap-2 rounded-xl bg-[#E8F5EE] px-4 py-2.5 text-xs font-bold text-[#0F5132]">
                            <CheckCircle2 className="h-4 w-4" />
                            {msg}
                        </div>
                    )}

                    {tab === 'overview' && (
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5">
                                <p className="text-xs text-zinc-500">إجمالي الإعلانات</p>
                                <p className="mt-2 text-3xl font-extrabold text-[#0F5132] tabular-nums">{stats?.total_ads ?? 0}</p>
                            </div>
                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5">
                                <p className="text-xs text-zinc-500">إجمالي المشاهدات</p>
                                <p className="mt-2 text-3xl font-extrabold text-[#D97706] tabular-nums">{stats?.total_views ?? 0}</p>
                            </div>
                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5">
                                <p className="text-xs text-zinc-500">طلبات التواصل</p>
                                <p className="mt-2 text-3xl font-extrabold text-[#18181B] tabular-nums">{stats?.total_contacts ?? 0}</p>
                            </div>
                        </div>
                    )}

                    {tab === 'create' && (
                        <AdCreateWizard
                            onCreated={() => {
                                setMsg('تم نشر الإعلان بنجاح وهو قيد المراجعة.');
                                setTab('ads');
                            }}
                        />
                    )}

                    {tab === 'ads' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">إعلاناتي (Single-Player Mode)</h2>
                            <div className="mt-4 space-y-3">
                                {myAds.map((ad) => (
                                    <div key={ad.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-100 bg-[#FAF9F6] p-4">
                                        <div>
                                            <p className="font-bold text-[#18181B]">{ad.title}</p>
                                            <p className="text-xs text-zinc-500 tabular-nums">
                                                المشاهدات: {ad.views_count ?? 0} | التواصل: {ad.contacts_count ?? 0}
                                            </p>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <select
                                                value={ad.availability_status || 'available'}
                                                onChange={(e) => handleAvailability(ad.id, e.target.value)}
                                                className="h-9 rounded-xl border border-[#E5E7EB] bg-white px-2.5 text-xs font-bold"
                                            >
                                                <option value="available">متاحة</option>
                                                <option value="reserved">محجوزة</option>
                                                <option value="rented">مؤجرة</option>
                                            </select>
                                            <button
                                                type="button"
                                                onClick={() => openShareKit(ad.id)}
                                                className="inline-flex h-9 items-center gap-1.5 rounded-xl bg-[#0F5132] px-3 text-xs font-bold text-white"
                                            >
                                                <Share2 className="h-3.5 w-3.5" />
                                                رابط المشاركة
                                            </button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {tab === 'interactions' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">سجل طلبات التواصل</h2>
                            <div className="mt-4 space-y-2.5">
                                {interactions.map((item) => (
                                    <div key={item.id} className="rounded-xl border border-zinc-100 bg-[#FAF9F6] p-3.5 text-sm">
                                        <p className="font-bold">{item.ad_title || 'استفسار'}</p>
                                        <p className="text-xs text-zinc-600">{item.message || item.contact_type}</p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {tab === 'rooms' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">طلبات استئجار الغرف</h2>
                            <div className="mt-4 space-y-3">
                                {roomApps.map((app) => (
                                    <div key={app.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#FAF9F6] p-4 text-sm">
                                        <div>
                                            <p className="font-bold">{app.applicant?.name || 'متقدم'} — توافق {app.compatibility_score}%</p>
                                            <p className="text-xs text-zinc-500">{app.ad?.title}</p>
                                        </div>
                                        {app.status === 'pending' ? (
                                            <div className="flex gap-2">
                                                <button type="button" onClick={() => handleRoomDecision(app.id, true)} className="rounded-xl bg-[#0F5132] px-3 py-1.5 text-xs font-bold text-white">
                                                    قبول وإصدار عقد
                                                </button>
                                                <button type="button" onClick={() => handleRoomDecision(app.id, false)} className="rounded-xl bg-rose-600 px-3 py-1.5 text-xs font-bold text-white">
                                                    رفض
                                                </button>
                                            </div>
                                        ) : (
                                            <span className="rounded-lg bg-[#E8F5EE] px-2.5 py-1 text-xs font-bold text-[#0F5132]">{app.status}</span>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {tab === 'marketing' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">باقات تسويق وتأجير الوحدة الفاضية</h2>
                            <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                {marketingCatalog.map((pkg) => (
                                    <div key={pkg.code} className="rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] p-4">
                                        <p className="font-extrabold text-[#18181B]">{pkg.name_ar}</p>
                                        <p className="mt-1 text-xs text-zinc-600">{pkg.description_ar}</p>
                                        <p className="mt-3 text-base font-extrabold text-[#0F5132] tabular-nums">{pkg.price} ج.م</p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {tab === 'verification' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">طلبات التوثيق وشارة المالك المباشر</h2>
                            <div className="mt-4 space-y-2.5">
                                {verifications.map((v) => (
                                    <div key={v.id} className="flex items-center justify-between rounded-xl bg-[#FAF9F6] p-3.5 text-sm">
                                        <span className="font-bold">{v.verification_type}</span>
                                        <span className="rounded-lg bg-[#E8F5EE] px-2.5 py-1 text-xs font-bold text-[#0F5132]">{v.status}</span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {tab === 'ai' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="flex items-center gap-2 text-lg font-extrabold">
                                <Bot className="h-5 w-5 text-[#0F5132]" />
                                مساعد المعلن الذكي
                            </h2>
                            <form onSubmit={askVendorAi} className="mt-4 flex gap-2">
                                <input
                                    type="text"
                                    value={aiPrompt}
                                    onChange={(e) => setAiPrompt(e.target.value)}
                                    placeholder="اسأل عن أداء إعلاناتك أو كيفية تحسين المشاهدات..."
                                    className="h-11 flex-1 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3.5 text-sm"
                                />
                                <button type="submit" className="rounded-xl bg-[#0F5132] px-5 text-sm font-bold text-white">
                                    تحليل
                                </button>
                            </form>
                            {aiReply && <div className="mt-4 rounded-xl bg-[#FAF9F6] p-4 text-sm leading-relaxed">{aiReply}</div>}
                        </div>
                    )}
                </div>
            </div>

            {shareKit && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                        <h3 className="text-lg font-extrabold">أدوات المشاركة الاحترافية</h3>
                        <p className="mt-2 text-xs text-zinc-500">شارك هذا الرابط في مجموعات فيسبوك وواتساب:</p>
                        <div className="mt-2 flex items-center gap-2 rounded-xl bg-[#FAF9F6] p-2.5 text-xs">
                            <span className="flex-1 truncate font-bold text-[#0F5132]">{shareKit.share_url}</span>
                            <button
                                type="button"
                                onClick={() => navigator.clipboard?.writeText(shareKit.share_url)}
                                className="rounded-lg bg-[#0F5132] p-1.5 text-white"
                            >
                                <Copy className="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <button
                            type="button"
                            onClick={() => setShareKit(null)}
                            className="mt-4 w-full rounded-xl border border-[#E5E7EB] py-2 text-sm font-bold"
                        >
                            إغلاق
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
