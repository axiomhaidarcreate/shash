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
        <div class="bg-primary/20 border border-primary rounded-xl px-4 py-2 text-center">
            <div class="text-[11px] text-primary/80 font-bold">طاولتك الحالية</div>
            <div class="text-lg font-black text-white">طاولة {{ $table->number }}</div>
        </div>
    </div>

    @if(!$table->qr_enabled)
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
                تم إرسال ({{ $submittedCount }} صنف) إلى المطبخ المختص لطاولة رقم <strong>{{ $table->number }}</strong>. سيتم تجهيزه وتقديمه لك قريباً.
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
            <div class="mb-3">
                <label class="block text-sm font-bold text-primary mb-2">
                    <i class="fa-solid fa-chair ml-1"></i> اختر رقم كرسيك على طاولة {{ $table->number }}:
                </label>
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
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
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-300 mb-1">الاسم (اختياري)</label>
                <input type="text" wire:model="guestName" placeholder="اكتب اسمك ليصل مع الطلب..." class="w-full bg-black/50 border border-white/15 rounded-xl px-3 py-2 text-sm text-white focus:outline-none focus:border-primary">
            </div>
        </div>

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
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(125px, 1fr)); gap: 10px;">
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
                                style="padding: 1.1rem 0.6rem; border-radius: 14px; font-weight: 800; width: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 7px; text-align: center; min-height: 98px; background: {{ $catBg }}; border: 1.5px solid {{ $catBorder }}; color: #fff; cursor: pointer; transition: transform 0.2s;">
                            <i class="{{ $catIcon }}" style="font-size: 1.55rem; color: {{ $catBorder }};"></i>
                            <span style="font-size: 0.92rem;">{{ $displayCatName }}</span>
                            <span style="font-size: 0.72rem; color: #bbb;">{{ $items->count() }} صنف</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @else
            {{-- Step 2: Square Products Grid (same as OrderStaffBoard) --}}
            <div class="flex items-center justify-between mb-3">
                <div class="text-sm font-bold text-primary flex items-center gap-2">
                    <i class="fa-solid fa-box-open"></i>
                    <span>{{ $selectedCategory ? (in_array($selectedCategory, ['معسل', 'الشيش', 'الشيشة']) ? 'الشيشة' : $selectedCategory) : 'نتائج البحث' }}</span>
                </div>
                @if($selectedCategory)
                    <button type="button" wire:click="backToCategories" class="px-3 py-1.5 rounded-lg text-xs font-bold border border-white/20 text-gray-200 bg-secondary">
                        <i class="fa-solid fa-arrow-right ml-1"></i> رجوع للتصنيفات
                    </button>
                @endif
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(135px, 1fr)); gap: 10px;">
                @forelse($products as $product)
                    @php
                        $inCart = $cart[(string)$product->id] ?? null;
                        $qty = $inCart['quantity'] ?? 0;
                    @endphp
                    <div wire:key="ts-prod-{{ $product->id }}"
                         style="background: {{ $qty > 0 ? 'rgba(212,175,55,0.14)' : 'rgba(26,26,30,0.92)' }}; border: 1.5px solid {{ $qty > 0 ? '#d4af37' : 'rgba(255,255,255,0.1)' }}; border-radius: 14px; padding: 10px 8px; display: flex; flex-direction: column; align-items: center; justify-content: space-between; text-align: center; gap: 6px; min-height: 135px;">
                        <button type="button" wire:click="addToCart({{ $product->id }})" style="background: none; border: none; color: inherit; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 6px; width: 100%; padding: 0;">
                            @if($product->image)
                                <img src="{{ route('file.serve', ['path' => $product->image]) }}" style="width: 48px; height: 48px; border-radius: 10px; object-fit: cover;">
                            @else
                                <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(255,255,255,0.06); display: flex; align-items: center; justify-content: center;">
                                    <i class="fa-solid fa-cube" style="color: #d4af37; font-size: 1.25rem;"></i>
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
                <button type="button" wire:click="submitOrder" class="w-full bg-gradient-to-r from-primary to-yellow-600 text-black font-black py-3.5 px-5 rounded-2xl shadow-2xl flex items-center justify-between">
                    <span><i class="fa-solid fa-paper-plane ml-2"></i> إرسال الطلب للمطبخ ({{ $cartTotalQty }})</span>
                    <span>{{ number_format($cartTotalPrice, 2) }} ر.س</span>
                </button>
            </div>
        @endif
    @endif
</div>
