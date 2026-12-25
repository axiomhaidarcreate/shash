<div wire:poll.15s style="direction: rtl; min-height: 100vh; min-height: 100dvh; background: #0b0b0b; display: flex; flex-direction: column; padding: clamp(10px, 2vw, 22px);">
    <style>
        .public-map-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 10px;
        }
        .public-map-title {
            color: #ffffff;
            font-size: clamp(1.2rem, 2.8vw, 1.85rem);
            font-weight: 800;
            margin: 0;
        }
        .map-legend {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            background: #151515;
            border: 1px solid #2a2a2a;
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 700;
        }
        .legend-dot {
            display: inline-block;
            width: 14px;
            height: 14px;
            border-radius: 4px;
            vertical-align: middle;
            margin-left: 5px;
        }
        .public-map-stage-wrap {
            flex: 1;
            width: 100%;
            overflow-x: hidden;
        }
        .desktop-map-view {
            display: block;
            width: 100%;
        }
        .mobile-map-view {
            display: none;
            width: 100%;
        }
        .public-map-svg {
            width: 100%;
            max-width: 1650px;
            margin: 0 auto;
            height: auto;
            display: block;
            background: #0b0b0b;
        }
        .mobile-stage-pill {
            width: 100%;
            background: #ff6a00;
            color: #ffffff;
            text-align: center;
            font-weight: 800;
            font-size: 1.25rem;
            padding: 12px 16px;
            border-radius: 999px;
            margin-bottom: 14px;
        }
        .mobile-tables-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px 8px;
            width: 100%;
        }
        .mobile-table-card {
            background: #121212;
            border: 1px solid #222;
            border-radius: 12px;
            padding: 8px 4px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }
        .mobile-table-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #cca229;
            color: #ffffff;
            font-weight: 800;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .mobile-chairs-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 4px;
            width: 100%;
        }
        .mobile-chair-btn {
            border: none;
            background: transparent;
            padding: 0;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        @media (max-width: 768px) {
            .desktop-map-view {
                display: none;
            }
            .mobile-map-view {
                display: block;
            }
        }
        .chair-btn {
            cursor: pointer;
            transition: opacity 0.15s ease;
        }
        .chair-btn:hover {
            opacity: 0.88;
        }
        .reg-card {
            max-width: 430px;
            width: 100%;
            margin: auto;
            background: #141414;
            border: 2px solid #d4af37;
            border-radius: 18px;
            padding: 26px 22px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.75);
        }
        .reg-input {
            width: 100%;
            background: #0a0a0a;
            border: 1px solid #333;
            color: #fff;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 1rem;
            font-family: 'Tajawal', sans-serif;
            outline: none;
        }
        .reg-input:focus {
            border-color: #d4af37;
        }
        .reg-btn {
            width: 100%;
            background: linear-gradient(135deg, #d4af37, #b38b1d);
            color: #000;
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-size: 1.05rem;
            font-weight: 800;
            font-family: 'Tajawal', sans-serif;
            cursor: pointer;
        }
    </style>

    @if(!$isRegistered)
        {{-- Step 1: Customer Phone Registration --}}
        <div style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 16px;">
            <div class="reg-card">
                <div style="text-align: center; margin-bottom: 18px;">
                    <img src="/images/mars-logo.png" alt="مارس لاونج" style="width: 64px; height: 64px; border-radius: 50%; border: 2px solid #d4af37; object-fit: cover; margin-bottom: 10px;">
                    <h1 style="color: #d4af37; font-size: 1.4rem; font-weight: 800; margin: 0 0 6px 0;">خريطة توزيع الطاولات والحجز</h1>
                    <p style="color: #aaa; font-size: 0.9rem; margin: 0;">سجل رقم جوالك للدخول ومشاهدة الكراسي المتاحة وحجز طاولتك</p>
                </div>

                <form wire:submit.prevent="registerCustomer" style="display: flex; flex-direction: column; gap: 14px;">
                    <div style="position: relative;">
                        <label style="display: block; color: #ddd; font-size: 0.88rem; font-weight: 700; margin-bottom: 6px;">الاسم (اكتب أول الحروف للبحث إذا كنت مسجلاً) *</label>
                        <input type="text" wire:model.live.debounce.300ms="customerName" class="reg-input" placeholder="اكتب اسمك الكريم..." required autofocus>
                        @error('customerName') <div style="color: #ef5350; font-size: 0.8rem; margin-top: 4px;">{{ $message }}</div> @enderror

                        @if(!empty($foundCustomers))
                            <div style="position: absolute; left: 0; right: 0; top: 100%; z-index: 30; background: #1c1c1c; border: 1px solid #d4af37; border-radius: 10px; margin-top: 4px; max-height: 170px; overflow-y: auto; box-shadow: 0 10px 25px rgba(0,0,0,0.6);">
                                @foreach($foundCustomers as $fc)
                                    <button type="button" wire:click="selectExistingCustomer({{ $fc['id'] }})" style="width: 100%; text-align: right; padding: 9px 12px; background: none; border: none; border-bottom: 1px solid #2b2b2b; color: #fff; cursor: pointer; display: flex; justify-content: space-between; align-items: center; font-family: inherit; font-size: 0.9rem;">
                                        <span><strong>{{ $fc['name'] }}</strong></span>
                                        <span dir="ltr" style="color: #d4af37; font-size: 0.82rem;">{{ $fc['phone'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div>
                        <label style="display: block; color: #ddd; font-size: 0.88rem; font-weight: 700; margin-bottom: 6px;">رقم الجوال *</label>
                        <input type="tel" wire:model.live.debounce.400ms="customerPhone" dir="ltr" class="reg-input" placeholder="05xxxxxxxx" required>
                        @error('customerPhone') <div style="color: #ef5350; font-size: 0.8rem; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label style="display: block; color: #ddd; font-size: 0.88rem; font-weight: 700; margin-bottom: 6px;">الجنس</label>
                        <div style="display: flex; gap: 10px;">
                            <label style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; background: {{ $customerGender === 'male' ? 'rgba(212,175,55,0.2)' : '#0a0a0a' }}; border: 1px solid {{ $customerGender === 'male' ? '#d4af37' : '#333' }}; padding: 9px; border-radius: 10px; cursor: pointer; font-weight: 700;">
                                <input type="radio" wire:model.live="customerGender" value="male" style="accent-color: #d4af37;"> ذكر
                            </label>
                            <label style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; background: {{ $customerGender === 'female' ? 'rgba(212,175,55,0.2)' : '#0a0a0a' }}; border: 1px solid {{ $customerGender === 'female' ? '#d4af37' : '#333' }}; padding: 9px; border-radius: 10px; cursor: pointer; font-weight: 700;">
                                <input type="radio" wire:model.live="customerGender" value="female" style="accent-color: #d4af37;"> أنثى
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="reg-btn" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="registerCustomer">دخول لعرض الطاولات والحجز</span>
                        <span wire:loading wire:target="registerCustomer">جاري الدخول...</span>
                    </button>
                </form>
            </div>
        </div>
    @else
        {{-- Step 2: Interactive Table & Chair Map for Booking --}}
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; background: #151515; border: 1px solid #2a2a2a; border-radius: 12px; padding: 8px 12px;">
            <span style="color: #d4af37; font-weight: 800; font-size: 0.88rem; margin-left: 4px;">الصالات:</span>
            @foreach($sections as $sec)
                <button type="button"
                        wire:click="switchSection('{{ addslashes($sec) }}')"
                        style="border-radius: 8px; padding: 6px 12px; font-family: inherit; font-size: 0.85rem; cursor: pointer; {{ $activeSection === $sec ? 'background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; border: none;' : 'background: #0a0a0a; color: #ddd; border: 1px solid #333; font-weight: 700;' }}">
                    {{ $sec }}
                </button>
            @endforeach
        </div>

        <div class="public-map-header">
            <div>
                <h1 class="public-map-title">خريطة توزيع الطاولات</h1>
                <div style="color: #aaa; font-size: 0.85rem; margin-top: 2px;">
                    مرحباً <strong style="color: #d4af37;">{{ $customerName }}</strong> (<span dir="ltr">{{ $customerPhone }}</span>)
                    — <button type="button" wire:click="logoutCustomer" style="background: none; border: none; color: #64b5f6; cursor: pointer; text-decoration: underline; font-family: inherit; font-size: 0.83rem;">تغيير الرقم</button>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                @if($events->count() > 0)
                    <select wire:model.live="selectedEventId" style="background: #151515; color: #fff; border: 1px solid #333; border-radius: 8px; padding: 6px 10px; font-family: inherit; font-size: 0.85rem;">
                        <option value="">حجز لليوم ({{ $selectedDate }})</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}">{{ $ev->title }} ({{ \Carbon\Carbon::parse($ev->event_date)->format('Y-m-d') }})</option>
                        @endforeach
                    </select>
                @endif

                <div class="map-legend">
                    <span><span class="legend-dot" style="background: #00c853;"></span>متاح للحجز</span>
                    <span><span class="legend-dot" style="background: #e53935;"></span>محجوز</span>
                    <span><span class="legend-dot" style="background: #d4af37;"></span>حجزك</span>
                </div>
            </div>
        </div>

        @if($feedbackMessage !== '')
            <div style="margin-bottom: 10px; padding: 10px 14px; border-radius: 10px; font-weight: 700; font-size: 0.92rem;
                background: {{ $feedbackType === 'success' ? 'rgba(0,200,83,0.16)' : ($feedbackType === 'error' ? 'rgba(229,57,53,0.18)' : 'rgba(33,150,243,0.16)') }};
                border: 1px solid {{ $feedbackType === 'success' ? '#00c853' : ($feedbackType === 'error' ? '#e53935' : '#42a5f5') }};
                color: {{ $feedbackType === 'success' ? '#69f0ae' : ($feedbackType === 'error' ? '#ff8a80' : '#90caf9') }};">
                {{ $feedbackMessage }}
            </div>
        @endif

        <div class="public-map-stage-wrap">
            @php
                $cw = $layout['canvas']['width'] ?? 1800;
                $ch = $layout['canvas']['height'] ?? 1650;
                $stage = $layout['stage'] ?? ['label' => 'المسرح', 'x' => 450, 'y' => 110, 'width' => 900, 'height' => 110];
                $tables = $layout['tables'] ?? [];
                $chairs = $layout['chairs'] ?? [];
            @endphp

            <div class="desktop-map-view">
                <svg class="public-map-svg" viewBox="0 80 {{ $cw }} {{ $ch }}" xmlns="http://www.w3.org/2000/svg">
                    {{-- Stage --}}
                    @php
                        $sw = $stage['width'] ?? 900;
                        $sh = $stage['height'] ?? 110;
                        $srot = $stage['rotation'] ?? 0;
                        $scx = ($stage['x'] ?? 450) + ($sw / 2);
                        $scy = ($stage['y'] ?? 110) + ($sh / 2);
                    @endphp
                    <g transform="translate({{ $scx }}, {{ $scy }}) rotate({{ $srot }})">
                        <rect x="{{ -$sw / 2 }}" y="{{ -$sh / 2 }}"
                              width="{{ $sw }}"
                              height="{{ $sh }}"
                              rx="{{ min($sw, $sh) / 2 }}"
                              fill="#ff6a00" />
                        <text x="0"
                              y="0"
                              text-anchor="middle"
                              dominant-baseline="central"
                              fill="#ffffff"
                              font-size="{{ max(18, min(46, round($sh * 0.34))) }}"
                              font-weight="800"
                              font-family="Tajawal, sans-serif">{{ $stage['label'] ?? 'المسرح' }}</text>
                    </g>

                    {{-- Tables --}}
                    @foreach($tables as $t)
                        <g transform="translate({{ $t['x'] ?? 0 }}, {{ $t['y'] ?? 0 }})">
                            <circle cx="0" cy="0" r="36" fill="#cca229" />
                            @if(!empty($t['label']))
                                <text x="0" y="1"
                                      text-anchor="middle"
                                      dominant-baseline="central"
                                      fill="#ffffff"
                                      font-size="24"
                                      font-weight="800"
                                      font-family="Tajawal, sans-serif">{{ $t['label'] }}</text>
                            @endif
                        </g>
                    @endforeach

                    {{-- Chairs (Interactive for Booking) --}}
                    @foreach($chairs as $c)
                        @php
                            $st = $chairStatuses[$c['id']] ?? 'available';
                            $fill = $st === 'mine' ? '#d4af37' : ($st === 'booked' ? '#e53935' : '#00c853');
                            $backFill = $st === 'mine' ? '#b38b1d' : ($st === 'booked' ? '#c62828' : '#00a844');
                            $textColor = $st === 'mine' ? '#000000' : '#ffffff';
                            $cidJs = $c['chair_id'] ?? 'null';
                            $tidJs = $c['table_id'] ?? 'null';
                            $lblJs = addslashes((string) ($c['label'] ?? ''));
                        @endphp
                        <g class="chair-btn"
                           wire:click="selectChairForBooking({{ $cidJs }}, {{ $tidJs }}, '{{ $lblJs }}')"
                           transform="translate({{ $c['x'] ?? 0 }}, {{ $c['y'] ?? 0 }}) rotate({{ $c['rotation'] ?? 0 }})">
                            <rect x="-24" y="-22" width="48" height="42" rx="7" fill="{{ $fill }}" stroke="#222222" stroke-width="2" />
                            <rect x="-26" y="-16" width="8" height="34" rx="4" fill="{{ $fill }}" stroke="#222222" stroke-width="1.8" />
                            <rect x="18" y="-16" width="8" height="34" rx="4" fill="{{ $fill }}" stroke="#222222" stroke-width="1.8" />
                            <rect x="-20" y="12" width="40" height="10" rx="4" fill="{{ $backFill }}" stroke="#222222" stroke-width="1.8" />
                            <ellipse cx="4" cy="7" rx="9" ry="5" fill="{{ $fill }}" stroke="#333333" stroke-width="1.4" />
                            @if(!empty($c['label']))
                                <text x="0" y="-1"
                                      text-anchor="middle"
                                      dominant-baseline="central"
                                      fill="{{ $textColor }}"
                                      font-size="14"
                                      font-weight="800"
                                      font-family="Tajawal, sans-serif">{{ $c['label'] }}</text>
                            @endif
                        </g>
                    @endforeach
                </svg>
            </div>

            {{-- Mobile View: 3 Tables Per Row, No Horizontal Scroll --}}
            <div class="mobile-map-view">
                <div class="mobile-stage-pill">{{ $stage['label'] ?? 'المسرح' }}</div>
                <div class="mobile-tables-grid">
                    @php
                        $sortedMobileTables = collect($tables)->sortBy(function ($t) {
                            $rowBucket = (int) round(((float) ($t['y'] ?? 0)) / 90);
                            $xDesc = 100000 - (int) round((float) ($t['x'] ?? 0));
                            return ($rowBucket * 1000000) + $xDesc;
                        })->values();
                    @endphp
                    @foreach($sortedMobileTables as $t)
                        @php
                            $tId = $t['table_id'] ?? null;
                            $tLabel = (string) ($t['label'] ?? '');
                            $tableChairs = collect($chairs)->filter(function ($c) use ($tId, $tLabel) {
                                if ($tId && isset($c['table_id']) && (int) $c['table_id'] === (int) $tId) {
                                    return true;
                                }
                                if ($tLabel !== '' && !empty($c['label']) && str_starts_with((string) $c['label'], $tLabel . '-')) {
                                    return true;
                                }
                                return false;
                            });
                        @endphp
                        <div class="mobile-table-card">
                            <div class="mobile-table-circle">{{ $tLabel }}</div>
                            <div class="mobile-chairs-row">
                                @foreach($tableChairs as $c)
                                    @php
                                        $st = $chairStatuses[$c['id']] ?? 'available';
                                        $fill = $st === 'mine' ? '#d4af37' : ($st === 'booked' ? '#e53935' : '#00c853');
                                        $backFill = $st === 'mine' ? '#b38b1d' : ($st === 'booked' ? '#c62828' : '#00a844');
                                        $textColor = $st === 'mine' ? '#000000' : '#ffffff';
                                        $cidJs = $c['chair_id'] ?? 'null';
                                        $tidJs = $c['table_id'] ?? 'null';
                                        $lblJs = addslashes((string) ($c['label'] ?? ''));
                                    @endphp
                                    <button type="button"
                                            class="mobile-chair-btn"
                                            wire:click="selectChairForBooking({{ $cidJs }}, {{ $tidJs }}, '{{ $lblJs }}')">
                                        <svg width="34" height="32" viewBox="-28 -25 56 50" xmlns="http://www.w3.org/2000/svg">
                                            <rect x="-24" y="-22" width="48" height="42" rx="7" fill="{{ $fill }}" stroke="#222222" stroke-width="2" />
                                            <rect x="-26" y="-16" width="8" height="34" rx="4" fill="{{ $fill }}" stroke="#222222" stroke-width="1.8" />
                                            <rect x="18" y="-16" width="8" height="34" rx="4" fill="{{ $fill }}" stroke="#222222" stroke-width="1.8" />
                                            <rect x="-20" y="12" width="40" height="10" rx="4" fill="{{ $backFill }}" stroke="#222222" stroke-width="1.8" />
                                            <ellipse cx="4" cy="7" rx="9" ry="5" fill="{{ $fill }}" stroke="#333333" stroke-width="1.4" />
                                            @if(!empty($c['label']))
                                                <text x="0" y="-1"
                                                      text-anchor="middle"
                                                      dominant-baseline="central"
                                                      fill="{{ $textColor }}"
                                                      font-size="14"
                                                      font-weight="800"
                                                      font-family="Tajawal, sans-serif">{{ $c['label'] }}</text>
                                            @endif
                                        </svg>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Booking Confirmation Modal --}}
        @if($showBookingModal)
            <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.82); backdrop-filter: blur(5px); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 16px;">
                <div class="reg-card" style="max-width: 420px;">
                    <h3 style="color: #d4af37; margin: 0 0 10px 0; font-size: 1.25rem; font-weight: 800; text-align: center;">
                        تأكيد حجز الكرسي ({{ $bookingChairLabel }})
                    </h3>
                    <div style="background: #0a0a0a; border: 1px solid #2a2a2a; border-radius: 12px; padding: 10px 12px; margin-bottom: 14px; font-size: 0.9rem; line-height: 1.7;">
                        <div><strong>الصالة:</strong> <span style="color: #d4af37;">{{ $activeSection }}</span></div>
                        <div><strong>الطاولة:</strong> <span style="color: #cca229;">{{ $bookingTableNumber ?: '-' }}</span> — <strong>الكرسي:</strong> <span style="color: #69f0ae;">{{ $bookingChairLabel }}</span></div>
                        <div><strong>الاسم:</strong> {{ $customerName }}</div>
                        <div><strong>الجوال:</strong> <span dir="ltr">{{ $customerPhone }}</span></div>
                        <div><strong>التاريخ:</strong> {{ $selectedDate }}</div>
                    </div>

                    @if($wantsPreOrder === null)
                        <div style="text-align: center; margin-bottom: 16px;">
                            <div style="color: #fff; font-weight: 800; font-size: 1.05rem; margin-bottom: 12px;">
                                هل تريد حجز الطلبات مسبقاً؟
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button type="button" wire:click="$set('wantsPreOrder', 'yes')" style="flex: 1; background: linear-gradient(135deg, #00c853, #00a844); color: #fff; border: none; border-radius: 10px; padding: 11px; font-family: inherit; font-weight: 800; cursor: pointer;">
                                    نعم، أريد إضافة طلبات
                                </button>
                                <button type="button" wire:click="$set('wantsPreOrder', 'no')" style="flex: 1; background: #2a2a2a; color: #fff; border: 1px solid #444; border-radius: 10px; padding: 11px; font-family: inherit; font-weight: 800; cursor: pointer;">
                                    لا، حجز الكرسي فقط
                                </button>
                            </div>
                        </div>
                        <button type="button" wire:click="closeBookingModal" style="width: 100%; background: transparent; color: #aaa; border: 1px solid #333; border-radius: 10px; padding: 9px; font-family: inherit; font-weight: 700; cursor: pointer;">
                            إلغاء
                        </button>
                    @elseif($wantsPreOrder === 'yes')
                        <div style="margin-bottom: 12px;">
                            <label style="display: block; color: #d4af37; font-size: 0.88rem; font-weight: 700; margin-bottom: 6px;">كم الوقت المتوقع للوصول؟ *</label>
                            <input type="text" wire:model="arrivalTime" class="reg-input" placeholder="مثال: خلال 30 دقيقة أو الساعة 10:30 مساءً">
                            @error('arrivalTime') <div style="color: #ef5350; font-size: 0.78rem; margin-top: 4px;">{{ $message }}</div> @enderror
                        </div>
                        <div style="margin-bottom: 12px;">
                            <label style="display: block; color: #d4af37; font-size: 0.88rem; font-weight: 700; margin-bottom: 6px;">اكتب طلباتك *</label>
                            <textarea wire:model="preOrderText" rows="3" class="reg-input" placeholder="مثال: 2 شيشة تفاحتين + 1 موهيتو..."></textarea>
                            @error('preOrderText') <div style="color: #ef5350; font-size: 0.78rem; margin-top: 4px;">{{ $message }}</div> @enderror
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <button type="button" wire:click="confirmBooking" class="reg-btn" style="flex: 2;">
                                إرسال الحجز والطلبات للاستقبال
                            </button>
                            <button type="button" wire:click="$set('wantsPreOrder', null)" style="flex: 1; background: #262626; color: #fff; border: 1px solid #444; border-radius: 10px; font-family: inherit; font-weight: 700; cursor: pointer;">
                                رجوع
                            </button>
                        </div>
                    @else
                        <div style="margin-bottom: 14px;">
                            <label style="display: block; color: #bbb; font-size: 0.85rem; margin-bottom: 5px;">ملاحظات إضافية (اختياري)</label>
                            <input type="text" wire:model="bookingNotes" class="reg-input" placeholder="مثال: توقيت الحضور...">
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <button type="button" wire:click="confirmBooking" class="reg-btn" style="flex: 2;">
                                تأكيد وإرسال الحجز للاستقبال
                            </button>
                            <button type="button" wire:click="$set('wantsPreOrder', null)" style="flex: 1; background: #262626; color: #fff; border: 1px solid #444; border-radius: 10px; font-family: inherit; font-weight: 700; cursor: pointer;">
                                رجوع
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    @endif
</div>
