import React, { Component, useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Link, useSearchParams } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import {
    AlertTriangle,
    Award,
    BarChart3,
    BedDouble,
    Bot,
    Calendar,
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
    X,
} from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';
import { dashboardApi } from '../../api/modules/dashboardApi';
import { publicApi } from '../../api/modules/publicApi';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAppConfig } from '../../contexts/AppContext';
import { useAuth } from '../../contexts/AuthContext';
import { ADVERTISER_ROLE_LABELS } from '../../constants/advertiserRoles';
import AdCreateWizard from '../../components/dashboard/AdCreateWizard';
import AdBulkImportPanel from '../../components/dashboard/AdBulkImportPanel';
import OnboardingGuideStrip from '../../components/ui/OnboardingGuideStrip';
import FormattedAiText from '../../components/ui/FormattedAiText';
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
    'import',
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

const VERIFICATION_DOC_GUIDES = {
    ownership_proof: {
        title: 'المستند المطلوب لإثبات الملكية (شارة مالك مباشر)',
        description:
            'ارفع صورة واضحة لعقد التمليك أو توكيل رسمي أو إيصال مرافق حديث (كهرباء / غاز / مياه) باسمك لإثبات ملكية الوحدة.',
    },
    listing_proof: {
        title: 'المستند المطلوب لتوثيق الإعلان (إعلان موثّق)',
        description:
            'ارفع مستنداً يخص الإعلان المختار مثل إيصال مرافق بنفس العنوان أو صفحة العقد الموضح بها العنوان أو تفويض من المالك.',
    },
    identity_kyc: {
        title: 'المستند المطلوب لتوثيق الهوية الشخصية',
        description:
            'ارفع صورة واضحة لبطاقة الرقم القومي (الوجه الأمامي) أو جواز السفر لتوثيق هويتك كمعلن معتمد.',
    },
    commercial_register: {
        title: 'المستند المطلوب للسجل التجاري للشركات',
        description:
            'ارفع صورة واضحة للسجل التجاري الساري أو البطاقة الضريبية للشركة أو المكتب العقاري.',
    },
};

