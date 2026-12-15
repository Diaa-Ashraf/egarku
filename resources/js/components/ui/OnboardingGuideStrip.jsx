import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { ArrowLeft, Sparkles, X } from 'lucide-react';

function readDismissed(storageKey) {
    if (typeof window === 'undefined' || !storageKey) {
        return true;
    }
    try {
        return window.localStorage.getItem(storageKey) === '1';
    } catch {
        return false;
    }
}

export default function OnboardingGuideStrip({
    storageKey,
    badge,
    title,
    items = [],
    onAction,
    containerClassName = 'w-full px-4 pt-6 sm:px-6 lg:px-8 2xl:px-10',
}) {
    const reduceMotion = useReducedMotion();
    const [dismissed, setDismissed] = useState(() => readDismissed(storageKey));

    useEffect(() => {
        setDismissed(readDismissed(storageKey));
    }, [storageKey]);

    const handleDismiss = () => {
        setDismissed(true);
        if (typeof window === 'undefined' || !storageKey) return;
        try {
            window.localStorage.setItem(storageKey, '1');
        } catch {
            // Ignore private-mode storage restrictions
        }
    };

    const visible = !dismissed && Array.isArray(items) && items.length > 0;

    return (
        <AnimatePresence>
            {visible && (
                <motion.aside
                    key={storageKey}
                    aria-label={title || badge || 'إرشادات المنصة'}
                    initial={reduceMotion ? false : { opacity: 0, y: -8 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={reduceMotion ? undefined : { opacity: 0, y: -6 }}
                    transition={
                        reduceMotion ? { duration: 0 } : { duration: 0.25, ease: [0.22, 1, 0.36, 1] }
                    }
                    className={containerClassName}
                >
                    <div className="rounded-2xl border border-[#E5E7EB] bg-[#FAF8F2] p-4 shadow-xs sm:p-5">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div className="flex flex-wrap items-center gap-2 text-start">
                                {badge && (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1 text-[11px] font-extrabold text-[#C9731C] shadow-2xs">
                                        <Sparkles className="h-3 w-3" />
                                        <span>{badge}</span>
                                    </span>
                                )}
                                {title && (
                                    <h2 className="text-sm font-black text-[#19326A] sm:text-base">
                                        {title}
                                    </h2>
                                )}
                            </div>

                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={handleDismiss}
                                    className="inline-flex min-h-9 items-center rounded-xl bg-[#19326A] px-3.5 text-xs font-extrabold text-white transition hover:bg-[#122550]"
                                >
                                    فهمت
                                </button>
                                <button
                                    type="button"
                                    onClick={handleDismiss}
                                    aria-label="إغلاق الإرشادات"
                                    className="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5E7EB] bg-white text-zinc-500 transition hover:border-zinc-300 hover:text-zinc-800"
                                >
                                    <X className="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        <div className="mt-3.5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            {items.map((item) => {
                                const Icon = item.icon;
                                const cardContent = (
                                    <>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A] transition-colors group-hover:bg-[#19326A] group-hover:text-white">
                                            {Icon && <Icon className="h-4 w-4" />}
                                        </span>
                                        <div className="min-w-0 flex-1 text-start">
                                            <p className="truncate text-xs font-extrabold text-[#19326A]">
                                                {item.label}
                                            </p>
                                            <p className="mt-0.5 line-clamp-2 text-[11px] font-medium leading-relaxed text-zinc-600">
                                                {item.hint}
                                            </p>
                                        </div>
                                        <ArrowLeft className="h-3.5 w-3.5 shrink-0 text-zinc-400 transition-transform group-hover:-translate-x-0.5 group-hover:text-[#C9731C]" />
                                    </>
                                );

                                const cardClass =
                                    'group flex min-h-14 w-full items-center gap-3 rounded-xl border border-[#E5E7EB] bg-white p-3 transition-[transform,border-color,box-shadow] duration-150 hover:-translate-y-0.5 hover:border-[#19326A]/35 hover:shadow-sm';

                                if (item.to) {
                                    return (
                                        <Link key={item.id} to={item.to} className={cardClass}>
                                            {cardContent}
                                        </Link>
                                    );
                                }

                                return (
                                    <button
                                        key={item.id}
                                        type="button"
                                        onClick={() => onAction?.(item.actionValue)}
                                        className={cardClass}
                                    >
                                        {cardContent}
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                </motion.aside>
            )}
        </AnimatePresence>
    );
}
