import React, { Component, useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import {
    Award,
    BarChart3,
    BedDouble,
    Bot,
    CheckCircle2,
    Copy,
    ExternalLink,
    Eye,
    LayoutDashboard,
    Megaphone,
    MessageCircle,
    MessageSquare,
    Package,
    Pencil,
    Phone,
    PlusCircle,
    Settings,
    Share2,
    ShieldCheck,
    Sparkles,
    Star,
    Trash2,
    Upload,
    Users,
} from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';
import { dashboardApi } from '../../api/modules/dashboardApi';
import { publicApi } from '../../api/modules/publicApi';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAuth } from '../../contexts/AuthContext';
import { ADVERTISER_ROLE_LABELS } from '../../constants/advertiserRoles';
import AdCreateWizard from '../../components/dashboard/AdCreateWizard';
import EditAdModal from '../../components/dashboard/EditAdModal';
import TenantTrustModal from '../../components/dashboard/TenantTrustModal';
import VendorAnalyticsPanel from '../../components/dashboard/VendorAnalyticsPanel';
import VendorBillingPanel from '../../components/dashboard/VendorBillingPanel';
import VendorCrmPanel from '../../components/dashboard/VendorCrmPanel';
import VendorProfileSettingsPanel from '../../components/dashboard/VendorProfileSettingsPanel';
import VendorReviewsPanel from '../../components/dashboard/VendorReviewsPanel';
import VendorServicesPanel from '../../components/dashboard/VendorServicesPanel';

class DashboardTabErrorBoundary extends Component {
    constructor(props) {
        super(props);
        this.state = { hasError: false };
    }

    static getDerivedStateFromError() {
        return { hasError: true };
    }

    render() {
        if (this.state.hasError) {
            return (
                <div role="alert" className="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center">
                    <p className="text-sm font-extrabold text-rose-800">تعذر عرض هذا القسم حالياً.</p>
                    <p className="mt-1 text-xs text-rose-700">حدث خطأ غير متوقع أثناء تحميل البيانات. يمكنك المحاولة مرة أخرى.</p>
                    <button
                        type="button"
                        onClick={() => this.setState({ hasError: false })}
                        className="mt-4 inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-5 text-xs font-bold text-white transition hover:bg-[#122550]"
                    >
                        إعادة المحاولة
                    </button>
                </div>
            );
        }
        return this.props.children;
    }
}

const VALID_TABS = new Set([
    'overview',
    'rooms',
    'crm',
    'create',
    'ads',
    'analytics',
    'matching',
    'services',
    'marketing',
    'reviews',
    'verification',
    'plans',
    'settings',
    'ai',
]);

