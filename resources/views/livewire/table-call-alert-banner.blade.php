<div wire:poll.4s>
    @if($calls->isNotEmpty())
        @php $latestId = $calls->first()->id; @endphp
        <div style="background: linear-gradient(135deg, rgba(212,175,55,0.18), rgba(244,67,54,0.15)); border: 2px solid #d4af37; border-radius: 14px; padding: 0.9rem 1rem; margin-bottom: 1rem; box-shadow: 0 6px 25px rgba(212,175,55,0.22);"
             x-data="{
                latestId: {{ $latestId }},
                init() {
                    if (window.__lastTableCallId && window.__lastTableCallId < this.latestId) {
                        if (typeof playSound === 'function') playSound('newOrder');
                    }
                    window.__lastTableCallId = this.latestId;
                }
             }">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 0.6rem; color: #d4af37; font-weight: 900; font-size: 1rem;">
                <i class="fa-solid fa-bell fa-shake"></i>
                <span>لديكم نداء خدمة من الطاولات ({{ $calls->count() }})</span>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0.7rem;">
                @foreach($calls as $call)
                    <div wire:key="table-call-{{ $call->id }}" style="background: rgba(0,0,0,0.55); border: 1px solid rgba(212,175,55,0.45); border-radius: 10px; padding: 0.75rem; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                        <div style="min-width: 0;">
                            <div style="font-weight: 900; font-size: 0.95rem; color: #fff;">
                                🔔 نداء — طاولة {{ $call->table_number }}
                                @if($call->chair_number)
                                    <span style="color: #64b5f6; font-size: 0.82rem;">(كرسي {{ $call->chair_number }})</span>
                                @endif
                            </div>
                            @if($call->guest_name)
                                <div style="font-size: 0.78rem; color: #d4af37; font-weight: 700;">{{ $call->guest_name }}</div>
                            @endif
                            <div style="font-size: 0.86rem; color: #f0f0f0; margin-top: 3px; word-break: break-word;">
                                {{ $call->message }}
                            </div>
                            <div style="font-size: 0.72rem; color: #999; margin-top: 3px;">
                                {{ $call->created_at->diffForHumans() }}
                            </div>
                        </div>
                        <button type="button" wire:click="markHandled({{ $call->id }})" class="btn btn-sm btn-success" style="white-space: nowrap; font-weight: 800; padding: 0.45rem 0.8rem;">
                            <i class="fa-solid fa-check"></i> تم
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
