<div
    wire:poll.30s
    x-data="{ open: false }"
    class="relative inline-flex items-center select-none"
    @keydown.escape.window="open = false"
    @click.away="open = false"
    dir="rtl"
>
    <style>
        .egarku-notif-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.75rem;
            color: #A1A1AA;
            background: transparent;
            border: 1px solid transparent;
            transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
            cursor: pointer;
        }

        .egarku-notif-btn:hover,
        .egarku-notif-btn[aria-expanded="true"] {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.14);
        }

        .egarku-notif-btn svg {
            width: 1.25rem !important;
            height: 1.25rem !important;
            display: block;
        }

        .egarku-notif-badge {
            position: absolute;
            top: -3px;
            inset-inline-end: -3px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            line-height: 1;
            color: #ffffff;
            background-color: #E68A2E;
            border-radius: 9999px;
            border: 2px solid #18181B;
        }

        .egarku-notif-dropdown {
            position: fixed;
            top: 4.25rem;
            inset-inline: 1rem;
            width: auto;
            z-index: 99999;
            font-family: 'Cairo', sans-serif;
            background-color: #18181B;
            border: 1px solid #27272A;
            border-radius: 1rem;
            box-shadow: 0 20px 35px -5px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            text-align: start;
            direction: rtl;
        }

        .egarku-summary-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            background-color: rgba(0, 0, 0, 0.14);
        }

        @media (min-width: 420px) {
            .egarku-summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 640px) {
            .egarku-notif-dropdown {
                position: absolute;
                top: calc(100% + 0.6rem);
                inset-inline: auto;
                inset-inline-end: 0;
                width: 390px;
                max-width: calc(100vw - 2rem);
            }
        }

        .egarku-notif-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
            min-height: 36px;
            background-color: rgba(255, 255, 255, 0.04);
            border: 1px solid #27272A;
            border-radius: 0.75rem;
            padding: 0.45rem 0.65rem;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .egarku-notif-card:hover {
            background-color: rgba(255, 255, 255, 0.08);
            border-color: rgba(230, 138, 46, 0.45);
        }

        .egarku-notif-list {
            max-height: 260px;
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        .egarku-notif-row {
            width: 100%;
            border: none;
            background: transparent;
            text-align: start;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #27272A;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .egarku-notif-row:hover {
            background-color: rgba(255, 255, 255, 0.05);
        }

        .egarku-notif-row.is-unread {
            background-color: rgba(230, 138, 46, 0.09);
        }

        .egarku-icon-box {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            min-width: 2rem;
            border-radius: 0.6rem;
            background-color: rgba(230, 138, 46, 0.16);
            color: #E68A2E;
            margin-top: 0.15rem;
        }

        .egarku-icon-box svg {
            width: 1rem !important;
            height: 1rem !important;
        }

        @media (prefers-reduced-motion: reduce) {
            .egarku-notif-btn,
            .egarku-notif-card,
            .egarku-notif-row,
            .egarku-notif-dropdown {
                transition: none !important;
            }
        }
    </style>

    <button
        @click="open = !open"
        type="button"
        class="egarku-notif-btn"
        :aria-expanded="open.toString()"
        aria-haspopup="true"
        aria-label="مركز التنبيهات والعمليات المعلقة"
        title="مركز التنبيهات والعمليات المعلقة"
    >
        <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
        </svg>

        @if ($totalBadge > 0)
            <span class="egarku-notif-badge">
                {{ $totalBadge > 99 ? '99+' : $totalBadge }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
        class="egarku-notif-dropdown"
        style="display: none;"
        role="region"
        aria-label="مركز التنبيهات"
    >
        {{-- Header --}}
        <div style="display:flex; align-items:center; justify-content:space-between; padding:0.85rem 1rem; border-bottom:1px solid #27272A; background-color:rgba(255,255,255,0.03);">
            <div style="display:flex; align-items:center; gap:0.5rem;">
                <span style="display:flex; align-items:center; justify-content:center; width:1.8rem; height:1.8rem; border-radius:0.5rem; background-color:rgba(230,138,46,0.16); color:#E68A2E;">
                    <svg aria-hidden="true" style="width:1rem; height:1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </span>
                <div>
                    <h3 style="font-size:0.875rem; font-weight:700; color:#ffffff; margin:0; line-height:1.2;">مركز التنبيهات</h3>
                    <p style="font-size:0.7rem; color:#A1A1AA; margin:0; margin-top:2px;">المتابعة والعمليات المعلقة</p>
                </div>
            </div>

            @if ($totalBadge > 0)
                <span style="border-radius:9999px; background-color:rgba(230,138,46,0.18); border:1px solid rgba(230,138,46,0.35); padding:0.2rem 0.6rem; font-size:0.7rem; font-weight:700; font-variant-numeric:tabular-nums; color:#fbbf24;">
                    {{ $totalBadge }} معلق
                </span>
            @else
                <span style="border-radius:9999px; background-color:rgba(16,185,129,0.18); border:1px solid rgba(16,185,129,0.3); padding:0.2rem 0.6rem; font-size:0.7rem; font-weight:600; color:#34d399;">
                    مكتمل
                </span>
            @endif
        </div>

        {{-- Dynamic Permission-Gated Summary Grid --}}
        @if (! empty($summaryCards))
            <div class="egarku-summary-grid">
                @foreach ($summaryCards as $card)
                    <a href="{{ $card['url'] }}" class="egarku-notif-card">
                        <span style="font-size:0.72rem; font-weight:600; color:#E4E4E7; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            {{ $card['label'] }}
                        </span>
                        <span style="font-size:0.72rem; font-weight:700; font-variant-numeric:tabular-nums; color:{{ $card['accent'] }}; background-color:rgba(255,255,255,0.06); padding:0.1rem 0.45rem; border-radius:0.4rem;">
                            {{ $card['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($canManageNotifications)
            {{-- List header --}}
            <div style="display:flex; align-items:center; justify-content:space-between; padding:0.5rem 1rem; background-color:rgba(0,0,0,0.2);">
                <span style="font-size:0.72rem; font-weight:700; color:#A1A1AA;">أحدث الإشعارات</span>
                @if ($unreadCount > 0)
                    <button
                        type="button"
                        wire:click="markAllAsRead"
                        style="background:none; border:none; padding:0.35rem 0.5rem; cursor:pointer; font-size:0.72rem; font-weight:700; color:#E68A2E;"
                    >
                        تعليم الكل كمقروء
                    </button>
                @endif
            </div>

            {{-- Notifications List --}}
            <div class="egarku-notif-list">
                @forelse ($latestNotifications as $item)
                    <button
                        type="button"
                        wire:click="openNotification({{ $item->id }})"
                        class="egarku-notif-row {{ ! $item->is_read ? 'is-unread' : '' }}"
                        title="اضغط للانتقال للتفاصيل"
                    >
                        <div class="egarku-icon-box">
                            <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </div>

                        <div style="min-width:0; flex:1;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; margin-bottom:0.2rem;">
                                <span style="margin:0; font-size:0.78rem; font-weight:700; color:#ffffff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    {{ $item->title }}
                                </span>
                                <span style="font-size:0.65rem; color:#A1A1AA; white-space:nowrap; flex-shrink:0;">
                                    {{ $item->created_at->diffForHumans(null, true) }}
                                </span>
                            </div>

                            @if ($item->body)
                                <p style="margin:0; font-size:0.72rem; line-height:1.4; color:#D4D4D8; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                                    {{ $item->body }}
                                </p>
                            @endif

                            <div style="display:flex; align-items:center; justify-content:space-between; margin-top:0.35rem;">
                                @if ($item->user)
                                    <span style="font-size:0.7rem; font-weight:600; color:#E4E4E7; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        {{ $item->user->name }}
                                    </span>
                                @else
                                    <span></span>
                                @endif

                                <span style="font-size:0.68rem; font-weight:700; color:#E68A2E; display:flex; align-items:center; gap:0.2rem;">
                                    <span>عرض التفاصيل</span>
                                </span>
                            </div>
                        </div>

                        @unless ($item->is_read)
                            <span style="width:7px; height:7px; min-width:7px; border-radius:9999px; background-color:#E68A2E; margin-top:0.5rem;" title="إشعار جديد"></span>
                        @endunless
                    </button>
                @empty
                    <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; padding:2rem 1rem; text-align:center;">
                        <div style="display:flex; align-items:center; justify-content:center; width:2.5rem; height:2.5rem; border-radius:0.75rem; background-color:rgba(255,255,255,0.05); color:#A1A1AA; margin-bottom:0.5rem;">
                            <svg aria-hidden="true" style="width:1.2rem; height:1.2rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <p style="font-size:0.78rem; font-weight:700; color:#E4E4E7; margin:0;">لا توجد إشعارات حالياً</p>
                        <p style="font-size:0.68rem; color:#A1A1AA; margin:0; margin-top:2px;">سيظهر هنا أي تنبيه جديد فور وصوله</p>
                    </div>
                @endforelse
            </div>

            {{-- Footer --}}
            <a
                href="{{ url('/admin/notifications') }}"
                style="display:flex; align-items:center; justify-content:center; gap:0.35rem; min-height:42px; padding:0.65rem 1rem; font-size:0.75rem; font-weight:700; color:#E68A2E; text-decoration:none; background-color:rgba(0,0,0,0.28); border-top:1px solid #27272A;"
            >
                <span>عرض كل الإشعارات</span>
            </a>
        @endif
    </div>
</div>