export default function VendorDashboardPage() {
    const [searchParams, setSearchParams] = useSearchParams();
    const { paymobEnabled, fawryEnabled, isFeatureLive } = useAppConfig();
    const { user, isVendor, advertiserRole, vendorMarketplace } = useAuth();
    const reduceMotion = useReducedMotion();
    const isCompanyOrDev = advertiserRole === 'company' || advertiserRole === 'developer';
    const isRoomHost = advertiserRole === 'room_host';
    const isBroker = advertiserRole === 'broker';
    const isOwner = !isCompanyOrDev && !isRoomHost && !isBroker;
    const requestedTab = searchParams.get('tab');
    const [tab, setTab] = useState(() => (VALID_TABS.has(requestedTab) ? requestedTab : 'overview'));
    const [createInRoomMode, setCreateInRoomMode] = useState(false);

    useEffect(() => {
        if (VALID_TABS.has(requestedTab)) {
            setTab(requestedTab);
            if (requestedTab !== 'create') {
                setCreateInRoomMode(false);
            }
        }
    }, [requestedTab]);

    const selectTab = (nextTab, clearMsg = true) => {
        if (nextTab !== 'create') {
            setCreateInRoomMode(false);
        }
        setTab(nextTab);
        if (clearMsg) {
            setMsg('');
        }
        setSearchParams(nextTab === 'overview' ? {} : { tab: nextTab }, { replace: true });
    };
    const [stats, setStats] = useState(null);
    const [statsLoading, setStatsLoading] = useState(true);
    const [paymentChannels, setPaymentChannels] = useState({});
    const [marketingProofFile, setMarketingProofFile] = useState(null);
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
    const [aiPrompt, setAiPrompt] = useState('');
    const [aiLoading, setAiLoading] = useState(false);
    const [aiHistory, setAiHistory] = useState([]);
    const [aiInputError, setAiInputError] = useState('');
    const [msg, setMsg] = useState('');
    const [weeklyDigest, setWeeklyDigest] = useState(null);
    const [confirmingAdId, setConfirmingAdId] = useState(null);
    const [renewingAdId, setRenewingAdId] = useState(null);
    const [marketingAddons, setMarketingAddons] = useState([]);
    const [marketingModalPkg, setMarketingModalPkg] = useState(null);
    const [selectedMarketingAddons, setSelectedMarketingAddons] = useState([]);
    const [marketingMethod, setMarketingMethod] = useState('instapay');
    const [marketingNotes, setMarketingNotes] = useState('');
    const [marketingSubmitting, setMarketingSubmitting] = useState(false);
    const [marketingModalError, setMarketingModalError] = useState('');
    const [inviteNotes, setInviteNotes] = useState({});
    const [invitingProfileId, setInvitingProfileId] = useState(null);
    const [matchingLoading, setMatchingLoading] = useState(false);
    const [pendingDeleteAd, setPendingDeleteAd] = useState(null);
    const [deletingAdId, setDeletingAdId] = useState(null);
    const [deleteModalError, setDeleteModalError] = useState('');
    const [inviteModalTarget, setInviteModalTarget] = useState(null);
    const [invitePreferredAt, setInvitePreferredAt] = useState('');
    const [inviteCustomMessage, setInviteCustomMessage] = useState('');
    const [inviteModalError, setInviteModalError] = useState('');
    const deleteDialogRef = useRef(null);
    const inviteDialogRef = useRef(null);

    useEffect(() => {
        if (!pendingDeleteAd) {
            setDeleteModalError('');
            return undefined;
        }
        deleteDialogRef.current?.focus();
        const onKeyDown = (e) => {
            if (e.key === 'Escape' && !deletingAdId) setPendingDeleteAd(null);
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [pendingDeleteAd, deletingAdId]);

    useEffect(() => {
        if (!inviteModalTarget) return undefined;
        inviteDialogRef.current?.focus();
        const onKeyDown = (e) => {
            if (e.key === 'Escape' && !invitingProfileId) setInviteModalTarget(null);
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [inviteModalTarget, invitingProfileId]);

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
        if (!user || !isVendor) {
            setStatsLoading(false);
            return;
        }
        setStatsLoading(true);
        dashboardApi
            .getStats()
            .then((r) => setStats(r?.data || null))
            .catch(() => {})
            .finally(() => setStatsLoading(false));
        dashboardApi.getWeeklyDigest().then((r) => setWeeklyDigest(r?.data || null)).catch(() => {});
        dashboardApi
            .getMyAds()
            .then((r) => {
                const list = Array.isArray(r?.data) ? r.data : [];
                setMyAds(list);
                if (list[0]) {
                    setSelectedAdId((prev) => prev || String(list[0].id));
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
                    setMarketingAddons(Array.isArray(r?.data?.addons) ? r.data.addons : []);
                })
                .catch(() => {
                    setMarketingCatalog([]);
                    setMarketingAddons([]);
                });
            dashboardApi.getMarketingOrders().then((r) => setMarketingOrders(Array.isArray(r?.data) ? r.data : [])).catch(() => {});
            dashboardApi
                .getSubscription()
                .then((r) => {
                    if (r?.data?.payment_channels) {
                        setPaymentChannels(r.data.payment_channels);
                    }
                })
                .catch(() => {});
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
            setMatchingLoading(true);
            dashboardApi
                .getMatchingTenants(selectedAdId)
                .then((r) => {
                    const list = Array.isArray(r?.data?.matching_tenants)
                        ? r.data.matching_tenants
                        : Array.isArray(r?.data)
                          ? r.data
                          : [];
                    setMatchingTenants(list);
                })
                .catch(() => setMatchingTenants([]))
                .finally(() => setMatchingLoading(false));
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

    const handleRenewAd = async (adId) => {
        setRenewingAdId(adId);
        try {
            const res = await adsApi.renew(adId);
            const updated = res?.data;
            if (updated) {
                setMyAds((prev) =>
                    prev.map((a) =>
                        Number(a.id) === Number(adId)
                            ? { ...a, status: updated.status, expires_at: updated.expires_at, auto_hidden_at: null }
                            : a
                    )
                );
            }
            setMsg(res?.message || 'تم تجديد الإعلان لمدة 90 يوماً بنجاح.');
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر تجديد الإعلان.');
        } finally {
            setRenewingAdId(null);
        }
    };

    const confirmDeleteAd = async () => {
        if (!pendingDeleteAd) return;
        const targetId = pendingDeleteAd.id;
        setDeletingAdId(targetId);
        setDeleteModalError('');
        try {
            await adsApi.destroy(targetId);
            setMyAds((prev) => prev.filter((item) => Number(item.id) !== Number(targetId)));
            setPendingDeleteAd(null);
            setMsg('تم حذف الإعلان بنجاح.');
        } catch (err) {
            const errText = err?.response?.data?.message || 'تعذر حذف الإعلان.';
            setDeleteModalError(errText);
            setMsg(errText);
        } finally {
            setDeletingAdId(null);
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

    const openMarketingModal = (pkg) => {
        if (!selectedAdId) {
            setMsg('أضف إعلاناً أولاً ثم اختره لطلب باقة التسويق.');
            return;
        }
        setMarketingModalPkg(pkg);
        setSelectedMarketingAddons([]);
        setMarketingMethod('instapay');
        setMarketingProofFile(null);
        setMarketingNotes('');
        setMarketingModalError('');
    };

    const toggleMarketingAddon = (code) => {
        setSelectedMarketingAddons((prev) =>
            prev.includes(code) ? prev.filter((item) => item !== code) : [...prev, code]
        );
    };

    const marketingBasePrice = Number(marketingModalPkg?.upfront_amount ?? marketingModalPkg?.price ?? 0);
    const marketingAddonsTotal = marketingAddons
        .filter((a) => selectedMarketingAddons.includes(a.code))
        .reduce((sum, a) => sum + Number(a.price || 0), 0);
    const marketingGrandTotal = marketingBasePrice + marketingAddonsTotal;
    const isMarketingManualMethod =
        marketingGrandTotal > 0 && (marketingMethod === 'instapay' || marketingMethod === 'vodafone_cash');
    const activeMarketingTransferTarget =
        marketingMethod === 'vodafone_cash' ? paymentChannels?.vodafone_cash : paymentChannels?.instapay;

    const handleSubmitMarketingOrder = async (e) => {
        e.preventDefault();
        if (!selectedAdId || !marketingModalPkg) {
            return;
        }
        if (isMarketingManualMethod && !marketingProofFile) {
            setMarketingModalError('يرجى إرفاق صورة إيصال التحويل لتأكيد طلب باقة التسويق.');
            return;
        }
        setMarketingModalError('');
        setMarketingSubmitting(true);
        try {
            const fd = new FormData();
            fd.append('ad_id', String(selectedAdId));
            fd.append('package_code', marketingModalPkg.code);
            selectedMarketingAddons.forEach((code) => fd.append('addons[]', code));
            fd.append('method', marketingGrandTotal <= 0 ? 'cash' : marketingMethod);
            if (marketingNotes.trim()) {
                fd.append('notes', marketingNotes.trim());
            }
            if (isMarketingManualMethod && marketingProofFile) {
                fd.append('proof_image', marketingProofFile);
            }
            const res = await dashboardApi.createMarketingOrder(fd);
            const paymentUrl = res?.data?.payment?.payment_url || res?.data?.payment_url;
            if (paymentUrl) {
                window.open(paymentUrl, '_blank', 'noopener');
            }
            const paymentMsg = res?.data?.payment?.message;
            setMsg(paymentMsg || res?.message || 'تم إنشاء طلب باقة تسويق الوحدة الفاضية بنجاح.');
            setMarketingModalPkg(null);
            setMarketingProofFile(null);
            dashboardApi
                .getMarketingOrders()
                .then((r) => setMarketingOrders(Array.isArray(r?.data) ? r.data : []))
                .catch(() => {});
        } catch (err) {
            setMarketingModalError(err?.response?.data?.message || 'تعذر إنشاء طلب باقة التسويق.');
        } finally {
            setMarketingSubmitting(false);
        }
    };

    const openInviteModal = (tenant) => {
        const profileId = tenant.match_profile_id ?? tenant.id;
        setInviteModalTarget({
            profileId,
            tenantName: tenant.tenant_first_name || tenant.user?.name || 'مستأجر جاد',
            requestTitle: tenant.request_title || '',
        });
        setInvitePreferredAt('');
        setInviteCustomMessage(inviteNotes[profileId] || '');
        setInviteModalError('');
    };

    const handleInviteTenant = async (e) => {
        e.preventDefault();
        if (!selectedAdId || !inviteModalTarget?.profileId) return;
        const { profileId } = inviteModalTarget;
        const parts = [];
        if (invitePreferredAt) {
            parts.push(`الموعد المقترح للمعاينة: ${invitePreferredAt.replace('T', ' ')}`);
        }
        if (inviteCustomMessage.trim()) {
            parts.push(inviteCustomMessage.trim());
        }
        const combinedMessage = parts.join('\n').trim();

        setInvitingProfileId(profileId);
        setInviteModalError('');
        try {
            await dashboardApi.inviteTenant(selectedAdId, {
                match_profile_id: profileId,
                ...(combinedMessage ? { message: combinedMessage } : {}),
            });
            setMatchingTenants((prev) =>
                prev.map((item) =>
                    Number(item.match_profile_id ?? item.id) === Number(profileId)
                        ? {
                              ...item,
                              already_invited: true,
                              invitation_status: 'sent',
                              invitation_message: combinedMessage || null,
                          }
                        : item
                )
            );
            setInviteNotes((prev) => ({ ...prev, [profileId]: '' }));
            setInviteModalTarget(null);
            setMsg('تم إرسال الدعوة للمستأجر المطابق بنجاح.');
        } catch (err) {
            setInviteModalError(err?.response?.data?.message || 'تعذر إرسال الدعوة.');
        } finally {
            setInvitingProfileId(null);
        }
    };

    const handleRoomDecision = async (appId, accept) => {
        try {
            if (accept) {
                const res = await featuresApi.acceptRoomApplication(appId);
                setMsg(
                    res?.message ||
                        (isFeatureLive('electronic_contracts')
                            ? 'تم قبول طلب الغرفة وإصدار العقد تلقائياً.'
                            : 'تم قبول الطلب بنجاح ويمكنك الآن التواصل مع المستأجر لتحديد المعاينة.')
                );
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

    const runVendorAiQuery = async (promptText) => {
        const clean = String(promptText || '').trim();
        if (!clean || aiLoading) return;
        const nowTime = new Date().toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
        setAiInputError('');
        setAiLoading(true);
        setAiHistory((prev) => [...prev, { role: 'user', text: clean, time: nowTime }]);
        setAiPrompt('');
        try {
            const res = await dashboardApi.chatVendor(clean);
            const answer = res?.data?.reply || res?.data?.answer || 'تم التحليل.';
            const replyTime = new Date().toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
            setAiHistory((prev) => [...prev, { role: 'assistant', text: answer, time: replyTime }]);
        } catch (err) {
            const errText = err?.response?.data?.message || 'خدمة مساعد المعلن غير متاحة لصلاحياتك الحالية.';
            const errTime = new Date().toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
            setAiHistory((prev) => [...prev, { role: 'assistant', text: errText, time: errTime }]);
        } finally {
            setAiLoading(false);
        }
    };

    const askVendorAi = (e) => {
        e.preventDefault();
        if (!String(aiPrompt || '').trim()) {
            setAiInputError('اكتب سؤالك أولاً.');
            return;
        }
        runVendorAiQuery(aiPrompt);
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

    useEffect(() => {
        if (!marketingModalPkg) return undefined;
        const onKeyDown = (e) => {
            if (e.key === 'Escape' && !marketingSubmitting) {
                setMarketingModalPkg(null);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [marketingModalPkg, marketingSubmitting]);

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
        ...(isCompanyOrDev || isBroker ? [{ id: 'crm', group: 'management', label: 'CRM العملاء والمهتمين', icon: Users }] : []),
        { id: 'create', group: 'management', label: 'إضافة إعلان جديد', icon: PlusCircle },
        { id: 'import', group: 'management', label: 'استيراد من Excel', icon: Upload },
        { id: 'ads', group: 'management', label: 'إعلاناتي وأدوات المشاركة', icon: Megaphone },
        { id: 'rooms', group: 'management', label: 'إيجار الغرف وطلبات الاستئجار', icon: BedDouble },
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
        <div className="w-full px-4 py-8 sm:px-6 lg:px-8 2xl:px-10">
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

                    <div className="mt-3 space-y-2.5 lg:hidden">
                        <label htmlFor="vendor-mobile-tab-select" className="sr-only">
                            اختر قسم لوحة المعلن
                        </label>
                        <select
                            id="vendor-mobile-tab-select"
                            aria-label="اختر قسم لوحة المعلن"
                            value={tab}
                            onChange={(e) => selectTab(e.target.value)}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-extrabold text-[#19326A] outline-none focus:border-[#19326A]"
                        >
                            {navGroups.map((grp) => {
                                const groupItems = navItems.filter((item) => item.group === grp.key);
                                if (groupItems.length === 0) return null;
                                return (
                                    <optgroup key={grp.key} label={grp.title}>
                                        {groupItems.map((item) => (
                                            <option key={item.id} value={item.id}>
                                                {item.label}
                                            </option>
                                        ))}
                                    </optgroup>
                                );
                            })}
                        </select>
                        <nav aria-label="اختصارات لوحة المعلن" className="flex flex-wrap gap-1.5">
                            {navItems
                                .filter((item) => ['overview', 'create', 'ads', 'crm'].includes(item.id))
                                .map((item) => {
                                    const Icon = item.icon;
                                    return (
                                        <button
                                            key={item.id}
                                            type="button"
                                            onClick={() => selectTab(item.id)}
                                            className={`inline-flex min-h-[38px] items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold transition ${
                                                tab === item.id
                                                    ? 'bg-[#19326A] text-white'
                                                    : 'border border-[#E5E7EB] bg-[#F8F9FC] text-zinc-700'
                                            }`}
                                        >
                                            <Icon className="h-3.5 w-3.5 shrink-0" />
                                            <span>{item.id === 'ads' ? 'إعلاناتي' : item.id === 'crm' ? 'العملاء' : item.label}</span>
                                        </button>
                                    );
                                })}
                        </nav>
                    </div>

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
                            <OnboardingGuideStrip
                                storageKey="ejarku_vendor_guide_dismissed_v1"
                                badge="دليل المعلن السريع"
                                title="3 أدوات تساعدك تأجّر وحدتك أسرع"
                                containerClassName="w-full"
                                onAction={(nextTab) => selectTab(nextTab)}
                                items={[
                                    {
                                        id: 'verification',
                                        icon: ShieldCheck,
                                        label: 'توثيق المالك المباشر',
                                        hint: 'فعّل شارة مالك مباشر لزيادة ثقة المستأجرين في وحدتك',
                                        actionValue: 'verification',
                                    },
                                    {
                                        id: 'share',
                                        icon: Share2,
                                        label: 'رابط مشاركة مستقل',
                                        hint: 'شارك وحدتك على واتساب وفيسبوك بدون ظهور إعلانات منافسين',
                                        actionValue: 'ads',
                                    },
                                    {
                                        id: 'matching',
                                        icon: Sparkles,
                                        label: 'المستأجرين المطابقين',
                                        hint: 'شوف طلبات المستأجرين الجادين وابعتلهم دعوة معاينة',
                                        actionValue: 'matching',
                                    },
                                ]}
                            />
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
                                    {statsLoading ? (
                                        <div className="mt-3 h-7 w-14 animate-pulse rounded-lg bg-zinc-200" />
                                    ) : (
                                        <p className="mt-2 text-3xl font-extrabold text-[#19326A] tabular-nums">{stats?.ads?.total ?? stats?.total_ads ?? myAds.length}</p>
                                    )}
                                </div>
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 xl:p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-zinc-500">إجمالي المشاهدات</p>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FDF3E7] text-[#E68A2E]">
                                            <Eye className="h-4 w-4" />
                                        </span>
                                    </div>
                                    {statsLoading ? (
                                        <div className="mt-3 h-7 w-14 animate-pulse rounded-lg bg-zinc-200" />
                                    ) : (
                                        <p className="mt-2 text-3xl font-extrabold text-[#E68A2E] tabular-nums">{stats?.ads?.total_views ?? stats?.total_views ?? 0}</p>
                                    )}
                                </div>
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 xl:p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-zinc-500">إجمالي التواصل</p>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-zinc-100 text-[#18181B]">
                                            <MessageSquare className="h-4 w-4" />
                                        </span>
                                    </div>
                                    {statsLoading ? (
                                        <div className="mt-3 h-7 w-14 animate-pulse rounded-lg bg-zinc-200" />
                                    ) : (
                                        <p className="mt-2 text-3xl font-extrabold text-[#18181B] tabular-nums">{stats?.ads?.total_contacts ?? stats?.total_contacts ?? 0}</p>
                                    )}
                                </div>
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 xl:p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-zinc-500">كليكات الواتساب</p>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                            <MessageCircle className="h-4 w-4" />
                                        </span>
                                    </div>
                                    {statsLoading ? (
                                        <div className="mt-3 h-7 w-14 animate-pulse rounded-lg bg-zinc-200" />
                                    ) : (
                                        <p className="mt-2 text-3xl font-extrabold text-emerald-700 tabular-nums">{stats?.clicks?.whatsapp_clicks ?? 0}</p>
                                    )}
                                </div>
                                <div className="rounded-2xl border border-[#E5E7EB] bg-white p-5 xl:p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-zinc-500">كليكات الهاتف</p>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A]">
                                            <Phone className="h-4 w-4" />
                                        </span>
                                    </div>
                                    {statsLoading ? (
                                        <div className="mt-3 h-7 w-14 animate-pulse rounded-lg bg-zinc-200" />
                                    ) : (
                                        <p className="mt-2 text-3xl font-extrabold text-[#19326A] tabular-nums">{stats?.clicks?.phone_clicks ?? 0}</p>
                                    )}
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
                                            onClick={() => selectTab('ads')}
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
                                                onClick={() => selectTab('create')}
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
                                                    {(() => {
                                                        const count = Number(stats?.usage?.featured_count ?? 0);
                                                        const limit = Number(stats?.limits?.featured_limit ?? 0);
                                                        if (limit > 0) return `${count} / ${limit}`;
                                                        return count > 0 ? `${count} نشط (شراء فردي)` : '0';
                                                    })()}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            onClick={() => selectTab('create')}
                                            className="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#19326A] px-3 text-xs font-bold text-white transition hover:bg-[#122550]"
                                        >
                                            <PlusCircle className="h-3.5 w-3.5" />
                                            <span>إضافة إعلان</span>
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => selectTab('crm')}
                                            className="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]"
                                        >
                                            <Users className="h-3.5 w-3.5" />
                                            <span>إدارة العملاء</span>
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => selectTab('analytics')}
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
                            key={createInRoomMode ? 'wizard-room' : 'wizard-standard'}
                            initialRoomMode={createInRoomMode}
                            onCreated={(createdAd) => {
                                setCreateInRoomMode(false);
                                dashboardApi
                                    .getMyAds()
                                    .then((r) => {
                                        const list = Array.isArray(r?.data) ? r.data : [];
                                        setMyAds(list);
                                        if (createdAd?.id) {
                                            setSelectedAdId(String(createdAd.id));
                                        }
                                    })
                                    .catch(() => {});
                                selectTab('ads', false);
                                setMsg('تم نشر الإعلان بنجاح وهو قيد المراجعة من الإدارة.');
                            }}
                        />
                    )}

                    {tab === 'import' && (
                        <AdBulkImportPanel
                            onImported={(result) => {
                                dashboardApi
                                    .getMyAds()
                                    .then((r) => {
                                        const list = Array.isArray(r?.data) ? r.data : [];
                                        setMyAds(list);
                                    })
                                    .catch(() => {});
                                setMsg(`تم استيراد ${result?.imported_count || 0} إعلان بنجاح في حسابك.`);
                            }}
                        />
                    )}

                    {tab === 'ads' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <h2 className="text-lg font-extrabold">إعلاناتي وأدوات المشاركة</h2>
                            <div className="mt-4 space-y-3">
                                {myAds.map((ad) => {
                                    const statusBadge = {
                                        active: { label: 'نشط', cls: 'bg-[#ECFDF5] text-[#0F766E]' },
                                        pending: { label: 'قيد المراجعة', cls: 'bg-[#FFF4E5] text-[#92400E]' },
                                        rejected: { label: 'مرفوض', cls: 'bg-rose-50 text-rose-700' },
                                        expired: { label: 'منتهي', cls: 'bg-zinc-200 text-zinc-700' },
                                    }[ad.status] || { label: ad.status || 'قيد المراجعة', cls: 'bg-zinc-100 text-zinc-700' };
                                    const isAdActive = ad.status === 'active';

                                    return (
                                    <div key={ad.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-100 bg-[#F8F9FC] p-4">
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-bold text-[#18181B]">{ad.title}</p>
                                                <span className={`rounded-full px-2.5 py-0.5 text-[11px] font-bold ${statusBadge.cls}`}>
                                                    {statusBadge.label}
                                                </span>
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
                                                {ad.last_availability_confirmed_at && (
                                                    <span>
                                                        {' '}| آخر تأكيد:{' '}
                                                        {new Date(ad.last_availability_confirmed_at).toLocaleDateString('en-CA').replace(/-/g, '/')}
                                                    </span>
                                                )}
                                                {ad.expires_at && (
                                                    <span>
                                                        {' '}| ينتهي في:{' '}
                                                        {new Date(ad.expires_at).toLocaleDateString('en-CA').replace(/-/g, '/')}
                                                    </span>
                                                )}
                                            </p>
                                            {ad.status === 'rejected' && ad.rejection_reason && (
                                                <div
                                                    role="alert"
                                                    className="mt-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700"
                                                >
                                                    سبب الرفض: {ad.rejection_reason}
                                                </div>
                                            )}
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            {(ad.status === 'expired' ||
                                                (ad.status === 'active' &&
                                                    ad.expires_at &&
                                                    new Date(ad.expires_at).getTime() - Date.now() < 14 * 86400000)) && (
                                                <button
                                                    type="button"
                                                    disabled={renewingAdId === ad.id}
                                                    onClick={() => handleRenewAd(ad.id)}
                                                    className="inline-flex h-10 items-center rounded-xl bg-[#E68A2E] px-3 text-xs font-bold text-white transition hover:bg-[#C9731C] disabled:opacity-60"
                                                >
                                                    {renewingAdId === ad.id ? 'جاري التجديد...' : 'تجديد الإعلان'}
                                                </button>
                                            )}
                                            {(isAdActive || ad.availability_prompted_at || ad.auto_hidden_at) && (
                                                <button
                                                    type="button"
                                                    disabled={confirmingAdId === ad.id}
                                                    onClick={() => handleConfirmAvailability(ad.id)}
                                                    className={`inline-flex h-10 items-center rounded-xl px-3 text-xs font-bold transition disabled:opacity-60 ${
                                                        ad.availability_prompted_at || ad.auto_hidden_at
                                                            ? 'bg-emerald-600 text-white hover:bg-emerald-700'
                                                            : 'border border-emerald-200 bg-emerald-50 text-[#0F766E] hover:bg-emerald-100'
                                                    }`}
                                                >
                                                    {confirmingAdId === ad.id
                                                        ? 'جاري التأكيد...'
                                                        : ad.availability_prompted_at || ad.auto_hidden_at
                                                          ? 'نعم، ما زال متاحاً'
                                                          : 'تأكيد التوفر'}
                                                </button>
                                            )}
                                            <select
                                                aria-label="حالة توفر الإعلان"
                                                title={!isAdActive ? 'يتاح تغيير الإتاحة بعد موافقة الإدارة' : 'حالة توفر الإعلان'}
                                                disabled={!isAdActive}
                                                value={ad.availability_status || 'available'}
                                                onChange={(e) => handleAvailability(ad.id, e.target.value)}
                                                className="h-10 rounded-xl border border-[#E5E7EB] bg-white px-2.5 text-xs font-bold disabled:cursor-not-allowed disabled:opacity-60"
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
                                                onClick={() => {
                                                    setDeleteModalError('');
                                                    setPendingDeleteAd(ad);
                                                }}
                                                className="inline-flex h-10 items-center gap-1 rounded-xl border border-rose-200 bg-white px-3 text-xs font-bold text-rose-600 transition hover:bg-rose-50"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                                <span>حذف</span>
                                            </button>
                                        </div>
                                    </div>
                                    );
                                })}
                            </div>
                        </div>
                    )}

                    {tab === 'matching' && (
                        <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="text-lg font-extrabold text-[#18181B]">المستأجرون المطابقون لوحداتك</h2>
                                    <p className="mt-0.5 text-xs text-zinc-500">
                                        قائمة المستأجرين الجادين الذين تطابق طلباتهم مواصفات وحدتك بنسبة 70% فأعلى.
                                    </p>
                                </div>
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
                                {matchingLoading ? (
                                    <p className="rounded-xl bg-[#F8F9FC] p-4 text-xs font-semibold text-zinc-500">
                                        جاري البحث عن مستأجرين مطابقين...
                                    </p>
                                ) : matchingTenants.length === 0 ? (
                                    <div className="rounded-xl border border-dashed border-[#E5E7EB] bg-[#F8F9FC] p-6 text-center">
                                        <p className="text-xs font-bold text-zinc-600">
                                            لا توجد طلبات مستأجرين مطابقة لهذه الوحدة حالياً (أو لم تُنشر الوحدة كإعلان نشط بعد).
                                        </p>
                                    </div>
                                ) : (
                                    matchingTenants.map((t) => {
                                        const profileId = t.match_profile_id ?? t.id;
                                        const score = Math.round(Number(t.match_score ?? 75));
                                        const isInvited = Boolean(t.already_invited);
                                        const reasons = Array.isArray(t.matched_reasons) ? t.matched_reasons : [];
                                        const budgetMin = t.budget_min ? Number(t.budget_min).toLocaleString('en-US') : null;
                                        const budgetMax = t.budget_max ? Number(t.budget_max).toLocaleString('en-US') : null;
                                        const inviteStatusMeta = {
                                            sent: { label: 'بانتظار رد المستأجر', cls: 'bg-[#FFF4E5] text-[#92400E]' },
                                            viewed: { label: 'تمت المشاهدة', cls: 'bg-[#EEF2FA] text-[#19326A]' },
                                            accepted: { label: 'وافق على المعاينة', cls: 'bg-[#ECFDF5] text-[#0F766E]' },
                                            declined: { label: 'اعتذر عن المعاينة', cls: 'bg-zinc-200 text-zinc-700' },
                                        }[t.invitation_status] || { label: 'تم إرسال الدعوة', cls: 'bg-[#ECFDF5] text-[#0F766E]' };

                                        return (
                                            <div key={profileId} className="rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-4 text-sm">
                                                <div className="flex flex-wrap items-start justify-between gap-3">
                                                    <div className="min-w-0 flex-1 space-y-1.5">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <p className="font-extrabold text-[#18181B]">
                                                                {t.tenant_first_name || t.user?.name || 'مستأجر جاد'}
                                                                {t.request_title ? ` — ${t.request_title}` : ''}
                                                            </p>
                                                            <span
                                                                className={`rounded-full px-2.5 py-0.5 text-[11px] font-extrabold tabular-nums ${
                                                                    score >= 85
                                                                        ? 'bg-[#0F766E] text-white'
                                                                        : 'bg-[#FFF4E5] text-[#B45309]'
                                                                }`}
                                                            >
                                                                تطابق {score}%
                                                            </span>
                                                        </div>

                                                        <div className="flex flex-wrap gap-3 text-xs text-zinc-600 tabular-nums">
                                                            {(budgetMin || budgetMax) && (
                                                                <span>
                                                                    الميزانية:{' '}
                                                                    {budgetMin && budgetMax
                                                                        ? `${budgetMin} – ${budgetMax} ج.م`
                                                                        : budgetMax
                                                                          ? `حتى ${budgetMax} ج.م`
                                                                          : `من ${budgetMin} ج.م`}
                                                                </span>
                                                            )}
                                                            {t.move_in_date && <span>تاريخ الانتقال: {t.move_in_date}</span>}
                                                            {t.rental_duration_months && (
                                                                <span>المدة: {t.rental_duration_months} شهر</span>
                                                            )}
                                                        </div>

                                                        {reasons.length > 0 && (
                                                            <div className="flex flex-wrap gap-1.5 pt-1">
                                                                {reasons.slice(0, 4).map((reason, rIdx) => (
                                                                    <span
                                                                        key={rIdx}
                                                                        className="rounded-lg border border-[#E5E7EB] bg-white px-2 py-0.5 text-[11px] font-semibold text-[#19326A]"
                                                                    >
                                                                        {reason}
                                                                    </span>
                                                                ))}
                                                            </div>
                                                        )}
                                                    </div>

                                                    <div className="flex w-full flex-col gap-2 sm:w-auto sm:min-w-[220px]">
                                                        {isInvited ? (
                                                            <div className="space-y-1.5 rounded-xl border border-[#E5E7EB] bg-white p-2.5 text-xs">
                                                                <span className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ${inviteStatusMeta.cls}`}>
                                                                    {inviteStatusMeta.label}
                                                                </span>
                                                                {t.invitation_message && (
                                                                    <p className="line-clamp-2 whitespace-pre-line text-[11px] text-zinc-600">
                                                                        {t.invitation_message}
                                                                    </p>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <button
                                                                type="button"
                                                                disabled={invitingProfileId === profileId}
                                                                onClick={() => openInviteModal(t)}
                                                                className="inline-flex min-h-[40px] shrink-0 items-center justify-center gap-1.5 rounded-xl bg-[#19326A] px-4 text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                                            >
                                                                <Calendar className="h-3.5 w-3.5" />
                                                                <span>دعوة للمعاينة</span>
                                                            </button>
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    })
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
                                        <p className="text-xs text-zinc-600">
                                            {item.message ||
                                                ({
                                                    phone: 'كشف رقم الهاتف',
                                                    whatsapp: 'تواصل واتساب',
                                                    inquiry: 'رسالة استفسار',
                                                }[item.contact_type] || item.contact_type)}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {tab === 'rooms' && (
                        <div className="space-y-6">
                            <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <div>
                                    <h2 className="text-lg font-extrabold text-[#19326A]">إيجار الغرف وطلبات الاستئجار</h2>
                                    <p className="mt-1 text-xs font-semibold text-zinc-500">
                                        أضف الغرفة مباشرة من نموذج الإعلان، وتابع طلبات المستأجرين واقبل أو ارفض بضغطة واحدة.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setCreateInRoomMode(true);
                                        setTab('create');
                                        setMsg('');
                                        setSearchParams({ tab: 'create' }, { replace: true });
                                    }}
                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[#19326A] px-5 text-xs font-bold text-white transition hover:bg-[#122550]"
                                >
                                    <PlusCircle className="h-4 w-4" aria-hidden="true" />
                                    <span>إضافة غرفة جديدة</span>
                                </button>
                            </div>

                            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                                <h3 className="text-base font-extrabold text-[#18181B]">طلبات استئجار الغرف</h3>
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
                                                        <p className="text-xs text-zinc-500">
                                                            {app.ad?.title || `غرفة إعلان #${app.ad_id || app.id}`}
                                                        </p>
                                                        {(app.status === 'accepted' || app.status === 'contracted') && app.applicant?.phone && (
                                                            <a
                                                                href={`tel:${app.applicant.phone}`}
                                                                dir="ltr"
                                                                className="mt-1.5 inline-flex items-center gap-1 rounded-lg bg-[#EEF2FA] px-2.5 py-1 text-xs font-extrabold text-[#19326A] tabular-nums hover:underline"
                                                            >
                                                                <Phone className="h-3 w-3" />
                                                                <span>{app.applicant.phone}</span>
                                                            </a>
                                                        )}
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
                                                                    {isFeatureLive('electronic_contracts') ? 'قبول وإصدار عقد' : 'قبول الطلب'}
                                                                </button>
                                                                <button type="button" onClick={() => handleRoomDecision(app.id, false)} className="inline-flex min-h-[40px] items-center rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-bold text-white">
                                                                    رفض
                                                                </button>
                                                            </>
                                                        ) : (
                                                            <>
                                                                <span className="rounded-lg bg-[#EEF2FA] px-2.5 py-1 text-xs font-bold text-[#19326A]">
                                                                    {{
                                                                        pending: 'قيد المراجعة',
                                                                        accepted: 'مقبول — جاهز للمعاينة',
                                                                        rejected: 'مرفوض',
                                                                        withdrawn: 'ملغي من المتقدم',
                                                                        contracted: 'تم إصدار العقد',
                                                                        cancelled: 'ملغي',
                                                                    }[app.status] || app.status}
                                                                </span>
                                                                {Array.isArray(app.contract?.payments) && app.contract.payments.length > 0 && (() => {
                                                                    const allPaid = app.contract.payments.every((p) => p.status === 'paid');
                                                                    const hasPendingProof = app.contract.payments.some(
                                                                        (p) => p.status !== 'paid' && p.transaction?.status === 'pending'
                                                                    );
                                                                    return (
                                                                        <span
                                                                            className={`rounded-lg px-2.5 py-1 text-xs font-bold ${
                                                                                allPaid
                                                                                    ? 'bg-emerald-50 text-[#0F766E]'
                                                                                    : hasPendingProof
                                                                                      ? 'bg-[#FFF4E5] text-[#92400E]'
                                                                                      : 'bg-zinc-200/70 text-zinc-700'
                                                                            }`}
                                                                        >
                                                                            {allPaid
                                                                                ? 'الدفعات مسددة'
                                                                                : hasPendingProof
                                                                                  ? 'إيصال قيد مراجعة الإدارة'
                                                                                  : 'بانتظار سداد المستأجر'}
                                                                        </span>
                                                                    );
                                                                })()}
                                                            </>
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
                                                                : `${Number(pkg.upfront_amount ?? pkg.price ?? 0).toLocaleString('en-US')} ج.م`}
                                                        </p>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => openMarketingModal(pkg)}
                                                        className="mt-4 min-h-[40px] rounded-xl bg-[#19326A] px-3 text-xs font-bold text-white transition hover:bg-[#122550]"
                                                    >
                                                        اختيار الباقة والإضافات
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
                                {(() => {
                                    const guide =
                                        VERIFICATION_DOC_GUIDES[verifyForm.verification_type]
                                        || VERIFICATION_DOC_GUIDES.ownership_proof;
                                    return (
                                        <div className="mt-3 space-y-2 rounded-xl border border-[#E5E7EB] bg-[#FAF8F2] p-3.5 text-xs">
                                            <p className="font-bold text-[#19326A]">{guide.title}</p>
                                            <p className="leading-relaxed text-[#4B5563]">{guide.description}</p>
                                            <div className="flex items-start gap-2 border-t border-[#E5E7EB] pt-2 text-[#0F766E]">
                                                <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0" />
                                                <span>
                                                    جميع المستندات المرفقة سرية تماماً وتُستخدم للمراجعة الإدارية فقط ولا تظهر للزوار أو على صفحة الإعلان.
                                                </span>
                                            </div>
                                        </div>
                                    );
                                })()}
                                <label className="mt-3 flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-[#19326A]/40 bg-[#EEF2FA]/50 px-3 py-4 text-xs font-bold text-[#19326A] focus-within:ring-2 focus-within:ring-[#19326A]">
                                    <Upload className="h-4 w-4 shrink-0" />
                                    <span className="min-w-0 truncate">
                                        {verifyForm.document_file
                                            ? verifyForm.document_file.name
                                            : 'إرفاق صورة المستند المطلوب (JPG / PNG / PDF)'}
                                    </span>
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
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h2 className="flex items-center gap-2 text-lg font-extrabold text-[#19326A]">
                                        <Bot className="h-5 w-5 text-[#E68A2E]" />
                                        مساعد المعلن الذكي
                                    </h2>
                                    <p className="mt-0.5 text-xs text-zinc-500">
                                        اسأل عن أي نقطة في أداء إعلاناتك (المشاهدات، التواصل، أضعف الإعلانات، أو الحالة) وسيرد عليك بأرقام حسابك الحقيقية.
                                    </p>
                                </div>
                                {aiHistory.length > 0 && (
                                    <button
                                        type="button"
                                        disabled={aiLoading}
                                        onClick={() => {
                                            setAiHistory([]);
                                            setAiPrompt('');
                                            setAiInputError('');
                                        }}
                                        className="min-h-[38px] rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 text-xs font-bold text-[#19326A] transition hover:border-[#19326A] disabled:opacity-50"
                                    >
                                        محادثة جديدة
                                    </button>
                                )}
                            </div>

                            <div className="mt-4 flex flex-wrap gap-2">
                                {[
                                    'كيف أزود المشاهدات؟',
                                    'كيف أرفع نسبة التواصل؟',
                                    'ما هي أضعف إعلاناتي؟',
                                    'ملخص أدائي بالكامل',
                                ].map((quickQ) => (
                                    <button
                                        key={quickQ}
                                        type="button"
                                        disabled={aiLoading}
                                        onClick={() => runVendorAiQuery(quickQ)}
                                        className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 py-1.5 text-xs font-bold text-[#19326A] transition hover:border-[#19326A]/40 hover:bg-[#EEF2FA] disabled:opacity-50"
                                    >
                                        {quickQ}
                                    </button>
                                ))}
                            </div>

                            <form onSubmit={askVendorAi} noValidate className="mt-4 flex flex-col gap-2 sm:flex-row">
                                <input
                                    type="text"
                                    aria-label="سؤال مساعد المعلن الذكي"
                                    aria-invalid={Boolean(aiInputError)}
                                    value={aiPrompt}
                                    onChange={(e) => {
                                        setAiPrompt(e.target.value);
                                        if (aiInputError) setAiInputError('');
                                    }}
                                    placeholder="اسأل عن تحسين المشاهدات، زيادة التواصل، أو أضعف إعلاناتك..."
                                    className={`h-11 min-w-0 flex-1 rounded-xl border bg-[#F8F9FC] px-3.5 text-sm outline-none focus:border-[#19326A] ${
                                        aiInputError ? 'border-rose-400' : 'border-[#E5E7EB]'
                                    }`}
                                />
                                <button
                                    type="submit"
                                    disabled={aiLoading}
                                    className="h-11 rounded-xl bg-[#19326A] px-6 text-sm font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                >
                                    {aiLoading ? 'جاري التحليل...' : 'تحليل'}
                                </button>
                            </form>

                            {aiInputError && (
                                <p role="alert" className="mt-2 text-xs font-bold text-rose-600">
                                    {aiInputError}
                                </p>
                            )}

                            {aiHistory.length > 0 && (
                                <div className="mt-5 space-y-3">
                                    {aiHistory.map((item, idx) => (
                                        <div
                                            key={idx}
                                            className={`rounded-2xl p-4 text-sm leading-relaxed ${
                                                item.role === 'user'
                                                    ? 'bg-[#EEF2FA] font-bold text-[#19326A]'
                                                    : 'border border-[#E5E7EB] bg-[#F8F9FC] text-[#18181B]'
                                            }`}
                                        >
                                            <div className="mb-1.5 flex items-center justify-between gap-2 text-[11px] font-bold text-zinc-400">
                                                <span>{item.role === 'user' ? 'أنت' : 'مساعد إيجاركو'}</span>
                                                {item.time && <span className="tabular-nums">{item.time}</span>}
                                            </div>
                                            {item.role === 'user' ? (
                                                <span className="whitespace-pre-line">{item.text}</span>
                                            ) : (
                                                <FormattedAiText text={item.text} />
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}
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
                                const linkedAd = myAds.find((item) => Number(item.id) === Number(shareKit.ad?.id));
                                const adStatus = shareKit.ad?.status || linkedAd?.status || 'active';
                                const isShareAdActive = adStatus === 'active';

                                return (
                                    <>
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <h3 className="text-lg font-extrabold text-[#19326A]">أدوات المشاركة الاحترافية</h3>
                                                {shareKit.ad?.title && (
                                                    <p className="mt-0.5 break-words text-xs font-bold text-zinc-500">{shareKit.ad.title}</p>
                                                )}
                                            </div>
                                            {directUrl && isShareAdActive && (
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

                                        {!isShareAdActive && (
                                            <div role="alert" className="mt-3 flex items-start gap-2 rounded-xl border border-amber-200 bg-[#FFF4E5] px-3.5 py-2.5 text-xs font-bold text-[#92400E]">
                                                <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-[#E68A2E]" />
                                                <span>
                                                    هذا الإعلان قيد المراجعة حالياً (أو غير نشط) — سيعمل رابط المشاركة تلقائياً فور موافقة الإدارة عليه، وتم تعطيل النسخ مؤقتاً حتى التفعيل.
                                                </span>
                                            </div>
                                        )}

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
                                                        disabled={!directUrl || !isShareAdActive}
                                                        onClick={() => copyText(directUrl, 'تم نسخ الرابط المباشر للوحدة.')}
                                                        className="inline-flex h-10 min-w-[40px] shrink-0 items-center justify-center rounded-lg bg-[#19326A] text-white transition hover:bg-[#122550] disabled:cursor-not-allowed disabled:opacity-50"
                                                    >
                                                        <Copy className="h-4 w-4" />
                                                    </button>
                                                </div>
                                            </div>

                                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                <button
                                                    type="button"
                                                    disabled={!whatsappUrl || !isShareAdActive}
                                                    onClick={() => copyText(whatsappUrl, 'تم نسخ رابط تتبع واتساب.')}
                                                    className="flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold text-[#18181B] transition hover:border-[#19326A] disabled:cursor-not-allowed disabled:opacity-50"
                                                >
                                                    <Copy className="h-3.5 w-3.5 text-emerald-700" />
                                                    <span>نسخ رابط واتساب</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={!facebookUrl || !isShareAdActive}
                                                    onClick={() => copyText(facebookUrl, 'تم نسخ رابط تتبع فيسبوك.')}
                                                    className="flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold text-[#18181B] transition hover:border-[#19326A] disabled:cursor-not-allowed disabled:opacity-50"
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
                                                        disabled={!isShareAdActive}
                                                        onClick={() => copyText(whatsappCopy, 'تم نسخ نص مشاركة واتساب.')}
                                                        className="inline-flex min-h-[40px] items-center rounded-lg px-2.5 text-xs font-bold text-[#19326A] hover:underline disabled:cursor-not-allowed disabled:opacity-50"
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
                                                        disabled={!isShareAdActive}
                                                        onClick={() => copyText(facebookCopy, 'تم نسخ نص منشور فيسبوك.')}
                                                        className="inline-flex min-h-[40px] items-center rounded-lg px-2.5 text-xs font-bold text-[#19326A] hover:underline disabled:cursor-not-allowed disabled:opacity-50"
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

                                        {(() => {
                                            const bySource = Array.isArray(shareKit.analytics?.by_source)
                                                ? shareKit.analytics.by_source
                                                : [];
                                            const sourceLabels = {
                                                whatsapp: 'واتساب',
                                                facebook: 'فيسبوك',
                                                ejarku_search: 'بحث إيجاركو',
                                                matching: 'التطابق الذكي',
                                                direct: 'الرابط المباشر',
                                            };
                                            if (bySource.length === 0) {
                                                return (
                                                    <p className="mt-3 rounded-xl border border-dashed border-[#E5E7EB] p-2.5 text-center text-[11px] font-semibold text-zinc-500">
                                                        سيظهر هنا تفصيل الزيارات حسب المصدر (واتساب / فيسبوك / بحث إيجاركو) فور مشاركة الرابط.
                                                    </p>
                                                );
                                            }
                                            return (
                                                <div className="mt-3 rounded-xl border border-[#E5E7EB] p-3">
                                                    <p className="mb-2 text-xs font-extrabold text-[#19326A]">مصادر الزيارات (آخر 30 يوم)</p>
                                                    <div className="space-y-1.5 text-xs tabular-nums">
                                                        {bySource.map((srcRow) => (
                                                            <div
                                                                key={srcRow.source}
                                                                className="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-[#F8F9FC] px-3 py-1.5"
                                                            >
                                                                <span className="font-bold text-[#18181B]">
                                                                    {sourceLabels[srcRow.source] || srcRow.source}
                                                                </span>
                                                                <span className="text-zinc-600">
                                                                    {srcRow.views_count ?? 0} زيارة • {srcRow.whatsapp_clicks ?? 0} واتساب • {srcRow.phone_clicks ?? 0} اتصال
                                                                </span>
                                                            </div>
                                                        ))}
                                                    </div>
                                                </div>
                                            );
                                        })()}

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

            <AnimatePresence>
                {marketingModalPkg && (
                    <motion.div
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        onClick={() => !marketingSubmitting && setMarketingModalPkg(null)}
                        className="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs"
                    >
                        <motion.form
                            role="dialog"
                            aria-modal="true"
                            aria-label="تأكيد طلب باقة تسويق الوحدة الفاضية"
                            onSubmit={handleSubmitMarketingOrder}
                            onClick={(e) => e.stopPropagation()}
                            initial={reduceMotion ? false : { opacity: 0, scale: 0.97, y: 12 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={reduceMotion ? undefined : { opacity: 0, scale: 0.97, y: 8 }}
                            transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                            className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-3xl border border-[#E5E7EB] bg-white p-6 shadow-2xl"
                        >
                            {(() => {
                                const selectedAd = myAds.find((a) => String(a.id) === String(selectedAdId));
                                const basePrice = Number(marketingModalPkg.upfront_amount ?? marketingModalPkg.price ?? 0);
                                const addonsTotal = marketingAddons
                                    .filter((a) => selectedMarketingAddons.includes(a.code))
                                    .reduce((sum, a) => sum + Number(a.price || 0), 0);
                                const grandTotal = basePrice + addonsTotal;

                                return (
                                    <>
                                        <div className="flex items-start justify-between gap-3 border-b border-[#E5E7EB] pb-4">
                                            <div className="min-w-0">
                                                <p className="text-xs font-bold text-[#E68A2E]">طلب باقة تسويق وحدة</p>
                                                <h3 className="mt-0.5 text-lg font-extrabold text-[#19326A]">
                                                    {marketingModalPkg.name || marketingModalPkg.name_ar || marketingModalPkg.code}
                                                </h3>
                                                {selectedAd?.title && (
                                                    <p className="mt-0.5 truncate text-xs font-semibold text-zinc-500">
                                                        الوحدة: {selectedAd.title}
                                                    </p>
                                                )}
                                            </div>
                                            <button
                                                type="button"
                                                disabled={marketingSubmitting}
                                                aria-label="إغلاق"
                                                onClick={() => setMarketingModalPkg(null)}
                                                className="rounded-xl p-2 text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-700"
                                            >
                                                <X className="h-5 w-5" />
                                            </button>
                                        </div>

                                        {marketingModalError && (
                                            <div role="alert" className="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700">
                                                {marketingModalError}
                                            </div>
                                        )}

                                        {marketingAddons.length > 0 && (
                                            <div className="mt-4">
                                                <p className="mb-2 text-xs font-extrabold text-[#18181B]">إضافات اختيارية لتسريع التأجير</p>
                                                <div className="space-y-2">
                                                    {marketingAddons.map((addon) => {
                                                        const checked = selectedMarketingAddons.includes(addon.code);
                                                        return (
                                                            <label
                                                                key={addon.code}
                                                                className={`flex min-h-[44px] cursor-pointer items-center justify-between gap-2 rounded-xl border px-3 py-2 text-xs font-bold transition ${
                                                                    checked
                                                                        ? 'border-[#19326A] bg-[#EEF2FA]/60 text-[#19326A]'
                                                                        : 'border-[#E5E7EB] bg-[#F8F9FC] text-zinc-700'
                                                                }`}
                                                            >
                                                                <span className="flex items-center gap-2">
                                                                    <input
                                                                        type="checkbox"
                                                                        checked={checked}
                                                                        onChange={() => toggleMarketingAddon(addon.code)}
                                                                        className="h-4 w-4 shrink-0 accent-[#19326A]"
                                                                    />
                                                                    <span>{addon.label}</span>
                                                                </span>
                                                                <span className="shrink-0 tabular-nums">
                                                                    +{Number(addon.price || 0).toLocaleString('en-US')} ج.م
                                                                </span>
                                                            </label>
                                                        );
                                                    })}
                                                </div>
                                            </div>
                                        )}

                                        {grandTotal > 0 ? (
                                            <div className="mt-4">
                                                <label className="mb-1.5 block text-xs font-extrabold text-[#18181B]">وسيلة الدفع</label>
                                                <select
                                                    value={marketingMethod}
                                                    onChange={(e) => {
                                                        setMarketingMethod(e.target.value);
                                                        setMarketingModalError('');
                                                    }}
                                                    className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-bold text-[#18181B] focus:border-[#19326A] focus:outline-none"
                                                >
                                                    <option value="instapay">إنستا باي (InstaPay)</option>
                                                    <option value="vodafone_cash">فودافون كاش</option>
                                                    {paymobEnabled && <option value="paymob">بطاقة بنكية (Paymob)</option>}
                                                    {fawryEnabled && <option value="fawry">فوري</option>}
                                                </select>
                                            </div>
                                        ) : (
                                            <div className="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-bold text-emerald-800">
                                                لا توجد رسوم مقدمة — التفعيل بنظام عمولة النجاح عند إتمام التأجير فقط.
                                            </div>
                                        )}

                                        {isMarketingManualMethod && (
                                            <div className="mt-3 space-y-2.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3.5">
                                                <div>
                                                    <p className="text-[11px] font-bold text-zinc-500">
                                                        {marketingMethod === 'vodafone_cash' ? 'رقم التحويل (فودافون كاش)' : 'حساب التحويل (إنستا باي)'}
                                                    </p>
                                                    <p dir="ltr" className="text-sm font-black text-[#19326A] tabular-nums">
                                                        {activeMarketingTransferTarget || 'راجع أرقام التحويل في صفحة الباقات والمدفوعات'}
                                                    </p>
                                                </div>
                                                <label className="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-[#19326A]/40 bg-white px-3 py-2.5 text-xs font-bold text-[#19326A] transition hover:border-[#19326A] focus-within:ring-2 focus-within:ring-[#19326A]">
                                                    <Upload className="h-4 w-4 shrink-0" />
                                                    <span className="min-w-0 truncate">
                                                        {marketingProofFile ? `تم اختيار: ${marketingProofFile.name}` : 'إرفاق صورة إيصال التحويل (إجباري)'}
                                                    </span>
                                                    <input
                                                        type="file"
                                                        accept="image/jpeg,image/png,image/webp"
                                                        className="sr-only"
                                                        onChange={(e) => {
                                                            setMarketingProofFile(e.target.files?.[0] || null);
                                                            setMarketingModalError('');
                                                        }}
                                                    />
                                                </label>
                                            </div>
                                        )}

                                        <div className="mt-3">
                                            <label className="mb-1.5 block text-xs font-extrabold text-[#18181B]">ملاحظات التنفيذ (اختياري)</label>
                                            <textarea
                                                rows={2}
                                                value={marketingNotes}
                                                onChange={(e) => setMarketingNotes(e.target.value)}
                                                placeholder="مواعيد التصوير المفضلة أو تفاصيل تسليم..."
                                                className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-xs focus:border-[#19326A] focus:outline-none"
                                            />
                                        </div>

                                        <div className="mt-4 flex items-center justify-between rounded-2xl bg-[#EEF2FA] px-4 py-3 text-sm font-extrabold text-[#19326A]">
                                            <span>الإجمالي المستحق مقدماً</span>
                                            <span className="tabular-nums">{grandTotal.toLocaleString('en-US')} ج.م</span>
                                        </div>

                                        <div className="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                            <button
                                                type="button"
                                                disabled={marketingSubmitting}
                                                onClick={() => setMarketingModalPkg(null)}
                                                className="min-h-[44px] rounded-xl border border-[#E5E7EB] px-5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-50"
                                            >
                                                إلغاء
                                            </button>
                                            <button
                                                type="submit"
                                                disabled={marketingSubmitting}
                                                className="min-h-[44px] rounded-xl bg-[#19326A] px-6 text-sm font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                            >
                                                {marketingSubmitting ? 'جاري إنشاء الطلب...' : 'تأكيد طلب باقة التسويق'}
                                            </button>
                                        </div>
                                    </>
                                );
                            })()}
                        </motion.form>
                    </motion.div>
                )}
            </AnimatePresence>

            {typeof document !== 'undefined' &&
                createPortal(
                    <>
                        <AnimatePresence>
                            {pendingDeleteAd && (
                                <motion.div
                                    key="delete-ad-modal"
                                    initial={reduceMotion ? false : { opacity: 0 }}
                                    animate={{ opacity: 1 }}
                                    exit={reduceMotion ? undefined : { opacity: 0 }}
                                    onClick={() => !deletingAdId && setPendingDeleteAd(null)}
                                    className="fixed inset-0 z-[100] flex items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs"
                                >
                                    <motion.div
                                        ref={deleteDialogRef}
                                        tabIndex={-1}
                                        role="alertdialog"
                                        aria-modal="true"
                                        aria-labelledby="delete-ad-modal-title"
                                        aria-describedby="delete-ad-modal-desc"
                                        onClick={(e) => e.stopPropagation()}
                                        initial={reduceMotion ? false : { opacity: 0, scale: 0.96, y: 10 }}
                                        animate={{ opacity: 1, scale: 1, y: 0 }}
                                        exit={reduceMotion ? undefined : { opacity: 0, scale: 0.96, y: 8 }}
                                        transition={{ duration: 0.18, ease: [0.22, 1, 0.36, 1] }}
                                        className="w-full max-w-md rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-2xl outline-none"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex items-center gap-2.5">
                                                <div className="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                                                    <Trash2 className="h-5 w-5" />
                                                </div>
                                                <div>
                                                    <h3 id="delete-ad-modal-title" className="text-base font-extrabold text-[#18181B]">
                                                        تأكيد حذف الإعلان
                                                    </h3>
                                                    <p id="delete-ad-modal-desc" className="text-xs text-zinc-500">
                                                        لا يمكن التراجع عن هذا الإجراء بعد التنفيذ.
                                                    </p>
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                disabled={Boolean(deletingAdId)}
                                                aria-label="إغلاق"
                                                onClick={() => setPendingDeleteAd(null)}
                                                className="rounded-xl p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700"
                                            >
                                                <X className="h-4 w-4" />
                                            </button>
                                        </div>
                                        <p className="mt-4 rounded-xl bg-[#F8F9FC] px-3.5 py-2.5 text-xs font-bold text-[#19326A]">
                                            {pendingDeleteAd.title}
                                        </p>
                                        {deleteModalError && (
                                            <div role="alert" className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700">
                                                {deleteModalError}
                                            </div>
                                        )}
                                        <div className="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                            <button
                                                type="button"
                                                disabled={Boolean(deletingAdId)}
                                                onClick={() => setPendingDeleteAd(null)}
                                                className="min-h-[42px] rounded-xl border border-[#E5E7EB] px-4 text-xs font-bold text-zinc-700 transition hover:bg-zinc-50"
                                            >
                                                إلغاء
                                            </button>
                                            <button
                                                type="button"
                                                disabled={Boolean(deletingAdId)}
                                                onClick={confirmDeleteAd}
                                                className="min-h-[42px] rounded-xl bg-rose-600 px-5 text-xs font-bold text-white transition hover:bg-rose-700 disabled:opacity-60"
                                            >
                                                {deletingAdId ? 'جاري الحذف...' : 'تأكيد الحذف'}
                                            </button>
                                        </div>
                                    </motion.div>
                                </motion.div>
                            )}
                        </AnimatePresence>

                        <AnimatePresence>
                            {inviteModalTarget && (
                                <motion.div
                                    initial={reduceMotion ? false : { opacity: 0 }}
                                    animate={{ opacity: 1 }}
                                    exit={reduceMotion ? undefined : { opacity: 0 }}
                                    onClick={() => !invitingProfileId && setInviteModalTarget(null)}
                                    className="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs"
                                >
                                    <motion.form
                                        ref={inviteDialogRef}
                                        tabIndex={-1}
                                        role="dialog"
                                        aria-modal="true"
                                        aria-labelledby="invite-tenant-modal-title"
                                        onSubmit={handleInviteTenant}
                                        onClick={(e) => e.stopPropagation()}
                                        initial={reduceMotion ? false : { opacity: 0, scale: 0.96, y: 10 }}
                                        animate={{ opacity: 1, scale: 1, y: 0 }}
                                        exit={reduceMotion ? undefined : { opacity: 0, scale: 0.96, y: 8 }}
                                        transition={{ duration: 0.18, ease: [0.22, 1, 0.36, 1] }}
                                        className="w-full max-w-md rounded-2xl border border-[#E5E7EB] bg-white p-6 shadow-2xl outline-none"
                                    >
                                        <div className="flex items-start justify-between gap-3 border-b border-[#E5E7EB] pb-3.5">
                                            <div className="min-w-0">
                                                <p className="text-xs font-bold text-[#E68A2E]">دعوة معاينة مباشرة</p>
                                                <h3 id="invite-tenant-modal-title" className="mt-0.5 text-base font-extrabold text-[#19326A]">
                                                    دعوة {inviteModalTarget.tenantName}
                                                </h3>
                                                {inviteModalTarget.requestTitle && (
                                                    <p className="mt-0.5 truncate text-xs text-zinc-500">
                                                        الطلب: {inviteModalTarget.requestTitle}
                                                    </p>
                                                )}
                                            </div>
                                            <button
                                                type="button"
                                                disabled={Boolean(invitingProfileId)}
                                                aria-label="إغلاق"
                                                onClick={() => setInviteModalTarget(null)}
                                                className="rounded-xl p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700"
                                            >
                                                <X className="h-4 w-4" />
                                            </button>
                                        </div>

                                        {inviteModalError && (
                                            <div role="alert" className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">
                                                {inviteModalError}
                                            </div>
                                        )}

                                        <div className="mt-4">
                                            <label htmlFor="invite-preferred-at" className="mb-1.5 block text-xs font-extrabold text-[#18181B]">
                                                موعد مقترح للمعاينة (اختياري)
                                            </label>
                                            <input
                                                id="invite-preferred-at"
                                                type="datetime-local"
                                                value={invitePreferredAt}
                                                onChange={(e) => setInvitePreferredAt(e.target.value)}
                                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-xs font-semibold outline-none focus:border-[#19326A]"
                                            />
                                        </div>

                                        <div className="mt-3">
                                            <label htmlFor="invite-message" className="mb-1.5 block text-xs font-extrabold text-[#18181B]">
                                                رسالة للمستأجر (اختياري)
                                            </label>
                                            <textarea
                                                id="invite-message"
                                                rows={3}
                                                value={inviteCustomMessage}
                                                onChange={(e) => setInviteCustomMessage(e.target.value)}
                                                placeholder="اكتب تفاصيل العنوان أو الموعد المتاح للمعاينة..."
                                                className="w-full rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-xs outline-none focus:border-[#19326A]"
                                            />
                                        </div>

                                        <div className="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                            <button
                                                type="button"
                                                disabled={Boolean(invitingProfileId)}
                                                onClick={() => setInviteModalTarget(null)}
                                                className="min-h-[42px] rounded-xl border border-[#E5E7EB] px-4 text-xs font-bold text-zinc-700 transition hover:bg-zinc-50"
                                            >
                                                إلغاء
                                            </button>
                                            <button
                                                type="submit"
                                                disabled={Boolean(invitingProfileId)}
                                                className="min-h-[42px] rounded-xl bg-[#19326A] px-5 text-xs font-bold text-white transition hover:bg-[#122550] disabled:opacity-60"
                                            >
                                                {invitingProfileId ? 'جاري إرسال الدعوة...' : 'إرسال دعوة المعاينة'}
                                            </button>
                                        </div>
                                    </motion.form>
                                </motion.div>
                            )}
                        </AnimatePresence>
                    </>,
                    document.body
                )}
        </div>
    );
}
