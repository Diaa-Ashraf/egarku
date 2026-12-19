import React, { useCallback, useEffect, useRef, useState } from 'react';
import { useLocation } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { BellRing, CheckCircle2, Share, Smartphone, X } from 'lucide-react';
import { authApi } from '../../api/modules/authApi';
import { useAuth } from '../../contexts/AuthContext';
import { enableFcmPush, getArabicPushError, getPushSupportState } from '../../utils/fcmPush';

const SNOOZE_KEY = 'ejarku_push_prompt_snooze_until';
const SNOOZE_MS = 7 * 24 * 60 * 60 * 1000;

function isSnoozed() {
    try {
        const until = Number(window.localStorage.getItem(SNOOZE_KEY) || 0);
        return Number.isFinite(until) && until > Date.now();
    } catch {
        return false;
    }
}

function snoozePrompt() {
    try {
        window.localStorage.setItem(SNOOZE_KEY, String(Date.now() + SNOOZE_MS));
    } catch {
        // Ignore storage errors in private browsing mode
    }
}

export default function PushPromptModal() {
    const { user } = useAuth();
    const location = useLocation();
    const reduceMotion = useReducedMotion();
    const userId = user?.id;
    const isNotificationsPage = location.pathname === '/notifications';
    const primaryBtnRef = useRef(null);
    const dialogRef = useRef(null);
    const busyRef = useRef(false);
    const [open, setOpen] = useState(false);
    const [pushState, setPushState] = useState({ supported: false, reason: '' });
    const [busy, setBusy] = useState(false);
    const [errorText, setErrorText] = useState('');
    busyRef.current = busy;

    const handleClose = useCallback(() => {
        snoozePrompt();
        setOpen(false);
    }, []);

    useEffect(() => {
        if (!userId || isNotificationsPage || isSnoozed()) {
            setOpen(false);
            return undefined;
        }

        let active = true;
        const timerId = window.setTimeout(() => {
            getPushSupportState().then((state) => {
                if (!active) return;
                if (state.reason === 'not_configured' || state.reason === 'unsupported_browser') {
                    return;
                }
                if (state.enabled || state.permission === 'denied') {
                    return;
                }
                if (state.supported || state.reason === 'ios_requires_install') {
                    setPushState(state);
                    setErrorText('');
                    setOpen(true);
                }
            });
        }, 1000);

        return () => {
            active = false;
            window.clearTimeout(timerId);
        };
    }, [userId, isNotificationsPage]);

    useEffect(() => {
        if (!open) return undefined;
        const previouslyFocused = document.activeElement;
        const prevOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        primaryBtnRef.current?.focus();

        const onKeyDown = (e) => {
            if (e.key === 'Escape' && !busyRef.current) {
                handleClose();
                return;
            }
            if (e.key === 'Tab' && dialogRef.current) {
                const focusables = dialogRef.current.querySelectorAll(
                    'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                );
                if (focusables.length === 0) {
                    e.preventDefault();
                    return;
                }
                const first = focusables[0];
                const last = focusables[focusables.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        };
        const onPushUpdated = (e) => {
            if (e?.detail?.enabled || e?.detail?.permission === 'denied') {
                setOpen(false);
            }
        };

        window.addEventListener('keydown', onKeyDown);
        window.addEventListener('ejarku:push-updated', onPushUpdated);
        return () => {
            document.body.style.overflow = prevOverflow;
            window.removeEventListener('keydown', onKeyDown);
            window.removeEventListener('ejarku:push-updated', onPushUpdated);
            if (previouslyFocused instanceof HTMLElement && previouslyFocused.isConnected) {
                previouslyFocused.focus();
            }
        };
    }, [open, handleClose]);

    const handleEnable = async () => {
        setBusy(true);
        setErrorText('');
        try {
            await enableFcmPush(authApi.saveDeviceToken);
            window.dispatchEvent(new CustomEvent('ejarku:push-updated', { detail: { enabled: true, permission: 'granted' } }));
            setOpen(false);
        } catch (err) {
            const nextPermission = typeof Notification !== 'undefined' ? Notification.permission : 'default';
            if (nextPermission === 'denied') {
                snoozePrompt();
                window.dispatchEvent(new CustomEvent('ejarku:push-updated', { detail: { enabled: false, permission: 'denied' } }));
                setOpen(false);
                return;
            }
            setErrorText(getArabicPushError(err));
        } finally {
            setBusy(false);
        }
    };

    const isIosInstall = pushState.reason === 'ios_requires_install';

    return (
        <AnimatePresence>
            {open && (
                <motion.div
                    initial={reduceMotion ? { opacity: 1 } : { opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={{ opacity: 0 }}
                    transition={{ duration: reduceMotion ? 0 : 0.18 }}
                    onClick={(e) => {
                        if (e.target === e.currentTarget && !busy) {
                            handleClose();
                        }
                    }}
                    className="fixed inset-0 z-[60] flex items-end justify-center bg-[#18181B]/50 p-4 pb-[max(1rem,env(safe-area-inset-bottom))] backdrop-blur-[2px] sm:items-center"
                >
                    <motion.div
                        ref={dialogRef}
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="push-prompt-title"
                        aria-describedby="push-prompt-desc"
                        initial={reduceMotion ? { opacity: 1 } : { opacity: 0, y: 18, scale: 0.97 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        exit={reduceMotion ? { opacity: 0 } : { opacity: 0, y: 12, scale: 0.97 }}
                        transition={{ duration: reduceMotion ? 0 : 0.22, ease: [0.22, 1, 0.36, 1] }}
                        className="relative max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-2xl sm:p-6"
                    >
                        <button
                            type="button"
                            disabled={busy}
                            onClick={handleClose}
                            aria-label="إغلاق"
                            className="absolute end-3 top-3 inline-flex h-10 w-10 items-center justify-center rounded-xl text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-700 disabled:opacity-40"
                        >
                            <X aria-hidden="true" className="h-4 w-4" />
                        </button>

                        <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#FFF4E5] text-[#C9731C]">
                            {isIosInstall ? <Smartphone aria-hidden="true" className="h-6 w-6" /> : <BellRing aria-hidden="true" className="h-6 w-6" />}
                        </div>

                        <h2 id="push-prompt-title" className="mt-4 text-lg font-extrabold text-[#19326A]">
                            {isIosInstall ? 'فعّل إشعارات الآيفون في خطوتين' : 'خلّيك أول واحد يعرف'}
                        </h2>

                        {isIosInstall ? (
                            <div id="push-prompt-desc" className="mt-3 space-y-2.5 rounded-xl bg-[#F8F9FC] p-3.5 text-xs leading-relaxed text-zinc-700 sm:text-sm">
                                <p className="flex items-start gap-2 font-semibold">
                                    <Share aria-hidden="true" className="mt-0.5 h-4 w-4 shrink-0 text-[#E68A2E]" />
                                    <span>1. اضغط زر المشاركة في Safari ثم اختر «إضافة إلى الشاشة الرئيسية».</span>
                                </p>
                                <p className="flex items-start gap-2 font-semibold">
                                    <BellRing aria-hidden="true" className="mt-0.5 h-4 w-4 shrink-0 text-[#E68A2E]" />
                                    <span>2. افتح إيجاركو من الأيقونة الجديدة واضغط «تفعيل الإشعارات».</span>
                                </p>
                            </div>
                        ) : (
                            <>
                                <p id="push-prompt-desc" className="mt-1.5 text-xs leading-relaxed text-zinc-600 sm:text-sm">
                                    فعّل إشعارات الموبايل مجاناً عشان يوصلك تنبيه فوري حتى لو الموقع مقفول:
                                </p>
                                <ul className="mt-3 space-y-2 text-xs font-semibold text-[#18181B] sm:text-sm">
                                    <li className="flex items-center gap-2">
                                        <CheckCircle2 aria-hidden="true" className="h-4 w-4 shrink-0 text-emerald-600" />
                                        <span>أول ما تنزل وحدة مطابقة لمواصفاتك</span>
                                    </li>
                                    <li className="flex items-center gap-2">
                                        <CheckCircle2 aria-hidden="true" className="h-4 w-4 shrink-0 text-emerald-600" />
                                        <span>استفسارات العملاء وطلبات الغرف فوراً</span>
                                    </li>
                                    <li className="flex items-center gap-2">
                                        <CheckCircle2 aria-hidden="true" className="h-4 w-4 shrink-0 text-emerald-600" />
                                        <span>تحديثات إعلاناتك ومحاضر الاستلام والبلاغات</span>
                                    </li>
                                </ul>
                            </>
                        )}

                        {errorText && (
                            <p role="alert" className="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">
                                {errorText}
                            </p>
                        )}

                        <div className="mt-5 flex flex-col gap-2 sm:flex-row-reverse">
                            {isIosInstall ? (
                                <button
                                    ref={primaryBtnRef}
                                    type="button"
                                    onClick={handleClose}
                                    className="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-[#19326A] px-5 py-2.5 text-sm font-extrabold text-white transition hover:bg-[#122550]"
                                >
                                    فهمت
                                </button>
                            ) : (
                                <>
                                    <button
                                        ref={primaryBtnRef}
                                        type="button"
                                        disabled={busy}
                                        onClick={handleEnable}
                                        className="inline-flex min-h-[44px] flex-1 items-center justify-center gap-2 rounded-xl bg-[#E68A2E] px-5 py-2.5 text-sm font-extrabold text-white transition hover:bg-[#C9731C] disabled:opacity-50"
                                    >
                                        <BellRing aria-hidden="true" className="h-4 w-4" />
                                        <span>{busy ? 'جاري التفعيل...' : 'تفعيل الإشعارات'}</span>
                                    </button>
                                    <button
                                        type="button"
                                        disabled={busy}
                                        onClick={handleClose}
                                        className="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#E5E7EB] bg-white px-5 py-2.5 text-sm font-bold text-zinc-700 transition hover:bg-zinc-50 disabled:opacity-50 sm:w-auto"
                                    >
                                        لاحقاً
                                    </button>
                                </>
                            )}
                        </div>
                    </motion.div>
                </motion.div>
            )}
        </AnimatePresence>
    );
}
