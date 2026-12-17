import React from 'react';
import { Link } from 'react-router-dom';

const KNOWN_INTERNAL_PATH_REGEX =
    /^\/(?:contact|matching|rooms|old-rent|inspections|credit-score|coming-soon|b2b|search|dashboard|saved|ads(?:\/\d+)?)(?:\?[^\s()،.\u060C]*)?$/;

const BARE_ROUTE_SPLIT_REGEX =
    /(\/(?:contact|matching|rooms|old-rent|inspections|credit-score|coming-soon|b2b|search|dashboard|saved)(?:\?[^\s()،.\u060C]*)?)/g;

function RoutePillLink({ to, label, onNavigate, isInlineText = false }) {
    if (isInlineText) {
        return (
            <Link
                to={to}
                onClick={onNavigate}
                className="font-bold text-[#B45309] underline decoration-[#E68A2E]/60 underline-offset-2 transition hover:text-[#18181B]"
            >
                {label}
            </Link>
        );
    }

    return (
        <Link
            to={to}
            onClick={onNavigate}
            dir="ltr"
            className="mx-0.5 inline-flex items-center rounded-md border border-[#E68A2E]/40 bg-[#FFF7ED] px-1.5 py-0.5 font-mono text-[11px] font-bold text-[#B45309] transition hover:border-[#E68A2E] hover:bg-[#FFEDD5] hover:text-[#18181B]"
        >
            {label}
        </Link>
    );
}

function renderPlainWithRoutes(text, keyPrefix, onNavigate) {
    const cleaned = String(text || '').replace(/\*\*/g, '');
    const segments = cleaned.split(BARE_ROUTE_SPLIT_REGEX);

    return segments.map((seg, idx) => {
        if (KNOWN_INTERNAL_PATH_REGEX.test(seg)) {
            return (
                <RoutePillLink
                    key={`${keyPrefix}-r-${idx}`}
                    to={seg}
                    label={seg}
                    onNavigate={onNavigate}
                />
            );
        }

        return <React.Fragment key={`${keyPrefix}-p-${idx}`}>{seg}</React.Fragment>;
    });
}

