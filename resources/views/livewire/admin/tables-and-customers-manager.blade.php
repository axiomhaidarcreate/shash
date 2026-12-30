<div class="tc-manager-root" style="direction: rtl;">
    <style>
        .tc-hero {
            background: linear-gradient(135deg, rgba(212,175,55,0.14) 0%, rgba(20,20,20,0.95) 55%, rgba(212,175,55,0.08) 100%);
            border: 1px solid rgba(212,175,55,0.35);
            border-radius: 20px;
            padding: 1.5rem 1.8rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 12px 35px rgba(0,0,0,0.45), inset 0 1px 0 rgba(255,255,255,0.06);
        }
        .tc-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            background: rgba(15,15,15,0.85);
            padding: 8px;
            border-radius: 16px;
            border: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 1.5rem;
        }
        .tc-tab-btn {
            flex: 1;
            min-width: 170px;
            padding: 0.85rem 1.2rem;
            border-radius: 12px;
            border: 1px solid transparent;
            background: transparent;
            color: #aaa;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .tc-tab-btn:hover {
            color: #fff;
            background: rgba(255,255,255,0.04);
        }
        .tc-tab-btn.active {
            background: linear-gradient(135deg, #d4af37, #b38b1d);
            color: #000;
            font-weight: 800;
            box-shadow: 0 6px 20px rgba(212,175,55,0.35);
        }
        .tc-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
            gap: 12px;
            margin-bottom: 1.5rem;
        }
        .tc-stat-card {
            background: rgba(24,24,24,0.92);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            padding: 1rem 1.15rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: transform 0.2s, border-color 0.2s;
        }
        .tc-stat-card:hover {
            transform: translateY(-2px);
            border-color: rgba(212,175,55,0.4);
        }
        .tc-tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
            gap: 1.25rem;
        }
        .tc-table-card {
            background: linear-gradient(180deg, rgba(28,28,28,0.98) 0%, rgba(16,16,16,0.98) 100%);
            border-radius: 18px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 28px rgba(0,0,0,0.45);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .tc-table-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 36px rgba(0,0,0,0.6), 0 0 20px rgba(212,175,55,0.12);
        }
        .tc-chairs-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            padding: 12px;
        }
        .tc-chair-pill {
            border-radius: 12px;
            padding: 8px 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            gap: 3px;
            position: relative;
            text-align: right;
        }
        .tc-chair-free {
            background: rgba(76, 175, 80, 0.09);
            border: 1px dashed rgba(76, 175, 80, 0.5);
            color: #81c784;
        }
        .tc-chair-free:hover {
            background: rgba(76, 175, 80, 0.22);
            border-style: solid;
            transform: scale(1.02);
        }
        .tc-chair-local {
            background: rgba(255, 152, 0, 0.14);
            border: 1px solid rgba(255, 152, 0, 0.55);
            color: #ffcc80;
        }
        .tc-chair-transferred {
            background: rgba(33, 150, 243, 0.15);
            border: 1px solid rgba(33, 150, 243, 0.6);
            color: #90caf9;
        }
        .tc-chair-approved {
            background: rgba(212, 175, 55, 0.18);
            border: 1px solid rgba(212, 175, 55, 0.75);
            color: #ffe082;
        }
        .tc-chair-pill:hover {
            filter: brightness(1.12);
        }
        .tc-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.78);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .tc-modal-box {
            background: #161616;
            border: 1px solid rgba(212,175,55,0.45);
            border-radius: 20px;
            width: 100%;
            max-width: 680px;
            max-height: 92vh;
            overflow-y: auto;
            padding: 1.5rem;
            box-shadow: 0 25px 60px rgba(0,0,0,0.8);
        }
        @media print {
            .no-print, .sidebar, .mobile-header, .tc-tabs, .tc-hero-actions {
                display: none !important;
            }
            .main-content { margin: 0 !important; padding: 0 !important; }
            body { background: #fff !important; color: #000 !important; }
            .print-area { color: #000 !important; background: #fff !important; border: none !important; }
            .print-area th, .print-area td { color: #000 !important; border-color: #ccc !important; }
        }
    </style>

    {{-- HERO HEADER --}}
    <div class="tc-hero">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
            <div>
                <h1 style="font-size: clamp(1.35rem, 3vw, 1.9rem); font-weight: 900; margin: 0 0 6px 0; color: #fff; display: flex; align-items: center; gap: 12px;">
                    <span style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #d4af37, #a67c00); color: #000; display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                        <i class="fa-solid fa-crown"></i>
                    </span>
                    {{ request()->routeIs('admin.reservations') ? 'إدارة الحجوزات والطاولات والعملاء' : 'منصة موظف إدارة الطاولات والعملاء' }}
                </h1>
                <p style="margin: 0; color: #aaa; font-size: 0.92rem;">
                    حجز الطاولات والكراسي، ربط الحفلات، تسجيل العملاء في القاعدة الموحدة، التحويل للاستقبال، الباقات والإعلانات والتقارير.
                </p>
            </div>
            <div class="tc-hero-actions" style="display: flex; flex-wrap: wrap; gap: 10px;">
                <button wire:click="openBookModal()" class="btn" style="background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; padding: 0.7rem 1.25rem; border-radius: 12px; border: none;">
                    <i class="fa-solid fa-plus-circle"></i> حجز طاولة / كرسي جديد
                </button>
                <button wire:click="openCustomerModal()" class="btn" style="background: rgba(76,175,80,0.15); color: #66bb6a; border: 1px solid rgba(76,175,80,0.45); font-weight: 700; padding: 0.7rem 1.1rem; border-radius: 12px;">
                    <i class="fa-solid fa-user-plus"></i> إضافة عميل
                </button>
                <button wire:click="openAdModal()" class="btn" style="background: rgba(33,150,243,0.15); color: #42a5f5; border: 1px solid rgba(33,150,243,0.45); font-weight: 700; padding: 0.7rem 1.1rem; border-radius: 12px;">
                    <i class="fa-solid fa-bullhorn"></i> نشر إعلان
                </button>
            </div>
        </div>
    </div>

    {{-- NAVIGATION TABS --}}
    <div class="tc-tabs no-print">
        <button wire:click="setTab('tables')" class="tc-tab-btn {{ $activeTab === 'tables' ? 'active' : '' }}">
            <i class="fa-solid fa-chair"></i>
            خريطة الطاولات والكراسي
            <span style="background: rgba(0,0,0,0.25); padding: 2px 8px; border-radius: 20px; font-size: 0.78rem;">{{ $bookedChairsCount }}/{{ $totalChairsCount }}</span>
        </button>
        <button wire:click="setTab('customers')" class="tc-tab-btn {{ $activeTab === 'customers' ? 'active' : '' }}">
            <i class="fa-solid fa-users-gear"></i>
            العملاء والباقات والإعلانات والتذكير
        </button>
        <button wire:click="setTab('reports')" class="tc-tab-btn {{ $activeTab === 'reports' ? 'active' : '' }}">
            <i class="fa-solid fa-file-invoice"></i>
            التقارير (فردي وكلي)
        </button>
    </div>

    {{-- ==================== TAB 1: TABLES & CHAIRS ==================== --}}
    @if($activeTab === 'tables')
        {{-- Top Notifications: Pending Customer Bookings for Approval --}}
        @if($canManageBookings && $pendingCustomerBookings->isNotEmpty())
            <div class="card no-print" style="margin-bottom: 1.25rem; border: 2px solid #ff9800; background: rgba(255,152,0,0.06); border-radius: 16px; padding: 1rem 1.2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                    <h3 style="margin: 0; color: #ffb74d; font-size: 1.08rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-bell fa-shake"></i>
                        إشعارات وحجوزات العملاء بانتظار الموافقة
                        <span style="background: #ff9800; color: #000; border-radius: 20px; padding: 2px 10px; font-size: 0.85rem; font-weight: 900;">{{ $pendingCustomerBookings->count() }}</span>
                    </h3>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 10px;">
                    @foreach($pendingCustomerBookings as $pb)
                        <div style="background: rgba(0,0,0,0.35); border: 1px solid rgba(255,152,0,0.35); border-radius: 12px; padding: 10px 12px; display: flex; flex-direction: column; gap: 6px;" wire:key="pending-notif-{{ $pb->id }}">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                <strong style="color: #fff; font-size: 0.95rem;">{{ $pb->customer_name }}</strong>
                                <span dir="ltr" style="color: #d4af37; font-size: 0.82rem; font-weight: 700;">{{ $pb->customer_phone }}</span>
                            </div>
                            <div style="font-size: 0.82rem; color: #ccc; display: flex; flex-wrap: wrap; gap: 8px;">
                                <span><i class="fa-solid fa-chair" style="color: #69f0ae;"></i> طاولة {{ $pb->table_number ?: ($pb->table?->number ?? '-') }} / كرسي {{ $pb->chair_number ?: '-' }}</span>
                                <span><i class="fa-regular fa-calendar" style="color: #64b5f6;"></i> {{ $pb->booking_date ?: ($pb->event?->event_date ?? '-') }}</span>
                                @if($pb->event)
                                    <span><i class="fa-solid fa-music" style="color: #ce93d8;"></i> {{ $pb->event->title }}</span>
                                @endif
                            </div>
                            @if($pb->order_text)
                                <div style="font-size: 0.78rem; color: #ffcc80; background: rgba(255,152,0,0.12); padding: 6px 8px; border-radius: 6px; border: 1px dashed rgba(255,152,0,0.4);">
                                    <strong><i class="fa-solid fa-utensils"></i> الطلب المسبق:</strong> {{ $pb->order_text }}
                                    @if($pb->arrival_time)
                                        <div style="color: #90caf9; margin-top: 2px;"><i class="fa-regular fa-clock"></i> وقت الوصول: {{ $pb->arrival_time }}</div>
                                    @endif
                                </div>
                            @elseif($pb->admin_notes)
                                <div style="font-size: 0.78rem; color: #81c784; background: rgba(76,175,80,0.1); padding: 4px 8px; border-radius: 6px;">{{ $pb->admin_notes }}</div>
                            @endif
                            <div style="display: flex; flex-direction: column; gap: 6px; margin-top: 4px;">
                                @if($pb->status === 'pending')
                                    <div style="display: flex; gap: 6px;">
                                        <button type="button" wire:click="approveBooking({{ $pb->id }})" class="btn btn-sm" style="flex: 1; background: #2e7d32; color: #fff; border: none; font-weight: 800;">
                                            <i class="fa-solid fa-check"></i> موافقة الحجز
                                        </button>
                                        <button type="button" wire:click="openRejectModal({{ $pb->id }}, 'booking')" class="btn btn-sm" style="flex: 1; background: #c62828; color: #fff; border: none; font-weight: 800;">
                                            <i class="fa-solid fa-xmark"></i> رفض الحجز
                                        </button>
                                    </div>
                                @else
                                    <div style="font-size: 0.75rem; color: #69f0ae; font-weight: 800;"><i class="fa-solid fa-circle-check"></i> تمت الموافقة على الحجز</div>
                                @endif

                                @if($pb->order_status === 'pending')
                                    <div style="display: flex; gap: 6px;">
                                        <button type="button" wire:click="approveBookingOrder({{ $pb->id }})" class="btn btn-sm" style="flex: 1; background: #1565c0; color: #fff; border: none; font-weight: 800;">
                                            <i class="fa-solid fa-utensils"></i> موافقة الطلب
                                        </button>
                                        <button type="button" wire:click="openRejectModal({{ $pb->id }}, 'order')" class="btn btn-sm" style="flex: 1; background: #ad1457; color: #fff; border: none; font-weight: 800;">
                                            <i class="fa-solid fa-ban"></i> رفض الطلب
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Quick Stats --}}
        <div class="tc-stat-grid no-print">
            <div class="tc-stat-card">
                <div>
                    <div style="color: #888; font-size: 0.8rem;">إجمالي الطاولات</div>
                    <div style="font-size: 1.5rem; font-weight: 900; color: #fff;">{{ $totalTablesCount }}</div>
                </div>
                <i class="fa-solid fa-table" style="font-size: 1.6rem; color: #d4af37; opacity: 0.85;"></i>
            </div>
            <div class="tc-stat-card">
                <div>
                    <div style="color: #888; font-size: 0.8rem;">كراسي متاحة</div>
                    <div style="font-size: 1.5rem; font-weight: 900; color: #66bb6a;">{{ $availableChairsCount }}</div>
                </div>
                <i class="fa-solid fa-couch" style="font-size: 1.6rem; color: #66bb6a; opacity: 0.85;"></i>
            </div>
            <div class="tc-stat-card">
                <div>
                    <div style="color: #888; font-size: 0.8rem;">كراسي محجوزة</div>
                    <div style="font-size: 1.5rem; font-weight: 900; color: #ffa726;">{{ $bookedChairsCount }}</div>
                </div>
                <i class="fa-solid fa-bookmark" style="font-size: 1.6rem; color: #ffa726; opacity: 0.85;"></i>
            </div>
            <div class="tc-stat-card">
                <div>
                    <div style="color: #888; font-size: 0.8rem;">محول للاستقبال (بانتظار الموافقة)</div>
                    <div style="font-size: 1.5rem; font-weight: 900; color: #42a5f5;">{{ $transferredPendingCount }}</div>
                </div>
                <i class="fa-solid fa-paper-plane" style="font-size: 1.6rem; color: #42a5f5; opacity: 0.85;"></i>
            </div>
            <div class="tc-stat-card">
                <div>
                    <div style="color: #888; font-size: 0.8rem;">معتمد من الاستقبال</div>
                    <div style="font-size: 1.5rem; font-weight: 900; color: #d4af37;">{{ $approvedCount }}</div>
                </div>
                <i class="fa-solid fa-circle-check" style="font-size: 1.6rem; color: #d4af37; opacity: 0.85;"></i>
            </div>
        </div>

        {{-- Filters Bar --}}
        <div class="card no-print" style="margin-bottom: 1.5rem; padding: 1.15rem; border-radius: 16px; border: 1px solid rgba(255,255,255,0.08);">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; align-items: end;">
                <div>
                    <label class="form-label" style="font-size: 0.8rem; color: #bbb;">بحث (اسم / جوال / طاولة / كرسي)</label>
                    <input type="text" wire:model.live.debounce.300ms="searchBooking" class="form-control" placeholder="ابحث هنا...">
                </div>
                <div>
                    <label class="form-label" style="font-size: 0.8rem; color: #bbb;">تاريخ الحجز</label>
                    <div style="display: flex; gap: 6px;">
                        <input type="date" wire:model.live="filterDate" class="form-control">
                        @if($filterDate)
                            <button type="button" wire:click="$set('filterDate', '')" class="btn btn-outline" style="padding: 0 10px; font-size: 0.78rem;" title="عرض كل التواريخ">الكل</button>
                        @endif
                    </div>
                </div>
                <div>
                    <label class="form-label" style="font-size: 0.8rem; color: #bbb;">الحفلة</label>
                    <select wire:model.live="filterEventId" class="form-control">
                        <option value="">جميع الحفلات والطلبات</option>
                        <option value="none">حجوزات طاولات مباشرة (بدون حفلة)</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}">{{ $ev->title }} ({{ $ev->event_date }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" style="font-size: 0.8rem; color: #bbb;">حالة الطاولة / التحويل</label>
                    <select wire:model.live="filterStatus" class="form-control">
                        <option value="">الكل</option>
                        <option value="available">طاولات متاحة بالكامل</option>
                        <option value="partial">محجوزة جزئياً</option>
                        <option value="full">محجوزة بالكامل</option>
                        <option value="not_transferred">بانتظار التحويل للاستقبال</option>
                        <option value="transferred">محولة للاستقبال (بانتظار موافقته)</option>
                        <option value="approved">معتمدة من الاستقبال</option>
                    </select>
                </div>
            </div>

            {{-- Legend --}}
            <div style="display: flex; flex-wrap: wrap; gap: 14px; margin-top: 12px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.06); font-size: 0.85rem; font-weight: 700;">
                <span style="color: #00c853;"><i class="fa-solid fa-square"></i> كرسي متاح / فاضي (اضغط للحجز)</span>
                <span style="color: #e53935;"><i class="fa-solid fa-square"></i> كرسي مشغول / محجوز (اضغط لعرض الاسم أو التعديل والحذف)</span>
            </div>
        </div>

        {{-- Tables & Chairs Visual Hall Map (Same Design as Table Map Screen) --}}
        <div style="background: #0b0b0b; border: 1px solid #222; border-radius: 16px; padding: 16px 18px; box-shadow: 0 12px 35px rgba(0,0,0,0.5);">
            {{-- Halls / Sections Bar --}}
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #222;">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span style="color: #d4af37; font-weight: 800; font-size: 0.92rem;">
                        <i class="fa-solid fa-layer-group"></i> الصالات:
                    </span>
                    @foreach($mapSections as $msec)
                        <button type="button"
                                wire:click="switchMapSection('{{ addslashes($msec) }}')"
                                class="btn btn-sm"
                                style="{{ $mapSection === $msec ? 'background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; border: none;' : 'background: #181818; color: #ddd; border: 1px solid #333; font-weight: 700;' }}">
                            {{ $msec }}
                        </button>
                    @endforeach
                </div>
                <h2 style="margin: 0; color: #fff; font-size: 1.25rem; font-weight: 800;">خريطة توزيع الطاولات — {{ $mapSection }}</h2>
            </div>

            @php
                $mcw = $mapLayout['canvas']['width'] ?? 1800;
                $mch = $mapLayout['canvas']['height'] ?? 1650;
                $mTables = $mapLayout['tables'] ?? [];
                $mChairs = $mapLayout['chairs'] ?? [];
                $mShapes = $mapLayout['shapes'] ?? [];
                $mLines = $mapLayout['lines'] ?? [];

                // Compute tight bounding box across all elements so everything fits on mobile with ZERO horizontal scroll and nothing clipped
                $minX = 1800; $maxX = 0; $minY = 1650; $maxY = 0;
                foreach ($mLines as $lnItem) {
                    $minX = min($minX, (float)($lnItem['x1'] ?? 0) - 15, (float)($lnItem['x2'] ?? 0) - 15);
                    $maxX = max($maxX, (float)($lnItem['x1'] ?? 0) + 15, (float)($lnItem['x2'] ?? 0) + 15);
                    $minY = min($minY, (float)($lnItem['y1'] ?? 0) - 15, (float)($lnItem['y2'] ?? 0) - 15);
                    $maxY = max($maxY, (float)($lnItem['y1'] ?? 0) + 15, (float)($lnItem['y2'] ?? 0) + 15);
                }
                foreach ($mShapes as $msTmp) {
                    $sx = (float) ($msTmp['x'] ?? 900);
                    $sy = (float) ($msTmp['y'] ?? 450);
                    $swHalf = ((float) ($msTmp['width'] ?? 90)) / 2 + 25;
                    $shHalf = ((float) ($msTmp['height'] ?? 90)) / 2 + 25;
                    $minX = min($minX, $sx - $swHalf);
                    $maxX = max($maxX, $sx + $swHalf);
                    $minY = min($minY, $sy - $shHalf);
                    $maxY = max($maxY, $sy + $shHalf);
                }
                foreach ($mTables as $mtTmp) {
                    $tx = (float) ($mtTmp['x'] ?? 0);
                    $ty = (float) ($mtTmp['y'] ?? 0);
                    $minX = min($minX, $tx - 60);
                    $maxX = max($maxX, $tx + 60);
                    $minY = min($minY, $ty - 60);
                    $maxY = max($maxY, $ty + 60);
                }
                foreach ($mChairs as $mcTmp) {
                    $cx = (float) ($mcTmp['x'] ?? 0);
                    $cy = (float) ($mcTmp['y'] ?? 0);
                    $minX = min($minX, $cx - 48);
                    $maxX = max($maxX, $cx + 48);
                    $minY = min($minY, $cy - 48);
                    $maxY = max($maxY, $cy + 48);
                }
                if ($minX >= $maxX) { $minX = 0; $maxX = $mcw; }
                if ($minY >= $maxY) { $minY = 80; $maxY = $mch; }
                $vbW = max(400, round($maxX - $minX));
                $vbH = max(350, round($maxY - $minY));
            @endphp

            <div style="width: 100%; overflow: hidden;">
                <svg viewBox="{{ round($minX) }} {{ round($minY) }} {{ $vbW }} {{ $vbH }}" style="width: 100%; max-width: 100%; height: auto; display: block; background: #0b0b0b;" xmlns="http://www.w3.org/2000/svg">
                    {{-- Custom Thin Colored Lines --}}
                    @foreach(($mapLayout['lines'] ?? []) as $mln)
                        <line x1="{{ $mln['x1'] ?? 0 }}" y1="{{ $mln['y1'] ?? 0 }}"
                              x2="{{ $mln['x2'] ?? 0 }}" y2="{{ $mln['y2'] ?? 0 }}"
                              stroke="{{ $mln['color'] ?? '#d4af37' }}"
                              stroke-width="{{ $mln['width'] ?? 2 }}"
                              stroke-linecap="round" />
                    @endforeach

                    {{-- Custom White Shapes --}}
                    @foreach($mShapes as $msh)
                        @php
                            $mshW = (float)($msh['width'] ?? 90);
                            $mshH = (float)($msh['height'] ?? 90);
                            $mshRot = (float)($msh['rotation'] ?? 0);
                            $mshType = $msh['type'] ?? 'circle';
                        @endphp
                        <g transform="translate({{ $msh['x'] ?? 900 }}, {{ $msh['y'] ?? 450 }}) rotate({{ $mshRot }})">
                            @if($mshType === 'circle')
                                <circle cx="0" cy="0" r="{{ max(20, min($mshW, $mshH) / 2) }}" fill="#ffffff" stroke="#222222" stroke-width="2" />
                            @else
                                <rect x="{{ -$mshW / 2 }}" y="{{ -$mshH / 2 }}" width="{{ $mshW }}" height="{{ $mshH }}" rx="8" fill="#ffffff" stroke="#222222" stroke-width="2" />
                            @endif
                            @if(!empty($msh['label']))
                                @php
                                    $mshLen = max(1, mb_strlen((string)$msh['label']));
                                    $mshDynSize = max(8, min(96, round(min($mshH * 0.42, ($mshW * 0.85) / ($mshLen * 0.62)))));
                                @endphp
                                <text x="0" y="0" text-anchor="middle" dominant-baseline="central"
                                      fill="#111111" font-size="{{ $mshDynSize }}"
                                      font-weight="800" font-family="Tajawal, sans-serif">{{ $msh['label'] }}</text>
                            @endif
                        </g>
                    @endforeach

                    {{-- Tables --}}
                    @foreach($mTables as $mt)
                        @php
                            $mtId = $mt['table_id'] ?? null;
                            $mtLabel = (string) ($mt['label'] ?? '');
                            $mtWholeBookingId = $mapWholeTableBookingIds[$mt['id']] ?? null;
                            $mtHasBooked = (bool) $mtWholeBookingId;
                            $mtHasOrdered = false;
                            if (!$mtHasBooked) {
                                foreach ($mChairs as $chkC) {
                                    $belongs = ($mtId && isset($chkC['table_id']) && (int) $chkC['table_id'] === (int) $mtId)
                                        || ($mtLabel !== '' && !empty($chkC['label']) && str_starts_with((string) $chkC['label'], $mtLabel . '-'));
                                    if ($belongs) {
                                        $chkSt = $mapChairStatuses[$chkC['id']] ?? 'available';
                                        if ($chkSt === 'ordered') {
                                            $mtHasOrdered = true;
                                        } elseif ($chkSt !== 'available') {
                                            $mtHasBooked = true;
                                            break;
                                        }
                                    }
                                }
                            }
                            $mtFill = $mtHasOrdered ? '#b71c1c' : ($mtHasBooked ? '#ff9800' : '#cca229');
                            $mtStroke = $mtHasOrdered ? '#ff5252' : ($mtHasBooked ? '#ffb74d' : 'none');
                        @endphp
                        <g wire:key="tc-map-t-{{ $mt['id'] }}"
                           style="cursor: pointer;"
                           @if($mtWholeBookingId)
                               wire:click="openDetailModal({{ $mtWholeBookingId }})"
                           @else
                               wire:click="openBookModal({{ $mtId ?? 0 }}, 0, '{{ addslashes($mtLabel) }}')"
                           @endif
                           transform="translate({{ $mt['x'] ?? 0 }}, {{ $mt['y'] ?? 0 }})">
                            <circle cx="0" cy="0" r="36"
                                    fill="{{ $mtFill }}"
                                    stroke="{{ $mtStroke }}"
                                    stroke-width="{{ ($mtHasBooked || $mtHasOrdered) ? '3.5' : '0' }}" />
                            @if(!empty($mt['label']))
                                <text x="0" y="1"
                                      text-anchor="middle"
                                      dominant-baseline="central"
                                      fill="#ffffff"
                                      font-size="24"
                                      font-weight="800"
                                      font-family="Tajawal, sans-serif">{{ $mt['label'] }}</text>
                            @endif
                        </g>
                    @endforeach

                    {{-- Chairs --}}
                    @foreach($mChairs as $mc)
                        @php
                            $cst = $mapChairStatuses[$mc['id']] ?? 'available';
                            $cBookingId = $mapChairBookingIds[$mc['id']] ?? null;
                            $cGuestName = $mapChairGuestNames[$mc['id']] ?? '';
                            $mcTableId = $mc['table_id'] ?? 0;
                            $mcChairId = $mc['chair_id'] ?? 0;
                            $mcLabelJs = addslashes((string) ($mc['label'] ?? ''));
                            if ($cst === 'ordered') {
                                $cFill = '#e53935';
                                $cBack = '#c62828';
                            } elseif ($cst !== 'available') {
                                $cFill = '#ff9800';
                                $cBack = '#e65100';
                            } else {
                                $cFill = '#00c853';
                                $cBack = '#00a844';
                            }
                        @endphp
                        <g wire:key="tc-map-c-{{ $mc['id'] }}"
                           style="cursor: pointer;"
                           @if($cBookingId)
                               wire:click="openDetailModal({{ $cBookingId }})"
                           @elseif($cst !== 'available')
                               wire:click="openOccupiedPopup('{{ $mcLabelJs }}', '{{ addslashes($cGuestName) }}')"
                           @else
                               wire:click="openBookModal({{ $mcTableId }}, {{ $mcChairId }}, '{{ $mcLabelJs }}')"
                           @endif
                           transform="translate({{ $mc['x'] ?? 0 }}, {{ $mc['y'] ?? 0 }}) rotate({{ $mc['rotation'] ?? 0 }})">
                            <rect x="-24" y="-22" width="48" height="42" rx="7" fill="{{ $cFill }}" stroke="#222222" stroke-width="2" />
                            <rect x="-26" y="-16" width="8" height="34" rx="4" fill="{{ $cFill }}" stroke="#222222" stroke-width="1.8" />
                            <rect x="18" y="-16" width="8" height="34" rx="4" fill="{{ $cFill }}" stroke="#222222" stroke-width="1.8" />
                            <rect x="-20" y="12" width="40" height="10" rx="4" fill="{{ $cBack }}" stroke="#222222" stroke-width="1.8" />
                            <ellipse cx="4" cy="7" rx="9" ry="5" fill="{{ $cFill }}" stroke="#333333" stroke-width="1.4" />
                            @if(!empty($mc['label']))
                                <text x="0" y="-1"
                                      text-anchor="middle"
                                      dominant-baseline="central"
                                      fill="#ffffff"
                                      font-size="14"
                                      font-weight="800"
                                      font-family="Tajawal, sans-serif">{{ $mc['label'] }}</text>
                            @endif
                        </g>
                    @endforeach
                </svg>
            </div>
        </div>

        {{-- Bottom Bookings List (Visible ONLY to Admin & Reception Staff) --}}
        @if($isAdminOrReception)
            <div class="card" style="margin-top: 1.5rem; border-radius: 16px; border: 1px solid rgba(212,175,55,0.35);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 8px;">
                    <h3 style="margin: 0; color: #d4af37; font-size: 1.1rem; font-weight: 800;">
                        <i class="fa-solid fa-list-ul"></i> قائمة الحجوزات ({{ $filterDate ?: 'كل التواريخ' }})
                    </h3>
                    <span class="badge badge-active">الإجمالي: {{ $bookings->count() }}</span>
                </div>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>اسم العميل</th>
                                <th>رقم الجوال</th>
                                <th>رقم الطاولة / الكرسي</th>
                                <th>تاريخ الحجز</th>
                                <th>اسم الحفلة</th>
                                <th>الحالة</th>
                                <th class="no-print">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bookings as $bk)
                                <tr wire:key="bk-row-{{ $bk->id }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td style="font-weight: 800; color: #fff;">{{ $bk->customer_name }}</td>
                                    <td dir="ltr" style="text-align: right;">{{ $bk->customer_phone }}</td>
                                    <td>
                                        <span style="color: #d4af37; font-weight: 800;">طاولة {{ $bk->table_number ?: ($bk->table?->number ?? '-') }}</span>
                                        @if($bk->chair_number)
                                            <span style="color: #aaa;">/ كرسي {{ $bk->chair_number }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $bk->booking_date ?: ($bk->event?->event_date ?? '-') }}</td>
                                    <td>{{ $bk->event?->title ?? 'حجز مباشر (بدون حفلة)' }}</td>
                                    <td>
                                        @if($bk->status === 'approved')
                                            <span class="badge badge-ready">معتمد</span>
                                        @else
                                            <span class="badge badge-pending">بانتظار الموافقة</span>
                                        @endif
                                    </td>
                                    <td class="no-print">
                                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                            @if($bk->status === 'pending')
                                                <button type="button" wire:click="approveBooking({{ $bk->id }})" class="btn btn-sm" style="background: #2e7d32; color: #fff; border: none;" title="موافقة">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            @endif
                                            <button type="button" wire:click="openEditBooking({{ $bk->id }})" class="btn btn-sm btn-warning" title="تعديل">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <button type="button" wire:click="cancelBooking({{ $bk->id }})" wire:confirm="هل أنت متأكد من حذف هذا الحجز وتحرير الكرسي؟" class="btn btn-sm btn-danger" title="حذف">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 1.5rem; color: #888;">لا توجد حجوزات مسجلة لهذا التاريخ / الحفلة</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    {{-- ==================== TAB 2: CUSTOMERS, PACKAGES, ADS, REMINDERS ==================== --}}
    @if($activeTab === 'customers')
        <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 1.25rem;">
            <button wire:click="openCustomerModal()" class="btn" style="background: linear-gradient(135deg, #4CAF50, #2e7d32); color: #fff; font-weight: 700; border-radius: 12px; border: none;">
                <i class="fa-solid fa-user-plus"></i> إضافة عميل جديد
            </button>
            <button wire:click="openPackageModal()" class="btn" style="background: linear-gradient(135deg, #d4af37, #a67c00); color: #000; font-weight: 800; border-radius: 12px; border: none;">
                <i class="fa-solid fa-crown"></i> إضافة باقة عملاء جديدة
            </button>
            <button wire:click="openAdModal()" class="btn" style="background: linear-gradient(135deg, #2196F3, #1565c0); color: #fff; font-weight: 700; border-radius: 12px; border: none;">
                <i class="fa-solid fa-bullhorn"></i> نشر إعلان للعملاء
            </button>
            <button wire:click="openReminderModal()" class="btn" style="background: linear-gradient(135deg, #FF9800, #e65100); color: #fff; font-weight: 700; border-radius: 12px; border: none;">
                <i class="fa-solid fa-bell"></i> تذكير العملاء
            </button>
        </div>

        {{-- Search & Filter --}}
        <div class="card" style="margin-bottom: 1.25rem; padding: 1rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
                <input type="text" wire:model.live.debounce.300ms="customerSearch" class="form-control" placeholder="ابحث بالاسم، رقم الجوال، أو رقم الاشتراك...">
                <select wire:model.live="customerSubFilter" class="form-control">
                    <option value="">جميع العملاء (قاعدة البيانات الموحدة)</option>
                    <option value="active">لديهم باقة اشتراك سارية</option>
                    <option value="expired">اشتراك منتهي</option>
                </select>
            </div>
        </div>

        {{-- Customers Table --}}
        <div class="card">
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>العميل</th>
                            <th>الجوال</th>
                            <th>رقم العضوية</th>
                            <th>الباقة الحالية</th>
                            <th>النقاط</th>
                            <th>الحجوزات</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $cust)
                            <tr wire:key="tc-cust-{{ $cust->id }}">
                                <td style="font-weight: 700; color: #fff;">{{ $cust->name }}</td>
                                <td style="direction: ltr; text-align: right;">{{ $cust->phone }}</td>
                                <td><span class="badge badge-active">{{ $cust->subscription_number }}</span></td>
                                <td>
                                    @if($cust->subscriptionPackage)
                                        <span class="badge" style="background: rgba(212,175,55,0.2); color: #d4af37; border: 1px solid rgba(212,175,55,0.4);">
                                            {{ $cust->subscriptionPackage->name }}
                                        </span>
                                        <div style="font-size: 0.72rem; color: #aaa; margin-top: 3px;">ينتهي: {{ $cust->subscription_end_date }}</div>
                                    @else
                                        <span style="color: #777; font-size: 0.8rem;">بدون باقة</span>
                                    @endif
                                </td>
                                <td style="color: #d4af37; font-weight: 800;">{{ $cust->total_points ?? 0 }}</td>
                                <td>{{ $cust->eventBookings->count() }}</td>
                                <td>
                                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                        <button wire:click="openAssignPackageModal({{ $cust->id }})" class="btn btn-sm" style="background: rgba(212,175,55,0.15); color: #d4af37; border: 1px solid rgba(212,175,55,0.4);" title="تفعيل/تمديد باقة">
                                            <i class="fa-solid fa-crown"></i> باقة
                                        </button>
                                        <button wire:click="openReminderModal({{ $cust->id }})" class="btn btn-sm" style="background: rgba(255,152,0,0.15); color: #ffa726; border: 1px solid rgba(255,152,0,0.4);" title="إرسال تذكير">
                                            <i class="fa-solid fa-bell"></i> تذكير
                                        </button>
                                        <button wire:click="openCustomerModal({{ $cust->id }})" class="btn btn-sm btn-outline" title="تعديل">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <button wire:click="deleteCustomer({{ $cust->id }})" wire:confirm="هل أنت متأكد من حذف هذا العميل؟" class="btn btn-sm" style="background: rgba(244,67,54,0.15); color: #ef5350; border: 1px solid rgba(244,67,54,0.35);" title="حذف">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2rem; color: #888;">لا يوجد عملاء مطابقين للبحث</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top: 1rem;">
                {{ $customers->links() }}
            </div>
        </div>
    @endif

    {{-- ==================== TAB 3: REPORTS (SUMMARY & INDIVIDUAL) ==================== --}}
    @if($activeTab === 'reports')
        <div class="no-print" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 1.25rem;">
            <div style="display: flex; gap: 10px;">
                <button wire:click="$set('reportMode', 'summary')" class="btn {{ $reportMode === 'summary' ? '' : 'btn-outline' }}" style="{{ $reportMode === 'summary' ? 'background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800;' : '' }}">
                    <i class="fa-solid fa-chart-column"></i> التقرير الكلي
                </button>
                <button wire:click="$set('reportMode', 'individual')" class="btn {{ $reportMode === 'individual' ? '' : 'btn-outline' }}" style="{{ $reportMode === 'individual' ? 'background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800;' : '' }}">
                    <i class="fa-solid fa-user-check"></i> التقرير الفردي (لعميل)
                </button>
            </div>
            <button type="button" onclick="window.print()" class="btn" style="background: rgba(76,175,80,0.2); color: #66bb6a; border: 1px solid rgba(76,175,80,0.5); font-weight: 700;">
                <i class="fa-solid fa-print"></i> طباعة التقرير
            </button>
        </div>

        @if($reportMode === 'summary')
            <div class="card no-print" style="margin-bottom: 1.25rem; padding: 1rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">من تاريخ</label>
                        <input type="date" wire:model.live="reportDateFrom" class="form-control">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">إلى تاريخ</label>
                        <input type="date" wire:model.live="reportDateTo" class="form-control">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">الحفلة</label>
                        <select wire:model.live="reportEventId" class="form-control">
                            <option value="">جميع الحفلات</option>
                            @foreach($events as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">الحالة</label>
                        <select wire:model.live="reportStatus" class="form-control">
                            <option value="">الكل</option>
                            <option value="transferred">محول للاستقبال</option>
                            <option value="approved">معتمد</option>
                            <option value="rejected">مرفوض</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card print-area">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px;">
                    <h3 style="margin: 0; color: #d4af37;"><i class="fa-solid fa-file-lines"></i> التقرير الكلي لحجوزات الطاولات والعملاء</h3>
                    <span style="font-size: 0.85rem; color: #aaa;">الإجمالي: {{ $reportSummaryBookings->count() }} حجز</span>
                </div>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>العميل</th>
                                <th>الجوال</th>
                                <th>الطاولة / الكرسي</th>
                                <th>الحفلة</th>
                                <th>التاريخ</th>
                                <th>حالة التحويل والاستقبال</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportSummaryBookings as $rb)
                                <tr>
                                    <td>#{{ $rb->id }}</td>
                                    <td style="font-weight: 700;">{{ $rb->customer_name }}</td>
                                    <td style="direction: ltr; text-align: right;">{{ $rb->customer_phone }}</td>
                                    <td>طاولة {{ $rb->table_number }} — كرسي {{ $rb->chair_number }}</td>
                                    <td>{{ $rb->event?->title ?? 'حجز مباشر' }}</td>
                                    <td>{{ $rb->booking_date ?? $rb->created_at->format('Y-m-d') }}</td>
                                    <td>
                                        @if($rb->status === 'approved')
                                            <span class="badge badge-ready">معتمد من الاستقبال</span>
                                        @elseif($rb->status === 'rejected')
                                            <span class="badge badge-inactive">مرفوض</span>
                                        @elseif($rb->transferred_to_reception)
                                            <span class="badge badge-pending">محول للاستقبال (بانتظار الموافقة)</span>
                                        @else
                                            <span class="badge" style="background: rgba(255,152,0,0.15); color: #ffa726;">محجوز (لم يُحوّل)</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 2rem; color: #888;">لا توجد حجوزات ضمن هذا النطاق</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            {{-- Individual Report --}}
            <div class="card no-print" style="margin-bottom: 1.25rem; padding: 1rem;">
                <label class="form-label">ابحث عن العميل بالاسم أو رقم الجوال لعرض تقريره الفردي:</label>
                <input type="text" wire:model.live.debounce.300ms="individualSearch" class="form-control" placeholder="اكتب اسم العميل أو رقم الجوال...">
                @if($individualResults->isNotEmpty())
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px;">
                        @foreach($individualResults as $ir)
                            <button type="button" wire:click="$set('individualCustomerId', {{ $ir->id }})" class="btn btn-sm" style="background: rgba(212,175,55,0.15); color: #d4af37; border: 1px solid rgba(212,175,55,0.4);">
                                {{ $ir->name }} ({{ $ir->phone }})
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($individualCustomer)
                <div class="card print-area" style="border: 1px solid rgba(212,175,55,0.4);">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 12px; margin-bottom: 1rem;">
                        <div>
                            <h3 style="margin: 0; color: #d4af37;">التقرير الفردي للعميل: {{ $individualCustomer->name }}</h3>
                            <p style="margin: 4px 0 0 0; color: #aaa;">الجوال: {{ $individualCustomer->phone }} | رقم العضوية: {{ $individualCustomer->subscription_number }}</p>
                        </div>
                        <div style="text-align: left;">
                            <div style="color: #d4af37; font-weight: 800;">النقاط: {{ $individualCustomer->total_points ?? 0 }}</div>
                            <div style="font-size: 0.85rem; color: #aaa;">الباقة: {{ $individualCustomer->subscriptionPackage?->name ?? 'بدون باقة' }}</div>
                        </div>
                    </div>

                    <h4 style="margin-bottom: 10px;">سجل حجوزات الطاولات والكراسي ({{ $individualCustomer->eventBookings->count() }})</h4>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>رقم الحجز</th>
                                <th>الطاولة والكرسي</th>
                                <th>الحفلة</th>
                                <th>التاريخ</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($individualCustomer->eventBookings as $eb)
                                <tr>
                                    <td>#{{ $eb->id }}</td>
                                    <td>طاولة {{ $eb->table_number }} — كرسي {{ $eb->chair_number }}</td>
                                    <td>{{ $eb->event?->title ?? 'حجز مباشر' }}</td>
                                    <td>{{ $eb->booking_date ?? $eb->created_at->format('Y-m-d') }}</td>
                                    <td>{{ $eb->status === 'approved' ? 'معتمد' : ($eb->transferred_to_reception ? 'محول للاستقبال' : 'محجوز') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="text-align: center; color: #888;">لا توجد حجوزات مسجلة لهذا العميل</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="card" style="text-align: center; padding: 3rem; color: #888;">
                    ابحث واختر عميلاً لعرض وتصدير تقريره الفردي الكامل.
                </div>
            @endif
        @endif
    @endif

    {{-- ==================== MODALS ==================== --}}

    {{-- 1. SMART BOOKING MODAL --}}
    @if($isBookingModalOpen)
        <div class="tc-modal-backdrop">
            <div class="tc-modal-box">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 10px;">
                    <h3 style="margin: 0; color: #d4af37; font-weight: 800;">
                        <i class="fa-solid fa-chair"></i> {{ $editingBookingId ? 'تعديل حجز الطاولة والكرسي' : 'حجز طاولة / كرسي جديد' }}
                    </h3>
                    <button type="button" wire:click="$set('isBookingModalOpen', false)" style="background: none; border: none; color: #999; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>

                {{-- Customer Lookup by Phone --}}
                <div style="background: rgba(212,175,55,0.07); border: 1px solid rgba(212,175,55,0.28); border-radius: 14px; padding: 12px; margin-bottom: 1rem;">
                    <label class="form-label" style="color: #d4af37; font-weight: 800;">1. رقم جوال العميل (بحث تلقائي في قاعدة العملاء الموحدة)</label>
                    <input type="text" wire:model.live.debounce.300ms="bookingCustomerPhone" class="form-control" dir="ltr" placeholder="05XXXXXXXX">
                    @error('bookingCustomerPhone') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror

                    @if(!empty($foundCustomers))
                        <div style="margin-top: 8px; display: flex; flex-direction: column; gap: 6px;">
                            @foreach($foundCustomers as $fc)
                                <button type="button" wire:click="selectExistingCustomer({{ $fc['id'] }})" style="text-align: right; background: rgba(76,175,80,0.15); border: 1px solid rgba(76,175,80,0.4); color: #fff; padding: 6px 10px; border-radius: 8px; cursor: pointer; font-size: 0.85rem;">
                                    <i class="fa-solid fa-user-check" style="color: #66bb6a;"></i> عميل مسجل: <strong>{{ $fc['name'] }}</strong> ({{ $fc['phone'] }}) — اضغط للاختيار
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px;">
                        <div>
                            <label class="form-label">اسم العميل *</label>
                            <input type="text" wire:model="bookingCustomerName" class="form-control" placeholder="اسم العميل">
                            @error('bookingCustomerName') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">الجنس</label>
                            <select wire:model="bookingCustomerGender" class="form-control">
                                <option value="ذكر">ذكر</option>
                                <option value="أنثى">أنثى</option>
                            </select>
                        </div>
                    </div>

                    @if(!$bookingCustomerId)
                        <label style="display: flex; align-items: center; gap: 8px; margin-top: 10px; font-size: 0.85rem; color: #81c784; cursor: pointer;">
                            <input type="checkbox" wire:model="saveAsNewCustomer" style="width: 17px; height: 17px;">
                            حفظ العميل تلقائياً في قاعدة بيانات العملاء الرئيسية (نفس جدول الأدمن)
                        </label>
                    @else
                        <div style="margin-top: 8px; font-size: 0.82rem; color: #66bb6a;">
                            <i class="fa-solid fa-circle-check"></i> العميل مرتبط بقاعدة البيانات الرئيسية (ID: #{{ $bookingCustomerId }})
                        </div>
                    @endif
                </div>

                {{-- Event & Date --}}
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 1rem;">
                    <div>
                        <label class="form-label">ربط باسم الحفلة (اختياري)</label>
                        <select wire:model="bookingEventId" class="form-control">
                            <option value="">-- بدون حفلة (حجز طاولة مباشر) --</option>
                            @foreach($events as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->title }} ({{ $ev->event_date }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">تاريخ الحجز</label>
                        <input type="date" wire:model="bookingDate" class="form-control">
                    </div>
                </div>

                {{-- Table & Chairs --}}
                <div style="margin-bottom: 1rem;">
                    <label class="form-label">الطاولة *</label>
                    <select wire:key="booking-table-select-{{ $bookingTableId }}-{{ $editingBookingId ?? 'new' }}" wire:model.live="bookingTableId" class="form-control">
                        <option value="">-- اختر الطاولة --</option>
                        @foreach($tables as $t)
                            <option value="{{ $t->id }}" @selected((string)$bookingTableId === (string)$t->id)>طاولة {{ $t->number }} {{ $t->section ? '(' . $t->section . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @error('bookingTableId') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                </div>

                @if($bookingTableId)
                    <div style="margin-bottom: 1rem;">
                        <label class="form-label">اختر الكرسي / الكراسي المتاحة *</label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 8px;">
                            @foreach($modalChairs as $mc)
                                @php $isSel = in_array((string)$mc['id'], $bookingChairIds); @endphp
                                <label style="display: flex; align-items: center; gap: 6px; padding: 8px; border-radius: 10px; cursor: {{ $mc['is_booked'] ? 'not-allowed' : 'pointer' }}; border: 1px solid {{ $mc['is_booked'] ? 'rgba(244,67,54,0.4)' : ($isSel ? '#d4af37' : 'rgba(76,175,80,0.4)') }}; background: {{ $mc['is_booked'] ? 'rgba(244,67,54,0.1)' : ($isSel ? 'rgba(212,175,55,0.2)' : 'rgba(76,175,80,0.08)') }}; opacity: {{ $mc['is_booked'] ? '0.6' : '1' }}; font-size: 0.82rem;">
                                    <input type="checkbox" wire:model="bookingChairIds" value="{{ $mc['id'] }}" {{ $mc['is_booked'] ? 'disabled' : '' }}>
                                    <span>كرسي {{ $mc['number'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('bookingChairIds') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div style="margin-bottom: 1.25rem;">
                    <label class="form-label">ملاحظات الحجز</label>
                    <textarea wire:model="bookingNotes" class="form-control" rows="2" placeholder="أي ملاحظات خاصة بالعميل أو الطاولة..."></textarea>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end;">
                    <button type="button" wire:click="$set('isBookingModalOpen', false)" class="btn btn-outline">إلغاء</button>
                    <button type="button" wire:click="saveBooking(false)" class="btn" style="background: rgba(255,152,0,0.2); color: #ffa726; border: 1px solid rgba(255,152,0,0.5); font-weight: 700;">
                        <i class="fa-solid fa-save"></i> {{ $isAdminOrReception ? 'حفظ الحجز' : 'حفظ الحجز فقط' }}
                    </button>
                    @if(!$isAdminOrReception)
                        <button type="button" wire:click="saveBooking(true)" class="btn" style="background: linear-gradient(135deg, #2196F3, #1565c0); color: #fff; font-weight: 800; border: none;">
                            <i class="fa-solid fa-paper-plane"></i> حفظ وتحويل لموظف الاستقبال
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if($isOccupiedPopupOpen)
        <div class="tc-modal-backdrop">
            <div class="tc-modal-box" style="max-width: 400px; text-align: center;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 10px;">
                    <h3 style="margin: 0; color: #ef5350;"><i class="fa-solid fa-chair"></i> كرسي محجوز ({{ $occupiedPopupLabel }})</h3>
                    <button type="button" wire:click="$set('isOccupiedPopupOpen', false)" style="background: none; border: none; color: #999; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>
                <div style="font-size: 1.05rem; margin-bottom: 1.25rem; color: #fff;">
                    <div style="color: #aaa; font-size: 0.85rem; margin-bottom: 6px;">الحجز باسم:</div>
                    <strong style="color: #d4af37; font-size: 1.25rem;">{{ $occupiedPopupGuestName }}</strong>
                </div>
                <button type="button" wire:click="$set('isOccupiedPopupOpen', false)" class="btn btn-outline" style="width: 100%;">إغلاق</button>
            </div>
        </div>
    @endif

    {{-- 2. BOOKING DETAIL & TRANSFER MODAL --}}
    @if($isDetailModalOpen && $detailBooking)
        <div class="tc-modal-backdrop">
            <div class="tc-modal-box" style="max-width: 520px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 10px;">
                    <h3 style="margin: 0; color: #d4af37;"><i class="fa-solid fa-ticket"></i> تفاصيل الحجز #{{ $detailBooking->id }}</h3>
                    <button type="button" wire:click="$set('isDetailModalOpen', false)" style="background: none; border: none; color: #999; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.92rem; margin-bottom: 1.25rem;">
                    <div><strong>العميل:</strong> {{ $detailBooking->customer_name }}</div>
                    <div><strong>الجوال:</strong> <span dir="ltr">{{ $detailBooking->customer_phone }}</span></div>
                    <div><strong>الموقع:</strong> طاولة {{ $detailBooking->table_number }} — كرسي {{ $detailBooking->chair_number }}</div>
                    <div><strong>الحفلة:</strong> {{ $detailBooking->event?->title ?? 'حجز طاولة مباشر (بدون حفلة)' }}</div>
                    <div><strong>التاريخ:</strong> {{ $detailBooking->booking_date ?? $detailBooking->created_at->format('Y-m-d') }}</div>
                    <div>
                        <strong>حالة الاستقبال:</strong>
                        @if($detailBooking->status === 'approved')
                            <span class="badge badge-ready">معتمد من موظف الاستقبال</span>
                        @elseif($detailBooking->transferred_to_reception)
                            <span class="badge badge-pending">محول للاستقبال (بانتظار موافقة الاستقبال)</span>
                        @else
                            <span class="badge" style="background: rgba(255,152,0,0.2); color: #ffa726;">محجوز (لم يُحوّل بعد)</span>
                        @endif
                    </div>
                    @if($detailBooking->admin_notes)
                        <div style="background: rgba(255,255,255,0.04); padding: 8px; border-radius: 8px;"><strong>ملاحظات:</strong> {{ $detailBooking->admin_notes }}</div>
                    @endif
                </div>

                @if($canManageBookings)
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    @if($detailBooking->status === 'pending')
                        <button type="button" wire:click="approveBooking({{ $detailBooking->id }})" class="btn" style="flex: 1; background: linear-gradient(135deg, #2e7d32, #1b5e20); color: #fff; font-weight: 800; border: none;">
                            <i class="fa-solid fa-check"></i> موافقة
                        </button>
                    @endif
                    @if(!$detailBooking->transferred_to_reception && !$isReceptionOnly)
                        <button type="button" wire:click="transferToReception({{ $detailBooking->id }})" class="btn" style="flex: 1; background: linear-gradient(135deg, #2196F3, #1565c0); color: #fff; font-weight: 800; border: none;">
                            <i class="fa-solid fa-paper-plane"></i> تحويل لموظف الاستقبال
                        </button>
                    @endif
                    <button type="button" wire:click="openEditBooking({{ $detailBooking->id }})" class="btn" style="background: rgba(212,175,55,0.18); color: #d4af37; border: 1px solid rgba(212,175,55,0.4);">
                        <i class="fa-solid fa-pen"></i> تعديل
                    </button>
                    <button type="button" wire:click="cancelBooking({{ $detailBooking->id }})" wire:confirm="هل تريد إلغاء هذا الحجز وتحرير الكرسي؟" class="btn" style="background: rgba(244,67,54,0.18); color: #ef5350; border: 1px solid rgba(244,67,54,0.4);">
                        <i class="fa-solid fa-trash"></i> حذف الحجز
                    </button>
                </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Reject with Reason Modal --}}
    @if($isRejectModalOpen)
        <div class="tc-modal-backdrop" style="z-index: 10050;">
            <div class="tc-modal-box" style="max-width: 420px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="margin: 0; color: #ef5350;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        {{ $rejectTargetType === 'order' ? 'رفض الطلب المسبق' : 'رفض الحجز' }}
                    </h3>
                    <button type="button" wire:click="$set('isRejectModalOpen', false)" style="background: none; border: none; color: #999; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>
                <div style="margin-bottom: 1rem;">
                    <label class="form-label">سبب الرفض (سيُرسل للعميل عبر الواتساب) *</label>
                    <textarea wire:model="rejectionReasonInput" class="form-control" rows="3" placeholder="اكتب سبب الرفض بوضوح..."></textarea>
                    @error('rejectionReasonInput') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                </div>
                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                    <button type="button" wire:click="$set('isRejectModalOpen', false)" class="btn btn-outline">إلغاء</button>
                    <button type="button" wire:click="confirmRejectWithReason" class="btn btn-danger" style="font-weight: 800;">
                        <i class="fa-solid fa-paper-plane"></i> تأكيد الرفض وإرسال للعميل
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- 3. CUSTOMER MODAL --}}
    @if($isCustomerModalOpen)
        <div class="tc-modal-backdrop">
            <div class="tc-modal-box">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="margin: 0; color: #d4af37;">{{ $cust_id ? 'تعديل بيانات العميل' : 'إضافة عميل جديد (قاعدة البيانات الموحدة)' }}</h3>
                    <button type="button" wire:click="$set('isCustomerModalOpen', false)" style="background: none; border: none; color: #999; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 1rem;">
                    <div>
                        <label class="form-label">الاسم *</label>
                        <input type="text" wire:model="cust_name" class="form-control">
                        @error('cust_name') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">رقم الجوال *</label>
                        <input type="text" wire:model="cust_phone" class="form-control" dir="ltr">
                        @error('cust_phone') <span style="color: #ef5350; font-size: 0.8rem;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">رقم العضوية</label>
                        <input type="text" wire:model="cust_subscription_number" class="form-control" dir="ltr">
                    </div>
                    <div>
                        <label class="form-label">كلمة المرور {{ $cust_id ? '(اختياري)' : '(افتراضي 123456)' }}</label>
                        <input type="password" wire:model="cust_password" class="form-control" dir="ltr">
                    </div>
                    <div>
                        <label class="form-label">الجنس</label>
                        <select wire:model="cust_gender" class="form-control">
                            <option value="ذكر">ذكر</option>
                            <option value="أنثى">أنثى</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">الجنسية</label>
                        <input type="text" wire:model="cust_nationality" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">الباقة (اختياري)</label>
                        <select wire:model="cust_package_id" class="form-control">
                            <option value="">بدون باقة</option>
                            @foreach($packages as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->duration_days }} يوم)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">تاريخ بدء الباقة</label>
                        <input type="date" wire:model="cust_start_date" class="form-control">
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" wire:click="$set('isCustomerModalOpen', false)" class="btn btn-outline">إلغاء</button>
                    <button type="button" wire:click="saveCustomer" class="btn" style="background: linear-gradient(135deg, #4CAF50, #2e7d32); color: #fff; font-weight: 700; border: none;">حفظ العميل</button>
                </div>
            </div>
        </div>
    @endif

    {{-- 4. ADD PACKAGE MODAL --}}
    @if($isPackageModalOpen)
        <div class="tc-modal-backdrop">
            <div class="tc-modal-box" style="max-width: 500px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="margin: 0; color: #d4af37;">إضافة باقة عملاء جديدة</h3>
                    <button type="button" wire:click="$set('isPackageModalOpen', false)" style="background: none; border: none; color: #999; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 1rem;">
                    <div>
                        <label class="form-label">اسم الباقة *</label>
                        <input type="text" wire:model="pkg_name" class="form-control" placeholder="مثال: الباقة الذهبية">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px;">
                        <div>
                            <label class="form-label">السعر *</label>
                            <input type="number" step="0.01" wire:model="pkg_price" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">المدة (أيام) *</label>
                            <input type="number" wire:model="pkg_duration_days" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">الحد اليومي *</label>
                            <input type="number" wire:model="pkg_daily_limit" class="form-control">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">وصف الباقة</label>
                        <textarea wire:model="pkg_description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" wire:click="$set('isPackageModalOpen', false)" class="btn btn-outline">إلغاء</button>
                    <button type="button" wire:click="savePackage" class="btn" style="background: linear-gradient(135deg, #d4af37, #a67c00); color: #000; font-weight: 800; border: none;">حفظ الباقة</button>
                </div>
            </div>
        </div>
    @endif

    {{-- 5. ASSIGN/EXTEND PACKAGE MODAL --}}
    @if($isAssignPkgModalOpen)
        <div class="tc-modal-backdrop">
            <div class="tc-modal-box" style="max-width: 460px;">
                <h3 style="margin: 0 0 1rem 0; color: #d4af37;">تفعيل / تمديد باقة للعميل</h3>
                <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 1rem;">
                    <div>
                        <label class="form-label">اختر الباقة *</label>
                        <select wire:model="assignPkgId" class="form-control">
                            <option value="">-- اختر الباقة --</option>
                            @foreach($packages as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->duration_days }} يوم)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">عدد الأيام</label>
                        <input type="number" wire:model="assignDays" class="form-control">
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" wire:click="$set('isAssignPkgModalOpen', false)" class="btn btn-outline">إلغاء</button>
                    <button type="button" wire:click="saveAssignPackage" class="btn" style="background: linear-gradient(135deg, #d4af37, #a67c00); color: #000; font-weight: 800; border: none;">تأكيد</button>
                </div>
            </div>
        </div>
    @endif

    {{-- 6. PUBLISH AD MODAL --}}
    @if($isAdModalOpen)
        <div class="tc-modal-backdrop">
            <div class="tc-modal-box" style="max-width: 560px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="margin: 0; color: #42a5f5;"><i class="fa-solid fa-bullhorn"></i> نشر إعلان للعملاء</h3>
                    <button type="button" wire:click="$set('isAdModalOpen', false)" style="background: none; border: none; color: #999; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 1rem;">
                    <div>
                        <label class="form-label">الفئة المستهدفة</label>
                        <select wire:model.live="ad_target" class="form-control">
                            <option value="all">جميع العملاء</option>
                            <option value="subscribed">المشتركين في باقات فقط</option>
                            <option value="loyalty">عملاء نقاط الولاء</option>
                            <option value="event">حاجزي حفلة معينة</option>
                        </select>
                    </div>
                    @if($ad_target === 'event')
                        <div>
                            <label class="form-label">اختر الحفلة</label>
                            <select wire:model="ad_event_id" class="form-control">
                                <option value="">-- اختر الحفلة --</option>
                                @foreach($events as $ev)
                                    <option value="{{ $ev->id }}">{{ $ev->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="form-label">عنوان الإعلان *</label>
                        <input type="text" wire:model="ad_title" class="form-control" placeholder="عنوان جذاب للإعلان...">
                    </div>
                    <div>
                        <label class="form-label">نص الإعلان *</label>
                        <textarea wire:model="ad_content" class="form-control" rows="3" placeholder="تفاصيل الإعلان والعرض..."></textarea>
                    </div>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer;">
                        <input type="checkbox" wire:model="ad_publish_to_app"> نشر الإعلان في لوحة إعلانات التطبيق أيضاً
                    </label>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" wire:click="$set('isAdModalOpen', false)" class="btn btn-outline">إلغاء</button>
                    <button type="button" wire:click="publishAd" class="btn" style="background: linear-gradient(135deg, #2196F3, #1565c0); color: #fff; font-weight: 700; border: none;">
                        <i class="fa-solid fa-paper-plane"></i> نشر وإرسال الإعلان
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- 7. REMINDER MODAL --}}
    @if($isReminderModalOpen)
        <div class="tc-modal-backdrop">
            <div class="tc-modal-box" style="max-width: 520px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="margin: 0; color: #ffa726;"><i class="fa-solid fa-bell"></i> تذكير العملاء</h3>
                    <button type="button" wire:click="$set('isReminderModalOpen', false)" style="background: none; border: none; color: #999; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 1rem;">
                    @if(!$rem_customer_id)
                        <div>
                            <label class="form-label">إرسال التذكير إلى</label>
                            <select wire:model="rem_target" class="form-control">
                                <option value="subscribed">العملاء المشتركين</option>
                                <option value="all">جميع العملاء</option>
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="form-label">عنوان التذكير *</label>
                        <input type="text" wire:model="rem_title" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">رسالة التذكير *</label>
                        <textarea wire:model="rem_message" class="form-control" rows="3"></textarea>
                    </div>
                    <div>
                        <label class="form-label">وقت الإرسال (اتركه فارغاً للإرسال الفوري)</label>
                        <input type="datetime-local" wire:model="rem_schedule_at" class="form-control">
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" wire:click="$set('isReminderModalOpen', false)" class="btn btn-outline">إلغاء</button>
                    <button type="button" wire:click="sendReminder" class="btn" style="background: linear-gradient(135deg, #FF9800, #e65100); color: #fff; font-weight: 700; border: none;">
                        <i class="fa-solid fa-paper-plane"></i> إرسال التذكير
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
