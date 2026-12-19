import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { ArrowUpLeft, BarChart3, Bot, MessageSquareText, RotateCcw, Send, X } from 'lucide-react';
import { dashboardApi } from '../../api/modules/dashboardApi';
import { publicApi } from '../../api/modules/publicApi';
import { useAuth } from '../../contexts/AuthContext';
import FormattedAiText from '../ui/FormattedAiText';

const INITIAL_ASSISTANT_MESSAGE = {
    role: 'assistant',
    text: 'أهلاً بك في مساعد إيجاركو. اسألني عن أي وحدة أو اطلب تحليل السوق والأسعار الحالية.',
    ads: [],
    stats: null,
};

const MAX_STORED_MESSAGES = 40;

const PUBLIC_PROMPTS = [
    'حلل السوق والأسعار الحالية',
    'أفضل شقة مفروشة متاحة الآن',
    'أرخص وحدات للطلاب والمغتربين',
];

const VENDOR_PROMPTS = [
    'حلل أداء إعلاناتي الآن',
    'كيف أزود عدد طلبات التواصل؟',
];

const VENDOR_INTENT_KEYWORDS = ['إعلاناتي', 'اعلاناتي', 'أدائي', 'ادائي', 'مشاهدات', 'إحصائياتي', 'احصائياتي'];

