import React from 'react';

export default function SkeletonCard() {
    return (
        <div className="overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white p-3 animate-pulse">
            <div className="aspect-[4/3] w-full rounded-xl bg-zinc-200" />
            <div className="mt-3 space-y-2.5">
                <div className="h-4 w-3/4 rounded bg-zinc-200" />
                <div className="h-5 w-1/2 rounded bg-zinc-200" />
                <div className="h-3.5 w-2/3 rounded bg-zinc-100" />
                <div className="flex gap-2 pt-2">
                    <div className="h-9 flex-1 rounded-xl bg-zinc-200" />
                    <div className="h-9 w-9 rounded-xl bg-zinc-200" />
                </div>
            </div>
        </div>
    );
}
