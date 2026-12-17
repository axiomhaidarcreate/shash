<div wire:poll.4s style="direction: rtl;">
    @php
        $latestPendingId = $calls->where('status', 'pending')->first()?->id ?? 0;
    @endphp

    <div x-data="{
            latestId: {{ $latestPendingId }},
            init() {
                if (window.__kdsLastCallId && this.latestId > window.__kdsLastCallId) {
                    if (typeof playSound === 'function') playSound('newOrder');
                }
                window.__kdsLastCallId = this.latestId;
            }
         }">
    </div>

    {{-- Top KDS Header --}}
    <div class="card" style="margin-bottom: 1.25rem; border-top: 3px solid #d4af37; padding: 1.1rem 1.25rem;">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
            <div>
                <h1 style="margin: 0 0 4px 0; font-size: clamp(1.25rem, 3vw, 1.65rem); font-weight: 900; color: #fff; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-bell-concierge" style="color: #d4af37;"></i>
                    شاشة متابعة النداءات المباشرة (التابلت)
                </h1>
                <p style="margin: 0; color: var(--text-secondary); font-size: 0.88rem;">
                    متابعة فورية لنداءات الطاولات، تفاصيل الطلب، ومن قام باستلام النداء وتلبيته.
                </p>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                <span class="badge" style="background: rgba(244,67,54,0.18); color: #ef5350; border: 1px solid rgba(244,67,54,0.45); padding: 8px 14px; font-size: 0.9rem; font-weight: 800;">
                    <i class="fa-solid fa-bell fa-shake"></i> بانتظار الاستلام: {{ $pendingCount }}
                </span>
                <span class="badge" style="background: rgba(76,175,80,0.18); color: #66bb6a; border: 1px solid rgba(76,175,80,0.45); padding: 8px 14px; font-size: 0.9rem; font-weight: 800;">
                    <i class="fa-solid fa-circle-check"></i> تم الاستلام: {{ $handledCount }}
                </span>
                <button type="button" onclick="toggleKdsFullscreen()" class="btn btn-sm btn-outline" style="border-color: #d4af37; color: #d4af37;">
                    <i class="fa-solid fa-expand"></i> ملء الشاشة
                </button>
            </div>
        </div>

        {{-- Standalone Tablet KDS Link Control --}}
        @php
            $standaloneUrl = route('table_calls.display', ['token' => $kdsToken]);
        @endphp
        <div style="margin-top: 1rem; padding: 10px 14px; border-radius: 12px; background: rgba(212,175,55,0.08); border: 1px dashed rgba(212,175,55,0.45); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 8px; flex: 1; min-width: 240px;">
                <i class="fa-solid fa-tablet-screen-button" style="color: #d4af37; font-size: 1.2rem;"></i>
                <div style="min-width: 0; flex: 1;">
                    <div style="font-size: 0.84rem; font-weight: 800; color: #d4af37;">
                        رابط شاشة التابلت المنفصلة ({{ $kdsEnabled ? 'مفعل' : 'متوقف' }})
                    </div>
                    <input type="text" readonly value="{{ $standaloneUrl }}" id="kdsStandaloneUrlInput" dir="ltr" class="form-control" style="font-size: 0.78rem; padding: 4px 8px; min-height: 32px; margin-top: 4px;">
                </div>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                <a href="{{ $standaloneUrl }}" target="_blank" class="btn btn-sm" style="background: #d4af37; color: #000; font-weight: 800;">
                    <i class="fa-solid fa-up-right-from-square"></i> فتح الشاشة
                </a>
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('kdsStandaloneUrlInput').value); this.innerHTML='<i class=\'fa-solid fa-check\'></i> تم النسخ'; setTimeout(()=>this.innerHTML='<i class=\'fa-solid fa-copy\'></i> نسخ الرابط', 1800);" class="btn btn-sm btn-outline" style="border-color: #64b5f6; color: #64b5f6;">
                    <i class="fa-solid fa-copy"></i> نسخ الرابط
                </button>
                <button type="button" wire:click="toggleStandaloneDisplay" class="btn btn-sm" style="background: {{ $kdsEnabled ? 'rgba(244,67,54,0.2)' : 'rgba(76,175,80,0.2)' }}; color: {{ $kdsEnabled ? '#ef5350' : '#81c784' }}; border: 1px solid {{ $kdsEnabled ? 'rgba(244,67,54,0.5)' : 'rgba(76,175,80,0.5)' }};">
                    <i class="fa-solid {{ $kdsEnabled ? 'fa-pause' : 'fa-play' }}"></i> {{ $kdsEnabled ? 'إيقاف الرابط' : 'تفعيل الرابط' }}
                </button>
                <button type="button" wire:click="regenerateStandaloneToken" wire:confirm="سيتم إلغاء الرابط القديم وإنشاء رابط جديد. متأكد؟" class="btn btn-sm btn-outline" style="border-color: #ffa726; color: #ffa726;">
                    <i class="fa-solid fa-rotate"></i> تجديد الرابط
                </button>
            </div>
        </div>

        {{-- Filters Row --}}
        <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 1rem; align-items: center;">
            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                <button type="button" wire:click="$set('statusFilter', 'all')" class="btn btn-sm {{ $statusFilter === 'all' ? '' : 'btn-outline' }}">
                    الكل ({{ $pendingCount + $handledCount }})
                </button>
                <button type="button" wire:click="$set('statusFilter', 'pending')" class="btn btn-sm {{ $statusFilter === 'pending' ? 'btn-danger' : 'btn-outline' }}" style="{{ $statusFilter !== 'pending' ? 'border-color: rgba(244,67,54,0.4); color: #ef5350;' : '' }}">
                    بانتظار الاستلام ({{ $pendingCount }})
                </button>
                <button type="button" wire:click="$set('statusFilter', 'handled')" class="btn btn-sm {{ $statusFilter === 'handled' ? 'btn-success' : 'btn-outline' }}" style="{{ $statusFilter !== 'handled' ? 'border-color: rgba(76,175,80,0.4); color: #66bb6a;' : '' }}">
                    تم الاستلام ({{ $handledCount }})
                </button>
            </div>
            <input type="text" wire:model.live.debounce.250ms="search" class="form-control" placeholder="ابحث برقم الطاولة، الطلب، الضيف، أو اسم المستلم..." style="flex: 1; min-width: 220px;">
        </div>
    </div>

    @if(session()->has('success'))
        <div style="background: rgba(76,175,80,0.15); border: 1px solid var(--success-color); color: var(--success-color); padding: 0.75rem 1rem; border-radius: 10px; margin-bottom: 1rem; font-weight: 700;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    {{-- Kitchen-Style Cards Grid --}}
    @if($calls->isEmpty())
        <div class="card" style="text-align: center; padding: 3.5rem 1rem; color: var(--text-secondary);">
            <i class="fa-solid fa-bell-slash" style="font-size: 2.8rem; opacity: 0.35; margin-bottom: 0.8rem; display: block;"></i>
            <div style="font-size: 1.1rem; font-weight: 700;">لا توجد نداءات مسجلة في هذه الفترة حالياً.</div>
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(310px, 1fr)); gap: 1rem;">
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
                <div wire:key="kds-call-{{ $call->id }}"
                     style="background: {{ $isPending ? 'linear-gradient(180deg, rgba(45,20,20,0.95), rgba(20,16,18,0.98))' : 'linear-gradient(180deg, rgba(20,36,26,0.95), rgba(16,20,18,0.98))' }};
                            border: 2px solid {{ $isPending ? '#ef5350' : '#4CAF50' }};
                            border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between;
                            box-shadow: 0 10px 28px rgba(0,0,0,0.45);">

                    {{-- Card Header (Kitchen KDS style) --}}
                    <div style="background: {{ $isPending ? 'rgba(244,67,54,0.22)' : 'rgba(76,175,80,0.18)' }}; padding: 0.85rem 1rem; border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                        <div>
                            <div style="font-size: 1.25rem; font-weight: 900; color: #fff; display: flex; align-items: center; gap: 8px;">
                                <i class="fa-solid {{ $isPending ? 'fa-bell fa-shake' : 'fa-circle-check' }}" style="color: {{ $isPending ? '#ff8a80' : '#81c784' }};"></i>
                                <span>طاولة {{ $call->table_number }}</span>
                                @if($call->chair_number)
                                    <span style="font-size: 0.85rem; background: rgba(33,150,243,0.25); color: #90caf9; padding: 2px 8px; border-radius: 8px;">كرسي {{ $call->chair_number }}</span>
                                @endif
                            </div>
                            @if($call->table && $call->table->section)
                                <div style="font-size: 0.78rem; color: #ccc; margin-top: 2px;">القسم: {{ $call->table->section }}</div>
                            @endif
                        </div>
                        <span class="badge" style="background: {{ $isPending ? '#ef5350' : '#4CAF50' }}; color: #fff; padding: 5px 10px; font-weight: 900;">
                            {{ $isPending ? 'بانتظار الاستلام' : 'تم الاستلام' }}
                        </span>
                    </div>

                    {{-- Card Body --}}
                    <div style="padding: 1rem; flex: 1; display: flex; flex-direction: column; gap: 10px;">
                        @if($call->guest_name)
                            <div style="font-size: 0.88rem; color: #d4af37; font-weight: 800;">
                                <i class="fa-solid fa-user"></i> العميل: {{ $call->guest_name }}
                            </div>
                        @endif

                        {{-- Call Request Box --}}
                        <div style="background: rgba(0,0,0,0.45); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 0.9rem;">
                            <div style="font-size: 0.74rem; color: #999; margin-bottom: 4px; font-weight: 700;">طلب النداء:</div>
                            <div style="font-size: 1.08rem; font-weight: 800; color: #fff; line-height: 1.5; word-break: break-word;">
                                {{ $call->message }}
                            </div>
                        </div>

                        {{-- Timing & Handler Details --}}
                        <div style="display: flex; flex-direction: column; gap: 5px; font-size: 0.82rem; color: #bbb; background: rgba(255,255,255,0.03); padding: 0.65rem 0.8rem; border-radius: 10px;">
                            <div style="display: flex; justify-content: space-between;">
                                <span><i class="fa-regular fa-clock"></i> وقت النداء:</span>
                                <strong style="color: #fff;">{{ $call->created_at->format('h:i:s A') }} ({{ $call->created_at->diffForHumans() }})</strong>
                            </div>
                            @if(!$isPending)
                                <div style="display: flex; justify-content: space-between; border-top: 1px dashed rgba(255,255,255,0.1); padding-top: 5px; margin-top: 2px;">
                                    <span><i class="fa-solid fa-user-check" style="color: #81c784;"></i> استلم النداء:</span>
                                    <strong style="color: #81c784;">{{ $handlerName ?: 'غير محدد' }} @if($roleArabic) ({{ $roleArabic }}) @endif</strong>
                                </div>
                                @if($call->handled_at)
                                    <div style="display: flex; justify-content: space-between;">
                                        <span><i class="fa-solid fa-stopwatch"></i> وقت الاستلام:</span>
                                        <strong style="color: #fff;">{{ $call->handled_at->format('h:i:s A') }}</strong>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>

                    {{-- Card Actions --}}
                    <div style="padding: 0.85rem 1rem; border-top: 1px solid rgba(255,255,255,0.08); display: flex; gap: 8px;">
                        @if($isPending)
                            <button type="button" wire:click="markHandled({{ $call->id }})" class="btn btn-success" style="flex: 1; font-weight: 900;">
                                <i class="fa-solid fa-check-double"></i> استلام وتلبية النداء
                            </button>
                        @else
                            <button type="button" wire:click="reopenCall({{ $call->id }})" class="btn btn-sm btn-outline" style="flex: 1; border-color: #ffa726; color: #ffa726;">
                                <i class="fa-solid fa-rotate-left"></i> إعادة للانتظار
                            </button>
                        @endif
                        <button type="button" wire:click="deleteCall({{ $call->id }})" wire:confirm="هل تريد حذف هذا النداء؟" class="btn btn-sm btn-danger" style="padding: 0.5rem 0.8rem;" title="حذف">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <script>
        function toggleKdsFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else {
                document.exitFullscreen().catch(() => {});
            }
        }
    </script>
</div>
