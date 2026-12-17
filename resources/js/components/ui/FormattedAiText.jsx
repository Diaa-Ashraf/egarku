import React from 'react';

function renderInlineBold(line, keyPrefix) {
    const parts = String(line || '').split(/(\*\*[^*]+\*\*)/g);

    return parts.map((part, idx) => {
        if (part.startsWith('**') && part.endsWith('**') && part.length > 4) {
            return (
                <strong key={`${keyPrefix}-b-${idx}`} className="font-extrabold text-[#19326A]">
                    {part.slice(2, -2)}
                </strong>
            );
        }

        return <React.Fragment key={`${keyPrefix}-t-${idx}`}>{part}</React.Fragment>;
    });
}

export default function FormattedAiText({ text }) {
    const lines = String(text || '').split(/\r?\n/);

    return (
        <div className="space-y-1.5 leading-relaxed">
            {lines.map((rawLine, idx) => {
                const line = rawLine.trim();
                if (!line) {
                    return <div key={`gap-${idx}`} className="h-1" aria-hidden="true" />;
                }

                const headingMatch = line.match(/^#{1,3}\s+(.+)$/);
                if (headingMatch) {
                    return (
                        <p key={`h-${idx}`} className="pt-1 font-extrabold text-[#19326A]">
                            {renderInlineBold(headingMatch[1], `h-${idx}`)}
                        </p>
                    );
                }

                const bulletMatch = line.match(/^[\*\-•]\s+(.+)$/);
                if (bulletMatch) {
                    return (
                        <div key={`ul-${idx}`} className="flex items-start gap-2 ps-1">
                            <span className="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-[#E68A2E]" aria-hidden="true" />
                            <span className="min-w-0 flex-1">{renderInlineBold(bulletMatch[1], `ul-${idx}`)}</span>
                        </div>
                    );
                }

                const numberedMatch = line.match(/^(\d+)[\.\)]\s+(.+)$/);
                if (numberedMatch) {
                    return (
                        <div key={`ol-${idx}`} className="flex items-start gap-2 ps-1">
                            <span className="shrink-0 font-extrabold text-[#19326A] tabular-nums">
                                {numberedMatch[1]}.
                            </span>
                            <span className="min-w-0 flex-1">{renderInlineBold(numberedMatch[2], `ol-${idx}`)}</span>
                        </div>
                    );
                }

                return <p key={`p-${idx}`}>{renderInlineBold(line, `p-${idx}`)}</p>;
            })}
        </div>
    );
}
