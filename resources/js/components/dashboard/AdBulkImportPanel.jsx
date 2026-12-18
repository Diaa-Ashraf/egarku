import React, { useMemo, useState } from 'react';
import { motion, useReducedMotion } from 'motion/react';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    FileSpreadsheet,
    FileText,
    Upload,
    XCircle,
} from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';

const STATUS_BADGE_MAP = {
    valid: { label: 'جاهز للحفظ', cls: 'bg-[#ECFDF5] text-[#0F766E] border-[#0F766E]/25' },
    warning: { label: 'تنبيه قبل النشر', cls: 'bg-[#FFF7ED] text-[#B45309] border-[#E68A2E]/35' },
    error: { label: 'يحتاج تصحيح', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
};

export default function AdBulkImportPanel({ onImported = undefined }) {
    const reduceMotion = useReducedMotion();
    const [mode, setMode] = useState('file');
    const [file, setFile] = useState(null);
    const [rawText, setRawText] = useState('');
    const [previewing, setPreviewing] = useState(false);
    const [committing, setCommitting] = useState(false);
    const [downloading, setDownloading] = useState(false);
    const [error, setError] = useState('');
    const [successMsg, setSuccessMsg] = useState('');
    const [preview, setPreview] = useState(null);
    const [rows, setRows] = useState([]);

    const catalogs = preview?.catalogs || { marketplaces: [], categories: [], cities: [], areas: [] };

    const rowCounts = useMemo(() => {
        let ready = 0;
        let errored = 0;
        let selected = 0;
        rows.forEach((row) => {
            const hasRowError = !row.title?.trim() || !(Number(row.price) > 0) || !row.area_id;
            if (hasRowError) {
                errored += 1;
            } else {
                ready += 1;
                if (row.include) selected += 1;
            }
        });
        return { total: rows.length, ready, errored, selected };
    }, [rows]);

    const handleDownloadTemplate = async () => {
        setDownloading(true);
        setError('');
        try {
            const blob = await adsApi.downloadImportTemplate();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'ejarku-ads-import-template.csv';
            document.body.appendChild(a);
            a.click();
            a.remove();
            window.URL.revokeObjectURL(url);
        } catch {
            setError('تعذر تحميل ملف القالب حالياً.');
        } finally {
            setDownloading(false);
        }
    };

    const handlePreview = async (e) => {
        e.preventDefault();
        setError('');
        setSuccessMsg('');

        if (mode === 'file' && !file) {
            setError('اختر ملف Excel (.xlsx) أو CSV (.csv) أولاً.');
            return;
        }
        if (mode === 'text' && rawText.trim().length < 10) {
            setError('الصق نص إعلان واحد على الأقل (10 أحرف أو أكثر).');
            return;
        }

        setPreviewing(true);
        try {
            let res;
            if (mode === 'file') {
                const fd = new FormData();
                fd.append('file', file);
                res = await adsApi.previewImport(fd);
            } else {
                res = await adsApi.previewImport({ raw_text: rawText.trim() });
            }

            const data = res?.data || {};
            setPreview(data);
            setRows(Array.isArray(data.rows) ? data.rows : []);
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setError(firstErr || err?.response?.data?.message || 'تعذر قراءة بيانات الاستيراد.');
        } finally {
            setPreviewing(false);
        }
    };

    const updateRow = (index, patch) => {
        setRows((prev) =>
            prev.map((row, idx) => {
                if (idx !== index) return row;
                const next = { ...row, ...patch };
                const nextErrors = [];
                if (String(next.title || '').trim().length < 5) {
                    nextErrors.push('العنوان أقل من 5 أحرف.');
                }
                if (!(Number(next.price) > 0)) {
                    nextErrors.push('السعر غير صالح.');
                }
                if (!next.area_id) {
                    nextErrors.push('اختر المنطقة من القائمة.');
                }
                next.errors = nextErrors;
                next.status = nextErrors.length > 0 ? 'error' : (next.warnings?.length ? 'warning' : 'valid');
                if (nextErrors.length === 0 && patch.include === undefined && row.status === 'error') {
                    next.include = true;
                }
                return next;
            })
        );
    };

    const handleCommit = async () => {
        setError('');
        setSuccessMsg('');
        const selectedValid = rows.filter(
            (r) => r.include && String(r.title || '').trim().length >= 5 && Number(r.price) > 0 && r.area_id
        );
        if (selectedValid.length === 0) {
            setError('صحح الصفوف التي بها أخطاء أو فعّل صفاً واحداً على الأقل قبل الحفظ.');
            return;
        }

        setCommitting(true);
        try {
            const res = await adsApi.commitImport({
                source_type: preview?.source_type || 'csv',
                original_filename: preview?.original_filename || null,
                rows: selectedValid,
            });
            const importedCount = res?.data?.imported_count ?? selectedValid.length;
            setSuccessMsg(
                `تم حفظ ${importedCount} إعلان بنجاح في تبويب «إعلاناتي» بحالة قيد المراجعة — أرفق 3 صور لكل وحدة لتفعيل نشرها.`
            );
            setPreview(null);
            setRows([]);
            setFile(null);
            setRawText('');
            if (onImported) {
                onImported(res?.data);
            }
        } catch (err) {
            const firstErr = err?.response?.data?.errors
                ? Object.values(err.response.data.errors).flat()[0]
                : null;
            setError(firstErr || err?.response?.data?.message || 'تعذر حفظ الإعلانات المستوردة.');
        } finally {
            setCommitting(false);
        }
    };

    return (
        <div className="space-y-5 rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
            <div className="flex flex-wrap items-start justify-between gap-3 border-b border-[#E5E7EB] pb-4">
                <div className="flex items-center gap-2.5">
                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#18181B] text-[#E68A2E]">
                        <FileSpreadsheet className="h-5 w-5" />
                    </span>
                    <div>
                        <h2 className="text-base font-extrabold text-[#18181B] sm:text-lg">
                            استيراد الإعلانات بالجملة من Excel / CSV
                        </h2>
                        <p className="text-xs text-[#52525B]">
                            ارفع شيت وحداتك أو الصق إعلاناتك السابقة لمعاينتها وتصحيح الأخطاء قبل الحفظ بضغطة واحدة.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    disabled={downloading}
                    onClick={handleDownloadTemplate}
                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 py-2 text-xs font-extrabold text-[#18181B] transition hover:border-[#E68A2E] hover:text-[#B45309] disabled:opacity-60"
                >
                    <Download className="h-4 w-4 text-[#E68A2E]" />
                    {downloading ? 'جاري التحميل...' : 'تحميل قالب الشيت الجاهز (CSV)'}
                </button>
            </div>

            {error && (
                <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                    {error}
                </div>
            )}

            {successMsg && (
                <div className="rounded-xl border border-[#0F766E]/30 bg-[#ECFDF5] px-4 py-3 text-xs font-bold text-[#0F766E]">
                    {successMsg}
                </div>
            )}

            <div className="flex flex-wrap gap-2">
                <button
                    type="button"
                    onClick={() => setMode('file')}
                    className={`inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border px-3.5 text-xs font-extrabold transition ${
                        mode === 'file'
                            ? 'border-[#18181B] bg-[#18181B] text-white'
                            : 'border-[#E5E7EB] bg-[#F8F9FC] text-[#52525B] hover:border-[#E68A2E]'
                    }`}
                >
                    <Upload className="h-4 w-4" />
                    رفع ملف Excel / CSV
                </button>
                <button
                    type="button"
                    onClick={() => setMode('text')}
                    className={`inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border px-3.5 text-xs font-extrabold transition ${
                        mode === 'text'
                            ? 'border-[#18181B] bg-[#18181B] text-white'
                            : 'border-[#E5E7EB] bg-[#F8F9FC] text-[#52525B] hover:border-[#E68A2E]'
                    }`}
                >
                    <FileText className="h-4 w-4" />
                    استخراج من نص إعلانات منسوخ
                </button>
            </div>

            <form onSubmit={handlePreview} className="space-y-3">
                {mode === 'file' ? (
                    <label className="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-[#E68A2E]/45 bg-[#FFF7ED]/60 p-6 text-center transition focus-within:ring-2 focus-within:ring-[#19326A] hover:border-[#E68A2E]">
                        <Upload className="h-7 w-7 text-[#E68A2E]" />
                        <span className="mt-2 text-xs font-extrabold text-[#18181B]">
                            {file ? `تم اختيار: ${file.name}` : 'اختر ملف .xlsx أو .csv (حد أقصى 100 وحدة في الدفعة)'}
                        </span>
                        <span className="mt-1 text-[11px] text-[#52525B]">
                            الأعمدة المدعومة: العنوان، المحافظة، المنطقة، السعر، وحدة السعر، الغرف، الحمامات، المساحة، مفروش، الوصف.
                        </span>
                        <input
                            type="file"
                            accept=".xlsx,.csv,.txt"
                            className="sr-only"
                            onChange={(e) => {
                                setFile(e.target.files?.[0] || null);
                                setError('');
                            }}
                        />
                    </label>
                ) : (
                    <textarea
                        rows={5}
                        value={rawText}
                        onChange={(e) => {
                            setRawText(e.target.value);
                            setError('');
                        }}
                        placeholder={'ضع كل إعلان في سطر منفصل، مثال:\nشقة 3 غرف مفروشة في سموحة 15000 جنيه\nاستوديو في المعادي 10500 شهري 1 غرفة'}
                        className="w-full rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-3.5 text-xs leading-relaxed text-[#18181B] outline-none focus:border-[#E68A2E] focus:bg-white"
                    />
                )}

                <div className="flex justify-end">
                    <button
                        type="submit"
                        disabled={previewing}
                        className="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl bg-[#E68A2E] px-5 py-2 text-xs font-extrabold text-white transition hover:bg-[#B45309] disabled:opacity-60"
                    >
                        {previewing ? 'جاري فحص البيانات...' : 'معاينة وفحص الأخطاء'}
                    </button>
                </div>
            </form>

            {rows.length > 0 && (
                <motion.div
                    initial={reduceMotion ? false : { opacity: 0, y: 8 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ duration: 0.22 }}
                    className="space-y-4 border-t border-[#E5E7EB] pt-5"
                >
                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                        <div className="rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 py-2.5">
                            <p className="text-[11px] font-semibold text-[#52525B]">إجمالي الصفوف</p>
                            <p className="text-lg font-extrabold text-[#18181B] tabular-nums">{rowCounts.total}</p>
                        </div>
                        <div className="rounded-xl border border-[#0F766E]/25 bg-[#ECFDF5] px-3.5 py-2.5">
                            <p className="text-[11px] font-semibold text-[#0F766E]">جاهز للحفظ</p>
                            <p className="text-lg font-extrabold text-[#0F766E] tabular-nums">{rowCounts.ready}</p>
                        </div>
                        <div className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5">
                            <p className="text-[11px] font-semibold text-rose-700">تحتاج تصحيح في الجدول</p>
                            <p className="text-lg font-extrabold text-rose-700 tabular-nums">{rowCounts.errored}</p>
                        </div>
                    </div>

                    <div className="overflow-x-auto rounded-2xl border border-[#E5E7EB]">
                        <table className="w-full min-w-[780px] border-collapse text-start text-xs">
                            <thead className="border-b border-[#E5E7EB] bg-[#F8F9FC] text-[#18181B]">
                                <tr>
                                    <th className="px-3 py-2.5 text-start font-extrabold">تضمين</th>
                                    <th className="px-3 py-2.5 text-start font-extrabold">الحالة والملاحظات</th>
                                    <th className="px-3 py-2.5 text-start font-extrabold">عنوان الإعلان</th>
                                    <th className="px-3 py-2.5 text-start font-extrabold">المحافظة والمنطقة</th>
                                    <th className="px-3 py-2.5 text-start font-extrabold">السعر</th>
                                    <th className="px-3 py-2.5 text-start font-extrabold">الغرف / المفروش</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#E5E7EB]">
                                {rows.map((row, idx) => {
                                    const badge = STATUS_BADGE_MAP[row.status] || STATUS_BADGE_MAP.warning;
                                    const cityAreas = catalogs.areas.filter(
                                        (a) => !row.city_id || Number(a.city_id) === Number(row.city_id)
                                    );

                                    return (
                                        <tr key={`imp-row-${row.row_number}-${idx}`} className="align-top even:bg-[#F8F9FC]/50">
                                            <td className="px-3 py-2.5">
                                                <input
                                                    type="checkbox"
                                                    aria-label={`تضمين صف ${row.row_number}`}
                                                    checked={Boolean(row.include)}
                                                    onChange={(e) => updateRow(idx, { include: e.target.checked })}
                                                    className="mt-1 h-4 w-4 accent-[#E68A2E]"
                                                />
                                            </td>
                                            <td className="min-w-[180px] space-y-1 px-3 py-2.5">
                                                <span
                                                    className={`inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-bold ${badge.cls}`}
                                                >
                                                    {row.status === 'error' ? (
                                                        <XCircle className="h-3 w-3" />
                                                    ) : row.status === 'warning' ? (
                                                        <AlertTriangle className="h-3 w-3" />
                                                    ) : (
                                                        <CheckCircle2 className="h-3 w-3" />
                                                    )}
                                                    {badge.label}
                                                </span>
                                                {(row.errors || []).map((errMsg, eIdx) => (
                                                    <p key={eIdx} className="text-[11px] font-bold text-rose-700">
                                                        {errMsg}
                                                    </p>
                                                ))}
                                                {row.errors?.length === 0 && (row.warnings || []).length > 0 && (
                                                    <p className="text-[11px] text-[#B45309]">{row.warnings[0]}</p>
                                                )}
                                            </td>
                                            <td className="min-w-[200px] px-3 py-2.5">
                                                <input
                                                    type="text"
                                                    value={row.title || ''}
                                                    onChange={(e) => updateRow(idx, { title: e.target.value })}
                                                    className="w-full rounded-lg border border-[#E5E7EB] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#18181B]"
                                                />
                                            </td>
                                            <td className="min-w-[170px] space-y-1.5 px-3 py-2.5">
                                                <select
                                                    aria-label={`محافظة صف ${row.row_number}`}
                                                    value={row.city_id || ''}
                                                    onChange={(e) =>
                                                        updateRow(idx, {
                                                            city_id: e.target.value ? Number(e.target.value) : null,
                                                            area_id: null,
                                                        })
                                                    }
                                                    className="w-full rounded-lg border border-[#E5E7EB] bg-white px-2 py-1 text-xs"
                                                >
                                                    <option value="">اختر المحافظة</option>
                                                    {catalogs.cities.map((c) => (
                                                        <option key={c.id} value={c.id}>
                                                            {c.name}
                                                        </option>
                                                    ))}
                                                </select>
                                                <select
                                                    aria-label={`منطقة صف ${row.row_number}`}
                                                    value={row.area_id || ''}
                                                    onChange={(e) => {
                                                        const pickedId = e.target.value ? Number(e.target.value) : null;
                                                        const pickedArea = catalogs.areas.find((a) => Number(a.id) === pickedId);
                                                        updateRow(idx, {
                                                            area_id: pickedId,
                                                            city_id: pickedArea ? Number(pickedArea.city_id) : row.city_id,
                                                        });
                                                    }}
                                                    className={`w-full rounded-lg border px-2 py-1 text-xs ${
                                                        !row.area_id ? 'border-rose-400 bg-rose-50' : 'border-[#E5E7EB] bg-white'
                                                    }`}
                                                >
                                                    <option value="">اختر المنطقة</option>
                                                    {cityAreas.map((a) => (
                                                        <option key={a.id} value={a.id}>
                                                            {a.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>
                                            <td className="min-w-[120px] space-y-1.5 px-3 py-2.5">
                                                <input
                                                    type="number"
                                                    value={row.price ?? ''}
                                                    onChange={(e) =>
                                                        updateRow(idx, { price: e.target.value ? Number(e.target.value) : null })
                                                    }
                                                    className={`w-full rounded-lg border px-2.5 py-1 text-xs font-bold tabular-nums ${
                                                        !(Number(row.price) > 0)
                                                            ? 'border-rose-400 bg-rose-50'
                                                            : 'border-[#E5E7EB] bg-white'
                                                    }`}
                                                />
                                                <select
                                                    aria-label={`وحدة سعر صف ${row.row_number}`}
                                                    value={row.price_unit || 'monthly'}
                                                    onChange={(e) => updateRow(idx, { price_unit: e.target.value })}
                                                    className="w-full rounded-lg border border-[#E5E7EB] bg-white px-2 py-1 text-[11px]"
                                                >
                                                    <option value="monthly">شهري</option>
                                                    <option value="daily">يومي</option>
                                                    <option value="weekly">أسبوعي</option>
                                                    <option value="yearly">سنوي</option>
                                                </select>
                                            </td>
                                            <td className="min-w-[120px] space-y-1.5 px-3 py-2.5">
                                                <input
                                                    type="number"
                                                    min={0}
                                                    placeholder="غرف"
                                                    value={row.bedrooms_count ?? ''}
                                                    onChange={(e) =>
                                                        updateRow(idx, {
                                                            bedrooms_count: e.target.value === '' ? null : Number(e.target.value),
                                                        })
                                                    }
                                                    className="w-full rounded-lg border border-[#E5E7EB] bg-white px-2 py-1 text-xs tabular-nums"
                                                />
                                                <label className="flex items-center gap-1.5 text-[11px] font-bold text-[#18181B]">
                                                    <input
                                                        type="checkbox"
                                                        checked={Boolean(row.is_furnished)}
                                                        onChange={(e) => updateRow(idx, { is_furnished: e.target.checked })}
                                                        className="accent-[#E68A2E]"
                                                    />
                                                    مفروش
                                                </label>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <p className="text-xs font-semibold text-[#52525B]">
                            سيتم حفظ {rowCounts.selected} إعلان صالح بحالة «قيد المراجعة» لإرفاق الصور وتفعيلها.
                        </p>
                        <button
                            type="button"
                            disabled={committing || rowCounts.selected === 0}
                            onClick={handleCommit}
                            className="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl bg-[#18181B] px-5 py-2 text-xs font-extrabold text-white transition hover:bg-[#E68A2E] disabled:opacity-50"
                        >
                            <CheckCircle2 className="h-4 w-4" />
                            {committing ? 'جاري الحفظ...' : `تأكيد وحفظ (${rowCounts.selected}) إعلان`}
                        </button>
                    </div>
                </motion.div>
            )}
        </div>
    );
}