function renderInline(line, keyPrefix, onNavigate) {
    const tokenRegex = /(\[[^\]]+\]\([^)]+\)|\*\*[^*]+\*\*|`[^`]+`|\*[^*\n]+?\*)/g;
    const parts = String(line || '').split(tokenRegex);

    return parts.map((part, idx) => {
        const mdLinkMatch = part.match(/^\[([^\]]+)\]\(([^)]+)\)$/);
        if (mdLinkMatch) {
            const label = mdLinkMatch[1].trim();
            const href = mdLinkMatch[2].trim();
            if (href.startsWith('/') && !href.startsWith('//')) {
                return (
                    <RoutePillLink
                        key={`${keyPrefix}-ml-${idx}`}
                        to={href}
                        label={label}
                        onNavigate={onNavigate}
                        isInlineText
                    />
                );
            }
            if (/^https?:\/\//i.test(href)) {
                return (
                    <a
                        key={`${keyPrefix}-el-${idx}`}
                        href={href}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="font-bold text-[#B45309] underline decoration-[#E68A2E]/60 underline-offset-2 transition hover:text-[#18181B]"
                    >
                        {label}
                    </a>
                );
            }

            return <React.Fragment key={`${keyPrefix}-lt-${idx}`}>{label}</React.Fragment>;
        }

        if (part.startsWith('**') && part.endsWith('**') && part.length > 4) {
            return (
                <strong key={`${keyPrefix}-b-${idx}`} className="font-extrabold text-[#18181B]">
                    {renderPlainWithRoutes(part.slice(2, -2), `${keyPrefix}-bi-${idx}`, onNavigate)}
                </strong>
            );
        }

        if (part.startsWith('`') && part.endsWith('`') && part.length > 2) {
            const inner = part.slice(1, -1).trim();
            if (KNOWN_INTERNAL_PATH_REGEX.test(inner)) {
                return (
                    <RoutePillLink
                        key={`${keyPrefix}-cr-${idx}`}
                        to={inner}
                        label={inner}
                        onNavigate={onNavigate}
                    />
                );
            }

            return (
                <code
                    key={`${keyPrefix}-c-${idx}`}
                    dir="ltr"
                    className="mx-0.5 inline-block rounded-md border border-[#E5E7EB] bg-white px-1.5 py-0.5 font-mono text-[11px] font-bold text-[#B45309]"
                >
                    {inner}
                </code>
            );
        }

        if (part.startsWith('*') && part.endsWith('*') && part.length > 2) {
            return (
                <em key={`${keyPrefix}-i-${idx}`} className="italic text-[#52525B]">
                    {renderPlainWithRoutes(part.slice(1, -1), `${keyPrefix}-ii-${idx}`, onNavigate)}
                </em>
            );
        }

        return (
            <React.Fragment key={`${keyPrefix}-t-${idx}`}>
                {renderPlainWithRoutes(part, `${keyPrefix}-pr-${idx}`, onNavigate)}
            </React.Fragment>
        );
    });
}

function isTableRow(line) {
    return line.includes('|') && (line.startsWith('|') || line.endsWith('|') || line.split('|').length >= 3);
}

function isTableSeparator(line) {
    return /^\|?(\s*:?-{2,}:?\s*\|)+\s*:?-{2,}:?\s*\|?$/.test(line);
}

function parseTableCells(line) {
    const trimmed = line.replace(/^\|/, '').replace(/\|$/, '');

    return trimmed.split('|').map((cell) => cell.trim());
}

function buildBlocks(text) {
    const lines = String(text || '').split(/\r?\n/);
    const blocks = [];
    let i = 0;

    while (i < lines.length) {
        const line = lines[i].trim();

        if (
            i + 1 < lines.length &&
            isTableRow(line) &&
            isTableSeparator(lines[i + 1].trim())
        ) {
            const headers = parseTableCells(line);
            i += 2;
            const rows = [];
            while (i < lines.length) {
                const rowLine = lines[i].trim();
                if (!rowLine || !isTableRow(rowLine)) {
                    break;
                }
                if (!isTableSeparator(rowLine)) {
                    rows.push(parseTableCells(rowLine));
                }
                i += 1;
            }
            blocks.push({ type: 'table', headers, rows });
            continue;
        }

        blocks.push({ type: 'line', line });
        i += 1;
    }

    return blocks;
}

export default function FormattedAiText({ text, onNavigate = undefined }) {
    const blocks = buildBlocks(text);

    return (
        <div className="space-y-1.5 leading-relaxed">
            {blocks.map((block, idx) => {
                if (block.type === 'table') {
                    return (
                        <div
                            key={`tbl-${idx}`}
                            className="my-2 overflow-x-auto rounded-xl border border-[#E5E7EB] bg-white"
                        >
                            <table className="w-full border-collapse text-start text-xs">
                                <thead className="border-b border-[#E5E7EB] bg-[#F8F9FC] text-[#18181B]">
                                    <tr>
                                        {block.headers.map((header, hIdx) => (
                                            <th
                                                key={`th-${idx}-${hIdx}`}
                                                className="border-e border-[#E5E7EB]/70 px-2.5 py-2 text-start font-extrabold last:border-e-0"
                                            >
                                                {renderInline(header, `th-${idx}-${hIdx}`, onNavigate)}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#E5E7EB]/70">
                                    {block.rows.map((row, rIdx) => (
                                        <tr key={`tr-${idx}-${rIdx}`} className="even:bg-[#F8F9FC]/60">
                                            {block.headers.map((_, cIdx) => (
                                                <td
                                                    key={`td-${idx}-${rIdx}-${cIdx}`}
                                                    className="border-e border-[#E5E7EB]/70 px-2.5 py-1.5 align-top text-[#18181B] last:border-e-0"
                                                >
                                                    {renderInline(row[cIdx] ?? '', `td-${idx}-${rIdx}-${cIdx}`, onNavigate)}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    );
                }

                const { line } = block;
                if (!line) {
                    return <div key={`gap-${idx}`} className="h-1" aria-hidden="true" />;
                }

                if (/^[-*_]{3,}$/.test(line)) {
                    return <hr key={`hr-${idx}`} className="my-2 border-[#E5E7EB]" />;
                }

                const headingMatch = line.match(/^#{1,6}\s+(.+)$/);
                if (headingMatch) {
                    return (
                        <p key={`h-${idx}`} className="pt-1 font-extrabold text-[#18181B]">
                            {renderInline(headingMatch[1], `h-${idx}`, onNavigate)}
                        </p>
                    );
                }

                const bulletMatch = line.match(/^[\*\-•]\s+(.+)$/);
                if (bulletMatch) {
                    return (
                        <div key={`ul-${idx}`} className="flex items-start gap-2 ps-1">
                            <span className="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-[#E68A2E]" aria-hidden="true" />
                            <span className="min-w-0 flex-1">
                                {renderInline(bulletMatch[1], `ul-${idx}`, onNavigate)}
                            </span>
                        </div>
                    );
                }

                const numberedMatch = line.match(/^(\d+)[\.\)]\s+(.+)$/);
                if (numberedMatch) {
                    return (
                        <div key={`ol-${idx}`} className="flex items-start gap-2 ps-1">
                            <span className="shrink-0 font-extrabold text-[#B45309] tabular-nums">
                                {numberedMatch[1]}.
                            </span>
                            <span className="min-w-0 flex-1">
                                {renderInline(numberedMatch[2], `ol-${idx}`, onNavigate)}
                            </span>
                        </div>
                    );
                }

                return <p key={`p-${idx}`}>{renderInline(line, `p-${idx}`, onNavigate)}</p>;
            })}
        </div>
    );
}
