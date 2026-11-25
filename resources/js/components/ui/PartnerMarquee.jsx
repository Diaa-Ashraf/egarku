import React, { useMemo, useState } from 'react';
import { Link } from 'react-router-dom';

export const FALLBACK_PARTNERS = [
    { id: 'p1', name: 'EMAAR', logo: '/images/partners/emaar.svg', website: 'https://emaar.com' },
    { id: 'p2', name: 'MOUNTAIN VIEW', logo: '/images/partners/mountain-view.svg', website: 'https://mountainviewegypt.com' },
    { id: 'p3', name: 'HASSAN ALLAM', logo: '/images/partners/hassan-allam.svg', website: 'https://hassanallam.com' },
    { id: 'p4', name: 'CITY EDGE', logo: '/images/partners/city-edge.svg', website: 'https://cityedgedevelopments.com' },
    { id: 'p5', name: 'PALM HILLS', logo: '/images/partners/palm-hills.svg', website: 'https://palmhillsdevelopments.com' },
    { id: 'p6', name: 'OUD الشرقيون', logo: '/images/partners/oud.svg', website: 'https://oud-egypt.com' },
    { id: 'p7', name: 'معمار المرشدى', logo: '/images/partners/marshady.svg', website: 'https://morshedy.com' },
    { id: 'p8', name: 'SODIC', logo: '/images/partners/sodic.svg', website: 'https://sodic.com' },
];

const SAFE_EXTERNAL_URL_RE = /^https?:\/\//i;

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
            />
        ) : (
            <span className="text-xs font-black tracking-wide text-[#19326A]">{partner.name}</span>
        );

    const safeExternalUrl =
        typeof partner.website === 'string' && SAFE_EXTERNAL_URL_RE.test(partner.website)
            ? partner.website
            : null;

    if (safeExternalUrl) {
        return (
            <a
                href={safeExternalUrl}
                target="_blank"
                rel="noopener noreferrer"
                tabIndex={decorative ? -1 : undefined}
                className={cardClassName}
            >
                {content}
            </a>
        );
    }

    const internalTo = partner.vendor_profile_id ? `/vendors/${partner.vendor_profile_id}` : '/search';

    return (
        <Link to={internalTo} tabIndex={decorative ? -1 : undefined} className={cardClassName}>
            {content}
        </Link>
    );
}

/**
 * Shared seamless dual-track horizontal partner marquee with safe external link handling.
 */
export default function PartnerMarquee({ apiPartners = [], compact = false, keyPrefix = 'p' }) {
    const repeatedPartners = useMemo(() => {
        const list =
            apiPartners.length > 0
                ? apiPartners.map((p) => ({
                      ...p,
                      logo: p.logo || `/images/partners/${String(p.name || '').toLowerCase().replace(/\s+/g, '-')}.svg`,
                  }))
                : FALLBACK_PARTNERS;

        const repeats = Math.max(2, Math.ceil(16 / list.length));
        return Array.from({ length: repeats }, () => list).flat();
    }, [apiPartners]);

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
