import React, { useMemo, useState } from 'react';
import { Link } from 'react-router-dom';

function PartnerLogoCard({ partner, compact = false, decorative = false }) {
    const [imgError, setImgError] = useState(false);

    const cardClassName = compact
        ? 'flex h-14 min-w-[170px] shrink-0 items-center justify-center rounded-xl border border-zinc-200/80 bg-white px-5 py-2 shadow-xs transition-[transform,border-color,box-shadow] duration-200 hover:-translate-y-0.5 hover:border-[#19326A] hover:shadow-md'
        : 'flex h-16 min-w-[180px] shrink-0 items-center justify-center rounded-xl border border-zinc-200/80 bg-white px-5 py-2.5 shadow-xs transition-[transform,border-color,box-shadow] duration-200 hover:-translate-y-0.5 hover:border-[#19326A] hover:shadow-md';

    const imgClassName = compact ? 'h-8 w-auto max-w-[130px] object-contain' : 'h-9 w-auto max-w-[140px] object-contain';

    const content =
        partner.logo && !imgError ? (
            <img
                src={partner.logo}
                alt={partner.name}
                onError={() => setImgError(true)}
                className={imgClassName}
                loading="lazy"
            />
        ) : (
            <span className="text-xs font-black tracking-wide text-[#19326A]">{partner.name}</span>
        );

    const internalTo = partner.vendor_profile_id
        ? `/vendors/${partner.vendor_profile_id}`
        : `/search?q=${encodeURIComponent(partner.name || '')}`;

    return (
        <Link
            to={internalTo}
            tabIndex={decorative ? -1 : undefined}
            aria-label={`عرض إعلانات ${partner.name}`}
            className={cardClassName}
        >
            {content}
        </Link>
    );
}

/**
 * Shared seamless dual-track horizontal partner marquee backed exclusively by live database partners.
 */
export default function PartnerMarquee({ apiPartners = [], compact = false, keyPrefix = 'p' }) {
    const list = useMemo(() => (Array.isArray(apiPartners) ? apiPartners : []), [apiPartners]);

    const repeatedPartners = useMemo(() => {
        if (list.length === 0) return [];
        const repeats = Math.max(2, Math.ceil(16 / list.length));
        return Array.from({ length: repeats }, () => list).flat();
    }, [list]);

    if (repeatedPartners.length === 0) {
        return null;
    }

    return (
        <div className="relative overflow-hidden" dir="ltr">
            <div className="pointer-events-none absolute inset-y-0 left-0 z-10 w-16 bg-gradient-to-r from-[#FAF8F2] to-transparent sm:w-28" />
            <div className="pointer-events-none absolute inset-y-0 right-0 z-10 w-16 bg-gradient-to-l from-[#FAF8F2] to-transparent sm:w-28" />

            <div className="marquee-container flex overflow-hidden py-2" dir="ltr">
                <div className="animate-marquee-loop flex shrink-0 items-center gap-6 pe-6">
                    {repeatedPartners.map((partner, idx) => (
                        <PartnerLogoCard
                            key={`${keyPrefix}-t1-${partner.id || partner.name}-${idx}`}
                            partner={partner}
                            compact={compact}
                        />
                    ))}
                </div>

                <div className="animate-marquee-loop flex shrink-0 items-center gap-6 pe-6" aria-hidden="true">
                    {repeatedPartners.map((partner, idx) => (
                        <PartnerLogoCard
                            key={`${keyPrefix}-t2-${partner.id || partner.name}-${idx}`}
                            partner={partner}
                            compact={compact}
                            decorative
                        />
                    ))}
                </div>
            </div>
        </div>
    );
}
