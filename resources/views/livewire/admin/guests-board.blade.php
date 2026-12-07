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
            padding: 14px 16px;
        }
        .gb-order-row {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 12px;
            padding: 10px 12px;
            margin-bottom: 8px;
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
            <div style="display: flex; gap: 8px;">
                <button type="button" wire:click="setToday" class="btn btn-sm" style="flex: 1; background: rgba(212,175,55,0.18); color: #d4af37; border: 1px solid rgba(212,175,55,0.4); font-weight: 700;">اليوم</button>
                <button type="button" wire:click="showAllDates" class="btn btn-sm btn-outline" style="flex: 1;">كل التواريخ</button>
            </div>
        </div>
    </div>

    {{-- GUESTS CARD GRID --}}
    <div class="gb-cards-grid">
        @forelse($guestCards as $card)
            <div id="guest-card-{{ $card['key'] }}" class="gb-guest-card" wire:key="guest-card-{{ $card['key'] }}">
                {{-- Card Header --}}
                <div class="gb-card-header">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                        <div>
                            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 900; color: #fff; display: flex; align-items: center; gap: 8px;">
                                <i class="fa-solid fa-user-circle" style="color: #d4af37;"></i>
                                {{ $card['guest_name'] }}
                            </h3>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; font-size: 0.82rem;">
                                <span style="background: rgba(212,175,55,0.18); color: #d4af37; padding: 2px 9px; border-radius: 20px; font-weight: 700;">
                                    <i class="fa-solid fa-table"></i>
                                    طاولة: {{ !empty($card['tables']) ? implode('، ', $card['tables']) : 'غير محدد' }}
                                </span>
                                <span style="background: rgba(33,150,243,0.16); color: #64b5f6; padding: 2px 9px; border-radius: 20px; font-weight: 700;">
                                    <i class="fa-solid fa-chair"></i>
                                    كرسي: {{ !empty($card['chairs']) ? implode('، ', $card['chairs']) : 'غير محدد' }}
                                </span>
                            </div>
                        </div>
                        <div style="text-align: left;">
                            <div style="background: rgba(76,175,80,0.18); color: #81c784; border: 1px solid rgba(76,175,80,0.4); padding: 3px 10px; border-radius: 20px; font-size: 0.78rem; font-weight: 800; margin-bottom: 4px;">
                                {{ $card['orders_count'] }} طلب ({{ $card['total_qty'] }} صنف)
                            </div>
                            <div style="background: rgba(255,152,0,0.18); color: #ffb74d; border: 1px solid rgba(255,152,0,0.4); padding: 3px 10px; border-radius: 20px; font-size: 0.78rem; font-weight: 800;">
                                <i class="fa-solid fa-gift"></i>
                                التحايا: {{ $card['total_greetings'] }}
                                @if($card['open_greetings'] > 0)
                                    ({{ $card['open_greetings'] }} مفتوحة)
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card Body: Orders + Notes --}}
                <div style="padding: 14px; flex: 1;">
                    <div style="font-size: 0.82rem; font-weight: 800; color: #d4af37; margin-bottom: 8px; display: flex; justify-content: space-between;">
                        <span><i class="fa-solid fa-list-check"></i> تفاصيل الطلبات</span>
                        @if($card['latest_at'])
                            <span style="color: #999; font-weight: 600;">{{ \Carbon\Carbon::parse($card['latest_at'])->format('Y-m-d') }}</span>
                        @endif
                    </div>

                    @foreach($card['orders'] as $ord)
                        @php
                            $statusLabel = match($ord->status) {
                                'pending' => 'قيد الانتظار',
                                'prep' => 'قيد التحضير',
                                'ready' => 'جاهز',
                                'delivered' => 'تم التوصيل',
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
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <div style="font-weight: 800; color: #fff; font-size: 0.92rem;">
                                    {{ $ord->shisha_type }}
                                    <span style="color: #d4af37;">× {{ $ord->quantity }}</span>
                                </div>
                                <span style="font-size: 0.72rem; font-weight: 800; color: {{ $statusColor }}; background: rgba(255,255,255,0.06); padding: 2px 8px; border-radius: 12px;">
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            <div style="display: flex; flex-wrap: wrap; gap: 10px; font-size: 0.75rem; color: #aaa; margin-bottom: 6px;">
                                <span><i class="fa-regular fa-clock"></i> {{ $ord->created_at->format('Y-m-d h:i A') }}</span>
                                <span><i class="fa-solid fa-kitchen-set"></i> {{ $ord->target_kitchen ?? '-' }}</span>
                                @if($ord->table)
                                    <span>طاولة {{ $ord->table->number }} {{ $ord->chair ? '/ كرسي ' . $ord->chair->number : '' }}</span>
                                @endif
                            </div>

                            @if($ord->notes)
                                <div style="font-size: 0.76rem; color: #ffcc80; margin-bottom: 6px;">
                                    <i class="fa-solid fa-note-sticky"></i> ملاحظة الطلب: {{ $ord->notes }}
                                </div>
                            @endif

                            {{-- Reminder Note per Order --}}
                            <div style="display: flex; gap: 6px; align-items: center;">
                                <input type="text"
                                       wire:model.defer="orderNotes.{{ $ord->id }}"
                                       class="gb-note-input"
                                       placeholder="أضف ملاحظة تذكير للعميل أمام هذا الطلب...">
                                <button type="button"
                                        wire:click="saveOrderNote({{ $ord->id }})"
                                        class="btn btn-sm no-print"
                                        style="background: rgba(212,175,55,0.2); color: #d4af37; border: 1px solid rgba(212,175,55,0.45); padding: 4px 10px; font-size: 0.75rem; white-space: nowrap;"
                                        title="حفظ الملاحظة">
                                    <i class="fa-solid fa-save"></i> حفظ
                                </button>
                            </div>
                        </div>
                    @endforeach

                    @if($card['greetings']->isNotEmpty())
                        <div style="margin-top: 10px; padding: 10px; border-radius: 12px; background: rgba(255,152,0,0.08); border: 1px dashed rgba(255,152,0,0.4);">
                            <div style="font-size: 0.8rem; font-weight: 800; color: #ffb74d; margin-bottom: 4px;">
                                <i class="fa-solid fa-gift"></i> التحايا المفتوحة / المسجلة ({{ $card['total_greetings'] }} تحية — {{ number_format($card['greetings_amount'], 2) }} ر.س)
                            </div>
                            @foreach($card['greetings'] as $gr)
                                <div style="font-size: 0.75rem; color: #ddd; display: flex; justify-content: space-between;">
                                    <span>{{ $gr->product?->name ?? 'تحية' }} ({{ $gr->total_greetings }}) — {{ $gr->created_at->format('h:i A') }}</span>
                                    <span style="color: {{ $gr->is_closed ? '#81c784' : '#ffb74d' }};">{{ $gr->is_closed ? 'مغلقة' : 'مفتوحة' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Card Footer: Thermal Print & Delete Guest --}}
                <div class="no-print" style="padding: 10px 14px; border-top: 1px solid rgba(255,255,255,0.06); background: rgba(0,0,0,0.25); display: flex; gap: 8px;">
                    <a href="{{ route('invoice.guestPrintThermal', ['guest_name' => $card['guest_name'], 'date_from' => $dateFrom, 'date_to' => $dateTo, 'kitchen' => $filterKitchen]) }}"
                       target="_blank"
                       class="btn btn-sm"
                       style="flex: 1; background: rgba(76,175,80,0.18); color: #81c784; border: 1px solid rgba(76,175,80,0.45); font-weight: 700; text-align: center; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                        <i class="fa-solid fa-print"></i> طباعة حراري ({{ $card['guest_name'] }})
                    </a>
                    <button type="button"
                            wire:click="deleteGuestOrders({{ json_encode($card['guest_name']) }})"
                            wire:confirm="هل أنت متأكد من حذف جميع طلبات الضيف ({{ $card['guest_name'] }})؟"
                            class="btn btn-sm"
                            style="background: rgba(244,67,54,0.18); color: #ef5350; border: 1px solid rgba(244,67,54,0.45); font-weight: 700; padding: 0 14px;"
                            title="حذف بطاقة الضيف">
                        <i class="fa-solid fa-trash"></i> حذف
                    </button>
                </div>
            </div>
        @empty
            <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: #888;">
                <i class="fa-solid fa-user-slash" style="font-size: 2.5rem; margin-bottom: 10px; opacity: 0.5;"></i>
                <div>لا توجد طلبات ضيوف (بدون تذكرة) مطابقة للبحث أو التاريخ المحدد.</div>
            </div>
        @endforelse
    </div>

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
