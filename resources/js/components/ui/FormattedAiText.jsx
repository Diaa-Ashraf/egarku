import React from 'react';

function renderInline(line, keyPrefix) {
    const parts = String(line || '').split(/(\*\*[^*]+\*\*|`[^`]+`)/g);

    return parts.map((part, idx) => {
        if (part.startsWith('**') && part.endsWith('**') && part.length > 4) {
            return (
                <strong key={`${keyPrefix}-b-${idx}`} className="font-extrabold text-[#18181B]">
                    {part.slice(2, -2)}
                </strong>
            );
        }

        if (part.startsWith('`') && part.endsWith('`') && part.length > 2) {
            return (
                <code
                    key={`${keyPrefix}-c-${idx}`}
                    dir="ltr"
                    className="mx-0.5 inline-block rounded-md border border-[#E5E7EB] bg-white px-1.5 py-0.5 font-mono text-[11px] font-bold text-[#B45309]"
                >
                    {part.slice(1, -1)}
                </code>
            );
        }

        const cleaned = part.replace(/\*\*/g, '');

        return <React.Fragment key={`${keyPrefix}-t-${idx}`}>{cleaned}</React.Fragment>;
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

export default function FormattedAiText({ text }) {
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
                                                {renderInline(header, `th-${idx}-${hIdx}`)}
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
                                                    {renderInline(row[cIdx] ?? '', `td-${idx}-${rIdx}-${cIdx}`)}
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

                const headingMatch = line.match(/^#{1,3}\s+(.+)$/);
                if (headingMatch) {
                    return (
                        <p key={`h-${idx}`} className="pt-1 font-extrabold text-[#18181B]">
                            {renderInline(headingMatch[1], `h-${idx}`)}
                        </p>
                    );
                }

                const bulletMatch = line.match(/^[\*\-•]\s+(.+)$/);
                if (bulletMatch) {
                    return (
                        <div key={`ul-${idx}`} className="flex items-start gap-2 ps-1">
                            <span className="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-[#E68A2E]" aria-hidden="true" />
                            <span className="min-w-0 flex-1">{renderInline(bulletMatch[1], `ul-${idx}`)}</span>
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
                            <span className="min-w-0 flex-1">{renderInline(numberedMatch[2], `ol-${idx}`)}</span>
                        </div>
                    );
                }

                return <p key={`p-${idx}`}>{renderInline(line, `p-${idx}`)}</p>;
            })}
        </div>
    );
}
