import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { AnimatePresence, motion } from 'motion/react';
import { Bot, Send, Sparkles, X, ArrowUpLeft } from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';

export default function AiChatWidget() {
    const [open, setOpen] = useState(false);
    const [input, setInput] = useState('');
    const [loading, setLoading] = useState(false);
    const [messages, setMessages] = useState([
        {
            role: 'assistant',
            text: 'أهلاً بك في مساعد إيجاركو الذكي. اكتب لي مواصفات الوحدة أو السيارة أو الخدمة التي تبحث عنها وسأرشح لك الأنسب فوراً.',
            ads: [],
        },
    ]);

    const sendMessage = async (e) => {
        e.preventDefault();
        const text = input.trim();
        if (!text || loading) return;

        setInput('');
        setMessages((prev) => [...prev, { role: 'user', text, ads: [] }]);
        setLoading(true);

        try {
            const res = await publicApi.chatSearch({ message: text });
            const data = res?.data || {};
            setMessages((prev) => [
                ...prev,
                {
                    role: 'assistant',
                    text: data.reply || data.answer || 'إليك أفضل النتائج المطابقة لطلبك:',
                    ads: Array.isArray(data.ads) ? data.ads : [],
                },
            ]);
        } catch (err) {
            setMessages((prev) => [
                ...prev,
                {
                    role: 'assistant',
                    text: err?.response?.data?.message || 'حدث خطأ أثناء الاتصال بالمساعد الذكي. حاول مرة أخرى.',
                    ads: [],
                },
            ]);
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="fixed bottom-5 start-5 z-50">
            <AnimatePresence>
                {open && (
                    <motion.div
                        initial={{ opacity: 0, y: 16, scale: 0.96 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        exit={{ opacity: 0, y: 12, scale: 0.96 }}
                        transition={{ duration: 0.2 }}
                        className="mb-3 flex h-[480px] w-[min(370px,calc(100vw-2.5rem))] flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-2xl"
                    >
                        <div className="flex items-center justify-between bg-[#0F5132] px-4 py-3 text-white">
                            <div className="flex items-center gap-2">
                                <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-white/15">
                                    <Bot className="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 className="text-sm font-bold">مساعد إيجاركو الذكي</h3>
                                    <p className="text-[11px] text-emerald-100">بحث فوري بالذكاء الاصطناعي</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setOpen(false)}
                                aria-label="إغلاق الشات"
                                className="rounded-lg p-1 text-white/80 transition hover:bg-white/15 hover:text-white"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <div className="flex-1 space-y-3 overflow-y-auto bg-[#FAF9F6] p-3">
                            {messages.map((msg, idx) => (
                                <div
                                    key={idx}
                                    className={`flex flex-col ${msg.role === 'user' ? 'items-start' : 'items-end'}`}
                                >
                                    <div
                                        className={`max-w-[85%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed ${
                                            msg.role === 'user'
                                                ? 'bg-[#0F5132] text-white'
                                                : 'border border-[#E5E7EB] bg-white text-[#18181B]'
                                        }`}
                                    >
                                        {msg.text}
                                    </div>

                                    {msg.ads?.length > 0 && (
                                        <div className="mt-2 w-full space-y-1.5">
                                            {msg.ads.slice(0, 4).map((ad) => (
                                                <Link
                                                    key={ad.id}
                                                    to={`/ads/${ad.id}`}
                                                    onClick={() => setOpen(false)}
                                                    className="flex items-center justify-between gap-2 rounded-xl border border-[#E5E7EB] bg-white p-2 text-xs transition hover:border-[#0F5132]"
                                                >
                                                    <div className="min-w-0">
                                                        <p className="truncate font-bold text-[#18181B]">{ad.title}</p>
                                                        <p className="text-[11px] font-semibold text-[#0F5132] tabular-nums">
                                                            {Number(ad.price || 0).toLocaleString('ar-EG')} ج.م
                                                        </p>
                                                    </div>
                                                    <ArrowUpLeft className="h-4 w-4 shrink-0 text-[#D97706]" />
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            ))}

                            {loading && (
                                <div className="flex justify-end">
                                    <div className="rounded-2xl border border-[#E5E7EB] bg-white px-3.5 py-2 text-xs text-zinc-500">
                                        جاري البحث عن أفضل الترشيحات...
                                    </div>
                                </div>
                            )}
                        </div>

                        <form onSubmit={sendMessage} className="flex items-center gap-2 border-t border-[#E5E7EB] bg-white p-2.5">
                            <input
                                type="text"
                                value={input}
                                onChange={(e) => setInput(e.target.value)}
                                placeholder="مثال: شقة مفروشة في التجمع بـ 15 ألف..."
                                className="flex-1 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 py-2 text-xs outline-none focus:border-[#0F5132]"
                            />
                            <button
                                type="submit"
                                disabled={loading || !input.trim()}
                                className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0F5132] text-white transition hover:bg-[#0B3E26] disabled:opacity-50"
                            >
                                <Send className="h-4 w-4" />
                            </button>
                        </form>
                    </motion.div>
                )}
            </AnimatePresence>

            <button
                type="button"
                onClick={() => setOpen((v) => !v)}
                className="flex items-center gap-2 rounded-full bg-[#0F5132] px-4 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-[#0B3E26]"
            >
                <Sparkles className="h-4 w-4 text-[#F59E0B]" />
                <span>اسأل الذكاء الاصطناعي</span>
            </button>
        </div>
    );
}
