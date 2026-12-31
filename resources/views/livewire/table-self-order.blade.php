<div class="max-w-2xl mx-auto px-4 py-6 pb-32" style="direction: rtl;">
    {{-- Header with Mars Logo & Locked Table Badge --}}
    <div class="bg-secondary/90 border border-primary/40 rounded-2xl p-4 mb-5 flex items-center justify-between shadow-xl">
        <div class="flex items-center gap-3">
            <img src="/images/mars-logo.png" alt="مارس لاونج" class="w-12 h-12 rounded-full border-2 border-primary object-cover">
            <div>
                <h1 class="text-lg font-extrabold text-primary m-0">مارس لاونج</h1>
                <p class="text-xs text-gray-400 m-0">الطلب الذاتي المباشر للمطبخ</p>
            </div>
        </div>
        @if(!$isStandalone && $table)
            <div class="bg-primary/20 border border-primary rounded-xl px-4 py-2 text-center">
                <div class="text-[11px] text-primary/80 font-bold">طاولتك الحالية</div>
                <div class="text-lg font-black text-white">طاولة {{ $table->number }}</div>
            </div>
        @endif
    </div>

    @if(!$isStandalone && $table && !$table->qr_enabled)
        <div class="bg-red-950/60 border border-red-500/50 rounded-2xl p-8 text-center">
            <i class="fa-solid fa-ban text-4xl text-red-400 mb-3"></i>
            <h2 class="text-xl font-bold text-white mb-2">الطلب الذاتي غير متاح لهذه الطاولة حالياً</h2>
            <p class="text-sm text-gray-300">يرجى التواصل مع موظف الخدمة لمساعدتك.</p>
        </div>
    @elseif($orderSubmitted)
        <div class="bg-secondary/90 border border-green-500/50 rounded-2xl p-8 text-center shadow-2xl">
            <div class="w-16 h-16 rounded-full bg-green-500/20 text-green-400 flex items-center justify-center mx-auto mb-4 text-3xl">
                <i class="fa-solid fa-check"></i>
            </div>
            <h2 class="text-2xl font-black text-white mb-2">تم إرسال طلبك بنجاح!</h2>
            <p class="text-gray-300 text-sm mb-6">
                {{ $submittedMessage ?: ($table ? "تم إرسال ({$submittedCount} صنف) إلى المطبخ المختص لطاولة رقم {$table->number}." : "تم إرسال ({$submittedCount} صنف) إلى المطبخ المختص بنجاح.") }}
            </p>
            <button wire:click="newOrder" class="bg-primary text-black font-extrabold px-6 py-3 rounded-xl shadow-lg">
                <i class="fa-solid fa-plus-circle ml-1"></i> إرسال طلب إضافي
            </button>
        </div>
    @else
        @if(session()->has('error'))
            <div class="bg-red-950/70 border border-red-500 text-red-200 px-4 py-3 rounded-xl mb-4 text-sm font-bold">
                {{ session('error') }}
            </div>
        @endif

        {{-- Chair & Guest Info Card --}}
        <div class="bg-secondary/85 border border-white/10 rounded-2xl p-4 mb-5">
            @if(!$isStandalone && $table)
            <div class="mb-3">
                <label class="block text-sm font-bold text-primary mb-2">
                    <i class="fa-solid fa-chair ml-1"></i> اختر رقم كرسيك على طاولة {{ $table->number }}:
                </label>
                <div class="flex items-stretch gap-2.5">
                    <div class="flex-1 grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <button type="button"
                                wire:click="$set('selectedChairId', '')"
                                class="py-2 px-2 rounded-xl text-xs font-bold border transition {{ $selectedChairId === '' ? 'bg-primary text-black border-primary' : 'bg-black/40 text-gray-300 border-white/10' }}">
                            للطاولة كاملة
                        </button>
                        @foreach($table->chairs as $chair)
                            <button type="button"
                                    wire:click="$set('selectedChairId', '{{ $chair->id }}')"
                                    class="py-2 px-2 rounded-xl text-xs font-bold border transition {{ (string)$selectedChairId === (string)$chair->id ? 'bg-primary text-black border-primary' : 'bg-black/40 text-gray-300 border-white/10' }}">
                                كرسي {{ $chair->number }}
                            </button>
                        @endforeach
                    </div>
                    <button type="button" wire:click="openCallModal"
                            class="w-20 sm:w-24 rounded-2xl font-black text-sm text-white flex flex-col items-center justify-center gap-1.5 shadow-xl shrink-0 py-4 px-2"
                            style="background: linear-gradient(180deg, #ef4444, #b91c1c); border: 1.5px solid rgba(255,255,255,0.25); min-height: 96px;">
                        <i class="fa-solid fa-bell fa-shake text-xl"></i>
                        <span>نداء</span>
                    </button>
                </div>
            </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-gray-300 mb-1">الاسم (اختياري)</label>
                <input type="text" wire:model="guestName" placeholder="اكتب اسمك ليصل مع الطلب..." class="w-full bg-black/50 border border-white/15 rounded-xl px-3 py-2 text-sm text-white focus:outline-none focus:border-primary">
            </div>
        </div>

        {{-- Animated Ads Box (Images / Video Slider) right below "Write Your Name" --}}
        @if(!empty($animatedAds))
            <div wire:ignore
                 x-data="{
                    active: 0,
                    total: {{ count($animatedAds) }},
                    timer: null,
                    init() {
                        if (this.total > 1) {
                            this.timer = setInterval(() => {
                                this.active = (this.active + 1) % this.total;
                            }, 4500);
                        }
                    }
                 }"
                 class="mb-4 rounded-2xl overflow-hidden border border-primary/50 shadow-xl bg-black/80 relative">
                <div class="relative w-full h-52 sm:h-64 overflow-hidden bg-black">
                    @foreach($animatedAds as $idx => $ad)
                        <div x-show="active === {{ $idx }}"
                             x-transition:enter="transition ease-out duration-500"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             class="absolute inset-0 w-full h-full flex items-center justify-center bg-black">
                            @if(!empty($ad['link']))
                                <a href="{{ $ad['link'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center w-full h-full relative group">
                                    @if(($ad['type'] ?? 'image') === 'video')
                                        <video src="{{ route('file.serve', ['path' => $ad['path']]) }}"
                                               autoplay muted loop playsinline
                                               class="w-full h-full object-contain"></video>
                                    @else
                                        <img src="{{ route('file.serve', ['path' => $ad['path']]) }}"
                                             alt="إعلان متحرك"
                                             class="w-full h-full object-contain">
                                    @endif
                                    <span class="absolute top-2 right-2 px-2.5 py-1 rounded-full bg-black/70 border border-primary/50 text-[11px] font-bold text-primary flex items-center gap-1">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i> اضغط للفتح
                                    </span>
                                </a>
                            @else
                                @if(($ad['type'] ?? 'image') === 'video')
                                    <video src="{{ route('file.serve', ['path' => $ad['path']]) }}"
                                           autoplay muted loop playsinline
                                           class="w-full h-full object-contain"></video>
                                @else
                                    <img src="{{ route('file.serve', ['path' => $ad['path']]) }}"
                                         alt="إعلان متحرك"
                                         class="w-full h-full object-contain">
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
                @if(count($animatedAds) > 1)
                    <div class="absolute bottom-2 left-1/2 -translate-x-1/2 flex gap-1.5 bg-black/60 px-2.5 py-1 rounded-full">
                        @foreach($animatedAds as $idx => $ad)
                            <button type="button" @click="active = {{ $idx }}"
                                    :class="active === {{ $idx }} ? 'bg-[#d4af37] w-4' : 'bg-white/40 w-1.5'"
                                    class="h-1.5 rounded-full transition-all duration-300"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        {{-- Static Table/Global Ad Box --}}
        @if(!empty($adImage))
            <div class="mb-4 rounded-2xl overflow-hidden border border-primary/45 shadow-xl bg-secondary/80">
                <img src="{{ route('file.serve', ['path' => $adImage]) }}" alt="إعلان مارس لاونج" class="w-full max-h-56 object-cover block">
            </div>
        @endif

        {{-- Upcoming Events Auto-Rotating Carousel (every 5 seconds) --}}
        @if(!empty($upcomingEvents))
            <div wire:ignore
                 x-data="{
                    active: 0,
                    events: @js($upcomingEvents),
                    init() {
                        if (this.events.length > 1) {
                            setInterval(() => {
                                this.active = (this.active + 1) % this.events.length;
                            }, 5000);
                        }
                    },
                    nextEvent() {
                        if (this.events.length > 1) {
                            this.active = (this.active + 1) % this.events.length;
                        }
                    }
                 }"
                 class="mb-5 rounded-2xl overflow-hidden border border-primary/55 shadow-xl bg-secondary/80">
                <div class="relative w-full h-56 sm:h-64 bg-black/70 overflow-hidden">
                    <template x-for="(ev, idx) in events" :key="ev.id || idx">
                        <div x-show="active === idx"
                             x-transition:enter="transition ease-out duration-500"
                             x-transition:enter-start="opacity-0"
                             x-transition:enter-end="opacity-100"
                             class="absolute inset-0 w-full h-full">
                            <img :src="'/file-serve/' + ev.image" :alt="ev.title" class="w-full h-full object-cover block">
                            <div class="absolute bottom-0 inset-x-0 bg-gradient-to-t from-black/90 via-black/50 to-transparent p-3 flex items-center justify-between gap-2">
                                <div>
                                    <div class="text-sm font-black text-primary" x-text="ev.title"></div>
                                    <div class="text-xs text-gray-200" x-show="ev.date" x-text="ev.date"></div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-black/70 border border-primary/40 text-xs font-bold text-primary"
                                      x-text="(active + 1) + ' / ' + events.length"></span>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="p-2.5 bg-black/60 border-t border-white/10 space-y-2">
                    <button type="button" @click="nextEvent()" class="w-full py-2.5 px-4 rounded-xl font-black text-sm text-black flex items-center justify-center gap-2 shadow-md" style="background: linear-gradient(135deg, #d4af37, #b38b1d);">
                        <i class="fa-solid fa-calendar-days"></i>
                        <span>الحفلات القادمة — الحفلة التالية (<span x-text="active + 1"></span>/<span x-text="events.length"></span>)</span>
                    </button>
                    <button type="button" @click="$wire.openEventBookingModal(events[active]?.title || 'حفلة قادمة', events[active]?.date || '')" class="w-full py-2.5 px-4 rounded-xl font-black text-sm text-white flex items-center justify-center gap-2 border border-emerald-400/50 shadow-md" style="background: linear-gradient(135deg, #10b981, #059669);">
                        <i class="fa-solid fa-ticket"></i>
                        <span>حجز الحفلة</span>
                    </button>
                </div>
            </div>
        @endif

        {{-- Search --}}
        <div class="mb-4">
            <input type="text" wire:model.live.debounce.250ms="search" placeholder="ابحث عن الصنف (معسل، عصير، مشروب...)" class="w-full bg-secondary border border-white/15 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-primary">
        </div>

        @if(!$selectedCategory && empty(trim($search)))
            {{-- Step 1: Square Category Grid (same as OrderStaffBoard) --}}
            <div class="mb-4">
                <div class="text-sm font-bold text-primary mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-layer-group"></i> اختر التصنيف
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($grouped as $cat => $items)
                        @php
                            $displayCatName = in_array($cat, ['معسل', 'الشيش', 'الشيشة']) ? 'الشيشة' : $cat;
                            $catIcon = match($cat) {
                                'الشيشة', 'معسل', 'الشيش' => 'fa-solid fa-wind',
                                'رؤوس الشيشة', 'رأس شيشة' => 'fa-solid fa-fire-burner',
                                'طبقات إضافية' => 'fa-solid fa-layer-group',
                                'مشروبات' => 'fa-solid fa-mug-hot',
                                'مستلزمات' => 'fa-solid fa-screwdriver-wrench',
                                default => 'fa-solid fa-cube',
                            };
                            $catBg = match($cat) {
                                'الشيشة', 'معسل', 'الشيش' => 'linear-gradient(135deg, rgba(212,175,55,0.18), rgba(212,175,55,0.05))',
                                'رؤوس الشيشة', 'رأس شيشة' => 'linear-gradient(135deg, rgba(255,152,0,0.18), rgba(255,152,0,0.05))',
                                'طبقات إضافية' => 'linear-gradient(135deg, rgba(233,30,99,0.18), rgba(233,30,99,0.05))',
                                'مشروبات' => 'linear-gradient(135deg, rgba(33,150,243,0.18), rgba(33,150,243,0.05))',
                                'مستلزمات' => 'linear-gradient(135deg, rgba(156,39,176,0.18), rgba(156,39,176,0.05))',
                                default => 'linear-gradient(135deg, rgba(158,158,158,0.18), rgba(158,158,158,0.05))',
                            };
                            $catBorder = match($cat) {
                                'الشيشة', 'معسل', 'الشيش' => '#d4af37',
                                'رؤوس الشيشة', 'رأس شيشة' => '#FF9800',
                                'طبقات إضافية' => '#E91E63',
                                'مشروبات' => '#2196F3',
                                'مستلزمات' => '#9C27B0',
                                default => '#555555',
                            };
                        @endphp
                        <button type="button"
                                wire:click="selectCategory({{ json_encode($cat) }})"
                                style="padding: 0.85rem 1rem; border-radius: 16px; font-weight: 800; width: 100%; display: flex; flex-direction: row; align-items: center; justify-content: space-between; gap: 14px; text-align: right; min-height: 102px; background: {{ $catBg }}; border: 1.5px solid {{ $catBorder }}; color: #fff; cursor: pointer; transition: transform 0.2s;">
                            <div style="display: flex; align-items: center; gap: 14px; min-width: 0; flex: 1;">
                                @if(!empty($categoryImages[$cat]))
                                    <img src="{{ route('file.serve', ['path' => $categoryImages[$cat]]) }}" alt="{{ $displayCatName }}" style="width: 82px; height: 82px; border-radius: 14px; object-fit: cover; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); flex-shrink: 0;">
                                @else
                                    <div style="width: 82px; height: 82px; border-radius: 14px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="{{ $catIcon }}" style="font-size: 2rem; color: {{ $catBorder }};"></i>
                                    </div>
                                @endif
                                <div style="display: flex; flex-direction: column; gap: 4px; min-width: 0;">
                                    <span style="font-size: 1.08rem; font-weight: 900; line-height: 1.3; color: #fff;">{{ $displayCatName }}</span>
                                    <span style="font-size: 0.8rem; color: #d4af37; font-weight: 700;">{{ $items->count() }} صنف</span>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-left" style="color: {{ $catBorder }}; font-size: 1rem; flex-shrink: 0;"></i>
                        </button>
                    @endforeach
                </div>
            </div>
        @else
            {{-- Step 2: Square Products Grid (same as OrderStaffBoard) --}}
            <div class="flex items-center justify-between mb-3 gap-2">
                @if($selectedCategory)
                    <button type="button" wire:click="backToCategories" style="background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; border: none; padding: 7px 14px; border-radius: 10px; font-size: 0.82rem; font-weight: 900; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 12px rgba(212,175,55,0.35); cursor: pointer;">
                        <i class="fa-solid fa-arrow-right"></i> رجوع للتصنيفات
                    </button>
                @endif
                <div class="text-sm font-bold text-primary flex items-center gap-2">
                    <i class="fa-solid fa-box-open"></i>
                    <span>{{ $selectedCategory ? (in_array($selectedCategory, ['معسل', 'الشيش', 'الشيشة']) ? 'الشيشة' : $selectedCategory) : 'نتائج البحث' }}</span>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(135px, 1fr)); gap: 10px;">
                @forelse($products as $product)
                    @php
                        $qty = collect($cart)->where('id', $product->id)->sum('quantity');
                    @endphp
                    <div wire:key="ts-prod-{{ $product->id }}"
                         style="background: {{ $qty > 0 ? 'rgba(212,175,55,0.14)' : 'rgba(26,26,30,0.92)' }}; border: 1.5px solid {{ $qty > 0 ? '#d4af37' : 'rgba(255,255,255,0.1)' }}; border-radius: 14px; padding: 10px 8px; display: flex; flex-direction: column; align-items: center; justify-content: space-between; text-align: center; gap: 6px; min-height: 135px;">
                        <button type="button" wire:click="addToCart({{ $product->id }})" style="background: none; border: none; color: inherit; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 6px; width: 100%; padding: 0;">
                            @if($product->image)
                                <img src="{{ route('file.serve', ['path' => $product->image]) }}" style="width: 72px; height: 72px; border-radius: 12px; object-fit: contain; background: rgba(255,255,255,0.06); padding: 3px;">
                            @else
                                <div style="width: 72px; height: 72px; border-radius: 12px; background: rgba(255,255,255,0.06); display: flex; align-items: center; justify-content: center;">
                                    <i class="fa-solid fa-cube" style="color: #d4af37; font-size: 1.45rem;"></i>
                                </div>
                            @endif
                            <div style="font-weight: 800; font-size: 0.85rem; color: #fff; line-height: 1.25;">{{ $product->name }}</div>
                            @if($product->price > 0)
                                <div style="font-size: 0.74rem; color: #81c784; font-weight: 800;">{{ number_format($product->price, 0) }} ر.س</div>
                            @endif
                        </button>

                        @if($qty > 0)
                            <div style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 2px;">
                                <button type="button" wire:click="decrementCart({{ $product->id }})" style="width: 26px; height: 26px; border-radius: 50%; background: rgba(244,67,54,0.2); color: #ef5350; border: 1px solid rgba(244,67,54,0.5); font-weight: 900; cursor: pointer;">-</button>
                                <span style="font-weight: 900; color: #fff; font-size: 0.88rem;">{{ $qty }}</span>
                                <button type="button" wire:click="addToCart({{ $product->id }})" style="width: 26px; height: 26px; border-radius: 50%; background: #d4af37; color: #000; border: none; font-weight: 900; cursor: pointer;">+</button>
                            </div>
                        @endif
                    </div>
                @empty
                    <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #888; font-size: 0.9rem;">
                        لا توجد أصناف مطابقة للبحث.
                    </div>
                @endforelse
            </div>
        @endif

        {{-- Sticky Submit Bar --}}
        @if($cartTotalQty > 0)
            <div class="fixed bottom-4 left-4 right-4 max-w-2xl mx-auto z-50">
                <button type="button" wire:click="openTicketPrompt" class="w-full bg-gradient-to-r from-primary to-yellow-600 text-black font-black py-3.5 px-5 rounded-2xl shadow-2xl flex items-center justify-between">
                    <span><i class="fa-solid fa-paper-plane ml-2"></i> إرسال الطلب للمطبخ ({{ $cartTotalQty }})</span>
                    <span>{{ number_format($cartTotalPrice, 2) }} ر.س</span>
                </button>
            </div>
        @endif

        {{-- Ticket Confirmation Popup Modal --}}
        @if($showTicketPrompt)
            <div class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
                <div class="bg-[#18181c] border border-primary/60 rounded-2xl w-full max-w-md p-5 shadow-2xl text-right">
                    <div class="flex items-center justify-between mb-4 border-b border-white/10 pb-3">
                        <h3 class="text-lg font-black text-primary m-0">
                            <i class="fa-solid fa-ticket ml-1"></i> هل لديك تذكرة؟
                        </h3>
                        <button type="button" wire:click="$set('showTicketPrompt', false)" class="text-gray-400 text-2xl leading-none">&times;</button>
                    </div>

                    @if($hasTicketChoice === null)
                        <p class="text-sm text-gray-300 mb-4">
                            يرجى تحديد ما إذا كانت لديك تذكرة صالحة لطلباتك ({{ $cartTotalQty }} طلب):
                        </p>
                        <div class="grid grid-cols-1 gap-3">
                            <button type="button" wire:click="$set('hasTicketChoice', 'yes')" class="w-full py-3 rounded-xl bg-primary text-black font-black text-sm">
                                <i class="fa-solid fa-ticket ml-1"></i> نعم، لدي تذكرة
                            </button>
                            <button type="button" wire:click="$set('hasTicketChoice', 'no')" class="w-full py-3 rounded-xl bg-white/10 border border-white/20 text-white font-bold text-sm">
                                <i class="fa-solid fa-user-clock ml-1"></i> ليس لدي تذكرة
                            </button>
                        </div>
                    @elseif($hasTicketChoice === 'yes')
                        <div class="space-y-3">
                            <label class="block text-sm font-bold text-gray-200">أدخل رمز التذكرة:</label>
                            <input type="text" wire:model="ticketBarcode" dir="ltr" placeholder="TK-XXXXXXXX" class="w-full bg-black/50 border border-primary/50 rounded-xl px-4 py-2.5 text-white text-center font-bold focus:outline-none">
                            @if($ticketError)
                                <div class="text-xs text-red-400 font-bold bg-red-950/60 border border-red-500/40 rounded-lg p-2">
                                    {{ $ticketError }}
                                </div>
                            @endif
                            <p class="text-[11px] text-gray-400">
                                سيُرسل للمطبخ عدد الطلبات المسموح بها في رصيد تذكرتك فقط (مثلاً: تذكرة طلبين = طلبين، تذكرة طلب واحد = طلب واحد).
                            </p>
                            <div class="flex gap-2 pt-2">
                                <button type="button" wire:click="$set('hasTicketChoice', null)" class="px-4 py-2.5 rounded-xl bg-white/10 text-gray-300 text-xs font-bold">رجوع</button>
                                <button type="button" wire:click="submitWithTicket" class="flex-1 py-2.5 rounded-xl bg-primary text-black font-black text-sm">
                                    تأكيد وإرسال بالتذكرة
                                </button>
                            </div>
                        </div>
                    @elseif($hasTicketChoice === 'no')
                        <div class="space-y-3 text-center py-1">
                            <p class="text-sm text-gray-300 mb-3">اختر صفتك لإكمال الطلب:</p>
                            <div class="grid grid-cols-1 gap-3">
                                <button type="button" wire:click="$set('hasTicketChoice', 'subscriber'); $set('ticketError', '')"
                                        class="w-full py-3.5 px-4 rounded-xl font-black text-sm text-black flex items-center justify-center gap-2 shadow-lg"
                                        style="background: linear-gradient(135deg, #d4af37, #b38b1d);">
                                    <i class="fa-solid fa-crown text-base"></i>
                                    <span>دخول المشتركين</span>
                                </button>
                                <button type="button" wire:click="$set('hasTicketChoice', 'guest'); $set('ticketError', '')"
                                        class="w-full py-3.5 px-4 rounded-xl font-black text-sm text-white flex items-center justify-center gap-2 border border-emerald-400/50 shadow-lg"
                                        style="background: linear-gradient(135deg, #10b981, #059669);">
                                    <i class="fa-solid fa-user-check text-base"></i>
                                    <span>دخول الضيوف</span>
                                </button>
                                <button type="button" wire:click="openCallModal"
                                        class="w-full py-3.5 px-4 rounded-xl font-black text-sm text-white flex items-center justify-center gap-2 border border-red-400/50 shadow-lg"
                                        style="background: linear-gradient(135deg, #ef4444, #b91c1c);">
                                    <i class="fa-solid fa-bell text-base"></i>
                                    <span>نداء</span>
                                </button>
                            </div>
                            <button type="button" wire:click="$set('hasTicketChoice', null)" class="w-full mt-2 py-2 rounded-xl bg-white/10 text-gray-300 text-xs font-bold">
                                رجوع
                            </button>
                        </div>
                    @elseif($hasTicketChoice === 'subscriber')
                        <div class="space-y-3">
                            <label class="block text-sm font-bold text-primary">أدخل رقم جوالك المسجل في الاشتراك:</label>
                            <input type="tel" wire:model="subscriptionPhoneInput" dir="ltr" placeholder="05XXXXXXXX" class="w-full bg-black/50 border border-primary/50 rounded-xl px-4 py-2.5 text-white text-center font-bold focus:outline-none">
                            @if($ticketError)
                                <div class="text-xs text-red-400 font-bold bg-red-950/60 border border-red-500/40 rounded-lg p-2">
                                    {{ $ticketError }}
                                </div>
                            @endif
                            <p class="text-[11px] text-gray-400">
                                سيتم التحقق من رقم جوالك وصلاحية باقتك وعدد الطلبات المسموح بها اليوم تلقائياً.
                            </p>
                            <div class="flex gap-2 pt-2">
                                <button type="button" wire:click="$set('hasTicketChoice', 'no'); $set('ticketError', '')" class="px-4 py-2.5 rounded-xl bg-white/10 text-gray-300 text-xs font-bold">رجوع</button>
                                <button type="button" wire:click="submitWithSubscription" class="flex-1 py-2.5 rounded-xl bg-primary text-black font-black text-sm">
                                    تأكيد وإرسال بالاشتراك
                                </button>
                            </div>
                        </div>
                    @elseif($hasTicketChoice === 'guest')
                        <div class="space-y-3">
                            <label class="block text-sm font-bold text-emerald-300">اكتب اسمك (سيُرسل للمدير والاستقبال للموافقة):</label>
                            <input type="text" wire:model="guestApprovalName" placeholder="اكتب اسمك الكامل..." class="w-full bg-black/50 border border-emerald-400/50 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-emerald-400">
                            @if($ticketError)
                                <div class="text-xs text-red-400 font-bold bg-red-950/60 border border-red-500/40 rounded-lg p-2">
                                    {{ $ticketError }}
                                </div>
                            @endif
                            <p class="text-[11px] text-amber-300 bg-amber-950/40 border border-amber-500/30 rounded-lg p-2">
                                سيصل طلبك للمدير والاستقبال، وبمجرد الموافقة سيتم تحضيره في المطبخ فوراً.
                            </p>
                            <div class="flex gap-2 pt-2">
                                <button type="button" wire:click="$set('hasTicketChoice', 'no'); $set('ticketError', '')" class="px-4 py-2.5 rounded-xl bg-white/10 text-gray-300 text-xs font-bold">رجوع</button>
                                <button type="button" wire:click="submitAsGuestForApproval" class="flex-1 py-2.5 rounded-xl bg-emerald-500 text-white font-black text-sm">
                                    إرسال للموافقة
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
        {{-- Service Call (نداء) Modal --}}
        @if($showCallModal)
            <div class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[120] flex items-center justify-center p-4">
                <div class="bg-[#18181c] border border-red-500/60 rounded-2xl w-full max-w-md p-5 shadow-2xl text-right">
                    <div class="flex items-center justify-between mb-4 border-b border-white/10 pb-3">
                        <h3 class="text-lg font-black text-red-400 m-0">
                            <i class="fa-solid fa-bell ml-1"></i> {{ $table ? "نداء خدمة — طاولة {$table->number}" : "نداء خدمة" }}
                        </h3>
                        <button type="button" wire:click="$set('showCallModal', false)" class="text-gray-400 text-2xl leading-none">&times;</button>
                    </div>

                    @if($callSuccessMsg)
                        <div class="text-center py-4 space-y-4">
                            <div class="w-14 h-14 mx-auto rounded-full bg-emerald-500/20 border border-emerald-400/50 flex items-center justify-center text-emerald-400 text-2xl">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <p class="text-sm font-bold text-emerald-300">{{ $callSuccessMsg }}</p>
                            <button type="button" wire:click="$set('showCallModal', false)" class="w-full py-2.5 rounded-xl bg-primary text-black font-black text-sm">
                                إغلاق
                            </button>
                        </div>
                    @else
                        <div class="space-y-3">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" wire:click="$set('callMessage', 'نرجو إرسال ويتر للطاولة')" class="px-2.5 py-1.5 rounded-lg bg-white/10 text-xs font-bold text-gray-200 border border-white/15">طلب ويتر</button>
                                <button type="button" wire:click="$set('callMessage', 'نرجو إحضار فحم إضافي')" class="px-2.5 py-1.5 rounded-lg bg-white/10 text-xs font-bold text-gray-200 border border-white/15">فحم إضافي</button>
                                <button type="button" wire:click="$set('callMessage', 'نرجو إحضار الفاتورة')" class="px-2.5 py-1.5 rounded-lg bg-white/10 text-xs font-bold text-gray-200 border border-white/15">طلب الفاتورة</button>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-300 mb-1">اكتب طلبك أو سبب النداء *</label>
                                <textarea wire:model="callMessage" rows="3" placeholder="مثال: نحتاج ويتر، فحم، ماء..." class="w-full bg-black/50 border border-white/20 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-red-400"></textarea>
                                @error('callMessage') <span class="text-xs text-red-400 font-bold">{{ $message }}</span> @enderror
                            </div>
                            <div class="flex gap-2 pt-2">
                                <button type="button" wire:click="$set('showCallModal', false)" class="px-4 py-2.5 rounded-xl bg-white/10 text-gray-300 text-xs font-bold">إلغاء</button>
                                <button type="button" wire:click="submitTableCall" class="flex-1 py-2.5 rounded-xl text-white font-black text-sm" style="background: linear-gradient(135deg, #ef4444, #b91c1c);">
                                    <i class="fa-solid fa-paper-plane ml-1"></i> إرسال النداء الآن
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Event Booking Multi-Step Modal --}}
        @if($showEventBookingModal)
            <div class="fixed inset-0 bg-black/85 backdrop-blur-sm z-[110] flex items-center justify-center p-3 sm:p-4">
                <div class="bg-[#18181c] border border-primary/60 rounded-2xl w-full {{ in_array($bookingStep, [2, 4], true) ? 'max-w-3xl' : 'max-w-md' }} p-4 sm:p-5 shadow-2xl text-right max-h-[92vh] overflow-y-auto">
                    <div class="flex items-center justify-between mb-3 border-b border-white/10 pb-3">
                        <h3 class="text-base sm:text-lg font-black text-primary m-0">
                            <i class="fa-solid fa-calendar-check ml-1"></i>
                            @if($bookingStep === 1)
                                حجز حفلة — بياناتك
                            @elseif($bookingStep === 2)
                                اختر الطاولة والكرسي ({{ $bookMapSection }})
                            @elseif($bookingStep === 4)
                                اختر طلباتك من المنيو
                            @else
                                طلبك والوقت المتوقع للوصول
                            @endif
                        </h3>
                        <button type="button" wire:click="$set('showEventBookingModal', false)" class="text-gray-400 text-2xl leading-none">&times;</button>
                    </div>

                    @if($bookingSuccessMsg)
                        <div class="text-center py-4 space-y-4">
                            <div class="w-14 h-14 mx-auto rounded-full bg-emerald-500/20 border border-emerald-400/50 flex items-center justify-center text-emerald-400 text-2xl">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <p class="text-sm font-bold text-emerald-300">{{ $bookingSuccessMsg }}</p>
                            <button type="button" wire:click="$set('showEventBookingModal', false)" class="w-full py-2.5 rounded-xl bg-primary text-black font-black text-sm">
                                إغلاق
                            </button>
                        </div>
                    @elseif($bookingStep === 1)
                        <div class="space-y-3">
                            <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                                <div class="font-black text-primary">{{ $bookEventTitle }}</div>
                                @if($bookEventDate)
                                    <div class="text-gray-300 mt-0.5">التاريخ: {{ $bookEventDate }}</div>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-300 mb-1">الاسم الكامل *</label>
                                <input type="text" wire:model.live.debounce.250ms="bookCustomerName" placeholder="اكتب اسمك للبحث أو التسجيل..." class="w-full bg-black/50 border border-white/20 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-primary">
                                @error('bookCustomerName') <span class="text-xs text-red-400">{{ $message }}</span> @enderror

                                @if(!empty($foundBookingCustomers))
                                    <div class="mt-1.5 bg-black/80 border border-primary/40 rounded-xl overflow-hidden divide-y divide-white/10 max-h-40 overflow-y-auto">
                                        @foreach($foundBookingCustomers as $fc)
                                            <button type="button" wire:click="selectBookingCustomer({{ $fc['id'] }})" class="w-full text-right px-3 py-2 hover:bg-primary/20 flex items-center justify-between text-xs transition">
                                                <span class="font-bold text-white">{{ $fc['name'] }}</span>
                                                <span class="text-primary font-mono" dir="ltr">{{ $fc['phone'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-300 mb-1">رقم الجوال *</label>
                                <input type="tel" wire:model="bookCustomerPhone" dir="ltr" placeholder="05XXXXXXXX" class="w-full bg-black/50 border border-white/20 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-primary">
                                @error('bookCustomerPhone') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-300 mb-1">عدد الأشخاص *</label>
                                <input type="number" min="1" max="50" wire:model="bookGuestsCount" class="w-full bg-black/50 border border-white/20 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-primary">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-300 mb-1">ملاحظات (اختياري)</label>
                                <input type="text" wire:model="bookNotes" placeholder="مثال: طاولة قريبة من المسرح..." class="w-full bg-black/50 border border-white/20 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-primary">
                            </div>

                            <div class="flex gap-2 pt-2">
                                <button type="button" wire:click="$set('showEventBookingModal', false)" class="px-4 py-2.5 rounded-xl bg-white/10 text-gray-300 text-xs font-bold">إلغاء</button>
                                <button type="button" wire:click="proceedToBookingMap" class="flex-1 py-2.5 rounded-xl bg-primary text-black font-black text-sm">
                                    التالي <i class="fa-solid fa-arrow-left mr-1"></i>
                                </button>
                            </div>
                        </div>
                    @elseif($bookingStep === 2)
                        <div class="space-y-3">
                            {{-- Section Tabs --}}
                            <div class="flex flex-wrap gap-1.5 pb-2 border-b border-white/10">
                                @foreach($bookMapSections as $bSec)
                                    <button type="button" wire:click="switchBookingMapSection('{{ addslashes($bSec) }}')"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $bookMapSection === $bSec ? 'bg-primary text-black' : 'bg-white/10 text-gray-300' }}">
                                        {{ $bSec }}
                                    </button>
                                @endforeach
                            </div>

                            <div class="flex items-center justify-between text-xs text-gray-300">
                                <span>اضغط على الكرسي الأخضر أو الطاولة لاختيار مكانك:</span>
                                <span>
                                    <span class="text-emerald-400">● متاح</span> &nbsp;|&nbsp;
                                    <span class="text-amber-400">● محجوز</span> &nbsp;|&nbsp;
                                    <span class="text-red-400">● مشغول</span>
                                </span>
                            </div>

                            @if($bookMapLayout)
                                @php
                                    $bmCw = $bookMapLayout['canvas']['width'] ?? 1800;
                                    $bmCh = $bookMapLayout['canvas']['height'] ?? 1650;
                                    $bmStage = $bookMapLayout['stage'] ?? ['label' => 'المسرح', 'x' => 450, 'y' => 110, 'width' => 900, 'height' => 110, 'rotation' => 0];
                                    $bmTables = $bookMapLayout['tables'] ?? [];
                                    $bmChairs = $bookMapLayout['chairs'] ?? [];
                                    $bmLines = $bookMapLayout['lines'] ?? [];
                                    $bmShapes = $bookMapLayout['shapes'] ?? [];

                                    $minX = 1800; $maxX = 0; $minY = 1650; $maxY = 0;
                                    $bmStageVisible = empty($bmStage['hidden']);
                                    $stW = (float)($bmStage['width'] ?? 900);
                                    $stH = (float)($bmStage['height'] ?? 110);
                                    $stX = (float)($bmStage['x'] ?? 450);
                                    $stY = (float)($bmStage['y'] ?? 110);
                                    if ($bmStageVisible) {
                                        $minX = min($minX, $stX - 20); $maxX = max($maxX, $stX + $stW + 20);
                                        $minY = min($minY, $stY - 20); $maxY = max($maxY, $stY + $stH + 20);
                                    }
                                    foreach ($bmLines as $ln) {
                                        $minX = min($minX, (float)($ln['x1'] ?? 0) - 15, (float)($ln['x2'] ?? 0) - 15);
                                        $maxX = max($maxX, (float)($ln['x1'] ?? 0) + 15, (float)($ln['x2'] ?? 0) + 15);
                                        $minY = min($minY, (float)($ln['y1'] ?? 0) - 15, (float)($ln['y2'] ?? 0) - 15);
                                        $maxY = max($maxY, (float)($ln['y1'] ?? 0) + 15, (float)($ln['y2'] ?? 0) + 15);
                                    }
                                    foreach ($bmShapes as $sh) {
                                        $sx = (float)($sh['x'] ?? 900); $sy = (float)($sh['y'] ?? 450);
                                        $swHalf = ((float)($sh['width'] ?? 90)) / 2 + 20;
                                        $shHalf = ((float)($sh['height'] ?? 90)) / 2 + 20;
                                        $minX = min($minX, $sx - $swHalf); $maxX = max($maxX, $sx + $swHalf);
                                        $minY = min($minY, $sy - $shHalf); $maxY = max($maxY, $sy + $shHalf);
                                    }
                                    foreach ($bmTables as $t) {
                                        $tx = (float)($t['x'] ?? 0); $ty = (float)($t['y'] ?? 0);
                                        $minX = min($minX, $tx - 60); $maxX = max($maxX, $tx + 60);
                                        $minY = min($minY, $ty - 60); $maxY = max($maxY, $ty + 60);
                                    }
                                    foreach ($bmChairs as $c) {
                                        $cx = (float)($c['x'] ?? 0); $cy = (float)($c['y'] ?? 0);
                                        $minX = min($minX, $cx - 48); $maxX = max($maxX, $cx + 48);
                                        $minY = min($minY, $cy - 48); $maxY = max($maxY, $cy + 48);
                                    }
                                    if ($minX >= $maxX) { $minX = 0; $maxX = $bmCw; }
                                    if ($minY >= $maxY) { $minY = 80; $maxY = $bmCh; }
                                    $vbW = max(400, round($maxX - $minX));
                                    $vbH = max(350, round($maxY - $minY));
                                @endphp
                                <div class="w-full rounded-xl overflow-hidden border border-white/10 bg-[#0b0b0b]">
                                    <svg viewBox="{{ round($minX) }} {{ round($minY) }} {{ $vbW }} {{ $vbH }}" style="width: 100%; max-width: 100%; height: auto; display: block; background: #0b0b0b;" xmlns="http://www.w3.org/2000/svg">
                                        @foreach($bmLines as $bln)
                                            <line x1="{{ $bln['x1'] ?? 0 }}" y1="{{ $bln['y1'] ?? 0 }}" x2="{{ $bln['x2'] ?? 0 }}" y2="{{ $bln['y2'] ?? 0 }}" stroke="{{ $bln['color'] ?? '#d4af37' }}" stroke-width="{{ $bln['width'] ?? 2 }}" stroke-linecap="round" />
                                        @endforeach
                                        @foreach($bmShapes as $bsh)
                                            @php
                                                $bshW = (float)($bsh['width'] ?? 90); $bshH = (float)($bsh['height'] ?? 90);
                                            @endphp
                                            <g transform="translate({{ $bsh['x'] ?? 900 }}, {{ $bsh['y'] ?? 450 }}) rotate({{ $bsh['rotation'] ?? 0 }})">
                                                @if(($bsh['type'] ?? 'circle') === 'circle')
                                                    <circle cx="0" cy="0" r="{{ max(20, min($bshW, $bshH) / 2) }}" fill="#ffffff" stroke="#222222" stroke-width="2" />
                                                @else
                                                    <rect x="{{ -$bshW / 2 }}" y="{{ -$bshH / 2 }}" width="{{ $bshW }}" height="{{ $bshH }}" rx="8" fill="#ffffff" stroke="#222222" stroke-width="2" />
                                                @endif
                                                @if(!empty($bsh['label']))
                                                    <text x="0" y="0" text-anchor="middle" dominant-baseline="central" fill="#111111" font-size="{{ max(8, min(96, round(min($bshH * 0.42, ($bshW * 0.85) / (max(1, mb_strlen($bsh['label'])) * 0.62))))) }}" font-weight="800" font-family="Tajawal, sans-serif">{{ $bsh['label'] }}</text>
                                                @endif
                                            </g>
                                        @endforeach
                                        @if($bmStageVisible)
                                            <g transform="translate({{ $stX + ($stW / 2) }}, {{ $stY + ($stH / 2) }}) rotate({{ $bmStage['rotation'] ?? 0 }})">
                                                <rect x="{{ -$stW / 2 }}" y="{{ -$stH / 2 }}" width="{{ $stW }}" height="{{ $stH }}" rx="{{ min($stW, $stH) / 2 }}" fill="#ff6a00" />
                                                <text x="0" y="0" text-anchor="middle" dominant-baseline="central" fill="#ffffff" font-size="{{ max(18, min(46, round($stH * 0.34))) }}" font-weight="800" font-family="Tajawal, sans-serif">{{ $bmStage['label'] ?? 'المسرح' }}</text>
                                            </g>
                                        @endif
                                        @foreach($bmTables as $bmt)
                                            @php
                                                $bmtSt = $bookMapTableStatuses[$bmt['id']] ?? 'available';
                                                $bmtFill = $bmtSt === 'ordered' ? '#b71c1c' : ($bmtSt === 'booked' ? '#ff9800' : '#cca229');
                                                $bmtAvail = $bmtSt === 'available';
                                            @endphp
                                            <g style="cursor: {{ $bmtAvail ? 'pointer' : 'not-allowed' }};"
                                               @if($bmtAvail) wire:click="selectBookingMapTable({{ $bmt['table_id'] ?? 'null' }}, '{{ addslashes((string)($bmt['label'] ?? '')) }}')" @endif
                                               transform="translate({{ $bmt['x'] ?? 0 }}, {{ $bmt['y'] ?? 0 }})">
                                                <circle cx="0" cy="0" r="38" fill="{{ $bmtFill }}" />
                                                @if(!empty($bmt['label']))
                                                    <text x="0" y="1" text-anchor="middle" dominant-baseline="central" fill="#ffffff" font-size="24" font-weight="800" font-family="Tajawal, sans-serif">{{ $bmt['label'] }}</text>
                                                @endif
                                            </g>
                                        @endforeach
                                        @foreach($bmChairs as $bmc)
                                            @php
                                                $bmcSt = $bookMapChairStatuses[$bmc['id']] ?? 'available';
                                                $bmcAvail = $bmcSt === 'available';
                                                $cFill = $bmcSt === 'ordered' ? '#e53935' : ($bmcSt !== 'available' ? '#ff9800' : '#00c853');
                                                $cBack = $bmcSt === 'ordered' ? '#c62828' : ($bmcSt !== 'available' ? '#e65100' : '#00a844');
                                            @endphp
                                            <g style="cursor: {{ $bmcAvail ? 'pointer' : 'not-allowed' }};"
                                               @if($bmcAvail) wire:click="selectBookingMapChair({{ $bmc['chair_id'] ?? 'null' }}, {{ $bmc['table_id'] ?? 'null' }}, '{{ addslashes((string)($bmc['label'] ?? '')) }}')" @endif
                                               transform="translate({{ $bmc['x'] ?? 0 }}, {{ $bmc['y'] ?? 0 }}) rotate({{ $bmc['rotation'] ?? 0 }})">
                                                <rect x="-24" y="-22" width="48" height="42" rx="7" fill="{{ $cFill }}" stroke="#222222" stroke-width="2" />
                                                <rect x="-26" y="-16" width="8" height="34" rx="4" fill="{{ $cFill }}" stroke="#222222" stroke-width="1.8" />
                                                <rect x="18" y="-16" width="8" height="34" rx="4" fill="{{ $cFill }}" stroke="#222222" stroke-width="1.8" />
                                                <rect x="-20" y="12" width="40" height="10" rx="4" fill="{{ $cBack }}" stroke="#222222" stroke-width="1.8" />
                                                <ellipse cx="4" cy="7" rx="9" ry="5" fill="{{ $cFill }}" stroke="#333333" stroke-width="1.4" />
                                                @if(!empty($bmc['label']))
                                                    <text x="0" y="-1" text-anchor="middle" dominant-baseline="central" fill="#ffffff" font-size="14" font-weight="800" font-family="Tajawal, sans-serif">{{ $bmc['label'] }}</text>
                                                @endif
                                            </g>
                                        @endforeach
                                    </svg>
                                </div>
                            @endif

                            <div class="flex gap-2 pt-2">
                                <button type="button" wire:click="$set('bookingStep', 1)" class="px-4 py-2.5 rounded-xl bg-white/10 text-gray-300 text-xs font-bold">
                                    <i class="fa-solid fa-arrow-right ml-1"></i> رجوع للبيانات
                                </button>
                            </div>
                        </div>
                    @elseif($bookingStep === 4)
                        <div class="space-y-4">
                            <div class="flex items-center justify-between bg-black/40 border border-white/10 rounded-xl p-3">
                                <span class="text-xs font-bold text-gray-300">
                                    الأصناف المختارة: <strong class="text-primary">{{ collect($bookMenuCart)->sum('quantity') }}</strong>
                                </span>
                                <button type="button" wire:click="$set('bookingStep', 3)" class="px-4 py-1.5 rounded-lg bg-primary text-black text-xs font-black">
                                    <i class="fa-solid fa-check ml-1"></i> تم الاختيار
                                </button>
                            </div>

                            <div class="space-y-3 max-h-[60vh] overflow-y-auto pr-1">
                                <div class="text-xs font-black text-primary flex items-center gap-1.5">
                                    <i class="fa-solid fa-layer-group"></i> اختر التصنيف
                                </div>

                                {{-- 2-Column Category Cards matching reference image --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach($grouped as $catName => $catProds)
                                        @php
                                            $isCatActive = $bookMenuCategory === $catName;
                                            $catImg = $categoryImages[$catName] ?? null;
                                        @endphp
                                        <button type="button"
                                                wire:click="selectBookMenuCategory('{{ addslashes($catName) }}')"
                                                class="flex items-center justify-between gap-3 p-3 rounded-2xl border text-right transition {{ $isCatActive ? 'bg-[#2a2414] border-primary' : 'bg-[#1b1b1f] border-white/10 hover:border-primary/50' }}">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="w-16 h-16 rounded-xl bg-black/50 border border-white/15 overflow-hidden shrink-0 flex items-center justify-center">
                                                    @if($catImg)
                                                        <img src="{{ route('file.serve', ['path' => $catImg]) }}" alt="{{ $catName }}" class="w-full h-full object-cover">
                                                    @else
                                                        <span class="text-[11px] font-bold text-gray-400 px-1 text-center leading-tight">{{ $catName }}</span>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="text-sm font-black text-white leading-snug">{{ $catName }}</div>
                                                    <div class="text-xs font-bold text-primary mt-1">{{ $catProds->count() }} صنف</div>
                                                </div>
                                            </div>
                                            <i class="fa-solid fa-chevron-left text-xs {{ $isCatActive ? 'text-primary' : 'text-gray-400' }} shrink-0"></i>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex gap-2 pt-2">
                                <button type="button" wire:click="$set('bookingStep', 3)" class="flex-1 py-2.5 rounded-xl bg-emerald-500 text-white font-black text-sm">
                                    اعتماد الطلبات والعودة للتأكيد
                                </button>
                            </div>
                        </div>

                        {{-- Popup Modal for Selected Category Products --}}
                        @if($bookMenuCategory !== '' && isset($grouped[$bookMenuCategory]))
                            <div class="fixed inset-0 bg-black/85 backdrop-blur-sm z-[130] flex items-center justify-center p-3 sm:p-4">
                                <div class="bg-[#18181c] border border-primary/70 rounded-2xl w-full max-w-2xl p-4 sm:p-5 shadow-2xl text-right max-h-[88vh] flex flex-col">
                                    <div class="flex items-center justify-between mb-3 border-b border-white/10 pb-3 shrink-0">
                                        <div>
                                            <h3 class="text-base sm:text-lg font-black text-primary m-0">
                                                <i class="fa-solid fa-utensils ml-1"></i> {{ $bookMenuCategory }}
                                            </h3>
                                            <div class="text-xs text-gray-400 mt-0.5">
                                                الأصناف المختارة: <strong class="text-primary">{{ collect($bookMenuCart)->sum('quantity') }}</strong>
                                            </div>
                                        </div>
                                        <button type="button" wire:click="$set('bookMenuCategory', '')" class="text-gray-400 hover:text-white text-2xl leading-none px-2">&times;</button>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 overflow-y-auto pr-1 flex-1">
                                        @foreach($grouped[$bookMenuCategory] as $gp)
                                            @php $qtyInMenu = $bookMenuCart[$gp->id]['quantity'] ?? 0; @endphp
                                            <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-black/55 border {{ $qtyInMenu > 0 ? 'border-primary' : 'border-white/10' }}">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    @if($gp->image)
                                                        <img src="{{ route('file.serve', ['path' => $gp->image]) }}" class="w-12 h-12 rounded-lg object-cover border border-white/15 shrink-0">
                                                    @endif
                                                    <div class="min-w-0">
                                                        <div class="text-xs sm:text-sm font-extrabold text-white truncate">{{ $gp->name }}</div>
                                                        <div class="text-xs font-bold text-primary mt-0.5">{{ number_format((float)$gp->price, 0) }} ريال</div>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    @if($qtyInMenu > 0)
                                                        <button type="button" wire:click="decrementBookMenuCart({{ $gp->id }})" class="w-8 h-8 rounded-lg bg-red-500/20 text-red-400 font-black text-sm">-</button>
                                                        <span class="w-6 text-center text-xs font-black text-white">{{ $qtyInMenu }}</span>
                                                    @endif
                                                    <button type="button" wire:click="addToBookMenuCart({{ $gp->id }})" class="w-8 h-8 rounded-lg bg-primary text-black font-black text-sm">+</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="flex gap-2 pt-3 mt-3 border-t border-white/10 shrink-0">
                                        <button type="button" wire:click="$set('bookMenuCategory', '')" class="flex-1 py-2.5 rounded-xl bg-primary text-black font-black text-sm">
                                            <i class="fa-solid fa-check ml-1"></i> تم — رجوع للتصنيفات
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="space-y-3">
                            <div class="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/40 text-xs flex items-center justify-between">
                                <div>
                                    <div class="font-black text-emerald-400">المكان المختار: {{ $bookSelectedLabel }}</div>
                                    <div class="text-gray-300 mt-0.5">{{ $bookEventTitle }} {{ $bookEventDate ? '— ' . $bookEventDate : '' }}</div>
                                </div>
                                <button type="button" wire:click="$set('bookingStep', 2)" class="px-2.5 py-1 rounded-lg bg-white/10 text-xs text-primary font-bold">تغيير</button>
                            </div>

                            {{-- Choice: Booking Only vs Booking + Order --}}
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" wire:click="setBookChoice('booking_only')"
                                        class="py-2.5 px-3 rounded-xl text-xs font-black border transition {{ $bookChoice === 'booking_only' ? 'bg-primary text-black border-primary' : 'bg-white/5 text-gray-300 border-white/15' }}">
                                    <i class="fa-solid fa-chair ml-1"></i> حجز فقط
                                </button>
                                <button type="button" wire:click="setBookChoice('with_order')"
                                        class="py-2.5 px-3 rounded-xl text-xs font-black border transition {{ $bookChoice === 'with_order' ? 'bg-primary text-black border-primary' : 'bg-white/5 text-gray-300 border-white/15' }}">
                                    <i class="fa-solid fa-utensils ml-1"></i> إضافة طلبك
                                </button>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-primary mb-1">الوقت المتوقع للوصول</label>
                                <input type="text" wire:model="bookArrivalTime" placeholder="مثال: الساعة 9:30 مساءً" class="w-full bg-black/50 border border-white/20 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-primary">
                            </div>

                            @if($bookChoice === 'with_order')
                                <div>
                                    <button type="button" wire:click="$set('bookingStep', 4)" class="w-full py-2.5 rounded-xl bg-primary/20 border border-primary text-primary font-black text-sm flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-utensils"></i>
                                        اختر طلباتك من المنيو
                                        @if(!empty($bookMenuCart))
                                            <span class="px-2 py-0.5 rounded-full bg-primary text-black text-xs">{{ collect($bookMenuCart)->sum('quantity') }}</span>
                                        @endif
                                    </button>
                                </div>

                                @if(!empty($bookMenuCart))
                                    <div class="p-2.5 rounded-xl bg-black/45 border border-primary/35 space-y-1.5">
                                        <div class="text-[11px] font-bold text-primary">الطلبات المختارة من المنيو:</div>
                                        @foreach($bookMenuCart as $mc)
                                            <div class="flex items-center justify-between text-xs text-white">
                                                <span>{{ $mc['quantity'] }} × {{ $mc['name'] }}</span>
                                                <button type="button" wire:click="decrementBookMenuCart({{ $mc['id'] }})" class="text-red-400 text-[11px] font-bold">إزالة</button>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <div>
                                    <label class="block text-xs font-bold text-gray-300 mb-1">ملاحظات أو طلبات إضافية (اختياري)</label>
                                    <textarea wire:model="bookOrderText" rows="2" placeholder="اكتب أي تفاصيل إضافية لطلبك هنا..." class="w-full bg-black/50 border border-white/20 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-primary"></textarea>
                                </div>
                            @endif

                            <div class="flex gap-2 pt-2">
                                <button type="button" wire:click="$set('bookingStep', 2)" class="px-4 py-2.5 rounded-xl bg-white/10 text-gray-300 text-xs font-bold">رجوع للخريطة</button>
                                <button type="button" wire:click="submitEventBooking" class="flex-1 py-2.5 rounded-xl bg-emerald-500 text-white font-black text-sm">
                                    {{ $bookChoice === 'booking_only' ? 'تم الحجز — تأكيد وإرسال للاستقبال' : 'تأكيد الحجز والطلب وإرساله للاستقبال' }}
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
        {{-- Product Modifiers Modal (Sugar, Extras, etc.) --}}
        @if($showModifierModal && $activeProductForModifiers)
            <div class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[115] flex items-center justify-center p-4">
                <div class="bg-[#18181c] border border-primary/60 rounded-2xl w-full max-w-md p-5 shadow-2xl text-right max-h-[85vh] overflow-y-auto">
                    <div class="flex items-center justify-between mb-4 border-b border-white/10 pb-3">
                        <h3 class="text-lg font-black text-primary m-0">
                            <i class="fa-solid fa-layer-group ml-1"></i> خيارات: {{ $activeProductForModifiers['name'] }}
                        </h3>
                        <button type="button" wire:click="cancelModifiers" class="text-gray-400 text-2xl leading-none">&times;</button>
                    </div>

                    <div class="space-y-4">
                        @foreach($productModifiersData as $group)
                            <div class="bg-black/35 border border-white/10 rounded-xl p-3">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-black text-sm text-white">{{ $group['name'] }}</span>
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ $group['is_required'] ? 'bg-red-500/20 text-red-300' : 'bg-white/10 text-gray-300' }}">
                                        {{ $group['is_required'] ? 'مطلوب' : 'اختياري' }}
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach($group['modifiers'] as $mod)
                                        <label class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-white/5 border border-white/15 cursor-pointer hover:border-primary/60 text-xs">
                                            <div class="flex items-center gap-2">
                                                @if($group['is_multiple'])
                                                    <input type="checkbox" wire:model="selectedModifiers.{{ $group['id'] }}.{{ $mod['id'] }}" class="accent-[#d4af37]">
                                                @else
                                                    <input type="radio" wire:model="selectedModifiers.{{ $group['id'] }}" value="{{ $mod['id'] }}" name="ts_mod_{{ $group['id'] }}" class="accent-[#d4af37]">
                                                @endif
                                                <span class="font-bold text-white">{{ $mod['name'] }}</span>
                                            </div>
                                            @if(($mod['price'] ?? 0) > 0)
                                                <span class="text-emerald-400 font-bold">+{{ number_format($mod['price'], 0) }}</span>
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                                @error('modifier_' . $group['id'])
                                    <div class="text-xs text-red-400 font-bold mt-2">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="flex gap-2 mt-5">
                        <button type="button" wire:click="cancelModifiers" class="px-4 py-2.5 rounded-xl bg-white/10 text-gray-300 text-xs font-bold">إلغاء</button>
                        <button type="button" wire:click="confirmModifiers" class="flex-1 py-2.5 rounded-xl bg-primary text-black font-black text-sm">
                            <i class="fa-solid fa-check ml-1"></i> إضافة للطلب
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
