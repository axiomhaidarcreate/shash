<div wire:poll.4s class="max-w-7xl mx-auto px-4 py-5" dir="rtl">
    @if(!$isValidToken || !$isEnabled)
        <div class="min-h-[75vh] flex items-center justify-center">
            <div class="bg-[#18181c] border border-red-500/50 rounded-2xl p-8 max-w-md w-full text-center shadow-2xl">
                <i class="fa-solid fa-lock text-4xl text-red-400 mb-3"></i>
                <h2 class="text-xl font-black text-white mb-2">شاشة النداءات متوقفة حالياً</h2>
                <p class="text-sm text-gray-400">تم إيقاف رابط شاشة النداءات أو تغييره من قِبل الإدارة.</p>
            </div>
        </div>
    @else
        @php
            $latestPendingId = $calls->where('status', 'pending')->first()?->id ?? 0;
        @endphp
        <div x-data="{
                latestId: {{ $latestPendingId }},
                init() {
                    if (window.__tabletKdsLastId && this.latestId > window.__tabletKdsLastId) {
                        try {
                            const ctx = new (window.AudioContext || window.webkitAudioContext)();
                            const o = ctx.createOscillator(), g = ctx.createGain();
                            o.type = 'sine'; o.frequency.setValueAtTime(880, ctx.currentTime);
                            g.gain.setValueAtTime(0.4, ctx.currentTime);
                            g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                            o.connect(g); g.connect(ctx.destination);
                            o.start(); o.stop(ctx.currentTime + 0.36);
                        } catch (e) {}
                    }
                    window.__tabletKdsLastId = this.latestId;
                }
             }">
        </div>

        {{-- Standalone Tablet Top Bar --}}
        <div class="bg-[#16161a] border border-primary/40 rounded-2xl p-4 mb-5 flex flex-wrap items-center justify-between gap-3 shadow-xl">
            <div class="flex items-center gap-3">
                <img src="/images/mars-logo.png" alt="Mars" class="w-11 h-11 rounded-full border-2 border-primary object-cover">
                <div>
                    <h1 class="text-lg sm:text-2xl font-black text-primary m-0 flex items-center gap-2">
                        <i class="fa-solid fa-bell-concierge"></i> شاشة نداءات الطاولات المباشرة
                    </h1>
                    <p class="text-xs text-gray-400 m-0">تحديث تلقائي مباشر كل 4 ثوانٍ</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="$set('statusFilter', 'all')"
                        class="px-3.5 py-2 rounded-xl text-xs font-black {{ $statusFilter === 'all' ? 'bg-primary text-black' : 'bg-white/10 text-gray-200' }}">
                    الكل ({{ $pendingCount + $handledCount }})
                </button>
                <button type="button" wire:click="$set('statusFilter', 'pending')"
                        class="px-3.5 py-2 rounded-xl text-xs font-black {{ $statusFilter === 'pending' ? 'bg-red-500 text-white' : 'bg-red-500/15 text-red-300 border border-red-500/40' }}">
                    بانتظار الاستلام ({{ $pendingCount }})
                </button>
                <button type="button" wire:click="$set('statusFilter', 'handled')"
                        class="px-3.5 py-2 rounded-xl text-xs font-black {{ $statusFilter === 'handled' ? 'bg-emerald-500 text-white' : 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/40' }}">
                    تم الاستلام ({{ $handledCount }})
                </button>
                <button type="button" onclick="if(!document.fullscreenElement){document.documentElement.requestFullscreen().catch(()=>{});}else{document.exitFullscreen().catch(()=>{});}"
                        class="px-3.5 py-2 rounded-xl text-xs font-black bg-white/10 text-primary border border-primary/40">
                    <i class="fa-solid fa-expand"></i> ملء الشاشة
                </button>
            </div>
        </div>

        @if($calls->isEmpty())
            <div class="bg-[#16161a] border border-white/10 rounded-2xl p-12 text-center text-gray-400">
                <i class="fa-solid fa-bell-slash text-5xl opacity-30 mb-3 block"></i>
                <div class="text-lg font-bold">لا توجد نداءات حالياً</div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($calls as $call)
                    @php
                        $isPending = $call->status === 'pending';
                        $handlerName = $call->handledByUser?->name;
                        $handlerRole = $call->handledByUser?->roles->first()?->name;
                        $roleArabic = match($handlerRole) {
                            'admin' => 'المدير',
                            'order_staff' => 'موظف الطلبات (الويتر)',
                            'reception_staff' => 'موظف الاستقبال',
                            default => $handlerRole ? 'موظف' : '',
                        };
                    @endphp
                    <div wire:key="disp-call-{{ $call->id }}"
                         class="rounded-2xl overflow-hidden flex flex-col justify-between shadow-2xl border-2 {{ $isPending ? 'border-red-500 bg-[#231315]' : 'border-emerald-500 bg-[#132117]' }}">
                        <div class="px-4 py-3 flex items-center justify-between border-b border-white/10 {{ $isPending ? 'bg-red-500/20' : 'bg-emerald-500/20' }}">
                            <div>
                                <div class="text-xl font-black text-white flex items-center gap-2">
                                    <i class="fa-solid {{ $isPending ? 'fa-bell fa-shake text-red-300' : 'fa-circle-check text-emerald-300' }}"></i>
                                    <span>طاولة {{ $call->table_number }}</span>
                                    @if($call->chair_number)
                                        <span class="text-xs px-2 py-0.5 rounded-lg bg-blue-500/25 text-blue-200">كرسي {{ $call->chair_number }}</span>
                                    @endif
                                </div>
                                @if($call->table && $call->table->section)
                                    <div class="text-xs text-gray-300 mt-0.5">{{ $call->table->section }}</div>
                                @endif
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-black text-white {{ $isPending ? 'bg-red-500' : 'bg-emerald-500' }}">
                                {{ $isPending ? 'جديد' : 'تم الاستلام' }}
                            </span>
                        </div>

                        <div class="p-4 space-y-3 flex-1">
                            @if($call->guest_name)
                                <div class="text-sm font-extrabold text-primary">
                                    <i class="fa-solid fa-user ml-1"></i> {{ $call->guest_name }}
                                </div>
                            @endif

                            <div class="bg-black/45 border border-white/10 rounded-xl p-3.5">
                                <div class="text-xs text-gray-400 mb-1">تفاصيل النداء:</div>
                                <div class="text-lg font-extrabold text-white leading-relaxed">{{ $call->message }}</div>
                            </div>

                            <div class="bg-white/5 rounded-xl p-3 text-xs text-gray-300 space-y-1.5">
                                <div class="flex justify-between">
                                    <span>وقت النداء:</span>
                                    <strong class="text-white">{{ $call->created_at->format('h:i:s A') }} ({{ $call->created_at->diffForHumans() }})</strong>
                                </div>
                                @if(!$isPending)
                                    <div class="flex justify-between border-t border-white/10 pt-1.5">
                                        <span>استلم النداء:</span>
                                        <strong class="text-emerald-300">{{ $handlerName ?: 'شاشة النداءات' }} @if($roleArabic) ({{ $roleArabic }}) @endif</strong>
                                    </div>
                                    @if($call->handled_at)
                                        <div class="flex justify-between">
                                            <span>وقت الاستلام:</span>
                                            <strong class="text-white">{{ $call->handled_at->format('h:i:s A') }}</strong>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        </div>

                        @if($isPending)
                            <div class="px-4 py-3 border-t border-white/10">
                                <button type="button" wire:click="markHandled({{ $call->id }})"
                                        class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-black text-sm shadow-lg">
                                    <i class="fa-solid fa-check-double ml-1"></i> استلام وتلبية النداء
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