export default function VendorDashboardPage() {
    const [searchParams, setSearchParams] = useSearchParams();
    const { user, isVendor, advertiserRole, vendorMarketplace } = useAuth();
    const reduceMotion = useReducedMotion();
    const isCompanyOrDev = advertiserRole === 'company' || advertiserRole === 'developer';
    const isRoomHost = advertiserRole === 'room_host';
    const isBroker = advertiserRole === 'broker';
    const isOwner = !isCompanyOrDev && !isRoomHost && !isBroker;
    const requestedTab = searchParams.get('tab');
    const [tab, setTab] = useState(() => (VALID_TABS.has(requestedTab) ? requestedTab : 'overview'));

    useEffect(() => {
        if (VALID_TABS.has(requestedTab)) {
            setTab(requestedTab);
        }
    }, [requestedTab]);

    const selectTab = (nextTab) => {
        setTab(nextTab);
        setMsg('');
        setSearchParams(nextTab === 'overview' ? {} : { tab: nextTab }, { replace: true });
    };
    const [stats, setStats] = useState(null);
    const [myAds, setMyAds] = useState([]);
    const [interactions, setInteractions] = useState([]);
    const [verifications, setVerifications] = useState([]);
    const [roomApps, setRoomApps] = useState([]);
    const [marketingCatalog, setMarketingCatalog] = useState([]);
    const [marketingOrders, setMarketingOrders] = useState([]);
    const [plans, setPlans] = useState([]);
    const [selectedAdId, setSelectedAdId] = useState('');
    const [matchingTenants, setMatchingTenants] = useState([]);
    const [shareKit, setShareKit] = useState(null);
    const [shareKitLoadingId, setShareKitLoadingId] = useState(null);
    const [shareKitFeedback, setShareKitFeedback] = useState('');
    const [editingAd, setEditingAd] = useState(null);
    const [roomTrustTarget, setRoomTrustTarget] = useState(null);
    const [roomForm, setRoomForm] = useState({
        ad_id: '',
        room_type: 'private_room',
        bed_count: 1,
        monthly_rent: '',
        gender_preference: 'any',
        utilities_included: true,
    });
    const [aiPrompt, setAiPrompt] = useState('');
    const [aiReply, setAiReply] = useState('');
    const [msg, setMsg] = useState('');
    const [weeklyDigest, setWeeklyDigest] = useState(null);
    const [confirmingAdId, setConfirmingAdId] = useState(null);

    const defaultVerifyType = isCompanyOrDev
        ? 'commercial_register'
        : isOwner
          ? 'ownership_proof'
          : 'identity_kyc';

    const [verifyForm, setVerifyForm] = useState({
        verification_type: defaultVerifyType,
        ad_id: '',
        document_number: '',
        document_file: null,
        notes: '',
    });

    useEffect(() => {
        setVerifyForm((prev) => ({ ...prev, verification_type: defaultVerifyType }));
    }, [defaultVerifyType]);

    useEffect(() => {
        if (!user || !isVendor) return;
        dashboardApi.getStats().then((r) => setStats(r?.data || null)).catch(() => {});
        dashboardApi.getWeeklyDigest().then((r) => setWeeklyDigest(r?.data || null)).catch(() => {});
        dashboardApi
            .getMyAds()
            .then((r) => {
                const list = Array.isArray(r?.data) ? r.data : [];
                setMyAds(list);
                if (list[0]) {
                    setSelectedAdId((prev) => prev || String(list[0].id));
                    setRoomForm((prev) => (prev.ad_id ? prev : { ...prev, ad_id: String(list[0].id) }));
                }
            })
            .catch(() => {});
    }, [user, isVendor]);

    useEffect(() => {
        if (!user || !isVendor) return;
        if (tab === 'ads') {
            dashboardApi.getMyAds().then((r) => setMyAds(Array.isArray(r?.data) ? r.data : [])).catch(() => {});
        } else if (tab === 'interactions') {
            dashboardApi.getInteractions().then((r) => setInteractions(Array.isArray(r?.data) ? r.data : [])).catch(() => {});
        } else if (tab === 'verification') {
            dashboardApi.getVerifications().then((r) => setVerifications(Array.isArray(r?.data) ? r.data : [])).catch(() => {});
        } else if (tab === 'rooms') {
            featuresApi.hostRoomApplications().then((r) => setRoomApps(Array.isArray(r?.data) ? r.data : [])).catch(() => {});
        } else if (tab === 'marketing') {
            dashboardApi
                .getMarketingCatalog()
                .then((r) => {
                    const pkgs = Array.isArray(r?.data?.packages)
                        ? r.data.packages
                        : Array.isArray(r?.data)
                          ? r.data
                          : [];
                    setMarketingCatalog(pkgs);
                })
                .catch(() => setMarketingCatalog([]));
            dashboardApi.getMarketingOrders().then((r) => setMarketingOrders(Array.isArray(r?.data) ? r.data : [])).catch(() => {});
        } else if (tab === 'plans') {
            const audience = isCompanyOrDev
                ? 'company'
                : isBroker
                  ? 'broker'
                  : isRoomHost
                    ? 'room_host'
                    : isOwner
                      ? 'owner'
                      : undefined;
            publicApi
                .getPlans(audience ? { target_audience: audience } : {})
                .then((r) => {
                    const list = Array.isArray(r?.data) ? r.data : [];
                    if (list.length === 0 && audience) {
                        return publicApi.getPlans().then((fallback) => {
                            setPlans(Array.isArray(fallback?.data) ? fallback.data : []);
                        });
                    }
                    setPlans(list);
                    return undefined;
                })
                .catch(() => {});
        } else if (tab === 'matching' && selectedAdId) {
            dashboardApi
                .getMatchingTenants(selectedAdId)
                .then((r) => setMatchingTenants(Array.isArray(r?.data) ? r.data : []))
                .catch(() => setMatchingTenants([]));
        }
    }, [tab, user, isVendor, selectedAdId, isCompanyOrDev, isBroker, isRoomHost, isOwner]);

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
        setShareKitLoadingId(adId);
        setShareKitFeedback('');
        try {
            const res = await dashboardApi.getShareKit(adId);
            setShareKit(res?.data || null);
        } catch {
            setMsg('تعذر تحميل أدوات المشاركة.');
        } finally {
            setShareKitLoadingId(null);
        }
    };

    const copyText = (text, successMsg) => {
        if (!text) return;
        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(text).then(
                () => {
                    setShareKitFeedback(successMsg);
                    setMsg(successMsg);
                },
                () => {
                    setShareKitFeedback('تعذر النسخ التلقائي، يرجى النسخ يدوياً.');
                }
            );
            return;
        }
        setShareKitFeedback('المتصفح لا يدعم النسخ التلقائي.');
    };

    const handleDeleteAd = async (adId) => {
        if (!window.confirm('هل أنت متأكد من حذف هذا الإعلان؟')) return;
        try {
            await adsApi.destroy(adId);
            setMyAds((prev) => prev.filter((item) => Number(item.id) !== Number(adId)));
            setMsg('تم حذف الإعلان بنجاح.');
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر حذف الإعلان.');
        }
    };

    const handleConfirmAvailability = async (adId) => {
        setConfirmingAdId(adId);
        try {
            const res = await dashboardApi.confirmAdAvailability(adId);
            const updated = res?.data || {};
            setMyAds((prev) =>
                prev.map((a) =>
                    Number(a.id) === Number(adId)
                        ? {
                              ...a,
                              status: updated.status || a.status,
                              availability_prompted_at: null,
                              auto_hidden_at: null,
                              last_availability_confirmed_at: updated.last_availability_confirmed_at || new Date().toISOString(),
                          }
                        : a
                )
            );
            setMsg(res?.message || 'تم تأكيد توفر الإعلان بنجاح.');
            dashboardApi.getWeeklyDigest().then((r) => setWeeklyDigest(r?.data || null)).catch(() => {});
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر تأكيد توفر الإعلان.');
        } finally {
            setConfirmingAdId(null);
        }
    };

    const handleVerificationSubmit = async (e) => {
        e.preventDefault();
        if (!verifyForm.document_file) {
            setMsg('يرجى إرفاق صورة أو ملف المستند أولاً.');
            return;
        }
        try {
            const fd = new FormData();
            fd.append('verification_type', verifyForm.verification_type);
            if (verifyForm.ad_id) fd.append('ad_id', verifyForm.ad_id);
            if (verifyForm.document_number) fd.append('document_number', verifyForm.document_number);
            if (verifyForm.notes) fd.append('notes', verifyForm.notes);
            fd.append('documents[]', verifyForm.document_file);
            await dashboardApi.submitVerification(fd);
            setMsg('تم إرسال طلب التوثيق بنجاح وسيتم مراجعته.');
            setVerifyForm((prev) => ({ ...prev, ad_id: '', document_number: '', document_file: null, notes: '' }));
            dashboardApi
                .getVerifications()
                .then((r) => setVerifications(Array.isArray(r?.data) ? r.data : []))
                .catch(() => {});
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setMsg(firstErr || err?.response?.data?.message || 'تعذر إرسال طلب التوثيق.');
        }
    };

    const handleOrderMarketing = async (packageCode) => {
        if (!selectedAdId) {
            setMsg('أضف إعلاناً أولاً ثم اختره لطلب باقة التسويق.');
            return;
        }
        try {
            const res = await dashboardApi.createMarketingOrder({
                ad_id: Number(selectedAdId),
                package_code: packageCode,
                method: 'paymob',
            });
            const paymentUrl = res?.data?.payment?.payment_url || res?.data?.payment_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            }
            setMsg(res?.message || 'تم إنشاء طلب باقة تسويق الوحدة الفاضية بنجاح.');
            dashboardApi
                .getMarketingOrders()
                .then((r) => setMarketingOrders(Array.isArray(r?.data) ? r.data : []))
                .catch(() => {});
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر طلب باقة التسويق.');
        }
    };

    const handleInviteTenant = async (matchProfileId) => {
        if (!selectedAdId) return;
        try {
            await dashboardApi.inviteTenant(selectedAdId, { match_profile_id: matchProfileId });
            setMsg('تم إرسال الدعوة للمستأجر المطابق بنجاح.');
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر إرسال الدعوة.');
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
            featuresApi
                .hostRoomApplications()
                .then((r) => setRoomApps(Array.isArray(r?.data) ? r.data : []))
                .catch(() => {});
        } catch {
            setMsg('تعذر تنفيذ الإجراء.');
        }
    };

    const handlePublishRoom = async (e) => {
        e.preventDefault();
        if (!roomForm.ad_id) {
            setMsg('يرجى اختيار الإعلان المرتبط بالغرفة أولاً.');
            return;
        }
        try {
            const res = await featuresApi.publishRoom({
                ad_id: Number(roomForm.ad_id),
                room_type: roomForm.room_type,
                bed_count: Number(roomForm.bed_count || 1),
                monthly_rent: Number(roomForm.monthly_rent),
                gender_preference: roomForm.gender_preference,
                utilities_included: Boolean(roomForm.utilities_included),
            });
            setMsg(res?.message || 'تم نشر تفاصيل الغرفة بنجاح.');
            setRoomForm((prev) => ({ ...prev, monthly_rent: '' }));
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setMsg(firstErr || err?.response?.data?.message || 'تعذر نشر الغرفة.');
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

    const closeShareKit = () => {
        setShareKit(null);
        setShareKitFeedback('');
    };

    useEffect(() => {
        if (!shareKit) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') closeShareKit();
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [shareKit]);

    if (!user) {
        return <div className="mx-auto max-w-4xl px-4 py-16 text-center font-bold">يرجى تسجيل الدخول للوصول إلى لوحة المعلن.</div>;
    }

    if (!isVendor) {
        return (
            <div className="mx-auto max-w-2xl px-4 py-16 text-center">
                <motion.div
                    initial={reduceMotion ? false : { opacity: 0, y: 10 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
                    className="rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-xs sm:p-10"
                >
                    <h1 className="text-lg font-extrabold text-[#19326A]">حسابك مسجل كباحث عن سكن (فرد)</h1>
                    <p className="mt-2 text-sm font-semibold text-zinc-500">
                        لوحة المعلن مخصصة لحسابات الملاك والوسطاء والشركات المسجلين كمعلنين في الأسواق.
                    </p>
                    <div className="mt-5 flex flex-wrap justify-center gap-3">
                        <Link
                            to="/"
                            className="inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                        >
                            تصفح الإعلانات
                        </Link>
                        <Link
                            to="/saved"
                            className="inline-flex min-h-[40px] items-center rounded-xl border border-[#E5E7EB] px-5 py-2.5 text-xs font-bold text-zinc-700 transition hover:border-[#19326A]"
                        >
                            المفضلة
                        </Link>
                    </div>
                </motion.div>
            </div>
        );
    }

    const verificationTabLabel = isOwner
        ? 'التوثيق والمالك المباشر'
        : isCompanyOrDev
          ? 'توثيق الشركة والسجل التجاري'
          : 'التوثيق والهوية';

    const navItems = [
        { id: 'overview', group: 'management', label: 'نظرة عامة', icon: LayoutDashboard },
        ...(isRoomHost ? [{ id: 'rooms', group: 'management', label: 'إدارة الغرف وطلبات الاستئجار', icon: BedDouble }] : []),
        ...(isCompanyOrDev || isBroker ? [{ id: 'crm', group: 'management', label: 'CRM العملاء والمهتمين', icon: Users }] : []),
        { id: 'create', group: 'management', label: 'إضافة إعلان جديد', icon: PlusCircle },
        { id: 'ads', group: 'management', label: 'إعلاناتي وأدوات المشاركة', icon: Megaphone },
        ...(isOwner || isRoomHost ? [{ id: 'crm', group: 'management', label: 'CRM العملاء والمهتمين', icon: Users }] : []),
        { id: 'analytics', group: 'management', label: 'التحليلات التفصيلية', icon: BarChart3 },
        ...(!isRoomHost ? [{ id: 'matching', group: 'growth', label: 'المستأجرون المطابقون', icon: Sparkles }] : []),
        { id: 'services', group: 'growth', label: 'خدمات التمييز', icon: Sparkles },
        ...(!isRoomHost ? [{ id: 'marketing', group: 'growth', label: 'باقات تسويق الوحدة الفاضية', icon: Package }] : []),
        { id: 'reviews', group: 'growth', label: 'التقييمات', icon: Star },
        { id: 'verification', group: 'account', label: verificationTabLabel, icon: ShieldCheck },
        { id: 'plans', group: 'account', label: 'باقتي والمدفوعات', icon: Award },
        { id: 'settings', group: 'account', label: 'إعدادات ملف المعلن', icon: Settings },
        { id: 'ai', group: 'account', label: 'مساعد المعلن بالـ AI', icon: Bot },
    ];

    const navGroups = [
        { key: 'management', title: 'الإدارة والعملاء' },
        { key: 'growth', title: 'النمو والتسويق' },
        { key: 'account', title: 'الحساب والاشتراك' },
    ];

    return (
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <aside className="min-w-0 rounded-2xl border border-[#E5E7EB] bg-white p-4 lg:col-span-3">
                    <div className="border-b border-zinc-100 pb-4 lg:mb-4">
                        <p className="text-base font-extrabold text-[#19326A]">لوحة تحكم المعلن</p>
                        <p className="text-xs text-zinc-500">{user.vendor_profile?.display_name || user.name}</p>
                        <div className="mt-2 flex flex-wrap gap-1.5">
                            {vendorMarketplace?.name && (
                                <span className="rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-bold text-[#19326A]">
                                    {vendorMarketplace.name}
                                </span>
                            )}
                            {advertiserRole && (
                                <span className="rounded-full bg-[#FDF3E7] px-2.5 py-0.5 text-[11px] font-bold text-[#C9731C]">
                                    {ADVERTISER_ROLE_LABELS[advertiserRole] || advertiserRole}
                                </span>
                            )}
                        </div>
                    </div>

                    <nav aria-label="أقسام لوحة المعلن" className="mt-3 flex gap-2 overflow-x-auto pb-1 lg:hidden">
                        {navItems.map((item) => {
                            const Icon = item.icon;
                            return (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => selectTab(item.id)}
                                    className={`inline-flex min-h-[40px] shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition ${
                                        tab === item.id
                                            ? 'bg-[#19326A] text-white'
                                            : 'border border-[#E5E7EB] bg-[#F8F9FC] text-zinc-700'
                                    }`}
                                >
                                    <Icon className="h-4 w-4 shrink-0" />
                                    <span>{item.label}</span>
                                </button>
                            );
                        })}
                    </nav>

                    <nav aria-label="قائمة لوحة المعلن" className="hidden space-y-4 lg:block">
                        {navGroups.map((grp) => {
                            const groupItems = navItems.filter((item) => item.group === grp.key);
                            if (groupItems.length === 0) return null;
                            return (
                                <div key={grp.key} className="space-y-1">
                                    <p className="px-3 pb-1 text-[11px] font-extrabold text-zinc-400">{grp.title}</p>
                                    {groupItems.map((item) => {
                                        const Icon = item.icon;
                                        return (
                                            <button
                                                key={item.id}
                                                type="button"
                                                onClick={() => selectTab(item.id)}
                                                className={`flex min-h-[40px] w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-bold transition ${
                                                    tab === item.id ? 'bg-[#EEF2FA] text-[#19326A]' : 'text-zinc-600 hover:bg-zinc-50'
                                                }`}
                                            >
                                                <Icon className="h-4 w-4 shrink-0" />
                                                <span>{item.label}</span>
                                            </button>
                                        );
                                    })}
                                </div>
                            );
                        })}
                    </nav>
                </aside>

                <div className="min-w-0 space-y-6 lg:col-span-9">
                    {msg && (
                        <div
                            role="status"
                            aria-live="polite"
                            className="flex items-center gap-2 rounded-xl bg-[#EEF2FA] px-4 py-2.5 text-xs font-bold text-[#19326A]"
                        >
                            <CheckCircle2 className="h-4 w-4 shrink-0" />
                            <span>{msg}</span>
                        </div>
                    )}

                    <DashboardTabErrorBoundary key={tab}>
                    <AnimatePresence mode="wait">
                        <motion.div
                            key={tab}
                            initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, y: -4 }}
                            transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                        >

                    {tab === 'overview' && (
                        <div className="space-y-4">
                            <div className="rounded-2xl border border-[#E5E7EB] bg-[#EEF2FA]/60 p-4 text-xs">
                                <p className="font-extrabold text-[#19326A]">
                                    {advertiserRole === 'owner'
                                        ? 'حساب مالك مباشر: وثّق ملكيتك لتحصل على شارة "مالك مباشر بدون عمولة" وتزيد ثقة المستأجرين.'
                                        : advertiserRole === 'room_host'
                                          ? 'حساب مستضيف غرف: تابع طلبات الطلبة والمغتربين وأصدر العقود الإلكترونية من تبويب الغرف.'
                                          : 'حساب معلن / شركة عقارية: أدر عملاءك من نظام الـ CRM وتابع وحداتك الجاهزة للأفراد والشركات B2B.'}
                                </p>
                            </div>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5">
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 xl:p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-zinc-500">إجمالي الإعلانات</p>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A]">
                                            <Megaphone className="h-4 w-4" />
                                        </span>
                                    </div>
                                    <p className="mt-2 text-3xl font-extrabold text-[#19326A] tabular-nums">{stats?.ads?.total ?? stats?.total_ads ?? myAds.length}</p>
                                </div>
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 xl:p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-zinc-500">إجمالي المشاهدات</p>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FDF3E7] text-[#E68A2E]">
                                            <Eye className="h-4 w-4" />
                                        </span>
                                    </div>
                                    <p className="mt-2 text-3xl font-extrabold text-[#E68A2E] tabular-nums">{stats?.ads?.total_views ?? stats?.total_views ?? 0}</p>
                                </div>
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 xl:p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-zinc-500">إجمالي التواصل</p>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-zinc-100 text-[#18181B]">
                                            <MessageSquare className="h-4 w-4" />
                                        </span>
                                    </div>
                                    <p className="mt-2 text-3xl font-extrabold text-[#18181B] tabular-nums">{stats?.ads?.total_contacts ?? stats?.total_contacts ?? 0}</p>
                                </div>
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 xl:p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-zinc-500">كليكات الواتساب</p>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                            <MessageCircle className="h-4 w-4" />
                                        </span>
                                    </div>
                                    <p className="mt-2 text-3xl font-extrabold text-emerald-700 tabular-nums">{stats?.clicks?.whatsapp_clicks ?? 0}</p>
                                </div>
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 xl:p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-zinc-500">كليكات الهاتف</p>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A]">
                                            <Phone className="h-4 w-4" />
                                        </span>
                                    </div>
                                    <p className="mt-2 text-3xl font-extrabold text-[#19326A] tabular-nums">{stats?.clicks?.phone_clicks ?? 0}</p>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 lg:col-span-7">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h2 className="flex items-center gap-2 text-base font-extrabold text-[#19326A]">
                                            <Eye className="h-4 w-4 text-[#E68A2E]" />
                                            <span>أكثر إعلان مشاهدة</span>
                                        </h2>
                                        <button
                                            type="button"
                                            onClick={() => setTab('ads')}
                                            className="inline-flex min-h-[40px] items-center rounded-xl px-3 text-xs font-bold text-[#19326A] transition hover:bg-[#EEF2FA]"
                                        >
                                            عرض كل الإعلانات
                                        </button>
                                    </div>
                                    {stats?.most_viewed_ad ? (
                                        <div className="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-zinc-100 bg-[#F8F9FC] p-4">
                                            <div className="flex min-w-0 items-center gap-3">
                                                <img
                                                    src={stats.most_viewed_ad.main_image || '/images/placeholder-unit.jpg'}
                                                    alt={stats.most_viewed_ad.title}
                                                    onError={(e) => {
                                                        e.currentTarget.onerror = null;
                                                        e.currentTarget.src = '/images/placeholder-unit.jpg';
                                                    }}
                                                    className="h-14 w-14 shrink-0 rounded-xl object-cover"
                                                />
                                                <div className="min-w-0">
                                                    <p className="truncate text-sm font-extrabold text-[#18181B]">
                                                        {stats.most_viewed_ad.title}
                                                    </p>
                                                    <p className="mt-1 text-xs font-semibold text-zinc-500 tabular-nums">
                                                        {stats.most_viewed_ad.views_count ?? 0} مشاهدة • {stats.most_viewed_ad.contacts_count ?? 0} تواصل
                                                    </p>
                                                </div>
                                            </div>
                                            <Link
                                                to={`/ads/${stats.most_viewed_ad.id}`}
                                                className="inline-flex min-h-[40px] shrink-0 items-center gap-1.5 rounded-xl bg-[#19326A] px-4 text-xs font-bold text-white transition hover:bg-[#122550]"
                                            >
                                                <ExternalLink className="h-3.5 w-3.5" />
                                                <span>معاينة الإعلان</span>
                                            </Link>
                                        </div>
                                    ) : (
                                        <div className="mt-4 rounded-xl bg-[#F8F9FC] p-5 text-center">
                                            <p className="text-xs font-semibold text-zinc-500">لا توجد بيانات إعلانات بعد. ابدأ بإضافة إعلانك الأول.</p>
                                            <button
                                                type="button"
                                                onClick={() => setTab('create')}
                                                className="mt-3 inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[#19326A] px-4 text-xs font-bold text-white transition hover:bg-[#122550]"
                                            >
                                                <PlusCircle className="h-3.5 w-3.5" />
                                                <span>إضافة إعلان جديد</span>
                                            </button>
                                        </div>
                                    )}
                                </div>

                                <div className="flex flex-col justify-between rounded-2xl border border-[#E5E7EB] bg-white p-5 lg:col-span-5">
                                    <div>
                                        <h2 className="flex items-center gap-2 text-base font-extrabold text-[#19326A]">
                                            <Award className="h-4 w-4 text-[#E68A2E]" />
                                            <span>استهلاك الباقة واختصارات سريعة</span>
                                        </h2>
                                        <div className="mt-4 grid grid-cols-2 gap-2.5 text-center">
                                            <div className="rounded-xl bg-[#F8F9FC] p-3">
                                                <p className="text-[11px] font-bold text-zinc-500">الإعلانات هذا الشهر</p>
                                                <p className="mt-1 text-lg font-extrabold text-[#19326A] tabular-nums">
                                                    {stats?.usage?.ads_count ?? 0} / {stats?.limits?.ad_limit ?? 3}
                                                </p>
                                            </div>
                                            <div className="rounded-xl bg-[#F8F9FC] p-3">
                                                <p className="text-[11px] font-bold text-zinc-500">الإعلانات المميزة</p>
                                                <p className="mt-1 text-lg font-extrabold text-[#E68A2E] tabular-nums">
                                                    {stats?.usage?.featured_count ?? 0} / {stats?.limits?.featured_limit ?? 0}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            onClick={() => setTab('create')}
                                            className="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#19326A] px-3 text-xs font-bold text-white transition hover:bg-[#122550]"
                                        >
                                            <PlusCircle className="h-3.5 w-3.5" />
                                            <span>إضافة إعلان</span>
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setTab('crm')}
                                            className="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                                        >
                                            <Users className="h-3.5 w-3.5" />
                                            <span>إدارة العملاء</span>
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setTab('analytics')}
                                            className="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                                        >
                                            <BarChart3 className="h-3.5 w-3.5" />
                                            <span>التحليلات</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {(() => {
                                const staleAds = myAds.filter((a) => a.availability_prompted_at || a.auto_hidden_at);
                                return staleAds.length > 0 ? (
                                    <div className="rounded-2xl border border-amber-200 bg-[#FFF4E5] p-5">
                                        <p className="text-sm font-extrabold text-[#92400E]">
                                            تأكيد دوري لتوفر الإعلانات ("لسه متاح؟")
                                        </p>
                                        <p className="mt-1 text-xs font-semibold text-[#92400E]/90">
                                            يرجى تأكيد أن الوحدات التالية ما زالت متاحة حتى يستمر ظهورها للباحثين:
                                        </p>
                                        <div className="mt-3 space-y-2">
                                            {staleAds.map((ad) => (
                                                <div key={ad.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white p-3 text-xs">
                                                    <div className="min-w-0">
                                                        <p className="truncate font-extrabold text-[#18181B]">{ad.title}</p>
                                                        {ad.auto_hidden_at && (
                                                            <p className="text-[11px] font-bold text-rose-600">مخفي مؤقتاً لعدم تأكيد التوفر</p>
                                                        )}
                                                    </div>
                                                    <button
                                                        type="button"
                                                        disabled={confirmingAdId === ad.id}
                                                        onClick={() => handleConfirmAvailability(ad.id)}
                                                        className="inline-flex min-h-[40px] shrink-0 items-center rounded-xl bg-[#19326A] px-4 text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                                    >
                                                        {confirmingAdId === ad.id ? 'جاري التأكيد...' : 'نعم، ما زال متاحاً'}
                                                    </button>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                ) : null;
                            })()}

                            {weeklyDigest && (
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h2 className="flex items-center gap-2 text-base font-extrabold text-[#19326A]">
                                            <BarChart3 className="h-4 w-4 text-[#E68A2E]" />
                                            <span>الملخص الأسبوعي وأكثر المناطق طلباً (آخر 7 أيام)</span>
                                        </h2>
                                        <span className="rounded-full bg-[#EEF2FA] px-3 py-1 text-[11px] font-bold text-[#19326A] tabular-nums">
                                            {weeklyDigest.views_count ?? 0} مشاهدة • {weeklyDigest.total_clicks ?? 0} تواصل
                                        </span>
                                    </div>
                                    {weeklyDigest.recommendation && (
                                        <p className="mt-2 rounded-xl bg-[#F8F9FC] p-3 text-xs font-bold text-zinc-700">
                                            {weeklyDigest.recommendation}
                                        </p>
                                    )}
                                    {Array.isArray(weeklyDigest.top_demand_areas) && weeklyDigest.top_demand_areas.length > 0 && (
                                        <div className="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                                            {weeklyDigest.top_demand_areas.map((area) => (
                                                <div key={area.area_id} className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-xs">
                                                    <p className="font-extrabold text-[#19326A]">{area.area_name}</p>
                                                    <p className="text-[11px] text-zinc-500">{area.city_name}</p>
                                                    <p className="mt-1 font-bold text-[#E68A2E] tabular-nums">{area.demand_score} تفاعل</p>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    )}

                    {tab === 'crm' && <VendorCrmPanel myAds={myAds} />}

                    {tab === 'analytics' && <VendorAnalyticsPanel />}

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
                            <h2 className="text-lg font-extrabold">إعلاناتي وأدوات المشاركة</h2>
                            <div className="mt-4 space-y-3">
                                {myAds.map((ad) => (
                                    <div key={ad.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-100 bg-[#F8F9FC] p-4">
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-bold text-[#18181B]">{ad.title}</p>
                                                {Boolean(ad.is_verified_listing) && (
                                                    <span className="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                                        إعلان موثّق
                                                    </span>
                                                )}
                                                {Boolean(ad.is_b2b_ready) && (
                                                    <span className="rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-bold text-[#19326A]">
                                                        جاهز لسكن الشركات B2B
                                                    </span>
                                                )}
                                                {(ad.availability_prompted_at || ad.auto_hidden_at) && (
                                                    <span className="rounded-full bg-[#FFF4E5] px-2.5 py-0.5 text-[11px] font-bold text-[#92400E]">
                                                        {ad.auto_hidden_at ? 'مخفي لعدم التأكيد' : 'بانتظار تأكيد التوفر'}
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-xs text-zinc-500 tabular-nums">
                                                المشاهدات: {ad.views_count ?? 0} | التواصل: {ad.contacts_count ?? 0} | واتساب: {ad.whatsapp_clicks ?? 0} | هاتف: {ad.phone_clicks ?? 0}
                                            </p>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            {(ad.availability_prompted_at || ad.auto_hidden_at) && (
                                                <button
                                                    type="button"
                                                    disabled={confirmingAdId === ad.id}
                                                    onClick={() => handleConfirmAvailability(ad.id)}
                                                    className="inline-flex h-10 items-center rounded-xl bg-emerald-600 px-3 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                                                >
                                                    {confirmingAdId === ad.id ? 'جاري التأكيد...' : 'نعم، ما زال متاحاً'}
                                                </button>
                                            )}
                                            <select
                                                aria-label="حالة توفر الإعلان"
                                                value={ad.availability_status || 'available'}
                                                onChange={(e) => handleAvailability(ad.id, e.target.value)}
                                                className="h-10 rounded-xl border border-[#E5E7EB] bg-white px-2.5 text-xs font-bold"
                                            >
                                                <option value="available">متاحة</option>
                                                <option value="reserved">محجوزة</option>
                                                <option value="rented">مؤجرة</option>
                                            </select>
                                            <button
                                                type="button"
                                                onClick={() => setEditingAd(ad)}
                                                className="inline-flex h-10 items-center gap-1 rounded-xl border border-[#E5E7EB] bg-white px-3 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                                            >
                                                <Pencil className="h-3.5 w-3.5" />
                                                <span>تعديل</span>
                                            </button>
                                            <button
                                                type="button"
                                                disabled={shareKitLoadingId === ad.id}
                                                onClick={() => openShareKit(ad.id)}
                                                className="inline-flex h-10 items-center gap-1.5 rounded-xl bg-[#19326A] px-3 text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                            >
                                                <Share2 className="h-3.5 w-3.5" />
                                                <span>{shareKitLoadingId === ad.id ? 'جاري التحميل...' : 'رابط المشاركة'}</span>
                                            </button>
                                            <button
                                                type="button"
                                                aria-label="حذف الإعلان"
                                                onClick={() => handleDeleteAd(ad.id)}
                                                className="inline-flex h-10 items-center gap-1 rounded-xl border border-rose-200 bg-white px-3 text-xs font-bold text-rose-600 transition hover:bg-rose-50"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                                <span>حذف</span>
                                            </button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {tab === 'matching' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 className="text-lg font-extrabold">المستأجرون المطابقون لوحداتك</h2>
                                <select
                                    aria-label="اختيار الوحدة لعرض المستأجرين المطابقين"
                                    value={selectedAdId}
                                    onChange={(e) => setSelectedAdId(e.target.value)}
                                    className="h-10 w-full max-w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold sm:w-auto"
                                >
                                    {myAds.length === 0 ? (
                                        <option value="">لا توجد إعلانات متاحة</option>
                                    ) : (
                                        myAds.map((a) => <option key={a.id} value={a.id}>{a.title}</option>)
                                    )}
                                </select>
                            </div>
                            <div className="mt-4 space-y-3">
                                {matchingTenants.length === 0 ? (
                                    <p className="text-xs text-zinc-500">لا توجد طلبات مستأجرين مطابقة لهذه الوحدة حالياً.</p>
                                ) : (
                                    matchingTenants.map((t) => (
                                        <div key={t.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#F8F9FC] p-4 text-sm">
                                            <div className="min-w-0">
                                                <p className="font-bold">{t.title || t.user?.name || 'مستأجر مطابق'}</p>
                                                <p className="text-xs text-zinc-500">تطابق {t.match_score ?? 90}%</p>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => handleInviteTenant(t.id)}
                                                className="h-10 shrink-0 rounded-xl bg-[#19326A] px-4 text-xs font-bold text-white"
                                            >
                                                دعوة للمعاينة
                                            </button>
                                        </div>
                                    ))
                                )}
                            </div>
                        </div>
                    )}

                    {tab === 'interactions' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">سجل طلبات التواصل</h2>
                            <div className="mt-4 space-y-2.5">
                                {interactions.map((item) => (
                                    <div key={item.id} className="rounded-xl border border-zinc-100 bg-[#F8F9FC] p-3.5 text-sm">
                                        <p className="font-bold">{item.ad_title || 'استفسار'}</p>
                                        <p className="text-xs text-zinc-600">{item.message || item.contact_type}</p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {tab === 'rooms' && (
                        <div className="space-y-6">
                            <form onSubmit={handlePublishRoom} className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <h2 className="text-lg font-extrabold text-[#19326A]">نشر / إعداد غرفة للإيجار</h2>
                                <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    <select
                                        aria-label="الإعلان المرتبط بالغرفة"
                                        value={roomForm.ad_id}
                                        onChange={(e) => setRoomForm({ ...roomForm, ad_id: e.target.value })}
                                        className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold"
                                    >
                                        <option value="">اختر الإعلان</option>
                                        {myAds.map((a) => (
                                            <option key={a.id} value={a.id}>
                                                {a.title}
                                            </option>
                                        ))}
                                    </select>
                                    <select
                                        aria-label="نوع الغرفة"
                                        value={roomForm.room_type}
                                        onChange={(e) => setRoomForm({ ...roomForm, room_type: e.target.value })}
                                        className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold"
                                    >
                                        <option value="private_room">غرفة خاصة</option>
                                        <option value="shared_room">غرفة مشتركة</option>
                                        <option value="master_suite">غرفة ماستر بحمام خاص</option>
                                        <option value="studio_partition">بارتشن / استوديو مقسم</option>
                                    </select>
                                    <input
                                        type="number"
                                        min={100}
                                        required
                                        aria-label="الإيجار الشهري للغرفة"
                                        placeholder="الإيجار الشهري (ج.م)"
                                        value={roomForm.monthly_rent}
                                        onChange={(e) => setRoomForm({ ...roomForm, monthly_rent: e.target.value })}
                                        className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                    />
                                    <input
                                        type="number"
                                        min={1}
                                        max={10}
                                        aria-label="عدد الأسرة"
                                        placeholder="عدد الأسرة"
                                        value={roomForm.bed_count}
                                        onChange={(e) => setRoomForm({ ...roomForm, bed_count: e.target.value })}
                                        className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                    />
                                    <select
                                        aria-label="تفضيل الساكن"
                                        value={roomForm.gender_preference}
                                        onChange={(e) => setRoomForm({ ...roomForm, gender_preference: e.target.value })}
                                        className="h-10 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold"
                                    >
                                        <option value="any">مفتوح للجميع</option>
                                        <option value="male_only">شباب فقط</option>
                                        <option value="female_only">بنات فقط</option>
                                    </select>
                                    <label className="flex h-10 cursor-pointer items-center gap-2 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold">
                                        <input
                                            type="checkbox"
                                            checked={roomForm.utilities_included}
                                            onChange={(e) => setRoomForm({ ...roomForm, utilities_included: e.target.checked })}
                                            className="h-4 w-4 accent-[#19326A]"
                                        />
                                        <span>شامل المرافق والإنترنت</span>
                                    </label>
                                </div>
                                <button type="submit" className="mt-4 h-10 rounded-xl bg-[#19326A] px-5 text-xs font-bold text-white transition hover:bg-[#122550]">
                                    نشر الغرفة في سوق الغرف
                                </button>
                            </form>

                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <h2 className="text-lg font-extrabold">طلبات استئجار الغرف</h2>
                                <div className="mt-4 space-y-3">
                                    {roomApps.length === 0 ? (
                                        <p className="text-xs font-semibold text-zinc-500">لا توجد طلبات استئجار غرف حالياً.</p>
                                    ) : (
                                        roomApps.map((app) => {
                                            const applicantUserId = app.applicant?.id || app.applicant_user_id;
                                            return (
                                                <div key={app.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#F8F9FC] p-4 text-sm">
                                                    <div>
                                                        <p className="font-bold">{app.applicant?.name || 'متقدم'} — توافق {app.compatibility_score}%</p>
                                                        <p className="text-xs text-zinc-500">{app.ad?.title}</p>
                                                    </div>
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        {applicantUserId && (
                                                            <button
                                                                type="button"
                                                                onClick={() => setRoomTrustTarget({ id: applicantUserId, name: app.applicant?.name })}
                                                                className="inline-flex min-h-[40px] items-center rounded-xl border border-[#E5E7EB] bg-white px-3 py-2 text-xs font-bold text-[#19326A]"
                                                            >
                                                                ملف الثقة
                                                            </button>
                                                        )}
                                                        {app.status === 'pending' ? (
                                                            <>
                                                                <button type="button" onClick={() => handleRoomDecision(app.id, true)} className="inline-flex min-h-[40px] items-center rounded-xl bg-[#19326A] px-3.5 py-2 text-xs font-bold text-white">
                                                                    قبول وإصدار عقد
                                                                </button>
                                                                <button type="button" onClick={() => handleRoomDecision(app.id, false)} className="inline-flex min-h-[40px] items-center rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-bold text-white">
                                                                    رفض
                                                                </button>
                                                            </>
                                                        ) : (
                                                            <span className="rounded-lg bg-[#EEF2FA] px-2.5 py-1 text-xs font-bold text-[#19326A]">
                                                                {{ pending: 'قيد المراجعة', accepted: 'مقبول', rejected: 'مرفوض', cancelled: 'ملغي' }[app.status] || app.status}
                                                            </span>
                                                        )}
                                                    </div>
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            </div>
                        </div>
                    )}

                    {tab === 'services' && <VendorServicesPanel myAds={myAds} onMsg={setMsg} />}

                    {tab === 'marketing' && (
                        <div className="space-y-6">
                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <h2 className="text-lg font-extrabold">باقات تسويق وتأجير الوحدة الفاضية</h2>
                                    <select
                                        aria-label="اختيار الوحدة لطلب باقة التسويق"
                                        value={selectedAdId}
                                        onChange={(e) => setSelectedAdId(e.target.value)}
                                        className="h-10 w-full max-w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold sm:w-auto"
                                    >
                                        {myAds.length === 0 ? (
                                            <option value="">لا توجد إعلانات متاحة</option>
                                        ) : (
                                            myAds.map((a) => <option key={a.id} value={a.id}>{a.title}</option>)
                                        )}
                                    </select>
                                </div>
                                <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    {marketingCatalog.length === 0 ? (
                                        <p className="col-span-full rounded-xl bg-[#F8F9FC] p-6 text-center text-xs font-semibold text-zinc-500">
                                            لا توجد باقات تسويق متاحة حالياً.
                                        </p>
                                    ) : (
                                        marketingCatalog.map((pkg) => {
                                            const pkgTitle = pkg.name || pkg.name_ar || pkg.code;
                                            const items = Array.isArray(pkg.included_items) ? pkg.included_items : [];
                                            const isSuccessFee = pkg.pricing_model === 'success_fee';
                                            return (
                                                <div key={pkg.code} className="flex flex-col justify-between rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-4">
                                                    <div>
                                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                                            <p className="font-extrabold text-[#18181B]">{pkgTitle}</p>
                                                            {pkg.featured_days ? (
                                                                <span className="rounded-full bg-[#FDF3E7] px-2 py-0.5 text-[11px] font-bold text-[#C9731C] tabular-nums">
                                                                    {pkg.featured_days} يوم تمييز
                                                                </span>
                                                            ) : null}
                                                        </div>
                                                        {items.length > 0 ? (
                                                            <ul className="mt-2.5 space-y-1 text-xs text-zinc-600">
                                                                {items.map((line, i) => (
                                                                    <li key={i} className="flex items-start gap-1.5">
                                                                        <span className="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#E68A2E]" />
                                                                        <span>{line}</span>
                                                                    </li>
                                                                ))}
                                                            </ul>
                                                        ) : (
                                                            pkg.description_ar && <p className="mt-1 text-xs text-zinc-600">{pkg.description_ar}</p>
                                                        )}
                                                        <p className="mt-3 text-base font-extrabold text-[#19326A] tabular-nums">
                                                            {isSuccessFee
                                                                ? `0 ج.م مقدم — رسوم نجاح ${pkg.success_fee_pct ?? 50}% عند التعاقد`
                                                                : `${Number(pkg.upfront_amount ?? pkg.price ?? 0).toLocaleString('ar-EG')} ج.م`}
                                                        </p>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => handleOrderMarketing(pkg.code)}
                                                        className="mt-4 min-h-[40px] rounded-xl bg-[#19326A] px-3 text-xs font-bold text-white transition hover:bg-[#122550]"
                                                    >
                                                        طلب الباقة للوحدة المحددة
                                                    </button>
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            </div>

                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <h3 className="text-base font-extrabold text-[#19326A]">سجل طلبات التسويق السابقة</h3>
                                {marketingOrders.length === 0 ? (
                                    <p className="mt-3 text-xs font-semibold text-zinc-500">لا توجد طلبات باقات تسويق سابقة.</p>
                                ) : (
                                    <div className="mt-3 space-y-2.5">
                                        {marketingOrders.map((ord) => {
                                            const pkgLabels = {
                                                rent_in_7_days: 'أجر وحدتك في 7 أيام',
                                                featured_boost: 'تمييز فائق للوحدة',
                                                professional_shoot: 'باقة التصوير والتسويق',
                                            };
                                            const ordStatusLabels = {
                                                pending_payment: 'بانتظار الدفع',
                                                active: 'نشط',
                                                in_progress: 'قيد التنفيذ',
                                                completed: 'مكتمل',
                                                cancelled: 'ملغي',
                                            };
                                            return (
                                                <div key={ord.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F8F9FC] p-3.5 text-xs">
                                                    <div>
                                                        <p className="font-extrabold text-[#18181B]">
                                                            {pkgLabels[ord.package_code] || ord.package_name || ord.package_code || 'باقة تسويق'}
                                                        </p>
                                                        <p className="text-zinc-500">{ord.ad?.title || `إعلان #${ord.ad_id}`}</p>
                                                    </div>
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-extrabold text-[#19326A] tabular-nums">
                                                            {ord.upfront_amount ?? ord.transaction?.amount ?? 0} ج.م
                                                        </span>
                                                        <span className="rounded-full bg-[#EEF2FA] px-2.5 py-0.5 font-bold text-[#19326A]">
                                                            {ordStatusLabels[ord.status] || ord.status}
                                                        </span>
                                                    </div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>
                        </div>
                    )}

                    {tab === 'reviews' && <VendorReviewsPanel />}

                    {tab === 'verification' && (
                        <div className="space-y-6">
                            <form onSubmit={handleVerificationSubmit} className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <h2 className="text-lg font-extrabold text-[#19326A]">
                                    {isOwner
                                        ? 'تقديم طلب توثيق أو شارة "مالك وليس وسيط"'
                                        : isCompanyOrDev
                                          ? 'توثيق الشركة العقارية أو المطور'
                                          : 'توثيق الهوية والاعتماد المهني'}
                                </h2>
                                <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <select
                                        aria-label="نوع التوثيق"
                                        value={verifyForm.verification_type}
                                        onChange={(e) => setVerifyForm({ ...verifyForm, verification_type: e.target.value })}
                                        className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold"
                                    >
                                        {isOwner && (
                                            <option value="ownership_proof">إثبات ملكية (لشارة مالك مباشر)</option>
                                        )}
                                        <option value="listing_proof">توثيق إعلان عقاري (إعلان موثّق)</option>
                                        <option value="identity_kyc">توثيق الهوية الشخصية</option>
                                        {isCompanyOrDev && (
                                            <option value="commercial_register">السجل التجاري للشركات</option>
                                        )}
                                    </select>
                                    {(verifyForm.verification_type === 'listing_proof' || verifyForm.verification_type === 'ownership_proof') ? (
                                        <select
                                            aria-label="اختيار الإعلان المراد توثيقه"
                                            value={verifyForm.ad_id}
                                            onChange={(e) => setVerifyForm({ ...verifyForm, ad_id: e.target.value })}
                                            className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm font-semibold"
                                        >
                                            <option value="">اختر الإعلان المراد توثيقه (اختياري للملكية)</option>
                                            {myAds.map((a) => (
                                                <option key={a.id} value={a.id}>{a.title}</option>
                                            ))}
                                        </select>
                                    ) : (
                                        <input
                                            type="text"
                                            aria-label="رقم المستند أو البطاقة"
                                            placeholder="رقم المستند / البطاقة"
                                            value={verifyForm.document_number}
                                            onChange={(e) => setVerifyForm({ ...verifyForm, document_number: e.target.value })}
                                            className="h-11 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-sm"
                                        />
                                    )}
                                </div>
                                <label className="mt-3 flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-[#19326A]/40 bg-[#EEF2FA]/50 py-4 text-xs font-bold text-[#19326A] focus-within:ring-2 focus-within:ring-[#19326A]">
                                    <Upload className="h-4 w-4" />
                                    <span>{verifyForm.document_file ? verifyForm.document_file.name : 'إرفاق صورة المستند'}</span>
                                    <input
                                        type="file"
                                        accept="image/*,.pdf"
                                        className="sr-only"
                                        onChange={(e) => setVerifyForm({ ...verifyForm, document_file: e.target.files?.[0] || null })}
                                    />
                                </label>
                                <button type="submit" className="mt-4 min-h-[40px] rounded-xl bg-[#19326A] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#122550]">
                                    إرسال طلب التوثيق
                                </button>
                            </form>

                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <h3 className="text-base font-extrabold">سجل طلبات التوثيق</h3>
                                <div className="mt-3 space-y-2.5">
                                    {verifications.length === 0 ? (
                                        <p className="text-xs font-semibold text-zinc-500">لم تقم بتقديم أي طلب توثيق بعد.</p>
                                    ) : (
                                        verifications.map((v) => {
                                            const vTypeLabels = {
                                                ownership_proof: 'إثبات ملكية (مالك مباشر)',
                                                listing_proof: 'توثيق إعلان عقاري (إعلان موثّق)',
                                                identity_kyc: 'توثيق الهوية الشخصية',
                                                commercial_register: 'السجل التجاري للشركات',
                                            };
                                            const vStatusLabels = {
                                                pending: 'قيد المراجعة',
                                                approved: 'معتمد',
                                                rejected: 'مرفوض',
                                            };
                                            return (
                                                <div key={v.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F8F9FC] p-3.5 text-sm">
                                                    <span className="font-bold">{vTypeLabels[v.verification_type] || v.verification_type}</span>
                                                    <span className="rounded-lg bg-[#EEF2FA] px-2.5 py-1 text-xs font-bold text-[#19326A]">
                                                        {vStatusLabels[v.status] || v.status}
                                                    </span>
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            </div>
                        </div>
                    )}

                    {tab === 'plans' && <VendorBillingPanel plans={plans} onMsg={setMsg} />}

                    {tab === 'settings' && <VendorProfileSettingsPanel />}

                    {tab === 'ai' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="flex items-center gap-2 text-lg font-extrabold">
                                <Bot className="h-5 w-5 text-[#19326A]" />
                                مساعد المعلن الذكي
                            </h2>
                            <form onSubmit={askVendorAi} className="mt-4 flex flex-col gap-2 sm:flex-row">
                                <input
                                    type="text"
                                    aria-label="سؤال مساعد المعلن الذكي"
                                    value={aiPrompt}
                                    onChange={(e) => setAiPrompt(e.target.value)}
                                    placeholder="اسأل عن أداء إعلاناتك أو كيفية تحسين المشاهدات..."
                                    className="h-11 min-w-0 flex-1 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-sm"
                                />
                                <button type="submit" className="h-11 rounded-xl bg-[#19326A] px-5 text-sm font-bold text-white">
                                    تحليل
                                </button>
                            </form>
                            {aiReply && <div className="mt-4 rounded-xl bg-[#F8F9FC] p-4 text-sm leading-relaxed">{aiReply}</div>}
                        </div>
                    )}
                        </motion.div>
                    </AnimatePresence>
                    </DashboardTabErrorBoundary>
                </div>
            </div>

            <AnimatePresence>
                {roomTrustTarget && (
                    <TenantTrustModal
                        userId={roomTrustTarget.id}
                        userName={roomTrustTarget.name}
                        onClose={() => setRoomTrustTarget(null)}
                    />
                )}
            </AnimatePresence>

            <AnimatePresence>
                {editingAd && (
                    <EditAdModal
                        ad={editingAd}
                        onClose={() => setEditingAd(null)}
                        onSaved={(updated, apiMsg) => {
                            setMyAds((prev) =>
                                prev.map((item) => (Number(item.id) === Number(updated.id) ? { ...item, ...updated } : item))
                            );
                            setEditingAd(null);
                            setMsg(apiMsg || 'تم تحديث بيانات الإعلان بنجاح.');
                        }}
                    />
                )}
            </AnimatePresence>

            <AnimatePresence>
                {shareKit && (
                    <motion.div
                        role="dialog"
                        aria-modal="true"
                        aria-label="أدوات المشاركة الاحترافية"
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        onClick={closeShareKit}
                        className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                    >
                        <motion.div
                            initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, y: 8 }}
                            transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                            onClick={(e) => e.stopPropagation()}
                            className="max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"
                        >
                            {(() => {
                                const directUrl = shareKit.links?.direct_url || shareKit.share_url || '';
                                const whatsappUrl = shareKit.links?.whatsapp_url || '';
                                const facebookUrl = shareKit.links?.facebook_url || '';
                                const whatsappCopy = shareKit.copy?.whatsapp_copy || '';
                                const facebookCopy = shareKit.copy?.facebook_copy || '';
                                const totals = shareKit.analytics?.totals || {};

                                return (
                                    <>
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <h3 className="text-lg font-extrabold text-[#19326A]">أدوات المشاركة الاحترافية</h3>
                                                {shareKit.ad?.title && (
                                                    <p className="mt-0.5 break-words text-xs font-bold text-zinc-500">{shareKit.ad.title}</p>
                                                )}
                                            </div>
                                            {directUrl && (
                                                <a
                                                    href={directUrl}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex min-h-[40px] shrink-0 items-center gap-1.5 rounded-xl border border-[#E5E7EB] px-3 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                                                >
                                                    <ExternalLink className="h-3.5 w-3.5" />
                                                    <span>فتح الصفحة</span>
                                                </a>
                                            )}
                                        </div>

                                        {shareKitFeedback && (
                                            <div
                                                role="status"
                                                aria-live="polite"
                                                className="mt-3 flex items-center gap-2 rounded-xl bg-[#EEF2FA] px-3 py-2 text-xs font-bold text-[#19326A]"
                                            >
                                                <CheckCircle2 className="h-4 w-4 shrink-0" />
                                                <span>{shareKitFeedback}</span>
                                            </div>
                                        )}

                                        <div className="mt-4 space-y-2.5">
                                            <div>
                                                <p className="mb-1 text-xs font-bold text-zinc-600">الرابط المباشر للوحدة</p>
                                                <div className="flex items-center gap-2 rounded-xl bg-[#F8F9FC] p-2.5 text-xs">
                                                    <span dir="ltr" className="min-w-0 flex-1 truncate font-bold text-[#19326A]">
                                                        {directUrl || 'غير متوفر'}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        aria-label="نسخ الرابط المباشر"
                                                        disabled={!directUrl}
                                                        onClick={() => copyText(directUrl, 'تم نسخ الرابط المباشر للوحدة.')}
                                                        className="inline-flex h-10 min-w-[40px] shrink-0 items-center justify-center rounded-lg bg-[#19326A] text-white transition hover:bg-[#122550] disabled:opacity-50"
                                                    >
                                                        <Copy className="h-4 w-4" />
                                                    </button>
                                                </div>
                                            </div>

                                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                <button
                                                    type="button"
                                                    disabled={!whatsappUrl}
                                                    onClick={() => copyText(whatsappUrl, 'تم نسخ رابط تتبع واتساب.')}
                                                    className="flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold text-[#18181B] transition hover:border-[#19326A] disabled:opacity-50"
                                                >
                                                    <Copy className="h-3.5 w-3.5 text-emerald-700" />
                                                    <span>نسخ رابط واتساب</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={!facebookUrl}
                                                    onClick={() => copyText(facebookUrl, 'تم نسخ رابط تتبع فيسبوك.')}
                                                    className="flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold text-[#18181B] transition hover:border-[#19326A] disabled:opacity-50"
                                                >
                                                    <Copy className="h-3.5 w-3.5 text-[#19326A]" />
                                                    <span>نسخ رابط فيسبوك</span>
                                                </button>
                                            </div>
                                        </div>

                                        {whatsappCopy && (
                                            <div className="mt-4">
                                                <div className="mb-1 flex items-center justify-between gap-2">
                                                    <p className="text-xs font-bold text-zinc-600">نص جاهز للنشر على واتساب</p>
                                                    <button
                                                        type="button"
                                                        onClick={() => copyText(whatsappCopy, 'تم نسخ نص مشاركة واتساب.')}
                                                        className="inline-flex min-h-[40px] items-center rounded-lg px-2.5 text-xs font-bold text-[#19326A] hover:underline"
                                                    >
                                                        نسخ النص
                                                    </button>
                                                </div>
                                                <pre className="overflow-x-auto whitespace-pre-wrap break-words [overflow-wrap:anywhere] rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 font-sans text-xs leading-relaxed text-zinc-700">
                                                    {whatsappCopy}
                                                </pre>
                                            </div>
                                        )}

                                        {facebookCopy && (
                                            <div className="mt-3">
                                                <div className="mb-1 flex items-center justify-between gap-2">
                                                    <p className="text-xs font-bold text-zinc-600">نص جاهز لمنشورات فيسبوك</p>
                                                    <button
                                                        type="button"
                                                        onClick={() => copyText(facebookCopy, 'تم نسخ نص منشور فيسبوك.')}
                                                        className="inline-flex min-h-[40px] items-center rounded-lg px-2.5 text-xs font-bold text-[#19326A] hover:underline"
                                                    >
                                                        نسخ النص
                                                    </button>
                                                </div>
                                                <pre className="overflow-x-auto whitespace-pre-wrap break-words [overflow-wrap:anywhere] rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 font-sans text-xs leading-relaxed text-zinc-700">
                                                    {facebookCopy}
                                                </pre>
                                            </div>
                                        )}

                                        <div className="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-[#F8F9FC] p-3 text-center">
                                            <div>
                                                <p className="text-[11px] font-semibold text-zinc-500">مشاهدات الرابط</p>
                                                <p className="mt-0.5 text-base font-extrabold text-[#19326A] tabular-nums">
                                                    {totals.views_count ?? 0}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-[11px] font-semibold text-zinc-500">كليكات واتساب</p>
                                                <p className="mt-0.5 text-base font-extrabold text-emerald-700 tabular-nums">
                                                    {totals.whatsapp_clicks ?? 0}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-[11px] font-semibold text-zinc-500">كليكات الهاتف</p>
                                                <p className="mt-0.5 text-base font-extrabold text-[#E68A2E] tabular-nums">
                                                    {totals.phone_clicks ?? 0}
                                                </p>
                                            </div>
                                        </div>

                                        <button
                                            type="button"
                                            onClick={closeShareKit}
                                            className="mt-4 min-h-[40px] w-full rounded-xl border border-[#E5E7EB] py-2.5 text-sm font-bold text-zinc-700 transition hover:bg-zinc-50"
                                        >
                                            إغلاق
                                        </button>
                                    </>
                                );
                            })()}
                        </motion.div>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