export default function AiChatWidget() {
    const { isVendor, user } = useAuth();
    const shouldReduceMotion = useReducedMotion();
    const storageKey = `ejarku_ai_chat_v1_${user?.id || 'guest'}`;
    const hydratedKeyRef = useRef('');

    const [open, setOpen] = useState(false);
    const [mode, setMode] = useState('search');
    const [input, setInput] = useState('');
    const [inputHint, setInputHint] = useState('');
    const [loading, setLoading] = useState(false);
    const [expandedAds, setExpandedAds] = useState({});
    const [messages, setMessages] = useState([INITIAL_ASSISTANT_MESSAGE]);

    useEffect(() => {
        try {
            const raw = window.sessionStorage.getItem(storageKey);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed?.messages) && parsed.messages.length > 0) {
                    setMessages(parsed.messages);
                } else {
                    setMessages([INITIAL_ASSISTANT_MESSAGE]);
                }
                if (parsed?.mode === 'vendor' || parsed?.mode === 'search') {
                    setMode(parsed.mode);
                }
            } else {
                setMessages([INITIAL_ASSISTANT_MESSAGE]);
            }
        } catch {
            setMessages([INITIAL_ASSISTANT_MESSAGE]);
        }
        hydratedKeyRef.current = storageKey;
    }, [storageKey]);

    useEffect(() => {
        if (hydratedKeyRef.current !== storageKey) {
            return;
        }
        try {
            window.sessionStorage.setItem(
                storageKey,
                JSON.stringify({
                    mode,
                    messages: messages.slice(-MAX_STORED_MESSAGES),
                })
            );
        } catch {
            // Ignore sessionStorage quota or privacy mode errors
        }
    }, [messages, mode, storageKey]);

    const handleResetChat = () => {
        if (loading) return;
        setMessages([INITIAL_ASSISTANT_MESSAGE]);
        setExpandedAds({});
        setInputHint('');
        try {
            window.sessionStorage.removeItem(storageKey);
        } catch {
            // Ignore storage removal errors
        }
    };

    const effectiveMode = isVendor ? mode : 'search';

    const quickPrompts = useMemo(
        () => (effectiveMode === 'vendor' ? VENDOR_PROMPTS : PUBLIC_PROMPTS),
        [effectiveMode]
    );

    const submitText = async (rawText, forcedMode = null) => {
        const text = rawText.trim();
        if (loading) return;
        if (!text) {
            setInputHint('اكتب سؤالك أولاً');
            return;
        }

        const looksLikeVendorQuestion =
            isVendor && VENDOR_INTENT_KEYWORDS.some((kw) => text.includes(kw));
        const targetMode = forcedMode || (looksLikeVendorQuestion ? 'vendor' : effectiveMode);

        if (targetMode !== effectiveMode) {
            setMode(targetMode);
        }

        setInputHint('');
        setInput('');
        setMessages((prev) => [...prev, { role: 'user', text, ads: [], stats: null }]);
        setLoading(true);

        try {
            const res =
                targetMode === 'vendor'
                    ? await dashboardApi.chatVendor(text)
                    : await publicApi.chatSearch({ message: text });

            const data = res?.data || {};
            setMessages((prev) => [
                ...prev,
                {
                    role: 'assistant',
                    text: data.reply || data.answer || 'إليك النتائج والبيانات المتاحة لطلبك:',
                    ads: Array.isArray(data.ads) ? data.ads : [],
                    stats: data.stats && typeof data.stats === 'object' ? data.stats : null,
                },
            ]);
        } catch (err) {
            setMessages((prev) => [
                ...prev,
                {
                    role: 'assistant',
                    text: err?.response?.data?.message || 'حدث خطأ أثناء الاتصال بالمساعد. حاول مرة أخرى.',
                    ads: [],
                    stats: null,
                },
            ]);
        } finally {
            setLoading(false);
        }
    };

    const handleFormSubmit = (e) => {
        e.preventDefault();
        submitText(input);
    };

    return (
        <div className="fixed bottom-4 start-4 z-30 sm:bottom-5 sm:start-5">
            <AnimatePresence>
                {open && (
                    <motion.div
                        role="dialog"
                        aria-label="مساعد إيجاركو الذكي"
                        initial={shouldReduceMotion ? { opacity: 1 } : { opacity: 0, y: 14, scale: 0.97 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        exit={shouldReduceMotion ? { opacity: 0 } : { opacity: 0, y: 10, scale: 0.97 }}
                        transition={{ duration: shouldReduceMotion ? 0.01 : 0.22, ease: [0.22, 1, 0.36, 1] }}
                        className="mb-3 flex h-[min(520px,calc(100dvh-9.5rem))] w-[min(385px,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-2xl"
                    >
                        <div className="border-b border-[#E5E7EB] bg-[#18181B] px-4 py-3 text-white">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex min-w-0 items-center gap-2.5">
                                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E68A2E] text-white">
                                        <Bot className="h-4 w-4" />
                                    </span>
                                    <div className="min-w-0">
                                        <h3 className="truncate text-sm font-extrabold">مساعد إيجاركو الذكي</h3>
                                        <p className="truncate text-[11px] text-zinc-300">
                                            بحث فوري وتحليل سوق حقيقي
                                        </p>
                                    </div>
                                </div>
                                <div className="flex shrink-0 items-center gap-1">
                                    <button
                                        type="button"
                                        disabled={loading}
                                        onClick={handleResetChat}
                                        title="محادثة جديدة"
                                        aria-label="محادثة جديدة"
                                        className="inline-flex min-h-[40px] min-w-[40px] shrink-0 items-center justify-center rounded-xl text-zinc-300 transition hover:bg-white/10 hover:text-white disabled:opacity-40"
                                    >
                                        <RotateCcw className="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setOpen(false)}
                                        aria-label="إغلاق المساعد"
                                        className="inline-flex min-h-[40px] min-w-[40px] shrink-0 items-center justify-center rounded-xl text-zinc-300 transition hover:bg-white/10 hover:text-white"
                                    >
                                        <X className="h-4 w-4" />
                                    </button>
                                </div>
                            </div>

                            {isVendor && (
                                <div className="mt-2.5 grid grid-cols-2 gap-1.5 rounded-xl bg-white/10 p-1">
                                    <button
                                        type="button"
                                        aria-pressed={effectiveMode === 'search'}
                                        onClick={() => setMode('search')}
                                        className={`inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-bold transition ${
                                            effectiveMode === 'search'
                                                ? 'bg-white text-[#18181B]'
                                                : 'text-zinc-200 hover:text-white'
                                        }`}
                                    >
                                        <MessageSquareText className="h-3.5 w-3.5" />
                                        <span>البحث والسوق</span>
                                    </button>
                                    <button
                                        type="button"
                                        aria-pressed={effectiveMode === 'vendor'}
                                        onClick={() => setMode('vendor')}
                                        className={`inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-bold transition ${
                                            effectiveMode === 'vendor'
                                                ? 'bg-white text-[#18181B]'
                                                : 'text-zinc-200 hover:text-white'
                                        }`}
                                    >
                                        <BarChart3 className="h-3.5 w-3.5" />
                                        <span>تحليل إعلاناتي</span>
                                    </button>
                                </div>
                            )}
                        </div>

                        <div className="flex-1 space-y-3 overflow-y-auto bg-[#F8F9FC] p-3">
                            <div className="flex flex-wrap gap-1.5">
                                {quickPrompts.map((chip) => (
                                    <button
                                        key={chip}
                                        type="button"
                                        disabled={loading}
                                        onClick={() => submitText(chip, effectiveMode)}
                                        className="inline-flex min-h-[40px] items-center rounded-xl border border-[#E5E7EB] bg-white px-3 py-1.5 text-xs font-bold text-[#18181B] transition hover:border-[#E68A2E] hover:text-[#B45309] disabled:opacity-50"
                                    >
                                        {chip}
                                    </button>
                                ))}
                            </div>

                            {messages.map((msg, idx) => (
                                <div key={idx} className={`flex flex-col ${msg.role === 'user' ? 'items-start' : 'items-end'}`}>
                                    <div
                                        className={`max-w-[90%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed ${
                                            msg.role === 'user'
                                                ? 'whitespace-pre-line bg-[#18181B] text-white'
                                                : 'border border-[#E5E7EB] bg-white text-[#18181B]'
                                        }`}
                                    >
                                        {msg.role === 'user' ? (
                                            msg.text
                                        ) : (
                                            <FormattedAiText text={msg.text} onNavigate={() => setOpen(false)} />
                                        )}
                                    </div>

                                    {msg.stats && (
                                        <div className="mt-2 grid w-full grid-cols-3 gap-1.5">
                                            <div className="min-w-0 rounded-xl border border-[#E5E7EB] bg-white px-2.5 py-2 text-center">
                                                <p className="text-[11px] font-semibold text-[#52525B]">النشطة</p>
                                                <p className="truncate text-sm font-extrabold text-[#0F766E] tabular-nums">
                                                    {msg.stats.active_ads ?? 0}
                                                </p>
                                            </div>
                                            <div className="min-w-0 rounded-xl border border-[#E5E7EB] bg-white px-2.5 py-2 text-center">
                                                <p className="text-[11px] font-semibold text-[#52525B]">المشاهدات</p>
                                                <p className="truncate text-sm font-extrabold text-[#18181B] tabular-nums">
                                                    {msg.stats.total_views ?? 0}
                                                </p>
                                            </div>
                                            <div className="min-w-0 rounded-xl border border-[#E5E7EB] bg-white px-2.5 py-2 text-center">
                                                <p className="text-[11px] font-semibold text-[#52525B]">التواصل</p>
                                                <p className="truncate text-sm font-extrabold text-[#B45309] tabular-nums">
                                                    {msg.stats.total_contacts ?? 0}
                                                </p>
                                            </div>
                                        </div>
                                    )}

                                    {msg.ads?.length > 0 && (() => {
                                        const isExpanded = Boolean(expandedAds[idx]);
                                        const visibleAds = isExpanded ? msg.ads : msg.ads.slice(0, 6);
                                        const hiddenCount = Math.max(0, msg.ads.length - 6);

                                        return (
                                            <div className="mt-2 w-full space-y-1.5">
                                                {visibleAds.map((ad) => (
                                                    <Link
                                                        key={ad.id}
                                                        to={`/ads/${ad.id}`}
                                                        onClick={() => setOpen(false)}
                                                        className="flex items-center justify-between gap-2 rounded-xl border border-[#E5E7EB] bg-white p-2.5 text-xs transition hover:border-[#E68A2E]"
                                                    >
                                                        <div className="min-w-0">
                                                            <p className="truncate font-bold text-[#18181B]">{ad.title}</p>
                                                            <p className="text-[11px] font-semibold text-[#0F766E] tabular-nums">
                                                                {Number(ad.price || 0).toLocaleString('ar-EG')} ج.م
                                                            </p>
                                                        </div>
                                                        <ArrowUpLeft className="h-4 w-4 shrink-0 text-[#E68A2E]" />
                                                    </Link>
                                                ))}

                                                {hiddenCount > 0 && (
                                                    <button
                                                        type="button"
                                                        aria-expanded={isExpanded}
                                                        onClick={() =>
                                                            setExpandedAds((prev) => ({
                                                                ...prev,
                                                                [idx]: !prev[idx],
                                                            }))
                                                        }
                                                        className="inline-flex min-h-[40px] w-full items-center justify-center rounded-xl border border-[#E5E7EB] bg-white px-3 py-1.5 text-center text-xs font-bold text-[#18181B] transition hover:border-[#E68A2E] hover:text-[#B45309]"
                                                    >
                                                        {isExpanded
                                                            ? 'عرض أقل'
                                                            : `عرض باقي النتائج (+${hiddenCount})`}
                                                    </button>
                                                )}

                                                <Link
                                                    to="/search"
                                                    onClick={() => setOpen(false)}
                                                    className="inline-flex min-h-[40px] w-full items-center justify-center gap-1.5 rounded-xl bg-[#18181B] px-3 py-1.5 text-center text-xs font-bold text-white transition hover:bg-[#27272A]"
                                                >
                                                    <span>تصفح كل الإعلانات في البحث الشامل</span>
                                                    <ArrowUpLeft className="h-3.5 w-3.5 text-[#E68A2E]" />
                                                </Link>
                                            </div>
                                        );
                                    })()}
                                </div>
                            ))}

                            {loading && (
                                <div className="flex justify-end">
                                    <div className="rounded-2xl border border-[#E5E7EB] bg-white px-3.5 py-2 text-xs font-semibold text-[#52525B]">
                                        جاري التحليل وتجهيز النتائج...
                                    </div>
                                </div>
                            )}
                        </div>

                        <form onSubmit={handleFormSubmit} className="border-t border-[#E5E7EB] bg-white p-2.5">
                            <div className="flex items-center gap-2">
                                <input
                                    type="text"
                                    value={input}
                                    onChange={(e) => {
                                        setInput(e.target.value);
                                        if (inputHint) setInputHint('');
                                    }}
                                    placeholder={
                                        effectiveMode === 'vendor'
                                            ? 'اسأل عن مشاهدات أو أداء إعلاناتك...'
                                            : 'مثال: عايز أحلل السوق أو شقة في التجمع...'
                                    }
                                    className="min-h-[40px] min-w-0 flex-1 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3 text-base text-[#18181B] outline-none focus:border-[#E68A2E] focus:bg-white sm:text-sm"
                                />
                                <button
                                    type="submit"
                                    disabled={loading}
                                    aria-label="إرسال"
                                    className="flex min-h-[40px] min-w-[40px] shrink-0 items-center justify-center rounded-xl bg-[#E68A2E] text-white transition hover:bg-[#C9731C] disabled:opacity-50"
                                >
                                    <Send className="h-4 w-4" />
                                </button>
                            </div>
                            {inputHint && (
                                <p role="alert" className="mt-1.5 px-1 text-[11px] font-bold text-[#B45309]">
                                    {inputHint}
                                </p>
                            )}
                        </form>
                    </motion.div>
                )}
            </AnimatePresence>

            <button
                type="button"
                aria-expanded={open}
                aria-label={open ? 'إغلاق مساعد إيجاركو الذكي' : 'اسأل مساعد إيجاركو بالذكاء الاصطناعي'}
                onClick={() => setOpen((v) => !v)}
                className="relative flex min-h-[44px] items-center justify-center gap-2 rounded-full border border-[#E5E7EB]/80 bg-[#18181B] px-3.5 py-2.5 text-xs font-extrabold text-white shadow-lg transition hover:bg-[#27272A] sm:px-4 sm:text-sm"
            >
                {!open && !shouldReduceMotion && (
                    <motion.span
                        aria-hidden="true"
                        animate={{ scale: [1, 1.08, 1], opacity: [0.45, 0, 0.45] }}
                        transition={{ duration: 2.6, repeat: Infinity, ease: 'easeInOut' }}
                        className="pointer-events-none absolute inset-0 rounded-full border-2 border-[#E68A2E]"
                    />
                )}
                {open ? (
                    <>
                        <X className="h-4 w-4 shrink-0 text-[#E68A2E]" />
                        <span>إغلاق</span>
                    </>
                ) : (
                    <>
                        <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#E68A2E] text-white sm:h-7 sm:w-7">
                            <Bot className="h-3.5 w-3.5 sm:h-4 sm:w-4" />
                        </span>
                        <span className="sm:hidden">اسأل المساعد</span>
                        <span className="hidden sm:inline">اسأل مساعد إيجاركو</span>
                        <span className="rounded-md bg-[#E68A2E]/20 px-1.5 py-0.5 text-[10px] font-extrabold tracking-wide text-[#FBBF24]">
                            AI
                        </span>
                    </>
                )}
            </button>
        </div>
    );
}
