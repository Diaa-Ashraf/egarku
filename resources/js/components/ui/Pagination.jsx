import React from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

export default function Pagination({ meta, onPageChange }) {
    if (!meta || meta.last_page <= 1) {
        return null;
    }

    const current = meta.current_page;
    const last = meta.last_page;
    const pages = [];
    const start = Math.max(1, current - 2);
    const end = Math.min(last, current + 2);

    for (let i = start; i <= end; i += 1) {
        pages.push(i);
    }

    return (
        <nav aria-label="التنقل بين الصفحات" className="mt-8 flex items-center justify-center gap-1.5">
            <button
                type="button"
                disabled={current <= 1}
                onClick={() => onPageChange(current - 1)}
                className="flex h-10 w-10 items-center justify-center rounded-xl border border-[#E5E7EB] bg-white text-zinc-700 transition hover:border-[#0F5132] hover:text-[#0F5132] disabled:opacity-40"
            >
                <ChevronRight className="h-4 w-4" />
            </button>

            {pages.map((page) => (
                <button
                    key={page}
                    type="button"
                    onClick={() => onPageChange(page)}
                    className={`h-10 min-w-10 rounded-xl px-3 text-sm font-bold tabular-nums transition ${
                        page === current
                            ? 'bg-[#0F5132] text-white shadow-sm'
                            : 'border border-[#E5E7EB] bg-white text-zinc-700 hover:border-[#0F5132] hover:text-[#0F5132]'
                    }`}
                >
                    {page}
                </button>
            ))}

            <button
                type="button"
                disabled={current >= last}
                onClick={() => onPageChange(current + 1)}
                className="flex h-10 w-10 items-center justify-center rounded-xl border border-[#E5E7EB] bg-white text-zinc-700 transition hover:border-[#0F5132] hover:text-[#0F5132] disabled:opacity-40"
            >
                <ChevronLeft className="h-4 w-4" />
            </button>
        </nav>
    );
}
