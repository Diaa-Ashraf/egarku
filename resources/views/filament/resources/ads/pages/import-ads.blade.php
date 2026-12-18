<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 pb-4 dark:border-gray-800">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        استيراد شيت إعلانات لمعلن / مكتب عقاري
                    </h2>
                    <p class="text-sm text-gray-500">
                        اختر المعلن المستهدف، ثم ارفع ملف Excel (.xlsx) أو CSV للمعاينة وتصحيح الأخطاء قبل الحفظ.
                    </p>
                </div>

                <x-filament::button wire:click="downloadTemplate" color="gray" icon="heroicon-o-arrow-down-tray">
                    تحميل القالب الجاهز (CSV)
                </x-filament::button>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-bold text-gray-700 dark:text-gray-200">
                        الحساب / المعلن المستهدف
                    </label>
                    <select
                        wire:model="targetUserId"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="">اختر المعلن...</option>
                        @foreach($vendors as $vendor)
                            <option value="{{ $vendor['id'] }}">{{ $vendor['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-bold text-gray-700 dark:text-gray-200">
                        رفع ملف (.xlsx أو .csv)
                    </label>
                    <input
                        type="file"
                        wire:model="importFile"
                        accept=".xlsx,.csv,.txt"
                        class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-1.5 text-sm dark:border-gray-700 dark:bg-gray-800"
                    />
                </div>
            </div>

            <div class="mt-4">
                <label class="mb-1.5 block text-sm font-bold text-gray-700 dark:text-gray-200">
                    أو لصق نصوص إعلانات (سطر لكل إعلان)
                </label>
                <textarea
                    wire:model="rawText"
                    rows="3"
                    placeholder="شقة 3 غرف مفروشة في سموحة 15000 جنيه"
                    class="w-full rounded-lg border border-gray-300 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                ></textarea>
            </div>

            <div class="mt-4 flex justify-end gap-3">
                <x-filament::button wire:click="preview" icon="heroicon-o-magnifying-glass">
                    معاينة وفحص الأخطاء
                </x-filament::button>
            </div>
        </div>

        @if(count($previewRows) > 0)
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        جدول المعاينة ({{ count($previewRows) }} صف)
                    </h3>
                    <x-filament::button wire:click="commit" color="success" icon="heroicon-o-check-circle">
                        تأكيد وحفظ الصفوف الصالحة
                    </x-filament::button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-start text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
                                <th class="px-3 py-2 text-start">تضمين</th>
                                <th class="px-3 py-2 text-start">الحالة</th>
                                <th class="px-3 py-2 text-start">العنوان</th>
                                <th class="px-3 py-2 text-start">المنطقة</th>
                                <th class="px-3 py-2 text-start">السعر</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach($previewRows as $index => $row)
                                <tr>
                                    <td class="px-3 py-2">
                                        <input type="checkbox" wire:model="previewRows.{{ $index }}.include" />
                                    </td>
                                    <td class="px-3 py-2">
                                        @if(($row['status'] ?? '') === 'error')
                                            <span class="font-bold text-red-600">{{ implode(' | ', $row['errors'] ?? []) }}</span>
                                        @else
                                            <span class="font-bold text-emerald-600">صالح ({{ implode(' | ', $row['warnings'] ?? []) }})</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="text"
                                            wire:model="previewRows.{{ $index }}.title"
                                            class="w-full min-w-[200px] rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-800"
                                        />
                                    </td>
                                    <td class="px-3 py-2">
                                        <select
                                            wire:model="previewRows.{{ $index }}.area_id"
                                            class="w-full min-w-[140px] rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-800"
                                        >
                                            <option value="">اختر المنطقة</option>
                                            @foreach($catalogs['areas'] as $area)
                                                <option value="{{ $area['id'] }}">{{ $area['name'] }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="number"
                                            wire:model="previewRows.{{ $index }}.price"
                                            class="w-28 rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-800"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
