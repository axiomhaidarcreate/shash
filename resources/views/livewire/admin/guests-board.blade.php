<div class="guests-board-root" style="direction: rtl;">
    <style>
        .gb-hero {
            background: linear-gradient(135deg, rgba(212,175,55,0.16) 0%, rgba(18,18,20,0.96) 60%, rgba(212,175,55,0.08) 100%);
            border: 1px solid rgba(212,175,55,0.4);
            border-radius: 20px;
            padding: 1.4rem 1.7rem;
            margin-bottom: 1.25rem;
            box-shadow: 0 12px 35px rgba(0,0,0,0.45);
        }
        .gb-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 1.25rem;
        }
        .gb-stat-card {
            background: rgba(24,24,28,0.95);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            padding: 1rem 1.2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .gb-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 1.25rem;
        }
        @media (max-width: 520px) {
            .gb-cards-grid {
                grid-template-columns: 1fr;
            }
        }
        .gb-guest-card {
            background: linear-gradient(180deg, rgba(28,28,32,0.98) 0%, rgba(15,15,18,0.98) 100%);
            border: 1px solid rgba(212,175,55,0.35);
            border-radius: 18px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 440px;
            box-shadow: 0 12px 30px rgba(0,0,0,0.45);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .gb-guest-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 38px rgba(0,0,0,0.6), 0 0 18px rgba(212,175,55,0.14);
        }
        .gb-card-header {
            background: linear-gradient(90deg, rgba(212,175,55,0.22), rgba(212,175,55,0.06));
            border-bottom: 1px solid rgba(212,175,55,0.25);
            padding: 11px 14px;
            flex-shrink: 0;
        }
        .gb-card-body {
            padding: 10px 12px;
            flex: 1;
            overflow-y: auto;
        }
        .gb-order-row {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 10px;
            padding: 6px 10px;
            margin-bottom: 6px;
        }
        .gb-note-input {
            background: rgba(0,0,0,0.35);
            border: 1px solid rgba(255,255,255,0.14);
            color: #fff;
            border-radius: 8px;
            padding: 5px 9px;
            font-size: 0.8rem;
            width: 100%;
        }
        .gb-note-input:focus {
            outline: none;
            border-color: #d4af37;
        }
        @media print {
            .no-print, .sidebar, .mobile-header, .navbar, footer {
                display: none !important;
            }
            .main-content, main {
                margin: 0 !important;
                padding: 0 !important;
            }
            body {
                background: #fff !important;
                color: #000 !important;
            }
            .gb-guest-card {
                background: #fff !important;
                color: #000 !important;
                border: 1px solid #999 !important;
                box-shadow: none !important;
                break-inside: avoid;
            }
            .gb-card-header {
                background: #f3f3f3 !important;
                color: #000 !important;
            }
            .gb-order-row {
                background: #fafafa !important;
                border-color: #ddd !important;
                color: #000 !important;
            }
            .gb-note-input {
                border: none !important;
                background: transparent !important;
                color: #000 !important;
            }
            body.printing-single .gb-guest-card {
                display: none !important;
            }
            body.printing-single .gb-guest-card.print-target {
                display: flex !important;
                width: 100% !important;
            }
            body.printing-single .gb-cards-grid {
                display: block !important;
            }
        }
    </style>

    {{-- HERO HEADER --}}
    <div class="gb-hero no-print">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
            <div>
                <h1 style="font-size: clamp(1.35rem, 3vw, 1.9rem); font-weight: 900; margin: 0 0 6px 0; color: #fff; display: flex; align-items: center; gap: 12px;">
                    <span style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #d4af37, #a67c00); color: #000; display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                        <i class="fa-solid fa-user-tie"></i>
                    </span>
                    الضيوف (طلبات بدون تذكرة)
                </h1>
                <p style="margin: 0; color: #aaa; font-size: 0.92rem;">
                    متابعة شاملة لجميع طلبات الضيوف الموافق عليها والتحايا المسجلة بأسمائهم مع ملاحظات التذكير والطباعة.
                </p>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                <button type="button" onclick="printAllGuests()" class="btn" style="background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; padding: 0.7rem 1.25rem; border-radius: 12px; border: none;">
                    <i class="fa-solid fa-print"></i> طباعة التقرير الكلي
                </button>
            </div>
        </div>
    </div>

    {{-- STATS --}}
    <div class="gb-stats-grid no-print">
        <div class="gb-stat-card">
            <div>
                <div style="color: #888; font-size: 0.8rem;">إجمالي الضيوف</div>
                <div style="font-size: 1.5rem; font-weight: 900; color: #d4af37;">{{ $totalGuests }}</div>
            </div>
            <i class="fa-solid fa-users" style="font-size: 1.5rem; color: #d4af37;"></i>
        </div>
        <div class="gb-stat-card">
            <div>
                <div style="color: #888; font-size: 0.8rem;">إجمالي الطلبات</div>
                <div style="font-size: 1.5rem; font-weight: 900; color: #42a5f5;">{{ $totalOrdersCount }}</div>
            </div>
            <i class="fa-solid fa-receipt" style="font-size: 1.5rem; color: #42a5f5;"></i>
        </div>
        <div class="gb-stat-card">
            <div>
                <div style="color: #888; font-size: 0.8rem;">إجمالي الكميات</div>
                <div style="font-size: 1.5rem; font-weight: 900; color: #66bb6a;">{{ $totalItemsQty }}</div>
            </div>
            <i class="fa-solid fa-boxes-stacked" style="font-size: 1.5rem; color: #66bb6a;"></i>
        </div>
        <div class="gb-stat-card">
            <div>
                <div style="color: #888; font-size: 0.8rem;">إجمالي التحايا</div>
                <div style="font-size: 1.5rem; font-weight: 900; color: #ffa726;">{{ $totalGreetingsSum }}</div>
            </div>
            <i class="fa-solid fa-gift" style="font-size: 1.5rem; color: #ffa726;"></i>
        </div>
        @if(auth()->user()->hasRole('admin'))
        <div class="gb-stat-card" style="border-color: rgba(76,175,80,0.35);">
            <div>
                <div style="color: #888; font-size: 0.8rem;">مجموع مبلغ الطلبات</div>
                <div style="font-size: 1.35rem; font-weight: 900; color: #81c784;" dir="ltr">{{ number_format($totalOrdersAmount, 2) }} <span style="font-size: 0.8rem;">ر.س</span></div>
            </div>
            <i class="fa-solid fa-money-bill-wave" style="font-size: 1.5rem; color: #81c784;"></i>
        </div>
        <div class="gb-stat-card" style="border-color: rgba(255,152,0,0.35);">
            <div>
                <div style="color: #888; font-size: 0.8rem;">مجموع مبلغ التحايا</div>
                <div style="font-size: 1.35rem; font-weight: 900; color: #ffb74d;" dir="ltr">{{ number_format($totalGreetingsAmount, 2) }} <span style="font-size: 0.8rem;">ر.س</span></div>
            </div>
            <i class="fa-solid fa-coins" style="font-size: 1.5rem; color: #ffb74d;"></i>
        </div>
        @endif
    </div>

    {{-- TOP FILTERS BAR --}}
    <div class="card no-print" style="margin-bottom: 1.5rem; padding: 1.15rem; border-radius: 16px; border: 1px solid rgba(255,255,255,0.08);">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 12px; align-items: end;">
            <div>
                <label class="form-label" style="font-size: 0.8rem; color: #bbb;">بحث (اسم الضيف / الطاولة / الصنف)</label>
                <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="ابحث عن ضيف أو طاولة...">
            </div>
            <div>
                <label class="form-label" style="font-size: 0.8rem; color: #bbb;">من تاريخ</label>
                <input type="date" wire:model.live="dateFrom" class="form-control">
            </div>
            <div>
                <label class="form-label" style="font-size: 0.8rem; color: #bbb;">إلى تاريخ</label>
                <input type="date" wire:model.live="dateTo" class="form-control">
            </div>
            <div>
                <label class="form-label" style="font-size: 0.8rem; color: #bbb;">المطبخ</label>
                <select wire:model.live="filterKitchen" class="form-control">
                    <option value="">جميع المطابخ</option>
                    <option value="shisha">الشيشة</option>
                    <option value="barista">الباريستا</option>
                    <option value="restaurant">المطعم</option>
                    @foreach($kitchens as $k)
                        <option value="{{ $k->slug }}">{{ $k->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size: 0.8rem; color: #bbb;">فلتر التحايا</label>
                <select wire:model.live="filterGreetings" class="form-control">
                    <option value="">الكل</option>
                    <option value="has_greetings">لديه تحايا مسجلة</option>
                    <option value="open_greetings">لديه تحايا مفتوحة</option>
                </select>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" wire:click="setToday" class="btn btn-sm" style="flex: 1; background: rgba(212,175,55,0.18); color: #d4af37; border: 1px solid rgba(212,175,55,0.4); font-weight: 700;">اليوم</button>
                <button type="button" wire:click="showAllDates" class="btn btn-sm btn-outline" style="flex: 1;">كل التواريخ</button>
                @if(auth()->user()->hasAnyRole(['admin', 'order_staff', 'reception_staff']))
                    <button type="button" wire:click="openTableBookingModal" class="btn btn-sm" style="flex: 1.3; background: linear-gradient(135deg, #2196F3, #1565c0); color: #fff; font-weight: 800; border: none; white-space: nowrap;">
                        <i class="fa-solid fa-chair"></i> حجز طاولة
                    </button>
                @endif
                @if($isShiftOpen && auth()->user()->hasAnyRole(['admin', 'order_staff']))
                    <button type="button" wire:click="openAddInvoiceModal" class="btn btn-sm" style="flex: 1.3; background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; border: none; white-space: nowrap;">
                        <i class="fa-solid fa-file-circle-plus"></i> إضافة فاتورة
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- GUESTS CARD GRID --}}
    <div class="gb-cards-grid">
        @forelse($guestCards as $card)
            <div id="guest-card-{{ $card['key'] }}" class="gb-guest-card" wire:key="guest-card-{{ $card['key'] }}">
                {{-- Card Header --}}
                <div class="gb-card-header">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px;">
                        <h3 style="margin: 0; font-size: 1.05rem; font-weight: 900; color: #fff; display: flex; align-items: center; gap: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <i class="fa-solid fa-user-circle" style="color: #d4af37;"></i>
                            {{ $card['guest_name'] }}
                        </h3>
                        <div style="display: flex; gap: 5px; flex-shrink: 0; font-size: 0.74rem; flex-wrap: wrap;">
                            @if(!empty($card['staff_names']))
                                <span style="background: rgba(156,39,176,0.2); color: #ce93d8; padding: 2px 8px; border-radius: 14px; font-weight: 800;">
                                    <i class="fa-solid fa-user-pen"></i> {{ implode('، ', $card['staff_names']) }}
                                </span>
                            @endif
                            <span style="background: rgba(212,175,55,0.18); color: #d4af37; padding: 2px 8px; border-radius: 14px; font-weight: 800;">
                                طاولة {{ !empty($card['tables']) ? implode('، ', $card['tables']) : '-' }}
                            </span>
                            <span style="background: rgba(33,150,243,0.16); color: #64b5f6; padding: 2px 8px; border-radius: 14px; font-weight: 800;">
                                كرسي {{ !empty($card['chairs']) ? implode('، ', $card['chairs']) : '-' }}
                            </span>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px; font-size: 0.75rem; margin-bottom: 6px;">
                        <div style="background: rgba(76,175,80,0.14); color: #81c784; border: 1px solid rgba(76,175,80,0.35); padding: 4px 8px; border-radius: 10px; font-weight: 800; display: flex; justify-content: space-between; align-items: center;">
                            <span>الطلبات: {{ $card['orders_count'] }}</span>
                            <span>{{ number_format($card['orders_total'], 2) }} ر.س</span>
                        </div>
                        <div style="background: rgba(255,152,0,0.14); color: #ffb74d; border: 1px solid rgba(255,152,0,0.35); padding: 4px 8px; border-radius: 10px; font-weight: 800; display: flex; justify-content: space-between; align-items: center;">
                            <span>التحايا: {{ $card['total_greetings'] }}</span>
                            <span>{{ number_format($card['greetings_amount'], 2) }} ر.س</span>
                        </div>
                    </div>
                    <div style="background: linear-gradient(90deg, rgba(212,175,55,0.22), rgba(212,175,55,0.08)); border: 1px solid rgba(212,175,55,0.45); border-radius: 10px; padding: 5px 10px; display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; font-weight: 900; color: #d4af37;">
                        <span><i class="fa-solid fa-coins"></i> الإجمالي الكلي (الطلبات + التحايا):</span>
                        <span style="color: #fff; font-size: 0.9rem;">{{ number_format(($card['orders_total'] ?? 0) + ($card['greetings_amount'] ?? 0), 2) }} ر.س</span>
                    </div>
                    @if(!empty($card['is_settled']))
                        <div style="margin-top: 6px; background: rgba(76,175,80,0.22); border: 1px solid rgba(76,175,80,0.6); color: #81c784; border-radius: 10px; padding: 4px 10px; text-align: center; font-size: 0.8rem; font-weight: 900;">
                            <i class="fa-solid fa-circle-check"></i> تم تسديد الفاتورة
                        </div>
                    @endif
                </div>

                {{-- Card Body: Compact Orders & Greetings (Same Style, Fixed Height Scroll) --}}
                <div class="gb-card-body">
                    @if(empty($card['is_settled']))
                    @foreach($card['orders'] as $ord)
                        @php
                            $statusLabel = match($ord->status) {
                                'pending' => 'انتظار',
                                'prep' => 'تحضير',
                                'ready' => 'جاهز',
                                'delivered' => 'تم التسليم',
                                default => $ord->status,
                            };
                            $statusColor = match($ord->status) {
                                'pending' => '#ffa726',
                                'prep' => '#42a5f5',
                                'ready' => '#66bb6a',
                                'delivered' => '#d4af37',
                                default => '#aaa',
                            };
                        @endphp
                        <div class="gb-order-row" wire:key="gb-ord-{{ $ord->id }}">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                <div style="font-weight: 800; color: #fff; font-size: 0.82rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    {{ $ord->shisha_type }}
                                    <span style="color: #d4af37;">× {{ $ord->quantity }}</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
                                    <span style="font-size: 0.74rem; font-weight: 800; color: #81c784;">{{ number_format($ord->computed_line_total ?? 0, 2) }} ر.س</span>
                                    <span style="font-size: 0.68rem; font-weight: 800; color: {{ $statusColor }}; background: rgba(255,255,255,0.06); padding: 1px 6px; border-radius: 8px;">
                                        {{ $statusLabel }}
                                    </span>
                                    @if(auth()->user()->hasRole('admin'))
                                        <button type="button"
                                                wire:click="deleteSingleOrder({{ $ord->id }})"
                                                wire:confirm="هل أنت متأكد من حذف هذا الطلب؟"
                                                class="no-print"
                                                style="background: rgba(244,67,54,0.18); color: #ef5350; border: 1px solid rgba(244,67,54,0.4); border-radius: 6px; padding: 2px 6px; font-size: 0.68rem; cursor: pointer;"
                                                title="حذف الطلب">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #999; margin-top: 2px;">
                                <span>{{ $ord->target_kitchen ?? '-' }} @if($ord->user) • <strong style="color: #ce93d8;">{{ $ord->user->name }}</strong>@endif</span>
                                <span>{{ $ord->created_at->format('Y-m-d h:i A') }}</span>
                            </div>
                        </div>
                    @endforeach

                    @foreach($card['greetings'] as $gr)
                        <div class="gb-order-row" style="border-color: rgba(255,152,0,0.3); background: rgba(255,152,0,0.06);" wire:key="gb-gr-{{ $gr->id }}">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                <div style="font-weight: 800; color: #ffb74d; font-size: 0.82rem;">
                                    <i class="fa-solid fa-gift"></i>
                                    {{ $gr->product?->name ?? 'تحية' }}
                                    <span style="color: #fff;">× {{ $gr->total_greetings }}</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
                                    <span style="font-size: 0.74rem; font-weight: 800; color: #ffb74d;">{{ number_format($gr->total_amount, 2) }} ر.س</span>
                                    <span style="font-size: 0.68rem; font-weight: 800; color: {{ $gr->is_closed ? '#81c784' : '#ffb74d' }}; background: rgba(255,255,255,0.06); padding: 1px 6px; border-radius: 8px;">
                                        {{ $gr->is_closed ? 'مغلقة' : 'مفتوحة' }}
                                    </span>
                                </div>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #999; margin-top: 2px;">
                                <span>تحايا</span>
                                <span>{{ $gr->created_at->format('Y-m-d h:i A') }}</span>
                            </div>
                        </div>
                    @endforeach
                    @else
                        <div style="text-align: center; padding: 1.5rem 0.5rem; color: #81c784; font-size: 0.85rem; font-weight: 700;">
                            <i class="fa-solid fa-receipt" style="font-size: 1.4rem; display: block; margin-bottom: 6px; opacity: 0.8;"></i>
                            تم إغلاق وتسديد الفاتورة — اضغط «طباعة» لعرض جميع الطلبات والتحايا في الفاتورة.
                        </div>
                    @endif
                </div>

                {{-- Card Footer: Add Order (Order Staff/Admin), Thermal Print, Delete (Admin Only) --}}
                <div class="no-print" style="padding: 9px 12px; border-top: 1px solid rgba(255,255,255,0.06); background: rgba(0,0,0,0.28); display: flex; gap: 6px; flex-shrink: 0;">
                    @if(auth()->user()->hasAnyRole(['admin', 'order_staff']))
                        <a href="{{ route('order', ['guest_name' => $card['guest_name'], 'table_id' => $card['first_table_id'], 'chair_id' => $card['first_chair_id']]) }}"
                           class="btn btn-sm"
                           style="flex: 1; background: rgba(212,175,55,0.2); color: #d4af37; border: 1px solid rgba(212,175,55,0.45); font-weight: 800; text-align: center; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 4px; font-size: 0.78rem;">
                            <i class="fa-solid fa-plus"></i> إضافة
                        </a>
                    @endif
                    <a href="{{ route('invoice.guestPrintThermal', ['guest_name' => $card['guest_name'], 'date_from' => $dateFrom, 'date_to' => $dateTo, 'kitchen' => $filterKitchen]) }}"
                       target="_blank"
                       class="btn btn-sm"
                       style="flex: 1; background: rgba(76,175,80,0.18); color: #81c784; border: 1px solid rgba(76,175,80,0.45); font-weight: 700; text-align: center; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 4px; font-size: 0.78rem;">
                        <i class="fa-solid fa-print"></i> طباعة
                    </a>
                    @if(empty($card['is_settled']) && auth()->user()->hasAnyRole(['admin', 'reception_staff']))
                        <button type="button"
                                wire:click="settleGuestInvoice({{ json_encode($card['guest_name']) }})"
                                wire:confirm="هل أنت متأكد من إغلاق وتسديد فاتورة الضيف ({{ $card['guest_name'] }}) وإغلاق حساب التحايا؟"
                                class="btn btn-sm"
                                style="background: rgba(33,150,243,0.2); color: #64b5f6; border: 1px solid rgba(33,150,243,0.5); font-weight: 800; padding: 0 10px; font-size: 0.78rem; white-space: nowrap;"
                                title="إغلاق وتسديد الفاتورة">
                            <i class="fa-solid fa-lock"></i> إغلاق
                        </button>
                    @endif
                    @if(auth()->user()->hasRole('admin'))
                        <button type="button"
                                wire:click="deleteGuestOrders({{ json_encode($card['guest_name']) }})"
                                wire:confirm="هل أنت متأكد من حذف جميع طلبات الضيف ({{ $card['guest_name'] }})؟"
                                class="btn btn-sm"
                                style="background: rgba(244,67,54,0.18); color: #ef5350; border: 1px solid rgba(244,67,54,0.45); font-weight: 700; padding: 0 10px; font-size: 0.78rem;"
                                title="حذف بطاقة الضيف">
                            <i class="fa-solid fa-trash"></i> حذف
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: #888;">
                <i class="fa-solid {{ $isShiftOpen ? 'fa-user-slash' : 'fa-lock' }}" style="font-size: 2.5rem; margin-bottom: 10px; opacity: 0.5; {{ !$isShiftOpen ? 'color: #ffa726;' : '' }}"></i>
                @if(!$isShiftOpen)
                    <div style="color: #ffa726; font-weight: 800; font-size: 1.05rem;">تم إغلاق العمل للجميع — الشاشة فارغة بانتظار بدء فترة عمل جديدة.</div>
                @else
                    <div>لا توجد طلبات أو فواتير ضيوف (بدون تذكرة) مطابقة للبحث أو الفترة المحددة.</div>
                @endif
            </div>
        @endforelse
    </div>

    {{-- TABLE BOOKING MODAL (Same as Tables & Customers Manager) --}}
    @if($isTableBookingModalOpen)
        <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(6px); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 1rem;">
            <div style="background: #16161a; border: 1px solid rgba(212,175,55,0.5); border-radius: 18px; width: 100%; max-width: 580px; max-height: 92vh; overflow-y: auto; padding: 1.5rem; box-shadow: 0 25px 60px rgba(0,0,0,0.85);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 10px;">
                    <h3 style="margin: 0; color: #d4af37; font-weight: 800; font-size: 1.15rem;">
                        <i class="fa-solid fa-chair"></i> إضافة حجز طاولة / كراسي
                    </h3>
                    <button type="button" wire:click="$set('isTableBookingModalOpen', false)" style="background: none; border: none; color: #aaa; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>

                <div style="background: rgba(212,175,55,0.07); border: 1px solid rgba(212,175,55,0.28); border-radius: 12px; padding: 12px; margin-bottom: 1rem;">
                    <label class="form-label" style="color: #d4af37; font-weight: 800;">رقم جوال العميل (بحث تلقائي في قاعدة العملاء)</label>
                    <input type="text" wire:model.live.debounce.300ms="tbPhone" class="form-control" dir="ltr" placeholder="05XXXXXXXX">
                    @error('tbPhone') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror

                    @if(!empty($tbFoundCustomers))
                        <div style="margin-top: 8px; display: flex; flex-direction: column; gap: 6px;">
                            @foreach($tbFoundCustomers as $fc)
                                <button type="button" wire:click="selectTbCustomer({{ $fc['id'] }})" style="text-align: right; background: rgba(76,175,80,0.15); border: 1px solid rgba(76,175,80,0.4); color: #fff; padding: 6px 10px; border-radius: 8px; cursor: pointer; font-size: 0.85rem;">
                                    <i class="fa-solid fa-user-check" style="color: #66bb6a;"></i> {{ $fc['name'] }} ({{ $fc['phone'] }}) — اضغط للاختيار
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px;">
                        <div>
                            <label class="form-label">اسم العميل *</label>
                            <input type="text" wire:model="tbName" class="form-control" placeholder="اسم العميل">
                            @error('tbName') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">الجنس</label>
                            <select wire:model="tbGender" class="form-control">
                                <option value="ذكر">ذكر</option>
                                <option value="أنثى">أنثى</option>
                            </select>
                        </div>
                    </div>

                    @if(!$tbCustomerId)
                        <label style="display: flex; align-items: center; gap: 8px; margin-top: 8px; font-size: 0.82rem; color: #81c784; cursor: pointer;">
                            <input type="checkbox" wire:model="tbSaveNewCustomer"> حفظ كعميل جديد في قاعدة البيانات الموحدة
                        </label>
                    @endif
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 1rem;">
                    <div>
                        <label class="form-label">الحفلة (اختياري)</label>
                        <select wire:model="tbEventId" class="form-control">
                            <option value="">-- بدون حفلة (حجز مباشر) --</option>
                            @foreach($eventsList as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->title }} ({{ $ev->event_date }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">تاريخ الحجز</label>
                        <input type="date" wire:model="tbDate" class="form-control">
                    </div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <label class="form-label">الطاولة *</label>
                    <select wire:model.live="tbTableId" class="form-control">
                        <option value="">-- اختر الطاولة --</option>
                        @foreach($tablesList as $t)
                            <option value="{{ $t->id }}">طاولة {{ $t->number }} {{ $t->section ? '(' . $t->section . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @error('tbTableId') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                </div>

                @if($tbTableId)
                    <div style="margin-bottom: 1rem;">
                        <label class="form-label">اختر الكراسي *</label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(105px, 1fr)); gap: 8px;">
                            @foreach($tbModalChairs as $ch)
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px; border-radius: 8px; border: 1px solid rgba(212,175,55,0.4); background: rgba(212,175,55,0.08); cursor: pointer; font-size: 0.82rem;">
                                    <input type="checkbox" wire:model="tbChairIds" value="{{ $ch->id }}">
                                    <span>كرسي {{ $ch->number }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('tbChairIds') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div style="margin-bottom: 1rem;">
                    <label class="form-label">ملاحظات</label>
                    <textarea wire:model="tbNotes" class="form-control" rows="2"></textarea>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end;">
                    <button type="button" wire:click="$set('isTableBookingModalOpen', false)" class="btn btn-outline">إلغاء</button>
                    <button type="button" wire:click="saveTableBooking(false)" class="btn" style="background: rgba(255,152,0,0.2); color: #ffa726; border: 1px solid rgba(255,152,0,0.5); font-weight: 700;">
                        حفظ الحجز فقط
                    </button>
                    <button type="button" wire:click="saveTableBooking(true)" class="btn" style="background: linear-gradient(135deg, #2196F3, #1565c0); color: #fff; font-weight: 800; border: none;">
                        <i class="fa-solid fa-paper-plane"></i> حفظ وتحويل للاستقبال
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ADD GUEST INVOICE MODAL --}}
    @if($isAddInvoiceModalOpen)
        <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.78); backdrop-filter: blur(6px); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 1rem;">
            <div style="background: #16161a; border: 1px solid rgba(212,175,55,0.45); border-radius: 18px; width: 100%; max-width: 460px; padding: 1.5rem; box-shadow: 0 25px 60px rgba(0,0,0,0.8);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 10px;">
                    <h3 style="margin: 0; color: #d4af37; font-weight: 800; font-size: 1.1rem;">
                        <i class="fa-solid fa-file-circle-plus"></i> إضافة فاتورة ضيف جديدة
                    </h3>
                    <button type="button" wire:click="$set('isAddInvoiceModalOpen', false)" style="background: none; border: none; color: #aaa; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>

                <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 1.25rem;">
                    <div>
                        <label class="form-label">اسم العميل / الضيف *</label>
                        <input type="text" wire:model="newGuestName" class="form-control" placeholder="أدخل اسم العميل...">
                        @error('newGuestName') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">رقم الطاولة</label>
                        <select wire:model.live="newTableId" class="form-control">
                            <option value="">-- اختر الطاولة --</option>
                            @foreach($tablesList as $t)
                                <option value="{{ $t->id }}">طاولة {{ $t->number }} {{ $t->section ? '(' . $t->section . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($newTableId)
                        <div>
                            <label class="form-label">رقم الكرسي</label>
                            <select wire:model="newChairId" class="form-control">
                                <option value="">-- اختر الكرسي --</option>
                                @foreach($availableChairs as $ch)
                                    <option value="{{ $ch->id }}">كرسي {{ $ch->number }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" wire:click="$set('isAddInvoiceModalOpen', false)" class="btn btn-outline">إلغاء</button>
                    <button type="button" wire:click="saveGuestInvoice" class="btn" style="background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; border: none;">
                        <i class="fa-solid fa-plus"></i> إضافة وإنشاء البطاقة
                    </button>
                </div>
            </div>
        </div>
    @endif

    <script>
        function printSingleGuest(cardId) {
            document.querySelectorAll('.gb-guest-card').forEach(el => el.classList.remove('print-target'));
            const target = document.getElementById(cardId);
            if (target) {
                target.classList.add('print-target');
                document.body.classList.add('printing-single');
                window.print();
                setTimeout(() => {
                    document.body.classList.remove('printing-single');
                    target.classList.remove('print-target');
                }, 300);
            }
        }

        function printAllGuests() {
            document.body.classList.remove('printing-single');
            window.print();
        }
    </script>
</div>
